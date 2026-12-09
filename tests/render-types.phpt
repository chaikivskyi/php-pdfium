--TEST--
RenderTarget enum cases and ColorScheme constructor validation
--EXTENSIONS--
pdfium
--FILE--
<?php
var_dump(array_map(fn ($c) => $c->name, Pdfium\RenderTarget::cases()));

$a = new Pdfium\Color(10, 20, 30);
$b = new Pdfium\Color(40, 50, 60, 128);
$c = new Pdfium\Color(200, 210, 220);
$d = new Pdfium\Color(255, 255, 255, 200);
$s = new Pdfium\ColorScheme($a, $b, $c, $d);
var_dump($s->pathFill === $a, $s->pathStroke === $b, $s->textFill === $c, $s->textStroke === $d);
var_dump((clone $s) == $s, unserialize(serialize($s)) == $s);

$bad = (new ReflectionClass(Pdfium\Color::class))->newInstanceWithoutConstructor();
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

$oob = unserialize('O:12:"Pdfium\Color":4:{s:3:"red";i:300;s:5:"green";i:0;s:4:"blue";i:0;s:5:"alpha";i:255;}');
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
array(2) {
  [0]=>
  string(6) "Screen"
  [1]=>
  string(5) "Print"
}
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
