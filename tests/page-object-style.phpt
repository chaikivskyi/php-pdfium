--TEST--
PageObject style getters report fill, stroke, line and dash state
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\PageObject;

$content = <<<'PDF'
q 2 w 1 J 2 j [3 1] 0.5 d 0 0 1 RG 1 0 0 rg 10 20 30 40 re B Q
10 10 5 5 re f
q /GS1 gs 0 1 0 rg 50 50 5 5 re f Q
PDF;
$pdf = objects_pdf($content, [], '/ExtGState << /GS1 << /ca 0.5 >> >>');
$page = Pdfium\Document::fromString($pdf)->page(0);

$o = $page->object(0);
echo 'fill: ', color($o->fillColor()), "\n";
echo 'stroke: ', color($o->strokeColor()), "\n";
var_dump($o->strokeWidth());
var_dump($o->lineCap() === PageObject::LINE_CAP_ROUND, $o->lineJoin() === PageObject::LINE_JOIN_BEVEL);
var_dump($o->dashArray(), $o->dashPhase(), $o->hasTransparency());

$o = $page->object(1);
echo 'fill: ', color($o->fillColor()), "\n";
var_dump($o->strokeWidth(), $o->lineCap(), $o->lineJoin(), $o->dashArray(), $o->dashPhase());

$o = $page->object(2);
var_dump($o->hasTransparency());
echo 'fill: ', color($o->fillColor()), "\n";
var_dump(PageObject::LINE_JOIN_MITER, PageObject::LINE_JOIN_ROUND, PageObject::LINE_JOIN_BEVEL,
    PageObject::LINE_CAP_BUTT, PageObject::LINE_CAP_ROUND, PageObject::LINE_CAP_PROJECTING_SQUARE);

$list = Pdfium\Document::fromString(every_object_pdf())->page(0);
foreach ($list->objects() as $o) {
    echo (new ReflectionClass($o))->getShortName(), ': fill ', color($o->fillColor()), ', stroke ', color($o->strokeColor()),
        ', width ', var_export($o->strokeWidth(), true), ', join ', $o->lineJoin(), ', cap ', $o->lineCap(),
        ', dashes ', json_encode($o->dashArray()), ', phase ', var_export($o->dashPhase(), true),
        ', transparency ', var_export($o->hasTransparency(), true), "\n";
}
?>
--EXPECTF--
fill: 255,0,0,255
stroke: 0,0,255,255
float(2)
bool(true)
bool(true)
array(2) {
  [0]=>
  float(3)
  [1]=>
  float(1)
}
float(0.5)
bool(false)
fill: 0,0,0,255
float(1)
int(0)
int(0)
array(0) {
}
float(0)
bool(true)
fill: 0,255,0,%d
int(0)
int(1)
int(2)
int(0)
int(1)
int(2)
PathObject: fill 255,0,0,255, stroke 0,0,0,255, width 1.0, join 0, cap 0, dashes [], phase 0.0, transparency false
TextObject: fill 0,0,0,255, stroke 0,0,0,255, width 1.0, join 0, cap 0, dashes [], phase 0.0, transparency false
ImageObject: fill null, stroke null, width 1.0, join 0, cap 0, dashes [], phase 1.0, transparency false
ShadingObject: fill null, stroke null, width 1.0, join 0, cap 0, dashes [], phase 1.0, transparency false
FormXObject: fill 0,0,0,255, stroke 0,0,0,255, width 1.0, join 0, cap 0, dashes [], phase 0.0, transparency false
