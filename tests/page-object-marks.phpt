--TEST--
PageObject::marks() lists content marks with their parameters
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

$content = <<<'PDF'
/Span << /ActualText (Hello) /MCID 3 /Ratio 1.5 /Flag true >> BDC BT /F1 12 Tf 10 10 Td (Hi) Tj ET EMC
/Artifact BMC /P << /MCID 4 /Big 10000000000.5 /Edge 2147483648.0 /Neg -7 /Kind /Foo /N 123456789 /R 0.1 /1 42 /MinInt -2147483648 /MaxInt 2147483647 /NearMax 2147483646 /NegBig -10000000000.0 /Utf8 <C3A9> /Empty () /Arr [1 2] /Dict << /A 1 >> /#FF 42 /Bad#FF 42 / 99 /IntOver 2147483649 /IntUnder -2147483649 >> BDC 0 0 5 5 re f EMC EMC
1 1 2 2 re f
PDF;
$page = Pdfium\Document::fromString(objects_pdf($content))->page(0);

$marks = $page->object(0)->marks();
var_dump(count($marks), $marks[0] instanceof Pdfium\ContentMark, $marks[0]->name);
var_dump($marks[0]->params);

$marks = $page->object(1)->marks();
var_dump(array_map(fn($m) => $m->name, $marks));
var_dump($marks[1]->params);

var_dump($page->object(2)->marks());

try {
    new Pdfium\ContentMark();
} catch (Error $e) {
    echo get_class($e), "\n";
}
try {
    $marks[0]->name = 'x';
} catch (Error $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n";
}
?>
--EXPECT--
int(1)
bool(true)
string(4) "Span"
array(4) {
  ["ActualText"]=>
  string(5) "Hello"
  ["Flag"]=>
  NULL
  ["MCID"]=>
  int(3)
  ["Ratio"]=>
  float(1.5)
}
array(2) {
  [0]=>
  string(8) "Artifact"
  [1]=>
  string(1) "P"
}
array(19) {
  [1]=>
  int(42)
  ["Arr"]=>
  NULL
  ["Bad"]=>
  NULL
  ["Big"]=>
  float(10000000000)
  ["Dict"]=>
  NULL
  ["Edge"]=>
  float(2147483648)
  ["Empty"]=>
  string(0) ""
  ["IntOver"]=>
  int(-2147483647)
  ["IntUnder"]=>
  int(0)
  ["Kind"]=>
  NULL
  ["MCID"]=>
  int(4)
  ["MaxInt"]=>
  float(2147483648)
  ["MinInt"]=>
  int(-2147483648)
  ["N"]=>
  int(123456789)
  ["NearMax"]=>
  int(2147483646)
  ["Neg"]=>
  int(-7)
  ["NegBig"]=>
  float(-10000000000)
  ["R"]=>
  float(0.1)
  ["Utf8"]=>
  string(2) "é"
}
array(0) {
}
Error
Error: Cannot modify readonly property Pdfium\ContentMark::$name
