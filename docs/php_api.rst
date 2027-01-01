PHP API
=======

.. php:namespace:: Pdfium

All classes and constants live in the ``Pdfium`` namespace. ``pdfium.stub.php`` has the exact
signatures; use the :ref:`alphabetical index <genindex>` to look up any class, method or property
by name.

You cannot create these classes with ``new``, except :php:class:`Rect`, :php:class:`Quad`,
:php:class:`Point` and :php:class:`Color`. Get the others as follows:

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
       :php:meth:`TextPage::textInEach`, :php:meth:`Page::render`, :php:meth:`Page::drawRect`,
       :php:meth:`Page::addAnnotation`, :php:meth:`Annotation::setRect` or a box setter such as
       :php:meth:`Page::setCropBox`.
   * - :php:class:`Quad`
     - Create it with ``new`` and pass it to :php:meth:`Annotation::addQuadPoints` and
       :php:meth:`Annotation::setQuadPoints`.
   * - :php:class:`Point`
     - Returned by :php:meth:`Annotation::vertices`, :php:meth:`Annotation::line`,
       :php:meth:`Annotation::inkStrokes` and :php:meth:`Bitmap::toPage`; create one with ``new``
       to pass to :php:meth:`Annotation::addInkStroke`.
   * - :php:class:`Bitmap`
     - Returned by :php:meth:`Page::render`, :php:meth:`PageImage::bitmap` or
       :php:meth:`PageImage::renderedBitmap`, or decoded with :php:meth:`Bitmap::fromPngString` or
       :php:meth:`Bitmap::fromJpegString`. Draw one with :php:meth:`Page::drawImage` or pass it to
       :php:meth:`Document::fromImages`.
   * - :php:class:`Color`
     - Create it with ``new`` to pass to :php:meth:`Page::render`, :php:meth:`Page::drawText`,
       :php:meth:`Page::drawRect` or :php:meth:`Page::drawLine`,
       or read it from text, bookmarks, annotations and form fields.
   * - :php:class:`PageXObject`
     - Copy a page into a document with :php:meth:`PageXObject::fromPage`, then draw it with
       :php:meth:`Page::stamp`.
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
       :php:class:`FormField`, :php:class:`PageImage` and :php:class:`PageXObject`
     - Not possible.
   * - The value classes: :php:class:`Metadata`, :php:class:`Permissions`, :php:class:`Size`,
       :php:class:`Rect`, :php:class:`Char`, :php:class:`TextRun`, :php:class:`Color`,
       :php:class:`TextMatch`, :php:class:`WebLink`, :php:class:`Bookmark`, :php:class:`Link`,
       :php:class:`Quad`, :php:class:`Destination`, :php:class:`NamedDestination`,
       :php:class:`Action`, :php:class:`JavaScript`, :php:class:`AttachmentMetadata`,
       :php:class:`ImageMetadata`, :php:class:`Font`, :php:class:`Border`,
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

.. php:const:: PNG_SUPPORT

   Whether the extension was built with PNG support, as a bool. See :ref:`without-codecs`.

.. php:const:: JPEG_SUPPORT

   Whether the extension was built with JPEG support, as a bool. See :ref:`without-codecs`.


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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:staticmethod:: create() -> Document

      Returns a new document with no pages, and no metadata beyond what PDFium writes. Add pages
      with :php:meth:`addPage`; :php:meth:`save` and :php:meth:`toString` write it out.

      A document saved with no pages opens again with ``pageCount()`` of ``0``.

      :rtype: Document
      :throws MemoryException: PDFium cannot create a document.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:staticmethod:: fromString(string $bytes, ?string $password = null) -> Document

      Opens a PDF from a string. The document keeps the string in memory without copying it.

      :param string $bytes: The contents of a PDF file.
      :param ?string $password: Password for an encrypted document.
      :rtype: Document
      :throws \\ValueError: The string is empty, or the password contains a NUL byte.
      :throws FormatException: The data is not a PDF or is corrupted.
      :throws PasswordException: A password is needed, or the password is wrong.
      :throws UnsupportedException: The document uses encryption PDFium does not support.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:staticmethod:: fromImages(array $images, float $dpi = 72.0) -> Document

      Returns a new document with one page per entry in ``$images``, in order (array keys are
      ignored). Each entry is a :php:class:`Bitmap` or a path to a JPEG or PNG file read through
      PHP streams, so stream wrappers and ``open_basedir`` apply. Each page is sized in points to
      the image's pixel size × ``72 / $dpi``.

      JPEG files (identified by their ``FF D8`` signature) are embedded as ``/DCTDecode`` without
      re-encoding; PNG files (identified by the PNG signature) are decoded to a bitmap, preserving
      alpha. See :ref:`page-images` for the JPEG header check, pixel ceiling and truncation
      caveat, and :ref:`threads` for lock release during reads and decoding. The returned document
      has no metadata beyond what PDFium writes, as :php:meth:`create` does.

      :param array $images: :php:class:`Bitmap` instances or JPEG/PNG file paths.
      :param float $dpi: Resolution used to convert pixels to points; finite and greater than ``0``.
      :rtype: Document
      :throws \\ValueError: ``$images`` is empty, contains an empty path or a path with a NUL byte,
         or ``$dpi`` is not finite, not greater than ``0``, or produces a page size outside the
         valid 32-bit float range.
      :throws \\TypeError: An element of ``$images`` is not a :php:class:`Bitmap` or ``string``.
      :throws UnsupportedException: A file is a PNG and the extension was built without PNG support.
      :throws FileException: A path cannot be read, is too long, or is outside ``open_basedir``.
      :throws FormatException: A file is empty, not a recognised JPEG or PNG, is corrupted, is a
         JPEG of 2 GiB or more or with a side above 65,500 pixels, or is a PNG outside ``Bitmap``
         dimension limits.
      :throws MemoryException: The input list, a file, or decoding a PNG does not fit under
         ``memory_limit``, or PDFium/``libpng`` runs out of memory creating the document, page,
         image, bitmap wrapper or PNG reader.
      :throws PdfiumException: PDFium cannot set the image bitmap or matrix, insert the image
         object, or generate page content.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. rubric:: Information

   .. php:method:: pageCount() -> int

      Returns the number of pages. Fast: loads no page.

      :rtype: int
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: count() -> int

      Returns the same as :php:meth:`pageCount`, so ``count($doc)`` works.

      :rtype: int
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: pageSize(int $index) -> Size

      Returns the size of the page at ``$index`` in points, as :php:meth:`Page::width` and
      :php:meth:`Page::height` give it, without loading the page. See :php:class:`Size`.

      :param int $index: Page number, starting at 0.
      :rtype: Size
      :throws \\ValueError: The index is out of range.
      :throws FormatException: PDFium cannot read the page's size.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: metadata() -> Metadata

      Returns the document's title, author and so on. See :php:class:`Metadata`.

      :rtype: Metadata
      :throws MemoryException: An entry would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: permissions() -> Permissions

      Returns the permission flags a user without the owner password gets, even when the owner
      password opened the document. The extension reports them and does not enforce them.
      :php:meth:`effectivePermissions` returns the flags for the password used. See
      :php:class:`Permissions`.

      :rtype: Permissions
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: effectivePermissions() -> Permissions

      Returns the permission flags for the password used: everything allowed when the document is
      not encrypted or the owner password opened it, otherwise the same flags as
      :php:meth:`permissions`. See :php:class:`Permissions`.

      :rtype: Permissions
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: version() -> ?int

      Returns the PDF version as 10 × major + minor, for example ``17`` for PDF 1.7. A catalog
      ``/Version`` wins over the file header, even when it is lower, but only as a name of one
      digit, a dot and one digit, such as ``/2.0``. You get ``0`` when neither gives a version, as
      with a ``%PDF-`` header without digits, and ``null`` for a document that was not read from a
      file or string.

      :rtype: ?int
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: hasValidCrossReferenceTable() -> bool

      Returns whether PDFium read the file's cross-reference table as it is. ``false`` means PDFium
      had to rebuild it by scanning the file, which happens with damaged or hand-edited files. A
      document that was not read from a file or string also gives ``false``.

      :rtype: bool
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: isLinearized() -> ?bool

      Returns whether the file is linearised ("fast web view"), judged from the bytes the document
      was opened from. A linearised file whose length changed afterwards, even by one byte added at
      its end, reads as ``false``. Edits since opening do not change the result. You get ``null``
      when PDFium cannot tell, or for a document that was not read from a file or string.

      :rtype: ?bool
      :throws FormatException: The document was opened with ``lazy: true`` and this call could not
         read its file in full. The document can still be saved; see :ref:`large-files`.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: isTagged() -> bool

      Returns whether the document says it is a tagged PDF (its ``/MarkInfo`` has ``/Marked``
      set). Does not check that the document has a usable structure tree. See :ref:`accessibility`.

      :rtype: bool
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: language() -> ?string

      Returns the document's language (its ``/Lang``) as PDFium reads it, for example ``"en-US"``,
      as UTF-8. Returns ``null`` when there is none, it is empty, or PDFium cannot read it as text.
      See :ref:`accessibility`.

      :rtype: ?string
      :throws MemoryException: It would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: permanentId() -> ?string

      Returns the first of the file's two identifiers (its ``/ID``): set when the file was created
      and meant to stay the same in later versions. Returns ``null`` when the file has none or it
      is empty.

      The identifier is raw bytes: use ``bin2hex()`` to show it.

      :rtype: ?string
      :throws MemoryException: The identifier would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: changingId() -> ?string

      Returns the second of the file's two identifiers (its ``/ID``), which changes each time the
      file is saved. Returns ``null`` when the file has none or it is empty.

      The identifier is raw bytes: use ``bin2hex()`` to show it.

      :rtype: ?string
      :throws MemoryException: The identifier would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: namedDestinations() -> array

      Returns the document's named destinations as :php:class:`NamedDestination` values, in the
      order PDFium lists them. Returns an empty array when there are none; see :ref:`navigation`.

      .. code-block:: php

         foreach ($doc->namedDestinations() as $named) {
             echo $named->name, ': ', $named->destination?->pageIndex, "\n";
         }

      :rtype: NamedDestination[]
      :throws MemoryException: The names would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: namedDestination(string $name) -> ?Destination

      Returns where a named destination leads, or ``null`` when there is no such name or its page is
      missing. PDFium does not find every listed name; see :ref:`navigation`.

      :param string $name: The name, as :php:meth:`namedDestinations` lists it.
      :rtype: ?Destination
      :throws \\ValueError: The name contains a NUL byte.
      :throws MemoryException: A non-ASCII name is looked up and a listed name would not fit under
         ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. rubric:: Attachments

   .. php:method:: attachmentCount() -> int

      Returns the number of files embedded in the document.

      :rtype: int
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: attachment(int $index) -> Attachment

      Returns one embedded file.

      :param int $index: Attachment number, starting at 0.
      :rtype: Attachment
      :throws \\ValueError: The index is out of range.
      :throws FormatException: PDFium cannot read the entry.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. rubric:: Signatures

   .. php:method:: signatureCount() -> int

      Returns how many signature fields are at the top of the form's field list, signed or not.

      :rtype: int
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. rubric:: Forms

   .. php:method:: formType() -> FormType

      Returns which kind of form the document has, read from its catalog; see
      :php:class:`FormType`. Like :php:meth:`xfaPackets`, it leaves the document unchanged.

      :rtype: FormType
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: xfaPackets() -> array

      Returns the raw packets in the document's ``/XFA`` entry in PDF order, or an empty array for
      non-XFA documents. See :ref:`forms`.

      :rtype: XfaPacket[]
      :throws MemoryException: The packets would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. rubric:: Pages

   .. php:method:: page(int $index) -> Page

      Loads one page. A page with unwritten edits comes with them; see :ref:`page-copies`.

      :param int $index: Page number, starting at 0.
      :rtype: Page
      :throws \\ValueError: The index is out of range.
      :throws FormatException: PDFium cannot load the page.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: deletePage(int $index) -> void

      Removes a page from this document. Deleting the only page leaves a document with no pages,
      which :php:meth:`save` and :php:meth:`toString` can write.

      Deleting inside ``foreach`` can make the loop skip a page; see :ref:`page-editing`.

      :param int $index: Page number, starting at 0.
      :throws \\ValueError: The index is out of range.
      :throws PdfiumException: PDFium did not remove the page; held pages may then throw, see
         :ref:`failed edits <failed-edits>`.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: save(string $path, bool $removeSecurity = false, bool $incremental = false, ?int $version = null, bool $subsetFonts = false) -> void

      Writes the document to a file, as :php:meth:`toString` would return it, replacing the file if
      it exists. The output can be larger than ``memory_limit``; see :ref:`large-files`. Stream
      wrappers and ``open_basedir`` work here.

      If writing a new file fails, the extension deletes the half-written file. It replaces an
      existing file by renaming a complete copy over it where possible; see :ref:`pdfium-defaults`.

      :param string $path: File to write.
      :param bool $removeSecurity: Same as :php:meth:`toString`.
      :param bool $incremental: Same as :php:meth:`toString`; see :ref:`pdfium-defaults`.
      :param ?int $version: Same as :php:meth:`toString`; see :ref:`pdfium-defaults`.
      :param bool $subsetFonts: Same as :php:meth:`toString`; see :ref:`font-subsetting`.
      :throws \\ValueError: The path is empty or contains a NUL byte, or ``$version`` does not fit
         a 32-bit integer.
      :throws FileException: The file cannot be written, it could only be overwritten in place
         while a document opened with ``lazy: true`` reads it, or a large output can neither go to
         a temporary file nor fit under ``memory_limit``; see :ref:`large-files`.
      :throws FormatException: The document was opened with ``lazy: true`` and its file could not
         be read in full; see :ref:`large-files`.
      :throws UnsupportedException: An edited page holds :ref:`refused content <page-write-back>`.
      :throws PdfiumException: PDFium cannot write the document or an edited page.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.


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
   :php:exc:`PdfiumException`; see :ref:`page-editing`. Only one of several ``Page`` objects for a
   page can edit it with :php:meth:`drawText`, :php:meth:`drawImage`, :php:meth:`drawRect`,
   :php:meth:`drawLine`, :php:meth:`stamp` or :php:meth:`flatten`; see
   :ref:`page-copies`.

   .. php:method:: index() -> int

      Returns the page's position in its document, starting at 0.

      :rtype: int
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.

   .. php:method:: width() -> float

      Returns the width of the area where the media box and crop box overlap, in points (1/72
      inch), after rotation. For example, ``595.28`` for A4.

      :rtype: float
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: height() -> float

      Returns the height of the area where the media box and crop box overlap, in points, after
      rotation. For example, ``841.89`` for A4.

      :rtype: float
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: rotation() -> int

      Returns the rotation in degrees: ``0``, ``90``, ``180`` or ``270``. Unlike the box getters,
      it includes a rotation the page takes from its page tree; see :ref:`page-editing`.

      :rtype: int
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: setRotation(int $degrees) -> void

      Sets the rotation, clockwise and absolute: it replaces the current rotation rather than
      adding to it. :php:meth:`width` and :php:meth:`height` follow, also on every other
      :php:class:`Page` object at the same index.

      :param int $degrees: ``0``, ``90``, ``180`` or ``270``.
      :throws \\ValueError: ``$degrees`` is another value.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: boundingBox() -> Rect

      Returns the area a viewer shows, in points: where the media box and crop box overlap, before
      rotation, or a rectangle of zeros when they do not overlap. Unlike the box getters, it
      includes boxes inherited from the page tree; see :ref:`page-editing`. It is not the extent of
      the page's content.

      :rtype: Rect
      :throws PdfiumException: PDFium cannot read the box, or the page was deleted or its position
         is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: text() -> string

      Returns all text on the page as UTF-8, with ``\r\n`` between lines, or ``""`` if the page
      has no text. See :ref:`text-positions` for hyphenated words and characters without Unicode.

      To also search the text or read positions, call :php:meth:`textPage` instead: it reads the
      text only once.

      :rtype: string
      :throws FormatException: PDFium cannot read the page's text.
      :throws MemoryException: The text would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: render(?float $dpi = null, ?Rect $region = null, bool $transparent = false, bool $annotations = true, bool $grayscale = false, int $rotation = 0, ?Color $background = null, RenderTarget $target = RenderTarget::Screen, ?bool $forms = null, ?BitmapFormat $format = null, ?int $maxWidth = null, ?int $maxHeight = null) -> Bitmap

      Renders the page to a bitmap. See :ref:`rendering`.

      :param ?float $dpi: Resolution, finite, greater than ``0`` and at most ``2400``. ``null``
         means 150, or whatever fits ``$maxWidth`` and ``$maxHeight`` when one of them is given.
      :param ?Rect $region: Render only this area, in points, as for
         :ref:`text positions <text-positions>`.
      :param bool $transparent: Render on transparent black instead of white. Ignored for the
         background colour when ``$background`` is given; with an opaque ``$format`` it still throws
         ``\ValueError`` (see :ref:`rendering`).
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
      :param RenderTarget $target: Target output: ``RenderTarget::Screen`` or
         ``RenderTarget::Print`` (passes ``FPDF_PRINTING`` to PDFium).
      :param ?bool $forms: Draw form widgets; ``null`` follows ``$annotations``. Passing ``true``
         sets up form support and can generate or replace appearance streams stored in the document
         (including missing non-widget streams even when ``$annotations`` is ``false``).
      :param ?BitmapFormat $format: Explicit pixel layout (``Gray``, ``Bgr``, ``Bgrx`` or
         ``Bgra``). ``null`` chooses ``Bgra`` when ``$background`` has alpha below ``255`` or
         ``$transparent`` is ``true`` without ``$background``, ``Gray`` when ``$grayscale`` is
         ``true`` on an opaque background, or ``Bgrx`` otherwise. With ``$transparent``, only
         ``Bgra`` is allowed.
      :param ?int $maxWidth: Scale the image to be at most this many pixels wide, from ``1`` to
         ``65500``; see :ref:`rendering`.
      :param ?int $maxHeight: Scale the image to be at most this many pixels high, from ``1`` to
         ``65500``.
      :rtype: Bitmap
      :throws \\ValueError: The DPI is at or below ``0``, above ``2400``, not finite, or given
         together with ``$maxWidth`` or ``$maxHeight``, one of those two is outside ``1..65500``,
         ``$rotation`` is not ``0``, ``90``, ``180`` or ``270``, ``$background`` has a component
         unset or outside ``0..255``, a limit in :ref:`rendering` is exceeded, ``$region`` has no
         width or height, does not overlap the page, or has a side unset or one its constructor
         refuses, or ``$format`` is opaque with ``$transparent``.
      :throws MemoryException: The render would not fit under ``memory_limit`` (the check counts
         about 7 bytes per pixel in ``Bgrx``, 8 in ``Bgra``, 6 in ``Bgr`` and 5 in ``Gray``), or
         PDFium cannot allocate or fill the bitmap wrapper.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed
         edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. rubric:: Navigation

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. rubric:: Annotations

   .. php:method:: annotationCount() -> int

      Returns the number of annotations on the page, of every type, including form fields (Widget
      annotations).

      :rtype: int
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: annotation(int $index) -> Annotation

      Returns one annotation, as a new object.

      :param int $index: Annotation number, starting at 0.
      :rtype: Annotation
      :throws \\ValueError: The index is out of range.
      :throws FormatException: The entry is not an annotation, in a damaged list.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: addAnnotation(string $type, Rect $rect) -> Annotation

      Adds an annotation at the end of the page's list, in place; :php:meth:`Document::save` or
      :php:meth:`Document::toString` writes it out.

      The new annotation has no colour, contents or appearance yet, and its flags are 0. Add
      :php:const:`FLAG_PRINT <Annotation::FLAG_PRINT>` for viewers to print it.

      PDFium creates ``"Text"``, ``"Link"``, ``"FreeText"``, ``"Square"``, ``"Circle"``,
      ``"Highlight"``, ``"Underline"``, ``"Squiggly"``, ``"StrikeOut"``, ``"Stamp"``, ``"Ink"``,
      ``"Popup"`` and ``"FileAttachment"`` annotations. A newly added ``"Stamp"`` gets no generated
      appearance and renders blank; use :php:meth:`Page::stamp` with
      :php:meth:`PageXObject::fromPage` to stamp visible content.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: removeAnnotation(int $index) -> void

      Removes an annotation from the page, in place. Later annotations shift down by one index;
      existing :php:class:`Annotation` (and Widget :php:class:`FormField`) objects for the removed
      entry throw afterwards, while other objects stay usable. To remove several by index, work
      from the highest down. See :ref:`annotations`.

      :param int $index: Annotation number, starting at 0.
      :throws \\ValueError: The index is out of range.
      :throws PdfiumException: PDFium cannot remove the annotation, or the page was deleted or its
         position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. rubric:: Content

   .. php:method:: stamp(PageXObject $xObject, float $x = 0.0, float $y = 0.0, float $scale = 1.0, float $rotation = 0.0, bool $under = false) -> void

      Draws a copied page over the page's content, or below it. Positions its origin at
      ``($x, $y)`` in unrotated page points, scales uniformly by ``$scale``, and rotates clockwise
      by ``$rotation`` degrees. See :ref:`stamping`.

      :param PageXObject $xObject: The page to draw, copied into this page's document.
      :param float $x: Horizontal position of the stamp origin, in unrotated page points.
      :param float $y: Vertical position of the stamp origin, in unrotated page points.
      :param float $scale: Uniform scale factor; finite and greater than ``0``.
      :param float $rotation: Clockwise rotation in degrees; finite.
      :param bool $under: Draw it below the existing content.
      :throws \\ValueError: ``$xObject`` belongs to another document, ``$x``, ``$y`` or
         ``$rotation`` is not finite or does not fit in a 32-bit float, or ``$scale`` is not
         finite, not greater than ``0``, does not fit in a 32-bit float, or rounds to ``0`` as one.
      :throws FormatException: PDFium cannot read the page's object list.
      :throws MemoryException: PDFium cannot allocate the form object.
      :throws PdfiumException: The page was deleted, its position is unknown after a failed edit,
         it was flattened through another ``Page`` sharing its copy, another ``Page`` refuses the
         edit (see :ref:`page-copies`), or PDFium cannot insert the stamped page.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: drawRect(Rect $rect, ?Color $fill = null, ?Color $stroke = null, float $strokeWidth = 1.0, bool $under = false) -> void

      Draws a rectangle over the page's content, or below it. A rectangle of zero width or height is
      accepted. It does not remove what it covers; see :ref:`page-write-back`.

      :param Rect $rect: The rectangle, in unrotated page points.
      :param ?Color $fill: Inside colour, or ``null`` for no fill.
      :param ?Color $stroke: Outline colour, or ``null`` for no outline.
      :param float $strokeWidth: Outline width in points; finite and greater than ``0``.
      :param bool $under: Draw it below the existing content.
      :throws \\ValueError: ``$fill`` and ``$stroke`` are both ``null``; a side of ``$rect`` is
         unset, not finite or out of order; a side, the width or the height does not fit in a 32-bit
         float; ``$strokeWidth`` is not finite, not greater than ``0``, does not fit in a 32-bit
         float, or rounds to ``0`` as one; or a colour has unset or out-of-range components.
      :throws FormatException: The page's object list cannot be read.
      :throws MemoryException: PDFium cannot allocate the path object.
      :throws PdfiumException: The page was deleted, its position is unknown after a failed edit,
         it was flattened through another ``Page``, another ``Page`` holds edits or wrote it back
         (see :ref:`page-copies`), or PDFium cannot draw the rectangle.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: drawLine(float $x1, float $y1, float $x2, float $y2, ?Color $color = null, float $width = 1.0, bool $under = false) -> void

      Draws a straight line from ``($x1, $y1)`` to ``($x2, $y2)`` over the page's content, or
      below it. It does not remove what it covers; see :ref:`page-write-back`.

      :param float $x1: Horizontal position of the start, in unrotated page points.
      :param float $y1: Vertical position of the start, in unrotated page points.
      :param float $x2: Horizontal position of the end, in unrotated page points.
      :param float $y2: Vertical position of the end, in unrotated page points.
      :param ?Color $color: Line colour, or ``null`` for black.
      :param float $width: Line width in points; finite and greater than ``0``.
      :param bool $under: Draw it below the existing content.
      :throws \\ValueError: A coordinate is not finite or does not fit in a 32-bit float; ``$width``
         is not finite, not greater than ``0``, does not fit in a 32-bit float, or rounds to ``0``
         as one; or ``$color`` has unset or out-of-range components.
      :throws FormatException: The page's object list cannot be read.
      :throws MemoryException: PDFium cannot allocate the path object.
      :throws PdfiumException: The page was deleted, its position is unknown after a failed edit,
         it was flattened through another ``Page``, another ``Page`` holds edits or wrote it back
         (see :ref:`page-copies`), or PDFium cannot draw the line.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: drawImage(Bitmap|string $image, float $x, float $y, ?float $width = null, ?float $height = null, float $rotation = 0.0, bool $under = false) -> void

      Draws an image over the page's content, or below it. ``$image`` is a :php:class:`Bitmap` or
      a path to a JPEG or PNG file read through PHP streams, so stream wrappers and
      ``open_basedir`` apply. The image's bottom left corner goes to ``($x, $y)``. JPEG files are
      embedded without re-encoding; see :ref:`page-write-back`.

      .. list-table::
         :header-rows: 1
         :widths: 35 65

         * - ``$width`` and ``$height``
           - Size on the page
         * - both ``null``
           - One image pixel is one point.
         * - one given
           - The other keeps the image's pixel ratio.
         * - both given
           - The image is stretched to fit.

      .. code-block:: php

         $page->drawImage('/tmp/signature.png', 72, 72, width: 150);

      :param Bitmap|string $image: A bitmap, or the path of a JPEG or PNG file.
      :param float $x: Horizontal position of the bottom left corner, in unrotated page points.
      :param float $y: Vertical position of the bottom left corner, in unrotated page points.
      :param ?float $width: Width in points; finite and greater than ``0``.
      :param ?float $height: Height in points; finite and greater than ``0``.
      :param float $rotation: Clockwise rotation about ``($x, $y)`` in degrees; finite.
      :param bool $under: Draw it below the existing content.
      :throws \\ValueError: ``$image`` is an empty path or contains a NUL byte; ``$x``, ``$y`` or
         ``$rotation`` is not finite or does not fit in a 32-bit float; or ``$width``, ``$height``
         or the side worked out from the pixel ratio is not finite, not greater than ``0``, does not
         fit in a 32-bit float, or rounds to ``0`` as one.
      :throws UnsupportedException: The file is a PNG and the extension was built without PNG
         support.
      :throws FileException: The file cannot be read, its path is too long, or it is outside
         ``open_basedir``.
      :throws FormatException: The file is empty, not a recognised JPEG or PNG, is corrupted, is a
         JPEG of 2 GiB or more or with a side above 65,500 pixels, or is a PNG outside ``Bitmap``
         limits; or the page's object list cannot be read.
      :throws MemoryException: The file or decoding a PNG does not fit under ``memory_limit``, or
         PDFium or ``libpng`` runs out of memory.
      :throws PdfiumException: The page was deleted, its position is unknown after a failed edit,
         it was flattened through another ``Page``, another ``Page`` holds edits or wrote it back
         (see :ref:`page-copies`), or PDFium cannot draw the image.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: drawText(string $text, float $x, float $y, float $size = 12.0, ?Color $color = null, string $font = 'Helvetica', ?string $fontFile = null, float $rotation = 0.0, bool $invisible = false, bool $under = false) -> void

      Draws ``$text`` at ``($x, $y)`` in unrotated page points (y upwards), over the page's content,
      or below it. Uses a standard font named by ``$font`` when ``$fontFile`` is ``null``, or embeds
      the TrueType/OpenType font at ``$fontFile`` (read through PHP streams) as a CID font for
      Unicode text. Loaded fonts are cached on the document. See :ref:`writing-text` for missing
      characters, rotated pages and text under a page, and :ref:`page-write-back` for save limits.

      :param string $text: Text to draw, as UTF-8.
      :param float $x: Horizontal position in unrotated page points.
      :param float $y: Vertical position in unrotated page points.
      :param float $size: Font size in points; finite and greater than ``0``.
      :param ?Color $color: Text fill colour; defaults to black.
      :param string $font: Standard PDF font name (ignored when ``$fontFile`` is set).
      :param ?string $fontFile: Path or stream URL to a TrueType or OpenType font file.
      :param float $rotation: Clockwise rotation in degrees; finite.
      :param bool $invisible: ``true`` draws invisible text (for searchable OCR layers on scans).
      :param bool $under: Draw it below the existing content.
      :throws \\ValueError: ``$text`` is empty, ``$fontFile`` is an empty path, ``$font`` is empty
         when ``$fontFile`` is ``null``, ``$text`` is not valid UTF-8, a string contains a NUL byte,
         a coordinate or ``$rotation`` is not finite or does not fit in a 32-bit float, ``$size``
         is not finite, not greater than ``0``, does not fit in a 32-bit float, or rounds to ``0``
         as one, or ``$color`` has unset or out-of-range components.
      :throws FileException: ``$fontFile`` cannot be read, is too long, or is outside
         ``open_basedir``.
      :throws FormatException: The font file at ``$fontFile`` is empty, 4 GiB or more, or cannot be
         loaded, or the page's object list cannot be read.
      :throws MemoryException: ``$text`` or ``$fontFile`` would not fit under ``memory_limit``, or
         PDFium cannot allocate the text object.
      :throws PdfiumException: The page was deleted, its position is unknown, another ``Page``
         refuses the edit, the standard font is unknown, or PDFium cannot draw the text.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: measureText(string $text, float $size = 12.0, string $font = 'Helvetica', ?string $fontFile = null) -> float

      Returns the width of ``$text`` in points at ``$size`` using ``$font`` (or the
      TrueType/OpenType font at ``$fontFile``, read through PHP streams). Shares the document's
      font cache with :php:meth:`drawText` and does not mark the page dirty. Returns ``0.0`` for an
      empty string; missing characters add ``0.0`` (or their fallback width in standard fonts). See
      :ref:`writing-text`.

      :param string $text: Text to measure, as UTF-8.
      :param float $size: Font size in points; finite and greater than ``0``.
      :param string $font: Standard PDF font name (ignored when ``$fontFile`` is set).
      :param ?string $fontFile: Path or stream URL to a TrueType or OpenType font file.
      :rtype: float
      :throws \\ValueError: ``$fontFile`` is an empty path, ``$font`` is empty when ``$fontFile`` is
         ``null``, ``$text`` is not valid UTF-8, a string contains a NUL byte, or ``$size`` is not
         finite, not greater than ``0``, does not fit in a 32-bit float, or rounds to ``0`` as
         one.
      :throws FileException: ``$fontFile`` cannot be read, is too long, or is outside
         ``open_basedir``.
      :throws FormatException: The font file at ``$fontFile`` is empty, 4 GiB or more, or cannot be
         loaded.
      :throws MemoryException: ``$fontFile`` would not fit under ``memory_limit``.
      :throws \\ArithmeticError: The summed width is not finite.
      :throws PdfiumException: The page was deleted, its position is unknown, or the standard font
         is unknown.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: images() -> array

      Returns every image object on the page, including images inside form XObjects (up to 100
      levels deep), in drawing order. See :ref:`page-images`.

      :rtype: PageImage[]
      :throws MemoryException: The list would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, its position is unknown, or it was flattened
         through another ``Page`` sharing its copy (see :ref:`page-copies`).
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: fonts() -> array

      Returns the fonts that text on the page uses, including text inside form XObjects (up to 100
      levels deep), in the order text first uses them. See :ref:`fonts`.

      .. code-block:: php

         foreach ($page->fonts() as $font) {
             echo $font->baseName, $font->embedded ? '' : ' (substituted)', "\n";
         }

      :rtype: Font[]
      :throws MemoryException: The list would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, its position is unknown, or it was flattened
         through another ``Page`` sharing its copy (see :ref:`page-copies`).
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.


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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.


Page images, fonts and stamps
-----------------------------

.. php:class:: ColorSpace

   An enum of image colour space families, matching PDFium's ``FPDF_COLORSPACE_*`` constants, with
   the cases ``Unknown``, ``DeviceGray``, ``DeviceRgb``, ``DeviceCmyk``, ``CalGray``, ``CalRgb``,
   ``Lab``, ``IccBased``, ``Separation``, ``DeviceN``, ``Indexed`` and ``Pattern``. A colour space
   PDFium reports that is not in this list comes back as ``Unknown``.


.. php:class:: ImageMetadata

   Image metadata returned by :php:meth:`PageImage::metadata`: a final, read-only value.

   .. php:attr:: width

      ``int``: width in pixels.

   .. php:attr:: height

      ``int``: height in pixels.

   .. php:attr:: horizontalDpi

      ``float``: horizontal DPI calculated from the image's own matrix; ``0.0`` if not finite.

   .. php:attr:: verticalDpi

      ``float``: vertical DPI calculated from the image's own matrix; ``0.0`` if not finite.

   .. php:attr:: bitsPerPixel

      ``?int``: bits per pixel, or ``null`` when unavailable.

   .. php:attr:: colorSpace

      :php:class:`ColorSpace`: colour space family, or ``ColorSpace::Unknown`` when unavailable.


.. php:class:: Font

   A font that text on a page uses, from :php:meth:`Page::fonts`: a final, read-only value. See
   :ref:`fonts`.

   .. php:attr:: baseName

      ``string``: the font's name, usually its PostScript name, with any subset prefix; empty when
      PDFium gives none.

   .. php:attr:: familyName

      ``string``: the family of the typeface PDFium draws with, which for a font that is not
      embedded is the substitute's; empty when PDFium gives none.

   .. php:attr:: embedded

      ``bool``: whether the document carries the font. ``true`` for a Type 3 font.

   .. php:attr:: weight

      ``?int``: 400 is normal and 700 bold; ``0`` when PDFium does not know the weight, ``null``
      when it cannot tell.

   .. php:attr:: flags

      ``?int``: the font descriptor flags from the PDF specification (ISO 32000-1, 9.8.2); ``null``
      when PDFium cannot tell.


.. php:class:: PageImage

   A read-only handle to an embedded image on a page, from :php:meth:`Page::images`. Keeps its page
   and document alive. Stays usable after :php:meth:`Page::drawText`, :php:meth:`Page::drawImage`,
   :php:meth:`Page::drawRect`, :php:meth:`Page::drawLine` and :php:meth:`Page::stamp`, and throws
   :php:exc:`PdfiumException` once its page is deleted or flattened. See :ref:`page-images`.

   .. php:method:: bounds() -> Rect

      Returns the image's bounding box in unrotated page points (with parent form XObject
      transforms applied).

      :rtype: Rect
      :throws PdfiumException: The page was deleted, its position is unknown, or it was flattened.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: pixelWidth() -> int

      Returns the image's width in pixels.

      :rtype: int
      :throws FormatException: PDFium cannot read the image's pixel size.
      :throws PdfiumException: The page was deleted, its position is unknown, or it was flattened.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: pixelHeight() -> int

      Returns the image's height in pixels.

      :rtype: int
      :throws FormatException: PDFium cannot read the image's pixel size.
      :throws PdfiumException: The page was deleted, its position is unknown, or it was flattened.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: metadata() -> ImageMetadata

      Returns the image's pixel dimensions, DPI, bits per pixel and colour space.

      :rtype: ImageMetadata
      :throws FormatException: PDFium cannot read the image's metadata.
      :throws PdfiumException: The page was deleted, its position is unknown, or it was flattened.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: filters() -> array

      Returns the PDF filter names applied to the image stream, in order; empty when unfiltered.

      :rtype: string[]
      :throws FormatException: PDFium cannot read a filter name.
      :throws MemoryException: The list would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, its position is unknown, or it was flattened.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: rawData() -> ?string

      Returns the raw encoded image stream bytes as stored in the PDF, without applying filters;
      ``null`` when missing or empty.

      :rtype: ?string
      :throws FormatException: PDFium cannot read the raw image data.
      :throws MemoryException: The data would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, its position is unknown, or it was flattened.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: bitmap() -> ?Bitmap

      Returns a :php:class:`Bitmap` rasterisation of the image at its native pixel size, or
      ``null`` when unavailable. Ignores ``/SMask``, ``/Mask`` and ``/ImageMask`` fill colour; use
      :php:meth:`renderedBitmap` to apply them.

      :rtype: ?Bitmap
      :throws FormatException: PDFium returns an unreadable bitmap.
      :throws MemoryException: The bitmap would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, its position is unknown, or it was flattened.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: renderedBitmap() -> ?Bitmap

      Returns a :php:class:`Bitmap` in ``BitmapFormat::Bgra`` with the image's mask (``/SMask``,
      ``/Mask``, ``/ImageMask`` fill colour) and its own transform matrix applied (in form space
      inside a form XObject), sized in transformed points, or ``null`` when unavailable or its
      matrix is degenerate.

      :rtype: ?Bitmap
      :throws FormatException: PDFium returns an unreadable bitmap.
      :throws MemoryException: The bitmap would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, its position is unknown, or it was flattened.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.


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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.


Text
----

.. php:class:: TextPage

   A page's text as PDFium read it once, returned by :php:meth:`Page::textPage`. It keeps its page
   and document alive. Its methods never throw :php:exc:`FormatException`, because the text is
   already read.

   Once :php:meth:`Document::deletePage` removes its page, or a failed edit leaves the page's
   position unknown, every method throws :php:exc:`PdfiumException` with the same message as the
   :php:class:`Page`'s methods. See :ref:`text-positions`.

   .. php:method:: text() -> string

      Returns the same as :php:meth:`Page::text`, without reading the text again.

      :rtype: string
      :throws MemoryException: The text would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: charCount() -> int

      Returns the number of characters: the size of :php:meth:`chars`.

      :rtype: int
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: chars(int $start = 0, ?int $length = null) -> array

      Returns the characters of :php:meth:`text`, in the same order, with their position and font.
      See :ref:`text-positions`.

      Without arguments it returns all of them, and the array index is the character index that
      :php:meth:`runs`, :php:meth:`search` and :php:meth:`webLinks` use.

      With arguments it builds only the characters asked for, which costs far less on a long page.

      .. code-block:: php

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: runs() -> array

      Returns the text in runs: neighbouring characters drawn alike on one line, such as a
      one-line heading or an amount in a table. See :ref:`text-positions` for where a run ends.

      .. code-block:: php

         foreach ($page->textPage()->runs() as $run) {
             echo $run->text, ' at ', $run->x, ',', $run->y, "\n";
         }

      :rtype: TextRun[]
      :throws MemoryException: The runs would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :param bool $wholeWord: Only match whole words: a match that starts or ends with a letter,
         combining mark or digit of any alphabet must not have another one right before or after
         it. The characters of scripts written without spaces between words, such as Chinese,
         Japanese and Thai, do not count as letters, so there every match is a whole word.
      :param bool $overlapping: Look for the next match from the second character of the last one,
         so ``aa`` matches twice in ``aaa``.
      :rtype: TextMatch[]
      :throws \\ValueError: The needle is empty, is not valid UTF-8 or contains a NUL byte.
      :throws MemoryException: The matches would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: webLinks() -> array

      Returns the URLs and email addresses written in the page's text. PDFium finds them by their
      shape: ``http://``, ``https://`` and ``www.`` addresses, and email addresses, which come back
      as ``mailto:`` URLs.

      It skips link annotations, the clickable areas a PDF can define; call :php:meth:`Page::links`
      for those.

      :rtype: WebLink[]
      :throws MemoryException: The links would not fit under ``memory_limit``.
      :throws PdfiumException: The page was deleted, or its position is unknown after a failed edit.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.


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

      ``float``: in points, before any scaling by the page content. See :ref:`text-positions`.

   .. php:attr:: fontName

      ``?string``: for example ``Helvetica`` or ``ABCDEF+Arial-BoldMT``.

   .. php:attr:: fontWeight

      ``?int``: from 100 to 900, 400 being normal and 700 bold; ``null`` when the font does not say.

   .. php:attr:: fontFlags

      ``int``: the font descriptor flags from the PDF specification (ISO 32000-1, 9.8.2); ``0`` when
      unknown. For example:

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
      rounded to four decimal places. See :ref:`text-positions` for slanted text.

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

   Adjacent characters with the same colour share one :php:class:`Color` object, so ``===`` on two
   of them depends on where the characters are. Compare them with ``==``.


.. php:class:: TextRun

   One run from :php:meth:`TextPage::runs`: a final, read-only value.

   .. php:attr:: text

      ``string``: the run as UTF-8, without control characters or characters PDFium cannot map to
      Unicode.

   .. php:attr:: index

      ``int``: the index in :php:meth:`TextPage::chars` of the first character.

   .. php:attr:: length

      ``int``: how many characters it covers, counted as in :php:meth:`TextPage::chars`. See
      :ref:`text-positions`.

   .. php:attr:: box

      :php:class:`Rect`: the bounds of the ink of all its glyphs.

   .. php:attr:: looseBox

      :php:class:`Rect`: the bounds of the whole cells of all its glyphs. Use this one to highlight
      the run.

   .. php:attr:: x

      ``float``: the x of the first glyph's origin, in points.

   .. php:attr:: y

      ``float``: the y of the baseline at the first glyph, in points.

   .. php:attr:: fontSize

      ``float``: see :php:attr:`Char::fontSize <Char::$fontSize>`. Use :php:attr:`renderedSize` to
      compare sizes across a page.

   .. php:attr:: renderedSize

      ``float``: the font size as drawn, in points, after any scaling by the page content. Use this
      one to tell a heading from body text. Rounded to four decimal places; ``0.0`` when the text is
      flattened to nothing.

   .. php:attr:: fontName

      ``?string``: see :php:attr:`Char::fontName <Char::$fontName>`.

   .. php:attr:: fontWeight

      ``?int``: see :php:attr:`Char::fontWeight <Char::$fontWeight>`.

   .. php:attr:: fontFlags

      ``int``: see :php:attr:`Char::fontFlags <Char::$fontFlags>`.

   .. php:attr:: fillColor

      ``?Color``: see :php:attr:`Char::fillColor <Char::$fillColor>`. Compare two with ``==``.

   .. php:attr:: angle

      ``float``: see :php:attr:`Char::angle <Char::$angle>`.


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

   One entry of the outline from :php:meth:`Document::bookmarks`: a final, read-only value.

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

   One link annotation from :php:meth:`Page::links` or :php:meth:`Annotation::link`: a final,
   read-only value.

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

   Where a bookmark, link, action or named destination leads in this document: a final, read-only
   value.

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


.. php:class:: NamedDestination

   One entry from :php:meth:`Document::namedDestinations`: a final, read-only value.

   .. php:attr:: name

      ``string``: the name.

   .. php:attr:: destination

      ``?Destination``: where the name leads; ``null`` when its page is missing.


.. php:class:: Action

   What a bookmark or link does: a final, read-only value.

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
   :php:meth:`Page::annotation`, :php:meth:`Page::addAnnotation` or :php:meth:`linkedAnnotation`.
   It keeps its page and document alive.

   Two objects for the same annotation see each other's changes. They are not ``==``; compare
   :php:meth:`index` instead.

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


   .. php:method:: index() -> int

      Returns the annotation's current position on its page, starting at 0. For an annotation that
      a damaged page lists twice, returns the first; see :ref:`annotations`.

      :rtype: int
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: rect() -> ?Rect

      Returns where the annotation is on the page, in points, with left below right and bottom
      below top. PDFium gives 0, 0, 0, 0 for an annotation without a rectangle. Returns ``null``
      when PDFium cannot read one.

      :rtype: ?Rect
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: flags() -> int

      Returns the annotation flags, a combination of the ``FLAG_*`` constants, from 0 to
      4294967295.

      :rtype: int
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: setFlags(int $flags) -> void

      Replaces the annotation flags.

      .. code-block:: php

         $a->setFlags($a->flags() | Pdfium\Annotation::FLAG_HIDDEN);

      :param int $flags: A combination of the ``FLAG_*`` constants; other bits are written as given.
      :throws \\ValueError: ``$flags`` is outside 0 to 4294967295.
      :throws PdfiumException: The annotation was removed from its page, or PDFium refuses the
         flags.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: interiorColor() -> ?Color

      Returns the interior colour (``/IC``), read as :php:meth:`color` reads ``/C``: with ``/CA``
      as alpha, yellow for a Highlight and black for other types when there is no ``/IC``, and
      ``null`` while the annotation has a normal appearance stream.

      :rtype: ?Color
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: fontColor() -> ?Color

      Returns the font colour of a FreeText or Widget annotation with alpha 255, or ``null`` when
      there is none. See :ref:`annotations`.

      :rtype: ?Color
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: setFontColor(int $red, int $green, int $blue) -> void

      Sets the font colour of a FreeText annotation in its default appearance (``/DA``) and removes
      any existing appearance stream (``/AP``). See :ref:`annotations`.

      :param int $red: From 0 to 255.
      :param int $green: From 0 to 255.
      :param int $blue: From 0 to 255.
      :throws \\ValueError: A component is outside 0 to 255.
      :throws PdfiumException: The annotation was removed from its page, or PDFium refuses the font
         colour (such as on a non-FreeText annotation).
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: border() -> ?Border

      Returns the border (``/Border``), or ``null`` when the annotation has none, or one with fewer
      than three numbers.

      :rtype: ?Border
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: quadPoints() -> array

      Returns the quad points of a Highlight, Underline, Squiggly, StrikeOut or Link annotation:
      the areas it covers. Returns an empty array when the annotation has none.

      :rtype: Quad[]
      :throws PdfiumException: The annotation was removed from its page.
      :throws MemoryException: The list would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: vertices() -> array

      Returns the vertices (``/Vertices``) of a Polygon or PolyLine annotation; empty for other
      types.

      :rtype: Point[]
      :throws PdfiumException: The annotation was removed from its page.
      :throws MemoryException: The list would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: line() -> ?array

      Returns the start and end points (``/L``) of a Line annotation, in that order; ``null`` for
      other types and for a Line without a valid ``/L``.

      :rtype: ?Point[]
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: inkStrokes() -> array

      Returns the strokes (``/InkList``) of an Ink annotation, one list of :php:class:`Point` per
      stroke; empty for other types.

      :rtype: Point[][]
      :throws PdfiumException: The annotation was removed from its page.
      :throws MemoryException: The strokes would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: removeInkStrokes() -> void

      Removes every stroke of an Ink annotation. An appearance stream stays, and
      :php:meth:`Page::render` keeps drawing the old strokes until you call
      :php:meth:`clearAppearance`.

      :throws PdfiumException: The annotation was removed from its page, or it is not an Ink
         annotation.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: hasKey(string $key) -> bool

      Returns whether the annotation's dictionary has the key.

      :param string $key: A PDF key without the slash, such as ``"Contents"``, ``"T"`` (the author),
         ``"M"`` (the modification date), ``"Subj"``, ``"NM"`` or ``"CreationDate"``.
      :rtype: bool
      :throws \\ValueError: ``$key`` is empty or contains a NUL byte.
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: stringValue(string $key) -> ?string

      Returns the key's string or name value as UTF-8; ``null`` when the key is missing, the value
      is empty, or it is of another type, such as a number.

      :param string $key: A PDF key without the slash, as for :php:meth:`hasKey`.
      :rtype: ?string
      :throws \\ValueError: ``$key`` is empty or contains a NUL byte.
      :throws PdfiumException: The annotation was removed from its page.
      :throws MemoryException: The value would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: numberValue(string $key) -> ?float

      Returns the key's number value; ``null`` when the key is missing or not a number.

      :param string $key: A PDF key without the slash, as for :php:meth:`hasKey`.
      :rtype: ?float
      :throws \\ValueError: ``$key`` is empty or contains a NUL byte.
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: clearAppearance() -> void

      Removes the annotation's appearance streams.

      The next :php:meth:`Page::render` with annotations generates a new normal appearance only for
      the types listed in :ref:`annotations` and for form fields.

      An annotation of any other type, such as a Stamp, or a Line or Polygon from another tool, is
      left with no appearance and draws nothing.

      :throws PdfiumException: The annotation was removed from its page, or PDFium refuses.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: link() -> ?Link

      Returns the link of a Link annotation: the same :php:class:`Link` that
      :php:meth:`Page::links` gives for it. Returns ``null`` for an annotation of any other type.

      :rtype: ?Link
      :throws PdfiumException: The annotation was removed from its page.
      :throws MemoryException: The link would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: attachment() -> ?Attachment

      Returns the file of a FileAttachment annotation, as an :php:class:`Attachment`; ``null`` when
      it has none, and for an annotation of any other type.

      The file need not be in the document's attachment list; this :php:class:`Attachment` is the
      annotation's own and has no index.

      :rtype: ?Attachment
      :throws PdfiumException: The annotation was removed from its page.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.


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

   One widget of a form field, from :php:meth:`Page::formFields`.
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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: alternateName() -> ?string

      Returns the field's tooltip, as UTF-8, or ``null`` when it has none.

      :rtype: ?string
      :throws PdfiumException: The field is gone.
      :throws MemoryException: The text would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: type() -> FormFieldType

      Returns the field's type.

      :rtype: FormFieldType
      :throws PdfiumException: The field is gone.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: value() -> string

      Returns the field's value exactly as PDFium reports it, as UTF-8, or an empty string when
      there is none. Combo boxes, list boxes and buttons give export values; see :ref:`forms`.

      :rtype: string
      :throws PdfiumException: The field is gone.
      :throws MemoryException: The value would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: exportValue() -> ?string

      Returns the value the field takes when this checkbox or radio button is checked, as UTF-8.
      Returns ``null`` for any other type, and when the button gives none.

      :rtype: ?string
      :throws PdfiumException: The field is gone.
      :throws MemoryException: The value would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: isChecked() -> bool

      Returns whether this checkbox or radio button is checked; ``false`` for any other type.

      :rtype: bool
      :throws PdfiumException: The field is gone.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: rect() -> Rect

      Returns the widget's rectangle on its page, in points.

      :rtype: Rect
      :throws PdfiumException: The field is gone.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: controlIndex() -> int

      Returns this widget's place among the field's widgets, starting at 0.

      :rtype: int
      :throws PdfiumException: The field is gone, or PDFium cannot read the field's group.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: controlCount() -> int

      Returns the number of widgets the field has.

      :rtype: int
      :throws PdfiumException: The field is gone, or PDFium cannot read the field's group.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: options() -> array

      Returns the options of a combo box or list box, in order, as :php:class:`FormFieldOption`
      objects, or an empty array for any other type.

      PDFium gives an option's label but not its export value. Call :php:meth:`value` for the export
      value of the selected option.

      :rtype: FormFieldOption[]
      :throws PdfiumException: The field is gone.
      :throws MemoryException: The options would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: flags() -> FormFieldFlags

      Returns the field's flags. A flag that does not apply to the field's type is ``false``.

      :rtype: FormFieldFlags
      :throws PdfiumException: The field is gone.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: setFlags(?bool $readOnly = null, ?bool $required = null, ?bool $noExport = null, ?bool $multiline = null, ?bool $password = null, ?bool $editable = null, ?bool $multiSelect = null) -> void

      Updates the given flags in place, leaving ``null`` arguments unchanged. See
      :php:class:`FormFieldFlags` and :ref:`forms`.

      :throws PdfiumException: The field is gone, a type-specific flag does not apply to this
         field's type, or PDFium refuses to update the flags (such as an orphan widget).
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: fontSize() -> ?float

      Returns the field's font size in points (``0.0`` for auto-size), or ``null`` when unreadable
      or not finite. See :ref:`forms`.

      :rtype: ?float
      :throws PdfiumException: The field is gone.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: fontColor() -> ?Color

      Returns the field's font colour with alpha 255, or ``null`` when unset. See :ref:`forms`.

      :rtype: ?Color
      :throws PdfiumException: The field is gone.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: script(FieldEvent $event) -> ?string

      Returns the UTF-8 JavaScript for an additional-action event (``/AA``), or ``null`` when
      missing or empty. See :ref:`forms`.

      :param FieldEvent $event: Which action event to read.
      :rtype: ?string
      :throws PdfiumException: The field is gone.
      :throws MemoryException: The script would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: setChecked(bool $checked = true) -> void

      Checks or unchecks a checkbox or radio button in place, as if a user clicked it. Does nothing
      when the button is already in the requested state.

      PDFium does not change a read-only button or uncheck a radio button, so those calls throw; see
      :ref:`forms`.

      :param bool $checked: The state to leave the button in.
      :throws PdfiumException: The field is gone, the field is not a checkbox or radio button, or
         PDFium did not leave the button in the requested state.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.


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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: name() -> string

      Returns the file name the entry gives, as UTF-8, or an empty string when it gives none. It can
      differ from the key the list is sorted by, and on macOS each ``/`` shows as ``:``; see
      :ref:`attachments`.

      :rtype: string
      :throws PdfiumException: The document's attachments changed since this one was fetched. For an
         annotation's file: its annotation was removed or its page deleted (see above), or PDFium
         cannot find the file.
      :throws MemoryException: The name would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: contents() -> ?string

      Returns the file's bytes, decoded. Returns ``null`` when there is no embedded file PDFium can
      read, for example when the entry only points to a file outside the PDF.

      When PDFium cannot decode the file, returns the bytes as stored; see :ref:`attachments`.

      :rtype: ?string
      :throws PdfiumException: The document's attachments changed since this one was fetched, or
         reading the file fails partway. For an annotation's file: its annotation was removed or its
         page deleted (see above), or PDFium cannot find the file.
      :throws MemoryException: The file would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: metadata() -> AttachmentMetadata

      Returns the file's description, MIME type, relationship to the document, dates and checksum.

      :rtype: AttachmentMetadata
      :throws PdfiumException: The document's attachments changed since this one was fetched. For an
         annotation's file: its annotation was removed or its page deleted (see above), or PDFium
         cannot find the file.
      :throws MemoryException: An entry would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

   .. php:method:: setDescription(string $description) -> void

      Replaces the file's description. An empty one reads back as ``null`` from
      :php:meth:`metadata`.

      :param string $description: The description, as UTF-8.
      :throws \\ValueError: ``$description`` is not valid UTF-8, contains a NUL byte or the escape
         character, or starts with what a PDF reader would take for a byte order mark (see
         :ref:`accessibility`).
      :throws PdfiumException: As :php:meth:`setContents`.
      :throws MemoryException: The description would not fit under ``memory_limit``.
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.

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
      :throws BusyException: ZTS only: another thread used PDFium for longer than
         ``pdfium.lock_timeout``.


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
   :php:meth:`Page::render`.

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

   A pixel buffer, returned by :php:meth:`Page::render`, :php:meth:`PageImage::bitmap` or
   :php:meth:`PageImage::renderedBitmap`, or decoded with :php:meth:`Bitmap::fromPngString` or
   :php:meth:`Bitmap::fromJpegString`. Save or encode it as PNG or JPEG, read its raw pixels, draw
   it on a page with :php:meth:`Page::drawImage`, and convert between pixel and page coordinates
   with :php:meth:`toPage` and :php:meth:`toPixel`. Dimensions are limited to 1..65,500 per side
   and 100,000,000 pixels total; see :ref:`memory-limit` for decode buffer costs.

   .. php:staticmethod:: fromPngString(string $bytes) -> Bitmap

      Decodes a PNG from bytes into a tightly packed 8-bit bitmap. Greyscale (1, 2, 4, 8 or 16-bit)
      without alpha or ``tRNS`` becomes ``Gray``; RGB (8 or 16-bit) or opaque palette becomes
      ``Bgr``; RGBA, greyscale with alpha, or any PNG with ``tRNS`` becomes ``Bgra`` with straight
      alpha. Handles Adam7 interlacing; applies no gamma or ICC conversion.

      :param string $bytes: Raw PNG bytes.
      :rtype: Bitmap
      :throws \\ValueError: ``$bytes`` is empty.
      :throws UnsupportedException: The extension was built without PNG support.
      :throws FormatException: ``$bytes`` is not a valid PNG or its dimensions are outside
         ``Bitmap`` limits.
      :throws MemoryException: The decoded bitmap and row pointers would not fit under
         ``memory_limit``, or ``libpng`` fails to allocate its reader.

   .. php:staticmethod:: fromJpegString(string $bytes) -> Bitmap

      Decodes a JPEG from bytes into a tightly packed 8-bit bitmap. Greyscale becomes ``Gray``;
      CMYK/YCCK and RGB/YCbCr become ``Bgr`` (honouring Adobe APP14 inversion for CMYK/YCCK). EXIF
      orientation is not applied.

      :param string $bytes: Raw JPEG bytes.
      :rtype: Bitmap
      :throws \\ValueError: ``$bytes`` is empty.
      :throws UnsupportedException: The extension was built without JPEG support.
      :throws FormatException: ``$bytes`` is not a valid JPEG, has more than 500 scans, or its
         dimensions are outside ``Bitmap`` limits.
      :throws MemoryException: The decoded bitmap or temporary decode buffers would not fit under
         ``memory_limit``, or a decode size overflows.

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

   .. php:method:: toPage(float $x, float $y) -> ?Point

      Converts a bitmap pixel coordinate (top-left origin) to unrotated PDF page points, as
      :php:class:`TextPage` uses them. Uses the transform snapshotted when :php:meth:`Page::render`
      created the bitmap, so later page edits or freeing the document do not affect it. Returns
      ``null`` on bitmaps not created by :php:meth:`Page::render`, or if the page is empty or the
      render transform is not invertible. Does not clamp out-of-bounds coordinates.

      :param float $x: Pixel x coordinate.
      :param float $y: Pixel y coordinate.
      :rtype: ?Point
      :throws \\ValueError: ``$x`` or ``$y`` is not finite.
      :throws \\ArithmeticError: The result is not finite.

   .. php:method:: toPixel(float $x, float $y) -> ?array

      Converts an unrotated PDF page point to rounded integer pixel coordinates ``[int $x, int $y]``
      (top-left origin), using the transform snapshotted by :php:meth:`Page::render`. Returns
      ``null`` on bitmaps not created by :php:meth:`Page::render`, or if the page is empty or the
      render transform is not invertible. Does not clamp out-of-bounds coordinates. Rounds to the
      nearest pixel corner as PDFium's ``FPDF_PageToDevice()`` does, so a point in the right or
      bottom half of a pixel gives the next pixel, and a point on the right or bottom edge of the
      bitmap gives its width or height, one past the last pixel: clamp the result before indexing
      :php:meth:`pixels`.

      :param float $x: Page x coordinate in points.
      :param float $y: Page y coordinate in points.
      :rtype: ?int[]
      :throws \\ValueError: ``$x`` or ``$y`` is not finite.
      :throws \\ArithmeticError: The result is not finite or does not fit in an integer.

   .. php:method:: toPng() -> string

      Returns the bitmap as 8-bit PNG data: RGB for ``Bgr`` and ``Bgrx``, RGBA for ``Bgra``, grey
      for ``Gray`` (see :ref:`rendering`).

      :rtype: string
      :throws UnsupportedException: The extension was built without PNG support.
      :throws MemoryException: The PNG would not fit under ``memory_limit``, or ``libpng`` fails to
         allocate its writer.
      :throws PdfiumException: Encoding fails.

   .. php:method:: toJpeg(int $quality = 85) -> string

      Returns the bitmap as 8-bit JPEG data: grey for ``Gray``, RGB otherwise. Draws ``Bgra``
      bitmaps on white.

      :param int $quality: Quality, from 1 to 100.
      :rtype: string
      :throws \\ValueError: The quality is out of range.
      :throws UnsupportedException: The extension was built without JPEG support.
      :throws MemoryException: The JPEG would not fit under ``memory_limit``.
      :throws PdfiumException: Encoding fails.

   .. php:method:: savePng(string $path) -> void

      Writes :php:meth:`toPng` to a file. Works like :php:meth:`Document::save`.

      :param string $path: File to write.
      :throws \\ValueError: The path is empty or contains a NUL byte.
      :throws UnsupportedException: The extension was built without PNG support.
      :throws FileException: The file cannot be written, or it could only be overwritten in place
         while a document opened with ``lazy: true`` reads it; see :ref:`large-files`.
      :throws MemoryException: The PNG would not fit under ``memory_limit``, or ``libpng`` fails to
         allocate its writer.
      :throws PdfiumException: Encoding fails.

   .. php:method:: saveJpeg(string $path, int $quality = 85) -> void

      Writes :php:meth:`toJpeg` to a file. Works like :php:meth:`Document::save`.

      :param string $path: File to write.
      :param int $quality: Quality, from 1 to 100.
      :throws \\ValueError: The path is empty or contains a NUL byte, or the quality is out of
         range.
      :throws UnsupportedException: The extension was built without JPEG support.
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
   :php:meth:`Annotation::inkStrokes` and :php:meth:`Bitmap::toPage` return them.

   Create one to pass to :php:meth:`Annotation::addInkStroke`.

   .. php:method:: __construct(float $x, float $y)

      :throws \\ValueError: A coordinate is not finite.

   .. php:attr:: x

      ``float``

   .. php:attr:: y

      ``float``


.. php:class:: Rect

   A rectangle in points, with ``y`` growing upwards: a final, read-only value. See
   :ref:`text-positions`.

   :php:meth:`TextPage::chars`, :php:meth:`TextPage::runs`, :php:meth:`TextPage::search`,
   :php:meth:`TextPage::webLinks`, :php:meth:`Annotation::rect`, :php:meth:`FormField::rect`,
   :php:attr:`Link::rect <Link::$rect>`, :php:meth:`Page::boundingBox`,
   :php:meth:`PageImage::bounds` and the box getters such as :php:meth:`Page::cropBox` return them.

   Create one to pass to :php:meth:`TextPage::textIn`, :php:meth:`TextPage::textInEach`,
   :php:meth:`Page::render`, :php:meth:`Page::drawRect`, :php:meth:`Page::addAnnotation`,
   :php:meth:`Annotation::setRect` or a box setter such as :php:meth:`Page::setCropBox`.

   The box setters need ``left`` less than ``right`` and ``bottom`` less than ``top``; the
   constructor also accepts them equal.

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
   :php:attr:`Link::quadPoints <Link::$quadPoints>` or :php:meth:`Annotation::quadPoints`: a final,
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


.. php:class:: Color

   An RGB colour with alpha, each component from 0 to 255: a final, read-only value.
   :php:attr:`Char::fillColor <Char::$fillColor>`,
   :php:attr:`Char::strokeColor <Char::$strokeColor>`,
   :php:attr:`TextRun::fillColor <TextRun::$fillColor>`,
   :php:attr:`Bookmark::color <Bookmark::$color>`, :php:meth:`Annotation::color`,
   :php:meth:`Annotation::interiorColor`, :php:meth:`Annotation::fontColor` and
   :php:meth:`FormField::fontColor` return it; create one with ``new`` to pass to
   :php:meth:`Page::render`, :php:meth:`Page::drawText`, :php:meth:`Page::drawRect` or
   :php:meth:`Page::drawLine`.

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
   * - ``pdfium.lock_timeout``
     - ``-1``, which means no limit.
     - ZTS PHP only. How many seconds a call waits while another thread is using PDFium before it
       throws :php:exc:`BusyException`. Fractions such as ``0.5`` work, and ``0`` means it does not
       wait. ``ini_set()`` can change it for the current thread; it refuses a value that is not a
       number. See :ref:`threads`.


.. _exceptions:

Exceptions
----------

Every error throws an exception. No method returns ``false`` or raises a warning.

Bad arguments throw PHP's own ``\ValueError`` or ``\TypeError``, and numeric overflow throws
``\ArithmeticError``. Everything else throws one of these:

.. php:exception:: PdfiumException

   Base class for all exceptions below. Extends ``\RuntimeException``.

   Also thrown on its own:

   - when PDFium cannot copy pages, edit pages, write a document, encode a bitmap, flatten a page,
     set the document language, add, delete or change an attachment, change an annotation, or draw
     text, shapes, images or stamps;
   - when :php:meth:`Document::nUp` cannot lay out the pages;
   - when :php:meth:`Document::fromImages` cannot set an image bitmap or matrix, insert the image
     object, or generate page content;
   - when a :php:class:`FormField` cannot be read or changed;
   - when :php:meth:`Page::drawText` or :php:meth:`Page::measureText` gets a standard font name
     PDFium does not know;
   - when PDFium cannot read a page's bounding box for :php:meth:`Page::boundingBox`, or lists
     more trailer ends than it counted for :php:meth:`Document::trailerEnds`;
   - when :php:meth:`Attachment::contents` fails partway through reading a file;
   - by :php:meth:`PageIterator::current` when called past the last page;
   - by a :php:class:`Page`, :php:class:`TextPage`, :php:class:`Annotation`,
     :php:class:`FormField` or :php:class:`PageImage` whose page was deleted or whose position is
     unknown after a failed edit;
   - by a :php:class:`PageImage` once its page is flattened;
   - by a :php:class:`Page` when another :php:class:`Page` for the same page has uncommitted
     edits, wrote it back, or flattened it (see :ref:`page-copies`);
   - by an :php:class:`Annotation` once it is removed from its page;
   - by a stale :php:class:`Attachment`, or one from an annotation that was removed, has no file,
     or whose page was deleted;
   - by :php:meth:`Attachment::index` for an annotation's file.

.. php:exception:: FileException

   Thrown when:

   - the file cannot be read or written;
   - the path is too long;
   - ``open_basedir`` blocks it;
   - a save would overwrite in place a file that a ``lazy: true`` document reads;
   - a large save can neither use a temporary file nor fit its output under ``memory_limit``; see
     :ref:`large-files`.

   When opening or saving fails, the extension attaches the reason, if PHP gave one, as the previous
   exception (``$e->getPrevious()``): the PHP warning (for example ``No such file or directory``) or
   the exception a stream wrapper threw. It neither shows nor logs the warning.

   Through stream wrappers the call behaves like ``@fopen()``: your error handler, if you set one,
   still sees the wrapper's warnings, and PHP shows fatal errors as usual.

   With ``fromFile(lazy: true)``, a read that fails while PDFium opens the document has no previous
   exception.

.. php:exception:: FormatException

   The data is not a PDF, or it is too damaged to read. Also thrown when:

   - a page, its text, a page size (:php:meth:`Document::pageSize`), or an attachment entry
     (:php:meth:`Document::attachment`) cannot be loaded;
   - an entry of a page's annotation list is not an annotation;
   - a page's object list (:php:meth:`Page::stamp`, :php:meth:`Page::drawImage`,
     :php:meth:`Page::drawRect`, :php:meth:`Page::drawLine`), or a :php:class:`PageImage`'s pixel
     size, metadata, filters, raw stream data, bitmap or rendered bitmap cannot be read;
   - :php:meth:`Page::drawText` or :php:meth:`Page::measureText` reads a font file that is empty,
     4 GiB or more, or cannot be loaded as a font;
   - :php:meth:`Bitmap::fromPngString` or :php:meth:`Bitmap::fromJpegString` receives invalid data
     or dimensions outside ``Bitmap`` limits;
   - :php:meth:`Document::fromImages` or :php:meth:`Page::drawImage` receives an empty,
     unrecognised, invalid or oversized image file;
   - you save, extract from, merge or lay out with ``nUp()`` a document opened with ``lazy: true``
     whose file could not be read in full, insert pages from or into one, copy a page from one with
     :php:meth:`PageXObject::fromPage`, or call ``trailerEnds()`` or ``isLinearized()`` on one.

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
   - an edited page has content PDFium cannot write back (see :ref:`page-write-back`);
   - a method needs PNG or JPEG support and the extension was built without it (see
     :ref:`without-codecs`).

.. php:exception:: MemoryException

   The operation would go over ``memory_limit``. Thrown instead of PHP's fatal out-of-memory error.
   See :ref:`memory-limit`.

   Also thrown when PDFium cannot create a document, a page, a text, image, path or form object, or
   a bitmap wrapper, when ``libpng`` fails to allocate its reader or writer, or when a JPEG decode
   size overflows; raising ``memory_limit`` does not help then.

   These throw it that way: :php:meth:`Document::create`, :php:meth:`Document::fromImages`,
   :php:meth:`Document::extractPages`, :php:meth:`Document::merge`,
   :php:meth:`Document::insertPages` when it copies pages within one document,
   :php:meth:`Page::render`, :php:meth:`Bitmap::toPng`, :php:meth:`Bitmap::savePng`,
   :php:meth:`Page::stamp`, :php:meth:`Page::drawText`, :php:meth:`Page::drawImage`,
   :php:meth:`Page::drawRect`, :php:meth:`Page::drawLine`, :php:meth:`Bitmap::fromPngString` and
   :php:meth:`Bitmap::fromJpegString`.

.. php:exception:: BusyException

   ZTS PHP only. Another thread used PDFium for longer than ``pdfium.lock_timeout`` seconds; with the
   default, ``-1``, it is never thrown. The call changed nothing, but it may already have read its
   input file; see :ref:`threads` before you retry.

   Every :php:class:`Document`, :php:class:`Page`, :php:class:`TextPage`, :php:class:`PageIterator`,
   :php:class:`Attachment`, :php:class:`Annotation`, :php:class:`FormField`,
   :php:class:`PageImage` and :php:class:`PageXObject` method can throw it, including ``current()``
   and ``valid()`` in the middle of a ``foreach``. These methods do not throw it:

   - :php:meth:`Document::pages` and :php:meth:`Document::getIterator`;
   - :php:meth:`Page::index`;
   - :php:meth:`PageIterator::key`, :php:meth:`PageIterator::next` and
     :php:meth:`PageIterator::rewind`.

   :php:class:`Bitmap` and the value classes never throw it.

The exception class says what went wrong; ``$e->getCode()`` is always 0.
