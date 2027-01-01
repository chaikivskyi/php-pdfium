Changelog
=========

Unreleased
----------

.. rubric:: Features

- Get a page's text as whole runs drawn alike on one line, each with its position, font, size as drawn
  and colour; see :ref:`text-positions`.
- Draw text under a page's content with ``Page::drawText(under: true)``.
- Render a page or region to fit a size in pixels with ``Page::render(maxWidth:, maxHeight:)``; see
  :ref:`rendering`.
- Save PDFs larger than PHP's ``memory_limit``; see :ref:`large-files`.
- Support PHP 8.6.
- Build without libpng, libjpeg or both with ``--without-png`` and ``--without-jpeg``.
  ``Pdfium\PNG_SUPPORT`` and ``Pdfium\JPEG_SUPPORT`` tell what a build has; see
  :ref:`without-codecs`.

.. rubric:: Changes

- On ZTS PHP, a call made while another thread is using PDFium waits for it instead of throwing
  ``BusyException`` at once. The new ini setting ``pdfium.lock_timeout`` limits the wait; ``0``
  brings the old behaviour back. See :ref:`threads`.
- ``Document::fromImages()`` and ``Page::drawImage()`` embed 8-bit lossless JPEG files
  stored as greyscale, RGB or CMYK instead of rejecting them, and throw ``FormatException`` for
  arithmetic-coded JPEG files, which PDFium draws black.
- ``Bitmap::fromJpegString()`` throws ``FormatException`` for a JPEG with more than 500 scans, which
  could take minutes to decode.
- Update PDFium to ``chromium/8244``, which changes some results:

  - ``Page::drawText()`` with a standard font omits characters the font cannot encode instead of
    writing ``ÿ``, and throws ``PdfiumException`` when none can be encoded.
    ``Page::measureText()`` counts such characters as ``0.0``.
  - A full save of a PDF 2.0 file keeps version 2.0 in its header instead of writing 1.0.
  - The contents of an annotation added and removed before saving stay in the saved file, although
    no page shows it; see :ref:`annotations`.
  - Signature byte ranges too large for 32 bits read as the nearest limit instead of 0.

.. rubric:: Fixes

- Making the extension's objects with ``PDO::FETCH_CLASS`` throws instead of crashing PHP.
- ``TextPage::textIn()`` and ``textInEach()`` no longer miss some characters whose centre is exactly on
  an edge of the rectangle.

v0.2.0 (2026-12-29)
-------------------

- Read a page's text once and query it repeatedly with ``TextPage``: inspect characters (bounds,
  origin, font, colours and angle), extract text inside rectangles, search text and list URLs and
  email addresses written in text; see :ref:`text-positions`.
- Render pages at fractional DPI up to 2400 with extra rotation, a region, custom background
  colour, transparency, greyscale, explicit pixel format (``BitmapFormat``), screen or print
  targeting (``RenderTarget``), and optional annotations and form fields; see :ref:`rendering`.
- Read bitmap format, stride and pixel bytes, map between bitmap pixel coordinates and PDF page
  points, and decode PNG or JPEG bytes into bitmaps with ``Bitmap::fromPngString()`` and
  ``fromJpegString()``.
- Read bookmarks, page links with their destinations and actions, file identifiers, page labels,
  page sizes without loading pages, visible bounding box, PDF version, cross-reference validity,
  trailer offsets, linearisation and effective permissions.
- List a PDF's named destinations and find where a name leads; see :ref:`navigation`.
- Read, add, update and delete embedded files (attachments), their metadata and their ``/Params``
  dictionary keys; see :ref:`attachments`.
- Read digital signatures, JavaScript name tree entries, XFA packets (``XfaPacket``), tagged
  status and document language (with ``Document::setLanguage()``).
- Read and fill form fields (text fields, checkboxes, radio buttons, combo and list boxes),
  change field flags, read font size, font colour and ``/AA`` scripts (``FieldEvent``), check the
  form type, and flatten annotations and form fields into page content; see :ref:`forms`.
- List, read, add, edit and remove annotations (rectangle, flags, colours, font colour, border,
  quad points, vertices, lines, ink strokes, dictionary keys, linked annotations, links and
  attachments), and clear appearance streams; see :ref:`annotations`.
- Create blank documents, add, delete, import and move pages, lay out several pages on one sheet
  (n-up), rotate pages, read or set media, crop, bleed, trim and art boxes, and build a PDF
  directly from bitmaps or JPEG/PNG files with ``Document::fromImages()``; see
  :ref:`page-editing`.
- Draw text with ``Page::drawText()`` (standard fonts, TrueType/OpenType font files for Unicode,
  rotation and ``invisible: true`` for OCR layers), measure text width with
  ``Page::measureText()``, and reuse pages as form XObjects with ``PageXObject`` and
  ``Page::stamp()``; see :ref:`page-write-back`.
- Draw filled or outlined rectangles and straight lines on a page, over or under its content.
- Draw pictures from bitmaps or JPEG and PNG files on existing pages, with optional size and
  rotation; JPEG files are embedded without re-encoding.
- List embedded images on a page (including inside form XObjects) with ``Page::images()`` and
  ``PageImage`` (bounds, pixel dimensions, ``ImageMetadata``, ``ColorSpace``, filters, raw bytes,
  and raw or rendered bitmaps).
- See which fonts the text on a page uses and whether the document carries them; see :ref:`fonts`.
- Open local files lazily with ``Document::fromFile(lazy: true)``, save incrementally, with a
  specific PDF header version or with ``subsetFonts: true``, and configure search directories for
  non-embedded fonts with ``pdfium.font_paths``; see :ref:`large-files` and :ref:`fonts`.
- Read the compiled PDFium build number and extension version from ``Pdfium\PDFIUM_BUILD`` and
  ``Pdfium\VERSION``.

.. rubric:: Changes

- ``Page::text()`` outputs a hyphen joined across a line break as ``-`` and omits characters
  PDFium cannot map to Unicode instead of outputting U+FFFE.
- Held ``Page`` objects (and their ``Annotation``, ``FormField`` and ``PageImage`` objects) follow
  their page across edits and throw ``PdfiumException`` (along with ``TextPage``) once the page is
  deleted or lost after a failed edit; flattening a page makes its ``Annotation``, ``FormField``
  and ``PageImage`` objects (from that ``Page`` or one sharing its copy) throw ``PdfiumException``.
  ``PageIterator::current()`` returns the page at ``key()`` after an edit.
- While a lazy document reads a local file, ``Document::save()``, ``Bitmap::savePng()`` and
  ``saveJpeg()`` throw ``FileException`` instead of overwriting that file in place (atomic replace
  still works).
- ``MemoryException`` messages follow PHP's wording and include the limit and requested size (or
  start with ``Out of memory`` when the system allocator fails).
- ``--with-pdfium=DIR`` requires the ``VERSION`` file (with its ``BUILD=`` line) from a
  pdfium-binaries tree, and ``php --ri pdfium`` reports the compiled PDFium build rather than the
  pinned release.

.. rubric:: Fixes

- ``Document::permissions()`` reports every permission for an unencrypted document built in memory
  (such as from ``extractPages()`` or ``merge()``).
- ``Document::extractPages()`` throws ``MemoryException`` instead of a fatal error when its page
  indexes would not fit under ``memory_limit``.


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
