--TEST--
PageObject::bounds(), rotatedBounds() and matrix() report what PDFium reports
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

function rect(Pdfium\Rect $r): string
{
    return implode(' ', array_map(fn($v) => round($v, 3), [$r->left, $r->bottom, $r->right, $r->top]));
}

function mat(Pdfium\Matrix $m): string
{
    return implode(' ', array_map(fn($v) => round($v, 3), [$m->a, $m->b, $m->c, $m->d, $m->e, $m->f]));
}

$pdf = every_object_pdf('0 0 1 rg 3 0 0 3 5 7 cm 0 0 10 10 re f');
$page = Pdfium\Document::fromString($pdf)->page(0);

foreach ([0, 2, 4] as $i) {
    $o = $page->object($i);
    echo get_class($o), ': ', rect($o->bounds()), ' | ', mat($o->matrix()), "\n";
}
echo 'text matrix: ', mat($page->object(1)->matrix()), "\n";
echo 'shading: ', get_class($page->object(3)->bounds()), "\n";
echo_outcome(fn() => $page->object(3)->matrix());
$form = $page->object(4);
$child = $form->object(0);
echo 'child: ', rect($child->bounds()), ' | ', mat($child->matrix()), "\n";
echo 'page space: ', rect($form->matrix()->applyToRect($child->bounds())), "\n";
echo 'page matrix: ', mat($child->matrix()->multiply($form->matrix())), "\n";

$formM = Pdfium\Document::fromString(objects_pdf(
    '3 0 0 3 100 200 cm /FmM Do',
    ['FmM' => form_xobject('0 0 10 10 re f', 100, 100, '/Matrix [2 0 0 2 10 20] ')]
))->page(0)->object(0);
var_dump(rect($formM->matrix()->applyToRect($formM->object(0)->bounds())) === rect($formM->bounds()));

$nested = [
    'Fm1' => ['0 0 1 rg 1 0 0 1 10 20 cm /Fm2 Do', '/XObject << /Fm2 7 0 R >>'],
    'Fm2' => ['3 0 0 3 5 7 cm 0 0 10 10 re f', ''],
];
$outer = Pdfium\Document::fromString(objects_pdf('2 0 0 2 300 300 cm /Fm1 Do', $nested))->page(0)->object(0);
$inner = $outer->object(0);
$leaf = $inner->object(0);
echo 'nested: ', rect($inner->matrix()->multiply($outer->matrix())->applyToRect($leaf->bounds())), "\n";
var_dump(rect($inner->matrix()->multiply($outer->matrix())->applyToRect($leaf->bounds())) === rect($outer->bounds()));

$rotPage = Pdfium\Document::fromString(objects_pdf('q 0 10 -20 0 100 100 cm /Im1 Do Q 0 0 10 20 re f', ['Im1' => image_xobject()]))->page(0);
$rot = $rotPage->object(0);
echo 'rotated: ', quad($rot->rotatedBounds()), "\n";
echo 'rotated bounds: ', rect($rot->bounds()), "\n";
$text = Pdfium\Document::fromString($pdf)->page(0)->object(1);
echo get_class($text->rotatedBounds()), "\n";
var_dump(method_exists($rotPage->object(1), 'rotatedBounds'));

// A matrix entry too large for a float reads as not finite, so matrix() and rotatedBounds() throw.
$huge = '1' . str_repeat('0', 45) . '.0';
$hugePage = Pdfium\Document::fromString(objects_pdf("$huge 0 0 1 0 0 cm 0 0 5 5 re f BT /F1 12 Tf $huge 0 0 1 0 0 Tm (A) Tj ET"))->page(0);
echo_outcome(fn() => $hugePage->object(0)->matrix());
echo_outcome(fn() => $hugePage->object(1)->matrix());
echo_outcome(fn() => $hugePage->object(1)->rotatedBounds());
?>
--EXPECT--
Pdfium\PathObject: 10 20 40 60 | 1 0 0 1 0 0
Pdfium\ImageObject: 200 200 250 250 | 50 0 0 50 200 200
Pdfium\FormXObject: 310 314 370 374 | 2 0 0 2 300 300
text matrix: 1 0 0 1 100 700
shading: Pdfium\Rect
Pdfium\FormatException: Cannot read the page object's matrix
child: 5 7 35 37 | 3 0 0 3 5 7
page space: 310 314 370 374
page matrix: 6 0 0 6 310 314
bool(true)
nested: 330 354 390 414
bool(true)
rotated: 100 100 100 110 80 110 80 100
rotated bounds: 80 100 100 110
Pdfium\Quad
bool(false)
Pdfium\FormatException: Cannot read the page object's matrix
Pdfium\FormatException: Cannot read the page object's matrix
Pdfium\FormatException: Cannot read the page object's rotated bounds
