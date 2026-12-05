--TEST--
Matrix::invert() returns the inverse, also with a translation whose product with the scale overflows, and null for a singular matrix, one whose determinant overflows or is subnormal, or one whose inverse is not finite; a matrix singular only before rounding gets a huge inverse
--EXTENSIONS--
pdfium
--FILE--
<?php
use Pdfium\Matrix;

$i = (new Matrix(2, 0, 0, 4, 10, 20))->invert();
var_dump($i->a, $i->d, $i->e, $i->f, $i->b == 0.0, $i->c == 0.0);
foreach ([
    new Matrix(1, 2, 3, 4, 5, 6),
    Matrix::identity()->rotate(30)->translate(7, -3)->scale(2, 3),
    Matrix::identity()->skew(10, 20)->translate(100, 50),
] as $m) {
    $ok = true;
    foreach ([$m->multiply($m->invert()), $m->invert()->multiply($m)] as $p) {
        foreach (array_values((array) $p) as $k => $v) {
            $ok = $ok && abs($v - [1, 0, 0, 1, 0, 0][$k]) <= 1e-9;
        }
    }
    echo $ok ? "ok\n" : "not identity\n";
}
var_dump(Matrix::identity()->invert() == Matrix::identity());
var_dump((new Matrix(0.1 * 3, 0.7, 0.3, 0.7))->invert()->a > 1e15);
$i = (new Matrix(1, 0, 0, 1e10, 1e300, 0))->invert();
var_dump($i->a, $i->d, $i->e, $i->f);
var_dump(
    (new Matrix(1, 2, 2, 4, 5, 6))->invert(),
    (new Matrix(0.3, 0.3, 0.3, 0.3))->invert(),
    (new Matrix(0.1, 0.2, 0.3, 0.6))->invert(),
    (new Matrix(0, 0, 0, 0, 1, 1))->invert(),
    (new Matrix(1e-200, 0, 0, 1e-200, 0, 0))->invert(),
    (new Matrix(1e-310, 0, 0, 1, 0, 0))->invert(),
    (new Matrix(1e200, 0, 0, 1e200, 0, 0))->invert(),
    (new Matrix(1e-160, 0, 0, 1e-160, 0, 0))->invert(),
    (new Matrix(1e-310, 0, 0, 1e10, 0, 0))->invert(),
    (new Matrix(1e-100, 0, 0, 1, 1e250, 0))->invert(),
);
$blank = (new ReflectionClass(Matrix::class))->newInstanceWithoutConstructor();
try { $blank->invert(); } catch (Error $e) { echo get_class($e), ': ', $e->getMessage(), "\n"; }
?>
--EXPECT--
float(0.5)
float(0.25)
float(-5)
float(-5)
bool(true)
bool(true)
ok
ok
ok
bool(true)
bool(true)
float(1)
float(1.0E-10)
float(-1.0E+300)
float(0)
NULL
NULL
NULL
NULL
NULL
NULL
NULL
NULL
NULL
NULL
Error: Pdfium\Matrix must have every value set
