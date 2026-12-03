--TEST--
Matrix can be created with finite values and serialized, refuses non-finite values and a second constructor call, defaults to the identity, and identity() returns the identity
--EXTENSIONS--
pdfium
--FILE--
<?php
use Pdfium\Matrix;

$m = new Matrix(1, 2, 3, 4, 5.5, -6);
var_dump($m);
var_dump((array) new Matrix(), (array) Matrix::identity());
var_dump(Matrix::identity() == new Matrix());
var_dump(array_values((array) new Matrix(e: 7)));
foreach ([
    fn() => new Matrix(NAN),
    fn() => new Matrix(0, INF),
    fn() => new Matrix(1, 0, 0, 1, 0, -INF),
] as $make) {
    try { $make(); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }
}
try { $m->__construct(1, 0, 0, 1, 0, 0); } catch (Error $e) { echo $e->getMessage(), "\n"; }
var_dump(unserialize(serialize($m)) == $m);
?>
--EXPECTF--
object(Pdfium\Matrix)#%d (6) {
  ["a"]=>
  float(1)
  ["b"]=>
  float(2)
  ["c"]=>
  float(3)
  ["d"]=>
  float(4)
  ["e"]=>
  float(5.5)
  ["f"]=>
  float(-6)
}
array(6) {
  ["a"]=>
  float(1)
  ["b"]=>
  float(0)
  ["c"]=>
  float(0)
  ["d"]=>
  float(1)
  ["e"]=>
  float(0)
  ["f"]=>
  float(0)
}
array(6) {
  ["a"]=>
  float(1)
  ["b"]=>
  float(0)
  ["c"]=>
  float(0)
  ["d"]=>
  float(1)
  ["e"]=>
  float(0)
  ["f"]=>
  float(0)
}
bool(true)
array(6) {
  [0]=>
  float(1)
  [1]=>
  float(0)
  [2]=>
  float(0)
  [3]=>
  float(1)
  [4]=>
  float(7)
  [5]=>
  float(0)
}
Pdfium\Matrix::__construct(): Argument #1 ($a) must be finite
Pdfium\Matrix::__construct(): Argument #2 ($b) must be finite
Pdfium\Matrix::__construct(): Argument #6 ($f) must be finite
Cannot modify readonly property Pdfium\Matrix::$a
bool(true)
