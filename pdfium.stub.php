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
     * @throws \ValueError when $path is empty
     * @throws FileException when the path cannot be read, is a local path of MAXPATHLEN or longer, or is outside open_basedir;
     *         the PHP warning saying why, if there is one, is its previous exception
     * @throws MemoryException when the file would not fit under memory_limit
     * @throws FormatException when the file is not a PDF or is corrupted
     * @throws PasswordException when the password is missing or wrong
     * @throws UnsupportedException when the document uses a security handler PDFium does not support,
     *         or when $lazy is true and the path goes through a stream wrapper
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public static function fromFile(string $path, ?string $password = null, bool $lazy = false): Document {}

    /**
     * A new document with no pages, and no metadata beyond the creator and creation date PDFium
     * sets.
     *
     * @throws MemoryException when PDFium cannot create a document
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public static function create(): Document {}

    /**
     * The document keeps $bytes alive for its whole life.
     *
     * @throws \ValueError when $bytes is empty
     * @throws FormatException when the bytes are not a PDF or are corrupted
     * @throws PasswordException when the password is missing or wrong
     * @throws UnsupportedException when the document uses a security handler PDFium does not support
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public static function fromString(string $bytes, ?string $password = null): Document {}

    /**
     * The number of pages.
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function pageCount(): int {}

    /**
     * @implementation-alias Pdfium\Document::pageCount
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function pageLabel(int $index): ?string {}

    /**
     * The size in points of the page at $index, as Page::width() and height() give it, read
     * without loading the page.
     *
     * @throws \ValueError when $index is outside 0..pageCount()-1
     * @throws FormatException when PDFium cannot read the page's size
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function pageSize(int $index): Size {}

    /**
     * How the document asks to be shown when opened (its /PageMode).
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function pageMode(): PageMode {}

    /**
     * The document information entries; empty or missing ones are null.
     *
     * @throws MemoryException when an entry would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function metadata(): Metadata {}

    /**
     * The permission flags a user without the owner password gets, even when the owner password
     * opened the document; effectivePermissions() gives the flags for the password used. They are
     * reported, never enforced.
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function permissions(): Permissions {}

    /**
     * The permission flags for the password used: everything allowed when the document is not
     * encrypted or the owner password opened it, otherwise the same as permissions(). They are
     * reported, never enforced.
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function effectivePermissions(): Permissions {}

    /**
     * The PDF version as 10 × major + minor (17 for PDF 1.7): the catalog's /Version when it is a
     * name of one digit, a dot and one digit, such as /2.0, otherwise the file header's; 0 when
     * neither gives one. Null for documents from create(), fromImages(), extractPages(), merge() and nUp().
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function version(): ?int {}

    /**
     * Whether PDFium read the file's cross-reference table without rebuilding it; false for
     * documents from create(), fromImages(), extractPages(), merge() and nUp().
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function trailerEnds(): array {}

    /**
     * Whether the file is linearized ("fast web view"), judged from the bytes the document was
     * opened from: edits since then do not change the answer. False also for a linearized file
     * whose length changed after it was linearized, as when a byte is added at its end. Null for
     * documents from create(), fromImages(), extractPages(), merge() and nUp().
     *
     * @throws FormatException when the document was opened lazily and this call could not read its file in
     *         full; the document can still be saved
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function isLinearized(): ?bool {}

    /**
     * Whether the document says it is a tagged PDF (its /MarkInfo has /Marked set). It does not
     * check that the document has a usable structure tree.
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function isTagged(): bool {}

    /**
     * The document's language (its /Lang, for example "en-US") as PDFium reads it, as UTF-8; null
     * when there is none, it is empty, or PDFium cannot read it as text.
     *
     * @throws MemoryException when it would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setLanguage(string $language): void {}

    /**
     * The first of the file's two identifiers (its /ID), set when the file was created, as raw
     * bytes; null when there is none or it is empty.
     *
     * @throws MemoryException when the identifier would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function permanentId(): ?string {}

    /**
     * The second of the file's two identifiers (its /ID), changed each time the file is saved, as
     * raw bytes; null when there is none or it is empty.
     *
     * @throws MemoryException when the identifier would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function changingId(): ?string {}

    /**
     * The top level of the outline, in order, each with its children; empty when there is none. A
     * broken outline that loops or nests deeper than 100 levels is cut short.
     *
     * @return Bookmark[]
     * @throws MemoryException when the outline would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function bookmarks(): array {}

    /**
     * The first outline entry, in outline order, whose whole title matches $title, ignoring case as
     * PDFium does, with its children read the way bookmarks() reads them; null when none matches.
     *
     * @throws \ValueError when $title is empty, is not valid UTF-8 or contains a null byte
     * @throws FormatException when the outline nests deeper than 100 levels
     * @throws MemoryException when $title, the outline or the entry would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function findBookmark(string $title): ?Bookmark {}

    /**
     * The scripts in the document's /JavaScript name tree, in the order PDFium lists them; empty
     * when there are none. The document's open action and document actions, and scripts on pages,
     * links, annotations and form fields, are not included, so an empty result does not mean the
     * file has no JavaScript. Nothing is run. A crafted script list can keep this call busy for
     * minutes.
     *
     * @return JavaScript[]
     * @throws MemoryException when the scripts would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function javaScripts(): array {}

    /**
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function attachmentCount(): int {}

    /**
     * Every embedded file, keyed by the index attachment() and deleteAttachment() take. An entry
     * PDFium cannot read is left out, so keys can skip numbers.
     *
     * @return array<int, Attachment>
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function attachments(): array {}

    /**
     * @throws \ValueError when $index is outside 0..attachmentCount()-1
     * @throws FormatException when PDFium cannot read the entry
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function deleteAttachment(int $index): void {}

    /**
     * How many signature fields are at the top of the form's field list, signed or not.
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function signatureCount(): int {}

    /**
     * Every signature field at the top of the form's field list, signed or not, in order and with
     * repeats; empty when there are none.
     *
     * @return Signature[]
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function signatures(): array {}

    /**
     * Which kind of form the document has, from its catalog. Like xfaPackets(), it leaves the
     * document unchanged. XFA forms are told apart; they are not rendered or filled, though
     * xfaPackets() reads their raw packets.
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function formType(): FormType {}

    /**
     * The raw packets in the document's /XFA entry, in PDF order. Works even without XFA rendering
     * support. For a single-stream /XFA entry, the single packet has an empty name. Preserves
     * duplicate packet names in an /XFA array. Returns an empty array for non-XFA documents.
     *
     * @return list<XfaPacket>
     * @throws MemoryException when the packets would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function xfaPackets(): array {}

    /**
     * The page at $index, with its unwritten edits if it has any.
     *
     * @throws \ValueError when $index is outside 0..pageCount()-1
     * @throws FormatException when PDFium cannot load the page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function addPage(float $width, float $height, ?int $index = null): Page {}

    /**
     * Copies pages of $source into this document at $index (between 0 and pageCount(); null means
     * after the last page). $indexes are int page indexes of $source in the order wanted, duplicates
     * kept; null means every page. $source may be this document; the copied pages are then held twice
     * in memory during the call. Pages held from before report their new index(). Bookmarks, attachments
     * and viewer preferences are not copied, and copied form fields can no longer be filled in. A copy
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * creator, producer and creation date PDFium sets, and its form fields can no longer be filled in.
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function nUp(float $width, float $height, int $columns, int $rows, bool $removeSecurity = false): Document {}

    /**
     * A new document with every page of each Document in turn, duplicates kept, and the first one's
     * viewer preferences. It is unencrypted, has no bookmarks or metadata beyond the creator, producer
     * and creation date PDFium sets, and its form fields can no longer be filled in. It does not keep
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws FileException when a path cannot be read, is too long, or is outside open_basedir
     * @throws FormatException when a file is empty, not a recognised JPEG or PNG, is corrupted, is
     *         a JPEG of 2 GiB or more or with a side above 65,500 pixels, or is a PNG outside
     *         Bitmap dimension limits
     * @throws MemoryException when the input list, a file, or decoding a PNG does not fit under
     *         memory_limit, or PDFium/libpng runs out of memory creating the document, page, image,
     *         bitmap wrapper or PNG reader
     * @throws PdfiumException when PDFium cannot set the image bitmap or matrix, insert the image
     *         object, or generate page content
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     *        nUp() or insertPages(): PDFium can damage their text. Type 1 fonts stay whole
     * @throws \ValueError when $path is empty or $version does not fit a 32-bit integer
     * @throws FileException when $path cannot be written, or could only be overwritten in place while a
     *         lazily opened document reads it; the PHP warning saying why is its previous exception
     * @throws MemoryException when the serialised document would not fit under memory_limit
     * @throws FormatException when the document was opened lazily and its file could not be read in full
     * @throws UnsupportedException when an edited page cannot be written back
     * @throws PdfiumException when PDFium cannot serialise the document or write an edited page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     *        nUp() or insertPages(): PDFium can damage their text. Type 1 fonts stay whole
     * @throws \ValueError when $version does not fit a 32-bit integer
     * @throws MemoryException when the serialised document would not fit under memory_limit
     * @throws FormatException when the document was opened lazily and its file could not be read in full
     * @throws UnsupportedException when an edited page cannot be written back
     * @throws PdfiumException when PDFium cannot serialise the document or write an edited page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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

    private function __construct() {}
}

/**
 * An embedded file's details as UTF-8 strings; null when missing or empty.
 */
final readonly class AttachmentMetadata
{
    public ?string $description;
    /**
     * The MIME type, such as "application/pdf".
     */
    public ?string $subtype;
    /**
     * How the file relates to the document: "Source", "Data", "Alternative", "Supplement",
     * "Unspecified" or another name.
     */
    public ?string $afRelationship;
    /**
     * As stored in the PDF, such as "D:20261031120000Z", like the Metadata dates.
     */
    public ?string $creationDate;
    public ?string $modDate;
    /**
     * The MD5 the PDF stores for the file, as 32 lowercase hex digits; null when missing, not stored
     * as a hex string, or not 32 hex digits. It is not checked against contents().
     */
    public ?string $checksum;

    private function __construct() {}
}

/**
 * A signature field's details. A value that is missing or empty comes back as null (byteRange as
 * an empty array), so an unsigned field is all nulls. The signer's name, location and contact
 * details and the signature handler (/Filter) are not available.
 */
final readonly class Signature
{
    /**
     * The signature's bytes as stored, usually a DER-encoded PKCS#7 or PKCS#1 object, with any
     * padding the signer left; null when missing or empty.
     */
    public ?string $contents;
    /**
     * The signed parts of the file as [offset, length] pairs, counted in the file as it was
     * opened, not in save() or toString() output. Unchecked; a number that does not fit in 32 bits
     * comes back wrong.
     *
     * @var list<array{int, int}>
     */
    public array $byteRange;
    /**
     * The signature's format, such as "adbe.pkcs7.detached" or "ETSI.CAdES.detached"; raw bytes,
     * not necessarily valid UTF-8.
     */
    public ?string $subFilter;
    /**
     * The signer's stated reason, as UTF-8.
     */
    public ?string $reason;
    /**
     * The signing time the file claims, such as "D:20261118120000+02'00'"; raw bytes, not
     * necessarily valid UTF-8.
     */
    public ?string $time;
    /**
     * The certification level the signature claims: 1 no changes, 2 form filling and signing,
     * 3 also annotations; null for an ordinary signature.
     */
    public ?int $docMdpPermission;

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

    private function __construct() {}
}

/**
 * A page size in points, as Document::pageSize() returns it.
 */
final readonly class Size
{
    public float $width;
    public float $height;

    private function __construct() {}
}

/**
 * One option of a combo box or list box. PDFium does not give the option's export value.
 */
final readonly class FormFieldOption
{
    public string $label;
    public bool $selected;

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
    /**
     * Text fields only.
     */
    public bool $multiline;
    /**
     * Text fields only.
     */
    public bool $password;
    /**
     * Combo boxes only: the user can type a value that is not an option.
     */
    public bool $editable;
    /**
     * List boxes only.
     */
    public bool $multiSelect;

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
 * Four colours used to recolour paths and text when rendering a page.
 */
final readonly class ColorScheme
{
    public Color $pathFill;
    public Color $pathStroke;
    public Color $textFill;
    public Color $textStroke;

    /**
     * @throws \ValueError when a colour has unset or out-of-range components
     */
    public function __construct(Color $pathFill, Color $pathStroke, Color $textFill, Color $textStroke) {}
}

/**
 * A PDF transformation matrix [a b c d e f]: x' = a*x + c*y + e, y' = b*x + d*y + f. The matrices
 * its methods return have no negative zeros.
 */
final readonly class Matrix
{
    public float $a;
    public float $b;
    public float $c;
    public float $d;
    public float $e;
    public float $f;

    /**
     * With no arguments, the identity.
     *
     * @throws \ValueError when a value is not finite
     */
    public function __construct(float $a = 1.0, float $b = 0.0, float $c = 0.0, float $d = 1.0, float $e = 0.0, float $f = 0.0) {}

    /**
     * The identity matrix [1 0 0 1 0 0], which leaves every point where it is.
     */
    public static function identity(): Matrix {}

    /**
     * This matrix followed by $other: the result applies this matrix first, then $other.
     *
     * @throws \ValueError when a value of $other is unset or not finite, as in one made without its
     *         constructor
     * @throws \ArithmeticError when the result is not finite
     * @throws \Error when this matrix has a value unset or not finite, as in one made without its
     *         constructor
     */
    public function multiply(Matrix $other): Matrix {}

    /**
     * This matrix followed by shifting x by $x and y by $y.
     *
     * @throws \ValueError when an argument is not finite
     * @throws \ArithmeticError when the result is not finite
     * @throws \Error when this matrix has a value unset or not finite, as in one made without its
     *         constructor
     */
    public function translate(float $x, float $y): Matrix {}

    /**
     * This matrix followed by scaling x by $x and y by $y.
     *
     * @throws \ValueError when an argument is not finite
     * @throws \ArithmeticError when the result is not finite
     * @throws \Error when this matrix has a value unset or not finite, as in one made without its
     *         constructor
     */
    public function scale(float $x, float $y): Matrix {}

    /**
     * This matrix followed by a rotation around the origin, clockwise unless $counterClockwise is
     * true. The angle is first brought into (-180, 180], so angles that differ by a multiple of 360
     * give the same matrix. A multiple of 90 degrees rotates exactly.
     *
     * @throws \ValueError when $degrees is not finite
     * @throws \ArithmeticError when the result is not finite
     * @throws \Error when this matrix has a value unset or not finite, as in one made without its
     *         constructor
     */
    public function rotate(float $degrees, bool $counterClockwise = false): Matrix {}

    /**
     * This matrix followed by negating x (flipping around the y axis) when $x is true, and y (flipping
     * around the x axis) when $y is true.
     *
     * @throws \Error when this matrix has a value unset or not finite, as in one made without its
     *         constructor
     */
    public function mirror(bool $x, bool $y): Matrix {}

    /**
     * This matrix followed by a skew: y grows by tan($xDegrees) times x, and x by tan($yDegrees) times y.
     * Unlike rotate(), it treats no angle specially: the tangent of 180 degrees comes out as a tiny
     * number rather than 0, and that of 90 degrees as a huge one rather than infinite, so skew(90, 0)
     * returns a matrix instead of throwing.
     *
     * @throws \ValueError when an argument is not finite
     * @throws \ArithmeticError when the result is not finite
     * @throws \Error when this matrix has a value unset or not finite, as in one made without its
     *         constructor
     */
    public function skew(float $xDegrees, float $yDegrees): Matrix {}

    /**
     * Where this matrix maps $point.
     *
     * @throws \ValueError when a coordinate of $point is unset or not finite, as in one made without its
     *         constructor
     * @throws \ArithmeticError when the result is not finite
     * @throws \Error when this matrix has a value unset or not finite, as in one made without its
     *         constructor
     */
    public function apply(Point $point): Point {}

    /**
     * The bounding box of the four corners of $rect after this matrix maps them.
     *
     * @throws \ValueError when a side of $rect is unset or one its constructor refuses, as in one made
     *         without it
     * @throws \ArithmeticError when the result is not finite
     * @throws \Error when this matrix has a value unset or not finite, as in one made without its
     *         constructor
     */
    public function applyToRect(Rect $rect): Rect {}

    /**
     * The inverse, so that $m->multiply($m->invert()) is the identity up to rounding; null when the
     * determinant a*d - b*c is 0, overflows or is subnormal, or the inverse is not finite. There is
     * no tolerance, so a matrix that would be singular but for rounding, such as
     * new Matrix(0.1 * 3, 0.7, 0.3, 0.7), gets a huge inverse instead of null.
     *
     * @throws \Error when this matrix has a value unset or not finite, as in one made without its
     *         constructor
     */
    public function invert(): ?Matrix {}
}

/**
 * One character of a page's text, as TextPage::chars() returns it.
 */
final readonly class Char
{
    /**
     * The character as UTF-8; empty when PDFium cannot map it to Unicode, and for the second half of
     * a character outside the Basic Multilingual Plane, which PDFium counts as two.
     */
    public string $text;
    /**
     * The tight bounds of the glyph; zero-sized for a space.
     */
    public Rect $box;
    /**
     * The bounds of the glyph's whole cell, from the font's ascent to its descent.
     */
    public Rect $looseBox;
    /**
     * The x coordinate of the glyph origin.
     */
    public float $x;
    /**
     * The y coordinate of the glyph origin, on the baseline.
     */
    public float $y;
    public float $fontSize;
    public ?string $fontName;
    public ?int $fontWeight;
    /**
     * The PDF font descriptor flags (PDF 1.7, 9.8.2); 0 when unknown. Unlike Font::flags(), this
     * value is not masked to 0x7FFFF.
     */
    public int $fontFlags;
    /**
     * The colour the glyph is filled with; null when PDFium cannot tell.
     */
    public ?Color $fillColor;
    /**
     * The colour the glyph is outlined with; null when PDFium cannot tell.
     */
    public ?Color $strokeColor;
    /**
     * Counter-clockwise rotation in degrees, from 0 up to 360, rounded to four decimal places.
     */
    public float $angle;
    /**
     * The matrix of the text object the character is in: its text matrix and the page transformation,
     * without the font size or the character's offset along the line; null when PDFium cannot tell.
     */
    public ?Matrix $matrix;
    /**
     * Whether PDFium added the character, such as a space between words or a line break.
     */
    public bool $generated;
    /**
     * Whether this is a hyphen that splits a word across two lines; PDFium joins the word and its
     * text is "-".
     */
    public bool $hyphen;
    /**
     * Whether the font maps this character to Unicode wrongly.
     */
    public bool $unicodeMapError;

    private function __construct() {}
}

/**
 * One match of TextPage::search().
 */
final readonly class TextMatch
{
    /**
     * The index in TextPage::chars() of the first character.
     */
    public int $index;
    /**
     * How many character indexes it covers.
     */
    public int $length;
    public string $text;
    /**
     * @var Rect[] one per line the match covers
     */
    public array $rects;

    private function __construct() {}
}

/**
 * A URL written in a page's text, as TextPage::webLinks() returns it.
 */
final readonly class WebLink
{
    public string $url;
    /**
     * The index in TextPage::chars() of the first character.
     */
    public int $index;
    /**
     * How many character indexes it covers.
     */
    public int $length;
    /**
     * @var Rect[] one per line the URL covers
     */
    public array $rects;

    private function __construct() {}
}

/**
 * One entry of the document outline, as Document::bookmarks() and findBookmark() return it.
 */
final readonly class Bookmark
{
    /**
     * The title as UTF-8.
     */
    public string $title;
    /**
     * Whether its children are shown by default.
     */
    public bool $open;
    /**
     * The colour of the title; null when there is none (viewers then use black) or it is invalid.
     */
    public ?Color $color;
    public bool $italic;
    public bool $bold;
    /**
     * Where the entry leads in this document; null when it leads elsewhere or nowhere.
     */
    public ?Destination $destination;
    /**
     * What the entry does, when it has an action rather than a plain destination; null when it has
     * none.
     */
    public ?Action $action;
    /**
     * @var Bookmark[]
     */
    public array $children;

    private function __construct() {}
}

/**
 * A link annotation on a page, as Page::links(), linkAt() and Annotation::link() return it.
 * Coordinates are in points, as TextPage gives them.
 */
final readonly class Link
{
    /**
     * The annotation's rectangle.
     */
    public Rect $rect;
    /**
     * @var Quad[] the areas that activate the link; empty when the annotation has none
     */
    public array $quadPoints;
    /**
     * Where the link leads in this document; null when it leads elsewhere or nowhere.
     */
    public ?Destination $destination;
    /**
     * What the link does, when it has an action rather than a plain destination; null when it has
     * none.
     */
    public ?Action $action;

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

    private function __construct() {}
}

/**
 * Where a bookmark, link or action leads in this document.
 */
final readonly class Destination
{
    /**
     * The 0-based index of the target page.
     */
    public int $pageIndex;
    /**
     * "XYZ", "Fit", "FitH", "FitV", "FitR", "FitB", "FitBH" or "FitBV"; null when PDFium cannot
     * tell.
     */
    public ?string $view;
    /**
     * @var float[] the view's numbers, at most 4; 0 for an absent XYZ value
     */
    public array $params;
    /**
     * The left edge to show, in points, for an XYZ view; null when absent or for another view.
     */
    public ?float $x;
    /**
     * The top edge to show, in points, for an XYZ view; null when absent or for another view.
     */
    public ?float $y;
    /**
     * The zoom factor, for an XYZ view; null when absent or for another view.
     */
    public ?float $zoom;

    private function __construct() {}
}

/**
 * What a bookmark, link or page event does.
 */
final readonly class Action
{
    /**
     * "GoTo", "GoToR", "URI", "Launch", "GoToE", or "Unsupported" for every type PDFium does not
     * read.
     */
    public string $type;
    /**
     * The URI, for a URI action: the bytes as written, which may not be UTF-8, with the document's
     * base URI in front when it is relative and the document sets one; null when the action names
     * none, and for every other type.
     */
    public ?string $uri;
    /**
     * The file, as UTF-8, for a GoToR or Launch action, and for a GoToE action the PDF file that holds
     * the embedded one; null when the action names none, and for every other type.
     */
    public ?string $filePath;
    /**
     * Where a GoTo action leads; null for every other type.
     */
    public ?Destination $destination;

    private function __construct() {}
}

/**
 * One script, as Document::javaScripts() returns it.
 */
final readonly class JavaScript
{
    /**
     * The name the document gives the script, as UTF-8.
     */
    public string $name;
    /**
     * The source, as UTF-8.
     */
    public string $script;

    private function __construct() {}
}

/**
 * A content mark on a PageObject, from PageObject::marks() or addMark(). It keeps the object alive,
 * and becomes unusable once it is removed from that object, or the object is gone: see PageObject,
 * also for the objects of an annotation.
 *
 * @strict-properties
 * @not-serializable
 */
final class ContentMark
{
    private function __construct() {}

    /**
     * The mark's tag, such as "Span" or "Artifact", as UTF-8.
     *
     * @throws MemoryException when the name would not fit under memory_limit
     * @throws PdfiumException when the mark was removed or its object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function name(): string {}

    /**
     * The mark's parameters by key, in PDFium's sorted key order. A string reads as UTF-8; use
     * blobParam() for UTF-16 text or raw bytes, which read wrongly here. A whole number in the
     * 32-bit range reads as int, except 2147483647, which PDFium cannot tell from 2147483648.0, so
     * it reads as that. Any other number reads as a float with 32-bit precision, but one outside
     * the 32-bit range written without a decimal point reads as a wrapped int or 0. A name,
     * boolean, array, dictionary or indirect reference reads as null, because PDFium cannot read
     * it. A parameter with an empty key is left out; a key that is not valid UTF-8 may be left out,
     * or kept cut short with a null value.
     *
     * @return array<int|string, int|float|string|null>
     * @throws MemoryException when the parameters would not fit under memory_limit
     * @throws PdfiumException when the mark was removed or its object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function params(): array {}

    /**
     * The raw bytes of a string parameter; null when there is no such parameter, or it is not a
     * string or is an indirect reference.
     *
     * @throws \ValueError when $key contains a null byte
     * @throws MemoryException when the bytes would not fit under memory_limit
     * @throws PdfiumException when the mark was removed or its object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function blobParam(string $key): ?string {}

    /**
     * Sets a parameter, replacing one with the same key. It changes for every object that shares
     * the mark. A string is stored as it is, which other PDF readers take as text only when it is
     * ASCII; use setBlobParam() for other text. PDFium cuts a string longer than 32767 bytes when
     * it reads the saved page, except in a named property list.
     *
     * @throws \ValueError when $key or a string $value contains a null byte, an int is outside
     *         the 32-bit range, or a float is not finite or does not fit in a 32-bit float
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the mark was removed or its object is gone, the object is a PathObject not yet inserted onto a page, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setParam(string $key, int|float|string $value): void {}

    /**
     * Sets a string parameter to raw bytes, such as UTF-16BE text with a byte-order mark. It
     * changes for every object that shares the mark. PDFium cuts a value longer than 32767 bytes
     * when it reads the saved page, except in a named property list.
     *
     * @throws \ValueError when $key contains a null byte
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the mark was removed or its object is gone, the object is a PathObject not yet inserted onto a page, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setBlobParam(string $key, string $value): void {}

    /**
     * Removes a parameter, for every object that shares the mark. Returns false when there is no
     * such parameter.
     *
     * @throws \ValueError when $key contains a null byte
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the mark was removed or its object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function removeParam(string $key): bool {}
}

/**
 * One page of a Document. It follows its page when pages are deleted, added, copied in or moved,
 * and index() reports where the page is now. Once its page is deleted, or a failed edit leaves its
 * position unknown, every method throws PdfiumException saying so; after a failed edit, load the
 * document again.
 *
 * Only one of several Pages for a page can edit its objects, and listing them throws once another
 * clips, transforms or flattens the page; see "Several Pages for one page" in the behaviour
 * documentation.
 *
 * @strict-properties
 * @not-serializable
 */
final class Page
{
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function width(): float {}

    /**
     * Height in points of the area where the media box and crop box overlap, after rotation, as the
     * shortest decimal PDFium's float holds (841.89).
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function height(): float {}

    /**
     * Page rotation in degrees: 0, 90, 180 or 270, including a rotation the page takes from its page
     * tree.
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function rotation(): int {}

    /**
     * Sets the page's rotation to $degrees clockwise, absolute and not added to the current one:
     * 0, 90, 180 or 270. width() and height() follow, also on other Page objects at the same
     * index. The change is written by save() and toString().
     *
     * @throws \ValueError when $degrees is not 0, 90, 180 or 270
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setRotation(int $degrees): void {}

    /**
     * The page's own media box, the paper size, in points, with left <= right and bottom <= top.
     * Returns null when the page has none of its own, also when it takes one from its page tree; see
     * "Inherited page attributes" in the behaviour documentation.
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setMediaBox(Rect $box): void {}

    /**
     * The page's own crop box, the part of the page shown and printed, in points, with left <= right
     * and bottom <= top. Returns null when the page has none of its own, also when it takes one from
     * its page tree; see "Inherited page attributes" in the behaviour documentation.
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setCropBox(Rect $box): void {}

    /**
     * The page's own bleed box in points, with left <= right and bottom <= top: for print, the
     * finished page plus the margin printed past it so that colour reaches the cut edge; unset in
     * most files. Returns null when the page has none of its own. It does not affect width() and
     * height().
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function bleedBox(): ?Rect {}

    /**
     * Writes the page's own bleed box as given; other Page objects at the same index report it too.
     * It does not affect width() and height(). The change is written by save() and toString().
     *
     * @throws \ValueError when a side is unset or not finite, or left is not less than right or bottom
     *         not less than top once rounded to floats
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setBleedBox(Rect $box): void {}

    /**
     * The page's own trim box in points, with left <= right and bottom <= top: for print, the
     * finished page after cutting; unset in most files. Returns null when the page has none of its
     * own. It does not affect width() and height().
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function trimBox(): ?Rect {}

    /**
     * Writes the page's own trim box as given; other Page objects at the same index report it too.
     * It does not affect width() and height(). The change is written by save() and toString().
     *
     * @throws \ValueError when a side is unset or not finite, or left is not less than right or bottom
     *         not less than top once rounded to floats
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setTrimBox(Rect $box): void {}

    /**
     * The page's own art box in points, with left <= right and bottom <= top: the page's meaningful
     * content, as its creator marked it; unset in most files. Returns null when the page has none of
     * its own. It does not affect width() and height().
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function artBox(): ?Rect {}

    /**
     * Writes the page's own art box as given; other Page objects at the same index report it too.
     * It does not affect width() and height(). The change is written by save() and toString().
     *
     * @throws \ValueError when a side is unset or not finite, or left is not less than right or bottom
     *         not less than top once rounded to floats
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setArtBox(Rect $box): void {}

    /**
     * The area a viewer shows, in points: where the media box and crop box overlap, before
     * rotation, including boxes the page takes from its page tree; a rectangle of zeros when they
     * don't overlap. It is not the extent of the page's content.
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit, or PDFium cannot read the box
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function boundingBox(): Rect {}

    /**
     * Whether the page needs an alpha channel to render, as PDFium found while loading it; true for
     * a blend mode other than Normal or Multiply, but not for opacity or soft masks alone.
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function hasTransparency(): bool {}

    /**
     * The whole page as UTF-8, with PDFium's line breaks kept as they are.
     *
     * @throws FormatException when PDFium cannot load the page's text
     * @throws MemoryException when the text would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function text(): string {}

    /**
     * Renders the page, on $background if given, transparent if $transparent is true, or white.
     * Each side is max(1, round(points * $dpi / 72)) pixels before rotation.
     *
     * @param float $dpi resolution, finite, greater than 0 and at most 2400
     * @param Rect|null $region render only this area, in points as TextPage gives them (rotation not
     *        applied); the image is that part of the whole-page render, to within a pixel at the edges,
     *        with background outside the page. The 65,500-pixels-a-side and 100,000,000-pixel limits
     *        apply to the region image, not the whole page; the whole page itself must still be at
     *        most 4,194,304 pixels a side
     * @param bool $transparent render on transparent black (alpha 0) instead of white: PNG keeps the
     *        alpha channel; JPEG has none, so it is drawn on white. Ignored when $background is
     *        given; with an opaque $format layout (Gray, Bgr, Bgrx) it is a ValueError
     * @param bool $annotations draw non-widget annotations. When true (or when $forms is true),
     *        annotations of most types without an appearance stream can get one stored in the
     *        document (and under /NeedAppearances true, Widget streams can be updated too); pass
     *        false without $forms true to leave them undrawn and unchanged
     * @param bool $grayscale render in grey via PDFium's FPDF_GRAYSCALE: Gray format (one channel in
     *        PNG and JPEG) when opaque, or Bgra with equal grey channels (RGBA PNG, RGB JPEG on white)
     *        when transparent or $background has alpha below 255, unless $format overrides it
     * @param int $rotation extra clockwise rotation in degrees (0, 90, 180 or 270), added to the
     *        page's own rotation
     * @param Color|null $background background colour; alpha below 255 produces a Bgra bitmap with
     *        straight alpha unless $format picks an opaque layout (which keeps RGB and ignores alpha)
     * @param ColorScheme|null $colorScheme replace path and text colours using progressive rendering;
     *        does not recolour form widgets
     * @param bool $fillToStroke stroke filled paths instead of filling them; requires $colorScheme
     * @param RenderTarget $target render for on-screen display or for printing (FPDF_PRINTING)
     * @param bool $smoothText anti-alias text
     * @param bool $smoothImages smooth/interpolate scaled images
     * @param bool $smoothPaths anti-alias vector paths
     * @param bool $forceHalftone force halftone dithering for image stretching
     * @param bool $limitImageCache limit the image cache size during rendering
     * @param bool|null $forms draw form widgets; null follows $annotations. true sets up form support
     *        and can generate or replace appearance streams stored in the document (including missing
     *        non-widget streams even when $annotations is false)
     * @param BitmapFormat|null $format explicit output pixel layout; null chooses Gray when opaque
     *        $grayscale, Bgra when transparent or $background alpha < 255, or Bgrx otherwise. With
     *        $transparent, only Bgra is allowed
     *
     * @throws \ValueError when $dpi is at or below 0, above 2400, or not finite, $rotation is not 0,
     *         90, 180 or 270, $background has a component unset or outside 0..255, $colorScheme has
     *         an unset colour or a component unset or outside 0..255, the image would exceed 65,500
     *         pixels a side or 100,000,000 pixels, the whole page would exceed 4,194,304 pixels a
     *         side with $region, or $region has no width or height, does not overlap the page, or has
     *         a side unset or one its constructor refuses, $format is opaque with $transparent, or
     *         $fillToStroke is true without $colorScheme
     * @throws MemoryException when the render would not fit under memory_limit; the bitmap (4 bytes a
     *         pixel, 3 in Bgr, 1 in Gray) counts against memory_limit for as long as the Bitmap lives,
     *         and the check counts about 7 bytes a pixel in Bgrx, 8 in Bgra, 6 in Bgr and 5 in Gray,
     *         so it may refuse bitmaps that Bitmap::create() would accept
     * @throws PdfiumException when the page was deleted from its document, its position is unknown
     *         after a failed edit, or progressive rendering fails
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function render(
        float $dpi = 150.0,
        ?Rect $region = null,
        bool $transparent = false,
        bool $annotations = true,
        bool $grayscale = false,
        int $rotation = 0,
        ?Color $background = null,
        ?ColorScheme $colorScheme = null,
        bool $fillToStroke = false,
        RenderTarget $target = RenderTarget::Screen,
        bool $smoothText = true,
        bool $smoothImages = true,
        bool $smoothPaths = true,
        bool $forceHalftone = false,
        bool $limitImageCache = false,
        ?bool $forms = null,
        ?BitmapFormat $format = null,
    ): Bitmap {}

    /**
     * Renders the page through an affine transform into a $width by $height bitmap, on $background
     * if given, transparent if $transparent is true, or white. $matrix transforms PDFium's 72-DPI
     * top-left display coordinates (in points, y downwards, after the page's rotation and crop box)
     * to bitmap pixels; form widgets are not drawn.
     *
     * @param Matrix $matrix invertible affine transform whose values fit in 32-bit floats
     * @param int $width width in pixels, 1..65500 ($width * $height at most 100,000,000)
     * @param int $height height in pixels, 1..65500 ($width * $height at most 100,000,000)
     * @param bool $transparent render on transparent black (alpha 0) instead of white: PNG keeps the
     *        alpha channel; JPEG has none, so it is drawn on white. Ignored when $background is
     *        given; with an opaque $format layout (Gray, Bgr, Bgrx) it is a ValueError
     * @param bool $annotations draw non-widget annotations. When true, annotations of most types that
     *        have no appearance stream get one stored in the document (and under /NeedAppearances
     *        true, missing Widget streams too); false leaves them undrawn and unchanged
     * @param bool $grayscale render in grey via PDFium's FPDF_GRAYSCALE: Gray format (one channel in
     *        PNG and JPEG) when opaque, or Bgra with equal grey channels (RGBA PNG, RGB JPEG on white)
     *        when transparent or $background has alpha below 255, unless $format overrides it
     * @param Color|null $background background colour; alpha below 255 produces a Bgra bitmap with
     *        straight alpha unless $format picks an opaque layout (which keeps RGB and ignores alpha)
     * @param RenderTarget $target render for on-screen display or for printing (FPDF_PRINTING)
     * @param bool $smoothText anti-alias text
     * @param bool $smoothImages smooth/interpolate scaled images
     * @param bool $smoothPaths anti-alias vector paths
     * @param bool $forceHalftone force halftone dithering for image stretching
     * @param bool $limitImageCache limit the image cache size during rendering
     * @param BitmapFormat|null $format explicit output pixel layout; null chooses Gray when opaque
     *        $grayscale, Bgra when transparent or $background alpha < 255, or Bgrx otherwise. With
     *        $transparent, only Bgra is allowed
     *
     * @throws \ValueError when $matrix has a value unset, non-finite, outside 32-bit float range,
     *         has a determinant outside 32-bit float range, or is not invertible in double or
     *         32-bit float precision, $width or $height is outside 1..65500 or $width * $height
     *         exceeds 100,000,000, or $background has a component unset or outside 0..255, or
     *         $format is opaque with $transparent
     * @throws MemoryException when the render would not fit under memory_limit; the bitmap (4 bytes a
     *         pixel, 3 in Bgr, 1 in Gray) counts against memory_limit for as long as the Bitmap lives,
     *         and the check counts about 7 bytes a pixel in Bgrx, 8 in Bgra, 6 in Bgr and 5 in Gray,
     *         so it may refuse bitmaps that Bitmap::create() would accept
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown
     *         after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function renderWithMatrix(
        Matrix $matrix,
        int $width,
        int $height,
        bool $transparent = false,
        bool $annotations = true,
        bool $grayscale = false,
        ?Color $background = null,
        RenderTarget $target = RenderTarget::Screen,
        bool $smoothText = true,
        bool $smoothImages = true,
        bool $smoothPaths = true,
        bool $forceHalftone = false,
        bool $limitImageCache = false,
        ?BitmapFormat $format = null,
    ): Bitmap {}

    /**
     * Reads the page's text once and keeps it, for chars(), search() and the other text methods.
     *
     * @throws FormatException when PDFium cannot load the page's text
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function textPage(): TextPage {}

    /**
     * The action run when the page is opened; null when there is none.
     *
     * @throws MemoryException when the action would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function openAction(): ?Action {}

    /**
     * The action run when the page is closed; null when there is none.
     *
     * @throws MemoryException when the action would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function closeAction(): ?Action {}

    /**
     * The page's link annotations, in the page's annotation order: back to front.
     *
     * @return Link[]
     * @throws MemoryException when the links would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function links(): array {}

    /**
     * The topmost link annotation at this point, in points as TextPage gives them; null when there
     * is none. The first call of linkAt(), linkZOrderAt() or linkAnnotationAt() for a page reads
     * its link annotations, and linkAt() keeps finding them as they were then: it still finds a
     * link removed since, even by flatten(), but not one added since. links() and
     * Annotation::link() see the change.
     *
     * @throws \ValueError when $x or $y is not finite
     * @throws MemoryException when the link would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function linkAt(float $x, float $y): ?Link {}

    /**
     * The annotation() index of the topmost link annotation at this point, in points as TextPage
     * gives them; null when there is none. Later annotations are drawn on top, so the index is the
     * link's z-order. It uses the list linkAt() keeps, so it misses a link added after the list was
     * read. After a removal, the index can point to another annotation or past the end.
     *
     * @throws \ValueError when $x or $y is not finite
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function linkZOrderAt(float $x, float $y): ?int {}

    /**
     * The topmost link annotation at this point as an Annotation, in points as TextPage gives them;
     * null when there is none. Like linkAt(), it misses a link added after the page's links were
     * read; unlike linkAt(), it returns null for a link removed since then.
     *
     * @throws \ValueError when $x or $y is not finite
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function linkAnnotationAt(float $x, float $y): ?Annotation {}

    /**
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function annotations(): array {}

    /**
     * @throws \ValueError when $index is outside 0..annotationCount()-1
     * @throws FormatException when the entry is not an annotation, in a damaged list
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function annotation(int $index): Annotation {}

    /**
     * @throws FormatException when the page's object list cannot be read
     * @throws PdfiumException when the page was deleted from its document, its position is unknown after a failed edit, or it was clipped, transformed or flattened through another Page sharing its copy
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function objectCount(): int {}

    /**
     * Every object of the page's content, in drawing order (back to front), keyed by the index
     * object() takes. An entry PDFium cannot read is left out, so keys can skip numbers. Each call
     * returns new objects.
     *
     * @return array<int, PageObject>
     * @throws FormatException when the page's object list cannot be read
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, its position is unknown after a failed edit, or it was clipped, transformed or flattened through another Page sharing its copy
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function objects(): array {}

    /**
     * @throws \ValueError when $index is outside 0..objectCount()-1
     * @throws FormatException when the page's object list or the object cannot be read
     * @throws PdfiumException when the page was deleted from its document, its position is unknown after a failed edit, or it was clipped, transformed or flattened through another Page sharing its copy
     * @throws MemoryException when the object would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function object(int $index): PageObject {}

    /**
     * Removes the object at $index and returns it, detached, as PageObject::remove() does.
     *
     * @throws \ValueError when $index is outside 0..objectCount()-1
     * @throws FormatException when the page's object list or the object cannot be read
     * @throws MemoryException when the returned object would not fit under memory_limit
     * @throws PdfiumException when the page was deleted or its position is unknown, another Page
     *         refuses the edit, or PDFium cannot remove the object
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function removeObject(int $index): PageObject {}

    /**
     * Puts a detached object (a removed object from any page of this document, or a newly created
     * PathObject, ImageObject, TextObject or FormXObject) on this page at $index in drawing order, or
     * on top when $index is null. Later objects move up one index. A newly created PathObject becomes
     * bound to this document once inserted; the others already are bound to theirs.
     *
     * @throws \ValueError when $object is not detached, belongs to another document, or $index is
     *         outside 0..objectCount()
     * @throws MemoryException when $object is newly created and the document's object table would not
     *         fit under memory_limit
     * @throws FormatException when the page's object list cannot be read
     * @throws PdfiumException when $object is gone, the page was deleted or its position is unknown,
     *         another Page refuses the edit, or PDFium cannot insert the object
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function insertObject(PageObject $object, ?int $index = null): void {}

    /**
     * Adds an annotation of a type such as "Highlight" at the end of the page's list, in place. It
     * has no colour, contents or appearance yet, and its flags are 0 (add FLAG_PRINT for viewers to
     * print it). PDFium creates Text, Link, FreeText, Square, Circle, Highlight, Underline, Squiggly,
     * StrikeOut, Stamp, Ink, Popup and FileAttachment.
     *
     * @throws \ValueError when $type is not a type name type() gives, or is "Unknown", or a side of
     *         $rect is unset or one its constructor refuses, as in one made without it
     * @throws UnsupportedException when PDFium cannot create annotations of that type
     * @throws PdfiumException when PDFium cannot add the annotation
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function addAnnotation(string $type, Rect $rect): Annotation {}

    /**
     * Removes an annotation from the page, in place. The annotations after it move down one index,
     * and every Annotation for the removed one throws from then on, unless a damaged page lists it
     * twice (see the behaviour notes). A Widget's form field stays in the document.
     *
     * @throws \ValueError when $index is outside 0..annotationCount()-1
     * @throws PdfiumException when PDFium cannot remove the annotation
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function removeAnnotation(int $index): void {}

    /**
     * One FormField for every widget on the page, back to front, so a radio group gives one per button.
     * Like render(), this can add appearance streams that save() and toString() then include.
     *
     * @return FormField[]
     * @throws MemoryException when the fields would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function formFields(): array {}

    /**
     * The form field whose widget is at this point, in points as TextPage gives them; null when there
     * is none. Like formFields(), it can add appearance streams that a later save() writes.
     *
     * @throws \ValueError when $x or $y is not finite
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function formFieldAt(float $x, float $y): ?FormField {}

    /**
     * Turns every annotation of the page, form fields and links included, into page content, in place
     * and for good; false when there is nothing to flatten. $forPrint keeps only annotations flagged
     * for printing. FormFields and Annotations made earlier, and PageObjects listed through this
     * Page, then throw. Other Page instances for this page lack the new content, so fetch them
     * again.
     *
     * @throws UnsupportedException when the page was edited and cannot be written back
     * @throws PdfiumException when PDFium cannot flatten the page or write its edits, another Page
     *         refuses the edit, or the page was deleted or its position is unknown
     * @throws FormatException when PDFium cannot load the flattened page again; the Page then throws
     *         FormatException from every method except index(); fetch it again with Document::page()
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function flatten(bool $forPrint = false): bool {}

    /**
     * Clips the page's content to $rect in place by prepending a rectangular clip path. Pending
     * PageObject edits are written back first; previously listed PageObjects on this copy then
     * throw, and other Page copies are marked out of date. See the behaviour docs for details.
     *
     * @throws \ValueError when a side is unset or not finite, or left is not less than right or
     *         bottom not less than top once clamped and rounded to 32-bit floats
     * @throws UnsupportedException when the page was edited and cannot be written back
     * @throws MemoryException when PDFium cannot allocate the clip path
     * @throws PdfiumException when the page cannot be written back, another Page refuses the edit,
     *         or the page was deleted or its position is unknown
     * @throws FormatException when PDFium cannot load the clipped page again; the Page then throws
     *         FormatException from every method except index(); fetch it again with
     *         Document::page()
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function clip(Rect $rect): void {}

    /**
     * Draws $xObject on the page, over its content or, with $under, below it, and returns the new
     * form object. $matrix places it in the page's space; without one its bottom left corner is at
     * the origin. The object can be edited and removed like any other, and is written when the page
     * is. Stamping many pages with one PageXObject stores its page once.
     *
     * @throws \ValueError when $xObject belongs to another document, or a value of $matrix is unset,
     *         not finite or outside 32-bit float range
     * @throws FormatException when the page's object list cannot be read
     * @throws MemoryException when PDFium cannot allocate the form object, or the document's object
     *         table would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, its position is unknown
     *         after a failed edit, it was clipped, transformed or flattened through another Page
     *         sharing its copy, or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function stamp(PageXObject $xObject, ?Matrix $matrix = null, bool $under = false): FormXObject {}

    /**
     * Transforms the page's content by $matrix in place, clips it to $clip, or both. $clip is in the
     * page's own space, after the transform. The page boxes keep their sizes. $annotations moves
     * the rectangles of annotations and form fields by $matrix too, except pop-ups, but not their
     * quad points. Pending PageObject edits are written back first; previously listed PageObjects on
     * this copy then throw, and other Page copies are marked out of date. See the behaviour docs for
     * details.
     *
     * @throws \ValueError when $matrix and $clip are both null, a value of $matrix is unset, not
     *         finite or outside 32-bit float range, a side of $clip is unset or not finite, or left
     *         is not less than right or bottom not less than top once clamped and rounded to 32-bit
     *         floats
     * @throws UnsupportedException when the page was edited and cannot be written back
     * @throws PdfiumException when the page cannot be written back, another Page refuses the edit,
     *         or the page was deleted or its position is unknown
     * @throws FormatException when PDFium cannot load the transformed page again; the Page then
     *         throws FormatException from every method except index(); fetch it again with
     *         Document::page()
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function transform(?Matrix $matrix = null, ?Rect $clip = null, bool $annotations = false): void {}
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

    /**
     * @var int
     */
    public const APPEARANCE_NORMAL = 0;
    /**
     * @var int
     */
    public const APPEARANCE_ROLLOVER = 1;
    /**
     * @var int
     */
    public const APPEARANCE_DOWN = 2;

    private function __construct() {}

    /**
     * The annotation's current position on its page, starting at 0; for one a damaged page lists
     * twice, the first.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function index(): int {}

    /**
     * The PDF subtype name, such as "Text", "Highlight" or "Widget"; "Unknown" for a subtype
     * PDFium does not know.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function type(): string {}

    /**
     * The annotation's rectangle in points, with left below right and bottom below top. PDFium gives
     * 0, 0, 0, 0 for an annotation without one; null when PDFium cannot read it.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setRect(Rect $rect): void {}

    /**
     * The annotation flags, a combination of the FLAG_* constants.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function flags(): int {}

    /**
     * Replaces the annotation flags with $flags, a combination of the FLAG_* constants; other bits
     * are written as given.
     *
     * @throws \ValueError when $flags is outside 0..4294967295
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses the
     *         flags
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setFlags(int $flags): void {}

    /**
     * The colour (/C), with /CA as alpha; without /C, yellow for a Highlight and black for other types.
     * A component far above 1 may read as 0. Null while the annotation has a normal appearance stream.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function color(): ?Color {}

    /**
     * The interior colour (/IC), read as color() reads /C; null while the annotation has a normal
     * appearance stream.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setColor(int $red, int $green, int $blue, int $alpha = 255): void {}

    /**
     * Sets the interior colour (/IC) and the opacity (/CA), as setColor() does. Both colours share
     * /CA, so $alpha, 255 by default, replaces an opacity setColor() set.
     *
     * @throws \ValueError when a component is outside 0..255
     * @throws PdfiumException when the annotation was removed from its page, the annotation has a
     *         normal appearance stream, or PDFium refuses the colour
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setInteriorColor(int $red, int $green, int $blue, int $alpha = 255): void {}

    /**
     * The font colour from the default appearance (/DA) of a FreeText or Widget annotation, with
     * alpha 255; falls back to /AcroForm /DA when the annotation has none, and defaults to black
     * on a FreeText with neither. Converts greyscale and CMYK colours to RGB. Sets up form
     * support for the document. Null when unset.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setFontColor(int $red, int $green, int $blue): void {}

    /**
     * The border (/Border); null when the annotation has none or it has fewer than three numbers.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function border(): ?Border {}

    /**
     * Sets the border (/Border), in points. Also removes the appearance streams of every mode; render()
     * generates a new one for most types, and the rest, such as a Stamp, then draw nothing.
     *
     * @throws \ValueError when a value is not finite or is negative
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses the
     *         border
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setBorder(float $horizontalRadius, float $verticalRadius, float $width): void {}

    /**
     * The quad points of a Highlight, Underline, Squiggly, StrikeOut or Link annotation: the areas it
     * covers. Empty when it has none.
     *
     * @return Quad[]
     * @throws PdfiumException when the annotation was removed from its page
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setQuadPoints(int $index, Quad $quad): void {}

    /**
     * The vertices (/Vertices) of a Polygon or PolyLine annotation; empty for other types.
     *
     * @return Point[]
     * @throws PdfiumException when the annotation was removed from its page
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function vertices(): array {}

    /**
     * The start and end points (/L) of a Line annotation, in that order; null for other types and for
     * a Line without a valid /L.
     *
     * @return Point[]|null
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function line(): ?array {}

    /**
     * The strokes (/InkList) of an Ink annotation, as one list of points per stroke; empty for other
     * types.
     *
     * @return Point[][]
     * @throws PdfiumException when the annotation was removed from its page
     * @throws MemoryException when the strokes would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function addInkStroke(array $points): int {}

    /**
     * Removes every stroke of an Ink annotation. An appearance stream stays, and render() keeps
     * drawing the old strokes until clearAppearance().
     *
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses: it is
     *         not an Ink annotation
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function removeInkStrokes(): void {}

    /**
     * Whether the annotation's dictionary has the key, such as "Contents".
     *
     * @throws \ValueError when $key is empty or contains a null byte
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function hasKey(string $key): bool {}

    /**
     * The type of the key's value: "Boolean", "Number", "String", "Name", "Array", "Dictionary",
     * "Stream", "Null", "Reference", or "Unknown" when the key is missing.
     *
     * @throws \ValueError when $key is empty or contains a null byte
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function valueType(string $key): string {}

    /**
     * The key's string or name value as UTF-8, such as "Contents", "T" (the author), "M" (the
     * modification date) or "NM"; null when the key is missing, empty or of another type.
     *
     * @throws \ValueError when $key is empty or contains a null byte
     * @throws PdfiumException when the annotation was removed from its page
     * @throws MemoryException when the value would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function stringValue(string $key): ?string {}

    /**
     * The key's number value; null when the key is missing or not a number.
     *
     * @throws \ValueError when $key is empty or contains a null byte
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setStringValue(string $key, string $value): void {}

    /**
     * The appearance stream for one of the APPEARANCE_* modes, decoded as a PDF text string to UTF-8;
     * bytes above 0x7F do not come back as stored. Null when there is none or it is empty.
     *
     * @throws \ValueError when $mode is not one of the APPEARANCE_* constants
     * @throws PdfiumException when the annotation was removed from its page
     * @throws MemoryException when the stream would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function appearance(int $mode = Annotation::APPEARANCE_NORMAL): ?string {}

    /**
     * Sets the appearance stream, in page coordinates, for one of the APPEARANCE_* modes; render()
     * draws it instead of generating one. Keep it to ASCII: one character outside PDFDocEncoding makes
     * the whole stream stored as UTF-16, which draws nothing. On a /NeedAppearances form, render()
     * with form support replaces a Widget's stream.
     *
     * Do not add images, text or transparent objects to this appearance with appendObject(): they can
     * disappear when the page is edited or flattened. See "Page objects in annotations" in the
     * documentation.
     *
     * @throws \ValueError when $stream is not valid UTF-8 or contains a null byte, or $mode is not
     *         one of the APPEARANCE_* constants
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses the
     *         appearance: the annotation's rectangle has no width or height
     * @throws MemoryException when the stream would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setAppearance(string $stream, int $mode = Annotation::APPEARANCE_NORMAL): void {}

    /**
     * Removes the appearance stream of one of the APPEARANCE_* modes; for APPEARANCE_NORMAL, of all
     * three. The next render() generates a new normal appearance for most types; the rest, such as a
     * Stamp, are left with none and draw nothing.
     *
     * @throws \ValueError when $mode is not one of the APPEARANCE_* constants
     * @throws PdfiumException when the annotation was removed from its page, or PDFium refuses
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function clearAppearance(int $mode = Annotation::APPEARANCE_NORMAL): void {}

    /**
     * Whether PDFium can change the page objects of this annotation's appearance: true for Stamp
     * and Ink. objects() reads those of any type.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function supportsObjects(): bool {}

    /**
     * The number of page objects in the normal appearance; 0 without one. Reads the appearance as
     * objects() does.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function objectCount(): int {}

    /**
     * Every page object of the normal appearance, in drawing order (back to front), keyed by the
     * index object() takes; [] without a normal appearance. An entry PDFium cannot read is left out,
     * so keys can skip numbers. Each Annotation object reads the appearance once, at its first call,
     * and keeps that copy. Positions are in the appearance's own coordinates, before its /Matrix.
     *
     * @return array<int, PageObject>
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function objects(): array {}

    /**
     * One page object of the normal appearance, read as by objects().
     *
     * @throws \ValueError when $index is outside 0..objectCount()-1
     * @throws FormatException when PDFium cannot read the object
     * @throws PdfiumException when the annotation was removed from its page
     * @throws MemoryException when the object would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function object(int $index): PageObject {}

    /**
     * Draws a detached object (a removed object from any page of this document, or a newly created
     * one) on top of the normal appearance of a Stamp or Ink annotation, creating the appearance if
     * there is none. The object then belongs to the annotation. An appearance created here uses page
     * coordinates and clips to the rect() of that moment: a later setRect() stretches it, new objects
     * included. An appearance from another tool has its own coordinates.
     *
     * PDFium writes the whole appearance again: colours become RGB, and hidden objects are written
     * and drawn as visible ones. Many images in one annotation make this slow. An object moved from a
     * hidden layer can become visible.
     *
     * On an appearance made by setAppearance(), and on some from other tools, appended images, fonts
     * and opacity can disappear when the page is edited or flattened. To avoid that, call
     * clearAppearance(), which deletes the drawing, get the annotation again and append the whole
     * drawing. A form XObject moved from a page can lose its own images, fonts and opacity at once.
     * See "Page objects in annotations" in the documentation.
     *
     * @throws \ValueError when $object is not detached or belongs to another document
     * @throws UnsupportedException when the annotation is not a Stamp or Ink, or PDFium would drop
     *         shadings, Type 3 text, clipping text or tiling patterns, hidden or not, of the
     *         appearance or $object
     * @throws MemoryException when $object is newly created and the document's object table would not
     *         fit under memory_limit
     * @throws PdfiumException when the normal appearance changed since this Annotation's objects were
     *         read, by setAppearance(), clearAppearance(), setBorder(), setStringValue() with AP, AS,
     *         V or Parent, a form field change when it has a /V or /Parent, or object edits through
     *         another Annotation: get the annotation again; also when $object is gone, the annotation
     *         was removed from its page, or PDFium cannot append the object
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function appendObject(PageObject $object): void {}

    /**
     * Writes the changes made to an object of this annotation into the appearance. PDFium writes the
     * whole appearance, so pending changes to the other objects are written too. It also draws
     * inactive objects, so setActive(false) does not hide an annotation's object.
     *
     * A new image or opacity can disappear later, as with appendObject().
     *
     * @throws \ValueError when $object is not an object of this Annotation, including one inside a
     *         form XObject or one from another Annotation object
     * @throws UnsupportedException when the annotation is not a Stamp or Ink, or PDFium would drop
     *         content of the appearance, as for appendObject()
     * @throws PdfiumException when the normal appearance changed since this Annotation's objects were
     *         read, as for appendObject(): get the annotation again; also when $object is gone, the
     *         annotation was removed from its page, or PDFium cannot update the object
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function updateObject(PageObject $object): void {}

    /**
     * Removes the object at $index in objects() from the appearance and destroys it: every PageObject
     * for it or for an object inside it, and every Font read from them, throws from then on. PDFium
     * writes the whole appearance, so pending changes to the other objects are written too.
     *
     * Do not use this to redact: the object is no longer drawn, but its image or font, and everything
     * inside a removed form XObject, including its text, stay in the saved file and can be extracted.
     * So do its patterns, soft masks and content mark parameters kept in the appearance's resources.
     * Removed images also stay in memory until the document is freed.
     *
     * @throws \ValueError when $index is outside 0..objectCount()-1
     * @throws UnsupportedException when the annotation is not a Stamp or Ink, or PDFium would drop
     *         content of the appearance, as for appendObject(), even when the object at $index is the
     *         only such content
     * @throws PdfiumException when the normal appearance changed since this Annotation's objects were
     *         read, as for appendObject(): get the annotation again; also when the annotation was
     *         removed from its page, or PDFium cannot remove the object
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function removeObject(int $index): void {}

    /**
     * The link of a Link annotation, the same Link that Page::links() gives for it; null for any
     * other type.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws MemoryException when the link would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function link(): ?Link {}

    /**
     * Makes a Link annotation open this URI, replacing its action. A /Dest it had stays, so another
     * viewer may still follow that. Keep the URI to ASCII and percent-encode other characters.
     *
     * @throws \ValueError when $uri is empty or contains a null byte
     * @throws PdfiumException when the annotation was removed from its page, or it is not a Link
     *         annotation
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setUri(string $uri): void {}

    /**
     * The file of a FileAttachment annotation; null when it has none, and for any other type. The file
     * need not be in the document's attachment list; this Attachment is the annotation's own and has
     * no index.
     *
     * @throws PdfiumException when the annotation was removed from its page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setAttachment(string $name, string $contents, ?string $description = null): Attachment {}

    /**
     * Removes the annotation from its page, as Page::removeAnnotation() does with its index; every
     * object for it throws from then on. If a damaged page lists it twice, the first entry goes and
     * only this object throws.
     *
     * @throws PdfiumException when the annotation was already removed from its page, or PDFium
     *         cannot remove it
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
    private function __construct() {}

    /**
     * The attachment's position in its document, starting at 0. For one addAttachment() returned,
     * each call searches the list, so keep the result.
     *
     * @throws PdfiumException when the document's attachments changed since it was fetched, or PDFium
     *         cannot find it in a damaged list, or the file belongs to an annotation
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function contents(): ?string {}

    /**
     * @throws PdfiumException when the document's attachments changed since it was fetched; for an
     *         annotation's file, when its annotation was removed or its page deleted, or PDFium
     *         cannot find the file
     * @throws MemoryException when an entry would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setStringValue(string $key, string $value): void {}
}

/**
 * How a document asks to be shown when opened (its /PageMode). A missing /PageMode is UseNone; a
 * name PDFium does not know is Unknown.
 */
enum PageMode
{
    case Unknown;
    case UseNone;
    case UseOutlines;
    case UseThumbs;
    case FullScreen;
    case UseOC;
    case UseAttachments;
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
 * One widget of a form field, from Page::formFields() or Page::formFieldAt(). It keeps its page and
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
    private function __construct() {}

    /**
     * The field's fully qualified name, as UTF-8, such as "parent.notes"; empty when it has none.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws MemoryException when the name would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function name(): string {}

    /**
     * The field's tooltip (/TU), as UTF-8; null when it has none.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws MemoryException when the text would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function alternateName(): ?string {}

    /**
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function type(): FormFieldType {}

    /**
     * The value exactly as PDFium reports it, as UTF-8; empty when there is none. For a combo box it is
     * the selected option's export value, for a list box only the first selected option's, and for a
     * checkbox or radio group the checked button's export value or "Off".
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws MemoryException when the value would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function value(): string {}

    /**
     * What the field's value is when this button is checked, as UTF-8. Null for any other field type,
     * and when the button gives none.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws MemoryException when the value would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function exportValue(): ?string {}

    /**
     * Whether this checkbox or radio button is checked; false for any other field type.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function isChecked(): bool {}

    /**
     * The widget's rectangle on its page, in points.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function rect(): Rect {}

    /**
     * This widget's place among the field's widgets, starting at 0.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened;
     *         or when PDFium cannot read the field's group
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function controlIndex(): int {}

    /**
     * The number of widgets the field has.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened;
     *         or when PDFium cannot read the field's group
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function controlCount(): int {}

    /**
     * The options of a combo box or list box, in order, with which are selected; an empty array for
     * any other type.
     *
     * @return FormFieldOption[]
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws MemoryException when the options would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function options(): array {}

    /**
     * The field's flags, limited to those that apply to its type.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function fontSize(): ?float {}

    /**
     * The font colour from the field's default appearance (/DA), or the document's /AcroForm /DA
     * when the field has none, with alpha 255. Converts greyscale and CMYK colours to RGB. Null
     * when the chosen /DA sets no colour or neither is present.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function fontColor(): ?Color {}

    /**
     * The JavaScript attached to one of the field's additional actions (/AA), as UTF-8, including
     * scripts inherited from a parent field. Never executes the script. Null when the field has no
     * script for that event or the script is empty.
     *
     * @throws PdfiumException when the field is gone: its widget was removed or its page flattened
     * @throws MemoryException when the script would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function select(int $option, bool $selected = true): void {}
}

/**
 * The page's text as PDFium read it once. It keeps its page and document alive, and its methods
 * throw as the Page's do once the page is deleted or its position unknown. They also throw once a
 * text object or form XObject is removed through its Page or one sharing its copy. After clip(),
 * transform() or flatten() on that Page (or one sharing its copy), textObject() also throws
 * PdfiumException.
 *
 * @strict-properties
 * @not-serializable
 */
final class TextPage
{
    private function __construct() {}

    /**
     * The same as Page::text().
     *
     * @throws MemoryException when the text would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function text(): string {}

    /**
     * The number of characters: the size of chars().
     *
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function charCount(): int {}

    /**
     * The characters of text(), in the same order: all of them, or $length of them from the character
     * index $start, fewer when the text ends first; a null $length means every character from $start.
     * The character index is the one search(), webLinks(), charIndexAt() and textObject() use; the returned list
     * starts at 0 for the character at $start. PDFium counts a character outside the Basic Multilingual
     * Plane as two; the second one's text is empty.
     *
     * @return Char[]
     * @throws \ValueError when $start is outside 0..charCount() or $length is negative
     * @throws MemoryException when the characters would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function chars(int $start = 0, ?int $length = null): array {}

    /**
     * The index of the character at this point, or null. The tolerances are the width and height of
     * an area centred on the point, so a character up to half a tolerance away also counts.
     *
     * @throws \ValueError when a coordinate or tolerance is not finite, or a tolerance is negative
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function charIndexAt(float $x, float $y, float $xTolerance = 0.0, float $yTolerance = 0.0): ?int {}

    /**
     * The text object holding the character at $index, or null for generated characters (such as
     * inserted spaces and line breaks) or objects that cannot be located on the page (including
     * those nested deeper than 100 FormXObject levels).
     *
     * @throws \ValueError when $index is outside 0..charCount()-1
     * @throws MemoryException when the object wrapper or record table would not fit under memory_limit
     * @throws PdfiumException when the page was deleted, its position is unknown after a failed
     *         edit, it was replaced by clip(), transform() or flatten() through its Page or one
     *         sharing its copy, or a text object or form XObject was removed since textPage() was
     *         called
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function textObject(int $index): ?TextObject {}

    /**
     * The text of the characters whose centre is inside the rectangle or on its edge, as UTF-8.
     *
     * @throws \ValueError when a side of $rect is unset or one its constructor refuses, as in one made without it
     * @throws MemoryException when the text would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function textInEach(array $rects): array {}

    /**
     * Every match of $needle in text(), in order.
     *
     * @param bool $matchCase without it, case is ignored for every alphabet in the Basic Multilingual
     *        Plane, one character for one: "ß" does not match "SS"
     * @param bool $wholeWord only matches that, where they start or end with a letter or digit, have no
     *        other one right before or after them; the characters of scripts written without spaces
     *        between words, such as Chinese, Japanese and Thai, do not count as letters
     * @param bool $overlapping look for the next match from the second character of the last one,
     *        not from after its end
     * @return TextMatch[]
     * @throws \ValueError when $needle is empty, not valid UTF-8 or contains a NUL byte
     * @throws MemoryException when the matches would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function search(string $needle, bool $matchCase = false, bool $wholeWord = false, bool $overlapping = false): array {}

    /**
     * The http, https and www URLs and the email addresses written in the text, which PDFium finds
     * by their shape; link annotations are not included: Page::links() gives those.
     *
     * @return WebLink[]
     * @throws MemoryException when the links would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function webLinks(): array {}
}

/**
 * @strict-properties
 * @not-serializable
 */
final class PageIterator implements \Iterator
{
    private function __construct() {}

    /**
     * The page at the current position, loaded on the first call and again when an edit has deleted
     * it, moved it away from key() or left its position unknown. A Page returned earlier keeps
     * following its own page.
     *
     * @throws PdfiumException when the iterator is past the last page
     * @throws FormatException when PDFium cannot load the page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function current(): Page {}

    public function key(): int {}

    public function next(): void {}

    public function rewind(): void {}

    /**
     * Whether the iterator is on a page.
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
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
    private function __construct() {}

    /**
     * Creates a zero-initialised, tightly packed bitmap.
     *
     * @throws \ValueError when $width or $height is outside 1..65500, or $width * $height exceeds 100,000,000
     * @throws MemoryException when the bitmap would not fit under memory_limit
     */
    public static function create(int $width, int $height, BitmapFormat $format = BitmapFormat::Bgra): Bitmap {}

    /**
     * Creates a bitmap from raw pixel bytes, keeping any custom row stride padding.
     *
     * @param int|null $stride bytes per row; null uses tight packing ($width * bytes per pixel)
     * @throws \ValueError when $width or $height is outside 1..65500, $width * $height exceeds
     *         100,000,000, $stride is below $width * bytes per pixel or is 2 GiB or more, or
     *         strlen($pixels) is not $stride * $height
     * @throws MemoryException when the bitmap would not fit under memory_limit
     */
    public static function fromPixels(string $pixels, int $width, int $height, BitmapFormat $format, ?int $stride = null): Bitmap {}

    /**
     * Decodes a PNG from bytes into a tightly packed 8-bit bitmap. Greyscale (1, 2, 4, 8 or 16-bit)
     * without alpha or tRNS becomes Gray; RGB (8 or 16-bit) or opaque palette becomes Bgr; RGBA,
     * greyscale with alpha, or any PNG with tRNS becomes Bgra with straight alpha. Handles Adam7
     * interlacing; applies no gamma or ICC conversion.
     *
     * @throws \ValueError when $bytes is empty
     * @throws FormatException when $bytes is not a valid PNG or its dimensions are outside
     *         1..65,500 per side or exceed 100,000,000 pixels
     * @throws MemoryException when the decoded bitmap and row pointers would not fit under
     *         memory_limit, or libpng fails to allocate its reader
     */
    public static function fromPngString(string $bytes): Bitmap {}

    /**
     * Reads a PNG through PHP streams (open_basedir and stream wrappers apply) and decodes it as
     * fromPngString() does.
     *
     * @throws \ValueError when $path is empty or contains a null byte
     * @throws FileException when $path cannot be read, is too long, or is outside open_basedir
     * @throws FormatException when the file is empty or invalid (same checks as fromPngString())
     * @throws MemoryException when the file does not fit under memory_limit (plus the checks in
     *         fromPngString())
     */
    public static function fromPngFile(string $path): Bitmap {}

    /**
     * Decodes a JPEG from bytes into a tightly packed 8-bit bitmap. Greyscale becomes Gray;
     * CMYK/YCCK and RGB/YCbCr become Bgr (honouring Adobe APP14 inversion for CMYK/YCCK). EXIF
     * orientation is not applied.
     *
     * @throws \ValueError when $bytes is empty
     * @throws FormatException when $bytes is not a valid JPEG or its dimensions are outside
     *         1..65,500 per side or exceed 100,000,000 pixels
     * @throws MemoryException when the decoded bitmap or temporary decode buffers would not fit
     *         under memory_limit, or a decode size overflows
     */
    public static function fromJpegString(string $bytes): Bitmap {}

    /**
     * Reads a JPEG through PHP streams (open_basedir and stream wrappers apply) and decodes it as
     * fromJpegString() does.
     *
     * @throws \ValueError when $path is empty or contains a null byte
     * @throws FileException when $path cannot be read, is too long, or is outside open_basedir
     * @throws FormatException when the file is empty or invalid (same checks as fromJpegString())
     * @throws MemoryException when the file does not fit under memory_limit (plus the checks in
     *         fromJpegString())
     */
    public static function fromJpegFile(string $path): Bitmap {}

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
     * Fills a rectangle in pixels (top-left origin), replacing pixels directly without alpha
     * blending. Clipped to the bitmap; non-positive $width or $height does nothing. Alpha is
     * ignored on opaque formats (Gray converts RGB to grey; Bgrx writes 255 to the unused byte).
     *
     * @throws \ValueError when a component of $color is unset or outside 0..255, as in one made
     *         without its constructor
     */
    public function fillRect(Color $color, int $x, int $y, int $width, int $height): void {}

    /**
     * Converts a bitmap pixel coordinate (top-left origin) to unrotated PDF page points, as
     * TextPage, Page::linkAt() and Page::formFieldAt() use them, from the transform snapshotted
     * when Page::render() or Page::renderWithMatrix() created the bitmap. Returns null on bitmaps
     * not created by Page::render() or Page::renderWithMatrix(), or if the page is empty or the
     * render transform is not invertible. Does not clamp out-of-bounds coordinates.
     *
     * @throws \ValueError when $x or $y is not finite
     * @throws \ArithmeticError when the result is not finite
     */
    public function toPage(float $x, float $y): ?Point {}

    /**
     * Converts an unrotated PDF page point to rounded integer bitmap pixel coordinates [x, y]
     * (top-left origin), from the transform snapshotted when Page::render() or
     * Page::renderWithMatrix() created the bitmap. Returns null on bitmaps not created by
     * Page::render() or Page::renderWithMatrix(), or if the page is empty or the render transform
     * is not invertible. Does not clamp out-of-bounds coordinates.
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
     * @throws MemoryException when the PNG would not fit under memory_limit
     * @throws PdfiumException when encoding fails
     */
    public function toPng(): string {}

    /**
     * 8-bit JPEG: grey for Gray, RGB otherwise; Bgra is drawn on white.
     *
     * @throws \ValueError when $quality is outside 1..100
     * @throws MemoryException when the JPEG would not fit under memory_limit
     * @throws PdfiumException when encoding fails
     */
    public function toJpeg(int $quality = 85): string {}

    /**
     * Writes through PHP streams, so open_basedir and stream wrappers apply.
     *
     * @throws \ValueError when $path is empty
     * @throws FileException when $path cannot be written, or could only be overwritten in place while a
     *         lazily opened document reads it; the PHP warning saying why is its previous exception
     * @throws MemoryException when the PNG would not fit under memory_limit
     * @throws PdfiumException when encoding fails
     */
    public function savePng(string $path): void {}

    /**
     * Writes through PHP streams, so open_basedir and stream wrappers apply.
     *
     * @throws \ValueError when $path is empty or $quality is outside 1..100
     * @throws FileException when $path cannot be written, or could only be overwritten in place while a
     *         lazily opened document reads it; the PHP warning saying why is its previous exception
     * @throws MemoryException when the JPEG would not fit under memory_limit
     * @throws PdfiumException when encoding fails
     */
    public function saveJpeg(string $path, int $quality = 85): void {}
}

/**
 * The join style between stroked line segments, matching PDFium's FPDF_LINEJOIN_* constants.
 */
enum LineJoin
{
    case Miter;
    case Round;
    case Bevel;
}

/**
 * The cap style at the ends of stroked open paths, matching PDFium's FPDF_LINECAP_* constants.
 */
enum LineCap
{
    case Butt;
    case Round;
    case ProjectingSquare;
}

/**
 * The fill rule of a path object, matching PDFium's FPDF_FILLMODE_* constants.
 */
enum FillMode
{
    case None;
    case Alternate;
    case Winding;
}

/**
 * The command type of a logical PathSegment.
 */
enum PathSegmentType
{
    case MoveTo;
    case LineTo;
    case BezierTo;
    case Unknown;
}

/**
 * One logical segment of a path, clip path or glyph outline. See the behaviour docs for Bezier
 * grouping, Unknown entries and non-finite skipping.
 */
final readonly class PathSegment
{
    public PathSegmentType $type;
    public Point $point;
    public ?Point $control1;
    public ?Point $control2;
    public bool $closes;

    private function __construct() {}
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
 * Metadata reported by PDFium for an ImageObject.
 */
final readonly class ImageMetadata
{
    public int $width;
    public int $height;
    public float $horizontalDpi;
    public float $verticalDpi;
    public ?int $bitsPerPixel;
    public ColorSpace $colorSpace;
    public ?int $markedContentId;

    private function __construct() {}
}

/**
 * A blend mode for PageObject::setBlendMode(). Each value is the PDF name.
 */
enum BlendMode: string
{
    case Normal = 'Normal';
    case Multiply = 'Multiply';
    case Screen = 'Screen';
    case Overlay = 'Overlay';
    case Darken = 'Darken';
    case Lighten = 'Lighten';
    case ColorDodge = 'ColorDodge';
    case ColorBurn = 'ColorBurn';
    case HardLight = 'HardLight';
    case SoftLight = 'SoftLight';
    case Difference = 'Difference';
    case Exclusion = 'Exclusion';
    case Hue = 'Hue';
    case Saturation = 'Saturation';
    case Color = 'Color';
    case Luminosity = 'Luminosity';
}

/**
 * An object in a page's content: text, a path, an image, a shading or a form XObject. Objects come
 * from Page::objects(), Page::object(), Page::removeObject(), TextPage::textObject(),
 * FormXObject::objects(), FormXObject::object(), PathObject::create(), PathObject::fromRect(),
 * ImageObject::create(), TextObject::create(), PageXObject::toFormObject() and Page::stamp(); they
 * cannot be created with new. An object on a page keeps its page and document alive; a removed
 * object or a newly created ImageObject, TextObject or FormXObject keeps its document alive; a newly
 * created PathObject keeps neither alive until inserted. Each listing returns new objects, so two
 * for the same content are not ==; compare what they read, such as bounds().
 *
 * Edits reach the file when the page is written back, which can lose content or convert colours.
 * Objects inside a FormXObject cannot be edited. An edit throws PdfiumException while another Page
 * holds edits to the page, or once another Page wrote, clipped, transformed or flattened it.
 *
 * It follows its page when pages are moved, added or deleted. Once the object is gone, every
 * method throws PdfiumException. It is gone when its page is deleted, its position is unknown after
 * a failed edit, its page is clipped, transformed or flattened through the Page that listed it (or
 * one sharing its copy), or PDFium failed to insert it.
 *
 * Annotation::objects() lists the objects of an annotation. Their setters change nothing on the page
 * or in the file until Annotation::updateObject(). They keep working after Page::clip() and
 * Page::transform(), and throw once Annotation::removeObject() destroys them, their annotation is
 * removed or its page is flattened.
 *
 * @strict-properties
 * @not-serializable
 */
abstract class PageObject
{
    final private function __construct() {}

    /**
     * The object's bounding box. For an object on the page this is in page space; for an object
     * inside a FormXObject it is in that form's own space, and the form's matrix() is not applied.
     * Its page rectangle is $form->matrix()->applyToRect($child->bounds()); for a form inside a
     * form, $inner->matrix()->multiply($outer->matrix())->applyToRect($child->bounds()).
     *
     * @throws FormatException when PDFium cannot read the bounds
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function bounds(): Rect {}

    /**
     * The object's own transformation matrix, as PDFium reports it. Parent matrices are not
     * applied: a child's page matrix is $child->matrix()->multiply($form->matrix()), the child's own
     * matrix first.
     *
     * @throws FormatException when PDFium cannot read the matrix, as for shading objects, or reports a value that is not finite
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function matrix(): Matrix {}

    /**
     * Replaces the object's transformation matrix.
     *
     * @throws \ValueError when a value of $matrix is unset, not finite or outside 32-bit float
     *         range
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium (as on a ShadingObject) or another
     *         Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setMatrix(Matrix $matrix): void {}

    /**
     * Applies $matrix after the object's current matrix.
     *
     * @throws \ValueError when a value of $matrix or of the result is unset, not finite or outside
     *         32-bit float range
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function transform(Matrix $matrix): void {}

    /**
     * The fill colour, or null when PDFium reports none, as it does for shading objects and images
     * other than image masks.
     *
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function fillColor(): ?Color {}

    /**
     * Sets the fill colour, alpha included. It replaces a pattern fill.
     *
     * @throws \ValueError when a component of $color is unset or outside 0..255
     * @throws UnsupportedException when the object is inside a form XObject, or fillColor() is null
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setFillColor(Color $color): void {}

    /**
     * The stroke colour, or null when PDFium reports none, as it does for shading objects and
     * images other than image masks.
     *
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function strokeColor(): ?Color {}

    /**
     * Sets the stroke colour, alpha included. It replaces a pattern stroke.
     *
     * @throws \ValueError when a component of $color is unset or outside 0..255
     * @throws UnsupportedException when the object is inside a form XObject, or strokeColor() is
     *         null
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setStrokeColor(Color $color): void {}

    /**
     * The rendered fill tiling pattern as a Bitmap, or null when the object has none or PDFium
     * cannot render it.
     *
     * @throws FormatException when PDFium returns an unreadable pattern bitmap
     * @throws MemoryException when the pattern bitmap would not fit under memory_limit
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function fillPattern(): ?Bitmap {}

    /**
     * The rendered stroke tiling pattern as a Bitmap, or null when the object has none or PDFium
     * cannot render it.
     *
     * @throws FormatException when PDFium returns an unreadable pattern bitmap
     * @throws MemoryException when the pattern bitmap would not fit under memory_limit
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function strokePattern(): ?Bitmap {}

    /**
     * The stroke width; 0.0 when PDFium reports none. PDFium reports 1.0 for image and shading
     * objects.
     *
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function strokeWidth(): float {}

    /**
     * Sets the stroke width, clamped to 32-bit float range.
     *
     * @throws \ValueError when $width is negative or not finite
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setStrokeWidth(float $width): void {}

    /**
     * The line join; LineJoin::Miter when PDFium reports none.
     *
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function lineJoin(): LineJoin {}

    /**
     * Sets the line join.
     *
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setLineJoin(LineJoin $join): void {}

    /**
     * The line cap; LineCap::Butt when PDFium reports none.
     *
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function lineCap(): LineCap {}

    /**
     * Sets the line cap.
     *
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setLineCap(LineCap $cap): void {}

    /**
     * The dash phase; 0.0 when PDFium reports none. PDFium reports 1.0 for image and shading objects.
     *
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function dashPhase(): float {}

    /**
     * The dash lengths, empty when the line is solid or PDFium reports none.
     *
     * @return float[]
     * @throws MemoryException when the array would not fit under memory_limit
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function dashArray(): array {}

    /**
     * Sets the dash lengths (ints or floats) and phase together, clamped to 32-bit float range; an
     * empty array makes the line solid.
     *
     * @throws \TypeError when an element of $lengths is not an int or float
     * @throws \ValueError when a length is negative or not finite, every length rounds to 0, or
     *         $phase is not finite
     * @throws MemoryException when the lengths would not fit under memory_limit
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setDashPattern(array $lengths, float $phase = 0.0): void {}

    /**
     * Sets the dash phase without changing the dash lengths, clamped to 32-bit float range.
     *
     * @throws \ValueError when $phase is not finite
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setDashPhase(float $phase): void {}

    /**
     * Whether the object contains transparency.
     *
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function hasTransparency(): bool {}

    /**
     * Sets the blend mode. There is no getter for it.
     *
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the object is gone, or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setBlendMode(BlendMode $mode): void {}

    /**
     * Whether the object is shown; false when it is hidden with setActive(false).
     *
     * @throws PdfiumException when the object is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function isActive(): bool {}

    /**
     * Shows or hides the object. A hidden object is not drawn and is left out of the saved file. It
     * does not hide an annotation's object.
     *
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setActive(bool $active = true): void {}

    /**
     * Whether the object is detached: newly created (PathObject::create(), PathObject::fromRect(),
     * ImageObject::create(), TextObject::create(), PageXObject::toFormObject()) or removed (remove(),
     * Page::removeObject()) and not inserted onto a page.
     *
     * @throws PdfiumException when the object is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function isDetached(): bool {}

    /**
     * Takes the object off its page and leaves it detached; Page::insertObject() puts it back.
     * It is freed with its last PHP reference. Later objects move down one index.
     *
     * @throws UnsupportedException when the object is inside a form XObject or belongs to an annotation
     * @throws PdfiumException when the object is detached or gone, or PDFium or another Page
     *         refuses the removal
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function remove(): void {}

    /**
     * The content marks (marked-content sequences) the object sits in, outermost first; empty when
     * it has none.
     *
     * @return ContentMark[]
     * @throws MemoryException when the marks would not fit under memory_limit
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function marks(): array {}

    /**
     * The object's marked-content ID (MCID), from the outermost mark that has one; null when none
     * has.
     *
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function markedContentId(): ?int {}

    /**
     * Adds a content mark with the tag $name inside the object's other marks. Objects in exactly
     * the same marked sequences get it too. PDFium cuts a name longer than 254 bytes when it reads
     * the saved page.
     *
     * @throws \ValueError when $name contains a null byte
     * @throws MemoryException when the mark would not fit under memory_limit
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function addMark(string $name): ContentMark {}

    /**
     * Puts a mark of another object of the same document on this one too. The objects then share
     * the mark and its parameters; neighbouring objects are saved in one marked sequence. A mark
     * that uses a named property list may not survive on another page: use addMark() there.
     *
     * @throws \ValueError when $mark belongs to another document, or either object is a PathObject
     *         not yet inserted onto a page
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the object is gone, the mark was removed or its object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function addExistingMark(ContentMark $mark): void {}

    /**
     * Removes a mark from the object, and from others in exactly the same marked sequences. A mark
     * put on the object twice is removed once.
     *
     * @throws \ValueError when the object does not have $mark
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the object is gone, the mark was already removed, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function removeMark(ContentMark $mark): void {}

    /**
     * The clip paths applied to the object, each as a list of PathSegment values; empty when
     * unclipped. See the behaviour docs for coordinate spaces, Bezier grouping, non-finite
     * skipping, dropped enclosing clips and /BBox outer paths.
     *
     * @return list<list<PathSegment>>
     * @throws MemoryException when the clip paths would not fit under memory_limit
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function clipPaths(): array {}

    /**
     * Applies $matrix to the object's clip path. Does nothing when the object is unclipped
     * (though on a page, the page is still marked edited).
     *
     * @throws \ValueError when a value of $matrix is unset, not finite or outside 32-bit float
     *         range, or the transformed clip path falls outside 32-bit float range
     * @throws UnsupportedException when the object is inside a form XObject
     * @throws PdfiumException when the object is gone, or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function transformClipPath(Matrix $matrix): void {}
}

/**
 * The text rendering mode of a TextObject, matching PDFium's FPDF_TEXTRENDERMODE_* constants.
 */
enum TextRenderMode
{
    case Unknown;
    case Fill;
    case Stroke;
    case FillStroke;
    case Invisible;
    case FillClip;
    case StrokeClip;
    case FillStrokeClip;
    case Clip;
}

/**
 * A text object.
 *
 * @strict-properties
 * @not-serializable
 */
final class TextObject extends PageObject
{
    /**
     * Creates a detached text object without text, bound to $document. It keeps $document alive
     * until destroyed, but does not need $font to stay alive.
     *
     * @param Font $font a font loaded into $document, or one that a text object of $document uses,
     *        which may lack characters the document did not need
     * @param float $fontSize the size in points; PDFium accepts 0 and negative sizes here
     * @throws \ValueError when $font belongs to another document, or $fontSize is not finite or does
     *         not fit in a 32-bit float
     * @throws MemoryException when PDFium cannot create the text object
     * @throws PdfiumException when the font is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public static function create(Document $document, Font $font, float $fontSize): TextObject {}

    /**
     * The four corners of the object's transformed box, in the order PDFium gives them and in the
     * same space as bounds().
     *
     * @throws FormatException when PDFium cannot read the rotated bounds, or reports a corner that is not finite
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function rotatedBounds(): Quad {}

    /**
     * The object's text as UTF-8. Joined hyphens become "-" and other U+0002 or U+FFFE markers are
     * omitted to match Page::text(). Inactive objects return "".
     *
     * @throws FormatException when PDFium cannot load the page's text
     * @throws MemoryException when the text would not fit under memory_limit
     * @throws PdfiumException when the object is detached, belongs to an annotation, or is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function text(): string {}

    /**
     * The object's font size in points.
     *
     * @throws FormatException when PDFium cannot read the font size, or reports one that is not finite
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function fontSize(): float {}

    /**
     * The object's text rendering mode.
     *
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function renderMode(): TextRenderMode {}

    /**
     * A Bitmap rasterisation of the text object in BitmapFormat::Bgra scaled by $scale, or null
     * when unavailable or empty.
     *
     * @throws \ValueError when $scale is not finite, not greater than 0, does not fit in a 32-bit
     *         float (including values that round to 0), or scales the object's bounds above 65,500
     *         pixels per side or 100,000,000 total pixels
     * @throws FormatException when PDFium returns an unreadable bitmap
     * @throws MemoryException when the bitmap would not fit under memory_limit
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function renderedBitmap(float $scale = 1.0): ?Bitmap {}

    /**
     * The font used by this text object.
     *
     * @throws FormatException when PDFium cannot read the font
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function font(): Font {}

    /**
     * Replaces the object's text, encoded with its own font. PDFium loses characters the font lacks
     * without an error. An ActualText entry in marks() is kept, so text() still returns the old text.
     *
     * @throws \ValueError when $text is empty, is not valid UTF-8, or contains a null byte
     * @throws MemoryException when the text would not fit under memory_limit
     * @throws UnsupportedException when the text is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setText(string $text): void {}

    /**
     * Replaces the object's text with raw character codes of its font, without any mapping from
     * Unicode.
     *
     * @param int[] $charcodes
     * @throws \TypeError when $charcodes contains anything but int
     * @throws \ValueError when $charcodes is empty, or a code is not between 0 and 4294967295
     * @throws MemoryException when the codes would not fit under memory_limit
     * @throws UnsupportedException when the text is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setCharcodes(array $charcodes): void {}

    /**
     * Places each character after the first at an offset from the object's origin, in text space
     * along the direction of the text. Set the text first: replacing it resets the positions.
     * Existing text with character or word spacing (Tc, Tw) is saved with other positions.
     *
     * @param float[] $positions one offset fewer than the object has characters
     * @throws \TypeError when $positions contains anything but int or float
     * @throws \ValueError when $positions is empty, or a position is not finite or does not fit in a
     *         32-bit float
     * @throws MemoryException when the positions would not fit under memory_limit
     * @throws UnsupportedException when the text is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit,
     *         which includes a wrong number of positions
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setPositions(array $positions): void {}

    /**
     * Sets the object's font size in points. Call it before setText() and setPositions(): on existing
     * text, bounds() and render() keep the old character positions until setText(), and saving scales
     * the offsets from setPositions().
     *
     * @throws \ValueError when $fontSize is not finite, is negative, or does not fit in a 32-bit float
     * @throws UnsupportedException when the text is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setFontSize(float $fontSize): void {}

    /**
     * Sets the object's text rendering mode. PDFium cannot save a page with an active text object in
     * one of the clip modes. Changing text from a clip mode to another one drops its clip from the
     * saved file. After a stroke mode on a new object, call setStrokeWidth(), or render() leaves the
     * outline out.
     *
     * @throws \ValueError when $mode is TextRenderMode::Unknown
     * @throws UnsupportedException when the text is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setRenderMode(TextRenderMode $mode): void {}
}

/**
 * The format of the font program passed to Font::load(). TrueType also covers OpenType fonts (.otf).
 */
enum FontType
{
    case Type1;
    case TrueType;
}

/**
 * A font loaded into a Document, or used by a TextObject. A loaded font keeps its document alive and
 * does not depend on any page. A font from TextObject::font() keeps that object's handle alive, and
 * becomes unusable if its page is deleted, clipped, transformed or flattened, its position is
 * unknown, or inserting the text object (or an enclosing form XObject) fails. The font of an
 * annotation's text works as long as its object; see PageObject.
 *
 * @strict-properties
 * @not-serializable
 */
final class Font
{
    /**
     * Loads one of the 14 standard fonts, such as "Helvetica-Bold", without embedding it. PDFium
     * also accepts some aliases: "Arial" gives Helvetica.
     *
     * @throws \ValueError when $name contains a null byte
     * @throws PdfiumException when PDFium does not know the font
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public static function standard(Document $document, string $name): Font {}

    /**
     * Embeds a font program in $document. PDFium copies $data outside memory_limit and does not
     * check that it matches $type.
     *
     * @param bool $cid true makes every character of the font usable, but characters that share a
     *        glyph, often the space and hyphen, read back as one of them; false is for Type 1
     *        fonts, which other viewers misread with true, and for plain ASCII text in TrueType fonts:
     *        it gets the apostrophe and backtick wrong, and loses accented letters and most other
     *        characters without an error
     * @throws \ValueError when $data is empty or is 4 GiB or more
     * @throws FormatException when PDFium cannot load the font
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public static function load(Document $document, string $data, FontType $type, bool $cid = true): Font {}

    /**
     * Embeds a TrueType font program as a CIDFontType2 font with your own ToUnicode CMap and
     * CIDToGIDMap instead of generated ones.
     *
     * @param string $toUnicodeCMap the CMap program that maps character codes to Unicode
     * @param string $cidToGidMap two big-endian bytes per CID: its glyph index
     * @throws \ValueError when a string is empty or is 4 GiB or more, $toUnicodeCMap contains a
     *         null byte, or $cidToGidMap has an odd number of bytes
     * @throws FormatException when PDFium cannot load the font
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public static function loadCidType2(Document $document, string $data, string $toUnicodeCMap, string $cidToGidMap): Font {}

    /**
     * ISO 32000-1 Table 123: all glyphs have the same width.
     *
     * @var int
     */
    public const FLAG_FIXED_PITCH = 1;
    /**
     * ISO 32000-1 Table 123: glyphs have serifs.
     *
     * @var int
     */
    public const FLAG_SERIF = 2;
    /**
     * ISO 32000-1 Table 123: font contains glyphs outside the Adobe standard Latin character set.
     *
     * @var int
     */
    public const FLAG_SYMBOLIC = 4;
    /**
     * ISO 32000-1 Table 123: glyphs resemble cursive handwriting.
     *
     * @var int
     */
    public const FLAG_SCRIPT = 8;
    /**
     * ISO 32000-1 Table 123: font uses the Adobe standard Latin character set or a subset of it.
     *
     * @var int
     */
    public const FLAG_NONSYMBOLIC = 32;
    /**
     * ISO 32000-1 Table 123: glyphs have dominant vertical strokes that are slanted.
     *
     * @var int
     */
    public const FLAG_ITALIC = 64;
    /**
     * ISO 32000-1 Table 123: font contains no lowercase letters.
     *
     * @var int
     */
    public const FLAG_ALL_CAP = 65536;
    /**
     * ISO 32000-1 Table 123: lowercase letters are scaled-down uppercase forms.
     *
     * @var int
     */
    public const FLAG_SMALL_CAP = 131072;
    /**
     * ISO 32000-1 Table 123: bold glyphs are drawn with extra pixels at small text sizes.
     *
     * @var int
     */
    public const FLAG_FORCE_BOLD = 262144;

    private function __construct() {}

    /**
     * The font's PostScript base name as UTF-8, or null when unavailable.
     *
     * @throws FormatException when PDFium reports an inconsistent name length
     * @throws MemoryException when the name would not fit under memory_limit
     * @throws PdfiumException when the font is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function baseName(): ?string {}

    /**
     * The font's family name as UTF-8, or null when unavailable.
     *
     * @throws FormatException when PDFium reports an inconsistent name length
     * @throws MemoryException when the name would not fit under memory_limit
     * @throws PdfiumException when the font is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function familyName(): ?string {}

    /**
     * Whether the font is embedded in the PDF document (Type 3 fonts report true; see the
     * behaviour docs).
     *
     * @throws FormatException when PDFium cannot determine whether the font is embedded
     * @throws PdfiumException when the font is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function isEmbedded(): bool {}

    /**
     * The decoded font program bytes (or substitute font bytes when not embedded), or null when
     * unavailable (for example for Type 3 fonts).
     *
     * @throws FormatException when PDFium fails to read the font data
     * @throws MemoryException when the font data would not fit under memory_limit
     * @throws PdfiumException when the font is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function data(): ?string {}

    /**
     * The font descriptor flags defined in ISO 32000-1 Table 123, masked to the 19 defined bits
     * (0x7FFFF).
     *
     * @throws FormatException when PDFium cannot read the font flags
     * @throws PdfiumException when the font is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function flags(): int {}

    /**
     * The font weight (for example 400 or 700), or null when unavailable.
     *
     * @throws PdfiumException when the font is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function weight(): ?int {}

    /**
     * The italic angle in degrees counter-clockwise from vertical, or null when unavailable.
     *
     * @throws PdfiumException when the font is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function italicAngle(): ?int {}

    /**
     * The maximum distance above the baseline in points at $fontSize, or null when unavailable.
     * Normalises -0.0 to 0.0 on input and output.
     *
     * @throws \ValueError when $fontSize is not finite, is negative, or does not fit in a 32-bit float
     * @throws PdfiumException when the font is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function ascent(float $fontSize): ?float {}

    /**
     * The maximum distance below the baseline in points at $fontSize (typically negative), or null
     * when unavailable. Normalises -0.0 to 0.0 on input and output.
     *
     * @throws \ValueError when $fontSize is not finite, is negative, or does not fit in a 32-bit float
     * @throws PdfiumException when the font is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function descent(float $fontSize): ?float {}

    /**
     * The advance width of the single Unicode character $char in points at $fontSize, or null when
     * unavailable. Normalises -0.0 to 0.0 on input and output.
     *
     * @throws \ValueError when $char is not a single valid UTF-8 character, or $fontSize is not
     *         finite, is negative, or does not fit in a 32-bit float
     * @throws PdfiumException when the font is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function glyphWidth(string $char, float $fontSize): ?float {}

    /**
     * The outline segments of the single Unicode character $char at font size 1, or null when
     * unavailable (for example for space, a missing glyph, or a Type 3 font). Multiply the
     * coordinates by the font size to match glyphWidth().
     *
     * @return list<PathSegment>|null
     * @throws \ValueError when $char is not a single valid UTF-8 character
     * @throws MemoryException when the glyph path segments would not fit under memory_limit
     * @throws PdfiumException when the font is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function glyphPath(string $char): ?array {}
}

/**
 * A path object: lines, curves and rectangles. New paths from create() or fromRect() start
 * detached and invisible (FillMode::None, not stroked); call setDrawMode() to fill or stroke them,
 * and setFillColor() or setStrokeColor() if you do not want the default black.
 *
 * @strict-properties
 * @not-serializable
 */
final class PathObject extends PageObject
{
    /**
     * Creates a detached path object starting with a MoveTo segment at ($x, $y).
     *
     * @throws \ValueError when $x or $y is not finite or does not fit in a 32-bit float
     * @throws MemoryException when PDFium cannot create the path object
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public static function create(float $x, float $y): PathObject {}

    /**
     * Creates a detached closed rectangular path object from $rect.
     *
     * @throws \ValueError when a side of $rect is unset or not finite, left is greater than right
     *         or bottom is greater than top, or a side, width, height, or rounded left + width /
     *         bottom + height does not fit in a 32-bit float
     * @throws MemoryException when PDFium cannot create the path object
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public static function fromRect(Rect $rect): PathObject {}

    /**
     * Appends a MoveTo segment at ($x, $y) to start a new subpath.
     *
     * @throws \ValueError when $x or $y is not finite or does not fit in a 32-bit float
     * @throws UnsupportedException when the path is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function moveTo(float $x, float $y): void {}

    /**
     * Appends a LineTo segment from the current point to ($x, $y).
     *
     * @throws \ValueError when $x or $y is not finite or does not fit in a 32-bit float
     * @throws UnsupportedException when the path is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function lineTo(float $x, float $y): void {}

    /**
     * Appends a cubic Bezier curve from the current point to ($x3, $y3) with control points
     * ($x1, $y1) and ($x2, $y2).
     *
     * @throws \ValueError when a coordinate is not finite or does not fit in a 32-bit float
     * @throws UnsupportedException when the path is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function bezierTo(float $x1, float $y1, float $x2, float $y2, float $x3, float $y3): void {}

    /**
     * Closes the current subpath.
     *
     * @throws UnsupportedException when the path is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function close(): void {}

    /**
     * Sets the path's fill rule and whether it is stroked.
     *
     * @throws UnsupportedException when the path is inside a form XObject
     * @throws PdfiumException when the object is gone, or PDFium or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setDrawMode(FillMode $fillMode, bool $stroke): void {}

    /**
     * The logical segments of this path, in the path's own coordinate space (before matrix() is
     * applied). See the behaviour docs for Bezier grouping, Unknown entries and non-finite
     * skipping.
     *
     * @return list<PathSegment>
     * @throws MemoryException when the segments would not fit under memory_limit
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function segments(): array {}

    /**
     * The path's fill rule, or FillMode::None when it is not filled.
     *
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function fillMode(): FillMode {}

    /**
     * Whether the path is stroked.
     *
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function isStroked(): bool {}
}

/**
 * An image object. PDFium reports no fill or stroke colour for it, unless it is an image mask,
 * which paints with the fill colour. New images from create() start detached and empty; call
 * setBitmap(), loadJpegString() or loadJpegFile() to supply image data and setMatrix() to position
 * them. Mutators keep the object's matrix and invalidate cached images across loaded pages.
 *
 * @strict-properties
 * @not-serializable
 */
final class ImageObject extends PageObject
{
    /**
     * Creates a detached, empty image object bound to $document. It keeps $document alive until
     * destroyed.
     *
     * @throws MemoryException when PDFium cannot create the image object
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public static function create(Document $document): ImageObject {}

    /**
     * Replaces the image's pixel data from $bitmap. Other objects that use the same image from the
     * file then draw the new one too.
     *
     * @throws MemoryException when the loaded-page list does not fit under memory_limit, or PDFium
     *         cannot wrap the bitmap
     * @throws UnsupportedException when the image is inside a form XObject
     * @throws PdfiumException when the object is gone, another Page refuses the edit, or PDFium
     *         cannot set the bitmap
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function setBitmap(Bitmap $bitmap): void {}

    /**
     * Replaces the image with raw JPEG bytes (/DCTDecode) without re-encoding or Bitmap's
     * 100,000,000-pixel ceiling.
     *
     * @throws \ValueError when $bytes is empty or is 2 GiB or more
     * @throws FormatException when the JPEG is invalid, corrupted, has a side above 65,500 pixels,
     *         or PDFium cannot load it
     * @throws MemoryException when the loaded-page list does not fit under memory_limit
     * @throws UnsupportedException when the image is inside a form XObject
     * @throws PdfiumException when the object is gone or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function loadJpegString(string $bytes): void {}

    /**
     * Reads a JPEG through PHP streams (open_basedir and stream wrappers apply) and replaces the
     * image as loadJpegString() does. Checks editability first, then releases the PDFium lock while
     * reading the file and validating its header.
     *
     * @throws \ValueError when $path is empty or contains a null byte
     * @throws FileException when $path cannot be read, is too long, or is outside open_basedir
     * @throws FormatException when the file is empty, is 2 GiB or more, is invalid or corrupted,
     *         has a side above 65,500 pixels, or PDFium cannot load it
     * @throws MemoryException when the file or loaded-page list does not fit under memory_limit
     * @throws UnsupportedException when the image is inside a form XObject
     * @throws PdfiumException when the object is gone or another Page refuses the edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function loadJpegFile(string $path): void {}

    /**
     * The four corners of the object's transformed box, in the order PDFium gives them and in the
     * same space as bounds().
     *
     * @implementation-alias Pdfium\TextObject::rotatedBounds
     * @throws FormatException when PDFium cannot read the rotated bounds, or reports a corner that is not finite
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function rotatedBounds(): Quad {}

    /**
     * The image's width in pixels.
     *
     * @throws FormatException when PDFium cannot read the image's pixel size
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function pixelWidth(): int {}

    /**
     * The image's height in pixels.
     *
     * @throws FormatException when PDFium cannot read the image's pixel size
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function pixelHeight(): int {}

    /**
     * The image's pixel dimensions, DPI, bits per pixel, colour space and marked-content ID. See
     * the behaviour docs for non-finite DPI, detached images, DeviceCMYK and /ImageMask.
     *
     * @throws FormatException when PDFium cannot read the image's metadata
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function metadata(): ImageMetadata {}

    /**
     * The raw encoded image stream bytes as stored in the PDF, without applying filters; null when
     * missing or empty.
     *
     * @throws FormatException when PDFium cannot read the raw image data
     * @throws MemoryException when the data would not fit under memory_limit
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function rawData(): ?string {}

    /**
     * The image stream bytes after PDFium applies stream filters; null when missing or empty. See
     * the behaviour docs for /DCTDecode.
     *
     * @throws FormatException when PDFium cannot read the decoded image data
     * @throws MemoryException when the data would not fit under memory_limit
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function decodedData(): ?string {}

    /**
     * The PDF filter names applied to the image stream, in the order they apply; empty when
     * unfiltered.
     *
     * @return list<string>
     * @throws FormatException when PDFium cannot read a filter name
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function filters(): array {}

    /**
     * The decoded ICC colour profile bytes for the image; null when absent, invalid or detached.
     *
     * @throws FormatException when PDFium cannot read the ICC profile
     * @throws MemoryException when the profile would not fit under memory_limit
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function iccProfile(): ?string {}

    /**
     * A Bitmap rasterisation of the image at its native pixel size, or null when unavailable. See
     * the behaviour docs for masks, matrices and lifetime.
     *
     * @throws FormatException when PDFium returns an unreadable bitmap
     * @throws MemoryException when the bitmap would not fit under memory_limit
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function bitmap(): ?Bitmap {}

    /**
     * A Bitmap rasterisation of the image in BitmapFormat::Bgra with its mask and its own matrix
     * applied, or null when unavailable or its matrix is degenerate. See the behaviour docs for
     * sizing, form space and lifetime.
     *
     * @throws FormatException when PDFium returns an unreadable bitmap
     * @throws MemoryException when the bitmap would not fit under memory_limit
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function renderedBitmap(): ?Bitmap {}
}

/**
 * A shading (gradient) object. PDFium reports no fill or stroke colour and no matrix for it, so
 * matrix() throws FormatException. setMatrix() throws on it; use transform().
 *
 * @strict-properties
 * @not-serializable
 */
final class ShadingObject extends PageObject {}

/**
 * An object of a type PDFium does not know.
 *
 * @strict-properties
 * @not-serializable
 */
final class UnknownObject extends PageObject {}

/**
 * A form XObject: a group of objects drawn as one. Its own objects are listed like a page's, and
 * may include further forms.
 *
 * @strict-properties
 * @not-serializable
 */
final class FormXObject extends PageObject
{
    /**
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function objectCount(): int {}

    /**
     * The form's objects, in drawing order (back to front), keyed by the index object() takes. An
     * entry PDFium cannot read is left out, so keys can skip numbers. Each call returns new objects.
     *
     * @return array<int, PageObject>
     * @throws MemoryException when the list would not fit under memory_limit
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function objects(): array {}

    /**
     * @throws \ValueError when $index is outside 0..objectCount()-1
     * @throws FormatException when PDFium cannot read the object
     * @throws PdfiumException when the object is gone: its page was deleted, clipped, transformed or flattened, or its position is unknown
     * @throws MemoryException when the object would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function object(int $index): PageObject {}

    /**
     * Always throws: objects inside a form XObject cannot be removed.
     *
     * @throws \ValueError when $index is outside 0..objectCount()-1
     * @throws FormatException when PDFium cannot read the object
     * @throws UnsupportedException when $index is valid
     * @throws PdfiumException when the object is gone
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function removeObject(int $index): PageObject {}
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
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public static function fromPage(Document $document, Document $source, int $index, bool $removeSecurity = false): PageXObject {}

    /**
     * Makes a new form object that draws the page, for Page::insertObject(). Each call returns a
     * separate object, which stays usable after this one is gone.
     *
     * @throws MemoryException when PDFium cannot allocate the form object
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function toFormObject(): FormXObject {}
}
