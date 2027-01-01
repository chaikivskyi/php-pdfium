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
  :php:class:`Annotation <Pdfium\\Annotation>`, :php:class:`FormField <Pdfium\\FormField>` or
  :php:class:`PageImage <Pdfium\\PageImage>` from it;
- any :php:class:`PageXObject <Pdfium\\PageXObject>` copied into it.

A ``TextPage``, ``Annotation``, ``FormField`` or ``PageImage`` also keeps its page loaded. An
``Attachment`` from an annotation keeps that annotation alive.

A document from ``fromString()`` keeps its string in memory, and one from ``fromFile(lazy: true)``
keeps its file open.

These do **not** keep a document alive:

- a :php:class:`Bitmap <Pdfium\\Bitmap>` rendered from one of its pages;
- a document made from it with ``extractPages()``, ``merge()`` or ``nUp()``, or a document you
  copied its pages into with ``insertPages()`` or ``PageXObject::fromPage()``. These copy the pages,
  so you can free the source right away.

To free a document early, ``unset()`` it and every page, text page, iterator, attachment,
annotation, form field and page image you took from it, and every ``PageXObject`` you copied into
it.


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
  ``insertPages()``, ``merge()``, ``nUp()``, ``PageXObject::fromPage()``, ``trailerEnds()`` and
  ``isLinearized()`` throw :php:exc:`Pdfium\\FormatException`; see :ref:`large-files`.

**In-memory edits.**
   Every mutating method (page edits, drawing text, shapes or images, stamping, attachments,
   language, annotations, form filling and flattening) changes only the loaded document, never the
   file or string it came from. Call ``save()`` or ``toString()`` to write the changes out.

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
        - Copied by ``extractPages()``, ``merge()``, ``insertPages()`` and one-per-sheet ``nUp()``.
          For ``extractPages()``, ``merge()`` and one-per-sheet ``nUp()``, the result has no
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
   - the extension was built without extended-attribute support (``sys/xattr.h``).

   A process killed during a save can leave a partial file whose name starts with ``.pdfium-`` next
   to the target. You can delete it. When it is PHP's hard timeout (``hard_timeout``) or hard memory
   limit that ends the process, PHP deletes the file itself (from 8.2.37, 8.3.38, 8.4.29, 8.5.14
   and 8.6.1).

   Where the filesystem can reserve the space first, a full disk leaves the file untouched;
   elsewhere (macOS, ZFS, NFS, copy-on-write filesystems) a failed write can leave it damaged. A
   failed write deletes the half-written file if the save created it. Through stream wrappers
   (``ftp://``, ``s3://``, your own), a failed write deletes nothing; cleanup is up to the wrapper.
   From PHP 8.6, a save also fails, as ``file_put_contents()`` does, when the wrapper has no
   ``stream_flush()`` or it does not return ``true``; earlier versions ignore it.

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
        - The source's version, or 1.7 for a document from ``create()``, ``fromImages()``,
          ``extractPages()``, ``merge()`` or ``nUp()``. PDFium ignores out-of-range values without
          an error.

   PDFium converts nothing in the document to suit an older version, and an incremental save keeps
   the original header (so ``version`` applies only when the save falls back to a full copy). A
   full save of a PDF 2.0 file writes ``%PDF-2.0`` unless you pass a ``version`` from 10 to 17;
   ``version: 20`` is outside the range and ignored.

**File identifiers.**
   Every save, full or incremental, writes a new changing identifier (see ``changingId()``), so two
   saves of the same document are normally not byte-identical. An incremental save keeps the
   permanent identifier. Compare documents by their content, not their bytes.

**Generated appearance streams.**
   PDFium sets up form support for a document the first time any of these happens:

   - a page renders via ``render()`` with ``forms: true``, or with ``annotations: true`` and
     ``forms: null`` (the default);
   - you call ``Page::formFields()``, any ``FormField`` method, or ``Page::flatten()`` on a
     document whose ``formType()`` is not ``FormType::None``;
   - you call ``Annotation::fontColor()`` or ``Annotation::setFontColor()``.

   Whenever a page renders with ``annotations: true`` or ``forms: true``, PDFium builds the page's
   annotation list and generates missing appearance streams for most annotation types, so a later
   ``save()`` or ``toString()`` includes them. On a form with ``/NeedAppearances true``, that also
   generates missing Widget appearance streams, even for ``render(forms: false)`` when
   ``annotations: true``; only a render with form support (``forms: true``, or
   ``annotations: true`` with ``forms: null``) also replaces the Widget streams that already
   exist. And ``render(annotations: false, forms: true)`` still generates missing streams for
   non-widget annotations, without drawing them.

   Only ``render(annotations: false)`` (with ``forms: false`` or ``forms: null``) leaves the
   document's appearance streams untouched.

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
     - Transparent background (``background`` overrides the colour, though ``transparent: true``
       with an opaque ``format`` still throws ``\ValueError``)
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
     - Custom background :php:class:`Color <Pdfium\\Color>`, overriding ``transparent`` for the
       background colour
   * - ``target``
     - ``RenderTarget::Screen``
     - ``RenderTarget::Print`` sets ``FPDF_PRINTING``: draws print-only annotations, skips
       screen-only ones
   * - ``format``
     - ``null`` (auto-selected)
     - Explicit :php:class:`BitmapFormat <Pdfium\\BitmapFormat>`; opaque formats ignore the alpha
       channel of ``background`` (keeping RGB), and with ``transparent: true`` they raise a
       ``ValueError``
   * - ``maxWidth``, ``maxHeight``
     - ``null`` (sized by ``dpi``)
     - Scales the image to fit that many pixels; see below

The image size is ``points × dpi / 72``, rounded, and at least 1 pixel; width and height swap
when ``rotation`` is ``90`` or ``270``. An A4 page (595.28 × 841.89 points) at 150 DPI gives
1240 × 1754 pixels.

For a thumbnail or preview, give the size in pixels instead of ``dpi``:

.. code-block:: php

   $page->render(maxWidth: 400, maxHeight: 400)->savePng('/tmp/preview.png');   // A4: 283 × 400

The image is as large as fits inside both limits, or inside the one you give, and keeps the page's
proportions to the nearest pixel. A small page is scaled up. The limits apply to the finished image,
after rotation, and with ``region`` to the region's image. On a page whose width or height is 0, the
limit for that side is ignored; if no other is given, the image is sized at 150 DPI. ``dpi`` together
with either of them throws ``\ValueError``.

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
     - Greater than 0 up to 2400 (fractional values allowed); no limit with ``maxWidth`` or
       ``maxHeight``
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
   * - ``transparent`` (without an opaque ``background``), or ``background`` alpha < 255
     - ``Bgra``
     - RGBA
     - RGB
   * - ``grayscale`` (opaque)
     - ``Gray``
     - grey
     - grey
   * - ``grayscale`` with ``transparent`` (without an opaque ``background``) or ``background`` alpha < 255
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
background silently turned black. Passing ``format: BitmapFormat::Gray`` with ``grayscale: false`` converts the colour render to
luminance, which can differ by ±1 from ``grayscale: true``.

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
   :php:meth:`Page::render <Pdfium\\Page::render>` snapshots the page-to-pixel transform on the
   returned ``Bitmap`` without keeping the ``Page`` or ``Document`` alive.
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

   A full save is roughly the file's size and an incremental save at least that. ``toString()``
   builds all of it in PHP memory and throws :php:exc:`Pdfium\\MemoryException` when it would not
   fit under ``memory_limit``.

   ``save()`` can write more than ``memory_limit``. It keeps up to 2 MB in PHP memory and puts
   anything larger in a temporary file in PHP's ``sys_temp_dir`` before writing it to the target. If
   it cannot write the temporary file, it continues in PHP memory and throws
   :php:exc:`Pdfium\\FileException` when the output does not fit.

   A target that lives in PHP memory still has to fit there: ``php://memory``, or ``php://output``
   with output buffering on. If the output does not fit, PHP stops with a fatal error.

   When ``save()`` replaces a local file by renaming (see :ref:`pdfium-defaults`), it writes the new
   file next to the old one and does not use ``sys_temp_dir``.

**Saving over the open file.**
   You can ``save()`` over the file a lazy document reads: it writes a new copy and renames it into
   place, while the document keeps reading the old one. When the save would have to overwrite the
   file in place instead (see :ref:`pdfium-defaults`), it throws :php:exc:`Pdfium\\FileException`
   and leaves the file alone.

   This check covers every save the extension makes in the same request or thread, by any document
   or bitmap. It does not cover saves through a stream wrapper, or writes by other threads or
   processes.

**Read failures.**
   If the file is truncated or a read fails while the document is open, reads from the document
   (pages, text, bookmarks, links, attachment contents, ``javaScripts()``, page labels and sizes,
   ``version()`` and ``hasValidCrossReferenceTable()``) may come back incomplete without an error,
   or fail like a damaged file. ``trailerEnds()`` and ``isLinearized()`` read the file's bytes
   directly and throw :php:exc:`Pdfium\\FormatException` when their own read fails.

   After any read failure other than one in ``isLinearized()``, ``save()``, ``toString()``,
   ``extractPages()``, ``merge()`` and ``nUp()`` throw :php:exc:`Pdfium\\FormatException` rather
   than produce an incomplete copy (a failed ``isLinearized()`` read does not block later saves).
   ``insertPages()`` throws the same when either its source or target had a read failure; if only
   the source failed, it first removes any pages already copied into the intact target. If the
   target failed, its page order may be left undefined, as after a
   :ref:`failed edit <failed-edits>`. ``PageXObject::fromPage()`` throws it when its source had a
   read failure.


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

:php:meth:`Page::fonts <Pdfium\\Page::fonts>` tells you which fonts the text on a page uses. A font
whose ``embedded`` is ``false`` is one PDFium has to substitute, so how that text renders depends on
the fonts the machine has; an embedded font draws from the document. For a font that is not
embedded, ``familyName`` names the substitute PDFium picked, such as ``Chrom Sans OTF`` for
Helvetica with its built-in fonts.

**What the list holds.**
   - One entry for each font object that text uses, form XObjects included, in the order text first
     uses them. Two font objects with the same name give two entries. A font the page only lists in
     its resources, or one only annotations use, is left out.
   - ``baseName`` keeps a subset prefix such as ``ABCDEF+``. PDFium passes the name's bytes
     through, so a damaged file can give a name that is not valid UTF-8, and it cuts a PDF name at
     255 bytes.
   - ``weight`` is ``0`` when PDFium does not know it, as for a standard font that is not embedded.
     Without ``/FontWeight`` in the font descriptor, PDFium estimates it from ``/StemV``.
   - A Type 3 font reports ``embedded`` as ``true``, with an empty ``familyName``.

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

:php:meth:`Page::drawText <Pdfium\\Page::drawText>` draws one line of text onto a page in
unrotated page points (y upwards). It does not wrap, align or shape text, and it does not fall back
to another font.

.. code-block:: php

   $page->drawText('Page 1 of 10', x: 500, y: 20, size: 9, color: new Pdfium\Color(0, 0, 0));

   // Non-Latin text (such as Ukrainian) needs a TrueType or OpenType font file:
   $page->drawText('Привіт', x: 72, y: 700, size: 18, fontFile: '/tmp/DejaVuSans.ttf');

   // Searchable OCR layer over a scan:
   $page->drawText('Invoice 1042', x: 72, y: 700, size: 12, fontFile: '/tmp/DejaVuSans.ttf', invisible: true);

   // Watermark behind the page's content:
   $page->drawText('DRAFT', x: 150, y: 300, size: 96, color: new Pdfium\Color(220, 220, 220), rotation: -45, under: true);

**Fonts and caching.**
   - Without ``$fontFile``, ``$font`` picks one of the 14 standard PDF fonts (default
     ``'Helvetica'``). They are not embedded and cover Windows-1252 (Western European) only, except
     ``Symbol`` and ``ZapfDingbats``.
   - With ``$fontFile``, the extension reads the TrueType or OpenType file through PHP streams and
     embeds it as a CID font for Unicode text.
   - Loaded fonts are cached on the ``Document``, so repeated ``drawText()`` calls with the same
     font name or file reuse one handle.

**Missing characters.**
   PDFium does not report which characters a font cannot encode:

   .. list-table::
      :header-rows: 1
      :widths: 30 70

      * - Font
        - What happens
      * - Standard font (default)
        - Characters outside Windows-1252 (such as Ukrainian in ``Helvetica``), ``U+00A0``
          (no-break space) and ``U+00AD`` (soft hyphen) are silently omitted. Text made only of
          such characters throws ``PdfiumException``.
      * - Embedded ``$fontFile``
        - Missing glyphs, characters above ``U+FFFF`` (such as most emoji), line breaks, tabs and
          other control characters are silently omitted.

   Save the document, reopen it and check ``text()`` when exact text matters.

**Rotated pages.**
   ``$x``, ``$y`` and ``$rotation`` use the page's unrotated coordinate space and ignore
   ``$page->rotation()``, so a page number placed at ``(500, 20)`` on a rotated scan comes out
   sideways or upside down. Map visual coordinates ``($vx, $vy)`` from the bottom-left corner of
   the displayed page before calling ``drawText()``:

   .. code-block:: php

      $rot = $page->rotation();
      $box = $page->boundingBox();
      [$x, $y, $textRot] = match ($rot) {
          90 => [$box->right - $vy, $box->bottom + $vx, 270.0],
          180 => [$box->right - $vx, $box->top - $vy, 180.0],
          270 => [$box->left + $vy, $box->top - $vx, 90.0],
          default => [$box->left + $vx, $box->bottom + $vy, 0.0],
      };
      $page->drawText('Page 1', $x, $y, size: 9, rotation: $textRot);

**Text under a page.**
   With ``under: true``, a page that paints its whole background first, or a full-page scan, hides
   the text. A later call goes below earlier ones. The text usually comes first in ``text()``, but
   PDFium orders text on or near the same line by position: text drawn there can come later or
   change the order of the page's own lines, and large text reaches further. Read ``text()`` before
   drawing a watermark when the order matters.

**Fonts with the same name.**
   PDFium tells the fonts of a page apart by name and type only. Drawing with ``'Helvetica'`` on a
   page that already holds Helvetica text in another encoding can change accented letters once the
   page is saved. Pass a ``$fontFile`` there.

**Shared glyphs.**
   Some fonts draw two characters with one glyph (such as space and no-break space in Arial and
   Calibri). With an embedded CID font, PDFium can read such a character back as the other one or
   drop it.

**Writing back.**
   ``drawText()`` makes PDFium rewrite the page on save, so saving can throw
   ``UnsupportedException`` or convert CMYK colours to RGB; see :ref:`page-write-back`.

**Measuring text width.**
   Use :php:meth:`Page::measureText <Pdfium\\Page::measureText>` to align text without drawing it:

   .. code-block:: php

      $label = 'Page 1 of 10';
      $width = $page->measureText($label, size: 9);
      $page->drawText($label, x: $page->width() - 20 - $width, y: 20, size: 9);

   ``measureText()`` shares the document's font cache with ``drawText()`` and does not mark the
   page dirty, so measuring text on a page with refused content does not trigger a rewrite on save.
   Loading a ``$fontFile`` still embeds the font in the document if you save it. Characters missing
   from an embedded font contribute ``0.0``, as do characters a standard font cannot encode.


.. _font-subsetting:

Font subsetting
---------------

Embedding a TrueType or OpenType font with ``drawText(..., fontFile: ...)`` includes the whole
font, often hundreds of kilobytes. Pass ``subsetFonts: true`` to ``save()`` or ``toString()`` to
embed only the glyphs you used:

.. code-block:: php

   $doc->save('/tmp/stamped.pdf', subsetFonts: true);

``subsetFonts`` defaults to ``false`` because PDFium can damage existing text in merged or
extracted documents (below). The ``Document`` keeps the whole font in memory, so you can draw more
text and save again. Incremental saves work too.

**Copied pages.**
   Do not use ``subsetFonts: true`` on a document returned by ``extractPages()``, ``merge()`` or
   ``nUp()``, or one that got pages from ``insertPages()``. PDFium counts every font in the copied
   pages as newly loaded and damages existing text without an error (including symbol fonts and
   fonts shared with form XObjects, annotations or tiling patterns).

   To subset newly added text on such a document, save it whole first, reopen the result, then call
   ``drawText()`` and save with ``subsetFonts: true``.

**Fonts it does not shrink.**
   - fonts that were in the document when you opened it;
   - fonts loaded with a standard font name (they are not embedded);
   - a font file loaded only by ``measureText()``, or used only on a page you deleted before
     saving.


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

``fontSize`` leaves out any scaling by the page content: text set at size 1 and scaled by 12 gives
``1.0``. ``TextRun::$renderedSize`` includes that scaling and gives ``12.0``. ``angle`` counts a
slant as rotation, so level text slanted to imitate italics can give about 346 degrees.

**Text runs.**
   ``runs()`` groups neighbouring characters drawn alike on one line, in the order of ``text()``. A
   run is not a word, a paragraph or a table cell. In vertical text, a column counts as the line. A
   new run starts at:

   .. list-table::
      :header-rows: 1
      :widths: 35 65

      * - Boundary
        - Details
      * - A line break or tab
        - A word hyphenated across two lines gives two runs, the first ending in ``"-"``.
      * - A wide gap or a step back
        - A gap wider than the font size as drawn, such as between table columns, or text placed
          back over or before the previous character.
      * - A different baseline
        - Such as a superscript raised by more than about a third of the font size.
      * - A change of style
        - The font, its size, weight or flags, the fill colour or the angle.
      * - A change of direction
        - Such as a number or Latin word in right-to-left text. A single character joins a
          neighbouring run instead.

   Runs have no spaces at either end, and text made only of spaces gives no run. ``index`` and
   ``length`` also count the characters missing from ``text``, so
   ``chars($run->index, $run->length)`` returns all the characters of a run.


.. _navigation:

Navigation
----------

Link rectangles and quads are in points, as for :ref:`text positions <text-positions>`, without
the page's rotation.

A broken outline can loop, with an entry pointing back to an earlier one. ``bookmarks()`` lists
each entry once: when it reaches one it already listed, it skips that entry and the rest of its
level. It also stops at 100 levels deep (entries at level 100 have no children), which is far
deeper than real outlines.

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

**Named destinations.**
   ``namedDestinations()`` lists the names in the ``/Dests`` name tree, then those in the older
   ``/Dests`` dictionary. A name whose page is missing has a ``null`` ``destination``; an entry
   that is not a destination is left out. A name can appear twice. A name containing U+0000 is
   listed cut at that character, and an ASCII name listed this way cannot be looked up by its
   listed form.

   ``namedDestination()`` asks PDFium for an ASCII name, and searches the list for any other. So
   for an ASCII name:

   - A name in both places, or twice in the tree, gives one of its destinations.
   - PDFium may not find a listed name when the name tree is out of order.
   - PDFium does not find an empty name.

   For a non-ASCII name, it returns the first entry in the list (even if the tree is out of order),
   which is ``null`` if that entry's page is missing.

   PDFium starts from the beginning of the name tree or the older dictionary for each entry it
   reads. Listing tens of thousands of names kept in the dictionary, or thousands spread over many
   small leaves of the tree, takes seconds, and so does searching them for a name that is not
   ASCII. A crafted file can take minutes; see :ref:`timeouts`.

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
  closing or printing), which no method reads.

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
``signatures()`` between fields; until then, on ZTS PHP, other threads that need PDFium wait (see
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
   through the other.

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
   A viewer draws an annotation from its appearance stream. A new annotation has none.

   The next ``render()`` of a page with annotations (the default) generates a normal appearance for
   every annotation of these types that lacks one: ``"Text"``, ``"FreeText"``, ``"Square"``,
   ``"Circle"``, ``"Highlight"``, ``"Underline"``, ``"Squiggly"``, ``"StrikeOut"`` and ``"Ink"``.
   It skips annotations with ``FLAG_HIDDEN``. PDFium stores the generated appearance in the
   document, so a later ``save()`` includes it. Without that render, the saved PDF has no
   appearance for them and viewers that rely on it show nothing, so render the page once before
   saving when other viewers must display the annotation.

   Other types get no generated appearance: ``"Stamp"``, ``"FileAttachment"``, ``"Link"``,
   ``"Popup"`` (even one attached to another annotation), and types PDFium cannot add such as
   ``"Line"`` or ``"Polygon"`` (form fields are the exception; see **Form fields** below). A newly
   added ``"Stamp"`` therefore renders blank; use :php:meth:`Page::stamp <Pdfium\\Page::stamp>`
   with :php:meth:`PageXObject::fromPage <Pdfium\\PageXObject::fromPage>` to stamp visible content.

   Once an annotation has a normal appearance stream (generated, or written by another tool):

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
        - Change the strokes, but ``render()`` keeps drawing the old ones until
          ``clearAppearance()``.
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

   ``clearAppearance()`` removes the annotation's appearance streams. The next render regenerates
   one only for the types listed above and for form fields; any other type (such as ``"Stamp"``,
   ``"Line"`` or ``"Polygon"``) is left without one and draws nothing.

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

**Removing.**
   Removing an annotation shifts later annotations down by one index; ``index()`` always returns
   the current index. Every ``Annotation`` for the removed annotation throws ``PdfiumException``
   from then on. Objects for the other annotations stay usable, as do ``FormField`` objects for
   other widgets (a ``FormField`` for a removed Widget throws). To remove several by index, work
   from the highest index down.

   A saved PDF omits a removed annotation and anything from the loaded document that only it used
   (such as its file). Anything still referenced elsewhere stays, such as an annotation named as a
   Popup's ``/Parent``, or the form field of a removed Widget.

   An annotation added with ``addAnnotation()`` and removed before the document is saved and
   reopened is the exception: no page shows it, but its contents stay in the saved file. To drop
   them, open the saved file and save it in full again.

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
   :ref:`pdfium-defaults` says exactly which renders do this. Fields on pages you do not render
   keep their appearances.

   ``render(forms: false)`` neither sets up form support nor draws Widgets, but can still generate
   missing Widget streams under ``/NeedAppearances true``; :ref:`pdfium-defaults` has the exact
   conditions.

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
   - Annotation methods expose only a Widget's common properties; read a field's value, options and
     flags via ``formFields()`` (see :ref:`forms`).
   - PDFium has no API to remove a key, write a non-string dictionary value, or remove a single
     quad from quad points.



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

   Without ``forPrint`` it drops annotations flagged hidden or invisible. With ``forPrint`` it
   keeps only those flagged for printing and not hidden.

   PDFium draws only annotations with an appearance stream into the page. In a document with an
   ``/AcroForm``, ``flatten()`` first builds the missing ones, so a field's value or check mark
   survives even when nothing read the form before.

   The ``Page`` you flatten through shows the new content. Objects made before do not:

   - a ``FormField`` throws "The form field is gone: its widget was removed or its page flattened";
   - an ``Annotation`` throws "The annotation was removed from its page";
   - a ``PageImage`` from that ``Page`` (or one sharing its copy) throws ``PdfiumException``;
   - a ``TextPage`` taken from that ``Page`` (or one sharing its copy) keeps the old text;
   - another ``Page`` for the same page lacks the flattened content: it renders the old fields or
     none, its ``text()`` lacks the flattened content, its ``formFields()`` and ``links()`` are
     empty, and it cannot edit the page (see :ref:`page-copies`). Fetch the page again with
     ``Document::page()``.

   A field repeated on other pages keeps its widgets there: they still read, fill and save. Until
   you reopen the saved document, their ``controlCount()`` and ``controlIndex()`` still count the
   flattened widgets. Flattening can also remove the document's ``/AcroForm`` even while other
   pages still have fields, so ``formType()`` then gives ``None``.

**Damaged forms.**
   The form methods read what PDFium can follow, and return a value or throw ``PdfiumException``:

   - a ``/Parent`` chain that loops or is very deep gives the name and type PDFium resolves, which
     can be ``""`` and ``Unknown``;
   - a widget PDFium cannot tie to a field (such as one with no ``/FT`` anywhere) is ``Unknown``:
     its setters, ``controlIndex()`` and ``controlCount()`` throw;
   - the form methods skip ``/Annots`` entries that are not annotations;
   - ``/Opt`` entries that are neither strings nor pairs give options with empty labels;
   - a ``/Rect`` with fewer than four numbers gives a rectangle of ``0, 0, 0, 0``.


.. _page-images:

Page images
-----------

:php:meth:`Page::images <Pdfium\\Page::images>` returns a read-only list of
:php:class:`PageImage <Pdfium\\PageImage>` handles for every image object on the page, including
images nested inside form XObjects (up to 100 levels deep), in drawing order.

**Coordinates and metadata.**
   - ``bounds()`` returns the image's bounding box in unrotated page points with parent form
     XObject transforms applied.
   - ``pixelWidth()`` and ``pixelHeight()`` return the native pixel dimensions.
   - ``metadata()`` returns an :php:class:`ImageMetadata <Pdfium\\ImageMetadata>` with pixel
     dimensions, DPI computed from the image's own matrix (in form space inside a form XObject;
     ``0.0`` when non-finite), bits per pixel (``24`` for ``DeviceCMYK``, ``1`` for 1-bit
     ``/ImageMask`` images) and :php:class:`ColorSpace <Pdfium\\ColorSpace>`
     (``ColorSpace::Unknown`` for 1-bit ``/ImageMask`` images).
   - ``filters()`` returns the PDF stream filter names in order, or ``[]`` when unfiltered.
   - ``rawData()`` returns the raw encoded stream bytes as stored in the PDF, or ``null`` when
     missing or empty.
   - ``bitmap()`` returns a :php:class:`Bitmap <Pdfium\\Bitmap>` at the image's native pixel
     size, ignoring ``/SMask``, ``/Mask`` and the object's transform, or ``null`` when unavailable.
     For a 1-bit ``/ImageMask``, it returns the mask itself in ``BitmapFormat::Gray`` without its
     fill colour.
   - ``renderedBitmap()`` returns a :php:class:`Bitmap <Pdfium\\Bitmap>` in ``BitmapFormat::Bgra``
     with ``/SMask``, ``/Mask``, ``/ImageMask`` fill colour and the image's own transform matrix
     applied (in form space inside a form XObject, ignoring parent form transforms), or ``null``
     when unavailable or its matrix is degenerate. It is sized in transformed points (rounded up)
     rather than native pixels, and unpremultiplies PDFium's premultiplied alpha to straight alpha.
   - Both copy pixels into PHP memory with no page transform (``toPage()`` and ``toPixel()`` return
     ``null``), so they do not keep the document or page alive.
   - Inline images (``BI`` … ``EI``) support the same ``PageImage`` getters as image XObjects.

**JPEG validation in Document::fromImages().**
   JPEG paths passed to :php:meth:`Document::fromImages <Pdfium\\Document::fromImages>` embed bytes
   as ``/DCTDecode`` without re-encoding and without ``Bitmap``'s 100,000,000-pixel ceiling, also
   in builds without JPEG support. PDFium reads the JPEG header; a file it cannot read, or one with
   a side above 65,500 pixels, throws ``FormatException``. 8-bit lossless JPEG files
   stored as greyscale, RGB or CMYK are embedded too, although some PDF viewers may not show them.
   Other lossless files and arithmetic-coded ones throw ``FormatException``, because PDFium would
   draw them black. Data truncated or corrupted only after the SOS
   (start-of-scan) marker passes header validation: if PDFium accepts the dimensions without
   decoding the scan data, the broken bytes are embedded as stored; if PDFium fails to populate the
   image, ``Document::fromImages()`` throws ``FormatException``.

**Lifetime.**
   A ``PageImage`` keeps its page and document alive and stays usable after ``Page::drawText()``,
   ``Page::drawImage()``, ``Page::drawRect()``, ``Page::drawLine()`` and ``Page::stamp()``, so you
   can loop over images and label each one. It throws ``PdfiumException`` once its page is deleted,
   its position is unknown after a failed edit, or its page is flattened.


.. _stamping:

Stamping pages
--------------

A :php:class:`PageXObject <Pdfium\\PageXObject>` is a page copied into a document for reuse, such
as a letterhead or watermark. ``Page::stamp($xObject, $x, $y, $scale, $rotation, $under)`` draws it
over or under a page's content and returns nothing.

**File size.**
   The document stores the page once per ``fromPage()`` call, so call it once and reuse the result.
   The copy stays in the saved file even if you never draw it. Opening that file and saving it again
   removes an unused copy.

**Copied content.**
   ``fromPage()`` copies a rotated or cropped page as displayed, with its bottom left corner at the
   origin. It leaves out annotations and form fields. To keep how they look, call ``flatten()`` on
   the source page first.

**Position.**
   ``stamp()`` uses unrotated page coordinates and ignores the target page's ``rotation()``.
   Adjust ``$x``, ``$y`` and ``$rotation`` when stamping rotated pages, or pages whose crop box
   does not start at the origin.

**Stamps under a page.**
   Many pages paint their whole background first, which hides a stamp under it.

**Writing back.**
   Stamping edits the page, so saving can refuse or convert some of the page's own content; see
   :ref:`page-write-back`. The stamp's own content is kept.


.. _page-copies:

Several Pages for one page
--------------------------

Each ``Page`` works on its own copy of the page's content; annotations are shared. While a page has
edits not yet written back, ``Document::page()`` and ``pages()`` return a ``Page`` on the edited
copy, which shares those edits. Otherwise they load a new copy.

Only one copy of a page can hold content edits: ``Page::drawText()``, ``Page::drawImage()``,
``Page::drawRect()``, ``Page::drawLine()``, ``Page::stamp()`` or ``Page::flatten()``. Through any
other copy, these throw ``PdfiumException``:

- while another copy has edits not yet written back: edit through that ``Page``, or save first;
- once another copy was written back or flattened: call ``Document::page()`` again. After
  flattening through another ``Page`` sharing the copy, ``Page::images()``, ``Page::fonts()`` and
  existing ``PageImage`` handles throw too.

Rotation, boxes, annotations and form fields can still be changed through any copy, and reading
an out-of-date copy shows the content as it was loaded.


.. _page-write-back:

Writing back edited pages
-------------------------

``Page::drawText()``, ``Page::drawImage()``, ``Page::drawRect()``, ``Page::drawLine()`` and
``Page::stamp()`` make PDFium rewrite the page's content stream when it is saved or copied. PDFium
cannot write everything on a page back. The extension refuses to write an edited page when it can
detect a loss; other losses happen without an error. A page that was not edited is never rewritten.

**Redaction.**
   A rectangle, line or image drawn over text or an image only hides it; it does not redact it.
   The content stays in the file: ``text()`` still returns covered text, and anyone can remove the
   shape.

**Position and layering.**
   ``drawRect()``, ``drawLine()`` and ``drawImage()`` use unrotated page coordinates and ignore
   ``$page->rotation()``. With ``under: true``, a page that paints its whole background first
   hides the new shape or image. The same goes for ``drawText()``; see :ref:`writing-text`.

**Drawn images.**
   ``drawImage()`` accepts the same files as ``Document::fromImages()``, with the same JPEG checks
   (see :ref:`page-images`). A JPEG is embedded as stored: PDFium does not apply its EXIF
   orientation, so a sideways photo stays sideways. Pass ``rotation:`` to turn it. Each call embeds
   its own copy of the image, even for the same file.

**When pages are written.**
   Edits stay in memory until one of these calls writes the edited pages it needs:

   - ``Document::save()`` and ``toString()``: every edited page;
   - ``Page::flatten()``: that page;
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

   The call throws ``UnsupportedException`` naming the page and the content.

**Converted colours.**
   Every fill and stroke colour of an edited page's own objects is written as 8-bit RGB. The page
   looks the same, but CMYK, grey, spot, ICCBased, Lab, Indexed and CalRGB colours all become RGB.
   Colours inside a form XObject are kept.

**Workaround.**
   To draw or stamp on a page that refuses write-back, or whose CMYK colours must stay intact,
   stamp the original page onto a new blank page and draw there:

   .. code-block:: php

      $source = Pdfium\Document::fromFile('/tmp/cmyk.pdf');
      $size = $source->pageSize(0);
      $out = Pdfium\Document::create();
      $page = $out->addPage($size->width, $size->height);
      $page->stamp(Pdfium\PageXObject::fromPage($out, $source, 0));
      $page->drawText('APPROVED', 72, 72);
      $out->save('/tmp/stamped.pdf');

   Because the original page is wrapped inside a form XObject, its colours and refused content are
   not rewritten. This drops links, annotations and form fields: they stop working. Calling
   ``flatten()`` on the source page first keeps how they look, not their interactivity.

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
   - images, fonts and opacity that a form XObject or an annotation's appearance takes from the
     page's ``/Resources``, having none of its own.

   To keep such content, do not edit its page directly; use the workaround above.

**Pages with several content streams.**
   Every stream of an edited page is rewritten, so all of them lose the content above. Each object
   goes back into the stream it came from, so drawing order across streams stays unchanged.


.. _page-editing:

Page editing
------------

Page edits stay in the loaded document until ``save()`` or ``toString()`` (see
:ref:`pdfium-defaults`) and leave ``metadata()`` unchanged, except that ``insertPages()`` sets the
producer (see ``insertPages()`` in :doc:`php_api`).

**Held pages.**
   A :php:class:`Page <Pdfium\\Page>` taken before an edit keeps working on the same page, and
   ``index()`` reports where that page is now. So do the ``Annotation``, ``FormField`` and
   ``PageImage`` objects of the page: a fill, for instance, reaches the page at its new position.

   Once you delete the page, the ``Page`` and every ``TextPage``, ``Annotation``, ``FormField``,
   ``PageImage`` and annotation ``Attachment`` made from it throw ``PdfiumException`` ("The page
   was deleted from its document") from every method, ``index()`` included (an annotation
   ``Attachment``'s ``index()`` still throws "The file belongs to an annotation and has no index").
   After a failed edit that leaves the page order undefined (see below), they throw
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
   * - ``render()``
     - About 7 bytes per pixel in ``Bgrx``, 8 in ``Bgra`` (``transparent: true``, translucent
       ``background`` or explicit ``Bgra``), 6 in ``Bgr`` and 5 in ``Gray``.
   * - ``text()``
     - About 8 bytes per character.
   * - ``textIn()``, ``textInEach()``
     - About 30 bytes per character on the page, whatever the rectangles, and about 600 bytes per
       rectangle.
   * - ``chars()``
     - About 600 bytes per character returned.
   * - ``runs()``
     - About 5 bytes per character on the page and 700 bytes per run.
   * - ``search()``
     - About 8 bytes per character on the page, 10 bytes per UTF-16 code unit of the needle, and
       about 500 bytes per match.
   * - ``webLinks()``
     - About 500 bytes per result.
   * - ``permanentId()``, ``changingId()``
     - The length of the identifier.
   * - ``trailerEnds()``
     - About 20 bytes per trailer end.
   * - ``bookmarks()``
     - About 2 KB per entry, 5 bytes per character of its title, and the length of its URI or file
       path.
   * - ``namedDestinations()``, ``namedDestination()`` (non-ASCII)
     - About 1 KB per entry and 5 bytes per character of each name (one name at a time for
       ``namedDestination()``).
   * - ``javaScripts()``
     - About 100 bytes per script and 5 bytes per character of each name and script.
   * - ``links()``, ``Annotation::link()``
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
   * - ``Page::drawText()``, ``Page::measureText()``
     - The size of ``$fontFile`` when loading a new font file (cached on the document), plus 2
       bytes per UTF-16 code unit of ``$text`` for ``drawText()``.
   * - ``Page::images()``
     - About 120 bytes per image handle.
   * - ``Page::fonts()``
     - About 250 bytes per font, plus the length of its names.
   * - ``PageImage::rawData()``
     - About 32 bytes plus the length of the returned bytes.
   * - ``PageImage::filters()``
     - About 32 bytes per filter for the list, plus about 32 bytes and the length of each filter
       name.
   * - String getters: ``pageLabel()``, ``Attachment::name()``, ``metadata()``,
       ``Attachment::stringValue()``, ``Annotation::stringValue()``, ``language()``,
       ``FormField::name()``, ``alternateName()``, ``value()``, ``exportValue()``, ``script()``
     - About 5 bytes per character.
   * - String setters: ``addAttachment()``, ``Annotation::setAttachment()``,
       ``Attachment::setDescription()``, ``Attachment::setStringValue()``,
       ``Annotation::setStringValue()``, ``setLanguage()``, ``FormField::setValue()``
     - 2 bytes per UTF-16 code unit of the text, name or description.
   * - ``Bitmap::pixels()``, ``PageImage::bitmap()``, ``PageImage::renderedBitmap()``
     - ``stride() * height()`` bytes.
   * - ``Bitmap::fromPngString()``
     - ``stride() * height()`` bytes plus ``height()`` row pointers (8 bytes each on 64-bit) while
       decoding.
   * - ``Bitmap::fromJpegString()``
     - ``stride() * height()`` bytes plus one temporary row buffer for colour images (4 bytes per
       pixel for CMYK/YCCK, 3 for RGB/YCbCr), plus MCU-rounded DCT coefficient buffers (2 bytes per
       sample across each component's MCU blocks) for progressive or multi-scan JPEGs.
   * - ``Document::fromImages()``
     - 16 bytes per entry (on 64-bit) for the input list, plus one entry at a time: for a JPEG,
       the file bytes until its page is appended; for a PNG, the file bytes together with the
       decoded bitmap and row pointers during decoding, then the decoded bitmap until its page is
       appended.
   * - ``Page::drawImage()``
     - For a path, what one ``fromImages()`` file takes, until the image is on the page.
   * - ``toPng()``, ``toJpeg()``, ``toString()``, ``savePng()``, ``saveJpeg()``
     - The size of the output.
   * - ``Document::save()``
     - About 2 MB; more when no temporary file can be written (see :ref:`large-files`).

PDFium keeps some data in its own memory, outside ``memory_limit``:

- a ``TextPage`` keeps its text until you ``unset()`` it;
- fonts loaded by ``drawText()`` or ``measureText()`` stay cached until PHP frees the document;
- edited pages stay until they are written back;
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

Crafted PDFs of a few kilobytes can keep these calls busy inside PDFium for minutes:
``javaScripts()``, ``attachments()``, ``attachment()``, ``addAttachment()``,
``deleteAttachment()``, an added attachment's ``index()``, ``namedDestinations()``, and
``namedDestination()`` with a name that is not ASCII. The extension cannot detect such files, and
PHP's ``max_execution_time`` cannot interrupt PDFium while a single call runs:

- On NTS PHP, PHP kills the process ``hard_timeout`` seconds (2 by default) after the time limit
  runs out, without running shutdown functions.
- On ZTS PHP, the time limit takes effect only when PDFium returns, and other threads that need
  PDFium wait meanwhile. Their own time limits do not interrupt that wait, but
  ``pdfium.lock_timeout`` does; see :ref:`threads`.

With untrusted PDFs, run this work under an external timeout that can kill the worker, such as
PHP-FPM's ``request_terminate_timeout``.

Some methods call PDFium many times and check ``max_execution_time`` between the calls:
``signatures()`` between fields, and ``namedDestinations()`` and ``namedDestination()`` with a
non-ASCII name between entries. The time limit therefore ends a long listing or non-ASCII lookup of
named destinations, but not a crafted name tree that keeps one call busy. On ZTS PHP, other threads
that need PDFium wait until the method stops.


.. _threads:

Threads
-------

The extension supports NTS and ZTS PHP. PDFium is not thread-safe, so on ZTS only one thread per
process can use it at a time.

A call made while another thread is using PDFium waits until that thread is done. Waiting threads
get PDFium in the order in which they asked for it.

To limit the wait, set ``pdfium.lock_timeout`` to a number of seconds, in ``php.ini`` or at run time:

.. code-block:: php

   ini_set('pdfium.lock_timeout', '2.5');
   try {
       $text = $page->text();
   } catch (Pdfium\BusyException $e) {
       // Another thread used PDFium for 2.5 seconds. Try again later.
   }

``0`` throws :php:exc:`Pdfium\\BusyException` at once, and a negative number, such as the default
``-1``, waits without a limit.

- The setting limits the wait, not the work: a call that has started runs until PDFium is done, and
  PDFium stays in use until then.
- Each wait has its own limit. A method that uses PDFium several times, such as
  ``Document::fromImages()``, which does so for each image, can wait longer in total.
- ``ini_set()`` changes it for the current thread only. With ``parallel``, call it in each runtime.
- A call that throws ``BusyException`` changed nothing in the document, so you can retry it. It may
  already have read its input, though: ``fromFile()``, ``fromImages()``, ``drawImage()``,
  ``drawText()`` and ``measureText()`` read files before or between their waits. Read a stream you
  cannot read twice, such as ``php://stdin``, into a string yourself.

To render in parallel, use several processes, for example PHP-FPM workers.

- ``Bitmap`` methods (including ``fromPngString()`` and ``fromJpegString()``) never wait.
- Files are read and written through stream wrappers without holding PDFium, so a wrapper written in
  PHP can use the extension. ``Document::fromImages()`` lets other threads in between images.
- A save keeps PDFium to itself while it writes to disk, so saving a large file to a slow disk makes
  other threads wait longer.
- Freeing a document, page, text page, page iterator, attachment, annotation, form field, page
  image or page XObject may wait too, always without a limit.
- Do not ``pcntl_fork()`` while another thread may be using PDFium. The child would find PDFium
  in use forever and hang on its first call.
