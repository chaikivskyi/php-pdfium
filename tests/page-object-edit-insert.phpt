--TEST--
Page::insertObject() puts a removed object back, on the same or another page of its document
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;

function two_pages_pdf(string $first, string $second): string
{
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 7 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << >> /Contents 6 0 R >>',
        stream_obj($first),
        stream_obj($second),
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ]);
}

$rects = '1 0 0 rg 10 10 20 20 re f 0 1 0 rg 50 10 20 20 re f 0 0 1 rg 90 10 20 20 re f';

echo "-- move to the front\n";
$doc = Document::fromString(objects_pdf($rects));
$page = $doc->page(0);
$o = $page->removeObject(2);
var_dump($page->insertObject($o, 0));
var_dump($o->isDetached());
echo 'page: ', lefts($page), "\n";
echo 'saved: ', lefts(Document::fromString($doc->toString())->page(0)), "\n";
echo 'same object: ', color($page->object(0)->fillColor()), "\n";

echo "-- null appends\n";
$o = $page->removeObject(0);
$page->insertObject($o);
echo 'page: ', lefts($page), "\n";
$o->setFillColor(new Color(7, 7, 7));
$re = Document::fromString($doc->toString())->page(0);
echo 'saved: ', lefts($re), ' ', color($re->object(2)->fillColor()), "\n";

echo "-- remove and insert again at once\n";
$o = $page->object(1);
$o->remove();
$page->insertObject($o, 2);
echo 'page: ', lefts($page), "\n";

echo "-- to another page\n";
$doc = Document::fromString(two_pages_pdf($rects . ' BT /F1 12 Tf 300 700 Td (Hi) Tj ET', '0 0 0 rg 200 200 5 5 re f'));
$from = $doc->page(0);
$to = $doc->page(1);
$rect = $from->removeObject(0);
$text = $from->removeObject(2);
$to->insertObject($rect, 0);
$to->insertObject($text);
echo 'from: ', lefts($from), "\n";
echo 'to: ', lefts($to), "\n";
$re = Document::fromString($doc->toString());
echo 'saved from: ', lefts($re->page(0)), "\n";
echo 'saved to: ', lefts($re->page(1)), "\n";
echo 'colour: ', color($re->page(1)->object(0)->fillColor()), "\n";
echo 'text: ', trim($re->page(1)->text()), ' / ', trim($re->page(0)->text()), "|\n";

echo "-- from a deleted page\n";
$doc = Document::fromString(two_pages_pdf('1 0 0 rg 10 10 20 20 re f', '0 0 1 rg 90 10 20 20 re f'));
$page = $doc->page(0);
$second = $doc->page(1);
$o = $second->removeObject(0);
$doc->deletePage(1);
unset($second);
$page->insertObject($o, 0);
echo 'page: ', lefts($page), "\n";
$re = Document::fromString($doc->toString());
echo 'saved: ', count($re), ' ', lefts($re->page(0)), ' ', color($re->page(0)->object(0)->fillColor()), "\n";

echo "-- an older wrapper follows the move\n";
$doc = Document::fromString(two_pages_pdf('1 0 0 rg 10 10 20 20 re f', '0 0 1 rg 90 10 20 20 re f'));
$page = $doc->page(0);
$w2 = $page->object(0);
$o = $page->removeObject(0);
$doc->page(1)->insertObject($o, 0);
unset($page);
echo 'bounds: ', $w2->bounds()->left, "\n";
$doc->deletePage(1);
echo_outcome(fn() => $w2->bounds());
echo_outcome(fn() => $o->bounds());

echo "-- refused\n";
$doc = Document::fromString(objects_pdf($rects));
$page = $doc->page(0);
echo_outcome(fn() => $page->insertObject($page->object(0)));
$o = $page->removeObject(0);
echo_outcome(fn() => $page->insertObject($o, -1));
echo_outcome(fn() => $page->insertObject($o, 3));
$other = Document::fromString(objects_pdf($rects))->page(0);
echo_outcome(fn() => $other->insertObject($o));
var_dump($o->isDetached(), $page->objectCount(), $other->objectCount());
$page->insertObject($o, 2);
echo 'page: ', lefts($page), "\n";
echo_outcome(fn() => $page->insertObject($o));
// The page is checked before the object.
$doc->deletePage(0);
echo_outcome(fn() => $page->insertObject($other->object(0)));
?>
--EXPECT--
-- move to the front
NULL
bool(false)
page: 90,10,50
saved: 90,10,50
same object: 0,0,255,255
-- null appends
page: 10,50,90
saved: 10,50,90 7,7,7,255
-- remove and insert again at once
page: 10,90,50
-- to another page
from: 50,90
to: 10,200,300.924
saved from: 50,90
saved to: 10,200,300.924
colour: 255,0,0,255
text: Hi / |
-- from a deleted page
page: 90,10
saved: 1 90,10 0,0,255,255
-- an older wrapper follows the move
bounds: 10
Pdfium\PdfiumException: The page was deleted from its document
Pdfium\PdfiumException: The page was deleted from its document
-- refused
ValueError: Pdfium\Page::insertObject(): Argument #1 ($object) must be a detached page object
ValueError: Pdfium\Page::insertObject(): Argument #2 ($index) must be between 0 and 2
ValueError: Pdfium\Page::insertObject(): Argument #2 ($index) must be between 0 and 2
ValueError: Pdfium\Page::insertObject(): Argument #1 ($object) must belong to this page's document
bool(true)
int(2)
int(3)
page: 50,90,10
ValueError: Pdfium\Page::insertObject(): Argument #1 ($object) must be a detached page object
Pdfium\PdfiumException: The page was deleted from its document
