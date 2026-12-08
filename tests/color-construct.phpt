--TEST--
Color can be constructed with 0..255 components, defaults alpha to 255, and rejects out-of-range values
--EXTENSIONS--
pdfium
--FILE--
<?php
$c = new Pdfium\Color(10, 20, 30);
var_dump($c->red, $c->green, $c->blue, $c->alpha);

$t = new Pdfium\Color(255, 0, 128, 64);
var_dump($t->red, $t->green, $t->blue, $t->alpha);
var_dump(new Pdfium\Color(0, 0, 0, 0) == new Pdfium\Color(red: 0, green: 0, blue: 0, alpha: 0));
var_dump((clone $t) == $t, unserialize(serialize($t)) == $t);

$fresh = (new ReflectionClass(Pdfium\Color::class))->newInstanceWithoutConstructor();
$fresh->__construct(1, 2, 3, 4);
var_dump($fresh == new Pdfium\Color(1, 2, 3, 4));

foreach ([[-1, 0, 0, 0], [0, 256, 0, 0], [0, 0, -5, 0], [0, 0, 0, 256]] as $args) {
    try {
        new Pdfium\Color(...$args);
    } catch (ValueError $e) {
        echo $e->getMessage(), "\n";
    }
}

try {
    $c->__construct(1, 2, 3, 4);
} catch (Error $e) {
    echo $e->getMessage(), "\n";
}
?>
--EXPECT--
int(10)
int(20)
int(30)
int(255)
int(255)
int(0)
int(128)
int(64)
bool(true)
bool(true)
bool(true)
bool(true)
Pdfium\Color::__construct(): Argument #1 ($red) must be between 0 and 255
Pdfium\Color::__construct(): Argument #2 ($green) must be between 0 and 255
Pdfium\Color::__construct(): Argument #3 ($blue) must be between 0 and 255
Pdfium\Color::__construct(): Argument #4 ($alpha) must be between 0 and 255
Cannot modify readonly property Pdfium\Color::$red
