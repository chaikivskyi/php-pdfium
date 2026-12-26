PHP API
=======

.. php:namespace:: Pdfium

All classes and constants live in the ``Pdfium`` namespace. ``pdfium.stub.php`` has the exact
signatures; use the :ref:`alphabetical index <genindex>` to look up any class, method or property
by name.

You cannot create these classes with ``new``, except :php:class:`Rect`, :php:class:`Quad`,
:php:class:`Point`, :php:class:`Color`, :php:class:`ColorScheme` and :php:class:`Matrix`. Get the
others as follows:

.. list-table::
   :header-rows: 1
   :widths: 20 80

   * - Class
     - How you get or use it
   * - :php:class:`Document`
     - :php:meth:`Document::fromFile`, :php:meth:`Document::fromString`,
       :php:meth:`Document::fromImages` or :php:meth:`Document::create`; or
       :php:meth:`Document::extractPages`, :php:meth:`Document::merge` or
       :php:meth:`Document::nUp`, which return a new one.
   * - :php:class:`Rect`
     - Create it with ``new`` and pass it to :php:meth:`TextPage::textIn`,
       :php:meth:`TextPage::textInEach`, :php:meth:`Page::render`, :php:meth:`Page::addAnnotation`,
       :php:meth:`Page::clip`, :php:meth:`Page::transform`, :php:meth:`PathObject::fromRect`,
       :php:meth:`Annotation::setRect`, :php:meth:`Matrix::applyToRect` or a box setter such as
       :php:meth:`Page::setCropBox`.
   * - :php:class:`Quad`
     - Create it with ``new`` and pass it to :php:meth:`Annotation::addQuadPoints` and
       :php:meth:`Annotation::setQuadPoints`.
   * - :php:class:`Point`
     - Create it with ``new`` and pass it to :php:meth:`Annotation::addInkStroke` or
       :php:meth:`Matrix::apply`.
   * - :php:class:`Bitmap`
     - Returned by :php:meth:`Page::render`, :php:meth:`Page::renderWithMatrix`,
       :php:meth:`PageObject::fillPattern`, :php:meth:`PageObject::strokePattern`,
       :php:meth:`ImageObject::bitmap`, :php:meth:`ImageObject::renderedBitmap` or
       :php:meth:`TextObject::renderedBitmap`, or created with :php:meth:`Bitmap::create`,
       :php:meth:`Bitmap::fromPixels`, :php:meth:`Bitmap::fromPngString`,
       :php:meth:`Bitmap::fromPngFile`, :php:meth:`Bitmap::fromJpegString` or
       :php:meth:`Bitmap::fromJpegFile`.
   * - :php:class:`Color`
     - Create it with ``new`` to pass to :php:meth:`Bitmap::fillRect`, :php:class:`ColorScheme`,
       :php:meth:`Page::render`, :php:meth:`Page::renderWithMatrix`,
       :php:meth:`PageObject::setFillColor` or :php:meth:`PageObject::setStrokeColor`, or read it
       from text, bookmarks, annotations, form fields and page objects.
   * - :php:class:`ColorScheme`
     - Create it with ``new`` from four :php:class:`Color` values and pass it to
       :php:meth:`Page::render`.
   * - :php:class:`Matrix`
     - Create it with ``new`` or :php:meth:`Matrix::identity` to pass to
       :php:meth:`Page::renderWithMatrix`, :php:meth:`Page::transform`, :php:meth:`Page::stamp`,
       :php:meth:`PageObject::setMatrix`, :php:meth:`PageObject::transform` or
       :php:meth:`PageObject::transformClipPath`, or read :php:attr:`Char::matrix <Char::$matrix>`
       or :php:meth:`PageObject::matrix`.
   * - :php:class:`PathObject`
     - Create a detached path with :php:meth:`PathObject::create` or
       :php:meth:`PathObject::fromRect` and insert it with :php:meth:`Page::insertObject` or
       :php:meth:`Annotation::appendObject`, or get existing ones from a page.
   * - :php:class:`ImageObject`
     - Create a detached image bound to a document with :php:meth:`ImageObject::create`, load data
       with :php:meth:`ImageObject::setBitmap`, :php:meth:`ImageObject::loadJpegString` or
       :php:meth:`ImageObject::loadJpegFile`, and insert it with :php:meth:`Page::insertObject` or
       :php:meth:`Annotation::appendObject`, or get existing ones from a page.
   * - :php:class:`Font`
     - Load it into a document with :php:meth:`Font::standard`, :php:meth:`Font::load` or
       :php:meth:`Font::loadCidType2`, or get it from a text object.
   * - :php:class:`TextObject`
     - Create detached text with :php:meth:`TextObject::create`, fill it with
       :php:meth:`TextObject::setText`, and insert it with :php:meth:`Page::insertObject` or
       :php:meth:`Annotation::appendObject`, or get existing ones from a page.
   * - :php:class:`PageXObject`
     - Copy a page into a document with :php:meth:`PageXObject::fromPage`, then draw it with
       :php:meth:`Page::stamp` or turn it into a detached form object with
       :php:meth:`PageXObject::toFormObject`.
   * - Everything else
     - Get it from the document.

Cloning and serialising:

.. list-table::
   :header-rows: 1
   :widths: 75 25

   * - Classes
     - Clone and serialise
   * - :php:class:`Document`, :php:class:`Page`, :php:class:`TextPage`, :php:class:`PageIterator`,
       :php:class:`Bitmap`, :php:class:`Attachment`, :php:class:`Annotation`,
       :php:class:`FormField`, :php:class:`Font`, :php:class:`ContentMark`,
       :php:class:`PageXObject` and :php:class:`PageObject` (and its subclasses)
     - Not possible.
   * - The value classes: :php:class:`Metadata`, :php:class:`Permissions`, :php:class:`Size`,
       :php:class:`Rect`, :php:class:`Char`, :php:class:`Color`, :php:class:`ColorScheme`,
       :php:class:`Matrix`, :php:class:`TextMatch`, :php:class:`WebLink`, :php:class:`Bookmark`,
       :php:class:`Link`, :php:class:`Quad`, :php:class:`Destination`, :php:class:`Action`,
       :php:class:`JavaScript`, :php:class:`PathSegment`,
       :php:class:`AttachmentMetadata`, :php:class:`ImageMetadata`, :php:class:`Border`,
       :php:class:`Signature`, :php:class:`Point`, :php:class:`FormFieldOption`,
       :php:class:`FormFieldFlags` and :php:class:`XfaPacket`
     - Possible. These classes are read-only.


Constants
---------

.. php:const:: PDFIUM_BUILD

   The PDFium build the extension was compiled against, as an int: ``8125`` for ``chromium/8125``.
   ``./configure`` reads it from the ``VERSION`` file of the pdfium-binaries tree, the downloaded
   one or the one given with ``--with-pdfium=DIR``.

.. php:const:: VERSION

   The extension's version as a string, the same as ``phpversion('pdfium')``.


Documents
---------

.. php:class:: Document

   A PDF document. Implements ``\Countable`` and ``\IteratorAggregate``, so ``count($doc)`` and
   ``foreach ($doc as $index => $page)`` both work.

   You can delete, add, copy in, move and rotate pages, and give them new boxes. Only
   :php:meth:`save` or :php:meth:`toString` writes the edits out; see :ref:`page-editing`.

   .. rubric:: Opening

   .. php:staticmethod:: fromFile(string $path, ?string $password = null, bool $lazy = false) -> Document

      Reads a PDF file through PHP streams, so stream wrappers such as ``phar://`` or ``s3://`` work
      and ``open_basedir`` applies. The extension keeps the whole file in PHP memory and does not
      use the file again.

      With ``$lazy`` true, the extension instead keeps a local file open and reads it as PDFium
      needs it; see :ref:`large-files`.

      :param string $path: Path or stream URL.
      :param ?string $password: Password for an encrypted document.
      :param bool $lazy: Read the file on demand instead of loading it whole. Local files only; do
         not change the file while the document exists.
      :rtype: Document
      :throws \\ValueError: The path is empty, or the path or password contains a NUL byte.
      :throws FileException: The file cannot be read, the path is too long, or it is outside
         ``open_basedir``.
      :throws MemoryException: The file would not fit under ``memory_limit``.
      :throws FormatException: The file is not a PDF or is corrupted.
      :throws PasswordException: A password is needed, or the password is wrong.
      :throws UnsupportedException: The document uses encryption PDFium does not support, or
         ``$lazy`` is true and the path goes through a stream wrapper.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:staticmethod:: create() -> Document

      Returns a new document with no pages, and no metadata beyond what PDFium writes. Add pages
      with :php:meth:`addPage`; :php:meth:`save` and :php:meth:`toString` write it out.

      A document saved with no pages opens again with ``pageCount()`` of ``0``.

      :rtype: Document
      :throws MemoryException: PDFium cannot create a document.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:staticmethod:: fromString(string $bytes, ?string $password = null) -> Document

      Opens a PDF from a string. The document keeps the string in memory without copying it.

      :param string $bytes: The contents of a PDF file.
      :param ?string $password: Password for an encrypted document.
      :rtype: Document
      :throws \\ValueError: The string is empty, or the password contains a NUL byte.
      :throws FormatException: The data is not a PDF or is corrupted.
      :throws PasswordException: A password is needed, or the password is wrong.
      :throws UnsupportedException: The document uses encryption PDFium does not support.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:staticmethod:: fromImages(array $images, float $dpi = 72.0) -> Document

      Returns a new document with one page per entry in ``$images``, in order (array keys are
      ignored). Each entry is a :php:class:`Bitmap` or a path to a JPEG or PNG file read through
      PHP streams, so stream wrappers and ``open_basedir`` apply. Each page is sized in points to
      the image's pixel size × ``72 / $dpi``.

      JPEG files (identified by their ``FF D8`` signature) are embedded as ``/DCTDecode`` without
      re-encoding; PNG files (identified by the PNG signature) are decoded to a bitmap, preserving
      alpha. See :ref:`page-objects` for the ``libjpeg`` header check, pixel ceiling and truncation
      caveat, and :ref:`threads` for lock release during reads and decoding. The returned document
      has no metadata beyond what PDFium writes, as :php:meth:`create` does.

      :param array $images: :php:class:`Bitmap` instances or JPEG/PNG file paths.
      :param float $dpi: Resolution used to convert pixels to points; finite and greater than ``0``.
      :rtype: Document
      :throws \\ValueError: ``$images`` is empty, contains an empty path or a path with a NUL byte,
         or ``$dpi`` is not finite, not greater than ``0``, or produces a page size outside the
         valid 32-bit float range.
      :throws \\TypeError: An element of ``$images`` is not a :php:class:`Bitmap` or ``string``.
      :throws FileException: A path cannot be read, is too long, or is outside ``open_basedir``.
      :throws FormatException: A file is empty, not a recognised JPEG or PNG, is corrupted, is a
         JPEG of 2 GiB or more or with a side above 65,500 pixels, or is a PNG outside ``Bitmap``
         dimension limits.
      :throws MemoryException: The input list, a file, or decoding a PNG does not fit under
         ``memory_limit``, or PDFium/``libpng`` runs out of memory creating the document, page,
         image, bitmap wrapper or PNG reader.
      :throws PdfiumException: PDFium cannot set the image bitmap or matrix, insert the image
         object, or generate page content.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: Information

   .. php:method:: pageCount() -> int

      Returns the number of pages. Fast: loads no page.

      :rtype: int
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: count() -> int

      Returns the same as :php:meth:`pageCount`, so ``count($doc)`` works.

      :rtype: int
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: pageLabel(int $index) -> ?string

      Returns the label of the page at ``$index`` as UTF-8, for example ``"iv"`` or ``"A-3"``, built
      from the document's ``/PageLabels`` and cut at its first null character. An empty label, such
      as one from a range with neither a prefix (``/P``) nor a numbering style (``/S``), comes back
      as ``""``. A page outside every range gets its page number, counting from 1, such as ``"1"``.
      Without ``/PageLabels`` the result is ``null``.

      :param int $index: Page number, starting at 0.
      :rtype: ?string
      :throws \\ValueError: The index is out of range.
      :throws MemoryException: The label would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: pageSize(int $index) -> Size

      Returns the size of the page at ``$index`` in points, as :php:meth:`Page::width` and
      :php:meth:`Page::height` give it, without loading the page. See :php:class:`Size`.

      :param int $index: Page number, starting at 0.
      :rtype: Size
      :throws \\ValueError: The index is out of range.
      :throws FormatException: PDFium cannot read the page's size.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: pageMode() -> PageMode

      Returns how the document asks to be shown when opened (its ``/PageMode``). See
      :php:class:`PageMode`.

      :rtype: PageMode
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: metadata() -> Metadata

      Returns the document's title, author and so on. See :php:class:`Metadata`.

      :rtype: Metadata
      :throws MemoryException: An entry would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: permissions() -> Permissions

      Returns the permission flags a user without the owner password gets, even when the owner
      password opened the document. The extension reports them and does not enforce them.
      :php:meth:`effectivePermissions` returns the flags for the password used. See
      :php:class:`Permissions`.

      :rtype: Permissions
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: effectivePermissions() -> Permissions

      Returns the permission flags for the password used: everything allowed when the document is
      not encrypted or the owner password opened it, otherwise the same flags as
      :php:meth:`permissions`. See :php:class:`Permissions`.

      :rtype: Permissions
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: version() -> ?int

      Returns the PDF version as 10 × major + minor, for example ``17`` for PDF 1.7. A catalog
      ``/Version`` wins over the file header, even when it is lower, but only as a name of one
      digit, a dot and one digit, such as ``/2.0``. You get ``0`` when neither gives a version, as
      with a ``%PDF-`` header without digits, and ``null`` for a document that was not read from a
      file or string.

      :rtype: ?int
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: hasValidCrossReferenceTable() -> bool

      Returns whether PDFium read the file's cross-reference table as it is. ``false`` means PDFium
      had to rebuild it by scanning the file, which happens with damaged or hand-edited files. A
      document that was not read from a file or string also gives ``false``.

      :rtype: bool
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: trailerEnds() -> array

      Returns the byte offset where each trailer of the file ends, in file order, counted from the
      file's ``%PDF-`` header. Each incremental save adds one, and a linearised file also lists the
      trailer of its first page. Some ends can be missing, and ends past 4 GiB wrap around; see
      :ref:`signatures`. It reads the bytes the document was opened from on each call, so edits
      since then do not change the result. A document that was not read from a file or string
      gives an empty array.

      :rtype: int[]
      :throws MemoryException: The offsets would not fit under ``memory_limit``.
      :throws FormatException: The document was opened with ``lazy: true`` and this call could not
         read its file in full. As after a failed page load, the document then refuses to be
         saved; see :ref:`large-files`.
      :throws PdfiumException: PDFium lists more trailer ends than it counted just before.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: isLinearized() -> ?bool

      Returns whether the file is linearised ("fast web view"), judged from the bytes the document
      was opened from. A linearised file whose length changed afterwards, even by one byte added at
      its end, reads as ``false``. Edits since opening do not change the result. You get ``null``
      for a document that was not read from a file or string.

      :rtype: ?bool
      :throws FormatException: The document was opened with ``lazy: true`` and this call could not
         read its file in full. The document can still be saved; see :ref:`large-files`.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: isTagged() -> bool

      Returns whether the document says it is a tagged PDF (its ``/MarkInfo`` has ``/Marked``
      set). Does not check that the document has a usable structure tree. See :ref:`accessibility`.

      :rtype: bool
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: language() -> ?string

      Returns the document's language (its ``/Lang``) as PDFium reads it, for example ``"en-US"``,
      as UTF-8. Returns ``null`` when there is none, it is empty, or PDFium cannot read it as text.
      See :ref:`accessibility`.

      :rtype: ?string
      :throws MemoryException: It would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setLanguage(string $language) -> void

      Sets the document's language, for example ``"en-US"``, without checking that it is a
      language tag. Pass an empty string to mark the language unknown; :php:meth:`language` then
      returns ``null``.

      Changes the loaded document; :php:meth:`save` or :php:meth:`toString` writes it out.

      :param string $language: The language, as UTF-8.
      :throws \\ValueError: ``$language`` is not valid UTF-8, contains a NUL byte or the escape
         character, or starts with what a PDF reader would take for a byte order mark (see
         :ref:`accessibility`).
      :throws MemoryException: ``$language`` would not fit under ``memory_limit``.
      :throws PdfiumException: PDFium cannot set it.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: permanentId() -> ?string

      Returns the first of the file's two identifiers (its ``/ID``): set when the file was created
      and meant to stay the same in later versions. Returns ``null`` when the file has none or it
      is empty.

      The identifier is raw bytes: use ``bin2hex()`` to show it.

      :rtype: ?string
      :throws MemoryException: The identifier would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: changingId() -> ?string

      Returns the second of the file's two identifiers (its ``/ID``), which changes each time the
      file is saved. Returns ``null`` when the file has none or it is empty.

      The identifier is raw bytes: use ``bin2hex()`` to show it.

      :rtype: ?string
      :throws MemoryException: The identifier would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: Navigation

   .. php:method:: bookmarks() -> array

      Returns the document outline: the top-level :php:class:`Bookmark` entries, in order, each
      with its :php:attr:`Bookmark::children <Bookmark::$children>`. Returns an empty array when
      the document has no outline.

      .. code-block:: php

         function toc(array $bookmarks, int $level = 0): void
         {
             foreach ($bookmarks as $b) {
                 echo str_repeat('  ', $level), $b->title;
                 if ($b->destination) {
                     echo ' ... ', $b->destination->pageIndex + 1;
                 }
                 echo "\n";
                 toc($b->children, $level + 1);
             }
         }
         toc($doc->bookmarks());

      Cuts short an outline that loops or nests deeper than 100 levels; see :ref:`navigation`.

      :rtype: Bookmark[]
      :throws MemoryException: The outline would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: findBookmark(string $title) -> ?Bookmark

      Returns the first outline entry, in outline order, whose whole title matches ``$title``.
      PDFium ignores case, so ``"chapter 1"`` finds ``"Chapter 1"``. The entry comes with its
      children, read the way :php:meth:`bookmarks` reads them; see :ref:`navigation`. Returns
      ``null`` when no entry matches.

      :param string $title: The title, as UTF-8.
      :rtype: ?Bookmark
      :throws \\ValueError: ``$title`` is empty, is not valid UTF-8 or contains a NUL byte. PDFium
         never matches an empty title, not even an entry whose title is empty.
      :throws FormatException: The outline nests deeper than 100 levels; see :ref:`navigation`.
      :throws MemoryException: ``$title``, the outline or the entry would not fit under
         ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: JavaScript

   .. php:method:: javaScripts() -> array

      Returns the scripts in the document's ``/JavaScript`` name tree, as :php:class:`JavaScript`
      values in the order PDFium lists them. Returns an empty array when the document has none.
      Runs nothing.

      See :ref:`javascript` for what is and is not included, and for a crafted file that can keep
      this call busy for minutes.

      .. code-block:: php

         foreach ($doc->javaScripts() as $js) {
             echo $js->name, ': ', strlen($js->script), " bytes\n";
         }

      :rtype: JavaScript[]
      :throws MemoryException: The scripts would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: Attachments

   .. php:method:: attachmentCount() -> int

      Returns the number of files embedded in the document.

      :rtype: int
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: attachments() -> array

      Returns every embedded file as an :php:class:`Attachment`, keyed by the index that
      :php:meth:`attachment` and :php:meth:`deleteAttachment` take. Leaves out an entry PDFium
      cannot read, so keys can skip numbers.

      .. code-block:: php

         foreach ($doc->attachments() as $index => $a) {
             $bytes = $a->contents();
             if ($bytes !== null) {
                 // names can be empty, repeated or unsafe
                 file_put_contents("/tmp/out/$index.bin", $bytes);
             }
         }

      :rtype: Attachment[]
      :throws MemoryException: The list would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: attachment(int $index) -> Attachment

      Returns one embedded file.

      :param int $index: Attachment number, starting at 0.
      :rtype: Attachment
      :throws \\ValueError: The index is out of range.
      :throws FormatException: PDFium cannot read the entry.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: addAttachment(string $name, string $contents, ?string $description = null) -> Attachment

      Embeds a file in this document, in place: :php:meth:`save` or :php:meth:`toString` writes it
      out. PDFium sets the size, creation date (local time, with no time zone) and checksum; the
      MIME type, relationship and modification date stay empty. Set the modification date with
      ``Attachment::setStringValue('ModDate', ...)``.

      The new file can take any index. Every :php:class:`Attachment` fetched from the document's
      list before this call is now stale; an annotation's file is not. See :ref:`attachments`.

      :param string $name: The file name, as UTF-8.
      :param string $contents: The file's bytes.
      :param ?string $description: Shown by viewers next to the file, as UTF-8.
      :rtype: Attachment
      :throws \\ValueError: ``$name`` is empty; ``$name`` or ``$description`` is not valid UTF-8,
         contains a NUL byte or the escape character, or starts with what a PDF reader would take
         for a byte order mark (see :ref:`accessibility`); or ``$contents`` is 2 GiB or more, more
         than PDFium can store (see :ref:`attachments`).
      :throws PdfiumException: PDFium refuses: the name may already be used, or the list of
         attachments is damaged. Also when PDFium cannot store the contents or description; the
         extension then removes the new entry if possible, and the message says when it stays.
      :throws MemoryException: The name or description would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: deleteAttachment(int $index) -> void

      Removes an embedded file from this document, in place. Every :php:class:`Attachment` fetched
      from the document's list earlier becomes stale; an annotation's file does not. See
      :ref:`attachments` for what a saved PDF keeps.

      To delete several, collect their indexes first and delete from the highest down:

      .. code-block:: php

         $doomed = [];
         foreach ($doc->attachments() as $index => $a) {
             if (str_ends_with($a->name(), '.tmp')) {
                 $doomed[] = $index;
             }
         }
         foreach (array_reverse($doomed) as $index) {
             $doc->deleteAttachment($index);
         }

      :param int $index: Attachment number, starting at 0.
      :throws \\ValueError: The index is out of range.
      :throws PdfiumException: PDFium cannot delete the entry.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: Signatures

   .. php:method:: signatureCount() -> int

      Returns how many signature fields are at the top of the form's field list, signed or not.

      :rtype: int
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: signatures() -> array

      Returns every signature field at the top of the form's field list as a
      :php:class:`Signature`, signed or not, in order and with repeats. Returns an empty array when
      there are none. See :ref:`signatures`.

      .. code-block:: php

         foreach ($doc->signatures() as $s) {
             if ($s->contents !== null) {
                 echo $s->subFilter, ' ', $s->time, ' ', $s->reason, "\n";
             }
         }

      :rtype: Signature[]
      :throws MemoryException: The list would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: Forms

   .. php:method:: formType() -> FormType

      Returns which kind of form the document has, read from its catalog; see
      :php:class:`FormType`. Like :php:meth:`xfaPackets`, it leaves the document unchanged.

      :rtype: FormType
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: xfaPackets() -> array

      Returns the raw packets in the document's ``/XFA`` entry in PDF order, or an empty array for
      non-XFA documents. See :ref:`forms`.

      :rtype: XfaPacket[]
      :throws MemoryException: The packets would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: Pages

   .. php:method:: page(int $index) -> Page

      Loads one page. A page with unwritten edits comes with them; see :ref:`page-copies`.

      :param int $index: Page number, starting at 0.
      :rtype: Page
      :throws \\ValueError: The index is out of range.
      :throws FormatException: PDFium cannot load the page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: deletePage(int $index) -> void

      Removes a page from this document. Deleting the only page leaves a document with no pages,
      which :php:meth:`save` and :php:meth:`toString` can write.

      Deleting inside ``foreach`` can make the loop skip a page; see :ref:`page-editing`.

      :param int $index: Page number, starting at 0.
      :throws \\ValueError: The index is out of range.
      :throws PdfiumException: PDFium did not remove the page; held pages may then throw, see
         :ref:`failed edits <failed-edits>`.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: addPage(float $width, float $height, ?int $index = null) -> Page

      Adds a blank page of ``$width`` by ``$height`` points and returns it.

      The page is unrotated and exactly this size, whatever rotation or crop box its place in the
      page tree would give it.

      Adding inside ``foreach`` can make the loop see a page again. See :ref:`page-editing`.

      :param float $width: Width in points; finite and greater than 0.
      :param float $height: Height in points; finite and greater than 0.
      :param ?int $index: Where the page goes, from 0 to ``pageCount()``; ``null`` puts it after
         the last page.
      :rtype: Page
      :throws \\ValueError: A size is not finite or not above 0 once rounded to a float, or the
         index is out of range.
      :throws PdfiumException: PDFium cannot add the page, as can happen on a :ref:`damaged page
         tree <damaged-page-trees>`; held pages may then throw, see
         :ref:`failed edits <failed-edits>`.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: insertPages(Document $source, ?array $indexes = null, ?int $index = null, bool $removeSecurity = false) -> void

      Copies pages of ``$source`` into this document at ``$index``. ``$indexes`` lists int page
      indexes of ``$source`` in the order wanted, duplicates kept; ``null`` copies every page.

      ``$source`` may be this document; the pages then go through a temporary copy, so memory
      holds them twice during the call.

      What the copy leaves behind or changes:

      - Copies pages only (no bookmarks, document attachments or viewer preferences); see
        :ref:`copied-pages`.
      - Sets the document's producer to ``"PDFium"``, replacing the old one, if the file has
        document information (what :php:meth:`metadata` reads), as most files do.

      A copy can take its rotation and crop box from where it lands in this document's page tree,
      so its size and rotation can differ from the source page's.

      Inserting inside ``foreach`` can make the loop see a page again. See :ref:`page-editing`.

      :param Document $source: The document to copy from.
      :param ?array $indexes: Page indexes of ``$source``; ``null`` means every page.
      :param ?int $index: Where the pages go, from 0 to ``pageCount()``; ``null`` puts them after
         the last page.
      :param bool $removeSecurity: Needed only when ``$source`` is another, encrypted document:
         pass ``true`` to let its pages go without the source's password. They take this
         document's encryption, if any.
      :throws \\ValueError: ``$source`` has no pages, ``$indexes`` is empty or holds an index
         outside ``$source``'s pages, or ``$index`` is out of range.
      :throws \\TypeError: An element of ``$indexes`` is not an int.
      :throws UnsupportedException: ``$source`` is another, encrypted document and
         ``$removeSecurity`` is false, or an edited page it copies holds
         :ref:`refused content <page-write-back>`.
      :throws FormatException: ``$source`` or this document was opened with ``lazy: true`` and its
         file could not be read in full; a target that was not is left as it was. See
         :ref:`large-files`.
      :throws MemoryException: The indexes would not fit under ``memory_limit``, or PDFium cannot
         make the temporary copy that copying within this document needs.
      :throws PdfiumException: PDFium cannot write an edited page it copies, or cannot copy the
         pages, as can happen on a :ref:`damaged page tree <damaged-page-trees>`; held pages may
         then throw, see
         :ref:`failed edits <failed-edits>`.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: movePages(array $indexes, int $to) -> void

      Moves the pages at ``$indexes`` so that they sit at ``$to``, ``$to + 1``, ... in the order
      listed.

      A moved page can take its rotation, boxes, fonts and images from its new place in the page
      tree, so its size, rotation and look can change.

      Moving pages inside ``foreach`` can make the loop skip or repeat a page. See
      :ref:`page-editing`.

      :param array $indexes: Distinct int page indexes to move.
      :param int $to: Where the first listed page goes, from 0 to ``pageCount() - count($indexes)``.
      :throws \\ValueError: ``$indexes`` is empty, holds an index twice or one outside the pages, or
         ``$to`` is out of range.
      :throws \\TypeError: An element of ``$indexes`` is not an int.
      :throws MemoryException: The indexes would not fit under ``memory_limit``.
      :throws PdfiumException: PDFium fails, as it can on a :ref:`damaged page tree
         <damaged-page-trees>`; every held page then throws, see :ref:`failed edits <failed-edits>`.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: pages() -> PageIterator

      Returns an iterator over all pages. The iterator loads one page at a time.

      :rtype: PageIterator

   .. php:method:: getIterator() -> PageIterator

      Returns the same as :php:meth:`pages`, so ``foreach ($doc as $index => $page)`` works.

      :rtype: PageIterator

   .. rubric:: Splitting, merging and saving

   .. php:method:: extractPages(array $indexes, bool $removeSecurity = false) -> Document

      Returns a new document with the given pages, in the given order. A page can appear more than
      once. The result is unencrypted and keeps viewer preferences, copied annotations and form
      fields (without ``/AcroForm``, so :php:meth:`formType` is ``None``); see :ref:`copied-pages`.

      :param array $indexes: A non-empty list of page numbers (``int[]``).
      :param bool $removeSecurity: Pass ``true`` if this document is encrypted, because PDFium
         cannot encrypt the result.
      :rtype: Document
      :throws \\ValueError: The list is empty, or an index is out of range.
      :throws \\TypeError: An element is not an ``int``.
      :throws UnsupportedException: This document is encrypted and ``$removeSecurity`` is ``false``,
         or an edited page it copies holds :ref:`refused content <page-write-back>`.
      :throws FormatException: This document was opened with ``lazy: true`` and its file could not
         be read in full; see :ref:`large-files`.
      :throws MemoryException: The indexes would not fit under ``memory_limit``, or PDFium cannot
         create the new document.
      :throws PdfiumException: PDFium cannot copy the pages, or write an edited page it copies.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: nUp(float $width, float $height, int $columns, int $rows, bool $removeSecurity = false) -> Document

      Returns a new document with this document's pages scaled onto sheets of ``$width`` by
      ``$height`` points, ``$columns`` across and ``$rows`` down, in page order left to right, then
      top to bottom.

      Scales each page up or down to fit its cell, keeping its proportions, and centres it in the
      cell. The last sheet may be partly empty. The sheets show the pages' content only, without
      links, form fields or other annotations.

      With one column and one row, PDFium instead copies the pages whole and ignores ``$width`` and
      ``$height``: links, annotations and form fields stay (without ``/AcroForm``, so
      :php:meth:`formType` is ``None``). The result is unencrypted and keeps no viewer preferences
      or document-level data; see :ref:`copied-pages`.

      :param float $width: Sheet width in points, finite and greater than 0.
      :param float $height: Sheet height in points, finite and greater than 0.
      :param int $columns: Pages across a sheet, at least 1.
      :param int $rows: Pages down a sheet, at least 1.
      :param bool $removeSecurity: Pass ``true`` if this document is encrypted, because PDFium
         cannot encrypt the result.
      :rtype: Document
      :throws \\ValueError: A size is not finite or not above 0 once rounded to a float, or a count
         is below 1.
      :throws UnsupportedException: This document is encrypted and ``$removeSecurity`` is ``false``,
         or an edited page holds :ref:`refused content <page-write-back>`.
      :throws FormatException: This document was opened with ``lazy: true`` and its file could not
         be read in full; see :ref:`large-files`.
      :throws PdfiumException: This document has no pages, or ``$columns`` and ``$rows`` are too
         large to lay out, or PDFium cannot write an edited page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:staticmethod:: merge(array $documents, bool $removeSecurity = false) -> Document

      Returns a new document with all pages of each document, one after another. The result is
      unencrypted and keeps the first document's viewer preferences; like :php:meth:`extractPages`,
      it drops document-level data and ``/AcroForm`` (see :ref:`copied-pages`).

      :param array $documents: A non-empty list of ``Document`` objects.
      :param bool $removeSecurity: Pass ``true`` if any document is encrypted, because PDFium
         cannot encrypt the result. Without it, the exception names the index of the first
         encrypted document.
      :rtype: Document
      :throws \\ValueError: The list is empty.
      :throws \\TypeError: An element is not a ``Document``.
      :throws UnsupportedException: A document is encrypted and ``$removeSecurity`` is ``false``, or
         an edited page holds :ref:`refused content <page-write-back>`.
      :throws FormatException: A document was opened with ``lazy: true`` and its file could not be
         read in full; see :ref:`large-files`.
      :throws MemoryException: PDFium cannot create the new document.
      :throws PdfiumException: PDFium cannot copy the pages, or write an edited page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: toString(bool $removeSecurity = false, bool $incremental = false, ?int $version = null, bool $subsetFonts = false) -> string

      Returns the whole document as a PDF file in a string: a full copy, unless ``$incremental``
      is ``true``.

      :param bool $removeSecurity: ``true`` writes the document without encryption. By default an
         encrypted document stays encrypted.
      :param bool $incremental: ``true`` keeps the original file from its ``%PDF`` header on and
         appends the changes; falls back to a full copy with ``$removeSecurity`` or on documents
         without original bytes. See :ref:`pdfium-defaults`.
      :param ?int $version: PDF header version from ``10`` (1.0) to ``17`` (1.7); ``null`` lets
         PDFium choose, and out-of-range values are ignored. Ignored on incremental saves; see
         :ref:`pdfium-defaults`.
      :param bool $subsetFonts: ``true`` embeds only the glyphs used from fonts loaded since the
         document was opened. Do not use it on a document with copied pages: PDFium can damage
         their text. See :ref:`font-subsetting`.
      :rtype: string
      :throws \\ValueError: ``$version`` does not fit a 32-bit integer.
      :throws MemoryException: The result would not fit under ``memory_limit``.
      :throws FormatException: The document was opened with ``lazy: true`` and its file could not
         be read in full; see :ref:`large-files`.
      :throws UnsupportedException: An edited page holds :ref:`refused content <page-write-back>`.
      :throws PdfiumException: PDFium cannot write the document or an edited page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: save(string $path, bool $removeSecurity = false, bool $incremental = false, ?int $version = null, bool $subsetFonts = false) -> void

      Writes :php:meth:`toString` to a file, replacing it if it exists. Stream wrappers and
      ``open_basedir`` work here.

      If writing a new file fails, the extension deletes the half-written file. It replaces an
      existing file by renaming a complete copy over it where possible; see :ref:`pdfium-defaults`.

      :param string $path: File to write.
      :param bool $removeSecurity: Same as :php:meth:`toString`.
      :param bool $incremental: Same as :php:meth:`toString`; see :ref:`pdfium-defaults`.
      :param ?int $version: Same as :php:meth:`toString`; see :ref:`pdfium-defaults`.
      :param bool $subsetFonts: Same as :php:meth:`toString`; see :ref:`font-subsetting`.
      :throws \\ValueError: The path is empty or contains a NUL byte, or ``$version`` does not fit
         a 32-bit integer.
      :throws FileException: The file cannot be written, or it could only be overwritten in place
         while a document opened with ``lazy: true`` reads it; see :ref:`large-files`.
      :throws MemoryException: The result would not fit under ``memory_limit``.
      :throws FormatException: The document was opened with ``lazy: true`` and its file could not
         be read in full; see :ref:`large-files`.
      :throws UnsupportedException: An edited page holds :ref:`refused content <page-write-back>`.
      :throws PdfiumException: PDFium cannot write the document or an edited page.
      :throws BusyException: ZTS only: another thread is using PDFium.


.. php:class:: Metadata

   The document information returned by :php:meth:`Document::metadata`: a final, read-only value.
   Each property is a UTF-8 string, or ``null`` when the entry is empty or missing.

   Dates come back as stored in the PDF, for example ``D:20261031120000Z``.

   .. php:attr:: title

      ``?string``

   .. php:attr:: author

      ``?string``

   .. php:attr:: subject

      ``?string``

   .. php:attr:: keywords

      ``?string``

   .. php:attr:: creator

      ``?string``

   .. php:attr:: producer

      ``?string``

   .. php:attr:: creationDate

      ``?string``

   .. php:attr:: modDate

      ``?string``


.. php:class:: Permissions

   The permission flags returned by :php:meth:`Document::permissions` and
   :php:meth:`Document::effectivePermissions`: a final, read-only value. The extension only reports
   them and never enforces them. For an unencrypted document, all of them are ``true``.

   .. php:attr:: print

      ``bool``

   .. php:attr:: modify

      ``bool``

   .. php:attr:: copy

      ``bool``

   .. php:attr:: annotate

      ``bool``

   .. php:attr:: fillForms

      ``bool``

   .. php:attr:: extractForAccessibility

      ``bool``

   .. php:attr:: assemble

      ``bool``

   .. php:attr:: printHighQuality

      ``bool``


.. php:class:: PageMode

   An enum that :php:meth:`Document::pageMode` returns: how the document asks to be shown when
   opened.

   .. list-table::
      :header-rows: 1
      :widths: 25 75

      * - Case
        - Meaning
      * - ``Unknown``
        - A ``/PageMode`` name PDFium does not know.
      * - ``UseNone``
        - Neither outline nor thumbnails visible. Also when there is no ``/PageMode``.
      * - ``UseOutlines``
        - The outline (bookmarks) visible.
      * - ``UseThumbs``
        - Page thumbnails visible.
      * - ``FullScreen``
        - Full-screen mode.
      * - ``UseOC``
        - The optional content (layers) panel visible.
      * - ``UseAttachments``
        - The attachments panel visible.


.. php:class:: Signature

   A signature field's details, returned by :php:meth:`Document::signatures`: a final, read-only
   value. A missing or empty value comes back as ``null`` (``byteRange`` as an empty array), so an
   unsigned field is all nulls.

   It does not expose the signer's name, location and contact details, or the signature handler
   (``/Filter``).

   .. php:attr:: contents

      ``?string``: the signature's bytes as stored, usually a DER-encoded PKCS#7 or PKCS#1 object,
      with any padding the signer left. ``null`` when missing or empty.

   .. php:attr:: byteRange

      ``array``: the signed parts of the file as ``[offset, length]`` pairs, counted in the file as
      it was opened, not in :php:meth:`Document::save` or :php:meth:`Document::toString` output.
      Unchecked; a number that does not fit in 32 bits comes back wrong.

   .. php:attr:: subFilter

      ``?string``: the signature's format, such as ``adbe.pkcs7.detached`` or
      ``ETSI.CAdES.detached``; raw bytes, not necessarily valid UTF-8.

   .. php:attr:: reason

      ``?string``: the signer's stated reason, as UTF-8.

   .. php:attr:: time

      ``?string``: the signing time the file claims, such as ``D:20261118120000+02'00'``; raw
      bytes, not necessarily valid UTF-8.

   .. php:attr:: docMdpPermission

      ``?int``: the certification level the signature claims. ``null`` for an ordinary signature.

      .. list-table::
         :header-rows: 1
         :widths: 20 80

         * - Value
           - Changes the signature allows
         * - ``1``
           - None
         * - ``2``
           - Form filling and signing
         * - ``3``
           - Form filling and signing, and also annotations


.. php:class:: JavaScript

   One script from :php:meth:`Document::javaScripts`: a final, read-only value.

   .. php:attr:: name

      ``string``: the name the document gives the script, as UTF-8.

   .. php:attr:: script

      ``string``: the source, as UTF-8.


Pages
-----

.. php:class:: Page

   One page of a :php:class:`Document`. The object tracks its page when pages are deleted, added,
   copied in or moved, and :php:meth:`index` reports where the page is now.

   Once its page is deleted, or a failed edit leaves its position unknown, every method throws
   :php:exc:`PdfiumException`; see :ref:`page-editing`.

   Only one of several ``Page``\ s for a page can edit its objects, and listing them throws once
   another clips, transforms or flattens the page; see :ref:`page-copies`.

   .. php:method:: index() -> int

      Returns the page's position in its document, starting at 0.

      :rtype: int
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.

   .. php:method:: width() -> float

      Returns the width of the area where the media box and crop box overlap, in points (1/72
      inch), after rotation. For example, ``595.28`` for A4.

      :rtype: float
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: height() -> float

      Returns the height of the area where the media box and crop box overlap, in points, after
      rotation. For example, ``841.89`` for A4.

      :rtype: float
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: rotation() -> int

      Returns the rotation in degrees: ``0``, ``90``, ``180`` or ``270``. Unlike the box getters,
      it includes a rotation the page takes from its page tree; see :ref:`page-editing`.

      :rtype: int
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setRotation(int $degrees) -> void

      Sets the rotation, clockwise and absolute: it replaces the current rotation rather than
      adding to it. :php:meth:`width` and :php:meth:`height` follow, also on every other
      :php:class:`Page` object at the same index.

      :param int $degrees: ``0``, ``90``, ``180`` or ``270``.
      :throws \\ValueError: ``$degrees`` is another value.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: mediaBox() -> ?Rect
                   cropBox() -> ?Rect
                   bleedBox() -> ?Rect
                   trimBox() -> ?Rect
                   artBox() -> ?Rect

      Returns the page's own box, in points, as stored, with the corners ordered so that
      ``left <= right`` and ``bottom <= top``. The getters do not clip other boxes to the media
      box.

      Returns ``null`` when the page has no box of its own, including when it inherits one from its
      page tree; :php:meth:`boundingBox` includes inherited boxes. See :ref:`page-editing`.

      .. list-table::
         :header-rows: 1
         :widths: 30 70

         * - Box
           - Meaning
         * - Media box
           - The paper size.
         * - Crop box
           - The part of the media box that viewers show and print.
         * - Bleed, trim and art boxes
           - Used in print production; most files leave them unset.

      :rtype: ?Rect
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setMediaBox(Rect $box) -> void
                   setCropBox(Rect $box) -> void
                   setBleedBox(Rect $box) -> void
                   setTrimBox(Rect $box) -> void
                   setArtBox(Rect $box) -> void

      Writes the page's own box as given. The setters do not check a crop, bleed, trim or art box
      against the media box; viewers clip it to the media box.

      Every other :php:class:`Page` object at the same index reports the new box too. After
      :php:meth:`setMediaBox` or :php:meth:`setCropBox`, :php:meth:`width`, :php:meth:`height` and
      :php:meth:`boundingBox` follow on every such object; the bleed, trim and art boxes do not
      affect them.

      A crop box and media box that do not overlap leave the page with zero width and height, and
      :php:meth:`render` then returns a 1 × 1 image of just the background.

      :param Rect $box: The box, in points.
      :throws \\ValueError: A side is unset or not finite, or ``left`` is not less than ``right``
         or ``bottom`` not less than ``top`` once rounded to floats.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: boundingBox() -> Rect

      Returns the area a viewer shows, in points: where the media box and crop box overlap, before
      rotation, or a rectangle of zeros when they do not overlap. Unlike the box getters, it
      includes boxes inherited from the page tree; see :ref:`page-editing`. It is not the extent of
      the page's content.

      :rtype: Rect
      :throws PdfiumException: PDFium cannot read the box, or the page was deleted or its position
         is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: hasTransparency() -> bool

      Returns whether rendering the page needs an alpha channel, as PDFium found when it loaded the
      page. A blend mode other than ``Normal`` or ``Multiply``, such as ``Screen``, makes it
      ``true``; opacity and soft masks alone leave it ``false``.

      :rtype: bool
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: text() -> string

      Returns all text on the page as UTF-8, with ``\r\n`` between lines, or ``""`` if the page
      has no text. See :ref:`text-positions` for hyphenated words and characters without Unicode.

      To also search the text or read positions, call :php:meth:`textPage` instead: it reads the
      text only once.

      :rtype: string
      :throws FormatException: PDFium cannot read the page's text.
      :throws MemoryException: The text would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: render(float $dpi = 150.0, ?Rect $region = null, bool $transparent = false, bool $annotations = true, bool $grayscale = false, int $rotation = 0, ?Color $background = null, ?ColorScheme $colorScheme = null, bool $fillToStroke = false, RenderTarget $target = RenderTarget::Screen, bool $smoothText = true, bool $smoothImages = true, bool $smoothPaths = true, bool $forceHalftone = false, bool $limitImageCache = false, ?bool $forms = null, ?BitmapFormat $format = null) -> Bitmap

      Renders the page to a bitmap. See :ref:`rendering`. The positions of the existing parameters
      are unchanged; pass the new ones as named arguments.

      :param float $dpi: Resolution, finite, greater than ``0`` and at most ``2400``.
      :param ?Rect $region: Render only this area, in points, as for
         :ref:`text positions <text-positions>`.
      :param bool $transparent: Render on transparent black instead of white. Ignored when
         ``$background`` is given; with an opaque ``$format`` it is a ``ValueError`` (see
         :ref:`rendering`).
      :param bool $annotations: Draw non-widget annotations. When ``true`` (or when ``$forms`` is
         ``true``), PDFium can generate missing appearance streams stored in the document (and
         under ``/NeedAppearances true``, update Widget streams too); pass ``false`` without
         ``$forms: true`` to skip them and leave the document unchanged. See :ref:`pdfium-defaults`
         and :ref:`annotations`.
      :param bool $grayscale: Render in grey using PDFium's ``FPDF_GRAYSCALE`` mode. See
         ``$format`` and :ref:`rendering` for the bitmap layout and output channels this produces.
      :param int $rotation: Extra clockwise rotation in degrees (``0``, ``90``, ``180`` or
         ``270``), added to the page's own rotation.
      :param ?Color $background: Background colour; alpha below ``255`` gives a ``Bgra`` bitmap
         with straight alpha unless ``$format`` picks an opaque layout (which keeps its RGB
         channels and ignores alpha).
      :param ?ColorScheme $colorScheme: Replace path and text colours via PDFium's progressive
         renderer; does not recolour form widgets.
      :param bool $fillToStroke: Stroke filled paths instead of filling them. Requires
         ``$colorScheme``; without it, this is a ``ValueError``.
      :param RenderTarget $target: Target output: ``RenderTarget::Screen`` or
         ``RenderTarget::Print`` (passes ``FPDF_PRINTING`` to PDFium).
      :param bool $smoothText: Anti-alias text.
      :param bool $smoothImages: Smooth scaled images.
      :param bool $smoothPaths: Anti-alias vector paths.
      :param bool $forceHalftone: Always use halftone dithering when stretching images.
      :param bool $limitImageCache: Limit PDFium's image cache during rendering.
      :param ?bool $forms: Draw form widgets; ``null`` follows ``$annotations``. Passing ``true``
         sets up form support and can generate or replace appearance streams stored in the document
         (including missing non-widget streams even when ``$annotations`` is ``false``).
      :param ?BitmapFormat $format: Explicit pixel layout (``Gray``, ``Bgr``, ``Bgrx`` or
         ``Bgra``). ``null`` chooses ``Gray`` when opaque ``$grayscale``, ``Bgra`` when transparent
         or ``$background`` has alpha below ``255``, or ``Bgrx`` otherwise. With ``$transparent``,
         only ``Bgra`` is allowed.
      :rtype: Bitmap
      :throws \\ValueError: The DPI is at or below ``0``, above ``2400``, or not finite,
         ``$rotation`` is not ``0``, ``90``, ``180`` or ``270``, ``$background`` has a component
         unset or outside ``0..255``, ``$colorScheme`` has an unset colour or a component unset or
         outside ``0..255``, a limit in :ref:`rendering` is exceeded, or ``$region`` has no width
         or height, does not overlap the page, or has a side unset or one its constructor refuses,
         as in one made without its constructor, ``$format`` is opaque with ``$transparent``, or
         ``$fillToStroke`` is true without ``$colorScheme``.
      :throws MemoryException: The render would not fit under ``memory_limit``: the check counts
         about 7 bytes per pixel in ``Bgrx``, 8 in ``Bgra``, 6 in ``Bgr`` and 5 in ``Gray``, so it
         may refuse bitmaps that :php:meth:`Bitmap::create` would accept.
      :throws PdfiumException: The page was deleted, its position is unknown after a failed edit,
         or progressive rendering fails.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: renderWithMatrix(Matrix $matrix, int $width, int $height, bool $transparent = false, bool $annotations = true, bool $grayscale = false, ?Color $background = null, RenderTarget $target = RenderTarget::Screen, bool $smoothText = true, bool $smoothImages = true, bool $smoothPaths = true, bool $forceHalftone = false, bool $limitImageCache = false, ?BitmapFormat $format = null) -> Bitmap

      Renders the page through an affine transform into a ``$width`` × ``$height`` bitmap and
      clips to those bounds. ``$matrix`` maps PDFium's 72-DPI top-left display coordinates (in
      points, y downwards, after the page's rotation and crop box) to bitmap pixels. Does not draw
      form widgets; use :php:meth:`render` for forms or colour schemes. See :ref:`rendering`.

      :param Matrix $matrix: Invertible affine transform whose entries fit in 32-bit floats.
      :param int $width: Width in pixels, from 1 to 65,500.
      :param int $height: Height in pixels, from 1 to 65,500.
      :param bool $transparent: Render on transparent black instead of white. Ignored when
         ``$background`` is given; with an opaque ``$format`` it is a ``ValueError`` (see
         :ref:`rendering`).
      :param bool $annotations: Draw non-widget annotations. When ``true``, PDFium can generate
         missing appearance streams stored in the document (and under ``/NeedAppearances true``,
         missing Widget streams too); pass ``false`` to skip them and leave the document unchanged.
         See :ref:`pdfium-defaults` and :ref:`annotations`.
      :param bool $grayscale: Render in grey using PDFium's ``FPDF_GRAYSCALE`` mode, matching
         :php:meth:`render`.
      :param ?Color $background: Background colour; alpha below ``255`` gives a ``Bgra`` bitmap
         with straight alpha unless ``$format`` picks an opaque layout (which keeps its RGB
         channels and ignores alpha).
      :param RenderTarget $target: Target output: ``RenderTarget::Screen`` or
         ``RenderTarget::Print`` (passes ``FPDF_PRINTING`` to PDFium).
      :param bool $smoothText: Anti-alias text.
      :param bool $smoothImages: Smooth scaled images.
      :param bool $smoothPaths: Anti-alias vector paths.
      :param bool $forceHalftone: Always use halftone dithering when stretching images.
      :param bool $limitImageCache: Limit PDFium's image cache during rendering.
      :param ?BitmapFormat $format: Explicit pixel layout; ``null`` chooses as for
         :php:meth:`render`, and with ``$transparent`` only ``Bgra`` is allowed.
         See :ref:`rendering`.
      :rtype: Bitmap
      :throws \\ValueError: ``$matrix`` has a value unset, non-finite, outside 32-bit float range,
         has a determinant outside 32-bit float range, or is not invertible in double or 32-bit
         float precision; ``$width`` or ``$height`` is outside 1..65,500 or ``$width * $height``
         exceeds 100,000,000; or ``$background`` has a component unset or outside ``0..255``; or
         ``$format`` is opaque with ``$transparent``.
      :throws MemoryException: The render would not fit under ``memory_limit``: the check counts
         about 7 bytes per pixel in ``Bgrx``, 8 in ``Bgra``, 6 in ``Bgr`` and 5 in ``Gray``, so it
         may refuse bitmaps that :php:meth:`Bitmap::create` would accept.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: textPage() -> TextPage

      Reads the page's text once and keeps it, for :php:meth:`TextPage::chars`,
      :php:meth:`TextPage::search` and the other text methods.

      .. code-block:: php

         $text = $page->textPage();
         foreach (['total', 'due', 'tax'] as $word) {
             $matches[$word] = $text->search($word);
         }

      :rtype: TextPage
      :throws FormatException: PDFium cannot read the page's text.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: Navigation

   .. php:method:: openAction() -> ?Action

      Returns the action a viewer runs when it opens the page, or ``null``. See
      :ref:`navigation`.

      :rtype: ?Action
      :throws MemoryException: The action would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: closeAction() -> ?Action

      Returns the action a viewer runs when it closes the page, or ``null``. See
      :ref:`navigation`.

      :rtype: ?Action
      :throws MemoryException: The action would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: links() -> array

      Returns the page's link annotations as :php:class:`Link` objects, back to front: the areas
      a viewer makes clickable. For URLs that are only written in the text, use
      :php:meth:`TextPage::webLinks`.

      .. code-block:: php

         foreach ($page->links() as $link) {
             if ($link->action?->type === 'URI') {
                 echo $link->action->uri, "\n";
             } elseif ($link->destination) {
                 echo 'page ', $link->destination->pageIndex + 1, "\n";
             }
         }

      :rtype: Link[]
      :throws MemoryException: The links would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: linkAt(float $x, float $y) -> ?Link

      Returns the topmost link annotation at a point, or ``null`` if there is none.

      Shares a per-page link cache with :php:meth:`linkZOrderAt` and :php:meth:`linkAnnotationAt`
      built on the first call to any of the three, so it misses links added afterwards and still
      finds removed or flattened ones. Use :php:meth:`links` or :php:meth:`Annotation::link` after
      editing annotations; see :ref:`annotations`.

      :param float $x: Horizontal position in points.
      :param float $y: Vertical position in points, from the bottom of the page.
      :rtype: ?Link
      :throws \\ValueError: ``$x`` or ``$y`` is not finite.
      :throws MemoryException: The link would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: linkZOrderAt(float $x, float $y) -> ?int

      Returns the :php:meth:`annotation` index of the topmost link annotation at a point, or
      ``null`` if there is none. Annotations later in the page's annotation list are drawn on top,
      so the index is also the link's z-order.

      Uses the same cached link list as :php:meth:`linkAt`, so it misses links added later, and
      after a removal the index can point to another annotation or past the end. See
      :ref:`annotations`.

      :param float $x: Horizontal position in points.
      :param float $y: Vertical position in points, from the bottom of the page.
      :rtype: ?int
      :throws \\ValueError: ``$x`` or ``$y`` is not finite.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: linkAnnotationAt(float $x, float $y) -> ?Annotation

      Returns the topmost link annotation at a point as an :php:class:`Annotation`, or ``null`` if
      there is none. Like :php:meth:`linkAt`, it misses links added after the page's links were
      cached; unlike :php:meth:`linkAt`, it returns ``null`` for a link removed since then. See
      :ref:`annotations`.

      .. code-block:: php

         $link = $page->linkAnnotationAt(120, 700);
         $link?->setUri('https://example.com/');

      :param float $x: Horizontal position in points.
      :param float $y: Vertical position in points, from the bottom of the page.
      :rtype: ?Annotation
      :throws \\ValueError: ``$x`` or ``$y`` is not finite.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: Annotations

   .. php:method:: annotationCount() -> int

      Returns the number of annotations on the page, of every type, including form fields (Widget
      annotations).

      :rtype: int
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: annotations() -> array

      Returns every annotation on the page as an :php:class:`Annotation`, back to front, keyed by
      the index that :php:meth:`annotation` takes. Each call returns new objects.

      In a damaged list, the method leaves out an entry that is not an annotation, so keys can skip
      numbers.

      .. code-block:: php

         foreach ($page->annotations() as $index => $a) {
             echo $index, ' ', $a->type(), "\n";
         }

      :rtype: Annotation[]
      :throws MemoryException: The list would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: annotation(int $index) -> Annotation

      Returns one annotation, as a new object.

      :param int $index: Annotation number, starting at 0.
      :rtype: Annotation
      :throws \\ValueError: The index is out of range.
      :throws FormatException: The entry is not an annotation, in a damaged list.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: addAnnotation(string $type, Rect $rect) -> Annotation

      Adds an annotation at the end of the page's list, in place; :php:meth:`Document::save` or
      :php:meth:`Document::toString` writes it out.

      The new annotation has no colour, contents or appearance yet, and its flags are 0. Add
      :php:const:`FLAG_PRINT <Annotation::FLAG_PRINT>` for viewers to print it.

      PDFium creates ``"Text"``, ``"Link"``, ``"FreeText"``, ``"Square"``, ``"Circle"``,
      ``"Highlight"``, ``"Underline"``, ``"Squiggly"``, ``"StrikeOut"``, ``"Stamp"``, ``"Ink"``,
      ``"Popup"`` and ``"FileAttachment"`` annotations.

      .. code-block:: php

         $note = $page->addAnnotation('Text', new Pdfium\Rect(100, 650, 120, 670));
         echo $note->index();   // the last index

      :param string $type: A type name as :php:meth:`Annotation::type` gives it, with the same case.
      :param Rect $rect: Where the annotation goes on the page, in points.
      :rtype: Annotation
      :throws \\ValueError: ``$type`` is not such a name, or is ``"Unknown"``; or a side of
         ``$rect`` is unset or one its constructor refuses, as in one made without its constructor.
      :throws UnsupportedException: PDFium cannot create annotations of that type, such as
         ``"Line"`` or ``"Widget"``.
      :throws PdfiumException: PDFium cannot add the annotation, or the page was deleted or its
         position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: removeAnnotation(int $index) -> void

      Removes an annotation from the page, in place. Later annotations shift down by one index;
      existing :php:class:`Annotation` (and Widget :php:class:`FormField`) objects for the removed
      entry throw afterwards, while other objects stay usable. To remove several by index, work
      from the highest down. See :ref:`annotations`.

      :param int $index: Annotation number, starting at 0.
      :throws \\ValueError: The index is out of range.
      :throws PdfiumException: PDFium cannot remove the annotation, or the page was deleted or its
         position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: Page objects

   .. php:method:: objectCount() -> int

      Returns the number of objects in the page's content: text, paths, images, shadings and form
      XObjects. See :ref:`page-objects`.

      :rtype: int
      :throws FormatException: PDFium cannot read the page's object list.
      :throws PdfiumException: The page was deleted, its position is unknown after a failed edit,
         or it was clipped, transformed or flattened through another ``Page`` sharing its copy.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: objects() -> array

      Returns every object of the page's content as a :php:class:`PageObject`, in drawing order
      (back to front), keyed by the index that :php:meth:`object` takes. An entry PDFium cannot read
      is left out, so keys can skip numbers. Each call returns new objects.

      .. code-block:: php

         foreach ($page->objects() as $index => $o) {
             echo $index, ' ', $o::class, ' ', $o->bounds()->left, "\n";
         }

      :rtype: PageObject[]
      :throws FormatException: PDFium cannot read the page's object list.
      :throws MemoryException: The list would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, its position is unknown after a failed edit,
         or it was clipped, transformed or flattened through another ``Page`` sharing its copy.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: object(int $index) -> PageObject

      Returns one object, as a new object.

      :param int $index: Object number, starting at 0.
      :rtype: PageObject
      :throws \\ValueError: The index is out of range.
      :throws FormatException: PDFium cannot read the page's object list or the object.
      :throws PdfiumException: The page was deleted, its position is unknown after a failed edit,
         or it was clipped, transformed or flattened through another ``Page`` sharing its copy.
      :throws MemoryException: The object would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: removeObject(int $index) -> PageObject

      Removes the object at ``$index`` and returns it, detached, as :php:meth:`PageObject::remove`
      does.

      .. code-block:: php

         $o = $page->removeObject(2);
         $page->insertObject($o, 0); // now drawn first, under the others

      :param int $index: Object number, starting at 0.
      :rtype: PageObject
      :throws \\ValueError: The index is out of range.
      :throws FormatException: PDFium cannot read the page's object list or the object.
      :throws MemoryException: The returned object would not fit under ``memory_limit``.
      :throws PdfiumException: The page is deleted or its position unknown, another ``Page``
         refuses the edit (see :ref:`page-copies`), or PDFium cannot remove the object.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: insertObject(PageObject $object, ?int $index = null) -> void

      Puts a detached object (a removed object from any page of this document, or a newly created
      :php:class:`PathObject`, :php:class:`ImageObject`, :php:class:`TextObject` or
      :php:class:`FormXObject`) on this page at ``$index`` in drawing order. Later objects move up
      one index. A newly created ``PathObject`` becomes bound to this document once inserted; the
      others already are bound to theirs.

      :param PageObject $object: A detached object: :php:meth:`PageObject::isDetached` is
         ``true``.
      :param ?int $index: Where to insert it, from 0 to :php:meth:`objectCount`; ``null`` puts it
         on top (drawn last).
      :throws \\ValueError: The object is not detached, belongs to another document, or the index
         is out of range.
      :throws MemoryException: The object is newly created and the document's object table would not
         fit under ``memory_limit``.
      :throws FormatException: PDFium cannot read the page's object list.
      :throws PdfiumException: The object is gone, the page is deleted or its position unknown,
         another ``Page`` refuses the edit (see :ref:`page-copies`), or PDFium cannot insert the
         object.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: clip(Rect $rect) -> void

      Clips the page's content to ``$rect`` in place by prepending a rectangular clip path. See
      :ref:`page-objects` and :ref:`page-copies` for write-back, invalidation and ``TextPage``
      behaviour.

      :param Rect $rect: Clipping rectangle in points.
      :throws \\ValueError: A side of ``$rect`` is unset or not finite, or ``left`` is not less
         than ``right`` or ``bottom`` not less than ``top`` once clamped and rounded to 32-bit
         floats.
      :throws UnsupportedException: The page was edited and holds
         :ref:`refused content <page-write-back>`.
      :throws MemoryException: PDFium cannot allocate the clip path.
      :throws PdfiumException: The page cannot be written back, another ``Page`` refuses the edit
         (see :ref:`page-copies`), or the page was deleted or its position is unknown.
      :throws FormatException: PDFium cannot load the clipped page again; every later call on this
         ``Page`` but :php:meth:`index` throws it too, so fetch the page again with
         :php:meth:`Document::page`.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: transform(?Matrix $matrix = null, ?Rect $clip = null, bool $annotations = false) -> void

      Transforms the page's content by ``$matrix`` in place, clips it to ``$clip``, or both. The
      page keeps its size; change it with :php:meth:`setMediaBox` and the other box setters. Objects
      listed before the call then throw, as after :php:meth:`clip`, and a :php:class:`TextPage`
      taken before it keeps the old positions. See :ref:`stamping`.

      .. code-block:: php

         $half = new Pdfium\Matrix(0.5, 0, 0, 0.5, 0, 0);
         $page->transform($half, new Pdfium\Rect(0, 0, 306, 396), annotations: true);

      :param ?Matrix $matrix: The matrix to apply, or ``null`` to only clip.
      :param ?Rect $clip: Clipping rectangle in points, in the page's space after the transform, or
         ``null`` for no clip.
      :param bool $annotations: Also move annotations and form fields by ``$matrix``. PDFium moves
         only their rectangles; see :ref:`stamping`.
      :throws \\ValueError: Both ``$matrix`` and ``$clip`` are ``null``; a value of ``$matrix`` is
         unset, not finite or outside 32-bit float range; or ``$clip`` is not a rectangle that
         :php:meth:`clip` takes.
      :throws UnsupportedException: The page was edited and holds
         :ref:`refused content <page-write-back>`.
      :throws PdfiumException: The page cannot be written back, another ``Page`` refuses the edit
         (see :ref:`page-copies`), or the page was deleted or its position is unknown.
      :throws FormatException: PDFium cannot load the transformed page again; every later call on
         this ``Page`` but :php:meth:`index` throws it too, so fetch the page again with
         :php:meth:`Document::page`.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: stamp(PageXObject $xObject, ?Matrix $matrix = null, bool $under = false) -> FormXObject

      Draws a copied page over the page's content, or below it, and returns the new form object,
      which you can edit or remove like any other. See :ref:`stamping`.

      :param PageXObject $xObject: The page to draw, copied into this page's document.
      :param ?Matrix $matrix: Where to draw it. ``null`` puts its bottom left corner at the origin,
         in its own size.
      :param bool $under: Draw it below the existing content.
      :rtype: FormXObject
      :throws \\ValueError: ``$xObject`` belongs to another document, or a value of ``$matrix`` is
         unset, not finite or outside 32-bit float range.
      :throws FormatException: PDFium cannot read the page's object list.
      :throws MemoryException: PDFium cannot create the form object, or the document's object table
         would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, its position is unknown after a failed edit, or
         another ``Page`` refuses the edit (see :ref:`page-copies`).
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: Forms

   .. php:method:: formFields() -> array

      Returns a :php:class:`FormField` for every widget on the page, back to front. A field with
      several widgets, such as a radio group, gives one for each. The list leaves out links and
      other annotations.

      Returns an empty array when the page has no widgets or PDFium cannot set up its form. Like
      :php:meth:`render`, this can add appearance streams that a later save writes; see
      :ref:`pdfium-defaults`.

      .. code-block:: php

         foreach ($page->formFields() as $field) {
             echo $field->name(), ' (', $field->type()->name, '): ', $field->value(), "\n";
         }

      :rtype: FormField[]
      :throws MemoryException: The fields would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: formFieldAt(float $x, float $y) -> ?FormField

      Returns the form field whose widget is at a point, or ``null`` if there is none. It does not
      find a widget that PDFium cannot tie to a field (listed as ``Unknown`` by
      :php:meth:`formFields`). Like :php:meth:`formFields`, this can add appearance streams that a
      later save writes; see :ref:`pdfium-defaults` and :ref:`forms`.

      :param float $x: Horizontal position in points.
      :param float $y: Vertical position in points, from the bottom of the page.
      :rtype: ?FormField
      :throws \\ValueError: ``$x`` or ``$y`` is not finite.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: flatten(bool $forPrint = false) -> bool

      Turns every annotation of the page, form fields with their current values and links included,
      into page content, in place and for good. This ``Page`` shows the new content, while objects
      made before the flatten do not; see :ref:`forms`.

      .. code-block:: php

         $page->formFields()[0]->setValue('Jane');
         $page->flatten();
         $doc->save('flat.pdf');

      :param bool $forPrint: Keep only annotations flagged for printing.
      :returns: ``false`` when the page has nothing to flatten.
      :rtype: bool
      :throws UnsupportedException: An edited page holds :ref:`refused content <page-write-back>`.
      :throws PdfiumException: PDFium cannot flatten the page or write its edits, the page is
         deleted or its position unknown, or another ``Page`` refuses the edit (see
         :ref:`page-copies`).
      :throws FormatException: PDFium cannot load the flattened page again; every later call on this
         ``Page`` but :php:meth:`index` throws it too, so fetch the page again with
         :php:meth:`Document::page`.
      :throws BusyException: ZTS only: another thread is using PDFium.


.. php:class:: PageIterator

   Returned by :php:meth:`Document::pages`. Implements ``\Iterator``: keys are page numbers, values
   are :php:class:`Page` objects. It keeps only the current page in memory.

   .. code-block:: php

      foreach ($doc->pages() as $index => $page) { /* ... */ }

   .. php:method:: current() -> Page

      Returns the page at :php:meth:`key`. It loads the page on the first call, and again when an
      edit has:

      - deleted it;
      - moved it away from :php:meth:`key`;
      - left its position unknown.

      A :php:class:`Page` returned earlier keeps following its own page.

      :rtype: Page
      :throws PdfiumException: The iterator is past the last page.
      :throws FormatException: PDFium cannot load the page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: key() -> int

      Returns the current page number.

      :rtype: int

   .. php:method:: next() -> void

      Moves to the next page.

   .. php:method:: rewind() -> void

      Moves back to the first page.

   .. php:method:: valid() -> bool

      Returns whether the iterator is on a page.

      :rtype: bool
      :throws BusyException: ZTS only: another thread is using PDFium.


Page objects
------------

.. php:class:: PageObject

   An object in a page's content, from :php:meth:`Page::objects`, :php:meth:`Page::object`,
   :php:meth:`Page::removeObject`, :php:meth:`TextPage::textObject`,
   :php:meth:`FormXObject::objects`, :php:meth:`FormXObject::object`,
   :php:meth:`Annotation::objects`, :php:meth:`Annotation::object`,
   :php:meth:`PathObject::create`, :php:meth:`PathObject::fromRect`,
   :php:meth:`ImageObject::create`, :php:meth:`TextObject::create`,
   :php:meth:`PageXObject::toFormObject` or :php:meth:`Page::stamp`. It is abstract: ``new`` does
   not work, and an object is one of the six subclasses below. See :ref:`page-objects` for what an
   object keeps alive.

   Each call that lists objects returns new ones, so two objects for the same content are not
   ``===`` or ``==``; compare what they read, such as :php:meth:`bounds`.

   Edits reach the file when the page is written back, which can lose content or convert colours;
   see :ref:`page-write-back`. Objects inside a :php:class:`FormXObject` cannot be edited. An edit
   throws :php:exc:`PdfiumException` while another ``Page`` holds edits to the page, or once
   another ``Page`` wrote, clipped, transformed or flattened it; see :ref:`page-copies`.

   It follows its page when pages are moved, added or deleted. Once the object is gone, every
   method throws :php:exc:`PdfiumException`. It is gone when its page is deleted, its position is
   unknown after a failed edit, its page is clipped, transformed or flattened through the
   :php:class:`Page` that listed it (or one sharing its copy), or PDFium failed to insert it. See
   :ref:`page-objects`.

   Objects from :php:meth:`Annotation::objects` have their own rules for writing changes and for how
   long they work; see :ref:`annotation-objects`.

   .. rubric:: Geometry

   .. php:method:: bounds() -> Rect

      Returns the object's bounding box. For an object on the page it is in page space. For an
      object inside a :php:class:`FormXObject` it is in that form's own space, and the form's
      :php:meth:`matrix` is not applied.

      .. code-block:: php

         // $child->bounds() already includes the child's own matrix:
         $pageRect = $form->matrix()->applyToRect($child->bounds());
         // A form inside a form: the inner matrix first, then the outer one.
         $pageRect = $inner->matrix()->multiply($outer->matrix())->applyToRect($child->bounds());

      :rtype: Rect
      :throws FormatException: PDFium cannot read the bounds.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: matrix() -> Matrix

      Returns the object's own transformation matrix, as PDFium reports it. Parent matrices are
      not applied: a child's page matrix is its own matrix first, then the form's.

      .. code-block:: php

         $pageMatrix = $child->matrix()->multiply($form->matrix());

      :rtype: Matrix
      :throws FormatException: PDFium cannot read the matrix (including shading objects), or reports a value that is not finite.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setMatrix(Matrix $matrix) -> void

      Replaces the object's transformation matrix.

      :param Matrix $matrix: The new matrix.
      :throws \\ValueError: A value of ``$matrix`` is unset, not finite or outside 32-bit float
         range.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium (as on a :php:class:`ShadingObject`)
         or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: transform(Matrix $matrix) -> void

      Applies ``$matrix`` after the object's current matrix.

      :param Matrix $matrix: The matrix to apply.
      :throws \\ValueError: A value of ``$matrix`` or of the result is unset, not finite or
         outside 32-bit float range.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: Style

   .. php:method:: fillColor() -> ?Color

      Returns the fill colour, or ``null`` when PDFium reports none, as it does for shading objects
      and images other than image masks.

      :rtype: ?Color
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setFillColor(Color $color) -> void

      Sets the fill colour, alpha included. It replaces a pattern fill.

      :param Color $color: The new fill colour.
      :throws \\ValueError: A component of ``$color`` is unset or outside 0..255.
      :throws UnsupportedException: The object is inside a form XObject, or :php:meth:`fillColor`
         is ``null``.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: strokeColor() -> ?Color

      Returns the stroke colour, or ``null`` when PDFium reports none, as it does for shading
      objects and images other than image masks.

      :rtype: ?Color
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setStrokeColor(Color $color) -> void

      Sets the stroke colour, alpha included. It replaces a pattern stroke.

      :param Color $color: The new stroke colour.
      :throws \\ValueError: A component of ``$color`` is unset or outside 0..255.
      :throws UnsupportedException: The object is inside a form XObject, or
         :php:meth:`strokeColor` is ``null``.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: fillPattern() -> ?Bitmap

      Returns the rendered fill tiling pattern as a :php:class:`Bitmap`, or ``null`` when the
      object has none or PDFium cannot render it.

      :rtype: ?Bitmap
      :throws FormatException: PDFium returns an unreadable pattern bitmap.
      :throws MemoryException: The pattern bitmap would not fit under ``memory_limit``.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: strokePattern() -> ?Bitmap

      Returns the rendered stroke tiling pattern as a :php:class:`Bitmap`, or ``null`` when the
      object has none or PDFium cannot render it.

      :rtype: ?Bitmap
      :throws FormatException: PDFium returns an unreadable pattern bitmap.
      :throws MemoryException: The pattern bitmap would not fit under ``memory_limit``.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: strokeWidth() -> float

      Returns the stroke width, or ``0.0`` when PDFium reports none. PDFium reports ``1.0`` for
      image and shading objects.

      :rtype: float
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setStrokeWidth(float $width) -> void

      Sets the stroke width. A width beyond 32-bit float range is clamped to it.

      :param float $width: The new width.
      :throws \\ValueError: ``$width`` is negative or not finite.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: lineJoin() -> LineJoin

      Returns the line join, or :php:class:`LineJoin::Miter <LineJoin>` when PDFium reports none.

      :rtype: LineJoin
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setLineJoin(LineJoin $join) -> void

      Sets the line join.

      :param LineJoin $join: The new line join.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: lineCap() -> LineCap

      Returns the line cap, or :php:class:`LineCap::Butt <LineCap>` when PDFium reports none.

      :rtype: LineCap
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setLineCap(LineCap $cap) -> void

      Sets the line cap.

      :param LineCap $cap: The new line cap.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: dashPhase() -> float

      Returns the dash phase, or ``0.0`` when PDFium reports none. PDFium reports ``1.0`` for image
      and shading objects.

      :rtype: float
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: dashArray() -> array

      Returns the dash lengths, or an empty array when the line is solid or PDFium reports none.

      :rtype: float[]
      :throws MemoryException: The array would not fit under ``memory_limit``.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setDashPattern(array $lengths, float $phase = 0.0) -> void

      Sets the dash lengths and phase together; an empty array makes the line solid. Values beyond
      32-bit float range are clamped to it.

      :param float[] $lengths: The dash and gap lengths, as ints or floats.
      :param float $phase: Where in the pattern the line starts; it may be negative.
      :throws \\TypeError: An element of ``$lengths`` is not an int or float.
      :throws \\ValueError: A length is negative or not finite, every length rounds to 0, or
         ``$phase`` is not finite.
      :throws MemoryException: The lengths would not fit under ``memory_limit``.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setDashPhase(float $phase) -> void

      Sets the dash phase without changing the dash lengths. Values beyond 32-bit float range are
      clamped to it.

      :param float $phase: Where in the pattern the line starts; it may be negative.
      :throws \\ValueError: ``$phase`` is not finite.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: hasTransparency() -> bool

      Returns whether the object contains transparency.

      :rtype: bool
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setBlendMode(BlendMode $mode) -> void

      Sets the blend mode. There is no getter for it.

      :param BlendMode $mode: The new blend mode.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The object is gone, or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: Visibility and removal

   .. php:method:: isActive() -> bool

      Returns whether the object is shown: ``false`` when it is hidden with :php:meth:`setActive`.

      :rtype: bool
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setActive(bool $active = true) -> void

      Shows or hides the object. A hidden object is not drawn and is left out of the saved file. It
      does not hide an annotation's object; see :ref:`annotation-objects`.

      :param bool $active: ``true`` to show the object, ``false`` to hide it.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: isDetached() -> bool

      Returns whether the object is detached: newly created (:php:meth:`PathObject::create`,
      :php:meth:`PathObject::fromRect`, :php:meth:`ImageObject::create`,
      :php:meth:`TextObject::create`, :php:meth:`PageXObject::toFormObject`) or removed
      (:php:meth:`remove`, :php:meth:`Page::removeObject`) and not inserted onto a page or appended
      to an annotation.

      :rtype: bool
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: remove() -> void

      Takes the object off its page and leaves it detached; :php:meth:`Page::insertObject` puts it
      back. It is freed with its last PHP reference. Later objects move down one index. See
      :ref:`page-objects`.

      :throws UnsupportedException: The object is inside a form XObject, or belongs to an annotation
         (use :php:meth:`Annotation::removeObject`).
      :throws PdfiumException: The object is detached or gone, or PDFium or another ``Page`` refuses
         the removal.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: Content marks

   .. php:method:: marks() -> array

      Returns the content marks (marked-content sequences) the object sits in, outermost first, or
      an empty array when it has none. See :ref:`content-marks` for how objects share them.

      .. code-block:: php

         foreach ($object->marks() as $mark) {
             echo $mark->name(), ' ', json_encode($mark->params()), "\n";
         }

      :rtype: ContentMark[]
      :throws MemoryException: The marks would not fit under ``memory_limit``.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: markedContentId() -> ?int

      Returns the object's marked-content ID (MCID), from the outermost mark that has one, or
      ``null`` when none has.

      :rtype: ?int
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: addMark(string $name) -> ContentMark

      Adds a mark with the tag ``$name`` inside the object's other marks. Objects in exactly the same
      marked sequences get it too. See :ref:`content-marks` for shared marks and name lengths.

      .. code-block:: php

         $mark = $object->addMark('Span');
         $mark->setParam('MCID', 3);
         $next->addExistingMark($mark);

      :param string $name: The mark's tag.
      :rtype: ContentMark
      :throws \\ValueError: ``$name`` contains a NUL byte.
      :throws MemoryException: The mark would not fit under ``memory_limit``.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: addExistingMark(ContentMark $mark) -> void

      Puts another object's mark on this one too. The objects then share the mark and its
      parameters, and neighbouring objects are saved in one marked sequence. A mark that uses a named
      property list may not survive on another page; see :ref:`content-marks`.

      After putting a removed mark back, get it again with :php:meth:`marks`: a ``ContentMark`` from
      before the removal may work again or still throw.

      :param ContentMark $mark: A mark of an object in the same document.
      :throws \\ValueError: ``$mark`` belongs to another document, or either object is a
         ``PathObject`` not yet inserted onto a page.
      :throws UnsupportedException: This object is inside a form XObject.
      :throws PdfiumException: The object is gone, the mark was removed or its object is gone, or
         PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: removeMark(ContentMark $mark) -> void

      Removes a mark from the object, and from others in exactly the same marked sequences. A mark put
      on the object twice is removed once.

      :param ContentMark $mark: The mark to remove.
      :throws \\ValueError: The object does not have ``$mark``.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The object is gone, the mark was already removed, or PDFium or
         another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. rubric:: Clip paths

   .. php:method:: clipPaths() -> array

      Returns the clip paths applied to the object, each as a list of
      :php:class:`PathSegment` values, or ``[]`` when unclipped. See :ref:`page-objects` for
      coordinate spaces, Bezier grouping, non-finite skipping, dropped enclosing clips and ``/BBox``
      outer paths.

      :rtype: PathSegment[][]
      :throws MemoryException: The clip paths would not fit under ``memory_limit``.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: transformClipPath(Matrix $matrix) -> void

      Applies ``$matrix`` to the object's clip path. Does nothing when the object is unclipped
      (though on a page, the page is still marked edited).

      :param Matrix $matrix: The matrix to apply.
      :throws \\ValueError: A value of ``$matrix`` is unset, not finite or outside 32-bit float
         range, or the transformed clip path falls outside 32-bit float range.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The object is gone, or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.


.. php:class:: TextObject

   A text object. Extends :php:class:`PageObject`. Text from :php:meth:`create` starts detached and
   empty; fill it with :php:meth:`setText` and position it with :php:meth:`~PageObject::setMatrix`.
   See :ref:`writing-text` for fonts and lost characters, and :ref:`page-objects` for text caching,
   detached objects and bitmap limits.

   .. php:staticmethod:: create(Document $document, Font $font, float $fontSize) -> TextObject

      Creates a detached text object without text, bound to ``$document``. It keeps ``$document``
      alive, but you can free ``$font`` right away.

      :param Document $document: The document that owns the text object.
      :param Font $font: A font loaded into ``$document``, or one that a text object of
         ``$document`` uses.
      :param float $fontSize: Size in points. ``0`` and negative sizes are accepted.
      :rtype: TextObject
      :throws \\ValueError: ``$font`` belongs to another document, or ``$fontSize`` is not finite or
         does not fit in a 32-bit float.
      :throws MemoryException: PDFium cannot create the text object.
      :throws PdfiumException: The font is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setText(string $text) -> void

      Replaces the object's text, encoded with its own font. Characters the font lacks are lost
      without an error, and an ``ActualText`` entry in :php:meth:`PageObject::marks` keeps the old
      text; see :ref:`writing-text`.

      :param string $text: UTF-8 text.
      :throws \\ValueError: ``$text`` is empty, is not valid UTF-8, or contains a NUL byte.
      :throws MemoryException: The text would not fit under ``memory_limit``.
      :throws UnsupportedException: The text is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setCharcodes(array $charcodes) -> void

      Replaces the object's text with raw character codes of its font, without any mapping from
      Unicode. Use it with :php:meth:`Font::loadCidType2`.

      :param list<int> $charcodes: Codes from ``0`` to ``4294967295``.
      :throws \\TypeError: ``$charcodes`` contains anything but ``int``.
      :throws \\ValueError: ``$charcodes`` is empty, or a code is out of range.
      :throws MemoryException: The codes would not fit under ``memory_limit``.
      :throws UnsupportedException: The text is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setPositions(array $positions) -> void

      Places each character after the first at an offset from the object's origin, before its matrix
      applies, along the direction of the text. Set the text first, as replacing it resets the
      positions. Existing text with character or word spacing is saved with other positions; see
      :ref:`writing-text`.

      :param list<float> $positions: One offset fewer than the object has characters.
      :throws \\TypeError: ``$positions`` contains anything but ``int`` or ``float``.
      :throws \\ValueError: ``$positions`` is empty, or a position is not finite or does not fit in a
         32-bit float.
      :throws MemoryException: The positions would not fit under ``memory_limit``.
      :throws UnsupportedException: The text is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit,
         which includes a wrong number of positions.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setFontSize(float $fontSize) -> void

      Sets the object's font size. Call it before :php:meth:`setText` and :php:meth:`setPositions`;
      see :ref:`writing-text`.

      :param float $fontSize: Size in points, ``0`` or more.
      :throws \\ValueError: ``$fontSize`` is not finite, is negative, or does not fit in a 32-bit
         float.
      :throws UnsupportedException: The text is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setRenderMode(TextRenderMode $mode) -> void

      Sets the object's text rendering mode. A page with active text in a clip mode cannot be
      saved, and leaving a clip mode drops the clip; see :ref:`page-write-back`. For the stroke
      modes, see :ref:`writing-text`.

      :param TextRenderMode $mode: Any case but ``Unknown``.
      :throws \\ValueError: ``$mode`` is ``TextRenderMode::Unknown``.
      :throws UnsupportedException: The text is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: rotatedBounds() -> Quad

      Returns the four corners of the object's transformed box, in the order PDFium gives them and
      in the same space as :php:meth:`~PageObject::bounds`.

      :rtype: Quad
      :throws FormatException: PDFium cannot read the rotated bounds, or reports a corner that is not finite.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: text() -> string

      Returns the object's text as UTF-8. Joined hyphens become ``"-"`` and other ``U+0002`` or
      ``U+FFFE`` markers are omitted to match :php:meth:`Page::text`. Inactive objects return
      ``""``.

      :rtype: string
      :throws FormatException: PDFium cannot load the page's text.
      :throws MemoryException: The text would not fit under ``memory_limit``.
      :throws PdfiumException: The object is detached, belongs to an annotation, or is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: fontSize() -> float

      Returns the object's font size in points.

      :rtype: float
      :throws FormatException: PDFium cannot read the font size, or reports one that is not finite.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: renderMode() -> TextRenderMode

      Returns the object's text rendering mode.

      :rtype: TextRenderMode
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: renderedBitmap(float $scale = 1.0) -> ?Bitmap

      Renders the text object into a :php:class:`Bitmap` in ``BitmapFormat::Bgra`` scaled by
      ``$scale``, or returns ``null`` when unavailable or empty (such as whitespace-only text).
      Invisible text (render mode ``3 Tr``) returns a transparent bitmap.

      :param float $scale: Positive scale factor fitting in a 32-bit float.
      :rtype: ?Bitmap
      :throws \\ValueError: ``$scale`` is not finite, is not above 0, does not fit in a 32-bit
         float (including values that round to ``0``), or scales the object's bounds above 65,500
         pixels per side or 100,000,000 total pixels.
      :throws FormatException: PDFium returns an unreadable bitmap.
      :throws MemoryException: The bitmap would not fit under ``memory_limit``.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: font() -> Font

      Returns the font used by this text object.

      :rtype: Font
      :throws FormatException: PDFium cannot read the font.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.


.. php:class:: TextRenderMode

   An enum of text rendering modes for :php:meth:`TextObject::renderMode` and
   :php:meth:`TextObject::setRenderMode`, matching PDFium's ``FPDF_TEXTRENDERMODE_*`` constants.

   .. list-table::
      :header-rows: 1
      :widths: 25 75

      * - Case
        - Meaning
      * - ``Unknown``
        - Unrecognised rendering mode.
      * - ``Fill``
        - Fill text (``0 Tr``).
      * - ``Stroke``
        - Stroke text (``1 Tr``).
      * - ``FillStroke``
        - Fill and stroke text (``2 Tr``).
      * - ``Invisible``
        - Neither fill nor stroke text (``3 Tr``).
      * - ``FillClip``
        - Fill text and add to the clip path (``4 Tr``).
      * - ``StrokeClip``
        - Stroke text and add to the clip path (``5 Tr``).
      * - ``FillStrokeClip``
        - Fill and stroke text and add to the clip path (``6 Tr``).
      * - ``Clip``
        - Add text to the clip path without drawing (``7 Tr``).


.. php:class:: FontType

   An enum of font program formats for :php:meth:`Font::load`, with the cases ``Type1`` and
   ``TrueType``. Use ``TrueType`` for OpenType fonts (``.otf``) too: with ``Type1`` they load, but
   cannot be subset.


.. php:class:: Font

   A font loaded into a :php:class:`Document`, or used by a :php:class:`TextObject`. A loaded font
   depends on no page. A font from :php:meth:`TextObject::font` keeps that object's handle alive,
   even after removal, and throws :php:exc:`PdfiumException` once invalidated; see
   :ref:`lifetimes` and :ref:`page-objects`.

   .. php:staticmethod:: standard(Document $document, string $name) -> Font

      Loads one of the 14 standard fonts, such as ``Helvetica-Bold``, without embedding it. PDFium
      also accepts some aliases: ``Arial`` gives Helvetica.

      :param Document $document: The document to load the font into.
      :param string $name: The font name, without spaces.
      :rtype: Font
      :throws \\ValueError: ``$name`` contains a NUL byte.
      :throws PdfiumException: PDFium does not know the font.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:staticmethod:: load(Document $document, string $data, FontType $type, bool $cid = true) -> Font

      Embeds a font program in ``$document``. See :ref:`writing-text` for which loader and ``$cid``
      to use.

      :param Document $document: The document to load the font into.
      :param string $data: The bytes of the font file.
      :param FontType $type: The format of ``$data``. PDFium does not check that they match.
      :param bool $cid: ``true`` lets you write every character of the font up to ``U+FFFF``. Pass
         ``false`` for Type 1 fonts; it loses most characters outside ASCII.
      :rtype: Font
      :throws \\ValueError: ``$data`` is empty or is 4 GiB or more.
      :throws FormatException: PDFium cannot load the font.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:staticmethod:: loadCidType2(Document $document, string $data, string $toUnicodeCMap, string $cidToGidMap) -> Font

      Embeds a TrueType font program with your own character mapping instead of a generated one.

      :param Document $document: The document to load the font into.
      :param string $data: The bytes of the font file.
      :param string $toUnicodeCMap: The CMap program that maps character codes to Unicode.
      :param string $cidToGidMap: Two big-endian bytes per CID: its glyph index.
      :rtype: Font
      :throws \\ValueError: A string is empty or is 4 GiB or more, ``$toUnicodeCMap`` contains a NUL
         byte, or ``$cidToGidMap`` has an odd number of bytes.
      :throws FormatException: PDFium cannot load the font.
      :throws BusyException: ZTS only: another thread is using PDFium.

   The bits of :php:meth:`flags`, as defined by ISO 32000-1 Table 123:

   .. php:const:: FLAG_FIXED_PITCH

      ``1``: all glyphs have the same width.

   .. php:const:: FLAG_SERIF

      ``2``: glyphs have serifs.

   .. php:const:: FLAG_SYMBOLIC

      ``4``: font contains glyphs outside the Adobe standard Latin character set.

   .. php:const:: FLAG_SCRIPT

      ``8``: glyphs resemble cursive handwriting.

   .. php:const:: FLAG_NONSYMBOLIC

      ``32``: font uses the Adobe standard Latin character set or a subset of it.

   .. php:const:: FLAG_ITALIC

      ``64``: glyphs have dominant vertical strokes that are slanted.

   .. php:const:: FLAG_ALL_CAP

      ``65536``: font contains no lowercase letters.

   .. php:const:: FLAG_SMALL_CAP

      ``131072``: lowercase letters are scaled-down uppercase forms.

   .. php:const:: FLAG_FORCE_BOLD

      ``262144``: bold glyphs are drawn with extra pixels at small text sizes.

   .. php:method:: baseName() -> ?string

      Returns the font's PostScript base name as UTF-8, or ``null`` when unavailable.

      :rtype: ?string
      :throws FormatException: PDFium reports an inconsistent name length.
      :throws MemoryException: The name would not fit under ``memory_limit``.
      :throws PdfiumException: The font is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: familyName() -> ?string

      Returns the font's family name as UTF-8, or ``null`` when unavailable.

      :rtype: ?string
      :throws FormatException: PDFium reports an inconsistent name length.
      :throws MemoryException: The name would not fit under ``memory_limit``.
      :throws PdfiumException: The font is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: isEmbedded() -> bool

      Returns whether the font is embedded in the PDF document (Type 3 fonts report ``true``
      because their glyph procedures live in the PDF; see :ref:`page-objects`).

      :rtype: bool
      :throws FormatException: PDFium cannot tell whether the font is embedded.
      :throws PdfiumException: The font is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: data() -> ?string

      Returns the decoded font program bytes, or substitute font bytes when not embedded. Returns
      ``null`` when unavailable (for example, for Type 3 fonts).

      :rtype: ?string
      :throws FormatException: PDFium fails to read the font data.
      :throws MemoryException: The font data would not fit under ``memory_limit``.
      :throws PdfiumException: The font is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: flags() -> int

      Returns the font descriptor flags masked to the 19 defined ISO 32000-1 Table 123 bits
      (``0x7FFFF``). Unlike this method, :php:attr:`Char::$fontFlags` is unmasked.

      :rtype: int
      :throws FormatException: PDFium cannot read the font flags.
      :throws PdfiumException: The font is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: weight() -> ?int

      Returns the font weight (for example ``400`` or ``700``), or ``null`` when unavailable.

      :rtype: ?int
      :throws PdfiumException: The font is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: italicAngle() -> ?int

      Returns the italic angle in degrees counter-clockwise from vertical, or ``null`` when
      unavailable.

      :rtype: ?int
      :throws PdfiumException: The font is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: ascent(float $fontSize) -> ?float

      Returns the maximum distance above the baseline in points at ``$fontSize``, or ``null`` when
      unavailable. ``-0.0`` normalises to ``0.0`` on input and output.

      :param float $fontSize: Non-negative finite font size fitting in a 32-bit float.
      :rtype: ?float
      :throws \\ValueError: ``$fontSize`` is not finite, is negative, or does not fit in a 32-bit
         float.
      :throws PdfiumException: The font is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: descent(float $fontSize) -> ?float

      Returns the maximum distance below the baseline in points at ``$fontSize`` (typically
      negative), or ``null`` when unavailable. ``-0.0`` normalises to ``0.0`` on input and output.

      :param float $fontSize: Non-negative finite font size fitting in a 32-bit float.
      :rtype: ?float
      :throws \\ValueError: ``$fontSize`` is not finite, is negative, or does not fit in a 32-bit
         float.
      :throws PdfiumException: The font is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: glyphWidth(string $char, float $fontSize) -> ?float

      Returns the advance width in points of the single Unicode character ``$char`` at
      ``$fontSize``, or ``null`` when unavailable. ``-0.0`` normalises to ``0.0`` on input and
      output.

      :param string $char: A single valid UTF-8 character (looked up by Unicode code point).
      :param float $fontSize: Non-negative finite font size fitting in a 32-bit float.
      :rtype: ?float
      :throws \\ValueError: ``$char`` is not a single valid UTF-8 character, or ``$fontSize`` is not
         finite, is negative, or does not fit in a 32-bit float.
      :throws PdfiumException: The font is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: glyphPath(string $char) -> ?array

      Returns the outline segments of the single Unicode character ``$char`` at font size 1, or
      ``null`` when unavailable (for example, for a space, a missing glyph, or a Type 3 font).
      Multiply the coordinates by the font size to match :php:meth:`glyphWidth`. See
      :ref:`page-objects` for Bezier grouping, ``Unknown`` entries and non-finite skipping.

      :param string $char: A single valid UTF-8 character (looked up by Unicode code point).
      :rtype: ?PathSegment[]
      :throws \\ValueError: ``$char`` is not a single valid UTF-8 character.
      :throws MemoryException: The glyph path segments would not fit under ``memory_limit``.
      :throws PdfiumException: The font is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.


.. php:class:: PathObject

   A path object: lines, curves and rectangles. Extends :php:class:`PageObject`.

   Create a detached path with :php:meth:`create` or :php:meth:`fromRect`, add segments, set its
   draw mode and colour, and place it on a page with :php:meth:`Page::insertObject`. New paths
   start invisible (``FillMode::None``, not stroked); call :php:meth:`setDrawMode` to fill or
   stroke them, and :php:meth:`~PageObject::setFillColor` or :php:meth:`~PageObject::setStrokeColor`
   if you do not want the default black.

   .. code-block:: php

      $path = Pdfium\PathObject::create(20, 20);
      $path->lineTo(120, 20);
      $path->lineTo(70, 100);
      $path->close();
      $path->setDrawMode(Pdfium\FillMode::Winding, true);
      $path->setFillColor(new Pdfium\Color(220, 60, 40));
      $path->setStrokeColor(new Pdfium\Color(0, 0, 0));
      $page->insertObject($path);

   .. php:staticmethod:: create(float $x, float $y) -> PathObject

      Creates a detached path object starting with a ``MoveTo`` segment at ``($x, $y)``.

      :param float $x: Starting x coordinate in points.
      :param float $y: Starting y coordinate in points.
      :rtype: PathObject
      :throws \\ValueError: ``$x`` or ``$y`` is not finite or does not fit in a 32-bit float.
      :throws MemoryException: PDFium cannot create the path object.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:staticmethod:: fromRect(Rect $rect) -> PathObject

      Creates a detached closed rectangular path object from ``$rect``.

      :param Rect $rect: Rectangle in points.
      :rtype: PathObject
      :throws \\ValueError: A side of ``$rect`` is unset or not finite, ``left`` is greater than
         ``right`` or ``bottom`` is greater than ``top``, or a side, width, height, or rounded
         ``left + width`` / ``bottom + height`` does not fit in a 32-bit float.
      :throws MemoryException: PDFium cannot create the path object.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: moveTo(float $x, float $y) -> void

      Appends a ``MoveTo`` segment at ``($x, $y)`` to start a new subpath.

      :param float $x: x coordinate in points.
      :param float $y: y coordinate in points.
      :throws \\ValueError: ``$x`` or ``$y`` is not finite or does not fit in a 32-bit float.
      :throws UnsupportedException: The path is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: lineTo(float $x, float $y) -> void

      Appends a ``LineTo`` segment from the current point to ``($x, $y)``.

      :param float $x: End x coordinate in points.
      :param float $y: End y coordinate in points.
      :throws \\ValueError: ``$x`` or ``$y`` is not finite or does not fit in a 32-bit float.
      :throws UnsupportedException: The path is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: bezierTo(float $x1, float $y1, float $x2, float $y2, float $x3, float $y3) -> void

      Appends a cubic Bezier curve from the current point to ``($x3, $y3)`` with control points
      ``($x1, $y1)`` and ``($x2, $y2)``.

      :param float $x1: First control point x coordinate in points.
      :param float $y1: First control point y coordinate in points.
      :param float $x2: Second control point x coordinate in points.
      :param float $y2: Second control point y coordinate in points.
      :param float $x3: End point x coordinate in points.
      :param float $y3: End point y coordinate in points.
      :throws \\ValueError: A coordinate is not finite or does not fit in a 32-bit float.
      :throws UnsupportedException: The path is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: close() -> void

      Closes the current subpath.

      :throws UnsupportedException: The path is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setDrawMode(FillMode $fillMode, bool $stroke) -> void

      Sets the path's fill rule and whether it is stroked.

      :param FillMode $fillMode: Fill rule, or ``FillMode::None`` for no fill.
      :param bool $stroke: Whether to stroke the path.
      :throws UnsupportedException: The path is inside a form XObject.
      :throws PdfiumException: The object is gone, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: segments() -> array

      Returns the logical segments of this path as :php:class:`PathSegment` values, in the path's
      own coordinate space (before :php:meth:`~PageObject::matrix` is applied). See
      :ref:`page-objects` for Bezier grouping, ``Unknown`` entries and non-finite skipping.

      :rtype: PathSegment[]
      :throws MemoryException: The segments would not fit under ``memory_limit``.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: fillMode() -> FillMode

      Returns the path's fill rule, or :php:class:`FillMode::None <FillMode>` when it is not
      filled.

      :rtype: FillMode
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: isStroked() -> bool

      Returns whether the path is stroked.

      :rtype: bool
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.


.. php:class:: ImageObject

   An image object. Extends :php:class:`PageObject`. PDFium reports no fill or stroke colour for
   it, unless it is an image mask, which paints with the fill colour. Images from
   :php:meth:`create` start detached and empty; load data with :php:meth:`setBitmap`,
   :php:meth:`loadJpegString` or :php:meth:`loadJpegFile`, and position them with
   :php:meth:`~PageObject::setMatrix`. See :ref:`page-objects` for masks, matrices, detached and
   empty images, CMYK, ICC profiles and cache invalidation.

   .. php:staticmethod:: create(Document $document) -> ImageObject

      Creates a detached, empty image object bound to ``$document`` (see :ref:`page-objects` for
      lifetime and empty-image behaviour).

      :param Document $document: The document that owns the image object.
      :rtype: ImageObject
      :throws MemoryException: PDFium cannot create the image object.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setBitmap(Bitmap $bitmap) -> void

      Replaces the image's pixel data from ``$bitmap``. Other objects can use the same image and
      change too; see :ref:`Shared images <shared-images>`.

      :param Bitmap $bitmap: The pixel data to store.
      :throws MemoryException: The loaded-page list does not fit under ``memory_limit``, or PDFium
         cannot wrap the bitmap.
      :throws UnsupportedException: The image is inside a form XObject.
      :throws PdfiumException: The object is gone, another ``Page`` refuses the edit, or PDFium
         cannot set the bitmap.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: loadJpegString(string $bytes) -> void

      Replaces the image with raw JPEG bytes (``/DCTDecode``) without re-encoding. Other objects can
      use the same image and change too; see :ref:`Shared images <shared-images>`. See
      :ref:`page-objects` for header validation and the truncation caveat.

      :param string $bytes: Raw JPEG bytes.
      :throws \\ValueError: ``$bytes`` is empty or is 2 GiB or more.
      :throws FormatException: The JPEG is invalid, corrupted, has a side above 65,500 pixels, or
         PDFium cannot load it.
      :throws MemoryException: The loaded-page list does not fit under ``memory_limit``.
      :throws UnsupportedException: The image is inside a form XObject.
      :throws PdfiumException: The object is gone or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: loadJpegFile(string $path) -> void

      Reads a JPEG through PHP streams (``open_basedir`` and stream wrappers apply) and replaces
      the image as :php:meth:`loadJpegString` does. Checks editability before opening the file; see
      :ref:`threads`.

      :param string $path: Path or stream URL.
      :throws \\ValueError: ``$path`` is empty or contains a NUL byte.
      :throws FileException: The path cannot be read, is too long, or is outside ``open_basedir``.
      :throws FormatException: The file is empty, is 2 GiB or more, is invalid or corrupted, has a
         side above 65,500 pixels, or PDFium cannot load it.
      :throws MemoryException: The file or loaded-page list does not fit under ``memory_limit``.
      :throws UnsupportedException: The image is inside a form XObject.
      :throws PdfiumException: The object is gone or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: rotatedBounds() -> Quad

      Returns the four corners of the object's transformed box, in the order PDFium gives them and
      in the same space as :php:meth:`~PageObject::bounds`.

      :rtype: Quad
      :throws FormatException: PDFium cannot read the rotated bounds, or reports a corner that is not finite.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: pixelWidth() -> int

      Returns the image's width in pixels.

      :rtype: int
      :throws FormatException: PDFium cannot read the image's pixel size.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: pixelHeight() -> int

      Returns the image's height in pixels.

      :rtype: int
      :throws FormatException: PDFium cannot read the image's pixel size.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: metadata() -> ImageMetadata

      Returns the image's pixel dimensions, DPI, bits per pixel, colour space and marked-content
      ID. See :ref:`page-objects` for detached images, ``DeviceCMYK`` and ``/ImageMask``.

      :rtype: ImageMetadata
      :throws FormatException: PDFium cannot read the image's metadata.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: rawData() -> ?string

      Returns the raw image stream bytes as stored in the PDF without applying filters, or ``null``
      when missing or empty.

      :rtype: ?string
      :throws FormatException: PDFium cannot read the raw image data.
      :throws MemoryException: The data would not fit under ``memory_limit``.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: decodedData() -> ?string

      Returns the image stream bytes after PDFium applies stream filters, or ``null`` when missing
      or empty. See :ref:`page-objects` for ``DCTDecode``.

      :rtype: ?string
      :throws FormatException: PDFium cannot read the decoded image data.
      :throws MemoryException: The data would not fit under ``memory_limit``.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: filters() -> array

      Returns the PDF filter names applied to the image stream, in application order, or ``[]``
      when unfiltered.

      :rtype: string[]
      :throws FormatException: PDFium cannot read a filter name.
      :throws MemoryException: The list would not fit under ``memory_limit``.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: iccProfile() -> ?string

      Returns the decoded ICC colour profile bytes, or ``null`` when absent, invalid or detached.

      :rtype: ?string
      :throws FormatException: PDFium cannot read the ICC profile.
      :throws MemoryException: The profile would not fit under ``memory_limit``.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: bitmap() -> ?Bitmap

      Returns a :php:class:`Bitmap` at the image's native pixel dimensions, or ``null`` when
      unavailable. See :ref:`page-objects` for masks, matrices and lifetime.

      :rtype: ?Bitmap
      :throws FormatException: PDFium returns an unreadable bitmap.
      :throws MemoryException: The bitmap would not fit under ``memory_limit``.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: renderedBitmap() -> ?Bitmap

      Returns a :php:class:`Bitmap` in ``BitmapFormat::Bgra`` with the image's mask and its own
      matrix applied, or ``null`` when unavailable or its matrix is degenerate. See
      :ref:`page-objects` for sizing, form space and lifetime.

      :rtype: ?Bitmap
      :throws FormatException: PDFium returns an unreadable bitmap.
      :throws MemoryException: The bitmap would not fit under ``memory_limit``.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.


.. php:class:: ShadingObject

   A shading (gradient) object. Extends :php:class:`PageObject`, with no methods of its own. PDFium
   reports no fill or stroke colour for it, and no matrix: :php:meth:`~PageObject::matrix` throws
   :php:exc:`FormatException`. :php:meth:`~PageObject::setMatrix` throws on it; use
   :php:meth:`~PageObject::transform`.


.. php:class:: UnknownObject

   An object of a type PDFium does not know. Extends :php:class:`PageObject`, with no methods of
   its own.


.. php:class:: FormXObject

   A form XObject: a group of objects drawn as one. Extends :php:class:`PageObject`. Its own
   objects are listed like a page's, and may include further forms. They report bounds and matrix
   in the form's own space; see :ref:`page-objects`.

   .. php:method:: objectCount() -> int

      Returns the number of objects in the form.

      :rtype: int
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: objects() -> array

      Returns every object of the form as a :php:class:`PageObject`, in drawing order (back to
      front), keyed by the index that :php:meth:`object` takes. An entry PDFium cannot read is left
      out, so keys can skip numbers. Each call returns new objects.

      .. code-block:: php

         function walk(iterable $objects, int $depth = 0): void {
             foreach ($objects as $o) {
                 echo str_repeat('  ', $depth), $o::class, "\n";
                 if ($o instanceof Pdfium\FormXObject) {
                     walk($o->objects(), $depth + 1);
                 }
             }
         }
         walk($page->objects());

      :rtype: PageObject[]
      :throws MemoryException: The list would not fit under ``memory_limit``.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: object(int $index) -> PageObject

      Returns one object of the form, as a new object.

      :param int $index: Object number, starting at 0.
      :rtype: PageObject
      :throws \\ValueError: The index is out of range.
      :throws FormatException: PDFium cannot read the object.
      :throws PdfiumException: The object is gone.
      :throws MemoryException: The object would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: removeObject(int $index) -> PageObject

      Always throws: objects inside a form XObject cannot be removed.

      :param int $index: Object number, starting at 0.
      :rtype: PageObject
      :throws \\ValueError: The index is out of range.
      :throws FormatException: PDFium cannot read the object.
      :throws UnsupportedException: The index is valid.
      :throws PdfiumException: The object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.


.. php:class:: PageXObject

   A page copied into a document for reuse, such as a letterhead or a watermark. See
   :ref:`stamping`.

   .. php:staticmethod:: fromPage(Document $document, Document $source, int $index, bool $removeSecurity = false) -> PageXObject

      Copies a page into ``$document``, without its annotations and form fields. Edits to the page
      are written back first.

      :param Document $document: The document to copy the page into.
      :param Document $source: The document to copy it from; may be ``$document``.
      :param int $index: The page's index in ``$source``, from ``0``.
      :param bool $removeSecurity: Must be ``true`` when ``$source`` is another, encrypted document,
         because the copy leaves its encryption.
      :rtype: PageXObject
      :throws \\ValueError: ``$index`` is outside ``0..$source->pageCount()-1``.
      :throws UnsupportedException: ``$source`` is another, encrypted document and
         ``$removeSecurity`` is ``false``, or the page was edited and holds
         :ref:`refused content <page-write-back>`.
      :throws FormatException: ``$source`` was opened lazily and its file could not be read in full.
      :throws PdfiumException: PDFium cannot copy the page or write its edits.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: toFormObject() -> FormXObject

      Returns a new detached form object that draws the page, for :php:meth:`Page::insertObject`. It
      stays usable after the ``PageXObject`` is gone.

      :rtype: FormXObject
      :throws MemoryException: PDFium cannot create the form object.
      :throws BusyException: ZTS only: another thread is using PDFium.


.. php:class:: LineJoin

   An enum of join styles between stroked line segments for :php:meth:`PageObject::lineJoin` and
   :php:meth:`PageObject::setLineJoin`, matching PDFium's ``FPDF_LINEJOIN_*`` constants.

   .. list-table::
      :header-rows: 1
      :widths: 25 75

      * - Case
        - Meaning
      * - ``Miter``
        - Mitred corners.
      * - ``Round``
        - Rounded corners.
      * - ``Bevel``
        - Bevelled corners.


.. php:class:: LineCap

   An enum of cap styles at the ends of stroked open paths for :php:meth:`PageObject::lineCap` and
   :php:meth:`PageObject::setLineCap`, matching PDFium's ``FPDF_LINECAP_*`` constants.

   .. list-table::
      :header-rows: 1
      :widths: 25 75

      * - Case
        - Meaning
      * - ``Butt``
        - The line ends at the end point.
      * - ``Round``
        - The line ends in a half circle.
      * - ``ProjectingSquare``
        - The line extends half its width past the end point.


.. php:class:: FillMode

   An enum of path fill rules for :php:meth:`PathObject::fillMode` and
   :php:meth:`PathObject::setDrawMode`, matching PDFium's ``FPDF_FILLMODE_*`` constants.

   .. list-table::
      :header-rows: 1
      :widths: 25 75

      * - Case
        - Meaning
      * - ``None``
        - Not filled.
      * - ``Alternate``
        - Even-odd rule.
      * - ``Winding``
        - Non-zero winding number rule.


.. php:class:: PathSegmentType

   An enum of command types for :php:attr:`PathSegment::type <PathSegment::$type>`, with the cases
   ``MoveTo``, ``LineTo``, ``BezierTo`` and ``Unknown``. See :ref:`page-objects` for when
   ``Unknown`` is returned.


.. php:class:: PathSegment

   One logical segment of a path, clip path or glyph outline, from :php:meth:`PathObject::segments`,
   :php:meth:`PageObject::clipPaths` or :php:meth:`Font::glyphPath`: a final, read-only value. See
   :ref:`page-objects` for Bezier grouping, ``Unknown`` entries and non-finite skipping.

   .. php:attr:: type

      :php:class:`PathSegmentType`

   .. php:attr:: point

      :php:class:`Point`: the destination point of the segment.

   .. php:attr:: control1

      ``?Point``: the first cubic Bezier control point for ``BezierTo``; ``null`` otherwise.

   .. php:attr:: control2

      ``?Point``: the second cubic Bezier control point for ``BezierTo``; ``null`` otherwise.

   .. php:attr:: closes

      ``bool``: whether this segment closes the current subpath.


.. php:class:: ColorSpace

   An enum of image colour space families, matching PDFium's ``FPDF_COLORSPACE_*`` constants, with
   the cases ``Unknown``, ``DeviceGray``, ``DeviceRgb``, ``DeviceCmyk``, ``CalGray``, ``CalRgb``,
   ``Lab``, ``IccBased``, ``Separation``, ``DeviceN``, ``Indexed`` and ``Pattern``. A colour space
   PDFium reports that is not in this list comes back as ``Unknown``.


.. php:class:: ImageMetadata

   Image metadata returned by :php:meth:`ImageObject::metadata`: a final, read-only value.

   .. php:attr:: width

      ``int``: width in pixels.

   .. php:attr:: height

      ``int``: height in pixels.

   .. php:attr:: horizontalDpi

      ``float``: horizontal DPI calculated from the image's own matrix; ``0.0`` if not finite.

   .. php:attr:: verticalDpi

      ``float``: vertical DPI calculated from the image's own matrix; ``0.0`` if not finite.

   .. php:attr:: bitsPerPixel

      ``?int``: bits per pixel, or ``null`` when unavailable (as on a detached image).

   .. php:attr:: colorSpace

      :php:class:`ColorSpace`: colour space family, or ``ColorSpace::Unknown`` when unavailable.

   .. php:attr:: markedContentId

      ``?int``: marked-content ID for pairing with alt-text, or ``null`` when absent.


.. php:class:: BlendMode

   A string-backed enum of blend modes for :php:meth:`PageObject::setBlendMode`. Each value is the
   PDF name: ``Normal``, ``Multiply``, ``Screen``, ``Overlay``, ``Darken``, ``Lighten``,
   ``ColorDodge``, ``ColorBurn``, ``HardLight``, ``SoftLight``, ``Difference``, ``Exclusion``,
   ``Hue``, ``Saturation``, ``Color`` and ``Luminosity``.


.. php:class:: ContentMark

   A content mark on a page object, from :php:meth:`PageObject::marks` or
   :php:meth:`PageObject::addMark`. It keeps the object alive, and every method throws
   :php:exc:`PdfiumException` once the mark is removed from that object or the object is gone. The
   setters change the mark for every object that shares it; see :ref:`content-marks`.

   .. php:method:: name() -> string

      Returns the mark's tag, such as ``"Span"`` or ``"Artifact"``, as UTF-8.

      :rtype: string
      :throws MemoryException: The name would not fit under ``memory_limit``.
      :throws PdfiumException: The mark was removed or its object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: params() -> array

      Returns the mark's parameters by key. A value PDFium cannot read, such as a name or an array,
      is ``null``. See :ref:`content-marks` for how each PDF type reads and for unusual keys.

      :rtype: array<int|string, int|float|string|null>
      :throws MemoryException: The parameters would not fit under ``memory_limit``.
      :throws PdfiumException: The mark was removed or its object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: blobParam(string $key) -> ?string

      Returns a string parameter's raw bytes, or ``null`` when the parameter is missing, is not a
      string, or is an indirect reference.

      :param string $key: The parameter's key.
      :rtype: ?string
      :throws \\ValueError: ``$key`` contains a NUL byte.
      :throws MemoryException: The bytes would not fit under ``memory_limit``.
      :throws PdfiumException: The mark was removed or its object is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setParam(string $key, int|float|string $value) -> void

      Sets a parameter, replacing one with the same key. For text that is not ASCII, use
      :php:meth:`setBlobParam`. See :ref:`content-marks` for encodings and length limits.

      :param string $key: The parameter's key.
      :param int|float|string $value: The new value.
      :throws \\ValueError: ``$key`` or a string ``$value`` contains a NUL byte, an int is outside the
         32-bit range, or a float is not finite or does not fit in a 32-bit float.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The mark was removed or its object is gone, the object is a
         ``PathObject`` not yet inserted onto a page, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setBlobParam(string $key, string $value) -> void

      Sets a string parameter to raw bytes, such as UTF-16BE text with a byte-order mark. See
      :ref:`content-marks` for length limits.

      .. code-block:: php

         $utf16 = mb_convert_encoding($text, 'UTF-16BE', 'UTF-8');
         $mark->setBlobParam('ActualText', "\xFE\xFF" . $utf16);

      :param string $key: The parameter's key.
      :param string $value: The raw bytes.
      :throws \\ValueError: ``$key`` contains a NUL byte.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The mark was removed or its object is gone, the object is a
         ``PathObject`` not yet inserted onto a page, or PDFium or another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: removeParam(string $key) -> bool

      Removes a parameter. Returns ``false`` when there is no such parameter.

      :param string $key: The parameter's key.
      :rtype: bool
      :throws \\ValueError: ``$key`` contains a NUL byte.
      :throws UnsupportedException: The object is inside a form XObject.
      :throws PdfiumException: The mark was removed or its object is gone, or PDFium or
         another ``Page`` refuses the edit.
      :throws BusyException: ZTS only: another thread is using PDFium.


Text
----

.. php:class:: TextPage

   A page's text as PDFium read it once, returned by :php:meth:`Page::textPage`. It keeps its page
   and document alive. Its methods never throw :php:exc:`FormatException`, because the text is
   already read.

   Once :php:meth:`Document::deletePage` removes its page, or a failed edit leaves the page's
   position unknown, every method throws :php:exc:`PdfiumException` with the same message as the
   :php:class:`Page`'s methods. See :ref:`text-positions`.

   Once a text object or form XObject is removed through its :php:class:`Page` or one sharing its
   copy, the text page is out of date: every method throws :php:exc:`PdfiumException`. Call
   :php:meth:`Page::textPage` again. After :php:meth:`Page::clip`, :php:meth:`Page::transform` or
   :php:meth:`Page::flatten` on that :php:class:`Page` (or one sharing its copy),
   :php:meth:`textObject` also throws :php:exc:`PdfiumException` (see :ref:`page-copies`).

   .. php:method:: text() -> string

      Returns the same as :php:meth:`Page::text`, without reading the text again.

      :rtype: string
      :throws MemoryException: The text would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: charCount() -> int

      Returns the number of characters: the size of :php:meth:`chars`.

      :rtype: int
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: chars(int $start = 0, ?int $length = null) -> array

      Returns the characters of :php:meth:`text`, in the same order, with their position and font.
      See :ref:`text-positions`.

      Without arguments it returns all of them, and the array index is the character index that
      :php:meth:`search`, :php:meth:`webLinks`, :php:meth:`charIndexAt` and
      :php:meth:`textObject` use.

      With arguments it builds only the characters asked for, which costs far less on a long page.

      .. code-block:: php

         $index = $textPage->charIndexAt(120, 700);
         $char = $index === null ? null : $textPage->chars($index, 1)[0];

         foreach ($textPage->search('total') as $match) {
             $chars = $textPage->chars($match->index, $match->length);
         }

      :param int $start: The character index of the first character to return.
      :param ?int $length: How many characters to return; ``null`` for all that follow. Fewer come
         back when the text ends first.
      :rtype: Char[]
      :returns: A list that starts at 0 for the character at ``$start``.
      :throws \\ValueError: ``$start`` is outside ``0..charCount()``, or ``$length`` is negative.
      :throws MemoryException: The characters would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: charIndexAt(float $x, float $y, float $xTolerance = 0.0, float $yTolerance = 0.0) -> ?int

      Returns the index of the character at a point, or ``null`` if there is none.

      The tolerances are the width and height of an area centred on the point, so a character up to
      half a tolerance away also counts.

      :param float $x: Horizontal position in points.
      :param float $y: Vertical position in points, from the bottom of the page.
      :param float $xTolerance: Width of the area to look in, in points.
      :param float $yTolerance: Height of the area to look in, in points.
      :rtype: ?int
      :throws \\ValueError: A value is not finite, or a tolerance is negative.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: textObject(int $index) -> ?TextObject

      Returns the :php:class:`TextObject` holding the character at ``$index``, or ``null`` for
      generated characters (such as inserted spaces and line breaks) or objects that cannot be
      located on the page (including those nested deeper than 100 :php:class:`FormXObject` levels).

      Inside nested :php:class:`FormXObject` instances, the extension resolves the full parent
      chain so edit methods still throw :php:exc:`UnsupportedException` on objects inside a form.

      Each call searches the page for the object unless PHP already holds it. When looking up many
      characters, keep the result of :php:meth:`Page::objects` in a variable during the loop.

      :param int $index: The character index from ``0`` to ``charCount() - 1``.
      :rtype: ?TextObject
      :throws \\ValueError: ``$index`` is outside ``0..charCount()-1``.
      :throws MemoryException: The object wrapper or record table would not fit under
         ``memory_limit``.
      :throws PdfiumException: The page was deleted, its position is unknown after a failed edit,
         it was replaced by :php:meth:`Page::clip`, :php:meth:`Page::transform` or
         :php:meth:`Page::flatten` through its :php:class:`Page` (or one sharing its copy; see
         :ref:`page-copies`), or a text object or form XObject was removed since
         :php:meth:`Page::textPage` was called.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: textIn(Rect $rect) -> string

      Returns the text of the characters inside a rectangle, as UTF-8, written as in
      :php:meth:`text`. Returns ``""`` if there are none.

      A character is inside when the centre of its :php:attr:`Char::box <Char::$box>` is inside the
      rectangle or on its edge, so a glyph the rectangle only clips stays out.

      .. code-block:: php

         $total = $page->textPage()->textIn(
             new Pdfium\Rect(left: 400, bottom: 90, right: 560, top: 110),
         );

      :param Rect $rect: The area, in points.
      :rtype: string
      :throws \\ValueError: A side of the rectangle is unset or one its constructor refuses, as in
         one made without its constructor.
      :throws MemoryException: The text would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: textInEach(array $rects) -> array

      Returns the :php:meth:`textIn` result for every rectangle. It reads the page's characters
      once, which makes it far faster than one :php:meth:`textIn` call per rectangle. Use it for the
      cells of a table.

      .. code-block:: php

         $cells = $page->textPage()->textInEach([
             'date' => new Pdfium\Rect(left: 40, bottom: 90, right: 200, top: 110),
             'total' => new Pdfium\Rect(left: 400, bottom: 90, right: 560, top: 110),
         ]);
         echo $cells['total'];

      :param array $rects: The :php:class:`Rect` areas, in points.
      :rtype: string[]
      :returns: The texts, under the keys of ``$rects``.
      :throws \\TypeError: ``$rects`` holds something that is not a :php:class:`Rect`.
      :throws \\ValueError: A side of a rectangle is unset or one its constructor refuses, as in one
         made without its constructor.
      :throws MemoryException: The texts would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: search(string $needle, bool $matchCase = false, bool $wholeWord = false, bool $overlapping = false) -> array

      Returns every match of ``$needle`` in :php:meth:`text`, in order, with the rectangles to
      highlight.

      - A space, no-break space or line break in the needle matches any run of them, so
        ``total due`` matches across a line break. A tab does not.
      - To find a word hyphenated across two lines, include its hyphen: search for ``hyphen-ated``,
        not ``hyphenated``.

      .. code-block:: php

         foreach ($page->textPage()->search('invoice') as $match) {
             echo $match->text, ' at ', $match->rects[0]->left, ',', $match->rects[0]->top, "\n";
         }

      :param string $needle: The text to find, as UTF-8.
      :param bool $matchCase: Match upper and lower case exactly. Without it, the search ignores
         case for every alphabet in the Basic Multilingual Plane, one character for one: ``Σ``
         matches both ``σ`` and ``ς``, but ``ß`` does not match ``SS``.
      :param bool $wholeWord: Only match whole words: a match that starts or ends with a letter or
         digit of any alphabet must not have another one right before or after it. The characters
         of scripts written without spaces between words, such as Chinese, Japanese and Thai, do
         not count as letters, so there every match is a whole word.
      :param bool $overlapping: Look for the next match from the second character of the last one,
         so ``aa`` matches twice in ``aaa``.
      :rtype: TextMatch[]
      :throws \\ValueError: The needle is empty, is not valid UTF-8 or contains a NUL byte.
      :throws MemoryException: The matches would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: webLinks() -> array

      Returns the URLs and email addresses written in the page's text. PDFium finds them by their
      shape: ``http://``, ``https://`` and ``www.`` addresses, and email addresses, which come back
      as ``mailto:`` URLs.

      It skips link annotations, the clickable areas a PDF can define; call :php:meth:`Page::links`
      for those.

      :rtype: WebLink[]
      :throws MemoryException: The links would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread is using PDFium.


.. php:class:: Char

   One character of a page's text, returned by :php:meth:`TextPage::chars`: a final, read-only
   value.

   A character PDFium added (``generated``) has no font or colour:

   .. list-table::
      :header-rows: 1
      :widths: 60 40

      * - Property
        - Value
      * - ``fontName``, ``fontWeight``, ``fillColor``, ``strokeColor``
        - ``null``
      * - ``fontSize``
        - ``1.0``
      * - ``box``, ``looseBox``
        - zero-sized

   Check for ``null`` before reading a colour.

   .. php:attr:: text

      ``string``: the character as UTF-8. Empty when PDFium cannot map it to Unicode, and for the
      second index of a character that takes two. See :ref:`text-positions`.

   .. php:attr:: box

      :php:class:`Rect`: the tight bounds of the glyph's ink. Zero-sized for a space.

   .. php:attr:: looseBox

      :php:class:`Rect`: the bounds of the glyph's whole cell, from the font's descent to its
      ascent. Use this one to highlight text.

   .. php:attr:: x

      ``float``: the x of the glyph's origin, in points.

   .. php:attr:: y

      ``float``: the y of the glyph's origin, which is on the baseline, in points.

   .. php:attr:: fontSize

      ``float``: in points.

   .. php:attr:: fontName

      ``?string``: for example ``Helvetica`` or ``ABCDEF+Arial-BoldMT``.

   .. php:attr:: fontWeight

      ``?int``: from 100 to 900, 400 being normal and 700 bold; ``null`` when the font does not say.

   .. php:attr:: fontFlags

      ``int``: the font descriptor flags from the PDF specification (ISO 32000-1, 9.8.2); ``0`` when
      unknown. Unlike :php:meth:`Font::flags`, this value is not masked to ``0x7FFFF``. For example:

      .. list-table::
         :header-rows: 1
         :widths: 30 70

         * - Flag
           - Meaning
         * - ``1``
           - fixed-pitch
         * - ``2``
           - serif
         * - ``64``
           - italic
         * - ``262144``
           - bold

   .. php:attr:: angle

      ``float``: rotation in degrees, counter-clockwise, from 0 up to but not including 360,
      rounded to four decimal places.

   .. php:attr:: generated

      ``bool``: PDFium added the character, such as a space between words or a line break.

   .. php:attr:: hyphen

      ``bool``: a hyphen that splits a word across two lines. See :ref:`text-positions`.

   .. php:attr:: unicodeMapError

      ``bool``: the font maps this character to Unicode wrongly, so ``text`` may be wrong.

   .. php:attr:: fillColor

      ``?Color``: the colour the glyph is filled with, which is the colour of ordinary text;
      ``null`` when PDFium cannot tell.

   .. php:attr:: strokeColor

      ``?Color``: the colour the glyph is outlined with. It only shows for outlined text, but is
      reported either way; ``null`` when PDFium cannot tell.

   .. php:attr:: matrix

      ``?Matrix``: the matrix of the text object the character is in: its text matrix combined with
      the page's transformation; ``null`` when PDFium cannot tell.

      It does not include the font size or how far along the line the character is, so the
      characters of one text object share it. Use ``x`` and ``y`` for the character's own position.

   Adjacent characters with the same colour or matrix share one :php:class:`Color` or
   :php:class:`Matrix` object, so ``===`` on two of them depends on where the characters are.
   Compare them with ``==``.


.. php:class:: TextMatch

   One match from :php:meth:`TextPage::search`: a final, read-only value.

   .. php:attr:: index

      ``int``: the index in :php:meth:`TextPage::chars` of the first character.

   .. php:attr:: length

      ``int``: how many character indexes the match covers. This can differ from the number of
      characters in ``text``: an emoji takes two indexes.

   .. php:attr:: text

      ``string``: the matched text, as it is on the page.

   .. php:attr:: rects

      :php:class:`Rect[] <Rect>`: one per line the match covers.


.. php:class:: WebLink

   One URL from :php:meth:`TextPage::webLinks`: a final, read-only value.

   .. php:attr:: url

      ``string``: the URL. An address written as ``www.example.org`` comes back as
      ``http://www.example.org``, and an email address as ``mailto:me@example.net``.

   .. php:attr:: index

      ``int``: the index in :php:meth:`TextPage::chars` of the first character.

   .. php:attr:: length

      ``int``: how many character indexes the URL covers, as for
      :php:attr:`TextMatch::length <TextMatch::$length>`.

   .. php:attr:: rects

      :php:class:`Rect[] <Rect>`: one per line the URL covers.


Navigation
----------

.. php:class:: Bookmark

   One entry of the outline from :php:meth:`Document::bookmarks` and
   :php:meth:`Document::findBookmark`: a final, read-only value.

   .. php:attr:: title

      ``string``: the title, as UTF-8.

   .. php:attr:: open

      ``bool``: whether a viewer shows the children at first.

   .. php:attr:: color

      ``?Color``: the colour of the title, with alpha 255; ``null`` when the entry sets none
      (viewers then use black) or sets an invalid one.

   .. php:attr:: italic

      ``bool``: whether the title is shown in italics.

   .. php:attr:: bold

      ``bool``: whether the title is shown in bold.

   .. php:attr:: destination

      ``?Destination``: the page in this document the entry leads to, directly or through a
      ``"GoTo"`` action; ``null`` otherwise. See :ref:`navigation`.

   .. php:attr:: action

      ``?Action``: what the entry does, when it has an action rather than a plain destination;
      ``null`` when it has none.

   .. php:attr:: children

      :php:class:`Bookmark[] <Bookmark>`: the entries under this one, in order.


.. php:class:: Link

   One link annotation from :php:meth:`Page::links`, :php:meth:`Page::linkAt` or
   :php:meth:`Annotation::link`: a final, read-only value.

   .. php:attr:: rect

      :php:class:`Rect`: the annotation's rectangle, in points.

   .. php:attr:: quadPoints

      :php:class:`Quad[] <Quad>`: the areas that activate the link, when the annotation gives them,
      such as one per line of a link that wraps; empty otherwise, and then :php:attr:`rect` is the
      area.

   .. php:attr:: destination

      ``?Destination``: the page in this document the link leads to, directly or through a
      ``"GoTo"`` action; ``null`` otherwise. See :ref:`navigation`.

   .. php:attr:: action

      ``?Action``: what the link does, when it has an action rather than a plain destination;
      ``null`` when it has none.


.. php:class:: Destination

   Where a bookmark, link or action leads in this document: a final, read-only value.

   .. php:attr:: pageIndex

      ``int``: the 0-based index of the target page.

   .. php:attr:: view

      ``?string``: how the viewer shows the page; ``null`` when PDFium cannot tell.

      .. list-table::
         :header-rows: 1
         :widths: 30 70

         * - View
           - Shows
         * - ``"XYZ"``
           - A point at a zoom.
         * - ``"Fit"``
           - The whole page.
         * - ``"FitH"``
           - Full width, from a top edge.
         * - ``"FitV"``
           - Full height, from a left edge.
         * - ``"FitR"``
           - A rectangle.
         * - ``"FitB"``, ``"FitBH"``, ``"FitBV"``
           - The same as ``"Fit"``, ``"FitH"`` and ``"FitV"``, for the page's content only.

   .. php:attr:: params

      ``float[]``: the view's numbers, at most four: none for ``"Fit"``, the top edge for
      ``"FitH"``, the left, bottom, right and top for ``"FitR"``.

      For ``"XYZ"`` this array holds 0 for a missing number. Read :php:attr:`x`, :php:attr:`y` and
      :php:attr:`zoom` instead, which are ``null`` then.

   .. php:attr:: x

      ``?float``: for ``"XYZ"``, the left edge to show, in points; ``null`` for other views, and
      when the PDF leaves it out, which means keep the current one.

   .. php:attr:: y

      ``?float``: for ``"XYZ"``, the top edge to show, in points; ``null`` as for :php:attr:`x`.

   .. php:attr:: zoom

      ``?float``: for ``"XYZ"``, the zoom factor (1 is 100%); ``null`` as for :php:attr:`x`.


.. php:class:: Action

   What a bookmark, link or page event does: a final, read-only value.

   .. php:attr:: type

      ``string``: one of these:

      .. list-table::
         :header-rows: 1
         :widths: 30 70

         * - Type
           - Action
         * - ``"GoTo"``
           - A place in this document.
         * - ``"GoToR"``
           - A place in another PDF file.
         * - ``"URI"``
           - Open a web address.
         * - ``"Launch"``
           - Open a file or run an application.
         * - ``"GoToE"``
           - A place in an embedded PDF.
         * - ``"Unsupported"``
           - Every type PDFium does not read, such as JavaScript.

   .. php:attr:: uri

      ``?string``: for ``"URI"``, the URI as written in the PDF, with the document's base URI in
      front when it is relative and the document sets one. ``null`` when the action names none,
      and for every other type.

      It may not be UTF-8; see :ref:`navigation`.

   .. php:attr:: filePath

      ``?string``: the file, as UTF-8, depending on the type:

      .. list-table::
         :header-rows: 1
         :widths: 30 70

         * - Type
           - Value
         * - ``"GoToR"``, ``"Launch"``
           - The file; ``null`` when the action names none.
         * - ``"GoToE"``
           - The PDF file that holds the embedded one; ``null`` when that is this document.
         * - Every other type
           - ``null``

   .. php:attr:: destination

      ``?Destination``: for ``"GoTo"``, where it leads; ``null`` for every other type.


Annotations
-----------

.. php:class:: Annotation

   An annotation on a :php:class:`Page`, from :php:meth:`Page::annotations`,
   :php:meth:`Page::annotation`, :php:meth:`Page::addAnnotation`, :php:meth:`Page::linkAnnotationAt`
   or :php:meth:`linkedAnnotation`. It keeps its page and document alive.

   Two objects for the same annotation see each other's changes, except to page objects already read
   (see :ref:`annotation-objects`). They are not ``==``; compare :php:meth:`index` instead.

   Every method throws :php:exc:`PdfiumException` once the annotation is removed from its page,
   by :php:meth:`remove` or :php:meth:`Page::removeAnnotation`, or its page is flattened with
   :php:meth:`Page::flatten`.

   The object follows its page when pages are moved, added or deleted. Once the page is deleted or
   its position is unknown, it throws as the :php:class:`Page`'s methods do; see
   :ref:`page-editing`.

   The setters change the loaded document, in place: :php:meth:`Document::save` or
   :php:meth:`Document::toString` writes the change out. :php:meth:`Page::render` draws an
   annotation's appearance stream, which blocks some changes; see :ref:`annotations`.

   The bits of :php:meth:`flags`, as defined by the PDF specification:

   .. php:const:: FLAG_INVISIBLE

      ``1``: do not draw an unknown annotation type without an appearance stream.

   .. php:const:: FLAG_HIDDEN

      ``2``: do not display, print or allow interaction.

   .. php:const:: FLAG_PRINT

      ``4``: print the annotation when printing the page.

   .. php:const:: FLAG_NO_ZOOM

      ``8``: do not scale the annotation when zooming the page.

   .. php:const:: FLAG_NO_ROTATE

      ``16``: do not rotate the annotation with the page.

   .. php:const:: FLAG_NO_VIEW

      ``32``: do not display on screen (may still print).

   .. php:const:: FLAG_READ_ONLY

      ``64``: disallow user interaction (ignored for widgets; use ``FormFieldFlags::$readOnly``).

   .. php:const:: FLAG_LOCKED

      ``128``: disallow deleting the annotation or changing its position and size.

   .. php:const:: FLAG_TOGGLE_NO_VIEW

      ``256``: invert ``FLAG_NO_VIEW`` for viewer events such as hovering or clicking.


   Appearance modes, for how the annotation looks normally, under the pointer and when pressed:

   .. php:const:: APPEARANCE_NORMAL

      ``0``

   .. php:const:: APPEARANCE_ROLLOVER

      ``1``

   .. php:const:: APPEARANCE_DOWN

      ``2``


   .. php:method:: index() -> int

      Returns the annotation's current position on its page, starting at 0. For an annotation that
      a damaged page lists twice, returns the first; see :ref:`annotations`.

      :rtype: int
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: type() -> string

      Returns the PDF subtype, one of the following, or ``"Unknown"`` for any other:

      .. hlist::
         :columns: 4

         - ``"Text"``
         - ``"Link"``
         - ``"FreeText"``
         - ``"Line"``
         - ``"Square"``
         - ``"Circle"``
         - ``"Polygon"``
         - ``"PolyLine"``
         - ``"Highlight"``
         - ``"Underline"``
         - ``"Squiggly"``
         - ``"StrikeOut"``
         - ``"Stamp"``
         - ``"Caret"``
         - ``"Ink"``
         - ``"Popup"``
         - ``"FileAttachment"``
         - ``"Sound"``
         - ``"Movie"``
         - ``"Widget"``
         - ``"Screen"``
         - ``"PrinterMark"``
         - ``"TrapNet"``
         - ``"Watermark"``
         - ``"3D"``
         - ``"RichMedia"``
         - ``"XFAWidget"``
         - ``"Redact"``

      :rtype: string
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: rect() -> ?Rect

      Returns where the annotation is on the page, in points, with left below right and bottom
      below top. PDFium gives 0, 0, 0, 0 for an annotation without a rectangle. Returns ``null``
      when PDFium cannot read one.

      :rtype: ?Rect
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setRect(Rect $rect) -> void

      Moves or resizes the annotation, in place. An appearance stream stays, and
      :php:meth:`Page::render` draws it in the new rectangle.

      Exception: for a Highlight, Underline, Squiggly or StrikeOut whose appearance PDFium
      generated, the render draws at the quad points instead. Change those too, and call
      :php:meth:`clearAppearance` for the next render to draw them.

      :param Rect $rect: The new rectangle, in points.
      :throws \\ValueError: A side of ``$rect`` is unset or one its constructor refuses, as in one
         made without its constructor.
      :throws PdfiumException: The annotation was removed from its page, or PDFium refuses the
         rectangle.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: flags() -> int

      Returns the annotation flags, a combination of the ``FLAG_*`` constants, from 0 to
      4294967295.

      :rtype: int
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setFlags(int $flags) -> void

      Replaces the annotation flags.

      .. code-block:: php

         $a->setFlags($a->flags() | Pdfium\Annotation::FLAG_HIDDEN);

      :param int $flags: A combination of the ``FLAG_*`` constants; other bits are written as given.
      :throws \\ValueError: ``$flags`` is outside 0 to 4294967295.
      :throws PdfiumException: The annotation was removed from its page, or PDFium refuses the
         flags.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: color() -> ?Color

      Returns the colour (``/C``), with the opacity ``/CA`` as alpha, rounded down: 0.5 is 127.
      Returns ``null`` while the annotation has a normal appearance stream, whatever ``/C`` holds;
      see :ref:`annotations`.

      - A component below 0 in the file reads as 0, one above 1 as 255; one far above 1 may read
        as 0 instead.
      - Without ``/C``, PDFium gives yellow (255, 255, 0) for a Highlight and black for other
        types.

      :rtype: ?Color
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: interiorColor() -> ?Color

      Returns the interior colour (``/IC``), read as :php:meth:`color` reads ``/C``: with ``/CA``
      as alpha, yellow for a Highlight and black for other types when there is no ``/IC``, and
      ``null`` while the annotation has a normal appearance stream.

      :rtype: ?Color
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setColor(int $red, int $green, int $blue, int $alpha = 255) -> void

      Sets the colour (``/C``) and the opacity (``/CA``). PDFium refuses while the annotation has
      a normal appearance stream; call :php:meth:`clearAppearance` first (the extension never drops
      one for you). See :ref:`annotations`.

      :param int $red: From 0 to 255.
      :param int $green: From 0 to 255.
      :param int $blue: From 0 to 255.
      :param int $alpha: The opacity, from 0 (transparent) to 255 (opaque).
      :throws \\ValueError: A component is outside 0 to 255.
      :throws PdfiumException: The annotation was removed from its page, it has a normal
         appearance stream (the message says to call :php:meth:`clearAppearance` first), or PDFium
         refuses the colour.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setInteriorColor(int $red, int $green, int $blue, int $alpha = 255) -> void

      Sets the interior colour (``/IC``) and the opacity (``/CA``), as :php:meth:`setColor` does,
      with the same refusal while the annotation has a normal appearance stream.

      Both colours share ``/CA``, so ``$alpha``, 255 by default, replaces an opacity
      :php:meth:`setColor` set.

      :param int $red: From 0 to 255.
      :param int $green: From 0 to 255.
      :param int $blue: From 0 to 255.
      :param int $alpha: The opacity, from 0 (transparent) to 255 (opaque).
      :throws \\ValueError: A component is outside 0 to 255.
      :throws PdfiumException: The annotation was removed from its page, it has a normal
         appearance stream, or PDFium refuses the colour.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: fontColor() -> ?Color

      Returns the font colour of a FreeText or Widget annotation with alpha 255, or ``null`` when
      there is none. See :ref:`annotations`.

      :rtype: ?Color
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setFontColor(int $red, int $green, int $blue) -> void

      Sets the font colour of a FreeText annotation in its default appearance (``/DA``) and removes
      any existing appearance stream (``/AP``). See :ref:`annotations`.

      :param int $red: From 0 to 255.
      :param int $green: From 0 to 255.
      :param int $blue: From 0 to 255.
      :throws \\ValueError: A component is outside 0 to 255.
      :throws PdfiumException: The annotation was removed from its page, or PDFium refuses the font
         colour (such as on a non-FreeText annotation).
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: border() -> ?Border

      Returns the border (``/Border``), or ``null`` when the annotation has none, or one with fewer
      than three numbers.

      :rtype: ?Border
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setBorder(float $horizontalRadius, float $verticalRadius, float $width) -> void

      Sets the border (``/Border``), in points. This also removes appearance streams of every mode
      (including one another tool wrote), with the same effect as :php:meth:`clearAppearance`; see
      :ref:`annotations`.

      :param float $horizontalRadius: The horizontal radius of the rounded corners.
      :param float $verticalRadius: The vertical radius of the rounded corners.
      :param float $width: The line width.
      :throws \\ValueError: A value is not finite or is negative.
      :throws PdfiumException: The annotation was removed from its page, or PDFium refuses the
         border.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: quadPoints() -> array

      Returns the quad points of a Highlight, Underline, Squiggly, StrikeOut or Link annotation:
      the areas it covers. Returns an empty array when the annotation has none.

      :rtype: Quad[]
      :throws PdfiumException: The annotation was removed from its page.
      :throws MemoryException: The list would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: addQuadPoints(Quad $quad) -> void

      Adds an area to the quad points of a Highlight, Underline, Squiggly, StrikeOut or Link
      annotation. A new highlight needs one before it shows:

      .. code-block:: php

         $h = $page->addAnnotation('Highlight', new Pdfium\Rect(72, 700, 300, 714));
         $h->addQuadPoints(new Pdfium\Quad(72, 714, 300, 714, 72, 700, 300, 700));

      While the annotation has an appearance stream, :php:meth:`Page::render` keeps drawing it.
      Call :php:meth:`clearAppearance` to show the area.

      :param Quad $quad: The area, corners in the order upper left, upper right, lower left, lower
         right.
      :throws \\ValueError: A corner of ``$quad`` is unset or not finite, as in one made without its
         constructor.
      :throws PdfiumException: The annotation was removed from its page, or PDFium refuses: its type
         has no quad points.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setQuadPoints(int $index, Quad $quad) -> void

      Replaces one area of the quad points. PDFium has no call to remove one.

      While the annotation has an appearance stream, :php:meth:`Page::render` keeps drawing it.
      Call :php:meth:`clearAppearance` to show the new area. See :ref:`annotations`.

      :param int $index: The area's index in :php:meth:`quadPoints`.
      :param Quad $quad: The new area.
      :throws \\ValueError: ``$index`` is out of range, or a corner of ``$quad`` is unset or not
         finite.
      :throws PdfiumException: The annotation was removed from its page, or PDFium refuses: its type
         has no quad points.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: vertices() -> array

      Returns the vertices (``/Vertices``) of a Polygon or PolyLine annotation; empty for other
      types.

      :rtype: Point[]
      :throws PdfiumException: The annotation was removed from its page.
      :throws MemoryException: The list would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: line() -> ?array

      Returns the start and end points (``/L``) of a Line annotation, in that order; ``null`` for
      other types and for a Line without a valid ``/L``.

      :rtype: ?Point[]
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: inkStrokes() -> array

      Returns the strokes (``/InkList``) of an Ink annotation, one list of :php:class:`Point` per
      stroke; empty for other types.

      :rtype: Point[][]
      :throws PdfiumException: The annotation was removed from its page.
      :throws MemoryException: The strokes would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: addInkStroke(array $points) -> int

      Adds a stroke to an Ink annotation and returns its index in :php:meth:`inkStrokes`. While
      the annotation has an appearance stream, :php:meth:`Page::render` keeps drawing it. Call
      :php:meth:`clearAppearance` to show the stroke.

      .. code-block:: php

         $ink = $page->addAnnotation('Ink', new Pdfium\Rect(100, 650, 300, 700));
         $ink->addInkStroke([
             new Pdfium\Point(110, 690), new Pdfium\Point(200, 660), new Pdfium\Point(290, 690),
         ]);

      :param array $points: The stroke's :php:class:`Point` values, in order.
      :rtype: int
      :throws \\ValueError: ``$points`` is empty, or a point has a coordinate unset or not finite.
      :throws \\TypeError: An element of ``$points`` is not a :php:class:`Point`.
      :throws PdfiumException: The annotation was removed from its page, or it is not an Ink
         annotation.
      :throws MemoryException: The points would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: removeInkStrokes() -> void

      Removes every stroke of an Ink annotation. An appearance stream stays, and
      :php:meth:`Page::render` keeps drawing the old strokes until you call
      :php:meth:`clearAppearance`.

      :throws PdfiumException: The annotation was removed from its page, or it is not an Ink
         annotation.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: hasKey(string $key) -> bool

      Returns whether the annotation's dictionary has the key.

      :param string $key: A PDF key without the slash, such as ``"Contents"``, ``"T"`` (the author),
         ``"M"`` (the modification date), ``"Subj"``, ``"NM"`` or ``"CreationDate"``.
      :rtype: bool
      :throws \\ValueError: ``$key`` is empty or contains a NUL byte.
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: valueType(string $key) -> string

      Returns the type of the key's value, or ``"Unknown"`` when the key is missing:

      .. hlist::
         :columns: 3

         * ``"Boolean"``
         * ``"Number"``
         * ``"String"``
         * ``"Name"``
         * ``"Array"``
         * ``"Dictionary"``
         * ``"Stream"``
         * ``"Null"``
         * ``"Reference"``
         * ``"Unknown"``

      ``"Reference"`` is an indirect reference, such as ``/Popup``, even when the object it names
      does not exist.

      :param string $key: A PDF key without the slash, as for :php:meth:`hasKey`.
      :rtype: string
      :throws \\ValueError: ``$key`` is empty or contains a NUL byte.
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: stringValue(string $key) -> ?string

      Returns the key's string or name value as UTF-8; ``null`` when the key is missing, the value
      is empty, or it is of another type, such as a number.

      :param string $key: A PDF key without the slash, as for :php:meth:`hasKey`.
      :rtype: ?string
      :throws \\ValueError: ``$key`` is empty or contains a NUL byte.
      :throws PdfiumException: The annotation was removed from its page.
      :throws MemoryException: The value would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: numberValue(string $key) -> ?float

      Returns the key's number value; ``null`` when the key is missing or not a number.

      :param string $key: A PDF key without the slash, as for :php:meth:`hasKey`.
      :rtype: ?float
      :throws \\ValueError: ``$key`` is empty or contains a NUL byte.
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: linkedAnnotation(string $key) -> ?Annotation

      Returns the annotation on this page that the key points to, as a new object (following one
      step only), or ``null`` if missing or not in this page's list. See :ref:`annotations`.

      .. list-table::
         :header-rows: 1
         :widths: 20 80

         * - Key
           - Returns
         * - ``"Popup"``
           - A markup annotation's pop-up.
         * - ``"IRT"``
           - The annotation a reply answers.
         * - ``"Parent"``
           - A pop-up's annotation.

      .. code-block:: php

         foreach ($page->annotations() as $a) {
             $answers = $a->linkedAnnotation('IRT');
             if ($answers !== null) {
                 echo $a->stringValue('Contents'), ' answers ', $answers->index(), "\n";
             }
         }

      :param string $key: A PDF key without the slash, as for :php:meth:`hasKey`.
      :rtype: ?Annotation
      :throws \\ValueError: ``$key`` is empty or contains a NUL byte.
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setStringValue(string $key, string $value) -> void

      Sets the key to a string, replacing any value it had. PDFium has no call to remove a key or to
      write another type.

      A key whose value must be a name, such as ``Subtype`` or ``AS``, then holds a string that
      PDFium and other viewers ignore: ``setStringValue('Subtype', 'Square')`` makes
      :php:meth:`type` return ``"Unknown"``.

      Setting ``FS`` replaces the file of a FileAttachment annotation, as :php:meth:`setAttachment`
      does.

      ``setStringValue()`` stores the value as given, so text that a PDF reader decodes differently
      does not read back as written:

      .. list-table::
         :header-rows: 1
         :widths: 45 55

         * - Value
           - Reads back
         * - Starts with ``þÿ`` or ``ÿþ``, which a reader takes for a UTF-16 byte order mark, and
             has only characters PDF can store as single bytes (see :ref:`accessibility`)
           - As UTF-16: ``"þÿAB"`` gives ``"䅂"``.
         * - Starts with ``ï»¿``, a UTF-8 byte order mark, and has only characters PDF can store as
             single bytes
           - The rest is read as UTF-8: ASCII stays, and other characters are dropped or changed.
             ``"ï»¿café"`` gives ``"caf"`` and ``"ï»¿Ã©"`` gives ``"é"``.
         * - Contains the escape character U+001B
           - Loses the text from there to the next escape character, or to the end: ``"a\x1bb"``
             gives ``"a"`` and ``"a\x1bb\x1bc"`` gives ``"ac"``.

      .. code-block:: php

         $note->setStringValue('Contents', 'Check this figure');
         $note->setStringValue('T', 'Reviewer');

      :param string $key: A PDF key without the slash, as for :php:meth:`hasKey`.
      :param string $value: The text, as UTF-8.
      :throws \\ValueError: ``$key`` is empty or contains a NUL byte, or ``$value`` is not valid
         UTF-8 or contains a NUL byte.
      :throws PdfiumException: The annotation was removed from its page, or PDFium refuses the
         value.
      :throws MemoryException: The value would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: appearance(int $mode = Annotation::APPEARANCE_NORMAL) -> ?string

      Returns the annotation's appearance stream for one mode, as UTF-8 text; ``null`` when there
      is none or it is empty. The method decodes the stream as a PDF text string:

      .. list-table::
         :header-rows: 1
         :widths: 50 50

         * - Stream starts with
           - Decoded as
         * - A UTF-16 byte order mark (FE FF or FF FE)
           - UTF-16
         * - A UTF-8 byte order mark (EF BB BF)
           - UTF-8, after the mark
         * - Anything else
           - One character per byte, in PDFDocEncoding

      ASCII comes back unchanged, other bytes do not: 0xE9 reads as ``é``, and ``é`` stored as UTF-8
      reads as ``Ã©``.

      :param int $mode: One of the ``APPEARANCE_*`` constants.
      :rtype: ?string
      :throws \\ValueError: ``$mode`` is not one of the ``APPEARANCE_*`` constants.
      :throws PdfiumException: The annotation was removed from its page.
      :throws MemoryException: The stream would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setAppearance(string $stream, int $mode = Annotation::APPEARANCE_NORMAL) -> void

      Sets the appearance stream for one mode: PDF content operators that :php:meth:`Page::render`
      draws instead of what PDFium would generate. Use it to give a Stamp a picture, or build one from
      page objects with :php:meth:`appendObject`.

      PDFium gives the stream the annotation's rectangle as its bounding box, so it draws in page
      coordinates:

      .. code-block:: php

         $stamp = $page->addAnnotation('Stamp', new Pdfium\Rect(100, 650, 300, 700));
         $stamp->setAppearance('1 0 0 rg 100 650 200 50 re f');   // fills the rectangle red

      Keep the stream to ASCII (use octal escapes or hex strings for other bytes); characters
      outside PDFDocEncoding store as UTF-16 and draw nothing. On forms with
      ``/NeedAppearances true``, the next render with form support replaces a Widget's stream; see
      :ref:`annotations`.

      .. warning::

         Do not add images, text or transparent objects to this appearance with
         :php:meth:`appendObject`: they :ref:`can disappear later <appearance-resources>`.

      :param string $stream: The content stream, as UTF-8.
      :param int $mode: One of the ``APPEARANCE_*`` constants.
      :throws \\ValueError: ``$stream`` is not valid UTF-8 or contains a NUL byte, or ``$mode`` is
         not one of the ``APPEARANCE_*`` constants.
      :throws PdfiumException: The annotation was removed from its page, or PDFium refuses the
         appearance: the annotation's rectangle has no width or height.
      :throws MemoryException: The stream would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: clearAppearance(int $mode = Annotation::APPEARANCE_NORMAL) -> void

      Removes the appearance stream of one mode; for ``APPEARANCE_NORMAL``, of all three.

      The next :php:meth:`Page::render` with annotations generates a new normal appearance only for
      the types listed in :ref:`annotations` and for form fields.

      An annotation of any other type, such as a Stamp, or a Line or Polygon from another tool, is
      left with no appearance and draws nothing.

      :param int $mode: One of the ``APPEARANCE_*`` constants.
      :throws \\ValueError: ``$mode`` is not one of the ``APPEARANCE_*`` constants.
      :throws PdfiumException: The annotation was removed from its page, or PDFium refuses.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: supportsObjects() -> bool

      Returns whether PDFium can change the page objects of this annotation: ``true`` for a Stamp or
      an Ink. :php:meth:`objects` reads those of any type.

      :rtype: bool
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: objectCount() -> int

      Returns the number of page objects in the annotation's normal appearance; ``0`` without one.

      :rtype: int
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: objects() -> array

      Returns the page objects of the annotation's normal appearance, back to front, keyed by the
      index that :php:meth:`object` takes; an empty array without a normal appearance. An
      object PDFium cannot read is left out, so keys can skip numbers.

      Positions are in the appearance's own coordinates. The ``Annotation`` reads its appearance once
      and keeps that copy; see :ref:`annotation-objects`.

      :rtype: PageObject[]
      :throws MemoryException: The list would not fit under ``memory_limit``.
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: object(int $index) -> PageObject

      Returns one page object of the normal appearance, as a new object.

      :param int $index: Object number, starting at 0.
      :rtype: PageObject
      :throws \\ValueError: The index is out of range.
      :throws FormatException: PDFium cannot read the object.
      :throws PdfiumException: The annotation was removed from its page.
      :throws MemoryException: The object would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: appendObject(PageObject $object) -> void

      Draws a detached object (a removed object from any page of this document, or a newly created
      one) on top of the normal appearance of a Stamp or Ink, and creates the appearance when there
      is none. The object then belongs to the annotation.

      .. code-block:: php

         $stamp = $page->addAnnotation('Stamp', new Pdfium\Rect(100, 650, 300, 700));
         $box = Pdfium\PathObject::fromRect(new Pdfium\Rect(110, 660, 290, 690));
         $box->setDrawMode(Pdfium\FillMode::Winding, false);
         $box->setFillColor(new Pdfium\Color(200, 0, 0));
         $stamp->appendObject($box);

      Set the rectangle first: objects outside it are not drawn. On an Ink, call
      :php:meth:`Page::render` first, or its strokes are no longer drawn. See
      :ref:`annotation-objects` for coordinates, many images and objects moved from a page.

      .. warning::

         On an appearance from :php:meth:`setAppearance` or another tool, appended images, text and
         transparent objects :ref:`can disappear later <appearance-resources>`.

      :param PageObject $object: A detached object: :php:meth:`PageObject::isDetached` is
         ``true``.
      :throws \\ValueError: The object is not detached or belongs to another document.
      :throws UnsupportedException: The annotation is not a Stamp or Ink, or the appearance or the
         object holds :ref:`content PDFium would drop <page-write-back>`, hidden or not.
      :throws MemoryException: The object is newly created and the document's object table would not
         fit under ``memory_limit``.
      :throws PdfiumException: The normal appearance changed since this ``Annotation`` read its
         objects (get the annotation again); or the object is gone, the annotation was removed from
         its page, or PDFium cannot append the object.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: updateObject(PageObject $object) -> void

      Writes the changes you made to an object of this annotation into the appearance. Until then
      they are not drawn or saved. The call also writes the pending changes to the annotation's other
      objects. A new image or opacity :ref:`can disappear later <appearance-resources>`, as with
      :php:meth:`appendObject`.

      .. code-block:: php

         $box = $stamp->objects()[0];
         $box->setFillColor(new Pdfium\Color(0, 120, 0));
         $stamp->updateObject($box);

      :param PageObject $object: An object from this ``Annotation`` object: from :php:meth:`objects`,
         or one you appended.
      :throws \\ValueError: The object is not from this ``Annotation`` object, or is inside a form
         XObject.
      :throws UnsupportedException: The annotation is not a Stamp or Ink, or the appearance holds
         :ref:`content PDFium would drop <page-write-back>`, hidden or not.
      :throws PdfiumException: The normal appearance changed since this ``Annotation`` read its
         objects (get the annotation again); or the object is gone, the annotation was removed from
         its page, or PDFium cannot update the object.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: removeObject(int $index) -> void

      Removes an object from the appearance and destroys it: every :php:class:`PageObject` for it or
      for an object inside it, and every :php:class:`Font` read from them, throws from then on. The
      call also writes the pending changes to the annotation's other objects.

      .. warning::

         Do not use this to redact: images, fonts and the text inside a form XObject stay in the
         saved file. See :ref:`removed-annotation-data` for the steps that get them out.

      :param int $index: Object number in :php:meth:`objects`, starting at 0.
      :throws \\ValueError: The index is out of range.
      :throws UnsupportedException: The annotation is not a Stamp or Ink, or the appearance holds
         :ref:`content PDFium would drop <page-write-back>`, hidden or not, even when it is the object
         at ``$index``.
      :throws PdfiumException: The normal appearance changed since this ``Annotation`` read its
         objects (get the annotation again); or the annotation was removed from its page, or PDFium
         cannot remove the object.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: link() -> ?Link

      Returns the link of a Link annotation: the same :php:class:`Link` that
      :php:meth:`Page::links` gives for it. Returns ``null`` for an annotation of any other type.

      :rtype: ?Link
      :throws PdfiumException: The annotation was removed from its page.
      :throws MemoryException: The link would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setUri(string $uri) -> void

      Makes a Link annotation open a URI, in place: its action becomes a URI action, replacing any
      action it had.

      A destination (``/Dest``) the link had stays: :php:meth:`link` and :php:meth:`Page::links`
      report the action, but another viewer may follow the destination.

      ``setUri()`` stores the URI as its bytes, as PDF URIs are, so keep it to ASCII and
      percent-encode other characters.

      .. code-block:: php

         $link = $page->addAnnotation('Link', new Pdfium\Rect(72, 700, 200, 720));
         $link->setUri('https://example.com/');
         echo $link->link()->action->uri;   // https://example.com/

      :param string $uri: The URI.
      :throws \\ValueError: ``$uri`` is empty or contains a NUL byte.
      :throws PdfiumException: The annotation was removed from its page, or it is not a Link
         annotation.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: attachment() -> ?Attachment

      Returns the file of a FileAttachment annotation, as an :php:class:`Attachment`; ``null`` when
      it has none, and for an annotation of any other type.

      The file need not be in the document's attachment list; this :php:class:`Attachment` is the
      annotation's own and has no index.

      :rtype: ?Attachment
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setAttachment(string $name, string $contents, ?string $description = null) -> Attachment

      Embeds a file in a FileAttachment annotation, in place, replacing the file it had:
      :php:meth:`Document::save` or :php:meth:`Document::toString` writes it out. As for
      :php:meth:`Document::addAttachment`, PDFium sets the size, creation date and checksum.

      .. code-block:: php

         $clip = $page->addAnnotation('FileAttachment', new Pdfium\Rect(72, 700, 92, 720));
         $file = $clip->setAttachment('data.csv', "a,b\n1,2\n", 'Data for the figure');
         echo $clip->attachment()->name();   // data.csv

      An :php:class:`Attachment` fetched earlier from this annotation reads the new file.

      When PDFium cannot store the contents or description, the annotation's previous file is
      already gone, and PDFium has no undo.

      :param string $name: The file name, as UTF-8.
      :param string $contents: The file's bytes.
      :param ?string $description: A description, as UTF-8.
      :rtype: Attachment
      :throws \\ValueError: ``$name`` is empty; ``$name`` or ``$description`` is not valid UTF-8,
         contains a NUL byte or the escape character, or starts with what a PDF reader would take
         for a byte order mark (see :ref:`accessibility`); or ``$contents`` is 2 GiB or more, more
         than PDFium can store (see :ref:`attachments`).
      :throws PdfiumException: The annotation was removed from its page, or it is not a
         FileAttachment annotation; or PDFium cannot store the contents or description, and the
         annotation's previous file is gone.
      :throws MemoryException: The name or description would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: remove() -> void

      Removes the annotation from its page, in place, like :php:meth:`Page::removeAnnotation`. Later
      annotations shift down by one index; this object and others for the same annotation throw
      afterwards (see :ref:`annotations` for duplicate entries on damaged pages).

      .. code-block:: php

         foreach ($page->annotations() as $a) {
             if ($a->type() === 'Popup') {
                 $a->remove();
             }
         }

      :throws PdfiumException: The annotation was already removed from its page, or PDFium cannot
         remove it.
      :throws BusyException: ZTS only: another thread is using PDFium.


.. php:class:: Border

   An annotation's border, from :php:meth:`Annotation::border`: a final, read-only value, in points.

   .. php:attr:: horizontalRadius

      ``float``: the horizontal radius of the rounded corners.

   .. php:attr:: verticalRadius

      ``float``: the vertical radius of the rounded corners.

   .. php:attr:: width

      ``float``: the line width.


Forms
-----

.. php:class:: FormField

   One widget of a form field, from :php:meth:`Page::formFields` or :php:meth:`Page::formFieldAt`.
   A field with several widgets, such as a radio group, gives one ``FormField`` for each;
   :php:meth:`controlIndex` tells them apart.

   It keeps its page and document alive and reads the field's current state on every call.

   Once the field is gone, every method throws :php:exc:`PdfiumException`. The field is gone when:

   - :php:meth:`Page::removeAnnotation` or :php:meth:`Annotation::remove` removes its widget from
     the page;
   - its page is flattened.

   Removing other annotations of the page does not affect it.

   It follows its page when pages are moved, added or deleted. Once the page is deleted or its
   position is unknown, it throws as the :php:class:`Page`'s methods do; see :ref:`page-editing`.

   .. php:method:: name() -> string

      Returns the field's fully qualified name, as UTF-8, such as ``parent.notes``. Returns an empty
      string when it has none.

      :rtype: string
      :throws PdfiumException: The field is gone.
      :throws MemoryException: The name would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: alternateName() -> ?string

      Returns the field's tooltip, as UTF-8, or ``null`` when it has none.

      :rtype: ?string
      :throws PdfiumException: The field is gone.
      :throws MemoryException: The text would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: type() -> FormFieldType

      Returns the field's type.

      :rtype: FormFieldType
      :throws PdfiumException: The field is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: value() -> string

      Returns the field's value exactly as PDFium reports it, as UTF-8, or an empty string when
      there is none. Combo boxes, list boxes and buttons give export values; see :ref:`forms`.

      :rtype: string
      :throws PdfiumException: The field is gone.
      :throws MemoryException: The value would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: exportValue() -> ?string

      Returns the value the field takes when this checkbox or radio button is checked, as UTF-8.
      Returns ``null`` for any other type, and when the button gives none.

      :rtype: ?string
      :throws PdfiumException: The field is gone.
      :throws MemoryException: The value would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: isChecked() -> bool

      Returns whether this checkbox or radio button is checked; ``false`` for any other type.

      :rtype: bool
      :throws PdfiumException: The field is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: rect() -> Rect

      Returns the widget's rectangle on its page, in points.

      :rtype: Rect
      :throws PdfiumException: The field is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: controlIndex() -> int

      Returns this widget's place among the field's widgets, starting at 0.

      :rtype: int
      :throws PdfiumException: The field is gone, or PDFium cannot read the field's group.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: controlCount() -> int

      Returns the number of widgets the field has.

      :rtype: int
      :throws PdfiumException: The field is gone, or PDFium cannot read the field's group.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: options() -> array

      Returns the options of a combo box or list box, in order, as :php:class:`FormFieldOption`
      objects, or an empty array for any other type.

      PDFium gives an option's label but not its export value. Call :php:meth:`value` for the export
      value of the selected option.

      :rtype: FormFieldOption[]
      :throws PdfiumException: The field is gone.
      :throws MemoryException: The options would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: flags() -> FormFieldFlags

      Returns the field's flags. A flag that does not apply to the field's type is ``false``.

      :rtype: FormFieldFlags
      :throws PdfiumException: The field is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setFlags(?bool $readOnly = null, ?bool $required = null, ?bool $noExport = null, ?bool $multiline = null, ?bool $password = null, ?bool $editable = null, ?bool $multiSelect = null) -> void

      Updates the given flags in place, leaving ``null`` arguments unchanged. See
      :php:class:`FormFieldFlags` and :ref:`forms`.

      :throws PdfiumException: The field is gone, a type-specific flag does not apply to this
         field's type, or PDFium refuses to update the flags (such as an orphan widget).
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: fontSize() -> ?float

      Returns the field's font size in points (``0.0`` for auto-size), or ``null`` when unreadable
      or not finite. See :ref:`forms`.

      :rtype: ?float
      :throws PdfiumException: The field is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: fontColor() -> ?Color

      Returns the field's font colour with alpha 255, or ``null`` when unset. See :ref:`forms`.

      :rtype: ?Color
      :throws PdfiumException: The field is gone.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: script(FieldEvent $event) -> ?string

      Returns the UTF-8 JavaScript for an additional-action event (``/AA``), or ``null`` when
      missing or empty. See :ref:`forms`.

      :param FieldEvent $event: Which action event to read.
      :rtype: ?string
      :throws PdfiumException: The field is gone.
      :throws MemoryException: The script would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setValue(string $value) -> void

      Sets the text of a text field or of a combo box with the ``editable`` flag in place, as if a
      user typed it. Pass an empty string to clear the field.

      PDFium cuts the text to the field's length limit, changes read-only fields and does not store
      characters above U+FFFF correctly; see :ref:`forms`.

      :param string $value: The text, as UTF-8.
      :throws \\ValueError: ``$value`` is not valid UTF-8 or contains a NUL byte.
      :throws PdfiumException: The field is gone, it is not a text field or a combo box with the
         ``editable`` flag, or PDFium refuses to edit it.
      :throws MemoryException: The text would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setChecked(bool $checked = true) -> void

      Checks or unchecks a checkbox or radio button in place, as if a user clicked it. Does nothing
      when the button is already in the requested state.

      PDFium does not change a read-only button or uncheck a radio button, so those calls throw; see
      :ref:`forms`.

      :param bool $checked: The state to leave the button in.
      :throws PdfiumException: The field is gone, the field is not a checkbox or radio button, or
         PDFium did not leave the button in the requested state.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: select(int $option, bool $selected = true) -> void

      Selects or deselects one option of a combo box or list box in place, as if a user picked it.
      It replaces the selection, except in a list box with ``multiSelect``.

      PDFium changes read-only fields too, but does not deselect a combo box's option, so that
      throws; see :ref:`forms`.

      :param int $option: The index into :php:meth:`options`.
      :param bool $selected: Whether the option ends up selected.
      :throws \\ValueError: ``$option`` is not an option index of the field.
      :throws PdfiumException: The field is gone, the field is not a combo box or list box, or
         PDFium does not change the selection.
      :throws BusyException: ZTS only: another thread is using PDFium.


.. php:class:: FormFieldOption

   One option of a combo box or list box, from :php:meth:`FormField::options`: a final, read-only
   value.

   .. php:attr:: label

      ``string``: the text shown for the option, as UTF-8.

   .. php:attr:: selected

      ``bool``: whether the option is selected.


.. php:class:: FormFieldFlags

   The flags of a form field, from :php:meth:`FormField::flags`: a final, read-only value. Each
   flag is ``false`` unless it applies to the field's type.

   .. php:attr:: readOnly

      ``bool``: the field is read-only.

   .. php:attr:: required

      ``bool``: the field must have a value before the form is submitted.

   .. php:attr:: noExport

      ``bool``: submitting the form leaves the field out.

   .. php:attr:: multiline

      ``bool``: text fields only; the text can have several lines.

   .. php:attr:: password

      ``bool``: text fields only; the text is hidden.

   .. php:attr:: editable

      ``bool``: combo boxes only; the user can type a value that is not an option.

   .. php:attr:: multiSelect

      ``bool``: list boxes only; the user can select several options.


.. php:class:: XfaPacket

   One raw packet from a document's ``/XFA`` entry, returned by :php:meth:`Document::xfaPackets`:
   a final, read-only value.

   .. php:attr:: name

      ``string``: the packet name as raw PDF string bytes (empty for a single-stream ``/XFA``
      entry).

   .. php:attr:: content

      ``string``: the decoded packet stream bytes.


.. php:class:: FormType

   An enum that :php:meth:`Document::formType` returns. It tells XFA forms apart; the extension
   does not render or fill their XFA data, though :php:meth:`Document::xfaPackets` reads the raw
   packets. See :ref:`forms`.

   .. list-table::
      :header-rows: 1
      :widths: 25 75

      * - Case
        - Meaning
      * - ``None``
        - No form.
      * - ``AcroForm``
        - An ordinary form.
      * - ``XfaFull``
        - A full XFA form (the catalog has ``/NeedsRendering true``).
      * - ``XfaForeground``
        - An AcroForm that also carries XFA data (an ``/XFA`` entry).


.. php:class:: FormFieldType

   An enum that :php:meth:`FormField::type` returns, with the cases ``Unknown``, ``PushButton``,
   ``Checkbox``, ``RadioButton``, ``ComboBox``, ``ListBox``, ``Text`` and ``Signature``. A type
   PDFium reports that is not in this list comes back as ``Unknown``.


.. php:class:: FieldEvent

   An enum for :php:meth:`FormField::script`, naming which form-field script event to read.

   .. list-table::
      :header-rows: 1
      :widths: 20 15 65

      * - Case
        - PDF ``/AA``
        - When a viewer runs it
      * - ``Keystroke``
        - ``/K``
        - When the user types a character or changes a selection.
      * - ``Format``
        - ``/F``
        - Before formatting the field's value for display.
      * - ``Validate``
        - ``/V``
        - When the field's value changes, to check it.
      * - ``Calculate``
        - ``/C``
        - When another field's value changes, to recalculate this field.


Attachments
-----------

.. php:class:: Attachment

   A file embedded in a :php:class:`Document`, from :php:meth:`Document::attachments`,
   :php:meth:`Document::attachment` or :php:meth:`Document::addAttachment`. It keeps its document
   alive and becomes stale if the document's attachment list changes; see :ref:`attachments`.

   One from :php:meth:`Annotation::attachment` or :php:meth:`Annotation::setAttachment` is a
   FileAttachment annotation's own file instead: it keeps its annotation alive, sits outside the
   document's list (so :php:meth:`index` always throws), and always reads the annotation's current
   file until the annotation is removed, its page is deleted, or the annotation has no file. See
   :ref:`annotations`.

   .. php:method:: index() -> int

      Returns the attachment's position in its document, starting at 0. For one returned by
      :php:meth:`Document::addAttachment`, each call searches the list, so keep the result.

      :rtype: int
      :throws PdfiumException: The document's attachments changed since this one was fetched, or
         PDFium cannot find it in a damaged list, or the file belongs to an annotation.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: name() -> string

      Returns the file name the entry gives, as UTF-8, or an empty string when it gives none. It can
      differ from the key the list is sorted by, and on macOS each ``/`` shows as ``:``; see
      :ref:`attachments`.

      :rtype: string
      :throws PdfiumException: The document's attachments changed since this one was fetched. For an
         annotation's file: its annotation was removed or its page deleted (see above), or PDFium
         cannot find the file.
      :throws MemoryException: The name would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: contents() -> ?string

      Returns the file's bytes, decoded. Returns ``null`` when there is no embedded file PDFium can
      read, for example when the entry only points to a file outside the PDF.

      When PDFium cannot decode the file, returns the bytes as stored; see :ref:`attachments`.

      :rtype: ?string
      :throws PdfiumException: The document's attachments changed since this one was fetched, or
         reading the file fails partway. For an annotation's file: its annotation was removed or its
         page deleted (see above), or PDFium cannot find the file.
      :throws MemoryException: The file would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: metadata() -> AttachmentMetadata

      Returns the file's description, MIME type, relationship to the document, dates and checksum.

      :rtype: AttachmentMetadata
      :throws PdfiumException: The document's attachments changed since this one was fetched. For an
         annotation's file: its annotation was removed or its page deleted (see above), or PDFium
         cannot find the file.
      :throws MemoryException: An entry would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setContents(string $contents) -> void

      Replaces the file's bytes. The file keeps its name, description, relationship and place in
      the list. Other ``Attachment`` objects for it stay usable and read the new bytes.

      PDFium replaces ``/Params``, the dictionary of the file's size, dates and checksum. The new
      one has only ``Size``, ``CreationDate`` (the current local time, with no time zone) and
      ``CheckSum``, so ``ModDate`` is lost; put it back with :php:meth:`setStringValue`, as below.
      PDFium also drops the MIME subtype. If the PDF stores only a Unicode file name for this
      attachment (``/UF`` without ``/F``), ``contents()`` returns ``null`` afterwards. See
      :ref:`attachments`.

      .. code-block:: php

         $xml = $doc->attachment(0);   // factur-x.xml
         $xml->setContents($correctedXml);
         $xml->setStringValue('ModDate', 'D:20261124120000');
         $doc->save('invoice.pdf');

      :param string $contents: The file's new bytes.
      :throws \\ValueError: ``$contents`` is 2 GiB or more, more than PDFium can store (see
         :ref:`attachments`).
      :throws PdfiumException: The document's attachments changed since this one was fetched, or
         PDFium refuses, as for an entry that is only a file name string (see :ref:`attachments`).
         For an annotation's file: its annotation was removed or its page deleted (see above), or
         PDFium cannot find the file.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setDescription(string $description) -> void

      Replaces the file's description. An empty one reads back as ``null`` from
      :php:meth:`metadata`.

      :param string $description: The description, as UTF-8.
      :throws \\ValueError: ``$description`` is not valid UTF-8, contains a NUL byte or the escape
         character, or starts with what a PDF reader would take for a byte order mark (see
         :ref:`accessibility`).
      :throws PdfiumException: As :php:meth:`setContents`.
      :throws MemoryException: The description would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: hasKey(string $key) -> bool

      Returns whether the key is in the embedded file's ``/Params``, the dictionary that holds its
      size, dates and checksum. It does not see the file entry's own keys, such as ``Desc``; use
      :php:meth:`metadata` for those. An entry with no embedded file has no keys. See
      :ref:`attachments`.

      :param string $key: A PDF key without the slash, such as ``"Size"``, ``"CreationDate"``,
         ``"ModDate"`` or ``"CheckSum"``.
      :rtype: bool
      :throws \\ValueError: ``$key`` is empty or contains a NUL byte.
      :throws PdfiumException: The document's attachments changed since this one was fetched. For an
         annotation's file: its annotation was removed or its page deleted (see above), or PDFium
         cannot find the file.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: valueType(string $key) -> string

      Returns the type of the key's value in ``/Params``, or ``"Unknown"`` when the key is missing:

      .. hlist::
         :columns: 3

         * ``"Boolean"``
         * ``"Number"``
         * ``"String"``
         * ``"Name"``
         * ``"Array"``
         * ``"Dictionary"``
         * ``"Stream"``
         * ``"Null"``
         * ``"Reference"``
         * ``"Unknown"``

      :param string $key: A PDF key without the slash, as for :php:meth:`hasKey`.
      :rtype: string
      :throws \\ValueError: ``$key`` is empty or contains a NUL byte.
      :throws PdfiumException: As :php:meth:`hasKey`.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: stringValue(string $key) -> ?string

      Returns the key's string or name value in ``/Params``, as UTF-8, or ``null`` when the key is
      missing, the value is empty, or it is of another type, such as the numeric ``Size``.

      A ``CheckSum`` stored as a hex string comes back as upper-case hex digits in angle brackets,
      such as ``'<ABC0>'``, or ``'<>'`` when there are no digits; see :ref:`attachments`.

      .. code-block:: php

         echo $doc->attachment(0)->stringValue('ModDate');   // D:20260101000000

      :param string $key: A PDF key without the slash, as for :php:meth:`hasKey`.
      :rtype: ?string
      :throws \\ValueError: ``$key`` is empty or contains a NUL byte.
      :throws PdfiumException: As :php:meth:`hasKey`.
      :throws MemoryException: The value would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.

   .. php:method:: setStringValue(string $key, string $value) -> void

      Sets the key in ``/Params`` to a string, replacing its value, so a key that held a number,
      such as ``Size``, then holds a string. For ``CheckSum``, PDFium instead keeps only the hex
      digits of ``$value`` and stores them as a hex string; see :ref:`attachments`.

      It accepts text that :php:meth:`setDescription` refuses and stores it as given, so such text
      does not read back as written; see the table under :php:meth:`Annotation::setStringValue`.

      :param string $key: A PDF key without the slash, as for :php:meth:`hasKey`.
      :param string $value: The text, as UTF-8.
      :throws \\ValueError: ``$key`` is empty or contains a NUL byte, or ``$value`` is not valid
         UTF-8 or contains a NUL byte.
      :throws PdfiumException: As :php:meth:`hasKey`; also when the entry has no embedded file or
         the file has no ``/Params`` dictionary (see :ref:`attachments`).
      :throws MemoryException: The value would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread is using PDFium.


.. php:class:: AttachmentMetadata

   An embedded file's details, returned by :php:meth:`Attachment::metadata`: a final, read-only
   value. Each property is a UTF-8 string, or ``null`` when the entry is empty or missing. Dates
   come back as stored in the PDF, for example ``D:20261031120000Z``.

   It has no size, as PDFium does not read the stored one; use ``strlen($attachment->contents())``.

   .. php:attr:: description

      ``?string``

   .. php:attr:: subtype

      ``?string``: the MIME type, such as ``application/pdf``.

   .. php:attr:: afRelationship

      ``?string``: how the file relates to the document: ``Source``, ``Data``, ``Alternative``,
      ``Supplement``, ``Unspecified`` or another name.

   .. php:attr:: creationDate

      ``?string``

   .. php:attr:: modDate

      ``?string``

   .. php:attr:: checksum

      ``?string``: the MD5 the PDF stores for the file, as 32 lowercase hex digits. The extension
      does not check it against :php:meth:`Attachment::contents`. ``null`` when missing, not
      stored as a hex string, or not 32 hex digits.


Rendering
---------

.. php:class:: BitmapFormat

   An enum of pixel layouts for :php:class:`Bitmap`, matching PDFium's ``FPDFBitmap_*`` formats.
   Rows run top to bottom and pixels left to right.

   .. list-table::
      :header-rows: 1
      :widths: 15 18 27 40

      * - Case
        - Bytes/pixel
        - Byte order
        - PNG / JPEG output
      * - ``Gray``
        - 1
        - grey
        - 8-bit grey / 8-bit grey
      * - ``Bgr``
        - 3
        - B, G, R
        - 8-bit RGB / 8-bit RGB
      * - ``Bgrx``
        - 4
        - B, G, R, unused
        - 8-bit RGB / 8-bit RGB
      * - ``Bgra``
        - 4
        - B, G, R, straight A
        - 8-bit RGBA / 8-bit RGB on white


.. php:class:: RenderTarget

   An enum choosing whether a page is rendered for on-screen display or for printing, passed to
   :php:meth:`Page::render` and :php:meth:`Page::renderWithMatrix`.

   .. list-table::
      :header-rows: 1
      :widths: 20 80

      * - Case
        - Meaning
      * - ``Screen``
        - Default: render the way a viewer displays the page.
      * - ``Print``
        - Pass ``FPDF_PRINTING`` to PDFium, which draws print-only annotations and skips
          screen-only ones.


.. php:class:: Bitmap

   A pixel buffer, returned by :php:meth:`Page::render`, :php:meth:`Page::renderWithMatrix`,
   :php:meth:`PageObject::fillPattern`, :php:meth:`PageObject::strokePattern`,
   :php:meth:`ImageObject::bitmap`, :php:meth:`ImageObject::renderedBitmap` or
   :php:meth:`TextObject::renderedBitmap`, or created with :php:meth:`Bitmap::create`,
   :php:meth:`Bitmap::fromPixels`, :php:meth:`Bitmap::fromPngString`,
   :php:meth:`Bitmap::fromPngFile`, :php:meth:`Bitmap::fromJpegString` or
   :php:meth:`Bitmap::fromJpegFile`. Save or encode it as PNG or JPEG, read its raw pixels, fill
   rectangles with :php:meth:`fillRect`, and convert between pixel and page coordinates with
   :php:meth:`toPage` and :php:meth:`toPixel`. Dimensions are limited to 1..65,500 per side and
   100,000,000 pixels total; see :ref:`memory-limit` for decode buffer costs.

   .. php:staticmethod:: create(int $width, int $height, BitmapFormat $format = BitmapFormat::Bgra) -> Bitmap

      Creates a zero-initialised, tightly packed bitmap (transparent black for ``Bgra``, black for
      opaque formats).

      :param int $width: Width in pixels, from 1 to 65,500.
      :param int $height: Height in pixels, from 1 to 65,500.
      :param BitmapFormat $format: Pixel layout (default ``BitmapFormat::Bgra``).
      :rtype: Bitmap
      :throws \\ValueError: A side is outside 1..65,500 or ``$width * $height`` exceeds 100,000,000.
      :throws MemoryException: The bitmap would not fit under ``memory_limit``.

   .. php:staticmethod:: fromPixels(string $pixels, int $width, int $height, BitmapFormat $format, ?int $stride = null) -> Bitmap

      Creates a bitmap from raw pixel bytes, copying the buffer and preserving any row stride
      padding.

      :param string $pixels: Raw pixel bytes, ``$stride * $height`` bytes long.
      :param int $width: Width in pixels, from 1 to 65,500.
      :param int $height: Height in pixels, from 1 to 65,500.
      :param BitmapFormat $format: Pixel layout.
      :param ?int $stride: Bytes per row; ``null`` uses tight packing.
      :rtype: Bitmap
      :throws \\ValueError: A side is outside 1..65,500, ``$width * $height`` exceeds 100,000,000,
         ``$stride`` is smaller than a row (``$width`` × bytes per pixel) or is 2 GiB or more, or
         ``strlen($pixels)`` does not equal ``$stride * $height``.
      :throws MemoryException: The bitmap would not fit under ``memory_limit``.

   .. php:staticmethod:: fromPngString(string $bytes) -> Bitmap

      Decodes a PNG from bytes into a tightly packed 8-bit bitmap. Greyscale (1, 2, 4, 8 or 16-bit)
      without alpha or ``tRNS`` becomes ``Gray``; RGB (8 or 16-bit) or opaque palette becomes
      ``Bgr``; RGBA, greyscale with alpha, or any PNG with ``tRNS`` becomes ``Bgra`` with straight
      alpha. Handles Adam7 interlacing; applies no gamma or ICC conversion.

      :param string $bytes: Raw PNG bytes.
      :rtype: Bitmap
      :throws \\ValueError: ``$bytes`` is empty.
      :throws FormatException: ``$bytes`` is not a valid PNG or its dimensions are outside
         ``Bitmap`` limits.
      :throws MemoryException: The decoded bitmap and row pointers would not fit under
         ``memory_limit``, or ``libpng`` fails to allocate its reader.

   .. php:staticmethod:: fromPngFile(string $path) -> Bitmap

      Reads a PNG through PHP streams (``open_basedir`` and stream wrappers apply) and decodes it
      as :php:meth:`fromPngString` does.

      :param string $path: Path or stream URL.
      :rtype: Bitmap
      :throws \\ValueError: ``$path`` is empty or contains a NUL byte.
      :throws FileException: The path cannot be read, is too long, or is outside ``open_basedir``.
      :throws FormatException: The file is empty or invalid (same checks as
         :php:meth:`fromPngString`).
      :throws MemoryException: The file does not fit under ``memory_limit`` (plus the checks in
         :php:meth:`fromPngString`).

   .. php:staticmethod:: fromJpegString(string $bytes) -> Bitmap

      Decodes a JPEG from bytes into a tightly packed 8-bit bitmap. Greyscale becomes ``Gray``;
      CMYK/YCCK and RGB/YCbCr become ``Bgr`` (honouring Adobe APP14 inversion for CMYK/YCCK). EXIF
      orientation is not applied.

      :param string $bytes: Raw JPEG bytes.
      :rtype: Bitmap
      :throws \\ValueError: ``$bytes`` is empty.
      :throws FormatException: ``$bytes`` is not a valid JPEG or its dimensions are outside
         ``Bitmap`` limits.
      :throws MemoryException: The decoded bitmap or temporary decode buffers would not fit under
         ``memory_limit``, or a decode size overflows.

   .. php:staticmethod:: fromJpegFile(string $path) -> Bitmap

      Reads a JPEG through PHP streams (``open_basedir`` and stream wrappers apply) and decodes it
      as :php:meth:`fromJpegString` does.

      :param string $path: Path or stream URL.
      :rtype: Bitmap
      :throws \\ValueError: ``$path`` is empty or contains a NUL byte.
      :throws FileException: The path cannot be read, is too long, or is outside ``open_basedir``.
      :throws FormatException: The file is empty or invalid (same checks as
         :php:meth:`fromJpegString`).
      :throws MemoryException: The file does not fit under ``memory_limit`` (plus the checks in
         :php:meth:`fromJpegString`).

   .. php:method:: width() -> int

      Returns the width in pixels.

      :rtype: int

   .. php:method:: height() -> int

      Returns the height in pixels.

      :rtype: int

   .. php:method:: format() -> BitmapFormat

      Returns the pixel layout. See :php:class:`BitmapFormat`.

      :rtype: BitmapFormat

   .. php:method:: stride() -> int

      Returns the number of bytes per row in :php:meth:`pixels`, at least ``width()`` times the
      format's bytes per pixel.

      :rtype: int

   .. php:method:: pixels() -> string

      Returns a copy of the raw pixel buffer (``stride() * height()`` bytes), top row first, with
      any row padding kept.

      :rtype: string
      :throws MemoryException: The copy would not fit under ``memory_limit``.

   .. php:method:: fillRect(Color $color, int $x, int $y, int $width, int $height) -> void

      Fills a rectangle in pixels (top-left origin), replacing pixels directly without alpha
      blending. Coordinates outside the bitmap are clipped and non-positive sizes do nothing. Alpha
      is ignored on opaque formats (``Gray`` converts RGB to grey; ``Bgrx`` writes ``255`` to the
      unused byte). Stride padding bytes stay unchanged.

      :param Color $color: Fill colour.
      :param int $x: Left pixel coordinate.
      :param int $y: Top pixel coordinate.
      :param int $width: Rectangle width in pixels.
      :param int $height: Rectangle height in pixels.
      :throws \\ValueError: A component of ``$color`` is unset or outside 0..255, as in one made
         without its constructor.

   .. php:method:: toPage(float $x, float $y) -> ?Point

      Converts a bitmap pixel coordinate (top-left origin) to unrotated PDF page points, as
      :php:class:`TextPage`, :php:meth:`Page::linkAt` and :php:meth:`Page::formFieldAt` use them.
      Uses the transform snapshotted when :php:meth:`Page::render` or
      :php:meth:`Page::renderWithMatrix` created the bitmap, so later page edits or freeing the
      document do not affect it. Returns ``null`` on bitmaps not created by :php:meth:`Page::render`
      or :php:meth:`Page::renderWithMatrix`, or if the page is empty or the render transform is not
      invertible.
      Does not clamp out-of-bounds coordinates.

      :param float $x: Pixel x coordinate.
      :param float $y: Pixel y coordinate.
      :rtype: ?Point
      :throws \\ValueError: ``$x`` or ``$y`` is not finite.
      :throws \\ArithmeticError: The result is not finite.

   .. php:method:: toPixel(float $x, float $y) -> ?array

      Converts an unrotated PDF page point to rounded integer pixel coordinates ``[int $x, int $y]``
      (top-left origin), using the transform snapshotted by :php:meth:`Page::render` or
      :php:meth:`Page::renderWithMatrix`. Returns ``null`` on bitmaps not created by
      :php:meth:`Page::render` or :php:meth:`Page::renderWithMatrix`, or if the page is empty or
      the render transform is not invertible.
      Does not clamp out-of-bounds coordinates. Rounds to the nearest pixel corner as PDFium's
      ``FPDF_PageToDevice()`` does, so a point in the right or bottom half of a pixel gives the
      next pixel, and a point on the right or bottom edge of the bitmap gives its width or height,
      one past the last pixel: clamp the result before indexing :php:meth:`pixels`.

      :param float $x: Page x coordinate in points.
      :param float $y: Page y coordinate in points.
      :rtype: ?int[]
      :throws \\ValueError: ``$x`` or ``$y`` is not finite.
      :throws \\ArithmeticError: The result is not finite or does not fit in an integer.

   .. php:method:: toPng() -> string

      Returns the bitmap as 8-bit PNG data: RGB for ``Bgr`` and ``Bgrx``, RGBA for ``Bgra``, grey
      for ``Gray`` (see :ref:`rendering`).

      :rtype: string
      :throws MemoryException: The PNG would not fit under ``memory_limit``.
      :throws PdfiumException: Encoding fails.

   .. php:method:: toJpeg(int $quality = 85) -> string

      Returns the bitmap as 8-bit JPEG data: grey for ``Gray``, RGB otherwise. Draws ``Bgra``
      bitmaps on white.

      :param int $quality: Quality, from 1 to 100.
      :rtype: string
      :throws \\ValueError: The quality is out of range.
      :throws MemoryException: The JPEG would not fit under ``memory_limit``.
      :throws PdfiumException: Encoding fails.

   .. php:method:: savePng(string $path) -> void

      Writes :php:meth:`toPng` to a file. Works like :php:meth:`Document::save`.

      :param string $path: File to write.
      :throws \\ValueError: The path is empty or contains a NUL byte.
      :throws FileException: The file cannot be written, or it could only be overwritten in place
         while a document opened with ``lazy: true`` reads it; see :ref:`large-files`.
      :throws MemoryException: The PNG would not fit under ``memory_limit``.
      :throws PdfiumException: Encoding fails.

   .. php:method:: saveJpeg(string $path, int $quality = 85) -> void

      Writes :php:meth:`toJpeg` to a file. Works like :php:meth:`Document::save`.

      :param string $path: File to write.
      :param int $quality: Quality, from 1 to 100.
      :throws \\ValueError: The path is empty or contains a NUL byte, or the quality is out of
         range.
      :throws FileException: The file cannot be written, or it could only be overwritten in place
         while a document opened with ``lazy: true`` reads it; see :ref:`large-files`.
      :throws MemoryException: The JPEG would not fit under ``memory_limit``.
      :throws PdfiumException: Encoding fails.


Geometry and colour
-------------------

.. php:class:: Size

   A page size in points, as :php:meth:`Document::pageSize` returns it: a final, read-only value.

   .. php:attr:: width

      ``float``

   .. php:attr:: height

      ``float``


.. php:class:: Point

   A point, with ``x`` and ``y`` in points and ``y`` growing upwards: a final, read-only value.
   :php:meth:`Annotation::vertices`, :php:meth:`Annotation::line`,
   :php:meth:`Annotation::inkStrokes`, :php:meth:`Matrix::apply` and :php:meth:`Bitmap::toPage`
   return them. :php:attr:`PathSegment::point <PathSegment::$point>`,
   :php:attr:`PathSegment::control1 <PathSegment::$control1>` and
   :php:attr:`PathSegment::control2 <PathSegment::$control2>` also hold them.

   Create one to pass to :php:meth:`Annotation::addInkStroke` or :php:meth:`Matrix::apply`.

   .. php:method:: __construct(float $x, float $y)

      :throws \\ValueError: A coordinate is not finite.

   .. php:attr:: x

      ``float``

   .. php:attr:: y

      ``float``


.. php:class:: Rect

   A rectangle in points, with ``y`` growing upwards: a final, read-only value. See
   :ref:`text-positions`.

   :php:meth:`TextPage::chars`, :php:meth:`TextPage::search`, :php:meth:`TextPage::webLinks`,
   :php:meth:`Annotation::rect`, :php:meth:`FormField::rect`, :php:attr:`Link::rect <Link::$rect>`,
   :php:meth:`Page::boundingBox`, :php:meth:`PageObject::bounds`, :php:meth:`Matrix::applyToRect`
   and the box getters such as :php:meth:`Page::cropBox` return them.

   Create one to pass to :php:meth:`TextPage::textIn`, :php:meth:`TextPage::textInEach`,
   :php:meth:`Page::render`, :php:meth:`Page::addAnnotation`, :php:meth:`Page::clip`,
   :php:meth:`Page::transform`, :php:meth:`PathObject::fromRect`, :php:meth:`Annotation::setRect`,
   :php:meth:`Matrix::applyToRect` or a box setter such as :php:meth:`Page::setCropBox`.

   The box setters, :php:meth:`Page::clip` and :php:meth:`Page::transform` need ``left`` less than
   ``right`` and ``bottom`` less than ``top``; the constructor and :php:meth:`PathObject::fromRect`
   also accept them equal.

   .. php:method:: __construct(float $left, float $bottom, float $right, float $top)

      :throws \\ValueError: A side is not finite, ``$left`` is greater than ``$right``, or
         ``$bottom`` is greater than ``$top``.

   .. php:attr:: left

      ``float``

   .. php:attr:: bottom

      ``float``

   .. php:attr:: right

      ``float``

   .. php:attr:: top

      ``float``


.. php:class:: Quad

   The four corners of a quadrilateral, in points, from
   :php:attr:`Link::quadPoints <Link::$quadPoints>`, :php:meth:`Annotation::quadPoints`,
   :php:meth:`TextObject::rotatedBounds` or :php:meth:`ImageObject::rotatedBounds`: a final,
   read-only value. The corners are ``x1, y1`` to ``x4, y4``, in the order the PDF gives them.

   .. php:method:: __construct(float $x1, float $y1, float $x2, float $y2, float $x3, float $y3, float $x4, float $y4)

      :throws \\ValueError: A coordinate is not finite.

   .. php:attr:: x1

      ``float``

   .. php:attr:: y1

      ``float``

   .. php:attr:: x2

      ``float``

   .. php:attr:: y2

      ``float``

   .. php:attr:: x3

      ``float``

   .. php:attr:: y3

      ``float``

   .. php:attr:: x4

      ``float``

   .. php:attr:: y4

      ``float``


.. php:class:: Matrix

   A PDF transformation matrix ``[a b c d e f]``: a final, read-only value. Create one with
   ``new`` or :php:meth:`Matrix::identity` (for example to pass to
   :php:meth:`Page::renderWithMatrix`), or read one from :php:attr:`Char::matrix <Char::$matrix>`
   or :php:meth:`PageObject::matrix`.
   A point ``x, y`` maps to ``a·x + c·y + e, b·x + d·y + f``: ``e`` and ``f`` hold the translation,
   and ``a b c d`` hold the scale, rotation and skew.

   .. php:method:: __construct(float $a = 1.0, float $b = 0.0, float $c = 0.0, float $d = 1.0, float $e = 0.0, float $f = 0.0)

      Makes the identity when called with no arguments.

      :throws \\ValueError: A value is not finite.

   .. php:staticmethod:: identity() -> Matrix

      Returns the identity matrix ``[1 0 0 1 0 0]``, which leaves every point where it is.

   :php:meth:`multiply`, :php:meth:`translate`, :php:meth:`scale`, :php:meth:`rotate`,
   :php:meth:`mirror` and :php:meth:`skew` return a new matrix applying this one followed by their
   transformation, so ``Matrix::identity()->rotate(90)->translate(0, 612)`` rotates first and then
   moves. Every returned matrix normalises ``-0.0`` to ``0.0``. Methods below throw ``\Error`` if
   this matrix has an unset or non-finite value (for example, one created without its constructor).

   .. php:method:: multiply(Matrix $other) -> Matrix

      Returns this matrix followed by ``$other``.

      :throws \\ValueError: A value of ``$other`` is unset or not finite.
      :throws \\ArithmeticError: The result is not finite.
      :throws \\Error: This matrix has an unset or non-finite value.

   .. php:method:: translate(float $x, float $y) -> Matrix

      Returns this matrix followed by shifting x by ``$x`` and y by ``$y``.

      :throws \\ValueError: An argument is not finite.
      :throws \\ArithmeticError: The result is not finite.
      :throws \\Error: This matrix has an unset or non-finite value.

   .. php:method:: scale(float $x, float $y) -> Matrix

      Returns this matrix followed by scaling x by ``$x`` and y by ``$y``.

      :throws \\ValueError: An argument is not finite.
      :throws \\ArithmeticError: The result is not finite.
      :throws \\Error: This matrix has an unset or non-finite value.

   .. php:method:: rotate(float $degrees, bool $counterClockwise = false) -> Matrix

      Returns this matrix followed by a rotation around the origin, clockwise unless
      ``$counterClockwise`` is true. Angles are reduced into ``(-180, 180]``, so angles differing by
      a multiple of 360 give the same matrix, and multiples of 90 degrees rotate exactly (the cosine
      of 90 degrees is ``0`` rather than a tiny number).

      :throws \\ValueError: ``$degrees`` is not finite.
      :throws \\ArithmeticError: The result is not finite.
      :throws \\Error: This matrix has an unset or non-finite value.

   .. php:method:: mirror(bool $x, bool $y) -> Matrix

      Returns this matrix followed by negating x (flipping around the y axis) when ``$x`` is true,
      and y (flipping around the x axis) when ``$y`` is true.

      :throws \\Error: This matrix has an unset or non-finite value.

   .. php:method:: skew(float $xDegrees, float $yDegrees) -> Matrix

      Returns this matrix followed by a skew: y grows by ``tan($xDegrees)`` times x, and x by
      ``tan($yDegrees)`` times y. Unlike :php:meth:`rotate`, it treats no angle specially: the
      tangent of 180 degrees comes out as a tiny number rather than 0, and that of 90 degrees as a
      huge one rather than infinite, so ``skew(90, 0)`` returns a matrix instead of throwing.

      :throws \\ValueError: An argument is not finite.
      :throws \\ArithmeticError: The result is not finite.
      :throws \\Error: This matrix has an unset or non-finite value.

   .. php:method:: apply(Point $point) -> Point

      Returns where this matrix maps ``$point``.

      :throws \\ValueError: A coordinate of ``$point`` is unset or not finite.
      :throws \\ArithmeticError: The result is not finite.
      :throws \\Error: This matrix has an unset or non-finite value.

   .. php:method:: applyToRect(Rect $rect) -> Rect

      Returns the bounding box of the four corners of ``$rect`` after this matrix maps them.

      :throws \\ValueError: A side of ``$rect`` is unset or invalid.
      :throws \\ArithmeticError: The result is not finite.
      :throws \\Error: This matrix has an unset or non-finite value.

   .. php:method:: invert() -> ?Matrix

      Returns the inverse, so that ``$m->multiply($m->invert())`` is the identity up to rounding.
      Returns ``null`` when the determinant ``a·d - b·c`` is 0, overflows or is subnormal (so close
      to 0 that it has lost precision), or the inverse is not finite. There is no tolerance, so a
      matrix that would be singular but for rounding, such as ``new Matrix(0.1 * 3, 0.7, 0.3, 0.7)``,
      gets a huge inverse instead of ``null``.

      :throws \\Error: This matrix has an unset or non-finite value.

   .. php:attr:: a

      ``float``

   .. php:attr:: b

      ``float``

   .. php:attr:: c

      ``float``

   .. php:attr:: d

      ``float``

   .. php:attr:: e

      ``float``

   .. php:attr:: f

      ``float``


.. php:class:: Color

   An RGB colour with alpha, each component from 0 to 255: a final, read-only value.
   :php:attr:`Char::fillColor <Char::$fillColor>`,
   :php:attr:`Char::strokeColor <Char::$strokeColor>`,
   :php:attr:`Bookmark::color <Bookmark::$color>`, :php:meth:`Annotation::color`,
   :php:meth:`Annotation::interiorColor`, :php:meth:`Annotation::fontColor`,
   :php:meth:`FormField::fontColor`, :php:meth:`PageObject::fillColor` and
   :php:meth:`PageObject::strokeColor` return it; create one with ``new`` to pass to
   :php:meth:`Bitmap::fillRect`, :php:class:`ColorScheme`, :php:meth:`Page::render` or
   :php:meth:`Page::renderWithMatrix`.

   PDFium converts other colour spaces, such as CMYK, to RGB.

   .. php:method:: __construct(int $red, int $green, int $blue, int $alpha = 255)

      :param int $red: Red component, from 0 to 255.
      :param int $green: Green component, from 0 to 255.
      :param int $blue: Blue component, from 0 to 255.
      :param int $alpha: Alpha component, from 0 to 255 (255 is opaque).
      :throws \\ValueError: A component is outside 0..255.

   .. php:attr:: red

      ``int``

   .. php:attr:: green

      ``int``

   .. php:attr:: blue

      ``int``

   .. php:attr:: alpha

      ``int``: 255 is opaque, 0 is invisible.


.. php:class:: ColorScheme

   Four :php:class:`Color` values used to recolour paths and text when rendering a page: a final,
   read-only value.

   .. php:method:: __construct(Color $pathFill, Color $pathStroke, Color $textFill, Color $textStroke)

      :param Color $pathFill: Fill colour for paths.
      :param Color $pathStroke: Stroke colour for paths.
      :param Color $textFill: Fill colour for text.
      :param Color $textStroke: Stroke colour for text.
      :throws \\ValueError: A colour has unset or out-of-range components.

   .. php:attr:: pathFill

      :php:class:`Color`

   .. php:attr:: pathStroke

      :php:class:`Color`

   .. php:attr:: textFill

      :php:class:`Color`

   .. php:attr:: textStroke

      :php:class:`Color`


Ini settings
------------

.. list-table::
   :header-rows: 1
   :widths: 25 25 50

   * - Setting
     - Default
     - Meaning
   * - ``pdfium.font_paths``
     - Empty, which means PDFium's own directories.
     - The directories PDFium scans for fonts a PDF does not embed, separated by ``:``. The
       extension reads it once when PHP starts; ``ini_set()`` cannot change it. See :ref:`fonts`.


.. _exceptions:

Exceptions
----------

Every error throws an exception. No method returns ``false`` or raises a warning.

Bad arguments throw PHP's own ``\ValueError`` or ``\TypeError``, and coordinate or matrix overflow
throws ``\ArithmeticError``. Everything else throws one of these:

.. php:exception:: PdfiumException

   Base class for all exceptions below. Extends ``\RuntimeException``.

   Also thrown on its own:

   - when PDFium cannot copy pages, edit pages, write a document, encode a bitmap, flatten a page,
     set the document language, add, delete or change an attachment, or change an annotation or a
     page object;
   - when :php:meth:`Document::nUp` cannot lay out the pages;
   - when :php:meth:`Document::fromImages` cannot set an image bitmap or matrix, insert the image
     object, or generate page content;
   - when a :php:class:`FormField` cannot be read or changed;
   - when :php:meth:`Font::standard` gets a name PDFium does not know;
   - by :php:meth:`TextObject::text` on a detached object or an annotation's object;
   - when PDFium cannot read a page's bounding box for :php:meth:`Page::boundingBox`, or lists
     more trailer ends than it counted for :php:meth:`Document::trailerEnds`;
   - when :php:meth:`Attachment::contents` fails partway through reading a file;
   - by :php:meth:`PageIterator::current` when called past the last page;
   - by a :php:class:`Page`, :php:class:`TextPage`, :php:class:`Annotation`,
     :php:class:`FormField`, an attached :php:class:`Font` or a :php:class:`PageObject` whose page
     was deleted or whose position is unknown after a failed edit;
   - by a page's own :php:class:`PageObject` or its attached :php:class:`Font` once the page is
     clipped, transformed or flattened through the :php:class:`Page` that owns it (or one sharing its
     copy), by :php:meth:`TextPage::textObject` on a :php:class:`TextPage` from that
     :php:class:`Page` (or one sharing its copy), by every :php:class:`TextPage` method once a text
     object or form XObject is removed from its page, and by listing, removing or inserting objects
     on a copy sharing that page;
   - by :php:meth:`Annotation::appendObject`, :php:meth:`Annotation::updateObject` and
     :php:meth:`Annotation::removeObject` when the appearance changed since the annotation's objects
     were read (see :ref:`annotation-objects`);
   - by an :php:class:`Annotation`, and its objects and their fonts, once the annotation is removed
     from its page, and by an object and its fonts after :php:meth:`Annotation::removeObject`;
   - by a :php:class:`ContentMark` once it is removed from its object, or its object is gone;
   - by a stale :php:class:`Attachment`, or one from an annotation that was removed, has no file,
     or whose page was deleted;
   - by :php:meth:`Attachment::index` for an annotation's file.

.. php:exception:: FileException

   Thrown when:

   - the file cannot be read or written;
   - the path is too long;
   - ``open_basedir`` blocks it;
   - a save would have to overwrite a file in place while a document opened with ``lazy: true``
     reads it.

   When opening or saving fails, the extension attaches the PHP warning that says why (for example
   ``No such file or directory``) as the previous exception (``$e->getPrevious()``). It neither
   shows nor logs the warning.

   Through stream wrappers the call behaves like ``@fopen()``: your error handler, if you set one,
   still sees the wrapper's warnings, and PHP shows fatal errors as usual.

   With ``fromFile(lazy: true)``, a read that fails while PDFium opens the document has no previous
   exception.

.. php:exception:: FormatException

   The data is not a PDF, or it is too damaged to read. Also thrown when:

   - a page, its text, a page size (:php:meth:`Document::pageSize`), or an attachment entry
     (:php:meth:`Document::attachment`) cannot be loaded;
   - an entry of a page's annotation list is not an annotation;
   - a page's object list (:php:meth:`Page::objectCount`, :php:meth:`Page::objects`,
     :php:meth:`Page::object`, :php:meth:`Page::removeObject`, :php:meth:`Page::insertObject`,
     :php:meth:`Page::stamp`), a page object (:php:meth:`Page::object`,
     :php:meth:`Page::removeObject`, :php:meth:`FormXObject::object`,
     :php:meth:`Annotation::object`), or a page object's bounds, rotated bounds, matrix or
     rendered pattern (:php:meth:`PageObject::fillPattern`,
     :php:meth:`PageObject::strokePattern`) cannot be read;
   - an :php:class:`ImageObject`'s pixel size, metadata, stream data, filters, ICC profile or
     bitmap cannot be read;
   - a :php:class:`TextObject`'s text, font size, rendered bitmap or font, or a
     :php:class:`Font`'s base name, family name, embedded flag, font data or flags cannot be read;
   - :php:meth:`Font::load` or :php:meth:`Font::loadCidType2` receives data PDFium cannot load as a
     font;
   - :php:meth:`Bitmap::fromPngString`, :php:meth:`Bitmap::fromPngFile`,
     :php:meth:`Bitmap::fromJpegString` or :php:meth:`Bitmap::fromJpegFile` receives invalid data,
     dimensions outside ``Bitmap`` limits, or an empty file (for the file methods);
   - :php:meth:`Document::fromImages` receives an empty, unrecognised, invalid or oversized image
     file;
   - :php:meth:`ImageObject::loadJpegString` or :php:meth:`ImageObject::loadJpegFile` receives a
     JPEG that fails validation or cannot be loaded by PDFium (or, for ``loadJpegFile()``, an empty
     file or one of 2 GiB or more);
   - you save, extract from, merge or lay out with ``nUp()`` a document opened with ``lazy: true``
     whose file could not be read in full, insert pages from or into one, copy a page from one with
     :php:meth:`PageXObject::fromPage`, or call ``trailerEnds()`` or ``isLinearized()`` on one;
   - :php:meth:`Document::findBookmark` meets an outline nested deeper than 100 levels.

.. php:exception:: PasswordException

   A password is needed, or the password is wrong.

.. php:exception:: UnsupportedException

   Thrown when:

   - the document uses encryption PDFium does not support;
   - :php:meth:`Document::extractPages`, :php:meth:`Document::insertPages`,
     :php:meth:`Document::merge`, :php:meth:`Document::nUp` or :php:meth:`PageXObject::fromPage`
     gets an encrypted document without ``removeSecurity: true``;
   - :php:meth:`Page::addAnnotation` gets a type PDFium cannot create;
   - ``fromFile(lazy: true)`` gets a path that goes through a stream wrapper;
   - you edit an object inside a :php:class:`FormXObject`, or its content marks;
   - :php:meth:`Annotation::appendObject`, :php:meth:`Annotation::updateObject` or
     :php:meth:`Annotation::removeObject` is called on an annotation that is not a Stamp or Ink, or
     when its appearance or the appended object holds content PDFium would drop (see
     :ref:`annotation-objects`);
   - you call :php:meth:`PageObject::remove` on an annotation's object;
   - an edited page has content PDFium cannot write back (see :ref:`page-write-back`);
   - you set a colour on a :php:class:`PageObject` that has none.

.. php:exception:: MemoryException

   The operation would go over ``memory_limit``. Thrown instead of PHP's fatal out-of-memory error.
   See :ref:`memory-limit`.

   Also thrown when PDFium cannot create a document, a page, a path, image, text or form object, a
   bitmap wrapper or a clip path, when ``libpng`` fails to allocate its reader or writer, when a
   JPEG decode size overflows, or when the system allocator fails in a :php:class:`FormField` method;
   raising ``memory_limit`` does not help then.

   These throw it that way: :php:meth:`Document::create`, :php:meth:`Document::fromImages`,
   :php:meth:`Document::extractPages`, :php:meth:`Document::merge`,
   :php:meth:`Document::insertPages` when it copies pages within one document,
   :php:meth:`Page::render`, :php:meth:`Page::renderWithMatrix`, :php:meth:`Bitmap::toPng`,
   :php:meth:`Bitmap::savePng`, :php:class:`FormField` methods,
   :php:meth:`PathObject::create`, :php:meth:`PathObject::fromRect`,
   :php:meth:`ImageObject::create`, :php:meth:`ImageObject::setBitmap`,
   :php:meth:`TextObject::create`, :php:meth:`PageXObject::toFormObject`, :php:meth:`Page::stamp`,
   :php:meth:`Page::clip`, :php:meth:`Bitmap::fromPngString`,
   :php:meth:`Bitmap::fromPngFile`, :php:meth:`Bitmap::fromJpegString` and
   :php:meth:`Bitmap::fromJpegFile`.

.. php:exception:: BusyException

   ZTS PHP only. Another thread is using PDFium, and the call did nothing. Retrying is safe, except
   that :php:meth:`Document::fromFile` has already read the file,
   :php:meth:`ImageObject::loadJpegFile` may already have read its stream, and
   :php:meth:`Document::fromImages` may already have read one or more streams. See :ref:`threads`.

   Every :php:class:`Document`, :php:class:`Page`, :php:class:`TextPage`, :php:class:`PageIterator`,
   :php:class:`Attachment`, :php:class:`Annotation`, :php:class:`FormField`, :php:class:`Font`,
   :php:class:`ContentMark`, :php:class:`PageObject` and :php:class:`PageXObject` method can throw
   it, including ``current()`` and ``valid()`` in the middle of a ``foreach``. These methods do not
   throw it:

   - :php:meth:`Document::pages` and :php:meth:`Document::getIterator`;
   - :php:meth:`Page::index`;
   - :php:meth:`PageIterator::key`, :php:meth:`PageIterator::next` and
     :php:meth:`PageIterator::rewind`.

   :php:class:`Bitmap` and the value classes never throw it.

The exception class says what went wrong; ``$e->getCode()`` is always 0.
