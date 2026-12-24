--TEST--
TextObject::setCharcodes() and setPositions() place raw codes and characters, survive save, and change nothing when they throw
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\Matrix;
use Pdfium\PdfiumException;
use Pdfium\TextObject;

function place(Document $doc, Pdfium\Page $page, Font $font): TextObject
{
    $text = TextObject::create($doc, $font, 12.0);
    $text->setMatrix(new Matrix(1, 0, 0, 1, 10, 100));
    $page->insertObject($text);
    return $text;
}

function origins(Pdfium\Page $page): string
{
    $out = [];
    foreach ($page->textPage()->chars() as $c) {
        if (trim($c->text) !== '') {
            $out[] = "$c->text@" . round($c->x, 2);
        }
    }
    return implode(' ', $out);
}

$ttf = font_file();
$map = pack('n*', ...range(0, 199));

echo "-- charcodes\n";
$doc = Document::create();
$page = $doc->addPage(300, 300);
$codes = place($doc, $page, Font::loadCidType2($doc, $ttf, to_unicode_cmap([34 => 0x58, 35 => 0x59]), $map));
$codes->setCharcodes([34, 35]);
var_dump($codes->text(), Document::fromString($doc->toString())->page(0)->object(0)->text());
$codes->setCharcodes([35]);
var_dump($codes->text());
$ref = 35;
$codes->setCharcodes(['x' => 34, 'y' => &$ref]);
var_dump($codes->text());

echo "-- positions\n";
$doc = Document::create();
$page = $doc->addPage(300, 300);
$text = place($doc, $page, Font::standard($doc, 'Helvetica'));
$text->setText('ABC');
$text->setPositions([50, 120.0]);
echo origins($page), "\n", origins(Document::fromString($doc->toString())->page(0)), "\n";
$ref = 80;
$text->setPositions(['x' => 40, 'y' => &$ref]);
echo origins($page), "\n";

echo "-- rejected\n";
foreach ([
    'no codes' => [ValueError::class, fn() => $codes->setCharcodes([])],
    'code -1' => [ValueError::class, fn() => $codes->setCharcodes([34, -1])],
    'code 2^32' => [ValueError::class, fn() => $codes->setCharcodes([4294967296])],
    'string code' => [TypeError::class, fn() => $codes->setCharcodes(['34'])],
    'float code' => [TypeError::class, fn() => $codes->setCharcodes([34, 1.5])],
    'no positions' => [ValueError::class, fn() => $text->setPositions([])],
    'NAN position' => [ValueError::class, fn() => $text->setPositions([1, NAN])],
    'INF position' => [ValueError::class, fn() => $text->setPositions([1, INF])],
    '1e300 position' => [ValueError::class, fn() => $text->setPositions([1, 1e300])],
    'string position' => [TypeError::class, fn() => $text->setPositions([1, '5'])],
    'null position' => [TypeError::class, fn() => $text->setPositions([1, null])],
    'too many positions' => [PdfiumException::class, fn() => $text->setPositions([1, 2, 3])],
    'too few positions' => [PdfiumException::class, fn() => $text->setPositions([1])],
] as $label => [$class, $fn]) {
    expect_throws($label, $class, $fn);
}
echo $codes->text(), ' ', origins($page), "\n";
$text->setText('A');
expect_throws('position for one character', PdfiumException::class, fn() => $text->setPositions([1]));
?>
--EXPECT--
-- charcodes
string(2) "XY"
string(2) "XY"
string(1) "Y"
string(2) "XY"
-- positions
A@10 B@60 C@130
A@10 B@60 C@130
A@10 B@50 C@90
-- rejected
no codes: ok
code -1: ok
code 2^32: ok
string code: ok
float code: ok
no positions: ok
NAN position: ok
INF position: ok
1e300 position: ok
string position: ok
null position: ok
too many positions: ok
too few positions: ok
XY A@10 B@50 C@90
position for one character: ok
