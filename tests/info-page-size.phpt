--TEST--
pageSize() gives a page's size in points without loading it, the same as Page::width() and height(); a bad index throws like page(), and a page PDFium cannot read throws FormatException
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$s = Pdfium\Document::fromString(nav_pdf())->pageSize(1);
var_dump($s instanceof Pdfium\Size, $s->width, $s->height);
foreach (['rotated.pdf', 'a4.pdf', 'cropped.pdf'] as $name) {
    $doc = Pdfium\Document::fromFile(__DIR__ . "/fixtures/$name");
    $size = $doc->pageSize(0);
    var_dump([$size->width, $size->height] === [$doc->page(0)->width(), $doc->page(0)->height()]);
}
foreach ([fn () => Pdfium\Document::fromString(nav_pdf())->pageSize(3), fn () => Pdfium\Document::fromString(nav_pdf())->pageSize(-1), fn () => Pdfium\Document::fromFile(__DIR__ . '/fixtures/empty.pdf')->pageSize(0)] as $f) {
    try { $f(); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }
}
try { Pdfium\Document::fromString(untyped_pdf('/Type /Pagex'))->pageSize(0); } catch (Pdfium\FormatException $e) { echo $e->getMessage(), "\n"; }
?>
--EXPECT--
bool(true)
float(612)
float(792)
bool(true)
bool(true)
bool(true)
Pdfium\Document::pageSize(): Argument #1 ($index) must be between 0 and 2
Pdfium\Document::pageSize(): Argument #1 ($index) must be between 0 and 2
Pdfium\Document::pageSize(): Argument #1 ($index) must be a page index, but the document has no pages
Cannot read the size of page 0
