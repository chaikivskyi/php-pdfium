<?php

/**
 * @generate-class-entries
 * @generate-legacy-arginfo 80200
 */

namespace Pdfium;

/**
 * The PDFium build the extension was compiled against, for example 8125 for chromium/8125, read
 * from the VERSION file of the pdfium-binaries tree it was built with.
 *
 * @var int
 * @cvalue PHP_PDFIUM_BUILD
 */
const PDFIUM_BUILD = UNKNOWN;

/**
 * The extension's version, the same as phpversion('pdfium').
 *
 * @var string
 * @cvalue PHP_PDFIUM_VERSION
 */
const VERSION = UNKNOWN;

/**
 * Whether the extension was built with PNG support. Without it, the PNG methods of Bitmap, and PNG
 * files given to Document::fromImages() or Page::drawImage(), throw UnsupportedException.
 *
 * @var bool
 * @cvalue PHP_PDFIUM_PNG
 */
const PNG_SUPPORT = UNKNOWN;

/**
 * Whether the extension was built with JPEG support. Without it, the JPEG methods of Bitmap throw
 * UnsupportedException; JPEG files can still be embedded in documents.
 *
 * @var bool
 * @cvalue PHP_PDFIUM_JPEG
 */
const JPEG_SUPPORT = UNKNOWN;

class PdfiumException extends \RuntimeException {}

class FileException extends PdfiumException {}

class FormatException extends PdfiumException {}

class PasswordException extends PdfiumException {}

class UnsupportedException extends PdfiumException {}

class MemoryException extends PdfiumException {}

class BusyException extends PdfiumException {}

/**
 * A PDF document. It can be edited: pages deleted, added, copied in, moved, rotated and given new
 * boxes. The edits are written out only by save() and toString().
 *
 * @strict-properties
 * @not-serializable
 */
final class Document implements \Countable, \IteratorAggregate
{
    private function __construct() {}

    /**
     * By default reads the whole file through PHP streams, so stream wrappers and open_basedir
     * apply. The document keeps the bytes in PHP memory and does not touch the file again.
     *
     * With $lazy true, the document keeps the file open and PDFium reads the parts it needs, when
     * it needs them. The file must not change while the document exists. Only local files can be
     * opened this way.
     *
     * @param bool $lazy read the file on demand instead of loading it whole
     * @throws \ValueError when $path is empty, or $path or $password contains a null byte
     * @throws FileException when the path cannot be read, is a local path of MAXPATHLEN or longer, or is outside open_basedir;
     *         the PHP warning saying why, if there is one, is its previous exception
     * @throws MemoryException when the file would not fit under memory_limit
     * @throws FormatException when the file is not a PDF or is corrupted
     * @throws PasswordException when the password is missing or wrong
     * @throws UnsupportedException when the document uses a security handler PDFium does not support,
     *         or when $lazy is true and the path goes through a stream wrapper
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public static function fromFile(string $path, ?string $password = null, bool $lazy = false): Document {}

    /**
     * A new document with no pages, and no metadata beyond the creator and creation date PDFium
     * sets.
     *
     * @throws MemoryException when PDFium cannot create a document
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public static function create(): Document {}

    /**
     * The document keeps $bytes alive for its whole life.
     *
     * @throws \ValueError when $bytes is empty, or $password contains a null byte
     * @throws FormatException when the bytes are not a PDF or are corrupted
     * @throws PasswordException when the password is missing or wrong
     * @throws UnsupportedException when the document uses a security handler PDFium does not support
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public static function fromString(string $bytes, ?string $password = null): Document {}

    /**
     * The number of pages.
     *
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function pageCount(): int {}

    /**
     * @implementation-alias Pdfium\Document::pageCount
     *
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function count(): int {}

    /**
     * The label of the page at $index as UTF-8, for example "iv" or "A-3", built from the
     * document's /PageLabels and ending at its first null character; an empty string for an empty
     * label, as for a range with neither a prefix nor a numbering style; the page number counting
     * from 1 for a page no range covers; null when the document has no /PageLabels.
     *
     * @throws \ValueError when $index is outside 0..pageCount()-1
     * @throws MemoryException when the label would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function pageLabel(int $index): ?string {}

    /**
     * The size in points of the page at $index, as Page::width() and height() give it, read
     * without loading the page.
     *
     * @throws \ValueError when $index is outside 0..pageCount()-1
     * @throws FormatException when PDFium cannot read the page's size
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function pageSize(int $index): Size {}


    /**
     * The document information entries; empty or missing ones are null.
     *
     * @throws MemoryException when an entry would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function metadata(): Metadata {}

    /**
     * The permission flags a user without the owner password gets, even when the owner password
     * opened the document; effectivePermissions() gives the flags for the password used. They are
     * reported, never enforced.
     *
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function permissions(): Permissions {}

    /**
     * The permission flags for the password used: everything allowed when the document is not
     * encrypted or the owner password opened it, otherwise the same as permissions(). They are
     * reported, never enforced.
     *
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function effectivePermissions(): Permissions {}

    /**
     * The PDF version as 10 × major + minor (17 for PDF 1.7): the catalog's /Version when it is a
     * name of one digit, a dot and one digit, such as /2.0, otherwise the file header's; 0 when
     * neither gives one. Null for documents from create(), fromImages(), extractPages(), merge() and nUp().
     *
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function version(): ?int {}

    /**
     * Whether PDFium read the file's cross-reference table without rebuilding it; false for
     * documents from create(), fromImages(), extractPages(), merge() and nUp().
     *
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function hasValidCrossReferenceTable(): bool {}

    /**
     * The byte offset where each trailer of the file ends, counted from the file's %PDF- header, in
     * file order; each incremental save adds one, and a linearized file lists its first-page
     * trailer too. PDFium can miss ends, and ends 4 GiB or more into the file wrap around. Empty
     * for documents from create(), fromImages(), extractPages(), merge() and nUp().
     *
     * @return int[]
     * @throws MemoryException when the offsets would not fit under memory_limit
     * @throws FormatException when the document was opened lazily and this call could not read its file in
     *         full; the document then refuses to be saved, as after a failed page load
     * @throws PdfiumException when PDFium lists more trailer ends than it counted just before
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function trailerEnds(): array {}

    /**
     * Whether the file is linearized ("fast web view"), judged from the bytes the document was
     * opened from: edits since then do not change the answer. False also for a linearized file
     * whose length changed after it was linearized, as when a byte is added at its end. Null when
     * PDFium cannot tell, or for documents from create(), fromImages(), extractPages(), merge()
     * and nUp().
     *
     * @throws FormatException when the document was opened lazily and this call could not read its file in
     *         full; the document can still be saved
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function isLinearized(): ?bool {}


    /**
     * Whether the document says it is a tagged PDF (its /MarkInfo has /Marked set). It does not
     * check that the document has a usable structure tree.
     *
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function isTagged(): bool {}

    /**
     * The document's language (its /Lang, for example "en-US") as PDFium reads it, as UTF-8; null
     * when there is none, it is empty, or PDFium cannot read it as text.
     *
     * @throws MemoryException when it would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function language(): ?string {}

    /**
     * Sets the document's language (its /Lang), for example "en-US"; it is not checked to be a
     * language tag. An empty string means the language is unknown, and language() then returns
     * null. Changes the loaded document; save() or toString() writes it out.
     *
     * @throws \ValueError when $language is not valid UTF-8, contains a null byte or the escape
     *         character, or starts with what a PDF reader would take for a byte order mark
     * @throws MemoryException when $language would not fit under memory_limit
     * @throws PdfiumException when PDFium cannot set it
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setLanguage(string $language): void {}

    /**
     * The first of the file's two identifiers (its /ID), set when the file was created, as raw
     * bytes; null when there is none or it is empty.
     *
     * @throws MemoryException when the identifier would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function permanentId(): ?string {}

    /**
     * The second of the file's two identifiers (its /ID), changed each time the file is saved, as
     * raw bytes; null when there is none or it is empty.
     *
     * @throws MemoryException when the identifier would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function changingId(): ?string {}

    /**
     * The top level of the outline, in order, each with its children; empty when there is none. A
     * broken outline that loops or nests deeper than 100 levels is cut short.
     *
     * @return Bookmark[]
     * @throws MemoryException when the outline would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function bookmarks(): array {}

    /**
     * The document's named destinations, in the order PDFium lists them: the /Dests name tree, then
     * the catalog's older /Dests dictionary. A name whose page is missing is listed with a null
     * destination; an entry that is not a destination is left out. Empty when there are none.
     *
     * @return list<NamedDestination>
     * @throws MemoryException when the names would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function namedDestinations(): array {}

    /**
     * Where a named destination leads; null when there is no such name or its page is missing.
     * PDFium does not find an empty name, and may not find an ASCII name in a name tree that is
     * out of order, even though namedDestinations() lists it.
     *
     * @throws \ValueError when the name contains a null byte
     * @throws MemoryException when a non-ASCII name is looked up and a listed name would not fit
     *         under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function namedDestination(string $name): ?Destination {}


    /**
     * The scripts in the document's /JavaScript name tree, in the order PDFium lists them; empty
     * when there are none. The document's open action and document actions, and scripts on pages,
     * links, annotations and form fields, are not included, so an empty result does not mean the
     * file has no JavaScript. Nothing is run. A crafted script list can keep this call busy for
     * minutes.
     *
     * @return JavaScript[]
     * @throws MemoryException when the scripts would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function javaScripts(): array {}

    /**
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function attachmentCount(): int {}

    /**
     * Every embedded file, keyed by the index attachment() and deleteAttachment() take. An entry
     * PDFium cannot read is left out, so keys can skip numbers.
     *
     * @return array<int, Attachment>
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function attachments(): array {}

    /**
     * @throws \ValueError when $index is outside 0..attachmentCount()-1
     * @throws FormatException when PDFium cannot read the entry
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function attachment(int $index): Attachment {}

    /**
     * Embeds a file in this document, in place: save() or toString() writes it out. PDFium sets the
     * size, creation date and checksum; the MIME type, relationship and modification date stay empty.
     * The new file can take any index, and every Attachment fetched from the document's list before
     * this call is now stale; an annotation's file is not.
     *
     * @throws \ValueError when $name is empty; $name or $description is not valid UTF-8, contains a
     *         null byte or the escape character, or starts with what a PDF reader would take for a
     *         byte order mark; or $contents is 2 GiB or more, more than PDFium can store
     * @throws PdfiumException when PDFium refuses: the name may already be used, or the attachment list is damaged;
     *         or when PDFium cannot store the contents or description (the message says if the entry stays)
     * @throws MemoryException when the name or description would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function addAttachment(string $name, string $contents, ?string $description = null): Attachment {}

    /**
     * Removes an embedded file from this document, in place. A saved PDF leaves it out, unless it was
     * added since loading (it then stays, unused) or something else still points to it. Attachments
     * fetched earlier from the document's list are now stale, but not an annotation's file. To delete
     * several, delete from the highest index down.
     *
     * @throws \ValueError when $index is outside 0..attachmentCount()-1
     * @throws PdfiumException when PDFium cannot delete the entry
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function deleteAttachment(int $index): void {}

    /**
     * How many signature fields are at the top of the form's field list, signed or not.
     *
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function signatureCount(): int {}

    /**
     * Every signature field at the top of the form's field list, signed or not, in order and with
     * repeats; empty when there are none.
     *
     * @return Signature[]
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function signatures(): array {}

    /**
     * Which kind of form the document has, from its catalog. Like xfaPackets(), it leaves the
     * document unchanged. XFA forms are told apart; they are not rendered or filled, though
     * xfaPackets() reads their raw packets.
     *
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function formType(): FormType {}

    /**
     * The raw packets in the document's /XFA entry, in PDF order. Works even without XFA rendering
     * support. For a single-stream /XFA entry, the single packet has an empty name. Preserves
     * duplicate packet names in an /XFA array. Returns an empty array for non-XFA documents.
     *
     * @return list<XfaPacket>
     * @throws MemoryException when the packets would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function xfaPackets(): array {}

    /**
     * The page at $index, with its unwritten edits if it has any.
     *
     * @throws \ValueError when $index is outside 0..pageCount()-1
     * @throws FormatException when PDFium cannot load the page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function page(int $index): Page {}

    /**
     * Removes the page at $index from this document. The change is written by save() and toString().
     * Pages held from before keep working and report their new index(); a Page or TextPage of the
     * deleted page throws from every method. Deleting the only page leaves a document with no
     * pages. Deleting inside foreach can make the loop skip a page.
     *
     * @throws \ValueError when $index is outside 0..pageCount()-1
     * @throws PdfiumException when PDFium does not remove the page; held pages may then throw, see
     *         "Failed edits" in the behaviour documentation
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function deletePage(int $index): void {}

    /**
     * Adds a blank page of $width by $height points and returns it. $index is where it goes, between 0
     * and pageCount(); null means after the last page. Pages held from before report their new index().
     * The page is unrotated and exactly this size, whatever rotation or crop box its place in the page tree
     * would give it.
     * Adding inside foreach can make the loop see a page again. The change is written by save() and
     * toString().
     *
     * @throws \ValueError when a size is not finite or not above 0 once rounded to a float, or $index
     *         is outside 0..pageCount()
     * @throws PdfiumException when PDFium cannot add the page; held pages may then throw, see "Failed
     *         edits" in the behaviour documentation
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function addPage(float $width, float $height, ?int $index = null): Page {}

    /**
     * Copies pages of $source into this document at $index (between 0 and pageCount(); null means
     * after the last page). $indexes are int page indexes of $source in the order wanted, duplicates
     * kept; null means every page. $source may be this document; the copied pages are then held twice
     * in memory during the call. Pages held from before report their new index(). Bookmarks, attachments
     * and viewer preferences are not copied. A copy
     * can take its rotation and crop box from where it lands in the page tree; see "Inherited page
     * attributes" in the behaviour documentation. It sets the producer to "PDFium" if the file has
     * document information (what metadata() reads), as most files do. Inserting inside foreach can
     * make the loop see a page again. The change is written by save() and toString().
     *
     * @param null|int[] $indexes
     * @param bool $removeSecurity needed only when $source is another, encrypted document: true lets its
     *        pages go without the source's password; they take this document's encryption, if any
     * @throws \ValueError when $source has no pages, $indexes is empty or holds an index outside
     *         $source's pages, or $index is outside 0..pageCount()
     * @throws \TypeError when an element of $indexes is not an int
     * @throws UnsupportedException when $source is another, encrypted document and $removeSecurity
     *         is false, or an edited page it copies cannot be written back
     * @throws FormatException when $source or this document was opened lazily and its file could not
     *         be read in full; a target that was not is left as it was
     * @throws MemoryException when the indexes would not fit under memory_limit, or PDFium cannot make the
     *         temporary copy that copying within this document needs
     * @throws PdfiumException when PDFium cannot write an edited page it copies, or cannot copy the
     *         pages; held pages may then throw, see "Failed edits" in the behaviour documentation
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function insertPages(Document $source, ?array $indexes = null, ?int $index = null, bool $removeSecurity = false): void {}

    /**
     * Moves the pages at $indexes so that they sit at $to, $to+1, ... in the order listed. Pages held
     * from before report their new index(). A moved page can take its rotation, boxes, fonts and images
     * from its new place in the page tree; see "Inherited page attributes" in the behaviour
     * documentation. Moving pages inside foreach can make the loop skip or repeat a page. The change
     * is written by save() and toString().
     *
     * @param int[] $indexes
     * @throws \ValueError when $indexes is empty, holds an index twice or one outside
     *         0..pageCount()-1, or $to is outside 0..pageCount()-count($indexes)
     * @throws \TypeError when an element of $indexes is not an int
     * @throws MemoryException when the indexes would not fit under memory_limit
     * @throws PdfiumException when PDFium fails, as it can on a damaged page tree; every held page then
     *         throws. See "Damaged page trees" and "Failed edits" in the behaviour documentation
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function movePages(array $indexes, int $to): void {}

    /**
     * Loads each page on demand and holds only the current one; rewind() restarts at 0.
     */
    public function pages(): PageIterator {}

    /**
     * The same as pages(), so foreach ($doc as $index => $page) works.
     *
     * @implementation-alias Pdfium\Document::pages
     */
    public function getIterator(): PageIterator {}

    /**
     * A new document with the pages at these int indexes, in this order, duplicates kept, and this
     * document's viewer preferences. It is unencrypted, has no bookmarks or metadata beyond the
     * creator, producer and creation date PDFium sets, and no /AcroForm (formType() is None,
     * though PDFium still draws and fills copied form fields).
     * It does not keep this document alive.
     *
     * @param int[] $indexes
     * @param bool $removeSecurity must be true to extract from an encrypted document, because
     *        PDFium cannot encrypt the result
     * @throws \ValueError when $indexes is empty or an index is outside 0..pageCount()-1
     * @throws \TypeError when an element is not an int
     * @throws UnsupportedException when this document is encrypted and $removeSecurity is false, or
     *         an edited page it copies cannot be written back
     * @throws FormatException when this document was opened lazily and its file could not be read in full
     * @throws MemoryException when the indexes would not fit under memory_limit, or PDFium cannot create
     *         the new document
     * @throws PdfiumException when PDFium cannot import the pages or write an edited page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function extractPages(array $indexes, bool $removeSecurity = false): Document {}

    /**
     * A new document with this document's pages scaled onto sheets of $width by $height points,
     * $columns across and $rows down, in page order left to right, then top to bottom. Each page is
     * scaled up or down to fit its cell, keeping its proportions, and centred in it. The sheets have
     * no links, form fields or other annotations. With one column and one row, PDFium instead copies
     * the pages whole, annotations included, and ignores $width and $height. The new document is
     * unencrypted, has no viewer preferences, bookmarks, attachments or metadata beyond the creator, producer and
     * creation date PDFium sets, and does not keep this document alive.
     *
     * @param bool $removeSecurity must be true for an encrypted document, because PDFium cannot
     *        encrypt the result
     * @throws \ValueError when a size is not finite or not above 0 once rounded to a float, or a count
     *         is below 1
     * @throws UnsupportedException when this document is encrypted and $removeSecurity is false, or
     *         an edited page cannot be written back
     * @throws FormatException when this document was opened lazily and its file could not be read in
     *         full
     * @throws PdfiumException when this document has no pages, or $columns and $rows are too large to
     *         lay out, or PDFium cannot write an edited page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function nUp(float $width, float $height, int $columns, int $rows, bool $removeSecurity = false): Document {}

    /**
     * A new document with every page of each Document in turn, duplicates kept, and the first one's
     * viewer preferences. It is unencrypted, has no bookmarks or metadata beyond the creator, producer
     * and creation date PDFium sets, and no /AcroForm (formType() is None, though PDFium still
     * draws and fills copied form fields). It does not keep
     * the given documents alive.
     *
     * @param Document[] $documents
     * @param bool $removeSecurity must be true to merge an encrypted document, because PDFium cannot
     *        encrypt the result
     * @throws \ValueError when $documents is empty
     * @throws \TypeError when an element is not a Document
     * @throws UnsupportedException when a document is encrypted and $removeSecurity is false, or an
     *         edited page cannot be written back
     * @throws FormatException when a document was opened lazily and its file could not be read in full
     * @throws MemoryException when PDFium cannot create the new document
     * @throws PdfiumException when PDFium cannot import the pages or write an edited page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public static function merge(array $documents, bool $removeSecurity = false): Document {}

    /**
     * A new document with one page per entry in $images, in order (array keys are ignored). Each
     * entry is a Bitmap or a path to a JPEG or PNG file read through PHP streams, so stream
     * wrappers and open_basedir apply. Each page is sized in points to the image's pixel size ×
     * 72 / $dpi. JPEG files (FF D8 signature) are embedded as /DCTDecode without re-encoding or
     * Bitmap's 100,000,000-pixel ceiling; PNG files are decoded to a bitmap, preserving alpha. It
     * has no metadata beyond what PDFium writes, as create() does.
     *
     * @param array $images Bitmap instances or JPEG/PNG file paths
     * @throws \ValueError when $images is empty, contains an empty path or a path with a null byte,
     *         or $dpi is not finite, not greater than 0, or yields a page size outside the valid
     *         32-bit float range
     * @throws \TypeError when an element of $images is not a Bitmap or string
     * @throws UnsupportedException when a file is a PNG and the extension was built without PNG
     *         support
     * @throws FileException when a path cannot be read, is too long, or is outside open_basedir
     * @throws FormatException when a file is empty, not a recognised JPEG or PNG, is corrupted, is
     *         a JPEG of 2 GiB or more or with a side above 65,500 pixels, or is a PNG outside
     *         Bitmap dimension limits
     * @throws MemoryException when the input list, a file, or decoding a PNG does not fit under
     *         memory_limit, or PDFium/libpng runs out of memory creating the document, page, image,
     *         bitmap wrapper or PNG reader
     * @throws PdfiumException when PDFium cannot set the image bitmap or matrix, insert the image
     *         object, or generate page content
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public static function fromImages(array $images, float $dpi = 72.0): Document {}

    /**
     * Writes the bytes toString() returns through PHP streams, so open_basedir and stream
     * wrappers apply. A new file at a plain local path left partly written by a failed write is
     * removed; an existing one is replaced by renaming a complete copy over it where possible.
     *
     * @param bool $incremental true keeps the original file from its %PDF header on and appends
     *        the changes, with copies of the objects PDFium has read. PDFium writes a full copy
     *        instead when $removeSecurity is true, or when the document came from create(),
     *        fromImages(), extractPages(), merge() or nUp() and has no original bytes.
     * @param int|null $version the PDF version for the header, from 10 for 1.0 to 17 for 1.7;
     *        PDFium ignores other values. null lets PDFium choose. An incremental save keeps the
     *        original header unless it falls back to a full copy.
     * @param bool $subsetFonts true embeds only the glyphs used from fonts loaded since the document
     *        was opened. Do not use it on a document with pages from extractPages(), merge(),
     *        nUp() or insertPages(): PDFium can damage their text
     * @throws \ValueError when $path is empty or contains a null byte, or $version does not fit a 32-bit integer
     * @throws FileException when $path cannot be written, could only be overwritten in place while a
     *         lazily opened document reads it, or a large output can neither go to a temporary file
     *         nor fit under memory_limit; the PHP warning saying why, if there is one, is its previous exception
     * @throws FormatException when the document was opened lazily and its file could not be read in full
     * @throws UnsupportedException when an edited page cannot be written back
     * @throws PdfiumException when PDFium cannot serialise the document or write an edited page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function save(string $path, bool $removeSecurity = false, bool $incremental = false, ?int $version = null, bool $subsetFonts = false): void {}

    /**
     * The document as a PDF file: a full copy unless $incremental is true. Encryption is kept
     * unless $removeSecurity is true.
     *
     * @param bool $incremental true keeps the original file from its %PDF header on and appends
     *        the changes, with copies of the objects PDFium has read. PDFium writes a full copy
     *        instead when $removeSecurity is true, or when the document came from create(),
     *        fromImages(), extractPages(), merge() or nUp() and has no original bytes.
     * @param int|null $version the PDF version for the header, from 10 for 1.0 to 17 for 1.7;
     *        PDFium ignores other values. null lets PDFium choose. An incremental save keeps the
     *        original header unless it falls back to a full copy.
     * @param bool $subsetFonts true embeds only the glyphs used from fonts loaded since the document
     *        was opened. Do not use it on a document with pages from extractPages(), merge(),
     *        nUp() or insertPages(): PDFium can damage their text
     * @throws \ValueError when $version does not fit a 32-bit integer
     * @throws MemoryException when the serialised document would not fit under memory_limit
     * @throws FormatException when the document was opened lazily and its file could not be read in full
     * @throws UnsupportedException when an edited page cannot be written back
     * @throws PdfiumException when PDFium cannot serialise the document or write an edited page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function toString(bool $removeSecurity = false, bool $incremental = false, ?int $version = null, bool $subsetFonts = false): string {}
}

/**
 * The document information dictionary, as UTF-8. Dates stay in raw PDF form ("D:...").
 */
final readonly class Metadata
{
    public ?string $title;
    public ?string $author;
    public ?string $subject;
    public ?string $keywords;
    public ?string $creator;
    public ?string $producer;
    public ?string $creationDate;
    public ?string $modDate;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * An embedded file's details as UTF-8 strings; null when missing or empty.
 */
final readonly class AttachmentMetadata
{
    public ?string $description;
    public ?string $subtype;
    public ?string $afRelationship;
    public ?string $creationDate;
    public ?string $modDate;
    public ?string $checksum;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * A signature field's details. A value that is missing or empty comes back as null (byteRange as
 * an empty array), so an unsigned field is all nulls. The signer's name, location and contact
 * details and the signature handler (/Filter) are not available.
 */
final readonly class Signature
{
    public ?string $contents;
    /** @var list<array{int, int}> */
    public array $byteRange;
    public ?string $subFilter;
    public ?string $reason;
    public ?string $time;
    public ?int $docMdpPermission;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * Permission flags, as Document::permissions() and effectivePermissions() return them. They are
 * reported, never enforced.
 */
final readonly class Permissions
{
    public bool $print;
    public bool $modify;
    public bool $copy;
    public bool $annotate;
    public bool $fillForms;
    public bool $extractForAccessibility;
    public bool $assemble;
    public bool $printHighQuality;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * A page size in points, as Document::pageSize() returns it.
 */
final readonly class Size
{
    public float $width;
    public float $height;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * One option of a combo box or list box. PDFium does not give the option's export value.
 */
final readonly class FormFieldOption
{
    public string $label;
    public bool $selected;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * The flags of a form field that apply to its type; the others are false.
 */
final readonly class FormFieldFlags
{
    public bool $readOnly;
    public bool $required;
    public bool $noExport;
    public bool $multiline;
    public bool $password;
    public bool $editable;
    public bool $multiSelect;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * One raw packet from a document's /XFA entry. $name keeps the raw bytes from the PDF string
 * (empty for a single-stream /XFA entry) and $content holds the decoded stream bytes.
 */
final readonly class XfaPacket
{
    public string $name;
    public string $content;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * A rectangle in PDF points, with y growing upwards.
 */
final readonly class Rect
{
    public float $left;
    public float $bottom;
    public float $right;
    public float $top;

    /**
     * @throws \ValueError when a side is not finite, $left > $right or $bottom > $top
     */
    public function __construct(float $left, float $bottom, float $right, float $top) {}
}

/**
 * An RGB colour with alpha, each from 0 to 255; alpha 255 is opaque.
 */
final readonly class Color
{
    public int $red;
    public int $green;
    public int $blue;
    public int $alpha;

    /**
     * @throws \ValueError when a component is outside 0..255
     */
    public function __construct(int $red, int $green, int $blue, int $alpha = 255) {}
}



/**
 * One character of a page's text, as TextPage::chars() returns it.
 */
final readonly class Char
{
    public string $text;
    public Rect $box;
    public Rect $looseBox;
    public float $x;
    public float $y;
    public float $fontSize;
    public ?string $fontName;
    public ?int $fontWeight;
    public int $fontFlags;
    public ?Color $fillColor;
    public ?Color $strokeColor;
    public float $angle;
    public bool $generated;
    public bool $hyphen;
    public bool $unicodeMapError;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * Neighbouring characters drawn alike on one line, as TextPage::runs() returns them.
 */
final readonly class TextRun
{
    public string $text;
    public int $index;
    public int $length;
    public Rect $box;
    public Rect $looseBox;
    public float $x;
    public float $y;
    public float $fontSize;
    public float $renderedSize;
    public ?string $fontName;
    public ?int $fontWeight;
    public int $fontFlags;
    public ?Color $fillColor;
    public float $angle;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * One match of TextPage::search().
 */
final readonly class TextMatch
{
    public int $index;
    public int $length;
    public string $text;
    /** @var Rect[] */
    public array $rects;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * A URL written in a page's text, as TextPage::webLinks() returns it.
 */
final readonly class WebLink
{
    public string $url;
    public int $index;
    public int $length;
    /** @var Rect[] */
    public array $rects;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * One entry of the document outline, as Document::bookmarks() returns it.
 */
final readonly class Bookmark
{
    public string $title;
    public bool $open;
    public ?Color $color;
    public bool $italic;
    public bool $bold;
    public ?Destination $destination;
    public ?Action $action;
    /** @var Bookmark[] */
    public array $children;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * A link annotation on a page, as Page::links() and Annotation::link() return it.
 * Coordinates are in points, as TextPage gives them.
 */
final readonly class Link
{
    public Rect $rect;
    /** @var Quad[] */
    public array $quadPoints;
    public ?Destination $destination;
    public ?Action $action;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * The four corners of a quadrilateral, in points.
 */
final readonly class Quad
{
    public float $x1;
    public float $y1;
    public float $x2;
    public float $y2;
    public float $x3;
    public float $y3;
    public float $x4;
    public float $y4;

    /**
     * @throws \ValueError when a coordinate is not finite
     */
    public function __construct(float $x1, float $y1, float $x2, float $y2, float $x3, float $y3, float $x4, float $y4) {}
}

/**
 * A point, with x and y in points and y growing upwards.
 */
final readonly class Point
{
    public float $x;
    public float $y;

    /**
     * @throws \ValueError when a coordinate is not finite
     */
    public function __construct(float $x, float $y) {}
}

/**
 * An annotation's border, in points: the corner radii and the line width.
 */
final readonly class Border
{
    public float $horizontalRadius;
    public float $verticalRadius;
    public float $width;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * Where a bookmark, link, action or named destination leads in this document.
 */
final readonly class Destination
{
    public int $pageIndex;
    public ?string $view;
    /** @var float[] */
    public array $params;
    public ?float $x;
    public ?float $y;
    public ?float $zoom;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * One entry of Document::namedDestinations().
 */
final readonly class NamedDestination
{
    public string $name;
    public ?Destination $destination;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * What a bookmark or link does.
 */
final readonly class Action
{
    public string $type;
    public ?string $uri;
    public ?string $filePath;
    public ?Destination $destination;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * One script, as Document::javaScripts() returns it.
 */
final readonly class JavaScript
{
    public string $name;
    public string $script;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}


/**
 * One page of a Document. It follows its page when pages are deleted, added, copied in or moved,
 * and index() reports where the page is now. Once its page is deleted, or a failed edit leaves its
 * position unknown, every method throws PdfiumException saying so; after a failed edit, load the
 * document again.
 *
 * @strict-properties
 * @not-serializable
 */
final class Page
{
    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}

    /**
     * The page's 0-based position in its document.
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     */
    public function index(): int {}

    /**
     * Width in points of the area where the media box and crop box overlap, after rotation, as the
     * shortest decimal PDFium's float holds (595.28).
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function width(): float {}

    /**
     * Height in points of the area where the media box and crop box overlap, after rotation, as the
     * shortest decimal PDFium's float holds (841.89).
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function height(): float {}

    /**
     * Page rotation in degrees: 0, 90, 180 or 270, including a rotation the page takes from its page
     * tree.
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function rotation(): int {}

    /**
     * Sets the page's rotation to $degrees clockwise, absolute and not added to the current one:
     * 0, 90, 180 or 270. width() and height() follow, also on other Page objects at the same
     * index. The change is written by save() and toString().
     *
     * @throws \ValueError when $degrees is not 0, 90, 180 or 270
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setRotation(int $degrees): void {}

    /**
     * The page's own media box, the paper size, in points, with left <= right and bottom <= top.
     * Returns null when the page has none of its own, also when it takes one from its page tree; see
     * "Inherited page attributes" in the behaviour documentation.
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function mediaBox(): ?Rect {}

    /**
     * Writes the page's own media box as given; other Page objects at the same index report it too.
     * width(), height() and boundingBox() follow; a media box that does not overlap the crop box
     * leaves them 0. The change is written by save() and toString().
     *
     * @throws \ValueError when a side is unset or not finite, or left is not less than right or bottom
     *         not less than top once rounded to floats
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setMediaBox(Rect $box): void {}

    /**
     * The page's own crop box, the part of the page shown and printed, in points, with left <= right
     * and bottom <= top. Returns null when the page has none of its own, also when it takes one from
     * its page tree; see "Inherited page attributes" in the behaviour documentation.
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function cropBox(): ?Rect {}

    /**
     * Writes the page's own crop box as given, without checking that it lies inside the media box;
     * other Page objects at the same index report it too. width(), height() and boundingBox()
     * follow; a crop box that does not overlap the media box leaves them 0. The change is written
     * by save() and toString().
     *
     * @throws \ValueError when a side is unset or not finite, or left is not less than right or bottom
     *         not less than top once rounded to floats
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setCropBox(Rect $box): void {}

    /**
     * The page's own bleed box in points, with left <= right and bottom <= top: for print, the
     * finished page plus the margin printed past it so that colour reaches the cut edge; unset in
     * most files. Returns null when the page has none of its own. It does not affect width() and
     * height().
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function bleedBox(): ?Rect {}

    /**
     * Writes the page's own bleed box as given; other Page objects at the same index report it too.
     * It does not affect width() and height(). The change is written by save() and toString().
     *
     * @throws \ValueError when a side is unset or not finite, or left is not less than right or bottom
     *         not less than top once rounded to floats
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setBleedBox(Rect $box): void {}

    /**
     * The page's own trim box in points, with left <= right and bottom <= top: for print, the
     * finished page after cutting; unset in most files. Returns null when the page has none of its
     * own. It does not affect width() and height().
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function trimBox(): ?Rect {}

    /**
     * Writes the page's own trim box as given; other Page objects at the same index report it too.
     * It does not affect width() and height(). The change is written by save() and toString().
     *
     * @throws \ValueError when a side is unset or not finite, or left is not less than right or bottom
     *         not less than top once rounded to floats
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setTrimBox(Rect $box): void {}

    /**
     * The page's own art box in points, with left <= right and bottom <= top: the page's meaningful
     * content, as its creator marked it; unset in most files. Returns null when the page has none of
     * its own. It does not affect width() and height().
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function artBox(): ?Rect {}

    /**
     * Writes the page's own art box as given; other Page objects at the same index report it too.
     * It does not affect width() and height(). The change is written by save() and toString().
     *
     * @throws \ValueError when a side is unset or not finite, or left is not less than right or bottom
     *         not less than top once rounded to floats
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setArtBox(Rect $box): void {}

    /**
     * The area a viewer shows, in points: where the media box and crop box overlap, before
     * rotation, including boxes the page takes from its page tree; a rectangle of zeros when they
     * don't overlap. It is not the extent of the page's content.
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit, or PDFium cannot read the box
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function boundingBox(): Rect {}


    /**
     * The whole page as UTF-8, with PDFium's line breaks kept as they are.
     *
     * @throws FormatException when PDFium cannot load the page's text
     * @throws MemoryException when the text would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function text(): string {}

    /**
     * Renders the page, on $background if given, transparent if $transparent is true, or white.
     * Each side is max(1, round(points * $dpi / 72)) pixels before rotation, unless $maxWidth or
     * $maxHeight sets the size.
     *
     * @param float|null $dpi resolution, finite, greater than 0 and at most 2400; null means 150, or
     *        whatever fits $maxWidth and $maxHeight when one of them is given
     * @param Rect|null $region render only this area, in points as TextPage gives them (rotation not
     *        applied); the image is that part of the whole-page render, to within a pixel at the edges,
     *        with background outside the page. The 65,500-pixels-a-side and 100,000,000-pixel limits
     *        apply to the region image, not the whole page; the whole page itself must still be at
     *        most 4,194,304 pixels a side
     * @param bool $transparent render on transparent black (alpha 0) instead of white: PNG keeps the
     *        alpha channel; JPEG has none, so it is drawn on white. Ignored for the background
     *        colour when $background is given; with an opaque $format layout (Gray, Bgr, Bgrx) it
     *        still throws ValueError
     * @param bool $annotations draw non-widget annotations. When true (or when $forms is true),
     *        annotations of most types without an appearance stream can get one stored in the
     *        document (and under /NeedAppearances true, Widget streams can be updated too); pass
     *        false without $forms true to leave them undrawn and unchanged
     * @param bool $grayscale render in grey via PDFium's FPDF_GRAYSCALE: Gray format (one channel in
     *        PNG and JPEG) when opaque, or Bgra with equal grey channels (RGBA PNG, RGB JPEG on white)
     *        when $background has alpha below 255 or $transparent is true without $background,
     *        unless $format overrides it
     * @param int $rotation extra clockwise rotation in degrees (0, 90, 180 or 270), added to the
     *        page's own rotation
     * @param Color|null $background background colour; alpha below 255 produces a Bgra bitmap with
     *        straight alpha unless $format picks an opaque layout (which keeps RGB and ignores alpha)
     * @param RenderTarget $target render for on-screen display or for printing (FPDF_PRINTING)
     * @param bool|null $forms draw form widgets; null follows $annotations. true sets up form support
     *        and can generate or replace appearance streams stored in the document (including missing
     *        non-widget streams even when $annotations is false)
     * @param BitmapFormat|null $format explicit output pixel layout; null chooses Bgra when
     *        $background has alpha below 255 or $transparent is true without $background, Gray when
     *        $grayscale is true on an opaque background, or Bgrx otherwise. With $transparent, only
     *        Bgra is allowed
     * @param int|null $maxWidth scale the image, after rotation, to the largest size at most this
     *        many pixels wide, 1 to 65,500. Scales up as well as down and keeps the proportions, to
     *        the nearest pixel. With $region it sizes the region's image. The 2400 DPI limit does
     *        not apply
     * @param int|null $maxHeight the same for the height; with both, the image fits inside both
     *
     * @throws \ValueError when $dpi is at or below 0, above 2400, not finite, or given together with
     *         $maxWidth or $maxHeight, $maxWidth or $maxHeight is outside 1..65500, $rotation is not 0,
     *         90, 180 or 270, $background has a component unset or outside 0..255, the image would
     *         exceed 65,500 pixels a side or 100,000,000 pixels, the whole page would exceed
     *         4,194,304 pixels a side with $region, $region has no width or height, does not overlap
     *         the page, or has a side unset or one its constructor refuses, or $format is opaque
     *         with $transparent
     * @throws MemoryException when the render would not fit under memory_limit, or when PDFium
     *         cannot allocate or fill the bitmap wrapper; the bitmap (4 bytes a
     *         pixel, 3 in Bgr, 1 in Gray) counts against memory_limit for as long as the Bitmap lives,
     *         and the check counts about 7 bytes a pixel in Bgrx, 8 in Bgra, 6 in Bgr and 5 in Gray
     * @throws PdfiumException when the page was deleted from its document, or its position is
     *         unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function render(
        ?float $dpi = null,
        ?Rect $region = null,
        bool $transparent = false,
        bool $annotations = true,
        bool $grayscale = false,
        int $rotation = 0,
        ?Color $background = null,
        RenderTarget $target = RenderTarget::Screen,
        ?bool $forms = null,
        ?BitmapFormat $format = null,
        ?int $maxWidth = null,
        ?int $maxHeight = null,
    ): Bitmap {}


    /**
     * Reads the page's text once and keeps it, for chars(), search() and the other text methods.
     *
     * @throws FormatException when PDFium cannot load the page's text
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function textPage(): TextPage {}



    /**
     * The page's link annotations, in the page's annotation order: back to front.
     *
     * @return Link[]
     * @throws MemoryException when the links would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function links(): array {}




    /**
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function annotationCount(): int {}

    /**
     * Every annotation on the page, in the page's order (back to front), keyed by the index
     * annotation() takes. An entry of a damaged list that is not an annotation is left out, so keys
     * can skip numbers. Each call returns new objects.
     *
     * @return array<int, Annotation>
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function annotations(): array {}

    /**
     * @throws \ValueError when $index is outside 0..annotationCount()-1
     * @throws FormatException when the entry is not an annotation, in a damaged list
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function annotation(int $index): Annotation {}






    /**
     * Adds an annotation of a type such as "Highlight" at the end of the page's list, in place. It
     * has no colour, contents or appearance yet, and its flags are 0 (add FLAG_PRINT for viewers to
     * print it). PDFium creates Text, Link, FreeText, Square, Circle, Highlight, Underline, Squiggly,
     * StrikeOut, Stamp, Ink, Popup and FileAttachment.
     *
     * @throws \ValueError when $type is not a type name type() gives, or is "Unknown", or a side of
     *         $rect is unset or one its constructor refuses, as in one made without it
     * @throws UnsupportedException when PDFium cannot create annotations of that type
     * @throws PdfiumException when PDFium cannot add the annotation, or the page was deleted or its
     *         position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function addAnnotation(string $type, Rect $rect): Annotation {}

    /**
     * Removes an annotation from the page, in place. The annotations after it move down one index,
     * and every Annotation for the removed one throws from then on, unless a damaged page lists it
     * twice (see the behaviour notes). A Widget's form field stays in the document.
     *
     * @throws \ValueError when $index is outside 0..annotationCount()-1
     * @throws PdfiumException when PDFium cannot remove the annotation, or the page was deleted or
     *         its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function removeAnnotation(int $index): void {}

    /**
     * One FormField for every widget on the page, back to front, so a radio group gives one per button.
     * Like render(), this can add appearance streams that save() and toString() then include.
     *
     * @return FormField[]
     * @throws MemoryException when the fields would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function formFields(): array {}


    /**
     * Turns every annotation of the page, form fields and links included, into page content, in place
     * and for good; false when there is nothing to flatten. $forPrint keeps only annotations flagged
     * for printing. FormFields, Annotations and PageImages made earlier then throw. Other Page
     * instances for this page lack the new content, so fetch them again.
     *
     * @throws UnsupportedException when the page was edited and cannot be written back
     * @throws PdfiumException when PDFium cannot flatten the page or write its edits, another Page
     *         refuses the edit, or the page was deleted or its position is unknown
     * @throws FormatException when PDFium cannot load the flattened page again; the Page then throws
     *         FormatException from every method except index(); fetch it again with Document::page()
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function flatten(bool $forPrint = false): bool {}


    /**
     * Draws $xObject on the page, over its content or, with $under, below it. Positions its origin
     * at ($x, $y) in unrotated page points, scales uniformly by $scale, and rotates clockwise by
     * $rotation degrees. Stamping many pages with one PageXObject stores its page once.
     *
     * @throws \ValueError when $xObject belongs to another document, $x, $y or $rotation is not
     *         finite or does not fit in a 32-bit float, or $scale is not finite, not greater than 0,
     *         does not fit in a 32-bit float, or rounds to 0 as one
     * @throws FormatException when the page's object list cannot be read
     * @throws MemoryException when PDFium cannot allocate the form object
     * @throws PdfiumException when the page was deleted from its document, its position is unknown
     *         after a failed edit, it was flattened through another Page sharing its copy, another
     *         Page refuses the edit, or PDFium cannot insert the stamped page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function stamp(
        PageXObject $xObject,
        float $x = 0.0,
        float $y = 0.0,
        float $scale = 1.0,
        float $rotation = 0.0,
        bool $under = false,
    ): void {}

    /**
     * Draws $text at ($x, $y) in unrotated page points (y upwards), over the page's content or, with
     * $under, below it. Uses a standard font named by $font when $fontFile is null, or embeds the
     * TrueType/OpenType font at $fontFile (read through PHP streams) as a CID font for Unicode text.
     * Loaded fonts are cached on the document.
     * Characters missing from the chosen font are not rejected: standard fonts encode them as
     * byte 0xFF (which reads back as U+00FF), and embedded fonts omit them.
     *
     * @throws \ValueError when $text is empty, $fontFile is an empty path, $font is empty when
     *         $fontFile is null, $text is not valid UTF-8, a string contains a null byte, a
     *         coordinate or $rotation is not finite or does not fit in a 32-bit float, $size is
     *         not finite, not greater than 0, does not fit in a 32-bit float, or rounds to 0 as
     *         one, or $color has unset or out-of-range components
     * @throws FileException when $fontFile cannot be read, is too long, or is outside open_basedir
     * @throws FormatException when the font file at $fontFile is empty, 4 GiB or more, or cannot be
     *         loaded, or the page's object list cannot be read
     * @throws MemoryException when $text or $fontFile would not fit under memory_limit, or PDFium
     *         cannot allocate the text object
     * @throws PdfiumException when the page was deleted, its position is unknown, another Page
     *         refuses the edit, the standard font is unknown, or PDFium cannot draw the text
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function drawText(
        string $text,
        float $x,
        float $y,
        float $size = 12.0,
        ?Color $color = null,
        string $font = 'Helvetica',
        ?string $fontFile = null,
        float $rotation = 0.0,
        bool $invisible = false,
        bool $under = false,
    ): void {}

    /**
     * Returns the width of $text in points at $size using $font (or the TrueType/OpenType font at
     * $fontFile, read through PHP streams). Shares the document's font cache with drawText() and
     * does not edit the page. Returns 0.0 for an empty string; characters missing from the font
     * contribute 0.0 (or their fallback width in standard fonts).
     *
     * @throws \ValueError when $fontFile is an empty path, $font is empty when $fontFile is null,
     *         $text is not valid UTF-8, a string contains a null byte, or $size is not finite, not
     *         greater than 0, does not fit in a 32-bit float, or rounds to 0 as one
     * @throws FileException when $fontFile cannot be read, is too long, or is outside open_basedir
     * @throws FormatException when the font file at $fontFile is empty, 4 GiB or more, or cannot be loaded
     * @throws MemoryException when $fontFile would not fit under memory_limit
     * @throws \ArithmeticError when the summed width is not finite
     * @throws PdfiumException when the page was deleted, its position is unknown, or the standard
     *         font is unknown
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function measureText(
        string $text,
        float $size = 12.0,
        string $font = 'Helvetica',
        ?string $fontFile = null,
    ): float {}

    /**
     * Draws $rect, given in unrotated page points, over the page's content or, with $under, below
     * it. $fill paints its inside and $stroke its outline, $strokeWidth points wide. A rectangle of
     * zero width or height is accepted. Content it covers stays in the file.
     *
     * @throws \ValueError when $fill and $stroke are both null, a side of $rect is unset, not
     *         finite or out of order, a side, the width or the height does not fit in a 32-bit
     *         float, $strokeWidth is not finite, not greater than 0, does not fit in a 32-bit
     *         float, or rounds to 0 as one, or a colour has unset or out-of-range components
     * @throws FormatException when the page's object list cannot be read
     * @throws MemoryException when PDFium cannot allocate the path object
     * @throws PdfiumException when the page was deleted, its position is unknown, it was flattened
     *         through another Page, another Page holds edits or wrote it back, or PDFium cannot
     *         draw the rectangle
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function drawRect(
        Rect $rect,
        ?Color $fill = null,
        ?Color $stroke = null,
        float $strokeWidth = 1.0,
        bool $under = false,
    ): void {}

    /**
     * Draws $image, a Bitmap or a path to a JPEG or PNG file read through PHP streams, over the
     * page's content or, with $under, below it. Its bottom left corner goes to ($x, $y) in
     * unrotated page points, and it rotates clockwise about that point by $rotation degrees.
     * With neither $width nor $height, one image pixel is one point; with one of them, the other
     * keeps the pixel ratio; both stretch the image. JPEG files are embedded without re-encoding
     * and their EXIF orientation is not applied.
     *
     * @throws \ValueError when $image is an empty path or a path with a null byte, $x, $y or
     *         $rotation is not finite or does not fit in a 32-bit float, or $width, $height or the
     *         size worked out from them is not finite, not greater than 0, does not fit in a
     *         32-bit float, or rounds to 0 as one
     * @throws UnsupportedException when the file is a PNG and the extension was built without PNG
     *         support
     * @throws FileException when the path cannot be read, is too long, or is outside open_basedir
     * @throws FormatException when the file is empty, not a recognised JPEG or PNG, is corrupted,
     *         is a JPEG of 2 GiB or more or with a side above 65,500 pixels, or is a PNG outside
     *         Bitmap dimension limits, or the page's object list cannot be read
     * @throws MemoryException when the file or decoding a PNG does not fit under memory_limit, or
     *         PDFium or libpng runs out of memory
     * @throws PdfiumException when the page was deleted, its position is unknown, it was flattened
     *         through another Page, another Page holds edits or wrote it back, or PDFium cannot
     *         draw the image
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function drawImage(
        Bitmap|string $image,
        float $x,
        float $y,
        ?float $width = null,
        ?float $height = null,
        float $rotation = 0.0,
        bool $under = false,
    ): void {}

    /**
     * Draws a straight line from ($x1, $y1) to ($x2, $y2), given in unrotated page points, over the
     * page's content or, with $under, below it. A null $color is black.
     *
     * @throws \ValueError when a coordinate is not finite or does not fit in a 32-bit float, $width
     *         is not finite, not greater than 0, does not fit in a 32-bit float, or rounds to 0 as
     *         one, or $color has unset or out-of-range components
     * @throws FormatException when the page's object list cannot be read
     * @throws MemoryException when PDFium cannot allocate the path object
     * @throws PdfiumException when the page was deleted, its position is unknown, it was flattened
     *         through another Page, another Page holds edits or wrote it back, or PDFium cannot
     *         draw the line
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function drawLine(
        float $x1,
        float $y1,
        float $x2,
        float $y2,
        ?Color $color = null,
        float $width = 1.0,
        bool $under = false,
    ): void {}

    /**
     * Every image object on the page, including images inside form XObjects (up to 100 levels
     * deep), in drawing order.
     *
     * @return list<PageImage>
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws PdfiumException when the page was deleted, its position is unknown, or it was
     *         flattened through another Page sharing its copy
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function images(): array {}

    /**
     * The fonts that text on the page uses, including text inside form XObjects (up to 100 levels
     * deep), in the order text first uses them. A font the page only lists in its resources is left
     * out.
     *
     * @return list<Font>
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws PdfiumException when the page was deleted, its position is unknown, or it was
     *         flattened through another Page sharing its copy
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function fonts(): array {}

}

/**
 * An annotation on a page. It keeps its page and document alive. Two objects for the same
 * annotation see each other's changes, but are not ==; compare index(). Once the annotation is
 * removed from its page, or its page is flattened, every method throws. It follows its page when
 * pages are moved, added or deleted, and throws as the Page's methods do once the page is deleted
 * or its position unknown.
 *
 * @strict-properties
 * @not-serializable
 */
final class Annotation
{
    /**
     * @var int
     */
    public const FLAG_INVISIBLE = 1;
    /**
     * @var int
     */
    public const FLAG_HIDDEN = 2;
    /**
     * @var int
     */
    public const FLAG_PRINT = 4;
    /**
     * @var int
     */
    public const FLAG_NO_ZOOM = 8;
    /**
     * @var int
     */
    public const FLAG_NO_ROTATE = 16;
    /**
     * @var int
     */
    public const FLAG_NO_VIEW = 32;
    /**
     * @var int
     */
    public const FLAG_READ_ONLY = 64;
    /**
     * @var int
     */
    public const FLAG_LOCKED = 128;
    /**
     * @var int
     */
    public const FLAG_TOGGLE_NO_VIEW = 256;


    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}

    /**
     * The annotation's current position on its page, starting at 0; for one a damaged page lists
     * twice, the first.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function index(): int {}

    /**
     * The PDF subtype name, such as "Text", "Highlight" or "Widget"; "Unknown" for a subtype
     * PDFium does not know.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function type(): string {}

    /**
     * The annotation's rectangle in points, with left below right and bottom below top. PDFium gives
     * 0, 0, 0, 0 for an annotation without one; null when PDFium cannot read it.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function rect(): ?Rect {}

    /**
     * Moves or resizes the annotation, in place. An appearance stream stays, and render() draws it
     * in the new rectangle, except for a Highlight, Underline, Squiggly or StrikeOut whose appearance
     * PDFium generated: that one is drawn at its quad points, so change those too, and call
     * clearAppearance() for the next render() to draw them.
     *
     * @throws \ValueError when a side of $rect is unset or one its constructor refuses, as in one made
     *         without it
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses the
     *         rectangle
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setRect(Rect $rect): void {}

    /**
     * The annotation flags, a combination of the FLAG_* constants.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function flags(): int {}

    /**
     * Replaces the annotation flags with $flags, a combination of the FLAG_* constants; other bits
     * are written as given.
     *
     * @throws \ValueError when $flags is outside 0..4294967295
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses the
     *         flags
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setFlags(int $flags): void {}

    /**
     * The colour (/C), with /CA as alpha; without /C, yellow for a Highlight and black for other types.
     * A component far above 1 may read as 0. Null while the annotation has a normal appearance stream.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function color(): ?Color {}

    /**
     * The interior colour (/IC), read as color() reads /C; null while the annotation has a normal
     * appearance stream.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function interiorColor(): ?Color {}

    /**
     * Sets the colour (/C) and the opacity (/CA). Throws while the annotation has a normal appearance
     * stream, which most types get from a render(). Call clearAppearance() first; render() then
     * generates a new one for most types, and the rest, such as a Stamp, draw nothing.
     *
     * @throws \ValueError when a component is outside 0..255
     * @throws PdfiumException when the annotation was removed from its page, the annotation has a
     *         normal appearance stream, or PDFium refuses the colour
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setColor(int $red, int $green, int $blue, int $alpha = 255): void {}

    /**
     * Sets the interior colour (/IC) and the opacity (/CA), as setColor() does. Both colours share
     * /CA, so $alpha, 255 by default, replaces an opacity setColor() set.
     *
     * @throws \ValueError when a component is outside 0..255
     * @throws PdfiumException when the annotation was removed from its page, the annotation has a
     *         normal appearance stream, or PDFium refuses the colour
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setInteriorColor(int $red, int $green, int $blue, int $alpha = 255): void {}

    /**
     * The font colour from the default appearance (/DA) of a FreeText or Widget annotation, with
     * alpha 255; falls back to /AcroForm /DA when the annotation has none, and defaults to black
     * on a FreeText with neither. Converts greyscale and CMYK colours to RGB. Sets up form
     * support for the document. Null when unset.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function fontColor(): ?Color {}

    /**
     * Sets the font colour of a FreeText annotation in its default appearance (/DA) and removes any
     * existing appearance stream (/AP), so render() regenerates it; render the page before saving
     * if viewers need one. Sets up form support for the document. PDFium refuses other subtypes,
     * including Widget.
     *
     * @throws \ValueError when a component is outside 0..255
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses the
     *         font colour (such as on a non-FreeText annotation)
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setFontColor(int $red, int $green, int $blue): void {}

    /**
     * The border (/Border); null when the annotation has none or it has fewer than three numbers.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function border(): ?Border {}

    /**
     * Sets the border (/Border), in points. Also removes the appearance streams of every mode; render()
     * generates a new one for most types, and the rest, such as a Stamp, then draw nothing.
     *
     * @throws \ValueError when a value is not finite or is negative
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses the
     *         border
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setBorder(float $horizontalRadius, float $verticalRadius, float $width): void {}

    /**
     * The quad points of a Highlight, Underline, Squiggly, StrikeOut or Link annotation: the areas it
     * covers. Empty when it has none.
     *
     * @return Quad[]
     * @throws PdfiumException when the annotation was removed from its page
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function quadPoints(): array {}

    /**
     * Appends an area to the quad points of a Highlight, Underline, Squiggly, StrikeOut or Link
     * annotation. While the annotation has an appearance stream, render() keeps drawing it; the
     * area shows after clearAppearance().
     *
     * @throws \ValueError when a corner of $quad is unset or not finite, as in one made without its
     *         constructor
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses: the
     *         type has no quad points
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function addQuadPoints(Quad $quad): void {}

    /**
     * Replaces the area at $index in the quad points. PDFium has no call to remove one. While the
     * annotation has an appearance stream, render() keeps drawing it; the new area shows after
     * clearAppearance().
     *
     * @throws \ValueError when $index is outside 0..count(quadPoints())-1, or a corner of $quad is
     *         unset or not finite
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses: the
     *         type has no quad points
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setQuadPoints(int $index, Quad $quad): void {}

    /**
     * The vertices (/Vertices) of a Polygon or PolyLine annotation; empty for other types.
     *
     * @return Point[]
     * @throws PdfiumException when the annotation was removed from its page
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function vertices(): array {}

    /**
     * The start and end points (/L) of a Line annotation, in that order; null for other types and for
     * a Line without a valid /L.
     *
     * @return Point[]|null
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function line(): ?array {}

    /**
     * The strokes (/InkList) of an Ink annotation, as one list of points per stroke; empty for other
     * types.
     *
     * @return Point[][]
     * @throws PdfiumException when the annotation was removed from its page
     * @throws MemoryException when the strokes would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function inkStrokes(): array {}

    /**
     * Adds a stroke to an Ink annotation and returns its index in inkStrokes(). While the annotation
     * has an appearance stream, render() keeps drawing it; the stroke shows after
     * clearAppearance().
     *
     * @param Point[] $points
     * @throws \ValueError when $points is empty, or a point has a coordinate unset or not finite
     * @throws \TypeError when an element of $points is not a Point
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses: it is
     *         not an Ink annotation
     * @throws MemoryException when the points would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function addInkStroke(array $points): int {}

    /**
     * Removes every stroke of an Ink annotation. An appearance stream stays, and render() keeps
     * drawing the old strokes until clearAppearance().
     *
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses: it is
     *         not an Ink annotation
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function removeInkStrokes(): void {}

    /**
     * Whether the annotation's dictionary has the key, such as "Contents".
     *
     * @throws \ValueError when $key is empty or contains a null byte
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function hasKey(string $key): bool {}

    /**
     * The type of the key's value: "Boolean", "Number", "String", "Name", "Array", "Dictionary",
     * "Stream", "Null", "Reference", or "Unknown" when the key is missing.
     *
     * @throws \ValueError when $key is empty or contains a null byte
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function valueType(string $key): string {}

    /**
     * The key's string or name value as UTF-8, such as "Contents", "T" (the author), "M" (the
     * modification date) or "NM"; null when the key is missing, empty or of another type.
     *
     * @throws \ValueError when $key is empty or contains a null byte
     * @throws PdfiumException when the annotation was removed from its page
     * @throws MemoryException when the value would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function stringValue(string $key): ?string {}

    /**
     * The key's number value; null when the key is missing or not a number.
     *
     * @throws \ValueError when $key is empty or contains a null byte
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function numberValue(string $key): ?float {}

    /**
     * The annotation the key points to, such as "Popup" (a markup annotation's pop-up) or "IRT"
     * (the annotation a reply answers), as a new Annotation; it follows one step only. Null when
     * the key is missing or not a dictionary, when that annotation is not in this page's annotation
     * list, or when the dictionary has no /Type /Annot (optional in PDF).
     *
     * @throws \ValueError when $key is empty or contains a null byte
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function linkedAnnotation(string $key): ?Annotation {}

    /**
     * Sets the key, such as "Contents" or "T" (the author), to a string, replacing its value. PDFium
     * cannot remove a key or write another type, so a name key such as "Subtype" then holds a string
     * PDFium ignores (type() gives "Unknown"). "FS" replaces a FileAttachment's file, as
     * setAttachment() does. Text that holds U+001B, or starts with þÿ, ÿþ or ï»¿ and has only
     * characters PDF stores as single bytes, is stored as given but does not read back as written.
     *
     * @throws \ValueError when $key is empty or contains a null byte, or $value is not valid UTF-8
     *         or contains a null byte
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses the
     *         value
     * @throws MemoryException when the value would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setStringValue(string $key, string $value): void {}



    /**
     * Removes the annotation's appearance streams. The next render() generates a new normal
     * appearance for most types; the rest, such as a Stamp, are left with none and draw nothing.
     *
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function clearAppearance(): void {}








    /**
     * The link of a Link annotation, the same Link that Page::links() gives for it; null for any
     * other type.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws MemoryException when the link would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function link(): ?Link {}

    /**
     * Makes a Link annotation open this URI, replacing its action. A /Dest it had stays, so another
     * viewer may still follow that. Keep the URI to ASCII and percent-encode other characters.
     *
     * @throws \ValueError when $uri is empty or contains a null byte
     * @throws PdfiumException when the annotation was removed from its page, or it is not a Link
     *         annotation
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setUri(string $uri): void {}

    /**
     * The file of a FileAttachment annotation; null when it has none, and for any other type. The file
     * need not be in the document's attachment list; this Attachment is the annotation's own and has
     * no index.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function attachment(): ?Attachment {}

    /**
     * Embeds a file in a FileAttachment annotation, in place, replacing its file; PDFium sets the
     * size, creation date and checksum. An Attachment fetched earlier from this annotation reads
     * the new file.
     *
     * @throws \ValueError when $name is empty; $name or $description is not valid UTF-8, contains a
     *         null byte or the escape character, or starts with what a PDF reader would take for a
     *         byte order mark; or $contents is 2 GiB or more, more than PDFium can store
     * @throws PdfiumException when the annotation was removed from its page, or it is not a
     *         FileAttachment annotation; or when PDFium cannot store the contents or description,
     *         in which case the annotation's previous file is gone too
     * @throws MemoryException when the name or description would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setAttachment(string $name, string $contents, ?string $description = null): Attachment {}

    /**
     * Removes the annotation from its page, as Page::removeAnnotation() does with its index; every
     * object for it throws from then on. If a damaged page lists it twice, the first entry goes and
     * only this object throws.
     *
     * @throws PdfiumException when the annotation was already removed from its page, or PDFium
     *         cannot remove it
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function remove(): void {}
}

/**
 * A file embedded in the document. It keeps the document alive. Once a file is added to or deleted
 * from the document, it is stale: every method throws; fetch it again.
 *
 * One from Annotation::attachment() or setAttachment() is that annotation's own file, separate from
 * the document's list; it keeps the annotation alive and its index() throws. It reads the
 * annotation's current file on every call, also after setAttachment() or
 * Annotation::setStringValue("FS", ...), and throws once its annotation is removed, its page is
 * deleted, or it has no file. Adding or deleting a document file does not affect it.
 *
 * @strict-properties
 * @not-serializable
 */
final class Attachment
{
    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}

    /**
     * The attachment's position in its document, starting at 0. For one addAttachment() returned,
     * each call searches the list, so keep the result.
     *
     * @throws PdfiumException when the document's attachments changed since it was fetched, or PDFium
     *         cannot find it in a damaged list, or the file belongs to an annotation
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function index(): int {}

    /**
     * The file name the entry gives, as UTF-8; empty when it gives none. It can differ from the key
     * the list is sorted by, which PDFium does not show.
     *
     * @throws PdfiumException when the document's attachments changed since it was fetched; for an
     *         annotation's file, when its annotation was removed or its page deleted, or PDFium
     *         cannot find the file
     * @throws MemoryException when the name would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function name(): string {}

    /**
     * The file's bytes, decoded; when PDFium cannot decode the file, the bytes as stored. Null when
     * there is no embedded file PDFium can read, for example when the entry only points to a file
     * outside the PDF.
     *
     * @throws PdfiumException when the document's attachments changed since it was fetched, or
     *         reading the file fails partway; for an annotation's file, also when its annotation
     *         was removed or its page deleted, or PDFium cannot find the file
     * @throws MemoryException when the file would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function contents(): ?string {}

    /**
     * @throws PdfiumException when the document's attachments changed since it was fetched; for an
     *         annotation's file, when its annotation was removed or its page deleted, or PDFium
     *         cannot find the file
     * @throws MemoryException when an entry would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function metadata(): AttachmentMetadata {}

    /**
     * Replaces the file's bytes, keeping its name, description, AFRelationship and place in the
     * list; other Attachment objects for the file read the new bytes. PDFium writes new /Params
     * with only Size, CreationDate (local time) and CheckSum, and drops the MIME subtype;
     * setStringValue() can put ModDate back. An attachment that stores only a Unicode file name
     * (/UF without /F) then reads as having no embedded file.
     *
     * @throws \ValueError when $contents is 2 GiB or more, more than PDFium can store
     * @throws PdfiumException when the document's attachments changed since it was fetched, or
     *         PDFium refuses, as for an entry that is only a file name string; for an annotation's
     *         file, also when its annotation was removed or its page deleted, or PDFium cannot find
     *         the file
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setContents(string $contents): void {}

    /**
     * Replaces the file's description; an empty one reads back as null from metadata().
     *
     * @throws \ValueError when $description is not valid UTF-8, contains a null byte or the escape
     *         character, or starts with what a PDF reader would take for a byte order mark
     * @throws PdfiumException when the document's attachments changed since it was fetched, or
     *         PDFium refuses, as for an entry that is only a file name string; for an annotation's
     *         file, also when its annotation was removed or its page deleted, or PDFium cannot find
     *         the file
     * @throws MemoryException when the description would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setDescription(string $description): void {}

    /**
     * Whether the embedded file's /Params dictionary has the key, such as "Size", "CreationDate",
     * "ModDate" or "CheckSum". It sees only /Params, not the file entry's own keys such as Desc; an
     * entry with no embedded file has no keys.
     *
     * @throws \ValueError when $key is empty or contains a null byte
     * @throws PdfiumException when the document's attachments changed since it was fetched; for an
     *         annotation's file, when its annotation was removed or its page deleted, or PDFium
     *         cannot find the file
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function hasKey(string $key): bool {}

    /**
     * The type of the key's value in /Params: "Boolean", "Number", "String", "Name", "Array",
     * "Dictionary", "Stream", "Null", "Reference", or "Unknown" when the key is missing.
     *
     * @throws \ValueError when $key is empty or contains a null byte
     * @throws PdfiumException when the document's attachments changed since it was fetched; for an
     *         annotation's file, when its annotation was removed or its page deleted, or PDFium
     *         cannot find the file
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function valueType(string $key): string {}

    /**
     * The key's string or name value in /Params, as UTF-8; null when the key is missing, the value
     * is empty, or it is of another type, such as the numeric "Size". A "CheckSum" stored as a hex
     * string comes back as upper-case hex digits in angle brackets, or "<>" when there are no
     * digits.
     *
     * @throws \ValueError when $key is empty or contains a null byte
     * @throws PdfiumException when the document's attachments changed since it was fetched; for an
     *         annotation's file, when its annotation was removed or its page deleted, or PDFium
     *         cannot find the file
     * @throws MemoryException when the value would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function stringValue(string $key): ?string {}

    /**
     * Sets the key in /Params to a string, replacing its value; a key that held a number, such as
     * "Size", then holds a string. For "CheckSum", PDFium reads $value up to the first >, keeps its
     * hex digits, pads an odd count with 0 and stores them as a hex string. Text that holds U+001B,
     * or starts with þÿ, ÿþ or ï»¿ and has only characters PDF stores as single bytes, is stored as
     * given but does not read back as written.
     *
     * @throws \ValueError when $key is empty or contains a null byte, or $value is not valid UTF-8
     *         or contains a null byte
     * @throws PdfiumException when the document's attachments changed since it was fetched, or the
     *         entry has no embedded file or the file has no /Params dictionary; for an annotation's
     *         file, also when its annotation was removed or its page deleted, or PDFium cannot find
     *         the file
     * @throws MemoryException when the value would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setStringValue(string $key, string $value): void {}
}


/**
 * The kind of form a document has.
 */
enum FormType
{
    case None;
    case AcroForm;
    case XfaFull;
    case XfaForeground;
}

/**
 * The type of a form field. A type PDFium reports that is not listed here is Unknown.
 */
enum FormFieldType
{
    case Unknown;
    case PushButton;
    case Checkbox;
    case RadioButton;
    case ComboBox;
    case ListBox;
    case Text;
    case Signature;
}

/**
 * The events of a form field's additional-actions JavaScript (/AA).
 */
enum FieldEvent
{
    case Keystroke;
    case Format;
    case Validate;
    case Calculate;
}

/**
 * One widget of a form field, from Page::formFields(). It keeps its page and
 * document alive. Every method throws PdfiumException once its widget is removed from the page or its
 * page is flattened; removing other annotations does not affect it. It follows its page when pages
 * are moved, added or deleted, and throws as the Page's methods do once the page is deleted or its
 * position unknown.
 *
 * @strict-properties
 * @not-serializable
 */
final class FormField
{
    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}

    /**
     * The field's fully qualified name, as UTF-8, such as "parent.notes"; empty when it has none.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws MemoryException when the name would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function name(): string {}

    /**
     * The field's tooltip (/TU), as UTF-8; null when it has none.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws MemoryException when the text would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function alternateName(): ?string {}

    /**
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function type(): FormFieldType {}

    /**
     * The value exactly as PDFium reports it, as UTF-8; empty when there is none. For a combo box it is
     * the selected option's export value, for a list box only the first selected option's, and for a
     * checkbox or radio group the checked button's export value or "Off".
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws MemoryException when the value would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function value(): string {}

    /**
     * What the field's value is when this button is checked, as UTF-8. Null for any other field type,
     * and when the button gives none.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws MemoryException when the value would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function exportValue(): ?string {}

    /**
     * Whether this checkbox or radio button is checked; false for any other field type.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function isChecked(): bool {}

    /**
     * The widget's rectangle on its page, in points.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function rect(): Rect {}

    /**
     * This widget's place among the field's widgets, starting at 0.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened;
     *         or when PDFium cannot read the field's group
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function controlIndex(): int {}

    /**
     * The number of widgets the field has.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened;
     *         or when PDFium cannot read the field's group
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function controlCount(): int {}

    /**
     * The options of a combo box or list box, in order, with which are selected; an empty array for
     * any other type.
     *
     * @return FormFieldOption[]
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws MemoryException when the options would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function options(): array {}

    /**
     * The field's flags, limited to those that apply to its type.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function flags(): FormFieldFlags {}

    /**
     * Updates the given flags of the field in place, leaving null arguments unchanged and
     * preserving flags that are not exposed on FormFieldFlags (such as Comb or subtype bits).
     * Changes apply to every widget that shares the field, such as a radio group. Does not enforce
     * document permissions.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened;
     *         when a type-specific flag does not apply to this field's type; or when PDFium refuses
     *         to update the flags (such as an orphan widget)
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setFlags(
        ?bool $readOnly = null,
        ?bool $required = null,
        ?bool $noExport = null,
        ?bool $multiline = null,
        ?bool $password = null,
        ?bool $editable = null,
        ?bool $multiSelect = null,
    ): void {}

    /**
     * The font size from the field's default appearance (/DA), or the document's /AcroForm /DA when
     * the field has none, in points. 0.0 means auto-size, and PDFium also returns 0.0 when the
     * chosen /DA sets no size or neither is present. Null when PDFium cannot read it (such as an
     * orphan widget) or the value is not finite.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function fontSize(): ?float {}

    /**
     * The font colour from the field's default appearance (/DA), or the document's /AcroForm /DA
     * when the field has none, with alpha 255. Converts greyscale and CMYK colours to RGB. Null
     * when the chosen /DA sets no colour or neither is present.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function fontColor(): ?Color {}

    /**
     * The JavaScript attached to one of the field's additional actions (/AA), as UTF-8, including
     * scripts inherited from a parent field. Never executes the script. Null when the field has no
     * script for that event or the script is empty.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws MemoryException when the script would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function script(FieldEvent $event): ?string {}

    /**
     * Sets the text of a text field or an editable combo box, as if a user typed it; "" clears it. PDFium
     * cuts text at the field's /MaxLen, changes read-only fields, runs no scripts and stores characters
     * above U+FFFF wrongly, so check value() when it matters.
     *
     * @throws \ValueError when $value is not valid UTF-8 or contains a null byte
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened;
     *         when it is not a text field or editable combo box; or when PDFium refuses to edit it
     * @throws MemoryException when the text would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setValue(string $value): void {}

    /**
     * Checks or unchecks a checkbox or radio button, as if a user clicked it; nothing happens when it is
     * already in that state. PDFium does not change a read-only button or uncheck a radio button, so
     * those throw.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened;
     *         when the field is not a checkbox or radio button; or when PDFium did not leave the
     *         button in the requested state
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function setChecked(bool $checked = true): void {}

    /**
     * Selects or deselects one option of a combo box or list box, as if a user picked it. It replaces the
     * selection, except in a multiSelect list box; PDFium does not deselect a combo box's option, so that
     * throws. PDFium changes read-only fields too.
     *
     * @throws \ValueError when $option is not an option index of the field
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened;
     *         when the field is not a combo box or list box; or when PDFium refuses to change the
     *         selection
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function select(int $option, bool $selected = true): void {}
}

/**
 * The page's text as PDFium read it once. It keeps its page and document alive, and its methods
 * throw as the Page's do once the page is deleted or its position unknown.
 *
 * @strict-properties
 * @not-serializable
 */
final class TextPage
{
    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}

    /**
     * The same as Page::text().
     *
     * @throws MemoryException when the text would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function text(): string {}

    /**
     * The number of characters: the size of chars().
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function charCount(): int {}

    /**
     * The characters of text(), in the same order: all of them, or $length of them from the character
     * index $start, fewer when the text ends first; a null $length means every character from $start.
     * The character index is the one runs(), search() and webLinks() use; the returned list
     * starts at 0 for the character at $start. PDFium counts a character outside the Basic Multilingual
     * Plane as two; the second one's text is empty.
     *
     * @return Char[]
     * @throws \ValueError when $start is outside 0..charCount() or $length is negative
     * @throws MemoryException when the characters would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function chars(int $start = 0, ?int $length = null): array {}

    /**
     * The characters of text() in runs: neighbouring characters drawn alike on one line, in the same
     * order. A run ends at a line break, a tab, a wide gap, a step back, or a change of baseline, style
     * or direction.
     *
     * @return TextRun[]
     * @throws MemoryException when the runs would not fit under memory_limit
     * @throws PdfiumException when the page was deleted, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function runs(): array {}



    /**
     * The text of the characters whose centre is inside the rectangle or on its edge, as UTF-8.
     *
     * @throws \ValueError when a side of $rect is unset or one its constructor refuses, as in one made without it
     * @throws MemoryException when the text would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function textIn(Rect $rect): string {}

    /**
     * textIn() for every rectangle, reading the page's characters once: far faster than one textIn()
     * call per rectangle.
     *
     * @param Rect[] $rects
     * @return string[] under the keys of $rects
     * @throws \TypeError when $rects holds anything but a Rect
     * @throws \ValueError when a side of a rectangle is unset or one its constructor refuses, as in one made
     *         without it
     * @throws MemoryException when the texts would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function textInEach(array $rects): array {}

    /**
     * Every match of $needle in text(), in order.
     *
     * @param bool $matchCase without it, case is ignored for every alphabet in the Basic Multilingual
     *        Plane, one character for one: "ß" does not match "SS"
     * @param bool $wholeWord only matches that, where they start or end with a letter, combining
     *        mark or digit, have no other one right before or after them; the characters of scripts
     *        written without spaces between words, such as Chinese, Japanese and Thai, do not count
     *        as letters
     * @param bool $overlapping look for the next match from the second character of the last one,
     *        not from after its end
     * @return TextMatch[]
     * @throws \ValueError when $needle is empty, not valid UTF-8 or contains a null byte
     * @throws MemoryException when the matches would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function search(string $needle, bool $matchCase = false, bool $wholeWord = false, bool $overlapping = false): array {}

    /**
     * The http, https and www URLs and the email addresses written in the text, which PDFium finds
     * by their shape; link annotations are not included: Page::links() gives those.
     *
     * @return WebLink[]
     * @throws MemoryException when the links would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function webLinks(): array {}
}

/**
 * @strict-properties
 * @not-serializable
 */
final class PageIterator implements \Iterator
{
    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}

    /**
     * The page at the current position, loaded on the first call and again when an edit has deleted
     * it, moved it away from key() or left its position unknown. A Page returned earlier keeps
     * following its own page.
     *
     * @throws PdfiumException when the iterator is past the last page
     * @throws FormatException when PDFium cannot load the page
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function current(): Page {}

    public function key(): int {}

    public function next(): void {}

    public function rewind(): void {}

    /**
     * Whether the iterator is on a page.
     *
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function valid(): bool {}
}

/**
 * Whether a page is rendered for on-screen display or for printing.
 */
enum RenderTarget
{
    case Screen;
    case Print;
}

/**
 * The pixel layout of a Bitmap, matching PDFium's FPDFBitmap_* formats (bytes per pixel, top row
 * first, left to right).
 */
enum BitmapFormat
{
    case Gray;
    case Bgr;
    case Bgrx;
    case Bgra;
}

/**
 * @strict-properties
 * @not-serializable
 */
final class Bitmap
{
    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}



    /**
     * Decodes a PNG from bytes into a tightly packed 8-bit bitmap. Greyscale (1, 2, 4, 8 or 16-bit)
     * without alpha or tRNS becomes Gray; RGB (8 or 16-bit) or opaque palette becomes Bgr; RGBA,
     * greyscale with alpha, or any PNG with tRNS becomes Bgra with straight alpha. Handles Adam7
     * interlacing; applies no gamma or ICC conversion.
     *
     * @throws \ValueError when $bytes is empty
     * @throws UnsupportedException when the extension was built without PNG support
     * @throws FormatException when $bytes is not a valid PNG or its dimensions are outside
     *         1..65,500 per side or exceed 100,000,000 pixels
     * @throws MemoryException when the decoded bitmap and row pointers would not fit under
     *         memory_limit, or libpng fails to allocate its reader
     */
    public static function fromPngString(string $bytes): Bitmap {}


    /**
     * Decodes a JPEG from bytes into a tightly packed 8-bit bitmap. Greyscale becomes Gray;
     * CMYK/YCCK and RGB/YCbCr become Bgr (honouring Adobe APP14 inversion for CMYK/YCCK). EXIF
     * orientation is not applied.
     *
     * @throws \ValueError when $bytes is empty
     * @throws UnsupportedException when the extension was built without JPEG support
     * @throws FormatException when $bytes is not a valid JPEG, has more than 500 scans, or its
     *         dimensions are outside 1..65,500 per side or exceed 100,000,000 pixels
     * @throws MemoryException when the decoded bitmap or temporary decode buffers would not fit
     *         under memory_limit, or a decode size overflows
     */
    public static function fromJpegString(string $bytes): Bitmap {}


    public function width(): int {}

    public function height(): int {}

    public function format(): BitmapFormat {}

    /**
     * Bytes per row in pixels(), at least width() times the format's bytes per pixel.
     */
    public function stride(): int {}

    /**
     * A copy of the raw pixel buffer, top row first, with any row stride padding kept.
     *
     * @throws MemoryException when the copy would not fit under memory_limit
     */
    public function pixels(): string {}


    /**
     * Converts a bitmap pixel coordinate (top-left origin) to unrotated PDF page points, as
     * TextPage uses them, from the transform snapshotted when Page::render() created the bitmap.
     * Returns null on bitmaps not created by Page::render(), or if the page is empty or the
     * render transform is not invertible. Does not clamp out-of-bounds coordinates.
     *
     * @throws \ValueError when $x or $y is not finite
     * @throws \ArithmeticError when the result is not finite
     */
    public function toPage(float $x, float $y): ?Point {}

    /**
     * Converts an unrotated PDF page point to rounded integer bitmap pixel coordinates [x, y]
     * (top-left origin), from the transform snapshotted when Page::render() created the bitmap.
     * Returns null on bitmaps not created by Page::render(), or if the page is empty or the render
     * transform is not invertible. Does not clamp out-of-bounds coordinates.
     * Rounds to the nearest pixel corner as PDFium's
     * FPDF_PageToDevice() does, so a point in the right or bottom half of a pixel gives the next
     * pixel, and a point on the right or bottom edge of the bitmap gives its width or height,
     * one past the last pixel: clamp the result before indexing pixels().
     *
     * @return array{int, int}|null
     * @throws \ValueError when $x or $y is not finite
     * @throws \ArithmeticError when the result is not finite or does not fit in an integer
     */
    public function toPixel(float $x, float $y): ?array {}

    /**
     * 8-bit PNG: RGB for Bgr and Bgrx, RGBA for Bgra, grey for Gray.
     *
     * @throws UnsupportedException when the extension was built without PNG support
     * @throws MemoryException when the PNG would not fit under memory_limit, or libpng fails to
     *         allocate its writer
     * @throws PdfiumException when encoding fails
     */
    public function toPng(): string {}

    /**
     * 8-bit JPEG: grey for Gray, RGB otherwise; Bgra is drawn on white.
     *
     * @throws \ValueError when $quality is outside 1..100
     * @throws UnsupportedException when the extension was built without JPEG support
     * @throws MemoryException when the JPEG would not fit under memory_limit
     * @throws PdfiumException when encoding fails
     */
    public function toJpeg(int $quality = 85): string {}

    /**
     * Writes through PHP streams, so open_basedir and stream wrappers apply.
     *
     * @throws \ValueError when $path is empty or contains a null byte
     * @throws UnsupportedException when the extension was built without PNG support
     * @throws FileException when $path cannot be written, or could only be overwritten in place while a
     *         lazily opened document reads it; the PHP warning saying why, if there is one, is its previous exception
     * @throws MemoryException when the PNG would not fit under memory_limit, or libpng fails to
     *         allocate its writer
     * @throws PdfiumException when encoding fails
     */
    public function savePng(string $path): void {}

    /**
     * Writes through PHP streams, so open_basedir and stream wrappers apply.
     *
     * @throws \ValueError when $path is empty or contains a null byte, or $quality is outside 1..100
     * @throws UnsupportedException when the extension was built without JPEG support
     * @throws FileException when $path cannot be written, or could only be overwritten in place while a
     *         lazily opened document reads it; the PHP warning saying why, if there is one, is its previous exception
     * @throws MemoryException when the JPEG would not fit under memory_limit
     * @throws PdfiumException when encoding fails
     */
    public function saveJpeg(string $path, int $quality = 85): void {}
}






/**
 * The colour space family of an image object, matching PDFium's FPDF_COLORSPACE_* constants.
 */
enum ColorSpace
{
    case Unknown;
    case DeviceGray;
    case DeviceRgb;
    case DeviceCmyk;
    case CalGray;
    case CalRgb;
    case Lab;
    case IccBased;
    case Separation;
    case DeviceN;
    case Indexed;
    case Pattern;
}

/**
 * Metadata reported by PDFium for a PageImage.
 */
final readonly class ImageMetadata
{
    public int $width;
    public int $height;
    public float $horizontalDpi;
    public float $verticalDpi;
    public ?int $bitsPerPixel;
    public ColorSpace $colorSpace;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}

/**
 * A font that text on a page uses, from Page::fonts().
 */
final readonly class Font
{
    public string $baseName;
    public string $familyName;
    public bool $embedded;
    public ?int $weight;
    public ?int $flags;

    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}
}












/**
 * A copy of a page, kept in a document for reuse: a letterhead, a watermark or an overlay. The
 * document stores the page once, however many form objects are made from it. It keeps its document
 * alive, but not the one the page came from.
 *
 * @strict-properties
 * @not-serializable
 */
final class PageXObject
{
    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}

    /**
     * Copies a page of $source, which may be $document itself, into $document. Edits to the page are
     * written back first. Its annotations and form fields are not copied. A rotated or cropped page
     * is copied as displayed, with its bottom left corner at the origin.
     *
     * @param bool $removeSecurity must be true when $source is another, encrypted document, because
     *        the copy leaves its encryption
     * @throws \ValueError when $index is outside 0..$source->pageCount()-1
     * @throws UnsupportedException when $source is another, encrypted document and $removeSecurity is
     *         false, or the page was edited and cannot be written back
     * @throws FormatException when $source was opened lazily and its file could not be read in full
     * @throws PdfiumException when PDFium cannot copy the page or write its edits
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public static function fromPage(Document $document, Document $source, int $index, bool $removeSecurity = false): PageXObject {}

}

/**
 * A read-only handle to an embedded image on a page, from Page::images(). Keeps its page and
 * document alive. Stays usable after drawText(), drawImage(), drawRect(), drawLine() and stamp(),
 * and throws PdfiumException once its page is deleted or flattened.
 *
 * @strict-properties
 * @not-serializable
 */
final class PageImage
{
    /** @implementation-alias Pdfium\Document::__construct */
    private function __construct() {}

    /**
     * The image's bounding box in unrotated page points (with parent form XObject transforms applied).
     *
     * @throws PdfiumException when the page was deleted, its position is unknown, or it was flattened
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function bounds(): Rect {}

    /**
     * The image's width in pixels.
     *
     * @throws FormatException when PDFium cannot read the image's pixel size
     * @throws PdfiumException when the page was deleted, its position is unknown, or it was flattened
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function pixelWidth(): int {}

    /**
     * The image's height in pixels.
     *
     * @throws FormatException when PDFium cannot read the image's pixel size
     * @throws PdfiumException when the page was deleted, its position is unknown, or it was flattened
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function pixelHeight(): int {}

    /**
     * The image's pixel dimensions, DPI, bits per pixel and colour space.
     *
     * @throws FormatException when PDFium cannot read the image's metadata
     * @throws PdfiumException when the page was deleted, its position is unknown, or it was flattened
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function metadata(): ImageMetadata {}

    /**
     * The PDF filter names applied to the image stream, in order; empty when unfiltered.
     *
     * @return list<string>
     * @throws FormatException when PDFium cannot read a filter name
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws PdfiumException when the page was deleted, its position is unknown, or it was flattened
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function filters(): array {}

    /**
     * The raw encoded image stream bytes as stored in the PDF, without applying filters; null when
     * missing or empty.
     *
     * @throws FormatException when PDFium cannot read the raw image data
     * @throws MemoryException when the data would not fit under memory_limit
     * @throws PdfiumException when the page was deleted, its position is unknown, or it was flattened
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function rawData(): ?string {}

    /**
     * A Bitmap rasterisation of the image at its native pixel size, or null when unavailable.
     *
     * @throws FormatException when PDFium returns an unreadable bitmap
     * @throws MemoryException when the bitmap would not fit under memory_limit
     * @throws PdfiumException when the page was deleted, its position is unknown, or it was flattened
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function bitmap(): ?Bitmap {}

    /**
     * A Bgra Bitmap with the image's mask (/SMask, /Mask, /ImageMask fill colour) and its own
     * transform matrix applied (in form space inside a form XObject), sized in transformed points,
     * or null when unavailable or its matrix is degenerate.
     *
     * @throws FormatException when PDFium returns an unreadable bitmap
     * @throws MemoryException when the bitmap would not fit under memory_limit
     * @throws PdfiumException when the page was deleted, its position is unknown, or it was flattened
     * @throws BusyException on ZTS PHP when another thread uses PDFium for longer than pdfium.lock_timeout
     */
    public function renderedBitmap(): ?Bitmap {}
}
