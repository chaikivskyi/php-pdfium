--TEST--
A userland subclass of PageObject cannot override __construct() or construct a usable object
--EXTENSIONS--
pdfium
--FILE--
<?php
$ctor = new ReflectionMethod(Pdfium\PageObject::class, '__construct');
var_dump($ctor->isFinal(), $ctor->isPrivate());

class Mine extends Pdfium\PageObject
{
}

$r = new ReflectionClass(Mine::class);
foreach ([
    fn() => new Mine(),
    fn() => unserialize('O:4:"Mine":0:{}'),
] as $make) {
    try {
        $make();
        echo "created\n";
    } catch (Throwable $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}

$o = $r->newInstanceWithoutConstructor();
foreach (['bounds', 'matrix', 'marks', 'fillColor'] as $method) {
    try {
        $o->$method();
    } catch (Error $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}
unset($o);

eval('class Bad extends Pdfium\PageObject { public function __construct() {} }');
?>
--EXPECTF--
bool(true)
bool(true)
Error: Call to private Pdfium\PageObject::__construct() from global scope
Exception: Unserialization of 'Mine' is not allowed
Error: Mine cannot be created outside the extension
Error: Mine cannot be created outside the extension
Error: Mine cannot be created outside the extension
Error: Mine cannot be created outside the extension

Fatal error: Cannot override final method Pdfium\PageObject::__construct() in %s on line %d
