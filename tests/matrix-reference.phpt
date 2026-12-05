--TEST--
Matrix arithmetic matches pypdfium2 5.1.0's PdfMatrix to 1e-9, rotates by right angles exactly, gives angles that differ by a multiple of 360 the same matrix, returns no negative zero, leaves the matrix it starts from unchanged and works on a Char's matrix
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
use Pdfium\{Matrix, Point, Rect};

function values(object $o): array
{
    return array_values((array) $o);
}

$cases = [
    [fn() => Matrix::identity(), [1.0, 0.0, 0.0, 1.0, 0.0, 0.0]],
    [fn() => Matrix::identity()->translate(10, -20), [1.0, 0.0, 0.0, 1.0, 10.0, -20.0]],
    [fn() => Matrix::identity()->scale(2, 0.5), [2.0, 0.0, 0.0, 0.5, 0.0, 0.0]],
    [fn() => Matrix::identity()->rotate(30), [0.8660254037844387, -0.49999999999999994, 0.49999999999999994, 0.8660254037844387, 0.0, 0.0]],
    [fn() => Matrix::identity()->rotate(30, true), [0.8660254037844387, 0.49999999999999994, -0.49999999999999994, 0.8660254037844387, 0.0, 0.0]],
    [fn() => Matrix::identity()->rotate(90), [6.123233995736766e-17, -1.0, 1.0, 6.123233995736766e-17, 0.0, 0.0]],
    [fn() => Matrix::identity()->rotate(-270, true), [-1.8369701987210297e-16, 1.0, -1.0, -1.8369701987210297e-16, 0.0, 0.0]],
    [fn() => Matrix::identity()->rotate(45)->translate(100, 50), [0.7071067811865476, -0.7071067811865475, 0.7071067811865475, 0.7071067811865476, 100.0, 50.0]],
    [fn() => Matrix::identity()->translate(100, 50)->rotate(45), [0.7071067811865476, -0.7071067811865475, 0.7071067811865475, 0.7071067811865476, 106.06601717798213, -35.35533905932736]],
    [fn() => Matrix::identity()->mirror(true, false), [-1.0, 0.0, 0.0, 1.0, 0.0, 0.0]],
    [fn() => Matrix::identity()->mirror(false, true)->translate(0, 792), [1.0, 0.0, 0.0, -1.0, 0.0, 792.0]],
    [fn() => Matrix::identity()->skew(10, 20), [1.0, 0.17632698070846498, 0.36397023426620234, 1.0, 0.0, 0.0]],
    [fn() => (new Matrix(1, 2, 3, 4, 5, 6))->multiply(new Matrix(7, 8, 9, 10, 11, 12)), [25.0, 28.0, 57.0, 64.0, 100.0, 112.0]],
    [fn() => (new Matrix(7, 8, 9, 10, 11, 12))->multiply(new Matrix(1, 2, 3, 4, 5, 6)), [31.0, 46.0, 39.0, 58.0, 52.0, 76.0]],
    [fn() => (new Matrix(0.24, 0, 0, -0.24, 0, 190.08))->rotate(270)->scale(3, 3), [-1.3226185430791412e-16, 0.72, 0.72, 1.3226185430791412e-16, -570.24, -1.04751388611868e-13]],
    [fn() => (new Matrix(1, 2, 3, 4, 5, 6))->apply(new Point(3, 4)), [20.0, 28.0]],
    [fn() => Matrix::identity()->rotate(30)->translate(5, 5)->apply(new Point(-10.5, 20.25)), [6.031733260263392, 27.787014426634883]],
    [fn() => Matrix::identity()->rotate(90)->applyToRect(new Rect(0, 0, 612, 792)), [0.0, -612.0, 792.0, 4.849601324623519e-14]],
    [fn() => Matrix::identity()->rotate(30)->scale(2, 1)->applyToRect(new Rect(10, 20, 110, 220)), [37.32050807568877, -37.67949192431122, 410.5255888325765, 185.52558883257652]],
    [fn() => Matrix::identity()->skew(15, -5)->translate(-3, 7)->applyToRect(new Rect(-50, -25, 50, 25)), [-55.187216588148104, -31.397459621556138, 49.187216588148104, 45.39745962155614]],
];
foreach ($cases as $n => [$make, $want]) {
    $got = values($make());
    $close = count($got) === count($want);
    foreach ($want as $i => $w) {
        $close = $close && abs($got[$i] - $w) <= 1e-9;
    }
    echo $close ? "ok $n" : "$n: got " . implode(',', $got) . ' want ' . implode(',', $want), "\n";
}

var_dump(...values(Matrix::identity()->rotate(90)));
foreach ([[-90, 270], [450, 90], [36000090, 90], [-180, 180], [390, 30], [-330, 30], [330, -30], [-690, 30], [3.6e15 + 32, 32]] as [$deg, $same]) {
    var_dump(values(Matrix::identity()->rotate($deg)) === values(Matrix::identity()->rotate($same)));
}
foreach ([
    Matrix::identity()->rotate(180),
    Matrix::identity()->rotate(180, true),
    Matrix::identity()->rotate(0, true),
    Matrix::identity()->rotate(-360),
    Matrix::identity()->invert(),
    Matrix::identity()->mirror(true, false)->invert(),
    Matrix::identity()->scale(-1, -1)->scale(-1, -1),
] as $m) {
    echo json_encode(values($m)), "\n";
}
var_dump(...values(Matrix::identity()->rotate(90)->applyToRect(new Rect(0, 0, 612, 792))));
var_dump(Matrix::identity()->skew(90, 0)->b > 1e15);

$m = Matrix::identity();
$m->translate(5, 5)->scale(2, 2);
var_dump($m == Matrix::identity());

$m = Pdfium\Document::fromString(lines_pdf('A'))->page(0)->textPage()->chars()[0]->matrix;
$t = $m->translate(1, 2);
var_dump($t->e, $t->f, $m->e);
?>
--EXPECT--
ok 0
ok 1
ok 2
ok 3
ok 4
ok 5
ok 6
ok 7
ok 8
ok 9
ok 10
ok 11
ok 12
ok 13
ok 14
ok 15
ok 16
ok 17
ok 18
ok 19
float(0)
float(-1)
float(1)
float(0)
float(0)
float(0)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
[-1,0,0,-1,0,0]
[-1,0,0,-1,0,0]
[1,0,0,1,0,0]
[1,0,0,1,0,0]
[1,0,0,1,0,0]
[-1,0,0,1,0,0]
[1,0,0,1,0,0]
float(0)
float(-612)
float(792)
float(0)
bool(true)
bool(true)
float(73)
float(702)
float(72)
