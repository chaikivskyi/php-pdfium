--TEST--
ColorScheme constructor validation, clone and serialization
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

$a = new Pdfium\Color(10, 20, 30);
$b = new Pdfium\Color(40, 50, 60, 128);
$c = new Pdfium\Color(200, 210, 220);
$d = new Pdfium\Color(255, 255, 255, 200);
$s = new Pdfium\ColorScheme($a, $b, $c, $d);
var_dump($s->pathFill === $a, $s->pathStroke === $b, $s->textFill === $c, $s->textStroke === $d);
var_dump((clone $s) == $s, unserialize(serialize($s)) == $s);

$bad = unset_color();
foreach ([
    [$bad, $b, $c, $d],
    [$a, $bad, $c, $d],
    [$a, $b, $bad, $d],
    [$a, $b, $c, $bad],
] as $args) {
    try {
        new Pdfium\ColorScheme(...$args);
    } catch (ValueError $e) {
        echo $e->getMessage(), "\n";
    }
}

$oob = out_of_range_color();
try {
    new Pdfium\ColorScheme($oob, $b, $c, $d);
} catch (ValueError $e) {
    echo $e->getMessage(), "\n";
}

try {
    $s->__construct($a, $b, $c, $d);
} catch (Error $e) {
    echo $e->getMessage(), "\n";
}
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
Pdfium\ColorScheme::__construct(): Argument #1 ($pathFill) must have every component set
Pdfium\ColorScheme::__construct(): Argument #2 ($pathStroke) must have every component set
Pdfium\ColorScheme::__construct(): Argument #3 ($textFill) must have every component set
Pdfium\ColorScheme::__construct(): Argument #4 ($textStroke) must have every component set
Pdfium\ColorScheme::__construct(): Argument #1 ($pathFill) must have components between 0 and 255
Cannot modify readonly property Pdfium\ColorScheme::$pathFill
