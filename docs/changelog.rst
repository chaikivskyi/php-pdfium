Changelog
=========

Unreleased
----------

- Change form field flags in place with ``FormField::setFlags()``, keeping unexposed PDF flags.
- Read form field font size, font colour and ``/AA`` JavaScript with ``FormField::fontSize()``,
  ``fontColor()`` and ``script()`` (``FieldEvent``).
- Read FreeText and Widget font colours with ``Annotation::fontColor()``, and change FreeText text
  colour with ``Annotation::setFontColor()``.
- Read raw XFA packets with ``Document::xfaPackets()`` (``XfaPacket``), even without XFA rendering
  support.

v0.7.0 (2026-12-26)
-------------------

- List a page's objects: text, paths, images, shadings and form XObjects, including nested ones.
- Read a page object's bounds and transformation matrix.
- Read a page object's colours, line style and transparency.
- Read a page object's content marks, their parameters and its marked-content ID.
- Add, share and remove content marks, and change their parameters.
- Read text objects: text, font size, rendering mode (``TextRenderMode``), rendered bitmap and
  ``Font`` handle.
- Inspect fonts with ``Font``: names, embedded flag, font program bytes, descriptor flags
  (``FLAG_*``), weight, italic angle, ascent, descent, glyph advance width and glyph outline
  segments.
- Look up the ``TextObject`` for a character with ``TextPage::textObject()``.
- Set a page object's colours, matrix, line style (``LineJoin``, ``LineCap``), dash phase and
  blend mode, and hide it.
- Render a page object's fill and stroke tiling patterns with ``PageObject::fillPattern()`` and
  ``strokePattern()``.
- Create, build and inspect paths with ``PathObject`` (``FillMode``, ``PathSegmentType``,
  ``PathSegment``).
- Read and transform a page object's clip paths (``PageObject::clipPaths()``,
  ``transformClipPath()``), and clip a page's content to a rectangle with ``Page::clip()``.
- Extract embedded images from ``ImageObject``: raw and mask/matrix-rendered bitmaps, raw and
  decoded stream bytes, filter lists, pixel dimensions, ``ImageMetadata``, ``ColorSpace`` and
  decoded ICC profiles.
- Decode PNG and JPEG bytes or files into bitmaps with ``Bitmap::fromPngString()``,
  ``fromPngFile()``, ``fromJpegString()`` and ``fromJpegFile()``.
- Create image objects and replace image data in place with ``ImageObject::create()``,
  ``setBitmap()``, ``loadJpegString()`` and ``loadJpegFile()``; JPEGs are embedded without
  re-encoding.
- Load standard, TrueType, Type 1 and CID fonts into a document with ``Font::standard()``,
  ``load()`` and ``loadCidType2()`` (``FontType``).
- Write text with ``TextObject::create()``, and change it with ``setText()``, ``setCharcodes()``,
  ``setPositions()``, ``setFontSize()`` and ``setRenderMode()``.
- Embed only the glyphs used from newly loaded fonts with ``$subsetFonts`` on ``Document::save()``
  and ``toString()``.
- Build a PDF directly from ``Bitmap`` instances and JPEG/PNG files with
  ``Document::fromImages()``.
- List the text, images and shapes an annotation is drawn with, and add, change and remove them in
  stamps and ink drawings; see :ref:`annotation-objects`.
- Reuse a page of any PDF as a letterhead, watermark or overlay, stored once in the file.
- Scale, move or rotate a page's content, and its annotations if you want.
- Remove a page object and insert it again, to reorder it or move it to another page.
- Write edited pages back on save, page copies, flatten, clip, transform and n-up; see
  :ref:`page-write-back`.

.. rubric:: Changes

- ``Page::flatten()`` throws ``PdfiumException`` instead of returning ``false`` when another
  ``Page`` wrote back, clipped, transformed or flattened the page since this one was loaded.
- A ``TextPage`` throws ``PdfiumException`` once a text object or form XObject is removed from its
  page.
- ``MemoryException`` messages follow PHP's own wording and give the limit and the size asked for,
  e.g. ``Allowed memory size of 41029632 bytes exhausted reading the content marks (tried to
  allocate 22400056 bytes)``. When the system allocator fails instead, in PDFium, libpng or the
  form methods, the message starts with ``Out of memory``, e.g. ``Out of memory creating a new
  document``.


v0.6.0 (2026-12-12)
-------------------

- Create colours from RGBA values.
- Create blank bitmaps or build them from raw pixels, read their format, stride and pixel bytes,
  and fill rectangles.
- Map between bitmap pixel coordinates and PDF page points.
- Render pages at fractional DPI up to 2400, with extra rotation, a custom background colour or an
  explicit pixel format.
- Recolour rendered paths and text with a colour scheme (or stroke filled paths), and control
  screen or print targeting, smoothing, halftoning, image caching and form widgets; see
  :ref:`rendering`.
- Render a page into a fixed-size bitmap through an affine transformation matrix.

.. rubric:: Changes

- ``Page::render(transparent: true, grayscale: true)`` now returns a ``BitmapFormat::Bgra`` bitmap
  (grey RGB channels with straight alpha, 4 bytes per pixel) instead of a 2-channel grey-and-alpha
  buffer, so ``toPng()`` writes RGBA and ``toJpeg()`` writes RGB on white.
- ``Page::render(grayscale: true)`` now passes ``FPDF_GRAYSCALE`` to PDFium for PDF content, so
  grey pixel values can shift by ±1 compared to v0.5.0.


v0.5.0 (2026-12-06)
-------------------

- Read a document's PDF version, whether it is linearised for fast web view, whether its
  cross-reference table is valid, and where each trailer ends.
- Read effective permissions for the password used, page labels, page sizes without loading pages,
  and the document's initial page mode.
- Find the first bookmark matching a title, ignoring case.
- Read a page's visible bounding box and check whether it uses transparency.
- Look up the topmost link annotation and its z-order index at a point on a page.
- Replace an attachment's contents or description in place, and read or write keys in its
  ``/Params`` dictionary; see :ref:`attachments`.
- Build, combine and invert 2D transformation matrices (translate, scale, rotate, mirror and skew),
  and apply them to points and rectangles.
- Read the compiled PDFium build number and extension version from ``Pdfium\PDFIUM_BUILD`` and
  ``Pdfium\VERSION``.

.. rubric:: Changes

- ``--with-pdfium=DIR`` now requires the ``VERSION`` file (with its ``BUILD=`` line) from a
  pdfium-binaries tree, and ``php --ri pdfium`` reports the compiled PDFium build rather than the
  pinned release.
- ``Page::linkAt()`` shares its per-page link cache with ``linkZOrderAt()`` and
  ``linkAnnotationAt()``: whichever runs first reads the page's links.

.. rubric:: Fixes

- ``Page::linkAt()`` now validates non-finite coordinates (``\ValueError``) before checking whether
  the page was deleted, matching ``Page::formFieldAt()``. It used to throw ``PdfiumException`` on a
  deleted page.


v0.4.0 (2026-11-28)
-------------------

- Read and fill in form fields (text fields, checkboxes, radio buttons, combo and list boxes),
  check the document's form type, and flatten a page's annotations and fields into page content;
  see :ref:`forms`.
- List and read annotations: rectangle, flags, colours, border, quad points, vertices, lines, ink
  strokes, dictionary keys, appearance streams, linked annotations, links and attachments.
- Add 13 types of annotations, and edit or remove annotations, including appearance streams, link
  URIs and file attachments; see :ref:`annotations`.
- Create blank documents, add, delete, import and move pages, lay out several pages on one sheet
  (n-up), rotate pages, and read or set media, crop, bleed, trim and art boxes; see
  :ref:`page-editing`.
- List scripts in the document's JavaScript name tree without running them.
- Save incrementally (appending changes to the original file) or with a specific PDF header
  version.
- Open local files lazily, reading them on demand instead of loading them whole into memory; see
  :ref:`large-files`.
- Configure search directories for non-embedded fonts with ``pdfium.font_paths``; see :ref:`fonts`.

.. rubric:: Changes

- Held ``Page`` objects (and their ``Annotation`` and ``FormField`` objects) follow their page
  across edits and throw ``PdfiumException`` (along with ``TextPage``) once the page is deleted or
  its position is unknown after a failed edit. ``PageIterator::current()`` returns the page at
  ``key()`` after an edit.
- While a lazy document reads a local file, ``Document::save()``, ``Bitmap::savePng()`` and
  ``saveJpeg()`` throw ``FileException`` instead of overwriting that file in place (atomic replace
  still works).

.. rubric:: Fixes

- ``Document::permissions()`` reports every permission for an unencrypted document built in memory
  (such as from ``extractPages()`` or ``merge()``). It used to report none.
- ``Document::extractPages()`` throws ``MemoryException`` instead of a fatal error when its page
  indexes would not fit under ``memory_limit``.


v0.3.0 (2026-11-21)
-------------------

- Render part of a page, skip annotations and form fields, render on a transparent background, or
  render in grey.
- Read the file's permanent and changing identifiers.
- Read bookmarks, page open and close actions, and page links with their destinations and actions.
- List, read, add and delete embedded files (attachments) and their metadata.
- List digital signatures and read their details.
- Check whether a document is tagged, and read or set its language.


v0.2.0 (2026-11-15)
-------------------

- Read a page's text once and query it repeatedly.
- Inspect characters on a page (or look up the character at a point), with their bounds, origin,
  font, colours, angle and text matrix.
- Extract text inside one or more rectangles; see :ref:`text-positions`.
- Search page text with each match's character range, text and rectangles.
- List URLs and email addresses written in page text.

.. rubric:: Changes

- ``Page::text()`` outputs a hyphen joined across a line break as ``-`` instead of U+FFFE.
- ``Page::text()`` omits characters PDFium cannot map to Unicode instead of outputting U+FFFE.


v0.1.0 (2026-11-07)
-------------------

First release, built against PDFium ``chromium/8125``.

- Open PDFs from a file or string, with an optional password.
- Read page count, metadata, permissions, page sizes, rotation and text.
- Iterate over pages.
- Render pages to PNG or JPEG.
- Split, merge and save documents.

.. rubric:: Supported

- PHP 8.2 to 8.5, NTS and ZTS.
- Linux x86_64 and arm64 (glibc and musl), macOS arm64.
- Installation with ``pie install chaikivskyi/php-pdfium``.
