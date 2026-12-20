Changelog
=========

Unreleased
----------

- List a page's objects: text, paths, images, shadings and form XObjects, including nested ones.
- Read a page object's bounds and transformation matrix.
- Read a page object's colours, line style and transparency.
- Read a page object's content marks and their parameters.
- Set a page object's colours, matrix, line style and blend mode, and hide it.
- Remove a page object and insert it again, to reorder it or move it to another page.
- Write edited pages back on save, page copies, flatten and n-up; see :ref:`page-write-back`.

.. rubric:: Changes

- ``Page::flatten()`` throws ``PdfiumException`` instead of returning ``false`` when another
  ``Page`` wrote back or flattened the page since this one was loaded.
- A ``TextPage`` throws ``PdfiumException`` once a text object or form XObject is removed from its
  page.
- ``MemoryException`` messages follow PHP's own wording and give the limit and the size asked for,
  e.g. ``Allowed memory size of 41029632 bytes exhausted reading the content marks (tried to
  allocate 22400056 bytes)``. When the system allocator fails instead, in PDFium, libpng or the
  form methods, the message starts with ``Out of memory``, e.g. ``Out of memory creating a new
  document``.


v0.6.0 (2026-12-12)
-------------------

.. rubric:: Features

- Construct ``Color`` with ``new Color(int $red, int $green, int $blue, int $alpha = 255)``.
- Enum ``BitmapFormat`` (``Gray``, ``Bgr``, ``Bgrx``, ``Bgra``), ``Bitmap::create()``,
  ``fromPixels()``, ``format()``, ``stride()``, ``pixels()`` and ``fillRect()`` for creating,
  inspecting and editing bitmaps.
- ``Bitmap::toPage()`` and ``toPixel()``: convert between bitmap pixel coordinates and unrotated
  PDF page points from a render-time transform snapshot.
- Enum ``RenderTarget`` (``Screen``, ``Print``) and ``ColorScheme`` value class for path and text
  recolouring.
- ``Page::render()`` takes fractional ``float $dpi`` (``> 0`` to ``2400``) and an extra
  clockwise ``int $rotation`` (``0``, ``90``, ``180`` or ``270``).
- New ``Page::render()`` options: ``?Color $background`` (alpha below ``255`` returns
  ``BitmapFormat::Bgra``), ``?ColorScheme $colorScheme`` with ``bool $fillToStroke``,
  ``RenderTarget $target``, the smoothing flags ``bool $smoothText``, ``bool $smoothImages`` and
  ``bool $smoothPaths``, ``bool $forceHalftone``, ``bool $limitImageCache``, ``?bool $forms``
  (separating form widgets from non-widget annotations) and explicit ``?BitmapFormat $format``.
- ``Page::renderWithMatrix()``: render a page into an explicit ``$width`` × ``$height`` bitmap
  through an invertible ``Matrix`` transform (it draws no form widgets and takes no colour scheme)
  with shared render options and ``Bitmap::toPage()`` / ``toPixel()`` coordinate mapping.

.. rubric:: Changes

- ``Page::render(transparent: true, grayscale: true)`` now returns a ``BitmapFormat::Bgra`` bitmap
  (grey RGB channels with straight alpha, 4 bytes per pixel) instead of a 2-channel grey-and-alpha
  buffer, so ``toPng()`` writes RGBA and ``toJpeg()`` writes RGB on white.
- ``Page::render(grayscale: true)`` now passes ``FPDF_GRAYSCALE`` to PDFium for PDF content, so
  grey pixel values can shift by ±1 compared to v0.5.0.


v0.5.0 (2026-12-06)
-------------------

.. rubric:: Features

- ``Document::version()``, ``hasValidCrossReferenceTable()`` and ``trailerEnds()``: read the file's
  PDF version, whether PDFium read its cross-reference table without rebuilding it, and where each
  trailer ends.
- ``Document::effectivePermissions()``: read permissions for the password used (everything allowed
  when opened with the owner password).
- ``Document::pageLabel()``, ``pageSize()`` and ``pageMode()``: read a page's label, a page's size
  without loading it, and how the document asks to be shown; adds value class ``Size`` and enum
  ``PageMode``.
- ``Document::isLinearized()``: check whether the file was saved for fast web view.
- ``Document::findBookmark()``: find the first outline entry matching a title, ignoring case.
- ``Page::boundingBox()`` and ``hasTransparency()``: read the visible page area, and check whether
  rendering needs an alpha channel (such as for a ``Screen`` blend mode).
- ``Page::linkZOrderAt()`` and ``linkAnnotationAt()``: get the annotation index or ``Annotation``
  of the topmost link at a point.
- ``Attachment::setContents()`` and ``setDescription()``: replace an attachment's bytes or
  description in place, keeping its index and name (``setContents()`` drops MIME subtype and
  ``ModDate``; see :ref:`attachments`).
- ``Attachment::hasKey()``, ``valueType()``, ``stringValue()`` and ``setStringValue()``: read and
  write an embedded file's ``/Params`` dictionary by key, such as ``ModDate``.
- Construct ``Matrix`` with ``new`` (identity by default) or ``Matrix::identity()``, and transform
  with ``multiply()``, ``translate()``, ``scale()``, ``rotate()``, ``mirror()``, ``skew()``,
  ``apply()``, ``applyToRect()`` and ``invert()``.
- Constants ``Pdfium\PDFIUM_BUILD`` and ``Pdfium\VERSION``: the compiled PDFium build number and
  the extension version.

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

.. rubric:: Features

- Forms: ``Document::formType()``, ``Page::formFields()``, ``Page::formFieldAt()``,
  ``FormField::setValue()``, ``setChecked()``, ``select()``, ``Page::flatten()``, value classes
  ``FormFieldOption`` and ``FormFieldFlags``, and enums ``FormType`` and ``FormFieldType``.
- Annotations (reading): ``Page::annotationCount()``, ``annotations()``, ``annotation()``,
  ``Annotation`` methods for type, index, rectangle, flags (``Annotation::FLAG_*``), colours,
  border, quad points, vertices, line, ink strokes, dictionary keys, appearance streams
  (``Annotation::APPEARANCE_*``), ``linkedAnnotation()``, ``link()`` and ``attachment()``, plus
  value classes ``Point`` and ``Border`` (``Point`` and ``Quad`` constructible with ``new``).
- Annotations (editing): ``Page::addAnnotation()`` (13 types), ``Page::removeAnnotation()``,
  ``Annotation::remove()``, setters for rectangle, flags, colours, border, quad points, ink
  strokes, string values, appearance streams (``setAppearance()``, ``clearAppearance()``), link
  URIs (``setUri()``) and file attachments (``setAttachment()``). See :ref:`annotations`.
- Page editing: ``Document::create()``, ``addPage()``, ``deletePage()``, ``insertPages()``,
  ``movePages()``, ``nUp()``, ``Page::setRotation()``, and getters/setters for ``mediaBox()``,
  ``cropBox()``, ``bleedBox()``, ``trimBox()`` and ``artBox()``.
- ``Document::javaScripts()``: list scripts in the document's ``/JavaScript`` name tree as
  ``JavaScript`` values, without running them.
- ``Document::save()`` and ``toString()`` options ``incremental: true`` (append changes to the
  original file) and ``version`` (PDF version in the file header).
- ``Document::fromFile()`` option ``lazy: true``: read a local file on demand instead of loading it
  whole into memory.
- Ini setting ``pdfium.font_paths``: directories PDFium scans for fonts not embedded in a PDF.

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

.. rubric:: Features

- ``Page::render()`` options ``region`` (render a ``Rect`` in points), ``annotations: false`` (skip
  annotations and form fields), ``transparent: true`` (alpha in PNG; white in JPEG) and
  ``grayscale: true`` (single-channel grey, or grey + alpha in transparent PNG).
- ``Document::permanentId()`` and ``changingId()``: read the file's ``/ID`` identifiers.
- Navigation: ``Document::bookmarks()``, ``Page::openAction()``, ``closeAction()``, ``links()``,
  ``linkAt()``, and value classes ``Bookmark``, ``Link``, ``Quad``, ``Destination`` and ``Action``.
- Attachments: ``Document::attachmentCount()``, ``attachments()``, ``attachment()``,
  ``addAttachment()``, ``deleteAttachment()``, ``Attachment`` and ``AttachmentMetadata``.
- Signatures: ``Document::signatureCount()``, ``signatures()`` and ``Signature``.
- Accessibility: ``Document::isTagged()``, ``language()`` and ``setLanguage()``.


v0.2.0 (2026-11-15)
-------------------

.. rubric:: Features

- ``Page::textPage()`` returning ``TextPage`` (reads page text once) with ``text()``,
  ``charCount()``, ``chars()``, ``charIndexAt()``, ``textIn()``, ``textInEach()``, ``search()`` and
  ``webLinks()``.
- Value classes ``Rect``, ``Char``, ``Color``, ``Matrix``, ``TextMatch`` and ``WebLink``.

.. rubric:: Changes

- ``Page::text()`` outputs a hyphen joined across a line break as ``-`` instead of U+FFFE.
- ``Page::text()`` omits characters PDFium cannot map to Unicode instead of outputting U+FFFE.


v0.1.0 (2026-11-07)
-------------------

First release, built against PDFium ``chromium/8125``.

.. rubric:: Features

- Open PDFs from a file or string, with an optional password.
- Read page count, metadata, permissions, page sizes, rotation and text.
- Iterate over pages.
- Render pages to PNG or JPEG.
- Split, merge and save documents.

.. rubric:: Supported

- PHP 8.2 to 8.5, NTS and ZTS.
- Linux x86_64 and arm64 (glibc and musl), macOS arm64.
- Installation with ``pie install chaikivskyi/php-pdfium``.
