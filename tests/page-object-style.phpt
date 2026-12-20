--TEST--
PageObject style getters report fill, stroke, line and dash state
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\LineCap;
use Pdfium\LineJoin;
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
var_dump($o->lineCap() === LineCap::Round, $o->lineJoin() === LineJoin::Bevel);
var_dump($o->dashArray(), $o->dashPhase(), $o->hasTransparency());

$o = $page->object(1);
echo 'fill: ', color($o->fillColor()), "\n";
var_dump(
    $o->strokeWidth(),
    $o->lineCap() === LineCap::Butt,
    $o->lineJoin() === LineJoin::Miter,
    $o->dashArray(),
    $o->dashPhase(),
);

$o = $page->object(2);
var_dump($o->hasTransparency());
echo 'fill: ', color($o->fillColor()), "\n";
echo 'LineJoin: ', implode(', ', array_map(fn($c) => $c->name, LineJoin::cases())), "\n";
echo 'LineCap: ', implode(', ', array_map(fn($c) => $c->name, LineCap::cases())), "\n";
var_dump(
    defined(PageObject::class . '::LINE_JOIN_MITER'),
    defined(PageObject::class . '::LINE_JOIN_ROUND'),
    defined(PageObject::class . '::LINE_JOIN_BEVEL'),
    defined(PageObject::class . '::LINE_CAP_BUTT'),
    defined(PageObject::class . '::LINE_CAP_ROUND'),
    defined(PageObject::class . '::LINE_CAP_PROJECTING_SQUARE'),
);

$list = Pdfium\Document::fromString(every_object_pdf())->page(0);
foreach ($list->objects() as $o) {
    echo (new ReflectionClass($o))->getShortName(), ': fill ', color($o->fillColor()), ', stroke ', color($o->strokeColor()),
        ', width ', var_export($o->strokeWidth(), true), ', join ', $o->lineJoin()->name, ', cap ', $o->lineCap()->name,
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
bool(true)
bool(true)
array(0) {
}
float(0)
bool(true)
fill: 0,255,0,%d
LineJoin: Miter, Round, Bevel
LineCap: Butt, Round, ProjectingSquare
bool(false)
bool(false)
bool(false)
bool(false)
bool(false)
bool(false)
PathObject: fill 255,0,0,255, stroke 0,0,0,255, width 1.0, join Miter, cap Butt, dashes [], phase 0.0, transparency false
TextObject: fill 0,0,0,255, stroke 0,0,0,255, width 1.0, join Miter, cap Butt, dashes [], phase 0.0, transparency false
ImageObject: fill null, stroke null, width 1.0, join Miter, cap Butt, dashes [], phase 1.0, transparency false
ShadingObject: fill null, stroke null, width 1.0, join Miter, cap Butt, dashes [], phase 1.0, transparency false
FormXObject: fill 0,0,0,255, stroke 0,0,0,255, width 1.0, join Miter, cap Butt, dashes [], phase 0.0, transparency false
