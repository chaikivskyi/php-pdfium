--TEST--
PageObject matrix, transform, stroke, line, dash, blend mode and active setters
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\BlendMode;
use Pdfium\Color;
use Pdfium\Document;
use Pdfium\LineCap;
use Pdfium\LineJoin;
use Pdfium\Matrix;

function path_doc(): Document
{
    return Document::fromString(objects_pdf('1 0 0 rg 10 10 20 20 re f 0 0 1 rg 50 50 20 20 re f'));
}

function m(Matrix $m): string
{
    return "$m->a,$m->b,$m->c,$m->d,$m->e,$m->f";
}

function reopen(Document $doc): Document
{
    return Document::fromString($doc->toString());
}

echo "-- in memory\n";
$doc = path_doc();
$o = $doc->page(0)->object(0);
var_dump($o->setMatrix(new Matrix(2, 0, 0, 3, 5, 6)));
echo m($o->matrix()), "\n";
$left = $o->bounds()->left;
$o->transform(new Matrix(e: 10));
echo $o->bounds()->left - $left, "\n";
echo m($o->matrix()), "\n";
$o->setStrokeWidth(3.5);
$o->setLineJoin(LineJoin::Round);
$o->setLineCap(LineCap::Round);
$o->setDashPattern([4, 2.0], 1);
var_dump($o->strokeWidth(), $o->lineJoin(), $o->lineCap(), $o->dashArray(), $o->dashPhase());
$o->setDashPattern([]);
var_dump($o->dashArray());
$o->setDashPattern([4, 2], 1);
$o->setDashPhase(2.5);
var_dump($o->dashArray(), $o->dashPhase());
$o->setBlendMode(BlendMode::Multiply);
var_dump($o->isActive());

echo "-- after save and reopen\n";
$n = $doc->page(0)->objectCount();
$r = reopen($doc)->page(0)->object(0);
echo m($r->matrix()), "\n";
var_dump($r->strokeWidth(), $r->lineJoin(), $r->lineCap(), $r->dashArray(), $r->dashPhase());
$saved = reopen($doc)->toString();
var_dump(str_contains($saved, '/BM/Multiply') || str_contains($saved, '/BM /Multiply'));

echo "-- active\n";
$o->setActive(false);
var_dump($o->isActive());
$re = reopen($doc)->page(0);
var_dump($n, $re->objectCount());
$o->setActive();
var_dump($o->isActive(), reopen($doc)->page(0)->objectCount());

echo "-- blend modes\n";
foreach (BlendMode::cases() as $mode) {
    $o->setBlendMode($mode);
    // Written into the object's graphics state as /BM, which has no getter.
    if (!preg_match('{/BM ?/' . $mode->value . '\b}', $doc->toString())) {
        echo "missing $mode->value\n";
    }
}
echo count(BlendMode::cases()), ' ', BlendMode::ColorDodge->value, "\n";

echo "-- ValueError\n";
foreach ([
    fn() => $o->setStrokeWidth(-1),
    fn() => $o->setStrokeWidth(NAN),
    fn() => $o->setStrokeWidth(INF),
    fn() => $o->setDashPattern([0, 0]),
    fn() => $o->setDashPattern([-1]),
    fn() => $o->setDashPattern(['a']),
    fn() => $o->setDashPattern(['1']),
    fn() => $o->setDashPattern([NAN]),
    fn() => $o->setDashPattern([1], INF),
    fn() => $o->setDashPhase(NAN),
    fn() => $o->setDashPhase(INF),
    fn() => $o->setDashPattern([1e-50]),
    fn() => $o->setMatrix(new Matrix(a: 1e300)),
    fn() => $o->transform(new Matrix(e: -1e300)),
] as $f) {
    echo_outcome($f);
}
echo 'unchanged: ', $o->strokeWidth(), ' ', $o->lineJoin()->name, ' ', $o->lineCap()->name, ' ', json_encode($o->dashArray()), "\n";

echo "-- a transform whose product overflows a float is refused\n";
$o = path_doc()->page(0)->object(0);
$o->setMatrix(new Matrix(3e38, 0, 0, 3e38, 0, 0));
echo_outcome(fn() => $o->transform(new Matrix(10, 0, 0, 10, 0, 0)));
echo_outcome(fn() => $o->transform(new Matrix(e: 3e38)));
echo_outcome(fn() => $o->transform(new Matrix(e: 3e38)));
echo m($o->matrix()), "\n";
$o->transform(new Matrix(0.5, 0, 0, 0.5, 0, 0));
echo m($o->matrix()), "\n";
// The sum is 0, but PDFium multiplies in floats, where each product overflows: inf - inf is NaN.
$o->setMatrix(new Matrix(1e20, 1e20, 1, 1, 0, 0));
echo_outcome(fn() => $o->transform(new Matrix(1e20, 0, -1e20, 1, 0, 0)));
echo m($o->matrix()), "\n";

echo "-- lengths too large for a float are clamped, -0 is 0\n";
$o->setStrokeWidth(1e300);
echo $o->strokeWidth(), "\n";
$o->setStrokeWidth(-0.0);
var_dump($o->strokeWidth());
$o->setDashPattern([1e300, -0.0, 2], 1e300);
echo json_encode($o->dashArray()), ' ', $o->dashPhase(), "\n";
$o->setDashPhase(-0.0);
var_dump($o->dashPhase());
$o->setDashPhase(1e300);
echo $o->dashPhase(), "\n";

echo "-- every kind of object\n";
$doc = Document::fromString(every_object_pdf());
$page = $doc->page(0);
$setters = [
    'setFillColor' => fn($o) => $o->setFillColor(new Color(1, 2, 3)),
    'setStrokeColor' => fn($o) => $o->setStrokeColor(new Color(1, 2, 3)),
    'setMatrix' => fn($o) => $o->setMatrix(new Matrix(1, 0, 0, 1, 1, 1)),
    'transform' => fn($o) => $o->transform(new Matrix(e: 1)),
    'setStrokeWidth' => fn($o) => $o->setStrokeWidth(2),
    'setLineJoin' => fn($o) => $o->setLineJoin(LineJoin::Round),
    'setLineCap' => fn($o) => $o->setLineCap(LineCap::Round),
    'setDashPattern' => fn($o) => $o->setDashPattern([1, 2], 0.5),
    'setDashPhase' => fn($o) => $o->setDashPhase(1.0),
    'setBlendMode' => fn($o) => $o->setBlendMode(BlendMode::Screen),
    'isActive' => fn($o) => $o->isActive(),
    'setActive' => fn($o) => $o->setActive(true),
];
foreach ($page->objects() as $i => $obj) {
    foreach ($setters as $name => $f) {
        echo get_class($obj), ' ', $name, ': ';
        try {
            $f($obj);
            echo "ok\n";
        } catch (Throwable $e) {
            echo get_class($e), ': ', $e->getMessage(), "\n";
        }
    }
}
$child = $page->object(4)->object(0);
foreach ($setters as $name => $f) {
    echo 'form child ', $name, ': ';
    try {
        $f($child);
        echo "ok\n";
    } catch (Throwable $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}

echo "-- an image mask paints with the fill colour, so it takes one\n";
$mask = stream_obj("\x40\x80", '/Type /XObject /Subtype /Image /Width 2 /Height 2 /ImageMask true /BitsPerComponent 1 ');
$doc = Document::fromString(objects_pdf('q 20 0 0 20 10 10 cm /Im Do Q', ['Im' => $mask]));
$doc->page(0)->object(0)->setFillColor(new Color(0, 0, 255));
echo color(reopen($doc)->page(0)->object(0)->fillColor()), "\n";
?>
--EXPECT--
-- in memory
NULL
2,0,0,3,5,6
10
2,0,0,3,15,6
float(3.5)
enum(Pdfium\LineJoin::Round)
enum(Pdfium\LineCap::Round)
array(2) {
  [0]=>
  float(4)
  [1]=>
  float(2)
}
float(1)
array(0) {
}
array(2) {
  [0]=>
  float(4)
  [1]=>
  float(2)
}
float(2.5)
bool(true)
-- after save and reopen
2,0,0,3,15,6
float(3.5)
enum(Pdfium\LineJoin::Round)
enum(Pdfium\LineCap::Round)
array(2) {
  [0]=>
  float(4)
  [1]=>
  float(2)
}
float(2.5)
bool(true)
-- active
bool(false)
int(2)
int(1)
bool(true)
int(2)
-- blend modes
16 ColorDodge
-- ValueError
ValueError: Pdfium\PageObject::setStrokeWidth(): Argument #1 ($width) must be finite and not negative
ValueError: Pdfium\PageObject::setStrokeWidth(): Argument #1 ($width) must be finite and not negative
ValueError: Pdfium\PageObject::setStrokeWidth(): Argument #1 ($width) must be finite and not negative
ValueError: Pdfium\PageObject::setDashPattern(): Argument #1 ($lengths) must contain at least one length above 0
ValueError: Pdfium\PageObject::setDashPattern(): Argument #1 ($lengths) must contain only lengths that are finite and not negative
TypeError: Pdfium\PageObject::setDashPattern(): Argument #1 ($lengths) must contain only int or float, string given
TypeError: Pdfium\PageObject::setDashPattern(): Argument #1 ($lengths) must contain only int or float, string given
ValueError: Pdfium\PageObject::setDashPattern(): Argument #1 ($lengths) must contain only lengths that are finite and not negative
ValueError: Pdfium\PageObject::setDashPattern(): Argument #2 ($phase) must be finite
ValueError: Pdfium\PageObject::setDashPhase(): Argument #1 ($phase) must be finite
ValueError: Pdfium\PageObject::setDashPhase(): Argument #1 ($phase) must be finite
ValueError: Pdfium\PageObject::setDashPattern(): Argument #1 ($lengths) must contain at least one length above 0
ValueError: Pdfium\PageObject::setMatrix(): Argument #1 ($matrix) must fit in single-precision floats
ValueError: Pdfium\PageObject::transform(): Argument #1 ($matrix) must fit in single-precision floats
unchanged: 3.5 Round Round [4,2]
-- a transform whose product overflows a float is refused
ValueError: Pdfium\PageObject::transform(): Argument #1 ($matrix) must keep the object's matrix within single-precision floats
no exception
ValueError: Pdfium\PageObject::transform(): Argument #1 ($matrix) must keep the object's matrix within single-precision floats
3.0E+38,0,0,3.0E+38,3.0E+38,0
1.5E+38,0,0,1.5E+38,1.5E+38,0
ValueError: Pdfium\PageObject::transform(): Argument #1 ($matrix) must keep the object's matrix within single-precision floats
1.0E+20,1.0E+20,1,1,0,0
-- lengths too large for a float are clamped, -0 is 0
3.4028235E+38
float(0)
[3.4028235e+38,0,2] 3.4028235E+38
float(0)
3.4028235E+38
-- every kind of object
Pdfium\PathObject setFillColor: ok
Pdfium\PathObject setStrokeColor: ok
Pdfium\PathObject setMatrix: ok
Pdfium\PathObject transform: ok
Pdfium\PathObject setStrokeWidth: ok
Pdfium\PathObject setLineJoin: ok
Pdfium\PathObject setLineCap: ok
Pdfium\PathObject setDashPattern: ok
Pdfium\PathObject setDashPhase: ok
Pdfium\PathObject setBlendMode: ok
Pdfium\PathObject isActive: ok
Pdfium\PathObject setActive: ok
Pdfium\TextObject setFillColor: ok
Pdfium\TextObject setStrokeColor: ok
Pdfium\TextObject setMatrix: ok
Pdfium\TextObject transform: ok
Pdfium\TextObject setStrokeWidth: ok
Pdfium\TextObject setLineJoin: ok
Pdfium\TextObject setLineCap: ok
Pdfium\TextObject setDashPattern: ok
Pdfium\TextObject setDashPhase: ok
Pdfium\TextObject setBlendMode: ok
Pdfium\TextObject isActive: ok
Pdfium\TextObject setActive: ok
Pdfium\ImageObject setFillColor: Pdfium\UnsupportedException: The page object has no fill colour
Pdfium\ImageObject setStrokeColor: Pdfium\UnsupportedException: The page object has no stroke colour
Pdfium\ImageObject setMatrix: ok
Pdfium\ImageObject transform: ok
Pdfium\ImageObject setStrokeWidth: ok
Pdfium\ImageObject setLineJoin: ok
Pdfium\ImageObject setLineCap: ok
Pdfium\ImageObject setDashPattern: ok
Pdfium\ImageObject setDashPhase: ok
Pdfium\ImageObject setBlendMode: ok
Pdfium\ImageObject isActive: ok
Pdfium\ImageObject setActive: ok
Pdfium\ShadingObject setFillColor: Pdfium\UnsupportedException: The page object has no fill colour
Pdfium\ShadingObject setStrokeColor: Pdfium\UnsupportedException: The page object has no stroke colour
Pdfium\ShadingObject setMatrix: Pdfium\PdfiumException: Cannot set the page object's matrix
Pdfium\ShadingObject transform: ok
Pdfium\ShadingObject setStrokeWidth: ok
Pdfium\ShadingObject setLineJoin: ok
Pdfium\ShadingObject setLineCap: ok
Pdfium\ShadingObject setDashPattern: ok
Pdfium\ShadingObject setDashPhase: ok
Pdfium\ShadingObject setBlendMode: ok
Pdfium\ShadingObject isActive: ok
Pdfium\ShadingObject setActive: ok
Pdfium\FormXObject setFillColor: ok
Pdfium\FormXObject setStrokeColor: ok
Pdfium\FormXObject setMatrix: ok
Pdfium\FormXObject transform: ok
Pdfium\FormXObject setStrokeWidth: ok
Pdfium\FormXObject setLineJoin: ok
Pdfium\FormXObject setLineCap: ok
Pdfium\FormXObject setDashPattern: ok
Pdfium\FormXObject setDashPhase: ok
Pdfium\FormXObject setBlendMode: ok
Pdfium\FormXObject isActive: ok
Pdfium\FormXObject setActive: ok
form child setFillColor: Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
form child setStrokeColor: Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
form child setMatrix: Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
form child transform: Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
form child setStrokeWidth: Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
form child setLineJoin: Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
form child setLineCap: Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
form child setDashPattern: Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
form child setDashPhase: Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
form child setBlendMode: Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
form child isActive: ok
form child setActive: Pdfium\UnsupportedException: PDFium cannot save edits inside a form XObject
-- an image mask paints with the fill colour, so it takes one
0,0,255,255
