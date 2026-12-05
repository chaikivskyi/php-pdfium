--TEST--
Matrix methods throw ValueError for a non-finite argument or an argument with a value unset or not finite, Error when the matrix itself has one, and ArithmeticError when the result is not finite
--EXTENSIONS--
pdfium
--FILE--
<?php
use Pdfium\{Matrix, Point, Rect};

$big = new Matrix(1e300, 0, 0, 1, 0, 0);
$blank = (new ReflectionClass(Matrix::class))->newInstanceWithoutConstructor();
$blankPoint = (new ReflectionClass(Point::class))->newInstanceWithoutConstructor();
$blankRect = (new ReflectionClass(Rect::class))->newInstanceWithoutConstructor();
$infinite = unserialize(str_replace('d:1;', 'd:INF;', serialize(new Matrix(1, 2, 3, 4, 5, 6))));
$nanPoint = unserialize(str_replace('d:3;', 'd:NAN;', serialize(new Point(3, 4))));
$backwardsRect = unserialize(str_replace('d:10;', 'd:20;', serialize(new Rect(10, 0, 15, 1))));
foreach ([
    fn() => Matrix::identity()->translate(NAN, 0),
    fn() => Matrix::identity()->scale(0, INF),
    fn() => Matrix::identity()->rotate(INF),
    fn() => Matrix::identity()->skew(0, NAN),
    fn() => Matrix::identity()->scale(1e300, 1)->scale(1e300, 1),
    fn() => $big->apply(new Point(1e300, 0)),
    fn() => $big->applyToRect(new Rect(0, 0, 1e300, 1)),
    fn() => Matrix::identity()->multiply($blank),
    fn() => $blank->translate(1, 1),
    fn() => Matrix::identity()->apply($blankPoint),
    fn() => Matrix::identity()->applyToRect($blankRect),
    fn() => Matrix::identity()->multiply($infinite),
    fn() => $infinite->translate(1, 1),
    fn() => Matrix::identity()->apply($nanPoint),
    fn() => Matrix::identity()->applyToRect($backwardsRect),
] as $call) {
    try {
        $call();
        echo "no exception\n";
    } catch (Throwable $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
ValueError: Pdfium\Matrix::translate(): Argument #1 ($x) must be finite
ValueError: Pdfium\Matrix::scale(): Argument #2 ($y) must be finite
ValueError: Pdfium\Matrix::rotate(): Argument #1 ($degrees) must be finite
ValueError: Pdfium\Matrix::skew(): Argument #2 ($yDegrees) must be finite
ArithmeticError: Result is not finite
ArithmeticError: Result is not finite
ArithmeticError: Result is not finite
ValueError: Pdfium\Matrix::multiply(): Argument #1 ($other) must have every value set
Error: Pdfium\Matrix must have every value set
ValueError: Pdfium\Matrix::apply(): Argument #1 ($point) must have every coordinate set
ValueError: Pdfium\Matrix::applyToRect(): Argument #1 ($rect) must have every side set
ValueError: Pdfium\Matrix::multiply(): Argument #1 ($other) must have finite values
Error: Pdfium\Matrix must have finite values
ValueError: Pdfium\Matrix::apply(): Argument #1 ($point) must have finite coordinates
ValueError: Pdfium\Matrix::applyToRect(): Argument #1 ($rect) must have finite sides, with left not greater than right and bottom not greater than top
