--TEST--
Dropping a removed page object leaves its page, text pages, other wrappers and nested objects working
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;

$rects = '1 0 0 rg 10 10 20 20 re f 0 1 0 rg 50 10 20 20 re f 0 0 1 rg 90 10 20 20 re f';

echo "-- the last of two wrappers\n";
$doc = Document::fromString(objects_pdf($rects));
$page = $doc->page(0);
$first = $page->object(1);
$second = $page->object(1);
$first->remove();
unset($first);
var_dump($second->isDetached(), $second->bounds()->left);
$page->insertObject($second, 0);
unset($second);
echo 'back: ', lefts($page), "\n";
$page->removeObject(0);
echo 'dropped: ', lefts($page), "\n";
$page->render(dpi: 20);
echo 'saved: ', lefts(Document::fromString($doc->toString())->page(0)), "\n";

echo "-- a text page read before the removal\n";
$doc = Document::fromString(objects_pdf('BT /F1 12 Tf 72 700 Td (Gone) Tj ET BT /F1 12 Tf 72 600 Td (Kept) Tj ET'));
$page = $doc->page(0);
$text = $page->textPage();
$page->removeObject(0);
echo_outcome(fn() => $text->text());
unset($text);
echo $page->text(), "\n";

echo "-- a nested object outlives its removed form\n";
$doc = Document::fromString(every_object_pdf());
$page = $doc->page(0);
$form = $page->object(4);
$child = $form->object(0);
$form->remove();
unset($form);
echo get_class($child), "\n";
var_dump($child->bounds()->left === $child->bounds()->left);
unset($child);
var_dump($page->objectCount());

echo "-- a removed object is the last thing holding its document\n";
$object = Document::fromString(objects_pdf($rects))->page(0)->removeObject(2);
var_dump($object->bounds()->left);
unset($object);

echo "-- moved to another page, then dropped\n";
$doc = Document::fromString(objects_pdf($rects));
$doc->insertPages(Document::fromString(objects_pdf($rects)));
$object = $doc->page(0)->removeObject(0);
$target = $doc->page(1);
$target->insertObject($object);
$object->remove();
unset($object);
echo lefts($doc->page(0)), ' ', lefts($target), "\n";
?>
--EXPECT--
-- the last of two wrappers
bool(true)
float(50)
back: 50,10,90
dropped: 10,90
saved: 10,90
-- a text page read before the removal
Pdfium\PdfiumException: The text page is out of date: a text object or form XObject was removed; call textPage() again
Kept
-- a nested object outlives its removed form
Pdfium\PathObject
bool(true)
int(4)
-- a removed object is the last thing holding its document
float(90)
-- moved to another page, then dropped
50,90 10,50,90
