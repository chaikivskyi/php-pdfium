--TEST--
Annotation::appendObject() refuses when PDFium would drop objects from the appearance, and keeps CMYK colours
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
use Pdfium\{Color, Document, Rect, UnsupportedException};

$blue = new Color(0, 0, 255);
$lost = fn(string $what) => "Cannot write the annotation's appearance: PDFium would drop its $what";
$stamps = [
    'shading objects' => ['/Sh1 sh', SHADING_RESOURCES, []],
    'clipping text' => ['BT /F1 60 Tf 7 Tr 10 100 Td (W) Tj ET', '/Font << /F1 8 0 R >>',
        [HELVETICA]],
    'Type 3 text' => ['BT /T3 12 Tf 100 100 Td (a) Tj ET', '/Font << /T3 8 0 R >>', [
        '<< /Type /Font /Subtype /Type3 /FontBBox [0 0 1000 1000] /FontMatrix [0.001 0 0 0.001 0 0] /CharProcs << /a 9 0 R >> '
            . '/Encoding << /Type /Encoding /Differences [97 /a] >> /FirstChar 97 /LastChar 97 /Widths [1000] /Resources << >> >>',
        stream_obj('1000 0 0 0 1000 1000 d1 0 0 1000 1000 re f'),
    ]],
    'tiling pattern colours' => ['/Pattern cs /P1 scn 10 10 80 80 re f', '/Pattern << /P1 8 0 R >>', [
        stream_obj('1 0 0 rg 0 0 5 5 re f 0 0 1 rg 5 5 5 5 re f',
            '/Type /Pattern /PatternType 1 /PaintType 1 /TilingType 1 /BBox [0 0 10 10] /XStep 10 /YStep 10 /Resources << >> '),
    ]],
];
foreach ($stamps as $what => [$content, $resources, $extra]) {
    $doc = Document::fromString(appearance_pdf("$content 0 0 1 rg 0 0 5 5 re f", 'Stamp', $resources, $extra));
    $a = $doc->page(0)->annotation(0);
    $before = $a->appearance();
    $o = square(50, 50, $blue);
    expect_throws($what, UnsupportedException::class, fn() => $a->appendObject($o), $lost($what));
    var_dump($before !== null && $a->appearance() === $before, $o->isDetached());
    $a->objects()[0]->setActive(false);
    expect_throws('hidden', UnsupportedException::class, fn() => $a->appendObject($o), $lost($what));
}

echo "a state holding a shading\n";
$page = Document::fromString(states_pdf('/AS /A', '0 0 5 5 re f', '/Sh1 sh', SHADING_RESOURCES))->page(0);
$a = $page->annotation(0);
$a->objects();
$a->setStringValue('AS', 'B');
expect_throws('parsed before', Pdfium\PdfiumException::class, fn() => $a->appendObject(square(50, 50, $blue)), 'get the annotation again');
$fresh = $page->annotation(0);
expect_throws('fresh', UnsupportedException::class, fn() => $fresh->appendObject(square(50, 50, $blue)), $lost('shading objects'));
var_dump($fresh->appearance());

echo "a removed shading object\n";
$doc = Document::fromString(objects_pdf('/Sh1 sh', [], SHADING_RESOURCES));
$page = $doc->page(0);
$o = $page->object(0);
$o->remove();
$a = $page->addAnnotation('Stamp', new Rect(0, 0, 200, 200));
expect_throws('append', UnsupportedException::class, fn() => $a->appendObject($o), $lost('shading objects'));
var_dump($o->isDetached(), $a->appearance(), $a->hasKey('AP'));

echo "CMYK\n";
$doc = Document::fromString(appearance_pdf('0 1 1 0 k 10 10 20 20 re f'));
$pixel = fn(Document $d) => rgba_tuple($d->page(0)->render(72), 20, 792 - 20);
$before = $pixel($doc);
$doc->page(0)->annotation(0)->appendObject(square(50, 50, $blue));
$after = $pixel(reopen($doc));
var_dump($after === $before, $pixel($doc) === $before);
var_dump(abs($after[0] - 255) <= 40 && $after[1] <= 40 && $after[2] <= 40);

echo "invalid arguments fail before lossy rewrite check\n";
$doc = Document::fromString(appearance_pdf('/Sh1 sh 0 0 1 rg 0 0 5 5 re f', 'Stamp', SHADING_RESOURCES));
$page = $doc->page(0);
$page->insertObject($onPage = square(0, 0, $blue));
$a = $page->annotation(0);
$other = square(10, 10, $blue);
expect_throws('append invalid', ValueError::class, fn() => $a->appendObject($onPage), 'must be a detached page object');
expect_throws('update invalid', ValueError::class, fn() => $a->updateObject($other), 'must be an object of this annotation');
expect_throws('remove -1', ValueError::class, fn() => $a->removeObject(-1), 'must be between 0 and 1');
expect_throws('remove 99', ValueError::class, fn() => $a->removeObject(99), 'must be between 0 and 1');
?>
--EXPECT--
shading objects: ok
bool(true)
bool(true)
hidden: ok
clipping text: ok
bool(true)
bool(true)
hidden: ok
Type 3 text: ok
bool(true)
bool(true)
hidden: ok
tiling pattern colours: ok
bool(true)
bool(true)
hidden: ok
a state holding a shading
parsed before: ok
fresh: ok
string(7) "/Sh1 sh"
a removed shading object
append: ok
bool(true)
NULL
bool(false)
CMYK
bool(true)
bool(true)
bool(true)
invalid arguments fail before lossy rewrite check
append invalid: ok
update invalid: ok
remove -1: ok
remove 99: ok
