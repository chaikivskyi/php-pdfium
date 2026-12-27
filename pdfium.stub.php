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
 * @strict-properties
 * @not-serializable
 */
final class Document implements \Countable, \IteratorAggregate
{
    private function __construct() {}

    /**
     * Reads the whole file through PHP streams, so stream wrappers and open_basedir apply. The
     * document keeps the bytes in PHP memory and does not touch the file again.
     *
     * @throws \ValueError when $path is empty
     * @throws FileException when the path cannot be read, is a local path of MAXPATHLEN or longer, or is outside open_basedir;
     *         the PHP warning saying why is its previous exception
     * @throws MemoryException when the file would not fit under memory_limit
     * @throws FormatException when the file is not a PDF or is corrupted
     * @throws PasswordException when the password is missing or wrong
     * @throws UnsupportedException when the document uses a security handler PDFium does not support
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public static function fromFile(string $path, ?string $password = null): Document {}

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
     * The document information entries; empty or missing ones are null.
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function metadata(): Metadata {}

    /**
     * The document's permission flags; they are reported, never enforced.
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function permissions(): Permissions {}

    /**
     * @throws \ValueError when $index is outside 0..pageCount()-1
     * @throws FormatException when PDFium cannot load the page
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    /**
     * The top level of the outline, in order, each with its children; empty when there is none. A
     * broken outline that loops or nests deeper than 100 levels is cut short.
     *
     * @return Bookmark[]
     * @throws MemoryException when the outline would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function bookmarks(): array {}

    public function page(int $index): Page {}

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
     * @throws UnsupportedException when this document is encrypted and $removeSecurity is false
     * @throws PdfiumException when PDFium cannot import the pages
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function extractPages(array $indexes, bool $removeSecurity = false): Document {}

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
     * @throws UnsupportedException when a document is encrypted and $removeSecurity is false
     * @throws PdfiumException when PDFium cannot import the pages
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public static function merge(array $documents, bool $removeSecurity = false): Document {}

    /**
     * Writes the bytes toString() returns through PHP streams, so open_basedir and stream
     * wrappers apply. A new file at a plain local path left partly written by a failed write is
     * removed; an existing one is replaced by renaming a complete copy over it where possible.
     *
     * @throws \ValueError when $path is empty
     * @throws FileException when $path cannot be written; the PHP warning saying why is its previous exception
     * @throws MemoryException when the serialised document would not fit under memory_limit
     * @throws PdfiumException when PDFium cannot serialise the document
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function save(string $path, bool $removeSecurity = false): void {}

    /**
     * A full, non-incremental copy. Encryption is kept unless $removeSecurity is true.
     *
     * @throws MemoryException when the serialised document would not fit under memory_limit
     * @throws PdfiumException when PDFium cannot serialise the document
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function toString(bool $removeSecurity = false): string {}
}

/** The document information dictionary, as UTF-8. Dates stay in raw PDF form ("D:..."). */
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

/** The document's permission flags. They are reported, never enforced. */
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
     * The PDF font descriptor flags (PDF 1.7, 9.8.2); 0 when unknown.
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
 * One entry of the document outline, as Document::bookmarks() returns it.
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
 * A link annotation on a page, as Page::links() and Annotation::link() return it.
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
 * @strict-properties
 * @not-serializable
 */
final class Page
{
    private function __construct() {}

    /** The page's 0-based position in its document. */
    public function index(): int {}

    /**
     * Crop box width in points, after rotation, as the shortest decimal PDFium's float holds (595.28).
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function width(): float {}

    /**
     * Crop box height in points, after rotation, as the shortest decimal PDFium's float holds (841.89).
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function height(): float {}

    /**
     * Page rotation in degrees: 0, 90, 180 or 270.
     *
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function rotation(): int {}

    /**
     * The whole page as UTF-8, with PDFium's line breaks kept as they are.
     *
     * @throws FormatException when PDFium cannot load the page's text
     * @throws MemoryException when the text would not fit under memory_limit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function text(): string {}

    /**
     * Renders the page with annotations and form fields drawn, on white.
     * Each side is max(1, round(points * $dpi / 72)) pixels. The first render of a form page can add
     * appearance streams for its fields to the document, which save() and toString() then include.
     *
     * @throws \ValueError when $dpi is outside 1..2400, a side would exceed 65,500 pixels, or the image
     *         would exceed 100,000,000 pixels
     * @throws MemoryException when the bitmap and its encoding would not fit under memory_limit; the
     *         bitmap counts against memory_limit for as long as the Bitmap lives
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    /**
     * Reads the page's text once and keeps it, for chars(), search() and the other text methods.
     *
     * @throws FormatException when PDFium cannot load the page's text
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function textPage(): TextPage {}

    /**
     * The page's link annotations, in the page's annotation order: back to front.
     *
     * @return Link[]
     * @throws MemoryException when the links would not fit under memory_limit
     * @throws PdfiumException when the page was deleted from its document, or its position is unknown after a failed edit
     * @throws BusyException on ZTS PHP when another thread is using PDFium
     */
    public function links(): array {}

    public function render(int $dpi = 150): Bitmap {}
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
     * The character index is the one search() and webLinks() use; the returned list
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
     * The page at the current position, loaded on the first call.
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
 * @strict-properties
 * @not-serializable
 */
final class Bitmap
{
    private function __construct() {}

    public function width(): int {}

    public function height(): int {}

    /**
     * 8-bit RGB PNG.
     *
     * @throws MemoryException when the PNG would not fit under memory_limit
     * @throws PdfiumException when encoding fails
     */
    public function toPng(): string {}

    /**
     * @throws \ValueError when $quality is outside 1..100
     * @throws MemoryException when the JPEG would not fit under memory_limit
     * @throws PdfiumException when encoding fails
     */
    public function toJpeg(int $quality = 85): string {}

    /**
     * Writes through PHP streams, so open_basedir and stream wrappers apply.
     *
     * @throws \ValueError when $path is empty
     * @throws FileException when $path cannot be written; the PHP warning saying why is its previous exception
     * @throws MemoryException when the PNG would not fit under memory_limit
     * @throws PdfiumException when encoding fails
     */
    public function savePng(string $path): void {}

    /**
     * Writes through PHP streams, so open_basedir and stream wrappers apply.
     *
     * @throws \ValueError when $path is empty or $quality is outside 1..100
     * @throws FileException when $path cannot be written; the PHP warning saying why is its previous exception
     * @throws MemoryException when the JPEG would not fit under memory_limit
     * @throws PdfiumException when encoding fails
     */
    public function saveJpeg(string $path, int $quality = 85): void {}
}
