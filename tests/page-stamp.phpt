--TEST--
Page::stamp() draws a PageXObject over or under a page's content with x, y, scale and rotation, stores it once however many pages use it, and changes nothing when it throws
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\PageXObject;

function letterhead(): Document
{
    return Document::fromString(page_pdf(612, 792, 'BT /F1 12 Tf 72 100 Td (Letterhead) Tj ET'));
}

$red = page_pdf(100, 100, '1 0 0 rg 0 0 100 100 re f');
$blue = page_pdf(100, 100, '0 0 1 rg 0 0 100 100 re f');

echo "-- letterhead under every page\n";
$doc = Document::fromString(letters_pdf(3));
$x = PageXObject::fromPage($doc, letterhead(), 0);
foreach ($doc as $page) {
    $page->stamp($x, under: true);
}
foreach (reopen($doc) as $page) {
    echo words($page), "\n";
}

echo "-- over and under with x, y, scale\n";
foreach ([false, true] as $under) {
    $doc = Document::fromString($red);
    $page = $doc->page(0);
    $page->stamp(PageXObject::fromPage($doc, Document::fromString($blue), 0), x: 50, y: 0, scale: 0.5, under: $under);
    foreach ([$page, reopen($doc)->page(0)] as $p) {
        $bmp = $p->render(dpi: 72);
        echo pixel_rgba($bmp, 75, 75), ' | ', pixel_rgba($bmp, 25, 75), ' | ', pixel_rgba($bmp, 75, 25), "\n";
    }
}

echo "-- rotation\n";
$doc = Document::fromString($red);
$doc->page(0)->stamp(PageXObject::fromPage($doc, Document::fromString($blue), 0), x: 0, y: 100, scale: 0.5, rotation: 90);
$bmp = reopen($doc)->page(0)->render(dpi: 72);
echo pixel_rgba($bmp, 25, 25), ' | ', pixel_rgba($bmp, 75, 75), "\n";

echo "-- twice\n";
$doc = Document::fromString($red);
$page = $doc->page(0);
$x = PageXObject::fromPage($doc, Document::fromString($blue), 0);
$page->stamp($x, x: 0, y: 0, scale: 0.2);
$page->stamp($x, x: 80, y: 80, scale: 0.2);
$bmp = reopen($doc)->page(0)->render(dpi: 72);
echo pixel_rgba($bmp, 10, 90), ' | ', pixel_rgba($bmp, 50, 50), ' | ', pixel_rgba($bmp, 90, 10), "\n";

echo "-- one copy in the file\n";
$sizes = [];
foreach ([true, false] as $share) {
    $doc = Document::create();
    $source = letterhead();
    $x = PageXObject::fromPage($doc, $source, 0);
    for ($i = 0; $i < 10; $i++) {
        $doc->addPage(612, 792)->stamp($share ? $x : PageXObject::fromPage($doc, $source, 0));
    }
    $sizes[] = strlen($doc->toString());
}
var_dump($sizes[0] < 0.75 * $sizes[1]);

echo "-- content PDFium cannot rewrite\n";
$doc = Document::fromString(every_object_pdf());
$page = $doc->page(0);
$page->stamp(PageXObject::fromPage($doc, letterhead(), 0));
echo_outcome(fn() => $doc->toString());

echo "-- refused\n";
$doc = Document::fromString($red);
$page = $doc->page(0);
$x = PageXObject::fromPage($doc, letterhead(), 0);
$foreign = PageXObject::fromPage(Document::create(), letterhead(), 0);
echo_outcome(fn() => $page->stamp($foreign));
echo_outcome(fn() => $page->stamp($x, x: NAN));
echo_outcome(fn() => $page->stamp($x, scale: 0));
echo_outcome(fn() => $page->stamp($x, scale: -1));
echo_outcome(fn() => $page->stamp($x, scale: 1e-50));
echo_outcome(fn() => $page->stamp($x, rotation: INF));
echo_outcome(fn() => $page->stamp($x, x: 1e39));
$doc->deletePage(0);
echo_outcome(fn() => $page->stamp($x));
?>
--EXPECT--
-- letterhead under every page
Letterhead A
Letterhead B
Letterhead C
-- over and under with x, y, scale
0,0,255,255 | 255,0,0,255 | 255,0,0,255
0,0,255,255 | 255,0,0,255 | 255,0,0,255
255,0,0,255 | 255,0,0,255 | 255,0,0,255
255,0,0,255 | 255,0,0,255 | 255,0,0,255
-- rotation
0,0,255,255 | 255,0,0,255
-- twice
0,0,255,255 | 255,0,0,255 | 0,0,255,255
-- one copy in the file
bool(true)
-- content PDFium cannot rewrite
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its shading objects
-- refused
ValueError: Pdfium\Page::stamp(): Argument #1 ($xObject) must belong to this page's document
ValueError: Pdfium\Page::stamp(): Argument #2 ($x) must be finite and fit in a 32-bit float
ValueError: Pdfium\Page::stamp(): Argument #4 ($scale) must be finite, greater than 0, and fit in a 32-bit float without rounding to 0
ValueError: Pdfium\Page::stamp(): Argument #4 ($scale) must be finite, greater than 0, and fit in a 32-bit float without rounding to 0
ValueError: Pdfium\Page::stamp(): Argument #4 ($scale) must be finite, greater than 0, and fit in a 32-bit float without rounding to 0
ValueError: Pdfium\Page::stamp(): Argument #5 ($rotation) must be finite and fit in a 32-bit float
ValueError: Pdfium\Page::stamp(): Argument #2 ($x) must be finite and fit in a 32-bit float
Pdfium\PdfiumException: The page was deleted from its document
