--TEST--
PageObject::setFillColor() and setStrokeColor() change the colours PDFium reads and renders
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Rect;

$page = Pdfium\Document::fromString(objects_pdf('1 0 0 rg 10 10 20 20 re f'))->page(0);
$o = $page->object(0);
var_dump($o->setFillColor(new Color(0, 128, 255, 200)));
echo 'fill: ', color($o->fillColor()), "\n";
$o->setStrokeColor(new Color(10, 20, 30, 40));
echo 'stroke: ', color($o->strokeColor()), "\n";
echo 'fill again: ', color($page->object(0)->fillColor()), "\n";

foreach (['setFillColor', 'setStrokeColor'] as $method) {
    echo_outcome(fn() => $o->$method(unset_color()));
    echo_outcome(fn() => $o->$method(out_of_range_color()));
}
echo 'unchanged: ', color($o->fillColor()), ' ', color($o->strokeColor()), "\n";

$pixel = $page->render(72, new Rect(19, 19, 20, 20), transparent: true);
var_dump($pixel->width(), $pixel->height());
echo implode(',', str_split(bin2hex($pixel->pixels()), 2)), "\n";
?>
--EXPECT--
NULL
fill: 0,128,255,200
stroke: 10,20,30,40
fill again: 0,128,255,200
ValueError: Pdfium\PageObject::setFillColor(): Argument #1 ($color) must have every component set
ValueError: Pdfium\PageObject::setFillColor(): Argument #1 ($color) must have components between 0 and 255
ValueError: Pdfium\PageObject::setStrokeColor(): Argument #1 ($color) must have every component set
ValueError: Pdfium\PageObject::setStrokeColor(): Argument #1 ($color) must have components between 0 and 255
unchanged: 0,128,255,200 10,20,30,40
int(1)
int(1)
ff,80,00,c8
