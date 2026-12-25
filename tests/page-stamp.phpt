--TEST--
Page::stamp() draws a PageXObject over or under a page's content, with a matrix, as an ordinary page object that is saved once however many pages use it, and changes nothing when it throws
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;
use Pdfium\FormXObject;
use Pdfium\Matrix;
use Pdfium\Page;
use Pdfium\PageXObject;

function kinds(Page $page): string
{
    return implode(' ', array_map(fn($o) => (new ReflectionClass($o))->getShortName(), $page->objects()));
}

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
    echo words($page), ' | ', kinds($page), "\n";
}

echo "-- over and under\n";
foreach ([false, true] as $under) {
    $doc = Document::fromString($red);
    $page = $doc->page(0);
    $stamp = $page->stamp(PageXObject::fromPage($doc, Document::fromString($blue), 0), new Matrix(0.5, 0, 0, 0.5, 50, 0), $under);
    var_dump($stamp instanceof FormXObject, $stamp->isDetached());
    foreach ([$page, reopen($doc)->page(0)] as $p) {
        $bmp = $p->render(dpi: 72);
        echo kinds($p), ': ', pixel_rgba($bmp, 75, 75), ' | ', pixel_rgba($bmp, 25, 75), ' | ', pixel_rgba($bmp, 75, 25), "\n";
    }
}
$m = $stamp->matrix();
echo "$m->a $m->d $m->e $m->f\n";

echo "-- editing and removing the stamp\n";
$doc = Document::fromString($red);
$page = $doc->page(0);
$x = PageXObject::fromPage($doc, Document::fromString($blue), 0);
$stamp = $page->stamp($x);
$stamp->transform(new Matrix(0.5, 0, 0, 0.5, 0, 0));
$bmp = reopen($doc)->page(0)->render(dpi: 72);
echo pixel_rgba($bmp, 25, 75), ' | ', pixel_rgba($bmp, 75, 25), "\n";
$stamp->remove();
echo kinds(reopen($doc)->page(0)), "\n";

echo "-- twice, over unsaved edits\n";
$doc = Document::fromString($red);
$page = $doc->page(0);
$page->object(0)->setFillColor(new Color(0, 255, 0));
$x = PageXObject::fromPage($doc, Document::fromString($blue), 0);
$page->stamp($x, new Matrix(0.2, 0, 0, 0.2, 0, 0));
$page->stamp($x, new Matrix(0.2, 0, 0, 0.2, 80, 80));
$re = reopen($doc)->page(0);
$bmp = $re->render(dpi: 72);
echo kinds($re), ': ', pixel_rgba($bmp, 10, 90), ' | ', pixel_rgba($bmp, 50, 50), ' | ', pixel_rgba($bmp, 90, 10), "\n";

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
echo $page->objectCount(), "\n";
echo_outcome(fn() => $doc->toString());

echo "-- refused\n";
$doc = Document::fromString($red);
$page = $doc->page(0);
$x = PageXObject::fromPage($doc, letterhead(), 0);
$foreign = PageXObject::fromPage(Document::create(), letterhead(), 0);
$unset = (new ReflectionClass(Matrix::class))->newInstanceWithoutConstructor();
echo_outcome(fn() => $page->stamp($foreign));
echo_outcome(fn() => $page->stamp($x, $unset));
echo_outcome(fn() => $page->stamp($x, new Matrix(1e300)));
echo $page->objectCount(), "\n";
$other = $doc->page(0);
$other->object(0)->setFillColor(new Color(0, 255, 0));
echo_outcome(fn() => $page->stamp($x));
echo $page->objectCount(), "\n";
$doc->deletePage(0);
echo_outcome(fn() => $page->stamp($x));
?>
--EXPECT--
-- letterhead under every page
Letterhead A | FormXObject TextObject
Letterhead B | FormXObject TextObject
Letterhead C | FormXObject TextObject
-- over and under
bool(true)
bool(false)
PathObject FormXObject: 0,0,255,255 | 255,0,0,255 | 255,0,0,255
PathObject FormXObject: 0,0,255,255 | 255,0,0,255 | 255,0,0,255
bool(true)
bool(false)
FormXObject PathObject: 255,0,0,255 | 255,0,0,255 | 255,0,0,255
FormXObject PathObject: 255,0,0,255 | 255,0,0,255 | 255,0,0,255
0.5 0.5 50 0
-- editing and removing the stamp
0,0,255,255 | 255,0,0,255
PathObject
-- twice, over unsaved edits
PathObject FormXObject FormXObject: 0,0,255,255 | 0,255,0,255 | 0,0,255,255
-- one copy in the file
bool(true)
-- content PDFium cannot rewrite
6
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its shading objects
-- refused
ValueError: Pdfium\Page::stamp(): Argument #1 ($xObject) must belong to this page's document
ValueError: Pdfium\Page::stamp(): Argument #2 ($matrix) must have every value set
ValueError: Pdfium\Page::stamp(): Argument #2 ($matrix) must fit in single-precision floats
1
Pdfium\PdfiumException: Page 0 has edits through another Page: edit it through that one, or save first
1
Pdfium\PdfiumException: The page was deleted from its document
