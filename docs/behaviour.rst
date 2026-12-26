Behaviour
=========


.. _lifetimes:

Lifetimes
---------

There is no ``close()``. PHP frees a document once nothing refers to it. These keep a document
alive:

- the :php:class:`Document <Pdfium\\Document>` object itself;
- any :php:class:`Page <Pdfium\\Page>`, :php:class:`TextPage <Pdfium\\TextPage>`,
  :php:class:`PageIterator <Pdfium\\PageIterator>`, :php:class:`Attachment <Pdfium\\Attachment>`,
  :php:class:`Annotation <Pdfium\\Annotation>`, :php:class:`FormField <Pdfium\\FormField>`,
  :php:class:`PageObject <Pdfium\\PageObject>`, :php:class:`ContentMark <Pdfium\\ContentMark>` or
  :php:class:`Font <Pdfium\\Font>` from it;
- any :php:class:`PageXObject <Pdfium\\PageXObject>` copied into it.

A ``TextPage``, ``Annotation``, ``FormField`` or ``PageObject`` also keeps its page loaded. A
``ContentMark`` keeps its page object alive. A ``Font`` from
:php:meth:`TextObject::font <Pdfium\\TextObject::font>` keeps its text object's handle alive. Both
therefore keep the page (if still attached) and document alive. A ``Font`` from
``Font::standard()``, ``load()`` or ``loadCidType2()`` keeps only its document alive. An
``Attachment`` or a ``PageObject`` from an annotation keeps that annotation alive.

A document from ``fromString()`` keeps its string in memory, and one from ``fromFile(lazy: true)``
keeps its file open.

These do **not** keep a document alive:

- a :php:class:`Bitmap <Pdfium\\Bitmap>` rendered from one of its pages;
- a document made from it with ``extractPages()``, ``merge()`` or ``nUp()``, or a document you
  copied its pages into with ``insertPages()`` or ``PageXObject::fromPage()``. These copy the pages,
  so you can free the source right away.

To free a document early, ``unset()`` it and every page, text page, iterator, attachment,
annotation, form field, page object, content mark and font you took from it, and every
``PageXObject`` you copied into it.


.. _pdfium-defaults:

PDFium defaults
---------------

The extension follows PDFium and adds few rules of its own:

- ``extractPages()``, ``insertPages()``, ``merge()``, ``nUp()`` and ``PageXObject::fromPage()``
  refuse an encrypted source unless you pass ``removeSecurity: true`` (below).
- ``setLanguage()``, ``addAttachment()``, ``Annotation::setAttachment()`` and
  ``Attachment::setDescription()`` refuse a few values PDFium would read back wrongly; see
  :ref:`accessibility`.
- For a document from ``fromFile(lazy: true)``, a save never overwrites its file in place.
- If reading a lazy document's file fails partway, ``save()``, ``toString()``, ``extractPages()``,
  ``insertPages()``, ``merge()``, ``nUp()`` and ``PageXObject::fromPage()`` throw
  :php:exc:`Pdfium\\FormatException`; see :ref:`large-files`.

**In-memory edits.**
   Every mutating method (page and object edits, transforms, stamping, attachments, language,
   annotations, form filling and flattening) changes only the loaded document, never the file or
   string it came from. Call ``save()`` or ``toString()`` to write the changes out.

   In an encrypted document, saving encrypts the changes with the same password unless you pass
   ``removeSecurity: true``.

**Permissions.**
   ``permissions()`` reports what the document allows; nothing enforces it. For example, you can
   read the text of a document that forbids copying, fill forms when ``fillForms`` is ``false``,
   and edit pages regardless of ``modify`` or ``assemble``. Edits do not change what
   ``permissions()`` reports.

   ``permissions()`` returns the restrictions written in the document. If you open an encrypted
   document with the owner password, those restrictions no longer apply to you, yet
   ``permissions()`` still returns them. To see what you can actually do, call
   ``effectivePermissions()``. With the owner password it reports everything allowed. Otherwise it
   matches ``permissions()``.

**Removing encryption.**
   ``save()`` and ``toString()`` keep the encryption unless you pass ``removeSecurity: true``.

   PDFium cannot encrypt a new document. So ``extractPages()``, ``merge()`` and ``nUp()`` throw
   :php:exc:`Pdfium\\UnsupportedException` for an encrypted source unless you pass
   ``removeSecurity: true``; the result is an ordinary unencrypted document. This applies whether
   you opened the source with a user password or it only has an owner password.

   ``insertPages()`` and ``PageXObject::fromPage()`` do the same when the source is another,
   encrypted document, because the source's password no longer protects the copied pages. They take
   the encryption of the document they land in, if it has any.

.. _copied-pages:

**Split, merge, nUp() and insertPages() output.**
   These methods copy pages only. PDFium has no API to set metadata, add encryption or create
   bookmarks.

   .. list-table::
      :header-rows: 1
      :widths: 30 70

      * - Data
        - What carries over
      * - Viewer preferences
        - Kept by ``extractPages()`` and from the first document of ``merge()`` (so right-to-left
          reading stays intact). Dropped by ``nUp()``.
      * - Bookmarks, document attachments, language, tagging, signatures, source metadata
        - Dropped by ``extractPages()``, ``merge()`` and ``nUp()``. ``metadata()`` reports only
          ``creator`` and ``producer`` as ``"PDFium"`` and a new ``creationDate``. ``insertPages()``
          copies pages only and leaves the target's document-level data intact (except updating
          ``producer``; see :doc:`php_api`).
      * - Annotations and FileAttachment files
        - Kept on copied pages by ``extractPages()``, ``merge()``, ``insertPages()`` and
          ``nUp()`` with one page per sheet. Dropped by ``nUp()`` with several pages per sheet.
      * - Form fields
        - Copied by ``extractPages()``, ``merge()`` and one-per-sheet ``nUp()``. The result has no
          ``/AcroForm``, so ``formType()`` is ``None``, though PDFium still draws and fills the
          fields. Dropped by multi-page ``nUp()``.

**Reading and writing files.**
   Both go through PHP streams, so stream wrappers and ``open_basedir`` work. ``fromFile()`` reads
   the whole file into PHP memory (counted against ``memory_limit``) and never touches it again, so
   you can save over a file while its document is open. With ``lazy: true``, ``fromFile()`` keeps
   the file open and reads it as needed; see :ref:`large-files`.

   Saving over an existing local file writes a complete new file next to it and renames it into
   place, keeping the owner, mode and extended attributes. The save overwrites the file in place
   instead when it cannot do that:

   - the file has other hard links;
   - the directory is read-only;
   - someone else owns the file;
   - the extended attributes or ACLs cannot be copied;
   - the system does not support extended attributes.

   Where the filesystem can reserve the space first, a full disk leaves the file untouched;
   elsewhere (macOS, ZFS, NFS, copy-on-write filesystems) a failed write can leave it damaged. A
   failed write deletes the half-written file if the save created it. Through stream wrappers
   (``ftp://``, ``s3://``, your own), a failed write deletes nothing; cleanup is up to the wrapper.

**Incremental saves.**
   ``incremental: true`` writes the original file as it was, from its ``%PDF`` header on (dropping
   any leading bytes), and appends a section after it. The appended section holds the changes plus
   unchanged copies of the objects PDFium has read: the document catalog, the metadata once you
   call ``metadata()``, and a page's objects once you open it. An encrypted document stays
   encrypted.

   PDFium writes a full copy instead, and reports success, in two cases:

   - with ``removeSecurity: true``;
   - for a document from ``create()``, ``fromImages()``, ``extractPages()``, ``merge()`` or
     ``nUp()``, which has no original bytes.

   To check that a save was incremental, test that it starts with the original from its ``%PDF``
   on:

   .. code-block:: php

      $fromHeader = substr($original, strpos($original, '%PDF'));
      $wasIncremental = str_starts_with($saved, $fromHeader);

   Each incremental save appends one section to the bytes the document was opened from, even when
   nothing changed. A second save of the same ``Document`` starts from those same original bytes,
   not from the first save's output. Opening the saved result and saving incrementally again adds
   another section, so repeated save-reopen cycles grow the file.

   Because the original bytes stay intact, the byte ranges covered by a digital signature remain
   unchanged. Whether a viewer still accepts the signature depends on what you read as well as what
   you changed: some validators treat any object written after signing as a modification. The
   extension does not verify signatures.

   Most files from PDF 1.5 on index their objects with a cross-reference stream. For those, PDFium
   writes the appended index without the required ``/Type /XRef`` entry and without ``endobj``.
   PDFium reads the result, but other tools (such as qpdf) cannot, and a signature validator may
   fail before reaching the signature.

**The version option.**
   ``version`` sets the PDF version in the file header:

   .. list-table::
      :header-rows: 1
      :widths: 30 70

      * - ``version``
        - Header written
      * - ``10`` to ``17``
        - ``%PDF-1.0`` to ``%PDF-1.7``
      * - any other value, or not given
        - The source's 1.x version, or 1.7 for a document from ``create()``, ``fromImages()``,
          ``extractPages()``, ``merge()`` or ``nUp()``. PDFium ignores out-of-range values without
          an error.

   PDFium converts nothing in the document to suit an older version, and an incremental save keeps
   the original header (so ``version`` applies only when the save falls back to a full copy). A
   full save of a PDF 2.0 file writes ``%PDF-1.0`` unless you pass a ``version`` from 10 to 17;
   ``version: 20`` is outside the range and ignored.

**File identifiers.**
   Every save, full or incremental, writes a new changing identifier (see ``changingId()``), so two
   saves of the same document are normally not byte-identical. An incremental save keeps the
   permanent identifier. Compare documents by their content, not their bytes.

**Generated appearance streams.**
   PDFium sets up form support for a document the first time any of these happens:

   - a page renders via ``render()`` with ``forms: true``, or with ``annotations: true`` and
     ``forms: null`` (the default);
   - you call any form method other than ``Document::formType()`` or ``Document::xfaPackets()``;
   - you call ``Annotation::fontColor()`` or ``Annotation::setFontColor()``.

   Whenever a page renders with ``annotations: true`` (in ``render()`` or ``renderWithMatrix()``)
   or with ``forms: true`` (in ``render()``), PDFium builds the page's annotation list and
   generates missing appearance streams for most annotation types, so a later ``save()`` or
   ``toString()`` includes them. On a form with ``/NeedAppearances true``, that also generates
   missing Widget appearance streams, even for ``render(forms: false)`` or ``renderWithMatrix()``
   when ``annotations: true``; only a render with form support (``forms: true``, or
   ``annotations: true`` with ``forms: null``) also replaces the Widget streams that already
   exist. And ``render(annotations: false, forms: true)`` still generates missing streams for
   non-widget annotations, without drawing them.

   Only ``render(annotations: false)`` (with ``forms: false`` or ``forms: null``) and
   ``renderWithMatrix(annotations: false)`` leave the document's appearance streams untouched.

   See :ref:`annotations`.


.. _rendering:

Rendering
---------

By default ``render()`` draws the page the way a PDF viewer does. Options change that:

.. list-table::
   :header-rows: 1
   :widths: 25 35 40

   * - Option
     - Default
     - With the option
   * - ``region``
     - ``boundingBox()``, at its size after rotation
     - Only that rectangle of the page; see below
   * - ``transparent: true``
     - White background, no transparency
     - Transparent background (ignored when ``background`` is set)
   * - ``annotations: false``
     - Non-widget annotations and form fields drawn
     - Omits non-widget annotations (and form fields when ``forms`` is ``null``)
   * - ``forms``
     - ``null`` (follows ``annotations``)
     - ``false`` omits form widgets and skips form support; ``true`` draws form widgets even when
       ``annotations: false``. Rendering can generate appearance streams either way; see
       :ref:`pdfium-defaults`
   * - ``grayscale: true``
     - Colour
     - Grey
   * - ``rotation``
     - ``0`` (page's own rotation only)
     - Extra clockwise degrees (``0``, ``90``, ``180``, ``270``) added to the page's rotation
   * - ``background``
     - ``null`` (white, or transparent with ``transparent: true``)
     - Custom background :php:class:`Color <Pdfium\\Color>`, overriding ``transparent``
   * - ``colorScheme``
     - ``null`` (original colours)
     - Recolours paths and text using a :php:class:`ColorScheme <Pdfium\\ColorScheme>`; does not
       recolour form widgets
   * - ``fillToStroke: true``
     - Filled paths filled normally
     - Strokes filled paths instead of filling them (a ``ValueError`` when ``colorScheme`` is
       ``null``)
   * - ``target``
     - ``RenderTarget::Screen``
     - ``RenderTarget::Print`` sets ``FPDF_PRINTING``: draws print-only annotations, skips
       screen-only ones
   * - ``smoothText: false``
     - Anti-aliased text
     - Disables text anti-aliasing
   * - ``smoothImages: false``
     - Smoothed scaled images
     - Disables image smoothing
   * - ``smoothPaths: false``
     - Anti-aliased paths
     - Disables vector path anti-aliasing
   * - ``forceHalftone: true``
     - Default image stretching
     - Forces halftone dithering for image stretching
   * - ``limitImageCache: true``
     - Uncapped image cache
     - Limits PDFium's image cache during the render
   * - ``format``
     - ``null`` (auto-selected)
     - Explicit :php:class:`BitmapFormat <Pdfium\\BitmapFormat>`; opaque formats ignore the alpha
       channel of ``background`` (keeping RGB), and with ``transparent: true`` they raise a
       ``ValueError``

The image size is ``points × dpi / 72``, rounded, and at least 1 pixel; width and height swap
when ``rotation`` is ``90`` or ``270``. An A4 page (595.28 × 841.89 points) at 150 DPI gives
1240 × 1754 pixels.

The ``region`` :php:class:`Rect <Pdfium\\Rect>` is in points, as for
:ref:`text positions <text-positions>`, so you can crop a search match directly:

.. code-block:: php

   $match = $page->textPage()->search('Total')[0];
   $page->render(dpi: 300, region: $match->rects[0])->savePng('/tmp/total.png');

The image matches that part of a whole-page render at the same DPI (to within a pixel at the edges)
and rotates with both the page's own rotation and ``rotation``, so width and height swap when the
combined rotation is 90° or 270°. The same size formula applies to the region; parts outside the
page come out as background. ``Bitmap::toPage()`` and ``toPixel()`` account for both
``rotation`` and ``region``.

A rectangle with no width or height throws ``\ValueError``, as does one that does not overlap the
page (touching its edge is not enough).

Limits (checked after rotation):

.. list-table::
   :header-rows: 1
   :widths: 50 50

   * - Limit
     - Value
   * - DPI
     - Greater than 0 up to 2400 (fractional values allowed)
   * - Pixels per side
     - 65,500 at most, the largest JPEG allows
   * - Pixels per image
     - 100 million at most
   * - Whole page at that DPI, with ``region``
     - 4,194,304 pixels a side at most, far beyond any real page
   * - JPEG quality
     - 1 to 100 (default 85)

Going over a limit throws ``\ValueError``. You cannot change the limits. With ``region``, the
65,500-pixels-a-side and 100-million-pixel limits apply to the region's image, so you can render a
small area at a DPI the whole page would not allow; the whole page at that DPI must still stay
within 4,194,304 pixels a side.

Output formats and channels:

.. list-table::
   :header-rows: 1
   :widths: 41 19 20 20

   * - Options
     - ``BitmapFormat``
     - PNG
     - JPEG
   * - none, or opaque ``background``
     - ``Bgrx``
     - RGB
     - RGB
   * - ``transparent``, or ``background`` alpha < 255
     - ``Bgra``
     - RGBA
     - RGB
   * - ``grayscale`` (opaque)
     - ``Gray``
     - grey
     - grey
   * - ``grayscale`` with ``transparent`` or alpha < 255
     - ``Bgra`` (grey channels)
     - RGBA
     - RGB

Alpha is straight, not premultiplied. JPEG has no alpha channel, so JPEG draws ``Bgra`` bitmaps
on white. ``grayscale: true`` passes ``FPDF_GRAYSCALE`` to PDFium for PDF content and converts any
coloured background or form widget to grey.

An explicit ``format`` overrides the
automatic layout: ``Gray``, ``Bgr`` and ``Bgrx`` ignore the alpha channel of ``background``
(keeping its RGB channels), while ``Bgra`` keeps an alpha channel even on an opaque background
(with alpha ``255``). Transparency cannot survive an opaque layout, so ``transparent: true``
with ``Gray``, ``Bgr`` or ``Bgrx`` raises a ``ValueError`` instead of returning a bitmap whose
background silently turned black. Passing
``format: BitmapFormat::Gray`` with ``grayscale: false`` converts the colour render to luminance,
which can differ by ±1 from ``grayscale: true``.

**Rendering with a matrix.**
   :php:meth:`Page::renderWithMatrix <Pdfium\\Page::renderWithMatrix>` draws the page through a
   :php:class:`Matrix <Pdfium\\Matrix>` into a ``$width`` × ``$height`` bitmap and clips to those
   bounds. The matrix starts from PDFium's 72-DPI top-left display coordinates (after the page's
   rotation and crop box), so ``Matrix::identity()`` with the bitmap size that ``render(dpi: 72)``
   produces matches ``render(dpi: 72, forms: false)``.

   .. code-block:: php

      $matrix = Pdfium\Matrix::identity()->scale(2, 2)->translate(-40, -60);
      $bm = $page->renderWithMatrix($matrix, 800, 600);

   Every entry and the determinant must fit in a 32-bit float, and the matrix must be invertible
   both as given and after rounding to 32-bit floats; singular or overflowed matrices throw
   ``\ValueError``. The same
   pixel-per-side (65,500), total-pixel (100 million) and ``memory_limit`` limits apply, and all
   shared display, background, smoothing and format options behave as in ``render()``. PDFium's
   matrix renderer does not draw form widgets or accept a ``ColorScheme``.

**Raw pixels.**
   Passing :php:meth:`Bitmap::pixels <Pdfium\\Bitmap::pixels>` directly to Imagick, GD or an OCR
   tool avoids a PNG round trip:

   .. code-block:: php

      $bm = $page->render(dpi: 150, transparent: true);

      // Imagick (tightly packed Bgra):
      $im = new Imagick();
      $im->newImage($bm->width(), $bm->height(), 'none');
      $im->importImagePixels(0, 0, $bm->width(), $bm->height(), 'BGRA', Imagick::PIXEL_CHAR, array_values(unpack('C*', $bm->pixels())));

      // GD (reading each opaque Bgrx pixel by stride):
      $opaque = $page->render(dpi: 150);
      $gd = imagecreatetruecolor($opaque->width(), $opaque->height());
      $raw = $opaque->pixels();
      $stride = $opaque->stride();
      for ($y = 0; $y < $opaque->height(); $y++) {
          for ($x = 0; $x < $opaque->width(); $x++) {
              $off = $y * $stride + $x * 4;
              imagesetpixel($gd, $x, $y, (ord($raw[$off + 2]) << 16) | (ord($raw[$off + 1]) << 8) | ord($raw[$off]));
          }
      }

      // OCR (1-byte grey pixels with grayscale: true):
      $gray = $page->render(dpi: 300, grayscale: true);
      // $gray->pixels() is width() * height() raw 8-bit luminance bytes (stride() === width()).

**Pixel and page coordinates.**
   :php:meth:`Page::render <Pdfium\\Page::render>` and
   :php:meth:`Page::renderWithMatrix <Pdfium\\Page::renderWithMatrix>` snapshot the page-to-pixel
   transform on the returned ``Bitmap`` without keeping the ``Page`` or ``Document`` alive.
   :php:meth:`Bitmap::toPage <Pdfium\\Bitmap::toPage>` and
   :php:meth:`Bitmap::toPixel <Pdfium\\Bitmap::toPixel>` keep returning that render's coordinates
   even after you rotate, crop or delete the page or unset the document.


.. _large-files:

Large files
-----------

``fromFile($path, lazy: true)`` opens a local file without reading it whole. The document keeps the
file open, and PDFium reads parts as it needs them.

Opening a well-formed file and counting its pages typically reads a few kilobytes; rendering a page
reads what that page uses. A damaged cross-reference table (the index of where each object is) can
still force PDFium to read the whole file while opening.

In one measurement, a 120 MB image-heavy file needed about 20 MB to open and render one page,
against about 140 MB when loaded whole. Linearising the file ("fast web view") made no difference.

**Local files only.**
   A path through a stream wrapper (``s3://``, ``ftp://``, ``data:``, ``php://``, ``phar://``, your
   own) throws :php:exc:`Pdfium\\UnsupportedException`. If PHP cannot use the wrapper (not
   registered or ``allow_url_fopen`` disabled), the call throws :php:exc:`Pdfium\\FileException`
   instead. ``open_basedir`` applies, and ``file://`` paths count as local.

   The extension does not support progressive reading while a remote file downloads; download it to
   a temporary file first and open that with ``lazy: true``.

**Modifying the open file.**
   Do not modify the file while the document exists: PDFium cannot detect changes and would read a
   mix of old and new bytes. Deleting or renaming the file is safe; the document keeps reading the
   open descriptor and the disk space stays allocated until PHP frees the document. Each lazy
   document holds one open file descriptor against the process limit.

**Memory and saving.**
   PDFium keeps what it has read in its own memory until PHP frees the document, so rendering every
   page or doing a full save grows PDFium's memory to about the file's size. Because
   ``memory_limit`` does not count PDFium's own memory, you can open and render files larger than
   ``memory_limit``.

   ``save()`` and ``toString()`` still build the whole output in PHP memory (counted against
   ``memory_limit``). A full save is roughly the file's size and an incremental save at least that,
   so saving a file larger than ``memory_limit`` throws :php:exc:`Pdfium\\MemoryException`.

**Saving over the open file.**
   You can save over the file a lazy document reads: saving writes a new copy and renames it into
   place, while the document keeps reading the old one. When the save would have to overwrite the
   file in place instead (see :ref:`pdfium-defaults`), it throws :php:exc:`Pdfium\\FileException`
   and leaves the file alone.

   This check covers every save the extension makes in the same request or thread, by any document
   or bitmap. It does not cover saves through a stream wrapper, or writes by other threads or
   processes.

**Read failures.**
   If the file is truncated or a read fails while the document is open, reads from the document
   (pages, text, bookmarks, links, attachment contents, ``javaScripts()``, page labels and sizes,
   ``pageMode()``, ``version()`` and ``hasValidCrossReferenceTable()``) may come back incomplete
   without an error, or fail like a damaged file. ``isLinearized()`` and ``trailerEnds()`` read the
   file's bytes directly and throw :php:exc:`Pdfium\\FormatException` instead.

   From then on, ``save()``, ``toString()``, ``extractPages()``, ``merge()`` and ``nUp()`` throw
   :php:exc:`Pdfium\\FormatException` rather than produce an incomplete copy. ``insertPages()``
   throws the same when either its source or target had a read failure; if only the source failed,
   it first removes any pages already copied into the intact target. If the target failed, its page
   order may be left undefined, as after a :ref:`failed edit <failed-edits>`.
   ``PageXObject::fromPage()`` throws it when its source had a read failure.


.. _fonts:

Fonts
-----

A PDF either carries its fonts or only names them. For a named font, PDFium looks in the system's
font directories and falls back to a built-in substitute when it finds nothing suitable. That is
never an error: a page can render with the wrong letter shapes or missing glyphs without any sign
from the extension.

Most PDFs name the 14 standard fonts (Helvetica, Times, Courier and their styles, Symbol and
ZapfDingbats) rather than embed them. PDFium draws Helvetica, Times and Courier with Arial, Times
New Roman and Courier New when it finds them in the font directories, and with its built-in fonts
otherwise.

The ini setting ``pdfium.font_paths`` lists the directories PDFium scans, separated by ``:`` like
``include_path``:

.. code-block:: ini

   pdfium.font_paths = /app/fonts:/usr/share/fonts:/usr/local/share/fonts

.. list-table::
   :header-rows: 1
   :widths: 25 75

   * - Aspect
     - Behaviour
   * - Value
     - **Replaces** PDFium's own directories. On Linux those are ``/usr/share/fonts``,
       ``/usr/local/share/fonts``, ``/usr/share/X11/fonts/Type1`` and
       ``/usr/share/X11/fonts/TTF``. List the ones you still want.
   * - Default
     - Empty, or a value with no directory (such as ``:``): uses PDFium's own directories.
   * - When read
     - Once, when PHP starts. Set it in ``php.ini`` or a file in its ``conf.d`` directory, or with
       ``-d`` on the command line. Restart PHP-FPM after changing it.
   * - Not honoured
     - ``ini_set()`` refuses it. A value set later, with ``php_admin_value`` in a PHP-FPM pool or
       an Apache virtual host, has no effect on PDFium, even though ``ini_get()`` and
       ``phpinfo()`` show it.
   * - Missing directory
     - Ignored, without a warning. Use absolute paths.
   * - Scope
     - The whole process: every document sees the same fonts.

In a container image with no fonts installed, copy the fonts your PDFs name into a directory and
list it here. Including Arial, Times New Roman or Courier New also changes how Helvetica, Times or
Courier text renders.


.. _writing-text:

Writing text
------------

Load a font into the document, create a :php:class:`TextObject <Pdfium\\TextObject>` with it, and
insert that into a page. The extension does not wrap, align or shape text, and it does not fall back
to another font.

**Choosing a font.**
   For most text, use a TrueType font and ``Font::load()`` with its defaults. The other loaders
   suit these cases:

   .. list-table::
      :header-rows: 1
      :widths: 34 32 34

      * - Font and text
        - Load it with
        - Limits
      * - TrueType, any text
        - ``Font::load()``
        - Characters that share a glyph can read back wrong; see **Shared glyphs** below.
      * - TrueType, plain ASCII without apostrophes or backticks
        - ``Font::load()`` with ``cid: false``
        - Loses most other characters; see **Lost characters** below.
      * - TrueType, any text that must read back exactly
        - ``Font::loadCidType2()``
        - You supply the character mapping and write with ``setCharcodes()``.
      * - Symbol font, such as Wingdings
        - ``Font::loadCidType2()``
        - Same as above. ``Font::load()`` does not work: with ``cid: true`` you get empty boxes and
          no text, and with ``cid: false`` the characters are drawn on top of each other, or as
          empty boxes once you subset the font.
      * - OpenType with CFF outlines (``.otf``)
        - ``Font::load()`` with ``FontType::TrueType``
        - With ``cid: false``, subsetting changes some characters, such as ``'`` into ``©``.
      * - Type 1
        - ``Font::load()`` with ``cid: false``
        - Loses the same characters as TrueType with ``cid: false``. With ``cid: true``,
          Poppler-based viewers show other letters.
      * - One of the 14 standard fonts
        - ``Font::standard()``
        - Not embedded. Western European text only, except ``Symbol`` (Greek letters and
          mathematical signs) and ``ZapfDingbats`` (signs such as ``✔``).

**Lost characters.**
   PDFium reports no error for a character it cannot write. With ``cid: true`` the character
   disappears; with ``cid: false`` or a standard font it reads back as ``ÿ``, or disappears.

   .. list-table::
      :header-rows: 1
      :widths: 30 70

      * - Font
        - Characters it loses
      * - Any
        - Characters the font does not have; those above ``U+FFFF``, such as emoji, even if it has
          them; line breaks, tabs and other control characters.
      * - ``Font::standard()``
        - Everything outside Windows-1252, the Western European encoding. Also the no-break space
          (``U+00A0``), common in formatted numbers, and the soft hyphen (``U+00AD``): replace them
          first. ``Symbol`` and ``ZapfDingbats`` lose everything outside their own character sets,
          including Latin letters.
      * - ``cid: false``
        - Almost all accented letters, other alphabets, and signs such as ``€`` and ``™``. The
          apostrophe and backtick get the wrong width, and other viewers can draw them as ``©`` and
          ``¡``.

   To check your text, save the document, open the result and compare its ``text()`` with what you
   set. Look at the page too: a character can read back right but be drawn blank.

**Shared glyphs.**
   Many fonts draw two characters with one glyph. Arial and Calibri do so for the space and the
   no-break space, and for the hyphen and the soft hyphen; Arial also for the semicolon and the
   Greek question mark. With ``cid: true``, PDFium can read such a character back as the other one,
   or drop it. The page looks right, but searching for or copying ``A-B`` fails.

**Fonts with the same name.**
   PDFium tells the fonts of a page apart by name and type only. If two different fonts share both,
   writing the page gives the second one's text the first one's encoding, and it can turn into other
   characters. This happens with:

   - two versions of one font;
   - one font loaded with both ``load()`` and ``loadCidType2()``;
   - ``Font::standard($doc, 'Helvetica')`` on a page that already has Helvetica text in another
     encoding, where accented letters change. Use a font from ``Font::load()`` there.

   The change appears once the page is written. Before that, ``TextObject::text()`` returns the
   right text.

**Existing text.**
   ``setText()`` on text already in a PDF uses that text's own font, which often holds only the
   glyphs the document needed. So does ``create()`` with a font from ``TextObject::font()``. If
   characters go missing, load the font again and create a new object with it.

**Replacement text.**
   In a tagged PDF, text can carry an ``ActualText`` entry in ``PageObject::marks()``.
   ``setText()`` and ``setCharcodes()`` do not change it: the page shows the new text, but
   ``text()``, searching and copying still give the old one, also in the saved file. Remove such an
   object and insert a new one from ``TextObject::create()``.

**Font size.**
   Set the size first, then the text, then any positions. If you call ``setFontSize()`` on an object
   that already has text, ``bounds()`` and the character positions stay as they were, and
   ``render()`` draws the characters in the new size at the old positions, so they can overlap. The
   saved file gets the right layout.

   Call ``setText()`` again to refresh them. Offsets from an earlier ``setPositions()`` are scaled
   with the size in the saved file, so set them again too.

**Character positions.**
   A wide gap between characters placed with ``setPositions()`` reads back as a space.

   On existing text with character or word spacing (``Tc``, ``Tw``), the saved file places the
   characters short of the positions you set, by the spacing, although the edited ``Page`` shows
   them right. No method reports the spacing, so place text with a new object from
   ``TextObject::create()`` instead.

**Outlined text.**
   After ``setRenderMode()`` with ``Stroke`` or ``FillStroke`` on an object from ``create()``, call
   ``setStrokeWidth()`` too. Until then ``render()`` leaves the outline out, although
   ``strokeWidth()`` returns ``1.0`` and the saved file shows it.


.. _font-subsetting:

Font subsetting
---------------

``Font::load()`` and ``loadCidType2()`` embed the whole font, often hundreds of kilobytes. Pass
``subsetFonts: true`` to ``save()`` or ``toString()`` to embed only the glyphs you used:

.. code-block:: php

   $doc->save('/tmp/stamped.pdf', subsetFonts: true);

The ``Document`` keeps the whole font, so you can add more text and save again. Incremental saves
work too.

**Fonts it does not shrink.**
   - fonts that were in the document when you opened it;
   - fonts loaded with ``FontType::Type1``;
   - a font you loaded that no text uses when you save, even if you ``unset()`` it;
   - a second copy of a font on the same page. You get one when you load a file twice, or when the
     page already holds the whole font from an earlier save. Reuse one ``Font``, and subset from the
     first save on.

**Copied pages.**
   Do not subset a document that ``extractPages()``, ``merge()`` or ``nUp()`` returned, or one that
   got pages from ``insertPages()``. PDFium counts every font in the copied pages as newly loaded
   and damages existing text without an error: text in symbol fonts, and text that shares a font (see
   **Fonts shared with other content** below).

   To stamp such a document, save it whole, open the result, then load your font and subset.

**Fonts shared with other content.**
   When a page's own text and a form XObject, annotation appearance or tiling pattern use one newly
   loaded font, or one that came in with ``PageXObject::fromPage()``, PDFium keeps only the glyphs
   the page's own text needs. The rest of the text loses its glyphs. For an annotation, load the
   font a second time; see :ref:`annotation-objects`.

**Stamping again.**
   If you embedded a subset with ``cid: false``, load the font with ``cid: true`` the next time you
   write on that page. With ``cid: false``, PDFium writes the new text with the old subset, and
   missing characters are invisible although ``text()`` returns them.


.. _text-positions:

Text positions
--------------

Positions are in the PDF's own coordinates: points (1/72 inch), with ``y`` growing upwards. On most
pages the origin (0, 0) is at the bottom left corner. The page's rotation is not applied.

To mark a character on an image from ``render()`` of a page with no rotation, measure from the top
left corner of the visible area, ``boundingBox()``:

.. code-block:: php

   $box = $page->boundingBox();
   $across = ($char->x - $box->left) * $dpi / 72;
   $down = ($box->top - $char->y) * $dpi / 72;

For a ``region`` image, measure from the region's top left corner instead:

.. code-block:: php

   $across = ($char->x - $region->left) * $dpi / 72;
   $down = ($region->top - $char->y) * $dpi / 72;

Or call :php:meth:`Bitmap::toPixel <Pdfium\\Bitmap::toPixel>`
(``$bitmap->toPixel($char->x, $char->y)``), which handles rotation and ``region`` renders
automatically.

Character indexes follow PDFium's count:

- A character PDFium adds, such as a space between words or a line break, has an index too. Its
  ``Char`` has ``generated`` set to ``true``.
- A character outside the Basic Multilingual Plane, such as an emoji, takes two indexes. The first
  ``Char`` has the whole character as ``text`` and the second has ``""``.
- When a word is hyphenated across two lines, PDFium joins it and no line break follows. The
  hyphen's ``Char`` has ``hyphen`` set to ``true`` and its ``text`` is ``"-"``, as in ``text()``.

A character PDFium cannot map to Unicode has an empty ``text``, and ``text()``, ``textIn()`` and
search matches leave it out. Joining every ``Char::$text`` usually gives the same string as
``text()``, except that ``text()`` and ``textIn()`` drop control characters. ``search()`` searches
what ``text()`` shows, so a match can span a character PDFium cannot map.


.. _navigation:

Navigation
----------

Link rectangles and quads, and the point you pass to ``linkAt()``, ``linkZOrderAt()`` or
``linkAnnotationAt()``, are in points, as for :ref:`text positions <text-positions>`, without the
page's rotation.

Those three methods test the point against each link's rectangle only. They ignore its quads and its
hidden flag, so a link that spans several lines is found anywhere in its bounding rectangle.

A broken outline can loop, with an entry pointing back to an earlier one. ``bookmarks()`` lists
each entry once: when it reaches one it already listed, it skips that entry and the rest of its
level. It also stops at 100 levels deep (entries at level 100 have no children), which is far
deeper than real outlines.

``findBookmark()`` throws :php:exc:`Pdfium\\FormatException` for an outline nested deeper than 100
levels, because PDFium's recursive search could crash on it. It returns the matched entry as
``bookmarks()`` does, but checks for loops only below that entry, so it can include a child that
``bookmarks()`` skipped as a repeat.

A bookmark or link has a plain destination, an action, or neither. If a PDF gives both, the action
wins. To find the page it leads to, read ``destination``:

.. list-table::
   :header-rows: 1
   :widths: 40 30 30

   * - The bookmark or link has
     - ``destination``
     - ``action``
   * - A plain destination
     - set
     - ``null``
   * - A ``"GoTo"`` action
     - set, equal to ``action->destination``
     - set
   * - Any other action
     - ``null``
     - set
   * - Neither
     - ``null``
     - ``null``

Action caveats:

.. list-table::
   :header-rows: 1
   :widths: 25 75

   * - Action type
     - Behaviour
   * - ``"GoTo"``
     - Always points into this document. When its page cannot be found, ``destination`` is ``null``.
   * - ``"GoToR"``, ``"GoToE"``
     - No ``destination`` (the target page is not available). ``filePath`` names the other file;
       for ``"GoToE"`` it is ``null`` when the embedded PDF is attached to this document.
   * - ``"URI"``
     - ``uri`` is not checked for encoding. PDF asks for 7-bit ASCII, but real files hold UTF-8 and
       other encodings, so validate it before using it as text.
   * - ``"Unsupported"``
     - Covers actions PDFium does not read (JavaScript, form submission, named actions like *next
       page*), with all other fields ``null``.


.. _javascript:

JavaScript
----------

``javaScripts()`` reads only the scripts in the document's ``/JavaScript`` name tree. It leaves
out:

- scripts chained after an entry with ``/Next``;
- scripts on page actions, links, annotations and form fields (those actions still have the type
  ``"Unsupported"``; use ``FormField::script()`` to read a field's keystroke, format, validate
  and calculate scripts);
- the document's open action (``/OpenAction``) and document actions (``/AA``, such as before
  closing or printing), which no method reads (``Page::openAction()`` reads only a page's).

An empty result therefore does not mean the file has no JavaScript. It also skips any entry that is
not JavaScript, or whose source is missing or is not a string or stream. An entry with an empty
source returns an empty ``script``.

The extension never runs anything; it only returns the source. Treat it as untrusted text. NUL
bytes in a name or script are kept so nothing is cut short.

PDFium reads a damaged script list (one that loops or nests too deeply) as far as it can follow it.
A crafted PDF of a few kilobytes can keep ``javaScripts()`` busy for minutes; see :ref:`timeouts`.


.. _attachments:

Attachments
-----------

**Deleting.**
   A saved PDF leaves out a deleted file that came with the loaded document, unless something else
   in the document still points to it (such as a FileAttachment annotation). A file you added since
   loading and then deleted stays in the saved PDF, unused.

**Ordering and stale objects.**
   PDFium keeps the list sorted by name, so adding or deleting a file can shift the indexes of the
   others. After either call, every :php:class:`Attachment <Pdfium\\Attachment>` from this list
   fetched earlier becomes stale and throws ``PdfiumException`` instead of reading a different
   file.

   To read a file again, call ``attachments()`` or ``attachment()`` for a new ``Attachment``, or
   use the one ``addAttachment()`` returned (it is not stale). To delete several files, see
   ``deleteAttachment()`` in :doc:`php_api`.

**Keys and macOS names.**
   Strictly, PDFium sorts and checks the list by a key it does not show. PDFium sets that key to
   the file name, but other tools may not, so two entries can have the same ``name()``, and
   ``addAttachment()`` can refuse a name that no ``name()`` shows.

   On macOS, ``name()`` shows each ``/`` in a file name as ``:`` and drops the leading ``/`` of a
   name starting with ``/Mac``, because PDFium converts file names to the platform's form.

**Editing attachments.**
   ``setContents()``, ``setDescription()`` and ``setStringValue()`` edit an attachment in place
   without touching the document's list, so no ``Attachment`` goes stale.

   ``setContents()`` writes a new embedded stream while keeping the file entry's name, description
   and ``AFRelationship`` (converting an external-file entry into an embedded one). If an entry is
   only a file name string with no dictionary, ``setContents()`` and ``setDescription()`` throw
   ``PdfiumException``.

   A PDF attachment can store both a plain name (``/F``) and a Unicode name (``/UF``), with a
   separate stream under ``/EF`` for each. PDFium writes the new stream for ``/F`` only and drops
   the ``/UF`` stream. If an attachment has ``/UF`` without ``/F``, ``setContents()`` succeeds, but
   the entry then reads as having no embedded file (even after saving: ``contents()`` returns
   ``null`` and ``hasKey()`` finds no key).

   After ``setContents()``, a non-incremental save omits the attachment's original bytes unless
   something else still references that stream. Bytes written since loading (by
   ``addAttachment()``, ``Annotation::setAttachment()`` or an earlier ``setContents()``) stay in
   the saved PDF, unused, as do original bytes in an incremental save.

**The ``/Params`` dictionary and ``CheckSum``.**
   An embedded file stores its size, dates and checksum in ``/Params``. ``setContents()`` writes a
   new ``/Params`` holding only ``Size``, ``CreationDate`` (current local time, no time zone) and
   ``CheckSum``, dropping ``ModDate`` and other keys (you can restore string keys with
   ``setStringValue()``). PDFium also drops the MIME subtype and ``/Type /EmbeddedFile``, so
   ``metadata()->subtype`` becomes ``null`` with no API to restore it; a PDF/A-3 or Factur-X
   validator may then report the type as missing.

   PDFium does not create ``/Params`` on demand: ``setStringValue()`` throws ``PdfiumException`` on
   a file that lacks one (``addAttachment()``, ``Annotation::setAttachment()`` and
   ``setContents()`` create one).

   ``setStringValue()`` writes a normal string for every key except ``CheckSum``. For ``CheckSum``,
   PDFium reads up to the first ``>``, keeps only hex digits, pads an odd count with ``0``, and
   stores a hex string: ``stringValue('CheckSum')`` returns uppercase digits in angle brackets (so
   ``'ab c'`` reads back as ``'<ABC0>'`` and no hex digits as ``'<>'``), while
   ``metadata()->checksum`` returns lowercase hex only when there are exactly 32 digits (an MD5
   checksum), and ``null`` otherwise. If another tool stored ``CheckSum`` as a plain string or name
   instead of a hex string, ``stringValue()`` decodes its raw bytes as text and
   ``metadata()->checksum`` is ``null``.

**Decoding and memory.**
   When PDFium cannot decode a file (damaged stream, or ``/RunLengthDecode`` decoding to 20 MB or
   more), ``contents()`` returns its bytes as stored, still compressed or encoded.

   PDFium decodes a file in its own memory (outside ``memory_limit``) before ``contents()`` can
   check the size, so a small compressed file that expands to gigabytes can exhaust process memory
   before the extension can throw ``MemoryException``. ``addAttachment()``,
   ``Annotation::setAttachment()`` and the ``Attachment`` setters also make PDFium copy what they
   write outside ``memory_limit`` (the bytes once, and text several times its size); if PDFium
   cannot allocate a copy, it ends the process.

**Limits.**
   ``addAttachment()``, ``Annotation::setAttachment()`` and ``setDescription()`` throw
   ``\ValueError`` for names or descriptions breaking the :ref:`accessibility` string rules.
   ``addAttachment()``, ``Annotation::setAttachment()`` and ``setContents()`` throw ``\ValueError``
   for ``$contents`` of 2 GiB or more (PDFium's signed 32-bit size limit; raising ``memory_limit``
   does not help).

**Damaged and large lists.**
   PDFium reads a damaged list (one that loops or nests too deeply) as far as it can follow it,
   ignoring entries past that point; ``addAttachment()`` throws ``PdfiumException`` on a list that
   nests too deeply.

   A crafted PDF of a few kilobytes can keep ``attachments()``, ``attachment()``,
   ``addAttachment()``, ``deleteAttachment()``, and an added file's ``index()`` busy for minutes
   (``attachmentCount()`` and the other ``Attachment`` methods stay fast); see :ref:`timeouts`.

   Ordinary large lists can be slow too: ``attachments()`` takes about two seconds for 20,000 files
   stored as a tree of 50-entry nodes, while a flat list stays fast.

**Annotation attachments and copied pages.**
   An ``Attachment`` from a FileAttachment annotation is separate from the document's list and has
   no index; see :ref:`annotations`. For what happens to attachments when splitting, merging or
   copying pages, see :ref:`copied-pages`.

.. _accessibility:

Accessibility
-------------

**Tagging and structure tree.**
   ``isTagged()`` reports what the document claims (``/Marked`` in its ``/MarkInfo``); it does not
   check for a usable structure tree.

   The extension does not expose the structure tree (headings, paragraphs, alternative text). As of
   ``chromium/8125``, PDFium walks ``/ParentTree`` with no depth limit or loop check, so a crafted
   file can crash PHP. The extension will expose it once PDFium bounds that walk.

**Reading language.**
   ``language()`` returns the language as PDFium reads it, without checking that it is a valid
   language tag. It returns ``null`` when the document has none, when it is empty, or when it is
   not text (a number, for example).

   What PDFium reads can differ from what the file stores:

   - It ends at the first NUL character. In a single-byte string, bytes 0x7F, 0x9F and 0xAD also
     count as NUL.
   - In UTF-16 or UTF-8, PDFium drops the escape character (U+001B) and anything between a pair of
     them.
   - A language stored as a name returns as text; one stored as a stream returns the stream's
     decoded contents.

**Setting language.**
   An empty string marks the language as unknown, and ``language()`` then returns ``null``; you
   cannot remove the entry.

   ``setLanguage()`` throws ``\ValueError`` for a value PDFium would read back wrongly;
   ``addAttachment()``, ``Annotation::setAttachment()`` and ``Attachment::setDescription()``
   enforce the same rules on names and descriptions. A value is refused if it:

   - contains the escape character (U+001B), or
   - starts with ``þÿ``, ``ÿþ`` or ``ï»¿`` (U+00FE U+00FF, U+00FF U+00FE, U+00EF U+00BB U+00BF) and
     contains only characters PDF can store as single bytes (most of ASCII and Latin-1, plus a few
     symbols such as ``€`` and ``•``), because a reader treats that prefix as a byte order mark.
     Including any other character (such as a Cyrillic letter) makes the value acceptable.

**Memory.**
   ``setLanguage()`` gives PDFium copies of the language several times its size outside
   ``memory_limit``; if PDFium cannot allocate them, it ends the process.

   PDFium decodes a language stored as a stream before ``language()`` can check its size, so a
   crafted PDF under a megabyte can exhaust process memory before the extension can throw
   ``MemoryException``. ``Document::metadata()`` has the same weakness. With untrusted PDFs, limit
   the process's memory from outside.

.. _signatures:

Signatures
----------

The list holds every signature field at the top of the form's field list, in order:

- It lists unsigned fields too, with ``null`` properties and an empty ``byteRange``. So
  ``signatureCount() > 0`` does not mean the document is signed; check for a non-``null``
  ``contents``.
- It does not list fields nested under another field, so it can miss a nested signature and make
  the document look unsigned. If the parent is a signature field itself, the list shows it as
  unsigned.
- It returns a field twice if the form lists it twice.

``byteRange`` offsets count bytes in the file or string you opened the document from; ``save()``
and ``toString()`` write a different file, so the offsets do not match it.

To find changes saved after a signature, compare its ``byteRange`` with ``trailerEnds()``. If the
byte range ends before the last trailer end, the signature does not cover what was saved after it.

The opposite does not hold. A byte range that reaches the last end can still miss changes, because
``trailerEnds()`` can miss ends. PDFium walks the file object by object from the start and stops at
the first object it cannot read. Its own incremental saves stop it too: for a file with
cross-reference streams, ``save()`` and ``toString()`` with ``incremental: true`` append an index
without ``endobj``, so ``trailerEnds()`` lists neither that save nor any later one.

You get one end for the original file and one per incremental save. A linearised file has one more,
for the trailer of its first page, so two ends alone do not prove a later save. ``isLinearized()``
helps in one direction only: ``true`` rules out a later save, while ``false`` proves nothing,
because adding even one byte after a linearised file's end turns it ``false``.

Line the numbers up before you compare them. Trailer ends count from the ``%PDF-`` header, but a
byte range counts from the start of the file. If the file has bytes before its header, add their
count to each end. PDFium also stores each end in 32 bits. In a file of 4 GiB or more, an end past
that point comes back reduced by a multiple of 4 GiB, and you cannot compare it.

Treat every value as untrusted input:

.. list-table::
   :header-rows: 1
   :widths: 25 75

   * - Property
     - What to expect
   * - ``byteRange``
     - Not checked against the file: numbers can be negative, point past its end or come in any
       number of pairs. Numbers that do not fit in 32 bits come back wrong, fractional parts are
       truncated, non-numbers read as 0, and an odd last number is dropped.
   * - any
     - An empty value, or one of the wrong type, reads as missing. That includes a ``subFilter``
       stored as a string instead of a name.
   * - ``contents``
     - The exception to the row above: a number or name comes back as its text, so
       ``/Contents 5`` gives ``"5"``. Keeps the zero bytes signers pad it with.
   * - ``subFilter``, ``time``
     - The file's bytes. Can hold NUL bytes or invalid UTF-8, which ``json_encode()`` and
       databases refuse.
   * - ``time``
     - The file's claim, not parsed. A signed time, if any, is inside ``contents``.
   * - ``reason``
     - Converted to UTF-8; ends at its first NUL character.
   * - ``docMdpPermission``
     - 2 when the file names a certification without a level. Fractional parts are truncated. A
       level outside 1 to 3, or a non-number, gives ``null``.

In an encrypted document, the PDF standard leaves ``/Contents`` unencrypted. PDFium reads it as
stored only when the signature dictionary has ``/Type /Sig``, or no ``/Type`` and ``/FT /Sig``. In
any other dictionary (including document timestamps with ``/Type /DocTimeStamp``), PDFium decrypts
``contents`` like every other string, garbling a correctly written one.

``signatures()`` gets slower with the square of the number of fields: about 3 seconds for 5,000
and a minute for 20,000. A small crafted file can reach that by listing one field many times.
``signatureCount()`` stays fast, so check it first on untrusted PDFs. ``max_execution_time`` stops
``signatures()`` between fields; until then, on ZTS PHP, other threads get ``BusyException`` (see
:ref:`timeouts`). For copied pages, see :ref:`copied-pages`.


.. _annotations:

Annotations
-----------

**Shared objects.**
   Edits stay in the loaded document until ``save()`` or ``toString()`` (see
   :ref:`pdfium-defaults`). Two ``Annotation`` objects for the same annotation see each other's
   changes, and so do two :php:class:`Page <Pdfium\\Page>` objects for the same page (from two
   ``page()`` calls): the other ``Page`` counts, reads and draws annotations you add, change or
   remove through the first, and an ``Annotation`` from one throws once you remove its annotation
   through the other. Page objects are the exception: each ``Annotation`` keeps the ones it has read;
   see :ref:`annotation-objects`.

**Adding.**
   ``addAnnotation()`` adds these 13 types: ``"Text"``, ``"Link"``, ``"FreeText"``, ``"Square"``,
   ``"Circle"``, ``"Highlight"``, ``"Underline"``, ``"Squiggly"``, ``"StrikeOut"``, ``"Stamp"``,
   ``"Ink"``, ``"Popup"`` and ``"FileAttachment"``. You can read and change other types (such as
   ``"Line"``, ``"Polygon"`` or ``"Widget"``), but not add them.

   A new annotation has only its type and rectangle. Give it what its type needs, and a colour with
   ``setColor()``:

   .. list-table::
      :header-rows: 1
      :widths: 45 55

      * - Type
        - Call
      * - Highlight, Underline, Squiggly, StrikeOut
        - ``addQuadPoints()`` for its quad points
      * - Ink
        - ``addInkStroke()`` for its strokes
      * - Link
        - ``setUri()`` for its URI
      * - FileAttachment
        - ``setAttachment()`` for its file

**Appearance streams.**
   A viewer draws an annotation from its appearance stream (read by ``appearance()``). An
   annotation can have one per mode: normal, rollover (under the pointer) and down (pressed). A
   new annotation has none.

   The next ``render()`` of a page with annotations (the default) generates a normal appearance for
   every annotation of these types that lacks one: ``"Text"``, ``"FreeText"``, ``"Square"``,
   ``"Circle"``, ``"Highlight"``, ``"Underline"``, ``"Squiggly"``, ``"StrikeOut"`` and ``"Ink"``.
   It skips annotations with ``FLAG_HIDDEN``. PDFium stores the generated appearance in the
   document, so a later ``save()`` includes it. Without that render, the saved PDF has no
   appearance for them and viewers that rely on it show nothing, so render the page once before
   saving when other viewers must display the annotation.

   Other types get no generated appearance: ``"Stamp"``, ``"FileAttachment"``, ``"Link"``,
   ``"Popup"`` (even one attached to another annotation), and types PDFium cannot add such as
   ``"Line"`` or ``"Polygon"`` (form fields are the exception; see **Form fields** below). A Stamp
   draws nothing until ``setAppearance()`` or ``appendObject()`` (see :ref:`annotation-objects`)
   gives it one; PDFium uses the annotation's rectangle as its bounding box, so the appearance draws
   in page coordinates.

   Once an annotation has a normal appearance stream (generated, made with ``setAppearance()``
   or ``appendObject()``, or written by another tool):

   .. list-table::
      :header-rows: 1
      :widths: 35 65

      * - Call
        - Effect
      * - ``render()``
        - Draws it as it is and does not generate a new one, except for a Widget on a form with
          ``/NeedAppearances true`` (see below).
      * - ``color()``, ``interiorColor()``
        - Return ``null``.
      * - ``setColor()``, ``setInteriorColor()``
        - Throw ``PdfiumException``, saying to call ``clearAppearance()`` first. The extension
          never drops an appearance on its own.
      * - ``setFontColor()``
        - Removes any existing ``/AP`` stream on a FreeText annotation so ``render()`` generates a
          new one; render the page before saving if viewers need one.
      * - ``addInkStroke()``, ``removeInkStrokes()``
        - Change the strokes, but ``render()`` keeps drawing the old ones.
      * - ``setRect()``
        - Accepted. ``render()`` draws the appearance in the new rectangle, except a Highlight,
          Underline, Squiggly or StrikeOut whose appearance PDFium generated (stays at its quad
          points).
      * - ``addQuadPoints()``, ``setQuadPoints()``
        - Change the areas, while ``render()`` keeps drawing the old appearance (also in a saved
          PDF) until ``clearAppearance()``. If PDFium generated the appearance for a text-markup
          type and the new bounding box no longer holds it, PDFium moves and stretches it to that
          box.
      * - ``setBorder()``
        - Removes appearance streams of every mode (including one written by another tool), with
          the same effect as ``clearAppearance()``.

   An empty normal stream counts too: ``appearance()`` returns ``null``, while ``hasKey('AP')`` is
   ``true``. Rollover and down streams alone do not count.

   ``clearAppearance()`` removes the appearance stream of one mode (and for the normal mode, the
   rollover and down ones too). The next render regenerates one only for the types listed above and
   for form fields; any other type (such as ``"Stamp"``, ``"Line"`` or ``"Polygon"``) is left
   without one and draws nothing.

**Font colour.**
   ``fontColor()`` and ``setFontColor()`` set up form support for the document (see
   :ref:`pdfium-defaults`). ``fontColor()`` reads the annotation's ``/DA`` (or a Widget's
   ``/Parent`` ``/DA``), falling back to ``/AcroForm``'s ``/DA`` when there is none (or, on
   FreeText, when ``/DA`` is empty). If the chosen ``/DA`` omits a colour, it returns ``null``;
   when neither the annotation nor ``/AcroForm`` has a ``/DA``, a FreeText annotation defaults to
   black (``0, 0, 0, 255``) while a Widget returns ``null``. Greyscale and CMYK colours convert
   to RGB with alpha ``255``.

   ``setFontColor()`` works only on FreeText annotations; PDFium refuses other subtypes,
   including Widget.

**Appearance stream encoding.**
   The extension reads and writes an appearance stream as a PDF text string. ``setAppearance()``
   stores it one byte per character in PDFDocEncoding when every character fits there; otherwise it
   stores the whole stream as UTF-16, which draws nothing. ``appearance()`` decodes the same way.
   Keep streams to ASCII: bytes above 0x7F written by another tool (such as UTF-8 text in a string)
   do not read back as stored.

**Removing.**
   Removing an annotation shifts later annotations down by one index; ``index()`` always returns
   the current index. Every ``Annotation`` for the removed annotation throws ``PdfiumException``
   from then on. Objects for the other annotations stay usable, as do ``FormField`` objects for
   other widgets (a ``FormField`` for a removed Widget throws). To remove several by index, work
   from the highest index down.

   A saved PDF omits a removed annotation and anything from the loaded document that only it used
   (such as its file). Anything still referenced elsewhere stays, such as an annotation named as a
   Popup's ``/Parent``, or the form field of a removed Widget.

**Links.**
   ``linkAt()``, ``linkZOrderAt()`` and ``linkAnnotationAt()`` cache a page's links on the first
   call to any of them for that page (through any ``Page`` object) for the lifetime of the loaded
   document. None of them sees links added afterwards with ``addAnnotation()``, while all three see
   a changed URI or rectangle on an already-cached link (reopening a saved PDF starts fresh):

   - ``linkAt()`` and ``linkZOrderAt()`` still find links removed with ``removeAnnotation()``,
     ``remove()`` or ``flatten()``.
   - ``linkZOrderAt()`` returns the annotation index the link had when the cache was built; after a
     removal, that index can point to another annotation or past the end.
   - ``linkAnnotationAt()`` returns the annotation itself (so its ``index()`` is current), and
     returns ``null`` for a link removed since, even if another link lies beneath it at that point.

   Use ``links()`` or ``Annotation::link()`` after adding or removing annotations; both read the
   page live.

**Linked annotations.**
   ``linkedAnnotation()`` returns only annotations in this page's annotation list, so ``index()``
   and ``remove()`` always work on what it returns. It returns ``null`` when the key points to:

   - an annotation of another page;
   - a dictionary in no page's list;
   - an annotation removed from this page;
   - a dictionary with no ``/Type /Annot`` (PDF makes that entry optional, so some files omit it).

   Take an annotation of another page from that page's ``annotations()``. A key pointing back to
   the annotation itself returns a second object for it.

**File attachments.**
   A FileAttachment annotation holds one file; read it with ``attachment()`` and replace it with
   ``setAttachment()``. To edit its bytes, description or ``/Params`` in place while keeping its
   name, call ``setContents()``, ``setDescription()`` or ``setStringValue()`` on that
   ``Attachment`` (see :ref:`attachments`). The file need not be in the document's attachment list,
   and the ``Attachment`` from the annotation throws from ``index()`` even when it is.

   That ``Attachment`` keeps the annotation alive and queries the annotation on each call, so it
   always reads the annotation's current file, including after ``setAttachment()`` or
   ``Annotation::setStringValue()`` with the key ``FS``. Adding or deleting a document attachment
   does not affect it. Once its annotation is removed from the page, its page is deleted, or the
   annotation has no file, the ``Attachment`` throws ``PdfiumException``.

   ``setAttachment()`` replaces the file in steps. If PDFium cannot store the contents or
   description, it has already dropped the previous file and cannot undo it; the
   ``PdfiumException`` says so, and the annotation keeps a file entry without that content. A saved
   PDF omits a replaced file that came with the loaded document, while a file set by an earlier
   ``setAttachment()`` stays in it, unused.

**Form fields.**
   You list, read, change and remove Widget annotations (form fields) like any other annotation.
   Removing a Widget only takes it off its page; its field stays in the document's form and in a
   saved PDF.

   After you change or remove a Widget, the next ``render()`` with form support (``forms: true``,
   or ``annotations: true`` with ``forms: null``) of each ``Page`` object reloads the page's form
   fields (as for a newly loaded ``Page``); changes to other annotations do not. That render, and
   the first such render of each ``Page`` object, generates an appearance stream for every field on
   the page that lacks one, and on a form with ``/NeedAppearances true`` replaces existing ones;
   :ref:`pdfium-defaults` says exactly which renders do this. A stream set with ``setAppearance()``
   on a Widget therefore lasts only until the next render with form support: saving before it
   writes your stream, saving after it writes PDFium's. On other forms, ``setAppearance()``
   streams stay, and fields on pages you do not render keep their appearances.

   ``render(forms: false)`` and ``renderWithMatrix()`` neither set up form support nor draw
   Widgets, but can still generate missing Widget streams under ``/NeedAppearances true``;
   :ref:`pdfium-defaults` has the exact conditions.

**Damaged lists.**
   PDFium reads a damaged annotation list as far as it can:

   - An entry that is not a dictionary (such as ``null`` or a reference to a missing object) counts
     in ``annotationCount()`` but is omitted from ``annotations()``; ``annotation()`` throws
     ``FormatException`` for it.
   - An ``/Annots`` that is not an array counts as no annotations.
   - An annotation listed twice gives two objects whose ``index()`` is its first position.
     ``remove()`` removes that entry (its object throws afterwards, while the others find the
     remaining entry); ``removeAnnotation()`` removes the entry at the given index and every object
     finds the remaining entry.
   - Unusable values read as missing: quad points with fewer than 8 numbers give none, an ink
     stroke that is not a list of coordinate pairs is empty, and a non-array border is ``null``.
   - A rectangle without exactly 4 numbers reads as ``0, 0, 0, 0``, and a colour with 5 components
     reads as black.
   - A looping ``/Popup`` or ``/IRT`` does not hang ``linkedAnnotation()``: each call follows one
     step.

**Not covered.**
   - Only the normal appearance has page objects you can read; for the rollover and down ones, use
     ``appearance()`` and ``setAppearance()``.
   - Annotation methods expose only a Widget's common properties; read a field's value, options and
     flags via ``formFields()`` (see :ref:`forms`).
   - PDFium has no API to remove a key, write a non-string dictionary value, or remove a single
     quad from quad points.


.. _annotation-objects:

Page objects in annotations
---------------------------

``Annotation::objects()`` lists the page objects of an annotation's normal appearance, for any type
of annotation. ``objectCount()`` and ``object()`` work as they do on a page. In a Stamp or an Ink
(``supportsObjects()``), you can also append, change and remove objects:

.. code-block:: php

   $stamp = $page->addAnnotation('Stamp', new Rect(100, 650, 300, 700));
   $stamp->appendObject($box);       // a new or removed object, as for Page::insertObject()
   $stamp->appendObject($text);

   $box->setFillColor(new Color(255, 240, 200));
   $stamp->updateObject($box);       // without this, the change is not drawn or saved

.. warning::

   - Do not append images, text or transparent objects to an appearance made by
     ``setAppearance()`` or another tool. They can disappear later; see :ref:`Lost images and text
     <appearance-resources>`.
   - Do not use ``removeObject()`` to redact. The removed data stays in the saved file; see
     :ref:`removed-annotation-data`.

**Writing changes.**
   A setter or a :ref:`content mark <content-marks>` edit on an annotation's object changes nothing
   on the page or in the file until you call ``updateObject()``. A replaced image can be drawn before
   that, but also needs ``updateObject()`` to reach the file. Changes you never write are lost, also
   when you call ``flatten()``.

   PDFium writes the whole appearance on every edit. ``updateObject()``, ``appendObject()`` and
   ``removeObject()`` therefore also write the pending changes to the annotation's other objects.

**Changed appearances.**
   An ``Annotation`` reads its objects once, at the first ``objects()``, ``objectCount()``,
   ``object()`` or edit, and keeps that copy. If the normal appearance changes another way after that,
   ``appendObject()``, ``updateObject()`` and ``removeObject()`` throw ``PdfiumException`` instead of
   overwriting the newer one. Get the annotation again and repeat the edit through it. Objects of the
   old ``Annotation`` do not work there, so list them again or create new ones:

   .. code-block:: php

      $stamp->clearAppearance();
      $stamp = $page->annotation($stamp->index());
      $stamp->appendObject($newText);   // not $text, which belongs to the old $stamp

   These count as a change:

   - ``setAppearance()`` and ``clearAppearance()`` for the normal mode, and ``setBorder()``, which
     removes the appearance;
   - ``setStringValue()`` with the key ``AP``, ``AS``, ``V`` or ``Parent``;
   - an edit through another ``Annotation`` object for the same annotation, or for one that shares its
     appearance;
   - for an annotation with a ``/V`` or ``/Parent``: setting ``V`` on any annotation, or changing a
     form field, even when the call fails. PDFium can select the :ref:`state <appearance-states>`
     from ``/V``.

**Hidden objects.**
   PDFium draws and writes an annotation's object even after ``setActive(false)``. Use
   ``removeObject()`` instead.

**Shared images.**
   When you replace an image the opened PDF already had, such as a logo in every stamp, PDFium draws
   the new one :ref:`everywhere it is used <shared-images>`. To change one annotation only, append a
   new image from ``ImageObject::create()`` and remove the old one. In an appearance from another
   tool, the new image :ref:`can disappear later <appearance-resources>`, so rebuild the drawing
   there.

**Position and size.**
   An appearance made by ``appendObject()`` or ``setAppearance()`` uses page coordinates and covers
   the rectangle the annotation has at that moment. Objects outside it are not drawn, so set the
   rectangle first. A later ``setRect()``, or ``Page::transform()`` with ``annotations: true``,
   stretches the drawing, including objects you append after it. To start over in the new rectangle,
   call ``clearAppearance()``, get the annotation again and append new objects.

   An appearance from another tool has its own coordinates, which often start at ``0, 0``.
   ``objects()`` reports positions in them, and an appended object must use them too. If the
   appearance has a ``/Matrix``, PDFium applies it to the new object as well, and can draw it rotated.

   Unlike ``Page::insertObject()``, ``appendObject()`` does not compute the ``bounds()`` of a newly
   created path, so they can stay ``0, 0, 0, 0``. Get the annotation again and read ``objects()`` for
   the right bounds.

**Shared appearances.**
   Two annotations can share one appearance, as stamps from other tools do. An edit through one shows
   on both. If you read the objects of both first, the second edit throws, so finish with one before
   you read the other.

   Page copies made in one call, such as ``extractPages([0, 0])`` or ``insertPages($doc, [0, 0])``,
   share appearances too. In most files they share the whole annotation, so ``setRect()`` on one also
   changes the other. To keep the copies apart, call ``insertPages()`` once for each.

**Refused content.**
   When the appearance or the new object holds :ref:`content PDFium would drop <page-write-back>`,
   the call throws ``UnsupportedException`` and changes nothing. Unlike on a page, hidden objects
   count, and you cannot remove the object that causes it. For content already in the appearance:

   .. list-table::
      :header-rows: 1
      :widths: 35 65

      * - Content
        - What you can do
      * - Clipping text
        - Call ``setRenderMode()`` with another mode, then ``updateObject()``.
      * - Tiling patterns
        - Call ``setFillColor()`` or ``setStrokeColor()``, then ``updateObject()``.
      * - Shadings, Type 3 text
        - Call ``clearAppearance()``, get the annotation again and append new objects.

   If several objects hold such content, change all of them before you call ``updateObject()``. For
   an object you want to append, make the same change, then call ``appendObject()``. You cannot append
   shadings or Type 3 text.

**Converted and lost content.**
   Every edit writes the appearance's colours as RGB and loses other content without an error, as
   :ref:`on a page <page-write-back>`. An object from a page can also :ref:`leave its layer and
   become visible <moving-content-marks>`.

.. _appearance-resources:

**Lost images and text.**
   Images, text and transparent objects that you append can be drawn and saved at first, and
   disappear later without an error. So can an image or opacity you set on an object and write with
   ``updateObject()``. This happens when the appearance has no ``/Resources`` of its own and the
   page has one, as most pages do:

   .. list-table::
      :header-rows: 1
      :widths: 45 55

      * - Appearance
        - Appended objects
      * - Made by ``appendObject()``, or by ``render()`` for an Ink
        - Safe
      * - Made by ``setAppearance()``
        - Can disappear
      * - From another tool
        - Can disappear; PDFium gives no way to tell

   PDFium lists the new images, fonts and opacity in the page's ``/Resources`` and drops them when:

   - you edit the page, before or after the append, and :ref:`PDFium writes it back
     <page-write-back>`. Images disappear, text gets another font, and transparent objects become
     opaque;
   - you call ``flatten()``, even on a page you did not edit. Images disappear, and fonts and opacity
     can too.

   To be safe, call ``clearAppearance()``, get the annotation again, and build the whole drawing with
   ``appendObject()``.

   Two more cases lose images, fonts and opacity taken from the page's ``/Resources``:

   - a ``setAppearance()`` stream that uses them by name loses them when the page is edited, even if
     you append nothing;
   - a form XObject without ``/Resources`` loses them as soon as you move it from the page to an
     annotation, whatever made the appearance.

**Many images.**
   A stamp built from many images gets slow and large, because each edit lists all of them again: 80
   small images took 2 to 3 seconds, against a few milliseconds on a page. You cannot interrupt the
   call. Combine the images into one ``Bitmap``, or spread them over several stamps. Text and shapes
   do not have this cost.

**Ink strokes.**
   PDFium draws an Ink from its strokes only while it has no appearance. If you append an object to an
   Ink that was never rendered, only that object is drawn, although ``inkStrokes()`` still returns the
   strokes. Call ``render()`` first: PDFium then generates an appearance from the strokes, and
   ``appendObject()`` adds to it.

.. _appearance-states:

**Appearance states.**
   An appearance can hold several states. ``objects()`` reads the selected one, and an edit changes
   that one and keeps the others. PDFium selects the state named by the first of these that is not
   empty:

   1. ``/AS``;
   2. ``/V``, or the ``/V`` of the ``/Parent`` when the annotation has none. If no state has that
      name, PDFium uses ``Off``;
   3. ``Off``.

   When the selected state does not exist, ``objects()`` is empty and ``appendObject()`` replaces all
   the states with the new object. PDFium does not fall back to ``Off`` when ``/AS`` names a missing
   state.

**Fonts.**
   If a page and its annotation need the same font and you save with ``subsetFonts: true``, call
   ``Font::load()`` once for each. With one shared ``Font``, the annotation's text :ref:`loses its
   glyphs <font-subsetting>`. PDFium saves a font used only in annotations whole.

**Reading text and images.**
   ``TextObject::text()`` throws ``PdfiumException`` for an annotation's object: PDFium reads
   text only from pages. ``ImageObject::iccProfile()`` returns ``null`` when the page has no
   ``/Resources`` dictionary, even if the image has a profile.

**Lifetime.**
   An annotation's object keeps its annotation, page and document open. It keeps working after
   ``Page::clip()`` and ``Page::transform()``, unlike the page's own objects. It throws
   ``PdfiumException`` once you remove its annotation, or flatten or delete the page.

   ``removeObject()`` destroys the object, so you cannot insert it elsewhere.


.. _removed-annotation-data:

Removed data
------------

``Annotation::removeObject()`` removes from the saved file only what the object wrote directly into
the appearance, such as the characters of a text. PDFium keeps everything the appearance lists in its
``/Resources``, also after ``flatten()`` or after you open the file and save it again:

- the data of a removed image and its mask, and of an image you replaced with ``setBitmap()`` and
  ``updateObject()``;
- the font of a removed text. If the file embeds only the characters it needs, the font shows which
  ones those were;
- everything inside a removed form XObject: its text, paths, images and nested forms;
- patterns, also one you replaced with ``setFillColor()``, and soft masks, with any text in them;
- content mark parameters kept in ``/Resources``, which can hold the text again as ``ActualText``.

Removed images also stay in memory until PHP frees the document.

**Objects on a page.**
   When you open a file and remove an image, a text or a form XObject from a page, or replace an image
   there, the next save leaves the old data out. If another page shares the ``/Resources``, the data
   stays until you edit that page too. Content mark parameters kept in the page's ``/Resources``
   always stay.

**Getting the data out.**
   Follow all of these steps to get a removed image, font or form XObject out of the file:

   1. Call ``clearAppearance()``, even if you want to ``remove()`` the annotation. Without it, a
      pop-up that belongs to the annotation can keep the data.
   2. Get the annotation again and append new objects for what you want to keep, or call ``remove()``.
   3. Edit every page, since the pages' ``/Resources`` can list the data too. An object that draws
      nothing is enough. Leave it on the page: if you remove it again, PDFium may not rewrite an empty
      page.

      .. code-block:: php

         foreach ($doc->pages() as $page) {
             $page->insertObject(PathObject::fromRect(new Rect(0, 0, 1, 1)));
         }

   4. Save without ``incremental: true``, which keeps the old data.
   5. If you added the removed image, font or form XObject after you opened the ``Document``, open the
      saved file and save it again, also without ``incremental: true``. The first file can still
      contain the data.

   Step 3 rewrites every page, with the losses listed in :ref:`page-write-back`, and can make
   :ref:`images and text in other annotations disappear <appearance-resources>`. When a page holds
   content PDFium cannot write, saving throws ``UnsupportedException``.

**What the steps leave.**
   - Data that something else in the document uses, such as the same image or font on a page.
   - Data in a ``/Resources``, or in one of its dictionaries such as ``/XObject``, that another
     annotation's appearance or a form XObject on a page shares, even if neither draws it.
   - Patterns, colour profiles and content mark parameters listed in a page's ``/Resources``, where a
     stamp from another tool can keep them.

   PDFium cannot tell you whether the data is gone. If it must not leak, check the saved file with
   another tool, or build a new document from rendered pages with ``Document::fromImages()``. That
   document contains only pictures of the pages, without text or annotations.


.. _forms:

Forms
-----

**Fields and widgets.**
   One or more widgets draw a field: a radio group has one per button, and a field can repeat on
   one page or across several. ``Page::formFields()`` returns a
   :php:class:`FormField <Pdfium\\FormField>` for each widget on that page, back to front, and
   ``controlIndex()`` and ``controlCount()`` place it among its field's widgets. List the other
   pages to reach widgets there. ``formFields()`` lists widgets even when the document has no
   ``/AcroForm`` or the field is missing from its ``/Fields``.

   Edits stay in the loaded document until ``save()`` or ``toString()``, and reading a form can
   generate appearance streams that a later save writes; see :ref:`pdfium-defaults`.

**Reading values.**
   ``value()`` returns the value PDFium stores as UTF-8, or ``""`` when there is none:

   .. list-table::
      :header-rows: 1
      :widths: 25 75

      * - Field
        - ``value()``
      * - Text field
        - Its text: a password field's in clear, and a rich-text field's plain ``/V`` rather than
          ``/RV``.
      * - Combo box
        - The selected option's export value, not its label. ``options()`` gives labels only.
      * - List box
        - With several options selected, only the first.
      * - Checkbox, radio group
        - The checked button's export value, or ``Off``. ``isChecked()`` tells one button's state.

   Field values are not page text: ``text()`` and ``search()`` find them only after ``flatten()``.

**Writing values.**
   ``setValue()`` passes text to PDFium as if typed:

   - a ``/MaxLen`` above 0 silently truncates longer text; compare ``value()`` when it matters;
   - a multi-line field stores ``\n``, ``\r\n`` and ``\r`` as ``\r\n``, a single-line field drops
     line breaks, and a tab becomes a space;
   - a character above U+FFFF (such as most emoji) is stored wrongly: U+1F600 reads back as U+F600.
     Such characters already in the document read correctly.

**Read-only fields.**
   Forms fill even when ``permissions()->fillForms`` is ``false``. PDFium still changes a read-only
   text field, combo box or list box (check ``flags()->readOnly`` to refuse), while ignoring a
   read-only checkbox or radio button so ``setChecked()`` throws ``PdfiumException`` ending in
   ``"; it is read-only"``.

**Field flags.**
   ``setFlags()`` reads the field's raw ``/Ff`` value, sets or clears only the bits you pass, and
   writes it back without regenerating an existing appearance stream. Unexposed PDF flags (such as
   ``Comb``, ``NoToggleToOff``, ``RadiosInUnison`` and field subtype bits) stay intact. Changes
   affect every widget sharing the field, such as a radio group.

**Font style.**
   ``fontSize()`` and ``fontColor()`` read the field's ``/DA`` entry, or the document's
   ``/AcroForm`` ``/DA`` when the field has no ``/DA``. If a field's own ``/DA`` omits a colour,
   ``fontColor()`` returns ``null`` rather than reading ``/AcroForm``'s colour. When the chosen
   ``/DA`` sets no font size or neither is present, ``fontSize()`` gives ``0.0`` (auto-size); it
   gives ``null`` only when PDFium cannot read it (such as an orphan widget) or the number is not
   finite.

   ``fontColor()`` follows the same colour rules as
   :php:meth:`Annotation::fontColor <Pdfium\\Annotation::fontColor>` (see :ref:`annotations`).
   ``FormField`` has no ``setFontColor()`` because PDFium sets font colour only on FreeText
   annotations.

**Scripts.**
   PDFium does not update calculated, formatted and validated fields when another field changes,
   and a field's own format script does not reshape what ``setValue()`` stores.
   ``FormField::script()`` reads ``/AA`` JavaScript (including scripts inherited from ``/Parent``)
   and never runs it; missing and empty scripts both give ``null``.

**XFA forms.**
   You read and fill the AcroForm fields of an XFA document like any others; the XFA data stays as
   it is. ``Document::formType()`` tells such documents apart.

   ``Document::xfaPackets()`` reads the raw ``/XFA`` packets in PDF order, even without XFA
   rendering support. It keeps duplicate names in an ``/XFA`` array, gives an empty ``$name`` for
   a single-stream ``/XFA`` entry, and skips entries whose name or content PDFium cannot read.
   ``$name`` keeps the raw bytes from the PDF string (not decoded to UTF-8); ``$content`` holds the
   decoded stream bytes.

**Combo boxes and list boxes.**
   ``select()`` replaces the selection, except in a list box with ``multiSelect``, where the other
   options keep their state. Selecting an already-selected option changes nothing.

   PDFium does not deselect a combo box's option, so ``select($i, false)`` on one throws "PDFium
   did not change the selection". ``setValue()`` works on a combo box with ``editable`` only, and
   selects the option whose export value equals the text (or none).

**Checkboxes and radio buttons.**
   Checking a radio button unchecks the others in its group. PDFium does not uncheck a radio button
   directly, so ``setChecked(false)`` on a checked one throws; check another button instead.

   Checkboxes of one field that share an export value change together, as do radio buttons with the
   same export value in a group with the PDF ``RadiosInUnison`` flag.

**Fields on several pages.**
   Filling rebuilds the appearance of every widget of the field on every page, so the saved file
   shows the new value with or without ``/NeedAppearances``.

   One exception while the document is loaded: once a second ``Page`` object for a page has drawn
   or listed its fields, the first one can stop showing fills made through other ``Page`` objects.
   Fetch that page again, or fill through a ``FormField`` from it.

**Flattening.**
   ``flatten()`` turns all of the page's annotations into page content, links and form fields
   alike. ``formFields()`` and ``links()`` are empty afterwards and the saved page has no form
   fields. You cannot undo it.

   ``linkAt()`` and ``linkZOrderAt()`` keep finding links they read before the flatten; see
   :ref:`annotations`.

   Without ``forPrint`` it drops annotations flagged hidden or invisible. With ``forPrint`` it
   keeps only those flagged for printing and not hidden.

   PDFium draws only annotations with an appearance stream into the page. In a document with an
   ``/AcroForm``, ``flatten()`` first builds the missing ones, so a field's value or check mark
   survives even when nothing read the form before.

   The ``Page`` you flatten through shows the new content. Objects made before do not:

   - a ``FormField`` throws "The form field is gone: its widget was removed or its page flattened";
   - an ``Annotation`` throws "The annotation was removed from its page";
   - a ``PageObject`` listed through that ``Page`` (or one sharing its copy) throws "The page object
     is gone: its page was flattened; list the objects again";
   - an attached ``Font`` from such a ``PageObject`` throws "The font is gone: its page was
     flattened; list the objects again";
   - an attached ``ContentMark`` from such a ``PageObject`` throws "The content mark is gone: its
     page was flattened; list the objects again";
   - a ``TextPage`` taken from that ``Page`` (or one sharing its copy) keeps the old text,
     though ``TextPage::textObject()`` throws ``PdfiumException``;
   - another ``Page`` for the same page lacks the flattened content: it renders the old fields or
     none, its ``text()`` and ``objects()`` lack the flattened content, its ``formFields()`` and
     ``links()`` are empty, and it cannot edit its objects (see :ref:`page-copies`). Fetch the page
     again with ``Document::page()``.

   A field repeated on other pages keeps its widgets there: they still read, fill and save. Until
   you reopen the saved document, their ``controlCount()`` and ``controlIndex()`` still count the
   flattened widgets. Flattening can also remove the document's ``/AcroForm`` even while other
   pages still have fields, so ``formType()`` then gives ``None``.

**Damaged forms.**
   The form methods read what PDFium can follow, and return a value or throw ``PdfiumException``:

   - a ``/Parent`` chain that loops or is very deep gives the name and type PDFium resolves, which
     can be ``""`` and ``Unknown``;
   - a widget PDFium cannot tie to a field (such as one with no ``/FT`` anywhere) is ``Unknown``:
     ``formFieldAt()`` does not find it, and its setters, ``controlIndex()`` and ``controlCount()``
     throw;
   - the form methods skip ``/Annots`` entries that are not annotations;
   - ``/Opt`` entries that are neither strings nor pairs give options with empty labels;
   - a ``/Rect`` with fewer than four numbers gives a rectangle of ``0, 0, 0, 0``.


.. _page-objects:

Page objects
------------

:php:meth:`Page::objects <Pdfium\\Page::objects>` lists what a page's content draws: text, paths,
images, shadings and form XObjects. They give a bounding box, a transformation matrix, colours,
line style, tiling patterns, clip paths, transparency and the content marks they sit in, and can
be edited. You can also create paths, images and text with
:php:class:`PathObject <Pdfium\\PathObject>`, :php:class:`ImageObject <Pdfium\\ImageObject>` and
:php:class:`TextObject <Pdfium\\TextObject>`. Annotations have page objects too; see
:ref:`annotation-objects` for what differs there.

**Coordinates.**
   An object on the page reports its bounds in page space, in points (see :ref:`text-positions`). A
   :php:class:`FormXObject <Pdfium\\FormXObject>` groups objects, and its children report their
   bounds and matrix in the form's own space. A child's ``bounds()`` already includes the child's
   own matrix, so apply only the form's matrix to put it on the page:

   .. code-block:: php

      $pageRect = $form->matrix()->applyToRect($child->bounds());

   ``$a->multiply($b)`` applies ``$a`` first, then ``$b``. A child's page matrix is
   ``$child->matrix()->multiply($form->matrix())``. For a form inside a form, apply the inner form's
   matrix first: ``$inner->matrix()->multiply($outer->matrix())->applyToRect($child->bounds())``.
   ``rotatedBounds()`` exists only on text and image objects, because PDFium reads it for no other
   type. PDFium reports no matrix for shading objects, so ``ShadingObject::matrix()`` throws
   ``FormatException``.

**Listing.**
   ``objects()`` is keyed by the index that ``object()`` takes, in drawing order (back to front).
   An entry PDFium cannot read is left out, so keys can skip numbers. Each call returns new
   objects, so two objects for the same content are not ``===`` or ``==``; compare what they read,
   such as ``bounds()``. Objects listed through ``Page``\ s on one copy share their state (see
   :ref:`page-copies`). A form lists its own objects the same way.

**Style.**
   The style methods read what PDFium reports, so some objects have no value:

   - Image and shading objects have no fill or stroke colour (``null``), except an image mask,
     which paints with the fill colour. PDFium gives image and shading objects a stroke width and
     dash phase of ``1.0``.
   - Text and path objects default to black when no colour is set; a form object reports the
     colour state active where it was drawn, not the colours of its children.
   - When PDFium reports none, ``strokeWidth()`` and ``dashPhase()`` read ``0.0``,
     ``lineJoin()`` reads ``LineJoin::Miter`` and ``lineCap()`` reads ``LineCap::Butt``.
   - ``fillPattern()`` and ``strokePattern()`` render tiling pattern fills and strokes to a
     :php:class:`Bitmap <Pdfium\\Bitmap>`, returning ``null`` when none is set or PDFium cannot
     render it (for example, an empty ``/BBox``); ``setFillColor()`` and ``setStrokeColor()``
     replace a pattern with a solid colour.
   - ``setDashPhase()`` changes the dash phase without replacing the dash lengths.

**Text and fonts.**
   :php:class:`TextObject <Pdfium\\TextObject>` reads text strings, font sizes, rendering modes,
   rendered bitmaps and :php:class:`Font <Pdfium\\Font>` handles. To create or change text, see
   :ref:`writing-text`.

   - ``TextObject::text()`` caches an internal ``FPDF_TEXTPAGE`` for one page per document, so
     reading every text object of a page loads its text once. Reading an object on another page
     closes it and loads that page's text, so go page by page rather than alternating between
     pages. Editing or rotating the page, or editing a content mark anywhere in the document, marks
     the cache stale, so the next ``text()`` call rebuilds it; write-back, reloading or freeing the
     page closes it immediately.
   - A detached ``TextObject`` (newly created, removed from its page or inside a removed
     ``FormXObject``) has no page to load text from, so ``text()`` throws ``PdfiumException``. An
     inactive object (``setActive(false)``) returns ``""``.
   - On PDFium ``chromium/8125``, ``FPDFTextObj_GetText()`` emits ``U+0002`` for joined hyphens
     and literal ``\002``, and ``U+FFFE`` for ``<FFFE>``. ``TextObject::text()`` normalises both:
     joined hyphens become ``"-"``, and other ``U+0002`` or ``U+FFFE`` characters are omitted to
     match ``Page::text()`` and ``TextPage::text()``.
   - ``TextObject::renderedBitmap()`` validates ``$scale`` before locking PDFium and checks the
     scaled outer bounds before calling ``FPDFTextObj_GetRenderedBitmap()``, rejecting sizes above
     65,500 pixels per side or 100,000,000 total pixels with ``\ValueError`` and ``w * h * 4`` bytes
     over ``memory_limit`` with ``MemoryException``. It returns ``null`` for whitespace-only text
     (``( ) Tj``), while invisible text (``3 Tr``) returns a transparent ``Bitmap``. Detached text
     objects still render.
   - ``Font::data()`` returns the decoded font program bytes for embedded fonts, substitute font
     bytes when a font is not embedded, and ``null`` when unavailable (such as Type 3 fonts, which
     report ``isEmbedded()`` as ``true`` because their glyph procedures live in the PDF).
   - ``Font::flags()`` returns the 19 defined ISO 32000-1 Table 123 bits masked to ``0x7FFFF`` by
     PDFium. :php:attr:`Char::$fontFlags <Pdfium\\Char::$fontFlags>` is unmasked.
   - ``Font::ascent()``, ``Font::descent()`` and ``Font::glyphWidth()`` normalise ``-0.0`` to
     ``0.0`` on input and output.
   - ``Font::glyphPath()`` returns the outline at size 1, because PDFium (``chromium/8125``) ignores
     the font size there. Multiply its coordinates by the font size to match ``Font::glyphWidth()``.
   - ``Font::glyphWidth()`` and ``Font::glyphPath()`` take a single valid UTF-8 character. PDFium
     maps it as a Unicode code point rather than a glyph index.
   - A ``Font`` from ``font()`` stays valid after its ``TextObject`` is removed and unset. While
     attached, it throws ``PdfiumException`` once its page is deleted, clipped, transformed or
     flattened or its position is unknown. It also throws if inserting its text object (or an
     enclosing form XObject) failed. The font of an annotation's text works as long as :ref:`its
     object <annotation-objects>`.

**Paths.**
   ``PathObject::segments()`` returns logical :php:class:`PathSegment <Pdfium\\PathSegment>`
   values in the path's own coordinate space (before ``matrix()`` is applied). Null, unreadable or
   non-finite entries are skipped. Every three consecutive finite ``BezierTo`` entries are grouped
   into one ``BezierTo`` segment carrying ``control1`` and ``control2``; a finite ``BezierTo``
   entry not followed by two readable finite ``BezierTo`` entries returns
   ``PathSegmentType::Unknown`` with ``null`` control points, and reading continues at the next
   entry. Any other unrecognised entry also returns ``PathSegmentType::Unknown``. Truncated ``c``,
   ``v`` or ``y`` operators in a PDF stream are padded with ``0.0`` by PDFium.

   In a loaded PDF, the ``h`` closepath operator emits an explicit closing ``LineTo`` segment with
   ``closes`` set to ``true``. When building a path in memory with ``PathObject::close()``, PDFium
   sets ``closes`` to ``true`` on the preceding segment and only materialises the closing
   ``LineTo`` once the document is saved and reopened.

   Newly created paths (:php:meth:`PathObject::create <Pdfium\\PathObject::create>`,
   :php:meth:`PathObject::fromRect <Pdfium\\PathObject::fromRect>`) start detached (see
   **Lifetime** below). Their default draw mode is invisible (``FillMode::None`` and
   ``isStroked()`` ``false``). ``bounds()`` stays ``0, 0, 0, 0`` while detached until
   ``Page::insertObject()``, ``setMatrix()`` or ``transform()`` computes it; appending segments with
   ``moveTo()``, ``lineTo()``, ``bezierTo()`` or ``close()`` does not recompute it.

**Images.**
   :php:class:`ImageObject <Pdfium\\ImageObject>` reads image bitmaps, streams, filters, metadata
   and ICC profiles, and creates or replaces image data:

   - ``bitmap()`` returns a :php:class:`Bitmap <Pdfium\\Bitmap>` at the image's native pixel
     dimensions, ignoring associated masks (``/SMask``, ``/Mask``) and the object's matrix. For a
     1-bit ``/ImageMask`` object, it returns the mask itself in ``BitmapFormat::Gray`` without its
     fill colour; ``renderedBitmap()`` applies the fill colour.
   - ``renderedBitmap()`` returns a :php:class:`Bitmap <Pdfium\\Bitmap>` in ``BitmapFormat::Bgra``
     at the object's transformed bounding-box size in points (rounded up to whole pixels), with its
     mask and its own matrix applied (in form space inside a ``FormXObject``, ignoring parent form
     transforms). Returns ``null`` for a degenerate matrix. Premultiplied alpha from PDFium is
     unpremultiplied to straight alpha.
   - Both bitmaps copy their pixels into PHP memory with no page transform (``toPage()`` and
     ``toPixel()`` return ``null``), so they do not keep the document or page alive.
   - ``rawData()`` returns the stream bytes as stored in the PDF; ``decodedData()`` returns them
     after PDFium decodes stream filters (it stops at image codecs such as ``DCTDecode``, returning
     the JPEG bytes unchanged). Both return ``null`` when the stream is missing or empty.
   - ``filters()`` returns the PDF filter names in the order they apply, or ``[]`` when
     unfiltered.
   - ``pixelWidth()`` and ``pixelHeight()`` return the image's pixel dimensions without reading
     its colour space or DPI.
   - ``metadata()`` returns an :php:class:`ImageMetadata <Pdfium\\ImageMetadata>` with pixel
     dimensions, DPI, bits per pixel, :php:class:`ColorSpace <Pdfium\\ColorSpace>` and
     marked-content ID. PDFium computes DPI from the image's own matrix (in form space inside a
     ``FormXObject``), and non-finite values are reported as ``0.0``. For ``DeviceCMYK`` images,
     PDFium reports ``bitsPerPixel`` as ``24`` (it decodes CMYK to RGB); for 1-bit ``/ImageMask``
     images, it reports ``bitsPerPixel`` as ``1`` and ``colorSpace`` as ``ColorSpace::Unknown``.
   - ``iccProfile()`` returns the decoded ICC profile bytes, or ``null`` when absent or when
     PDFium rejects the profile as invalid (even if ``colorSpace`` is ``ColorSpace::IccBased``).
   - On a detached image (removed from its page), ``pixelWidth()``, ``pixelHeight()``,
     ``rawData()``, ``decodedData()``, ``filters()``, ``bitmap()`` and ``renderedBitmap()`` still
     work. ``metadata()`` reports ``bitsPerPixel`` as ``null`` and ``colorSpace`` as
     ``ColorSpace::Unknown``, and ``iccProfile()`` returns ``null``, because PDFium needs a page
     handle to read the colour space.
   - Inline images (``BI`` … ``EI``) support the same getters as image XObjects.
   - :php:meth:`ImageObject::create <Pdfium\\ImageObject::create>` returns a detached, empty image
     bound to its ``Document``. Until you insert it, ``remove()`` throws ``PdfiumException``
     (``"The page object is not on a page"``). Until you load data, ``pixelWidth()``,
     ``pixelHeight()`` and ``metadata()`` throw ``FormatException``; ``rawData()``,
     ``decodedData()``, ``iccProfile()``, ``bitmap()`` and ``renderedBitmap()`` return ``null``;
     and ``filters()`` returns ``[]``.
   - If you insert an empty ``ImageObject`` onto a page, ``Page::render()`` and
     ``Page::renderWithMatrix()`` skip it, ``ImageObject::renderedBitmap()`` returns ``null``, and
     writing the page back drops it (see :ref:`page-write-back`). On the live ``Page``, the object
     keeps its ``isActive()`` state afterwards, because the extension hides active empty images
     only during each render call.
   - ``setBitmap()``, ``loadJpegString()`` and ``loadJpegFile()`` keep the object's matrix. See
     **Shared images** below for images used in several places.
   - ``loadJpegString()``, ``loadJpegFile()`` and JPEG paths in
     :php:meth:`Document::fromImages <Pdfium\\Document::fromImages>` embed bytes as
     ``/DCTDecode`` without re-encoding and without ``Bitmap``'s 100,000,000-pixel ceiling.
   - On PDFium ``chromium/8125``, ``FPDFImageObj_LoadJpegFileInline()`` returns ``true`` on invalid
     input without replacing the image. The extension validates the JPEG header with ``libjpeg``
     first. It rejects sides above 65,500 pixels and leaves any existing image intact on error.
     Data truncated or corrupted only after the SOS (start-of-scan) marker passes header
     validation, so PDFium may store or ignore it. When PDFium ignores it, an existing image is
     left unchanged, while an empty object or ``Document::fromImages()`` throws
     ``FormatException``.

.. _shared-images:

**Shared images.**
   PDFium keeps an image from the file once, even when several pages or annotations use it. When you
   replace it with ``setBitmap()``, ``loadJpegString()`` or ``loadJpegFile()``, all of them draw the
   new image at once.

   In the saved file, the others can still have the old image, even when you edit them for another
   reason. To replace it everywhere, do so through an object of each page and of each annotation, and
   call ``updateObject()`` on the annotations.

**Clip paths.**
   ``PageObject::clipPaths()`` returns the clip paths applied to an object, each as a list of
   ``PathSegment`` values (or ``[]`` when unclipped), using the same segment grouping and skipping
   rules as ``PathObject::segments()``. Coordinates are in page space for top-level objects (and
   for a ``FormXObject`` itself), or in the enclosing form's own space for objects inside a
   ``FormXObject``, with the current transformation matrix active at ``W n`` or ``W* n`` already
   baked in (a later ``cm`` does not affect them). PDFium may drop redundant enclosing clips and
   include a ``FormXObject``'s ``/BBox`` as an outer path when children extend outside it.

   ``Page::clip()`` clips a page's content to a ``Rect`` in place by prepending a rectangular clip
   path. Any pending ``PageObject`` edits on that ``Page`` are written back first: an unedited
   page (even one with :ref:`refused content <page-write-back>`) clips cleanly without rewriting
   its content, while an edited page with refused content throws ``UnsupportedException`` before
   inserting the clip path or invalidating existing ``PageObject``\ s. A ``MemoryException`` from
   allocating the clip path can still occur after pending edits have been written back. Clipping
   reloads the page handle, invalidating ``PageObject``\ s listed through that ``Page`` (or one
   sharing its edited copy) and attached ``ContentMark``\ s and ``Font``\ s taken from them, and
   marking other ``Page`` copies out of date (see :ref:`page-copies`).
   Annotations and form fields stay valid, and existing ``TextPage``\ s keep the pre-clip page,
   though ``TextPage::textObject()`` throws ``PdfiumException`` on those taken from that ``Page``
   (or one sharing its copy).

**Editing.**
   The setters change an object in place: ``render()`` and the getters show the change at once, and
   the file gets it when the page is written back (see :ref:`page-write-back`). Objects inside a
   :php:class:`FormXObject <Pdfium\\FormXObject>` cannot be edited, but the form object itself can.

**Removing and moving.**
   ``PageObject::remove()`` and ``Page::removeObject()`` take an object off its page and leave it
   detached. ``Page::insertObject()`` puts a removed object back on any page of the same document,
   or inserts a newly created ``PathObject`` (binding it to that document), ``ImageObject``,
   ``TextObject`` or ``FormXObject`` (already bound to that document). See the example at
   :php:meth:`Page::removeObject <Pdfium\\Page::removeObject>`.

   - After a remove or an insert, the indexes of later objects shift by one, while a list taken
     before keeps its old keys. Work with the objects, not the indexes.
   - Removing a text object or a form XObject puts the page's text pages out of date.
   - A removed object is freed with its last PHP reference: keep it if you want to insert it again.
   - Removed data can stay in the saved file; see :ref:`removed-annotation-data`.

**Lifetime.**
   An object on a page keeps its page and document alive; a removed object or a newly created
   ``ImageObject``, ``TextObject`` or ``FormXObject`` keeps its document alive; a newly created
   ``PathObject`` keeps neither alive until inserted. An object on a page follows its page through
   page edits, as the :php:class:`Page <Pdfium\\Page>` does:

   - Once the page is deleted, or a failed edit leaves its position unknown, every method throws
     ``PdfiumException`` with the :php:class:`Page <Pdfium\\Page>`'s own message (see
     :ref:`page-editing`).
   - Once ``clip()``, ``transform()`` or ``flatten()`` changes a page, objects listed through that
     ``Page``, or a ``Page`` sharing its copy, throw; see :ref:`page-copies`.


.. _stamping:

Stamping and transforming pages
-------------------------------

A :php:class:`PageXObject <Pdfium\\PageXObject>` is a page copied into a document for reuse, such as
a letterhead. ``Page::stamp()`` draws it over or under a page's content; see :doc:`introduction` for
an example. To insert it between other objects, pass ``toFormObject()`` to ``Page::insertObject()``.

**File size.**
   The document stores the page once per ``fromPage()`` call, so call it once and reuse the result.
   The copy stays in the saved file even if you never draw it. Opening that file and saving it again
   removes an unused copy.

**Copied content.**
   ``fromPage()`` copies a rotated or cropped page as displayed, with its bottom left corner at the
   origin. It leaves out annotations and form fields. To keep how they look, call ``flatten()`` on
   the source page first.

**Position.**
   ``stamp()`` uses the page's own coordinates and ignores its rotation. Unless ``$matrix`` corrects
   for it, the stamp appears rotated on a page whose ``rotation()`` is not ``0``, and shifted on a
   page whose crop box does not start at the origin.

   ``bounds()`` of a form object from ``toFormObject()`` is all zeros until you insert it or call
   ``setMatrix()`` or ``transform()``.

**Stamps under a page.**
   Many pages paint their whole background first, which hides a stamp under it.

**Stamps on a clipped page.**
   PDFium cuts some stamps to the clip rectangle when it saves the page, although ``render()`` on
   the edited ``Page`` shows them whole:

   .. list-table::
      :header-rows: 1
      :widths: 40 30 30

      * - Page clipped with
        - Stamp over it
        - Stamp under it
      * - ``clip()``
        - Cut
        - Cut
      * - ``transform()`` with ``$clip``
        - Whole
        - Cut

   To put a letterhead under a shrunken page, transform the page in its own document. Then stamp the
   letterhead and that page, in this order, on a new page. Here ``$source`` holds the page and
   ``$paper`` the letterhead:

   .. code-block:: php

      $half = new Matrix(0.5, 0, 0, 0.5, 0, 0);
      $source->page(0)->transform($half, new Rect(0, 0, 298, 421));
      $page = $doc->addPage(595, 842);
      $page->stamp(PageXObject::fromPage($doc, $paper, 0));
      $page->stamp(PageXObject::fromPage($doc, $source, 0));

**Writing back.**
   Stamping edits the page, so saving can refuse or lose some of the page's own content; see
   :ref:`page-write-back`. The stamp's content is kept. ``clip()`` and ``transform()`` alone do not
   rewrite the page's content.

**Moving annotations.**
   With ``annotations: true``, ``transform()`` moves the rectangles of annotations and form fields,
   except those of pop-ups. The quad points of links and highlights and the points of ink strokes,
   lines and polygons stay where they were. Set quad points with ``Annotation::setQuadPoints()``.

**Clipping and scaling.**
   Pass the matrix and the clip to one ``transform()`` call, or clip last. If you clip first and
   then apply a matrix, PDFium can save the content with the matrix applied twice after a later edit
   or stamp, although ``render()`` shows it right. The same happens without a clip on a page whose
   first content stream is empty.

**Shared content.**
   Pages can share content, and a change through one page then reaches the others:

   - ``clip()`` and ``transform()`` change every page with the same ``/Contents`` array;
   - a matrix also changes the tiling and shading patterns in the page's own resources, for every
     page that uses them. It does not change patterns in resources the page inherits.

   Transforming every page of such a document applies the matrix to the shared content once per
   page.

**Unbalanced graphics state.**
   If the page's content restores the graphics state (``Q``) more often than it saves it (``q``),
   ``transform()`` neither moves nor clips what follows the extra ``Q``. ``clip()`` does clip it.


.. _content-marks:

Content marks
-------------

:php:meth:`PageObject::marks <Pdfium\\PageObject::marks>` returns the marked-content sequences
around an object, outermost first. You can read the marks inside a ``FormXObject`` but not edit
them. PDFium does not check that a marked-content ID (MCID) is unique or matches the document's
structure tree.

**Shared marks.**
   PDFium shares marks between objects, so an edit through one object can change others:

   .. list-table::
      :header-rows: 1
      :widths: 50 50

      * - Objects
        - What they share
      * - In exactly the same marked sequences
        - The whole list: adding, removing or setting through one changes them all.
      * - In the same outer sequence, but only one is in an inner sequence
        - The outer mark's parameters. Adding and removing affect only one of the lists.
      * - Given the same mark with ``addExistingMark()``
        - That mark's parameters.
      * - Marked with the same named property list (``/P /MC0 BDC``)
        - The parameters, on every page and ``Page`` copy that uses the list.

   An object you remove, or move to another page, still shares marks with its old neighbours, so
   edits through it still change them.

   PDFium writes a change made through one page, or through a removed object, to another page only
   when that page is edited too. Named property lists, below, are the exception. Pages with several
   content streams have limits of their own; see :ref:`page-write-back`.

**Named property lists.**
   Parameters in a named property list belong to the document. The next save writes a change to them
   for every page, even if you delete the page you edited.

   PDFium saves such a mark by its list's name only, and each page or form XObject has its own
   names. If you put the mark on another page with ``addExistingMark()``, move its object there or
   into an annotation there, or share it from inside a ``FormXObject``, the next save can damage it:

   - if the new page does not have the name, the mark is lost;
   - if the name means another list there, the mark gets that list's parameters.

   An annotation from another tool can have its own names too, even on the same page.

   In all these places, add a new mark with ``addMark()`` and ``setParam()`` instead.

.. _moving-content-marks:

.. warning::

   Moving an object to another page, or into an annotation, can make hidden content visible. The
   ``OC`` mark that puts an object on a layer always uses a named property list, so the move can
   lose it. The object then shows in the saved file or, in an annotation, at once. Before you move
   an object, look for a mark named ``OC`` in ``marks()``. If there is one, use only the two moves
   below.

   These two moves keep the marks: within the same page, and into an annotation on that page whose
   appearance ``appendObject()`` made.

**Text.**
   ``setParam()`` stores a string's bytes as they are, and ``params()`` reads them back as UTF-8.
   Other PDF readers expect text such as ``/ActualText`` in PDFDocEncoding or in UTF-16BE with a
   byte-order mark, so use ``setParam()`` only for ASCII text. Write other text with
   ``setBlobParam()`` and read it with ``blobParam()``: ``params()`` returns garbage for UTF-16.

**Lengths.**
   PDFium saves names, keys and strings of any length, but cuts long ones when it reads a page. It
   keeps 32,767 bytes of a string, and 254 bytes of a mark name or parameter key as written, where a
   byte escaped as ``#20`` counts as three. The next edit of that page saves the cut value.

   In a named property list, strings are not cut and keys keep 255 bytes.

**Parameter types.**
   PDFium has getters for only some parameter types, so ``params()`` maps them like this:

   .. list-table::
      :header-rows: 1
      :widths: 40 60

      * - PDF value
        - PHP value
      * - String
        - UTF-8 ``string``
      * - Whole number in the 32-bit ``int`` range, except ``2147483647``
        - ``int``
      * - Any other number
        - ``float``
      * - Name, boolean, array, dictionary or indirect reference
        - ``null``

   PDFium keeps a number as a 32-bit float, so a ``float`` has about seven significant digits:
   ``10000000000.5`` reads as ``10000000000.0``. ``2147483647`` reads as ``float(2147483648)``,
   because PDFium's float and int getters cannot tell it from ``2147483648.0``. A whole number
   outside the 32-bit range reads wrongly when written without a decimal point: ``2147483649`` reads
   as ``int(-2147483647)``, ``4294967295`` as ``int(-1)`` and ``-2147483649`` as ``int(0)``. With a
   decimal point, such as ``3000000000.0``, it reads as a ``float``. PDFium saves whole floats
   without a decimal point, so ``setParam('K', 3e9)`` reads wrongly after a save.

**Parameter keys.**
   Keys come in PDFium's sorted order, not the file's. A numeric-string key, such as ``"1"``,
   becomes an ``int`` key, as PHP arrays do. A parameter with an empty key (``/``) is left out. A
   key that is not valid UTF-8 may be left out, or kept cut short with a ``null`` value:
   ``/Bad#FF`` reads as ``"Bad" => null``.


.. _page-copies:

Several Pages for one page
--------------------------

Each ``Page`` works on its own copy of the page's content and objects; annotations are shared.
While a page has edits not yet written back, ``Document::page()`` and ``pages()`` return a
``Page`` on the edited copy, which shares those edits. Otherwise they load a new copy.

Only one copy of a page can hold object edits: a ``PageObject`` setter, a content mark edit,
``remove()``, ``Page::removeObject()``, ``Page::insertObject()``, ``Page::stamp()``,
``Page::clip()``, ``Page::transform()`` or ``Page::flatten()``. Through any other copy, these throw
``PdfiumException``:

- while another copy has edits not yet written back: edit through that ``Page``, or save first;
- once another copy was written back, clipped, transformed or flattened: call
  ``Document::page()`` again. After clipping, transforming or flattening through another ``Page``
  sharing the copy, listing objects and ``TextPage::textObject()`` throw too.

Rotation, boxes, annotations and form fields can still be changed through any copy, and reading
an out-of-date copy shows the content as it was loaded.


.. _page-write-back:

Writing back edited pages
-------------------------

PDFium cannot write everything on a page back. The extension refuses to write an edited page when
it can detect a loss; other losses happen without an error. A page that was not edited is never
rewritten.

**When pages are written.**
   Edits stay in memory until one of these calls writes the edited pages it needs:

   - ``Document::save()`` and ``toString()``: every edited page;
   - ``Page::flatten()``: that page;
   - ``Page::clip()`` and ``Page::transform()``: that page;
   - ``PageXObject::fromPage()``: the page it copies;
   - ``nUp()`` and ``merge()``: every edited page of the documents they read;
   - ``insertPages()`` and ``extractPages()``: the edited pages they copy.

   Dropping the ``Page`` keeps its edits. Freeing the ``Document``, deleting the page, or a
   :ref:`failed edit <failed-edits>` that leaves its position unknown drops them. When writing
   fails, the call does nothing and the page stays edited.

   Only the page's own objects are rewritten. Everything inside a form XObject is kept.

**Refused content.**
   An edited page is not written when its own objects include:

   - shading objects (``sh``);
   - text in a Type 3 font;
   - clipping text (render modes 4 to 7);
   - a tiling pattern colour that a path, text or image mask paints with.

   The call throws ``UnsupportedException`` naming the page and the content. Hidden objects do not
   count. Remove or hide those objects, or replace a pattern with ``setFillColor()`` or
   ``setStrokeColor()``.

   Clipping text hides parts of the objects drawn after it. Once you remove it, hide it or give it
   another mode with ``setRenderMode()``, the page can be written, but without that clip: the saved
   file shows those objects in full, while ``render()`` on the edited ``Page`` still clips them.

**Converted colours.**
   Every fill and stroke colour of an edited page's own objects is written as RGB, with 8-bit
   precision. The page looks the same, but CMYK, grey, spot, ICCBased, Lab, Indexed and CalRGB
   colours all become RGB. Colours set inside a form XObject are kept.

**Lost content.**
   These are lost without an error when an edited page is written back:

   - inline images (``BI`` … ``EI``) among the page's own objects;
   - soft masks, overprint and other graphics state, apart from opacity and blend mode;
   - shading pattern colours (written as white) and tiling patterns PDFium cannot draw (grey);
   - character and word spacing (``Tc``, ``Tw``), the miter limit, the rendering intent and
     flatness;
   - inline font dictionaries in the page's resources: their text falls back to a standard or
     substitute font;
   - pattern colours, font, spacing and render mode that a form XObject inherits from the page;
   - images, fonts and opacity that a form XObject or an annotation's appearance takes from the page's
     ``/Resources``, having none of its own; see :ref:`the warning for annotations
     <appearance-resources>`.

   To keep such content, do not edit its page.

**Pages with several content streams.**
   Every stream of an edited page is rewritten, so all of them lose the content above. Each object
   goes back into the stream it came from, so a change in drawing order across streams is lost. An
   object moved in from another page can end up on top of the page even when inserted at index
   ``0``.

   The exception is a stream whose objects have no colours, such as one with only images: it is
   rewritten only when you edit one of its own objects. Until then its :ref:`content marks
   <content-marks>` can go wrong:

   - its objects lose any mark that started in an earlier stream;
   - a shared mark changed through another stream keeps its old state there;
   - a mark that this stream opens but does not close still applies to later streams. Once an edit
     rewrites those, their objects have the mark twice, or once after ``removeMark()``.


.. _page-editing:

Page editing
------------

Page edits stay in the loaded document until ``save()`` or ``toString()`` (see
:ref:`pdfium-defaults`) and leave ``metadata()`` unchanged, except that ``insertPages()`` sets the
producer (see ``insertPages()`` in :doc:`php_api`).

**Held pages.**
   A :php:class:`Page <Pdfium\\Page>` taken before an edit keeps working on the same page, and
   ``index()`` reports where that page is now. So do the ``Annotation``, ``FormField``,
   ``PageObject``, attached ``ContentMark`` and attached ``Font`` objects of the page: a fill, for
   instance, reaches the page at its new position.

   Once you delete the page, the ``Page`` and every ``TextPage``, ``Annotation``, ``FormField``,
   ``PageObject``, attached ``ContentMark``, attached ``Font`` and annotation ``Attachment`` made
   from it throw ``PdfiumException`` ("The page was deleted from its document") from every method,
   ``index()`` included. After a failed edit that leaves the page order undefined (see below), they throw
   ``PdfiumException`` saying their position is unknown instead (a page deleted before that still
   says it was deleted).

   The extension reads bookmarks, links and destinations from the document on each call. Most
   destinations follow their page and become ``null`` once you delete it, though in some files a
   destination names a fixed page number that stays the same after an edit (so it can then point to
   another page, or become ``null``).

**Iterating while editing.**
   A ``PageIterator``, and so ``foreach ($doc as $page)``, continues by index, like a loop over an
   array that changes under it:

   .. list-table::
      :header-rows: 1
      :widths: 55 45

      * - Edit during the loop
        - Effect
      * - Delete the current page or one before it
        - Skips the next page
      * - Add or insert pages before the current one
        - Sees a page again
      * - Move a page from one side of the current position to the other
        - Can do both

   To delete several pages, go from the highest index down:

   .. code-block:: php

      for ($i = $doc->pageCount() - 1; $i >= 0; $i--) {
          if ($i % 2) { $doc->deletePage($i); }
      }

**Inherited page attributes.**
   A PDF stores pages in a page tree where a group can set a shared rotation, media box, crop box
   or resources (fonts and images). Pages in that group inherit those attributes unless they set
   their own. ``rotation()``, ``width()``, ``height()`` and ``boundingBox()`` reflect inherited
   values, while box getters return ``null`` for an inherited box.

   .. list-table::
      :header-rows: 1
      :widths: 22 78

      * - Method
        - Inherited attributes
      * - ``addPage()``
        - Sets the new page's own rotation to 0, and gives it its own crop box matching the page
          size if the group's crop box would clip it.
      * - ``insertPages()``
        - Copies what the source page has or inherits from its own tree. A copy without its own
          rotation or crop box inherits from the group it lands in; one still without a media box
          uses its crop box or US Letter.
      * - ``movePages()``
        - Moving a page into another group switches its inherited rotation, boxes and resources to
          the new group's (moving to the end inherits from the root of the tree).

   To preserve a page's size and rotation across ``movePages()``, read them beforehand and set them
   afterwards along with its media and crop boxes. For an inherited box, the getter returns
   ``null``, so fall back to ``boundingBox()``:

   .. code-block:: php

      $page = $doc->page($i);
      $r = $page->rotation();
      $media = $page->mediaBox();
      $crop = $page->cropBox();
      $shown = $page->boundingBox();
      $doc->movePages([$i], $to);
      $moved = $doc->page($to);
      $moved->setRotation($r);
      $moved->setMediaBox($media ?? $shown);
      $moved->setCropBox($crop ?? $shown);

   You cannot set inherited fonts and images, so a moved page that inherited resources may draw or
   extract text differently.

   A ``Page`` held from before a move reports the new ``rotation()`` but keeps its old ``width()``,
   ``height()`` and ``boundingBox()``, and ``render()`` draws it at the old size, until you call
   ``setRotation()`` or a box setter on a ``Page`` at its index. ``Document::page()`` returns a
   ``Page`` with the current size.

**Sizes and box sides.**
   PDFium stores page sizes and box sides as 32-bit floats, so ``addPage()``, ``nUp()`` and the box
   setters round inputs to the nearest float (clamping values beyond float range to about
   ``±3.4e38``). They validate the rounded values and refuse a size that rounds to 0 or a box whose
   opposite sides become equal.

.. _failed-edits:

**Failed edits.**
   ``\ValueError``, ``\TypeError``, ``UnsupportedException``, ``MemoryException`` and
   ``BusyException`` come before PDFium changes anything, so the document stays as it was. When
   PDFium itself fails, the edit method throws ``PdfiumException``:

   .. list-table::
      :header-rows: 1
      :widths: 55 45

      * - Message
        - Held pages
      * - Short: "Cannot delete the page at index 2", "Cannot add a page" or "Cannot import
          pages"
        - Keep working.
      * - Ends in "the document's page order is now undefined; load the document again", as every
          failed ``movePages()`` message does
        - May have moved. Every held page throws.

.. _damaged-page-trees:

**Damaged page trees.**
   When a file's page tree is damaged, an edit can throw, and a saved file can differ from what the
   document showed (fewer or other pages, or pages that fail to load) even when no edit threw.
   Check the saved file, reload the document after an error, or repair the file with another tool
   first. A held ``Page`` never silently moves to another page; the edit throws instead.

   - **Missing pages:** a file can claim more pages than it has. ``pageCount()`` reports the larger
     number, ``page()`` throws ``FormatException`` for missing pages, and deleting, moving or
     copying one throws.
   - **Duplicate pages:** a page listed at two indexes is changed at both by ``setRotation()`` and
     box setters, while a ``Page`` held at the other index keeps its old size (as after a move).
     Edit its objects through one index only: edits through the other are lost without an error.
   - **Looping page tree:** moving pages, ``addPage()`` and ``insertPages()`` can throw when the
     page tree points back into itself.


.. _memory-limit:

Memory limit
------------

When PHP runs out of ``memory_limit``, it normally stops with a fatal error. This extension checks
first and throws :php:exc:`Pdfium\\MemoryException` instead, so you can catch it. With
``memory_limit = -1`` the extension checks nothing.

Rough memory needed:

.. list-table::
   :header-rows: 1
   :widths: 42 58

   * - Call
     - Memory
   * - ``fromFile()``
     - The size of the file; nothing with ``lazy: true``.
   * - ``render()``, ``renderWithMatrix()``
     - About 7 bytes per pixel in ``Bgrx``, 8 in ``Bgra`` (``transparent: true``, translucent
       ``background`` or explicit ``Bgra``), 6 in ``Bgr`` and 5 in ``Gray``.
   * - ``text()``
     - About 8 bytes per character.
   * - ``textIn()``, ``textInEach()``
     - About 30 bytes per character on the page, whatever the rectangles, and about 600 bytes per
       rectangle.
   * - ``chars()``
     - About 600 bytes per character returned.
   * - ``search()``
     - About 8 bytes per character on the page, 10 bytes per byte of the needle, and about 500
       bytes per match.
   * - ``webLinks()``
     - About 500 bytes per result.
   * - ``permanentId()``, ``changingId()``
     - The length of the identifier.
   * - ``trailerEnds()``
     - About 20 bytes per trailer end.
   * - ``bookmarks()``
     - About 2 KB per entry, 5 bytes per character of its title, and the length of its URI or file
       path.
   * - ``findBookmark()``
     - About 80 bytes per outline entry, plus what ``bookmarks()`` needs for the entry found and
       its children.
   * - ``openAction()``, ``closeAction()``
     - About 1 KB, and the length of the URI or file path.
   * - ``javaScripts()``
     - About 100 bytes per script and 5 bytes per character of each name and script.
   * - ``links()``, ``linkAt()``, ``Annotation::link()``
     - About 2 KB per link, 256 bytes per quad, and the length of its URI or file path.
   * - ``attachments()``
     - About 130 bytes per attachment.
   * - ``Attachment::contents()``
     - The size of the file. See :ref:`attachments` for PDFium's own copy.
   * - ``extractPages()``, ``insertPages()``
     - 4 bytes per index given.
   * - ``movePages()``
     - 12 bytes per index moved.
   * - ``annotations()``
     - About 150 bytes per annotation.
   * - ``Annotation::quadPoints()``
     - About 256 bytes per quad.
   * - ``Annotation::vertices()``, ``inkStrokes()``
     - About 140 bytes per point, and for ``inkStrokes()`` 128 bytes per stroke.
   * - ``Annotation::addInkStroke()``
     - 8 bytes per point.
   * - ``signatures()``
     - About 250 bytes per signature field and per byte-range pair, plus the size of each
       contents, time and sub-filter, and about 5 bytes per character of each reason.
   * - ``formFields()``
     - About 100 bytes per annotation on the page.
   * - ``FormField::options()``
     - About 150 bytes per option and 5 bytes per character of the labels.
   * - ``Document::xfaPackets()``
     - About 220 bytes per packet, plus 2× the byte length of each packet's name and content.
   * - ``Page::objects()``, ``FormXObject::objects()``, ``Annotation::objects()``
     - About 200 bytes per object.
   * - ``TextObject::text()``
     - About 2.5× the UTF-16LE byte length of the text object's string (5 bytes per UTF-16 code
       unit).
   * - ``TextPage::textObject()``
     - One object wrapper (about 64 bytes on 64-bit) when the record exists; otherwise also the
       document's object record table growth for the object and any enclosing ``FormXObject``
       ancestors.
   * - ``Font::baseName()``, ``Font::familyName()``, ``Font::data()``
     - About 32 bytes plus the byte length of the name or font program.
   * - ``PageObject::dashArray()``
     - About 36 bytes per dash length.
   * - ``PageObject::marks()``
     - About 150 bytes per mark.
   * - ``ContentMark::name()``, ``params()``
     - About 100 bytes per parameter, and 5 bytes per character of the name, keys and string values.
   * - ``ContentMark::blobParam()``
     - The byte length of the value.
   * - ``PathObject::segments()``, ``PageObject::clipPaths()``, ``Font::glyphPath()``
     - About 170 bytes per segment and 90 bytes per point (3 points for ``BezierTo``, 1
       otherwise), plus the outer array for ``clipPaths()``.
   * - ``Page::insertObject()``, ``Page::stamp()``, ``Annotation::appendObject()``
     - About 40 bytes per slot when adding a newly created object grows the document's object table.
   * - ``TextObject::setText()``
     - 2 bytes per UTF-16 code unit.
   * - ``TextObject::setCharcodes()``, ``setPositions()``
     - 4 bytes per element.
   * - String getters: ``pageLabel()``, ``Attachment::name()``, ``metadata()``,
       ``Attachment::stringValue()``, ``Annotation::stringValue()``, ``appearance()``,
       ``language()``, ``FormField::name()``, ``alternateName()``, ``value()``, ``exportValue()``,
       ``script()``
     - About 5 bytes per character.
   * - String setters: ``addAttachment()``, ``Annotation::setAttachment()``,
       ``Attachment::setDescription()``, ``Attachment::setStringValue()``,
       ``Annotation::setStringValue()``, ``setAppearance()``, ``setLanguage()``,
       ``FormField::setValue()``
     - 2 bytes per character of the text, name or description.
   * - ``Bitmap::create()``, ``Bitmap::fromPixels()``, ``Bitmap::pixels()``,
       ``PageObject::fillPattern()``, ``PageObject::strokePattern()``,
       ``ImageObject::bitmap()``, ``ImageObject::renderedBitmap()``,
       ``TextObject::renderedBitmap()``
     - ``stride() * height()`` bytes.
   * - ``Bitmap::fromPngString()``, ``Bitmap::fromPngFile()``
     - ``stride() * height()`` bytes plus ``height()`` row pointers (8 bytes each on 64-bit) while
       decoding, plus the file bytes for ``fromPngFile()``.
   * - ``Bitmap::fromJpegString()``, ``Bitmap::fromJpegFile()``
     - ``stride() * height()`` bytes plus one temporary row buffer for colour images (4 bytes per
       pixel for CMYK/YCCK, 3 for RGB/YCbCr), plus MCU-rounded DCT coefficient buffers (2 bytes per
       sample across each component's MCU blocks) for progressive or multi-scan JPEGs, plus the file
       bytes for ``fromJpegFile()``.
   * - ``ImageObject::loadJpegFile()``
     - The size of the file.
   * - ``ImageObject::setBitmap()``, ``ImageObject::loadJpegString()``,
       ``ImageObject::loadJpegFile()``
     - One pointer (8 bytes on 64-bit) per loaded page when more than 64 pages are loaded.
   * - ``Document::fromImages()``
     - 16 bytes per entry (on 64-bit) for the input list, plus one entry at a time: for a JPEG,
       the file bytes until its page is appended; for a PNG, the file bytes together with the
       decoded bitmap and row pointers during decoding, then the decoded bitmap until its page is
       appended.
   * - ``ImageObject::rawData()``, ``ImageObject::decodedData()``,
       ``ImageObject::iccProfile()``
     - About 32 bytes plus the length of the returned bytes.
   * - ``ImageObject::filters()``
     - About 32 bytes per filter for the list, plus about 32 bytes and the length of each filter
       name.
   * - ``toPng()``, ``toJpeg()``, ``toString()``, ``save*()``
     - The size of the output.

PDFium keeps some data in its own memory, outside ``memory_limit``:

- a ``TextPage`` keeps its text until you ``unset()`` it;
- ``TextObject::text()`` keeps an internal ``FPDF_TEXTPAGE`` for the last page read in each
  document, until ``text()`` reads another page or follows an edit, or until the page is written
  back, reloaded or freed;
- a font you load stays until PHP frees the document;
- edited pages stay until they are written back, and removed or newly created page objects until
  they are inserted or destroyed;
- ``setValue()``, ``setChecked()`` and ``select()`` load every page holding a widget of that field
  while they run.

PDFium also builds form field values, and text passed to ``setValue()``, in its own memory. A value
of hundreds of megabytes can exhaust process memory before the extension can throw
``MemoryException``.

Rendering a page also leaves its decoded images in PDFium's memory, outside ``memory_limit``, for as
long as the page stays loaded: a 1000 × 1000 RGB image takes about 3 MB. When rendering many pages,
``unset()`` each ``Page``, and everything that keeps it loaded, before the next.

.. note::

   A :php:class:`Bitmap <Pdfium\\Bitmap>` holds its pixels in PHP memory for as long as it lives:
   ``stride() * height()`` bytes (4 bytes per pixel for ``Bgrx`` and ``Bgra``, 3 for ``Bgr``, 1 for
   ``Gray``). They count towards ``memory_limit`` and show in ``memory_get_usage()``, so keeping
   many large bitmaps can make the next ``render()`` throw ``MemoryException``. Save or encode a
   bitmap and ``unset()`` it when you are done.


.. _timeouts:

Timeouts
--------

Crafted PDFs of a few kilobytes can keep ``javaScripts()``, ``attachments()``, ``attachment()``,
``addAttachment()``, ``deleteAttachment()``, and an added attachment's ``index()`` busy inside
PDFium for minutes. The extension cannot detect such files, and PHP's ``max_execution_time`` cannot
interrupt PDFium while a single call runs (``signatures()`` checks ``max_execution_time`` between
fields):

- On NTS PHP, PHP kills the process ``hard_timeout`` seconds (2 by default) after the time limit
  runs out, without running shutdown functions.
- On ZTS PHP, the time limit takes effect only when PDFium returns, and other threads get
  ``BusyException`` meanwhile.

With untrusted PDFs, run this work under an external timeout that can kill the worker, such as
PHP-FPM's ``request_terminate_timeout``.


.. _threads:

Threads
-------

The extension supports NTS and ZTS PHP. PDFium is not thread-safe, so on ZTS only one thread per
process can use it at a time.

A call made while another thread is using PDFium throws :php:exc:`Pdfium\\BusyException` and does
nothing, so you can safely retry. To render in parallel, use several processes, for example
PHP-FPM workers.

- ``Bitmap`` methods (including ``fromPngString()``, ``fromPngFile()``, ``fromJpegString()`` and
  ``fromJpegFile()``) never throw ``BusyException``.
- ``Document::fromImages()`` acquires the PDFium lock to create the document before opening any
  stream, then drops it while reading each file, validating JPEG headers and decoding each PNG,
  and re-acquires it to append each page. Contention on an append throws ``BusyException`` after
  the current and earlier streams have already been read, so avoid non-replayable streams (or
  decode them into ``Bitmap`` instances, which drops JPEG passthrough and enforces ``Bitmap``
  limits).
- ``fromFile()`` reads the file before it checks. For a stream you cannot read twice, such as
  ``php://stdin``, read it into a string yourself and retry with ``fromString()``.
- ``ImageObject::loadJpegFile()`` checks editability before opening the stream, then releases the
  PDFium lock while reading it and validating the JPEG header. Contention when it re-acquires the
  lock throws ``BusyException`` after the stream has been read, so buffer non-replayable streams
  and pass the bytes to ``loadJpegString()``.
- Freeing a document, page, text page, page iterator, attachment, annotation, form field, page
  object, page XObject, content mark or font, and ``PageIterator::next()`` and ``rewind()``, never
  throw it, but may wait for the other thread to finish.
- Do not ``pcntl_fork()`` while another thread may be using PDFium. The child would find PDFium
  busy forever and hang when it frees a document or page.
