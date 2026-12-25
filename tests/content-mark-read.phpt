--TEST--
ContentMark::name(), params() and blobParam() and PageObject::markedContentId() read an object's content marks
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

$page = Pdfium\Document::fromString(objects_pdf(<<<'PDF'
/Artifact BMC 0 0 5 5 re f EMC
/Span << /MCID 3 /ActualText <FEFF041F> /Raw <00FF80> /N 5 /Kind /Foo /E () >> BDC 10 0 5 5 re f EMC
/Out << /MCID 7 >> BDC /In << /MCID 8 >> BDC 20 0 5 5 re f EMC EMC
30 0 5 5 re f
/Fm Do
PDF, ['Fm' => ['/Fig << /MCID 12 /Alt (Cat) >> BDC 0 0 5 5 re f EMC', '']]))->page(0);

foreach ($page->objects() as $o) {
    echo json_encode([$o->markedContentId(), array_map(fn($m) => $m->name(), $o->marks())]), "\n";
}

$m = $page->object(1)->marks()[0];
var_dump(bin2hex($m->params()['ActualText']));
foreach (['ActualText', 'Raw', 'E', 'N', 'Kind', 'Nope', ''] as $key) {
    $blob = $m->blobParam($key);
    echo $key, ': ', $blob === null ? 'null' : '"' . bin2hex($blob) . '"', "\n";
}
expect_throws('NUL key', ValueError::class, fn() => $m->blobParam("a\0b"), 'must not contain any null bytes');

$inner = $page->object(4)->object(0);
echo json_encode([$inner->markedContentId(), $inner->marks()[0]->name(), $inner->marks()[0]->params()]), "\n";
echo $inner->marks()[0]->blobParam('Alt'), "\n";
?>
--EXPECT--
[null,["Artifact"]]
[3,["Span"]]
[7,["Out","In"]]
[null,[]]
[null,[]]
string(4) "041f"
ActualText: "feff041f"
Raw: "00ff80"
E: ""
N: null
Kind: null
Nope: null
: null
NUL key: ok
[12,"Fig",{"Alt":"Cat","MCID":12}]
Cat
