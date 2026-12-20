--TEST--
Page::removeObject() and PageObject::remove() detach an object, which keeps working; FormXObject::removeObject() refuses
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;

$rects = '1 0 0 rg 10 10 20 20 re f 0 1 0 rg 50 10 20 20 re f 0 0 1 rg 90 10 20 20 re f';

echo "-- removeObject\n";
$doc = Document::fromString(objects_pdf($rects));
$page = $doc->page(0);
$o = $page->removeObject(1);
echo get_class($o), "\n";
var_dump($o->isDetached(), $page->objectCount());
echo 'left: ', $o->bounds()->left, "\n";
$o->setFillColor(new Color(1, 2, 3));
echo 'fill: ', color($o->fillColor()), "\n";
echo 'page: ', lefts($page), "\n";
echo 'saved: ', lefts(Document::fromString($doc->toString())->page(0)), "\n";

echo "-- every wrapper sees the removal\n";
$doc = Document::fromString(objects_pdf($rects));
$page = $doc->page(0);
$first = $page->object(0);
$second = $page->object(0);
var_dump($first->isDetached());
$first->remove();
var_dump($first->isDetached(), $second->isDetached(), $page->objectCount());
echo_outcome(fn() => $second->remove());
echo_outcome(fn() => $first->remove());

echo "-- index out of range\n";
echo_outcome(fn() => $page->removeObject(2));
echo_outcome(fn() => $page->removeObject(-1));
echo_outcome(fn() => Document::fromString(objects_pdf(''))->page(0)->removeObject(0));

echo "-- objects in a form XObject\n";
$doc = Document::fromString(every_object_pdf());
$form = $doc->page(0)->object(4);
echo_outcome(fn() => $form->removeObject(0));
echo_outcome(fn() => $form->removeObject(1));
echo_outcome(fn() => $form->object(0)->remove());
var_dump($form->objectCount(), $form->object(0)->isDetached());
echo "-- a removed form XObject's children still refuse\n";
$form->remove();
var_dump($form->isDetached(), $form->objectCount());
echo_outcome(fn() => $form->object(0)->remove());
echo_outcome(fn() => $form->removeObject(0));

echo "-- remove all while iterating\n";
$doc = Document::fromString(objects_pdf($rects . ' BT /F1 12 Tf 100 700 Td (Hi) Tj ET'));
$page = $doc->page(0);
$all = $page->objects();
foreach ($page->objects() as $o) {
    $o->remove();
}
var_dump($page->objectCount());
var_dump(array_map(fn($o) => $o->isDetached(), $all));
var_dump(Document::fromString($doc->toString())->page(0)->objectCount());

echo "-- a removed object outlives its document and page\n";
$doc = Document::fromString(objects_pdf($rects));
$page = $doc->page(0);
$o = $page->removeObject(2);
$kept = $page->object(0);
unset($doc, $page);
echo 'left: ', $o->bounds()->left, ' ', color($o->fillColor()), "\n";
$o->setFillColor(new Color(9, 9, 9));
echo 'fill: ', color($o->fillColor()), "\n";
unset($o, $kept);

echo "-- removing through a wrapper whose Page is gone\n";
$doc = Document::fromString(objects_pdf($rects));
$o = $doc->page(0)->object(0);
$o->remove();
var_dump($o->isDetached());
echo 'saved: ', lefts(Document::fromString($doc->toString())->page(0)), "\n";

echo "-- a deleted page's object cannot be removed\n";
$doc = Document::fromString(objects_pdf($rects));
$o = $doc->page(0)->object(0);
$doc->deletePage(0);
echo_outcome(fn() => $o->remove());
echo_outcome(fn() => $o->isDetached());
?>
--EXPECT--
-- removeObject
Pdfium\PathObject
bool(true)
int(2)
left: 50
fill: 1,2,3,255
page: 10,90
saved: 10,90
-- every wrapper sees the removal
bool(false)
bool(true)
bool(true)
int(2)
Pdfium\PdfiumException: The page object is already removed
Pdfium\PdfiumException: The page object is already removed
-- index out of range
ValueError: Pdfium\Page::removeObject(): Argument #1 ($index) must be between 0 and 1
ValueError: Pdfium\Page::removeObject(): Argument #1 ($index) must be between 0 and 1
ValueError: Pdfium\Page::removeObject(): Argument #1 ($index) must be a page object index, but the page has no objects
-- objects in a form XObject
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
ValueError: Pdfium\FormXObject::removeObject(): Argument #1 ($index) must be between 0 and 0
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
int(1)
bool(false)
-- a removed form XObject's children still refuse
bool(true)
int(1)
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
-- remove all while iterating
int(0)
array(4) {
  [0]=>
  bool(true)
  [1]=>
  bool(true)
  [2]=>
  bool(true)
  [3]=>
  bool(true)
}
int(0)
-- a removed object outlives its document and page
left: 90 0,0,255,255
fill: 9,9,9,255
-- removing through a wrapper whose Page is gone
bool(true)
saved: 50,90
-- a deleted page's object cannot be removed
Pdfium\PdfiumException: The page was deleted from its document
Pdfium\PdfiumException: The page was deleted from its document
