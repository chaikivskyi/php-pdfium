Changelog
=========

Unreleased
----------

Features:

- ``Document::version()``, ``hasValidCrossReferenceTable()`` and ``trailerEnds()``: the file's PDF
  version, whether PDFium read its cross-reference table without rebuilding it, and where each
  trailer ends.
- ``Document::effectivePermissions()``: the permissions for the password used, with everything
  allowed when the owner password opened the document.
- ``Document::pageLabel()``, ``pageSize()`` and ``pageMode()``: a page's label, a page's size
  without loading it, and how the document asks to be shown. Value class ``Size`` and the enum
  ``PageMode``.
- ``Document::isLinearized()``: whether the file was saved for fast web view.
- ``Document::findBookmark()``: the first outline entry with a given title, ignoring case.
- ``Page::boundingBox()`` and ``hasTransparency()``: the area a viewer shows, and whether the page
  needs an alpha channel to render, as for a blend mode such as ``Screen``.
- Constants ``Pdfium\PDFIUM_BUILD`` and ``Pdfium\VERSION``: the PDFium build the extension was
  compiled against, and the extension's version.
- Create ``Matrix`` with ``new`` (identity by default) or ``Matrix::identity()``.
- ``Matrix::multiply()``, ``translate()``, ``scale()``, ``rotate()``, ``mirror()`` and ``skew()``:
  combine transformations into a new matrix. ``apply()`` and ``applyToRect()``: transform a
  ``Point`` or ``Rect``.
- ``Matrix::invert()``: the inverse, or ``null`` when it cannot be computed.
- ``Page::linkZOrderAt()`` and ``linkAnnotationAt()``: the annotation index and the ``Annotation``
  of the topmost link at a point.
- ``Attachment::setContents()`` and ``setDescription()``: replace a file's bytes or description in
  place, keeping its index and name. ``setContents()`` drops the file's MIME subtype and
  ``ModDate``; see :ref:`attachments`.
- ``Attachment::hasKey()``, ``valueType()``, ``stringValue()`` and ``setStringValue()``: read and
  write the embedded file's ``/Params`` by key, such as ``ModDate``.

Changes:

- ``--with-pdfium=DIR`` needs the ``VERSION`` file of the pdfium-binaries tree, with its ``BUILD=``
  line. ``php --ri pdfium`` now reports the build of the PDFium tree the extension was built with,
  not the pinned release.
- ``Page::linkAt()`` shares its cached per-page link list with ``linkZOrderAt()`` and
  ``linkAnnotationAt()``: whichever of the three is called first reads the page's links.

Fixes:

- ``Page::linkAt()`` throws ``ValueError`` for non-finite coordinates before checking whether the
  page was deleted, matching ``Page::formFieldAt()``. It used to throw ``PdfiumException`` on a
  deleted page.

v0.4.0 (2026-11-28)
-------------------

Features:

- ``Document::formType()``: whether the document has an AcroForm, an XFA form or none.
- ``Page::formFields()`` and ``Page::formFieldAt()``: the page's form fields as ``FormField``
  objects, with their name, tooltip, type, value, checked state, rectangle, options and flags.
- ``FormField::setValue()``, ``setChecked()`` and ``select()``: fill in text fields, checkboxes,
  radio buttons, combo boxes and list boxes, in place, also in encrypted documents.
- ``Page::flatten()``: turn a page's annotations and form fields into page content, for the screen
  or for printing, in place.
- Value classes ``FormFieldOption`` and ``FormFieldFlags``, and the enums ``FormType`` and
  ``FormFieldType``.
- ``Page::annotationCount()``, ``annotations()`` and ``annotation()``: a page's annotations, as
  ``Annotation`` objects with ``type()``, ``index()``, ``rect()`` and ``flags()``, and the
  ``Annotation::FLAG_*`` constants for the flags.
- ``Annotation::color()``, ``interiorColor()``, ``border()``, ``quadPoints()``, ``vertices()``,
  ``line()`` and ``inkStrokes()``: an annotation's colours, border and geometry.
- ``Annotation::hasKey()``, ``valueType()``, ``stringValue()`` and ``numberValue()``: read its
  dictionary by key. ``appearance()``: read its appearance stream for one of the
  ``Annotation::APPEARANCE_*`` modes.
- Value classes ``Point`` and ``Border``. Create ``Point`` and ``Quad`` with ``new``.
- ``Page::addAnnotation()``: add an annotation of one of the 13 types PDFium creates.
- ``Page::removeAnnotation()`` and ``Annotation::remove()``: take an annotation off its page. Every
  ``Annotation`` for it throws afterwards.
- ``Annotation::setRect()``, ``setFlags()``, ``setColor()``, ``setInteriorColor()``,
  ``setBorder()``, ``addQuadPoints()``, ``setQuadPoints()``, ``addInkStroke()``,
  ``removeInkStrokes()`` and ``setStringValue()``: change an annotation in place.
- ``Annotation::setAppearance()`` and ``clearAppearance()``: write and remove its appearance stream.
  ``setColor()`` and ``setInteriorColor()`` throw while a normal appearance stream exists, instead
  of dropping it.
- ``Annotation::linkedAnnotation()``: the annotation on the same page that a key such as ``Popup``
  or ``IRT`` points to. ``Annotation::link()``: a link annotation's ``Link``. ``setUri()``: make it
  open a URI.
- ``Annotation::attachment()`` and ``setAttachment()``: read and replace the file of a
  FileAttachment annotation, as an ``Attachment`` that keeps the annotation alive. It sits outside
  the document's attachment list, so its ``index()`` throws.
- Saving an encrypted document encrypts what you set on its annotations.
- Change and remove form fields (Widget annotations); the next ``render()`` shows the change.
- Two ``Page`` objects for one page share its annotations. See the behaviour notes for these and
  for damaged annotation lists.
- ``Document::deletePage()``: remove a page.
- ``Document::create()`` and ``Document::addPage()``: start a document with no pages and add blank
  pages of any size at any position.
- ``Document::insertPages()``: copy pages of another document, or of the same one, into a document
  at any position.
- ``Document::movePages()``: reorder pages.
- ``Document::nUp()``: a new document with the pages scaled onto sheets of a given size, several
  to a sheet.
- ``Page::setRotation()`` and the page boxes: ``mediaBox()``, ``cropBox()``, ``bleedBox()``,
  ``trimBox()`` and ``artBox()`` with their setters, as ``Rect`` values in points.
- A ``Page`` held from before an edit follows its page to its new index, and so do the
  ``Annotation`` and ``FormField`` objects of the page.
- Once you delete a page, or a failed edit leaves its position unknown, the ``Page`` and every
  ``TextPage``, ``Annotation`` and ``FormField`` made from it throw ``PdfiumException`` from every
  method. ``PageIterator::current()`` gives the page at ``key()`` after the edit.
- ``Document::javaScripts()``: the scripts in the document's JavaScript name tree, as ``JavaScript``
  values with a name and the source. Runs nothing.
- ``Document::save()`` and ``toString()`` options ``incremental: true`` (keep the original file
  and append the changes) and ``version`` (the PDF version written in the header).
- Ini setting ``pdfium.font_paths``: the directories PDFium scans for fonts that a PDF does not
  embed.
- ``Document::fromFile()`` option ``lazy: true``: read a local file as PDFium needs it instead of
  loading it whole.
- While a lazy document reads a file, ``Document::save()``, ``Bitmap::savePng()`` and
  ``saveJpeg()`` throw ``FileException`` instead of overwriting that file in place. Replacing it
  with a new copy still works.

Fixes:

- ``Document::permissions()`` reports every permission for an unencrypted document PDFium built in
  memory, such as the result of ``extractPages()`` or ``merge()``. It used to report none.
- ``Document::extractPages()`` throws ``MemoryException``, not a fatal error, when its page indexes
  would not fit under ``memory_limit``.

v0.3.0 (2026-11-21)
-------------------

Features:

- ``Page::render()`` option ``region``: render only a rectangle of the page, given as a ``Rect`` in
  points, as for ``TextPage::textIn()``.
- ``Page::render()`` option ``annotations: false``: render the page without annotations or form
  fields.
- ``Page::render()`` option ``transparent: true``: render on a transparent background, with alpha
  in PNG output. JPEG output is drawn on white.
- ``Page::render()`` option ``grayscale: true``: render a gray image, with one-channel PNG and JPEG
  output (two channels, gray and alpha, in a transparent PNG).
- ``Document::permanentId()`` and ``Document::changingId()``: the file's identifiers. The first is
  set when the file is created; the second changes with each save.
- ``Document::bookmarks()``: the outline, as a tree of ``Bookmark`` values with their titles,
  colours, styles and where they lead.
- ``Page::openAction()`` and ``Page::closeAction()``: the actions a viewer runs when it opens or
  closes the page.
- ``Page::links()`` and ``Page::linkAt()``: the page's link annotations, with where they lead.
- Value classes ``Bookmark``, ``Link``, ``Quad``, ``Destination`` (a page in this document and how
  to show it) and ``Action`` (what a link, bookmark or page event does: go to a page, open a URI or
  another file).
- ``Document::attachmentCount()``, ``attachments()`` and ``attachment()``: list embedded files as
  ``Attachment`` objects with a name, contents and ``metadata()``. The metadata gives the
  description, MIME type, relationship, dates and checksum.
- ``Document::addAttachment()`` and ``deleteAttachment()``: embed a file in the document or remove
  one. ``save()`` and ``toString()`` write the change out.
- ``Document::signatureCount()`` and ``signatures()``: list the document's signature fields as
  ``Signature`` values with the contents, byte range, sub-filter, reason, time and certification
  level.
- ``Document::isTagged()``: whether the document says it is a tagged PDF.
- ``Document::language()`` and ``Document::setLanguage()``: read and set the document's language.
  ``save()`` and ``toString()`` write the change out.

v0.2.0 (2026-11-15)
-------------------

Features:

- ``Page::textPage()``: a ``TextPage`` that reads the page's text once and keeps it.
- ``TextPage::chars()``: every character, or a range of them, with its boxes, origin, font name,
  size, weight and flags, fill and stroke colours, angle and text matrix.
- ``TextPage::charCount()``: the number of characters.
- ``TextPage::charIndexAt()``: the character at a point.
- ``TextPage::textIn()``: the text inside a rectangle, given as a new ``Rect``.
- ``TextPage::textInEach()``: the text inside each of many rectangles, reading the page once.
- ``TextPage::search()``: matches with their character range, text and rectangles.
- ``TextPage::webLinks()``: URLs and email addresses written in the text.
- ``TextPage::text()``: the same as ``Page::text()``.
- Value classes for the results: ``Rect``, ``Char``, ``Color``, ``Matrix``, ``TextMatch`` and
  ``WebLink``.

Changes:

- ``Page::text()`` gives a hyphen that PDFium joins across a line break as ``-``, not U+FFFE.
- ``Page::text()`` leaves out a character PDFium cannot map to Unicode, instead of U+FFFE.

v0.1.0 (2026-11-07)
-------------------

First release, built against PDFium |pdfium_version|.

Features:

- Open PDFs from a file or a string, with an optional password.
- Read the page count, metadata, permissions, page sizes, rotation and text.
- Iterate over pages.
- Render pages to PNG or JPEG.
- Split, merge and save documents.

Supported:

- PHP 8.2 to 8.5, NTS and ZTS.
- Linux x86_64 and arm64 (glibc and musl), macOS arm64.
- Installation with ``pie install chaikivskyi/php-pdfium``.
