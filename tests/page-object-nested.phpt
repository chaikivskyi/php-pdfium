--TEST--
FormXObject lists its own objects, and a form that draws itself terminates
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

function short(Pdfium\PageObject $o): string
{
    return substr(get_class($o), 7);
}

function walk(iterable $objects): array
{
    $out = [];
    foreach ($objects as $o) {
        $out[] = short($o);
        if ($o instanceof Pdfium\FormXObject) {
            array_push($out, ...walk($o->objects()));
        }
    }
    return $out;
}

$forms = [
    'Fm1' => ['0 0 1 rg 0 0 10 10 re f /Fm2 Do /Fm2 Do', '/XObject << /Fm2 7 0 R >> /Font << /F1 5 0 R >>'],
    'Fm2' => ['BT /F1 8 Tf 0 0 Td (x) Tj ET', '/Font << /F1 5 0 R >>'],
];
$page = Pdfium\Document::fromString(objects_pdf('/Fm1 Do', $forms))->page(0);
$f = $page->object(0);
var_dump($f->objectCount());
echo implode(' ', array_map('short', $f->objects())), "\n";
var_dump(short($f->object(1)->objects()[0]));
echo implode(' ', walk($page->objects())), "\n";
try {
    $f->object(3);
} catch (ValueError $e) {
    echo $e->getMessage(), "\n";
}

$empty = Pdfium\Document::fromString(objects_pdf('/Fm1 Do', ['Fm1' => ['', '']]))->page(0)->object(0);
var_dump($empty->objectCount(), $empty->objects());
try {
    $empty->object(0);
} catch (ValueError $e) {
    echo $e->getMessage(), "\n";
}

$loop = Pdfium\Document::fromString(objects_pdf('/Fm3 Do', ['Fm3' => ['/Fm3 Do', '/XObject << /Fm3 6 0 R >>']]))->page(0);
echo 'walk ', count(walk($loop->objects())) > 0 ? 'done' : 'empty', "\n";
?>
--EXPECT--
int(3)
PathObject FormXObject FormXObject
string(10) "TextObject"
FormXObject PathObject FormXObject TextObject FormXObject TextObject
Pdfium\FormXObject::object(): Argument #1 ($index) must be between 0 and 2
int(0)
array(0) {
}
Pdfium\FormXObject::object(): Argument #1 ($index) must be a page object index, but the form XObject has no objects
walk done
