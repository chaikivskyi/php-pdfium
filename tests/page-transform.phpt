--TEST--
Page::transform() scales, moves and clips a page's content in place, moves annotation rectangles only when asked, keeps pending edits, puts earlier PageObjects and copies out of date, and validates its arguments
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/form.inc';

use Pdfium\Color;
use Pdfium\Document;
use Pdfium\Matrix;
use Pdfium\Page;
use Pdfium\Rect;

$half = new Matrix(0.5, 0, 0, 0.5, 10, 20);
$text = page_pdf(300, 400, 'BT /F1 24 Tf 60 100 Td (Hello) Tj ET');
$red = page_pdf(100, 100, '1 0 0 rg 0 0 100 100 re f');

echo "-- matrix\n";
$doc = Document::fromString($text);
$page = $doc->page(0);
var_dump($page->transform($half));
echo first_char_at($page), ' ', $page->width(), 'x', $page->height(), ' ', trim($page->text()), "\n";
$re = reopen($doc)->page(0);
echo first_char_at($re), ' ', $re->width(), 'x', $re->height(), ' ', trim($re->text()), "\n";

echo "-- matrix and clip\n";
$doc = Document::fromString($red);
$page = $doc->page(0);
$page->transform(new Matrix(0.5, 0, 0, 0.5, 0, 0), new Rect(10, 10, 80, 80));
foreach ([$page, reopen($doc)->page(0)] as $p) {
    $bmp = $p->render(dpi: 72);
    echo pixel_rgba($bmp, 5, 94), ' | ', pixel_rgba($bmp, 30, 69), ' | ', pixel_rgba($bmp, 60, 39), "\n";
}

echo "-- clip only\n";
$doc = Document::fromString($red);
$page = $doc->page(0);
$page->transform(clip: new Rect(10, 10, 50, 50));
$bmp = $page->render(dpi: 72);
echo pixel_rgba($bmp, 5, 94), ' | ', pixel_rgba($bmp, 30, 69), ' | ', pixel_rgba($bmp, 60, 39), "\n";

echo "-- annotations\n";
$link = '<< /Type /Annot /Subtype /Link /Rect [60 100 160 130] /QuadPoints [60 130 160 130 60 100 160 100] >>';
foreach ([false, true] as $move) {
    $doc = Document::fromString(annots_pdf($link));
    $page = $doc->page(0);
    $annot = $page->annotation(0);
    $page->transform($half, annotations: $move);
    echo rect($annot->rect()), ' | ', quad($annot->quadPoints()[0]), ' | ', rect(reopen($doc)->page(0)->annotation(0)->rect()), "\n";
}
$doc = Document::fromString(annots_pdf($link));
$page = $doc->page(0);
$page->transform(clip: new Rect(0, 0, 50, 50), annotations: true);
echo 'clip only: ', rect($page->annotation(0)->rect()), "\n";

echo "-- form fields\n";
$doc = Document::fromString(standard_form());
$page = $doc->page(0);
$other = $doc->page(0);
$field = field($page, 'name');
$page->transform($half, annotations: true);
echo rect($field->rect()), "\n";
$field->setValue('Alice');
echo $field->value(), ' ', field($page, 'name')->value(), ' ', field($other, 'name')->value(), "\n";
echo $page->formFieldAt(100, 375)?->name(), ' ', var_export($page->formFieldAt(200, 710)?->name(), true), "\n";
echo $other->formFieldAt(100, 375)?->name(), ' ', var_export($other->formFieldAt(200, 710)?->name(), true), "\n";
echo field(Document::fromString($doc->toString()), 'name')->value(), "\n";

echo "-- pending edits and later edits\n";
$doc = Document::fromString($red);
$page = $doc->page(0);
$page->object(0)->setFillColor(new Color(0, 255, 0));
$page->transform(new Matrix(0.5, 0, 0, 0.5, 0, 0));
$bmp = reopen($doc)->page(0)->render(dpi: 72);
echo pixel_rgba($bmp, 30, 69), ' | ', pixel_rgba($bmp, 60, 39), "\n";
$page->object(0)->setFillColor(new Color(0, 0, 255));
$bmp = reopen($doc)->page(0)->render(dpi: 72);
echo pixel_rgba($bmp, 40, 59), ' | ', pixel_rgba($bmp, 60, 39), "\n";

echo "-- earlier objects and copies\n";
$doc = Document::fromString($red);
$page = $doc->page(0);
$copy = $doc->page(0);
$object = $page->object(0);
$page->transform($half);
echo_outcome(fn() => $object->bounds());
echo_outcome(fn() => $copy->object(0)->setFillColor(new Color(0, 255, 0)));
echo_outcome(fn() => $copy->transform($half));
$page = $doc->page(0);
$page->object(0)->setFillColor(new Color(0, 255, 0));
$shared = $doc->page(0);
$page->transform($half);
echo_outcome(fn() => $shared->objects());

echo "-- content PDFium cannot rewrite\n";
$doc = Document::fromString(every_object_pdf());
$page = $doc->page(0);
$page->transform($half);
echo $page->objectCount(), "\n";
$doc = Document::fromString(every_object_pdf());
$page = $doc->page(0);
$object = $page->object(0);
$object->setFillColor(new Color(0, 255, 0));
echo_outcome(fn() => $page->transform($half, annotations: true));
echo color($object->fillColor()), "\n";

echo "-- no content\n";
$doc = Document::fromString(annots_pdf($link));
$page = $doc->page(0);
echo_outcome(fn() => $page->transform($half));
echo_outcome(fn() => $page->transform($half, annotations: true));
echo rect($page->annotation(0)->rect()), "\n";

echo "-- deleted page\n";
$doc = Document::fromString($red);
$page = $doc->page(0);
$doc->deletePage(0);
echo_outcome(fn() => $page->transform($half));

echo "-- validation\n";
$doc = Document::fromString($red);
$page = $doc->page(0);
$object = $page->object(0);
$unset = (new ReflectionClass(Matrix::class))->newInstanceWithoutConstructor();
echo_outcome(fn() => $page->transform());
echo_outcome(fn() => $page->transform(annotations: true));
echo_outcome(fn() => $page->transform($unset));
echo_outcome(fn() => $page->transform(new Matrix(1e300)));
echo_outcome(fn() => $page->transform($half, new Rect(10, 0, 10, 50)));
echo rect($object->bounds()), "\n";
?>
--EXPECT--
-- matrix
NULL
40,70 300x400 Hello
40,70 300x400 Hello
-- matrix and clip
255,255,255,255 | 255,0,0,255 | 255,255,255,255
255,255,255,255 | 255,0,0,255 | 255,255,255,255
-- clip only
255,255,255,255 | 255,0,0,255 | 255,255,255,255
-- annotations
60 100 160 130 | 60 130 160 130 60 100 160 100 | 60 100 160 130
40 70 90 85 | 60 130 160 130 60 100 160 100 | 40 70 90 85
clip only: 60 100 160 130
-- form fields
60 370 160 380
Alice Alice Alice
name NULL
name NULL
Alice
-- pending edits and later edits
0,255,0,255 | 255,255,255,255
0,0,255,255 | 255,255,255,255
-- earlier objects and copies
Pdfium\PdfiumException: The page object is gone: its page was transformed; list the objects again
Pdfium\PdfiumException: Page 0 was written through another Page since this one was loaded: call Document::page() again
Pdfium\PdfiumException: Page 0 was written through another Page since this one was loaded: call Document::page() again
Pdfium\PdfiumException: Page 0 was transformed through another Page: call Document::page() again
-- content PDFium cannot rewrite
5
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its shading objects
0,255,0,255
-- no content
no exception
no exception
40 70 90 85
-- deleted page
Pdfium\PdfiumException: The page was deleted from its document
-- validation
ValueError: Pdfium\Page::transform() needs a $matrix or a $clip
ValueError: Pdfium\Page::transform() needs a $matrix or a $clip
ValueError: Pdfium\Page::transform(): Argument #1 ($matrix) must have every value set
ValueError: Pdfium\Page::transform(): Argument #1 ($matrix) must fit in single-precision floats
ValueError: Pdfium\Page::transform(): Argument #2 ($clip) must have finite sides, with left less than right and bottom less than top
0 0 100 100
