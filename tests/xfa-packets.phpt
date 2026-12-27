--TEST--
Document::xfaPackets() returns decoded XFA packet streams in order, preserves raw name bytes, duplicates and empty streams, skips malformed entries, leaves the document unchanged, returns an empty name for single-stream /XFA, and XfaPacket serializes independently of the document
--EXTENSIONS--
pdfium
--INI--
pcre.jit=0
--FILE--
<?php
require __DIR__ . '/form.inc';

var_dump(Pdfium\Document::fromFile(__DIR__ . '/fixtures/tiny.pdf')->xfaPackets());
var_dump(Pdfium\Document::fromString(standard_form())->xfaPackets());

$template = '<template/>';
$datasets = '<xfa:datasets><xfa:data><name>Alice</name></xfa:data></xfa:datasets>';
$dup = '<xfa:datasets><xfa:data><name>Bob</name></xfa:data></xfa:datasets>';
$cafe = '<a/>';
$binary = "a\0b\0";

$doc = Pdfium\Document::fromString(xfa_pdf(
    '[(template) 4 0 R (datasets) 5 0 R (datasets) 6 0 R (empty) 7 0 R (café) 8 0 R (bin) 9 0 R]',
    [
        stream_obj($template),
        stream_obj($datasets),
        stream_obj($dup),
        stream_obj(''),
        stream_obj($cafe),
        stream_obj($binary),
    ],
));
$packets = $doc->xfaPackets();
unset($doc);

var_dump(count($packets));
foreach ($packets as $i => $p) {
    echo "$i: name=", json_encode($p->name), ' content=', json_encode($p->content), "\n";
}
var_dump(strlen($packets[5]->content), $packets[5]->content === $binary);
$copy = unserialize(serialize($packets[1]));
var_dump($copy instanceof Pdfium\XfaPacket, $copy->name === 'datasets', $copy->content === $datasets);

$xdp = '<xdp:xdp><template/></xdp:xdp>';
$single = Pdfium\Document::fromString(xfa_pdf('4 0 R', [stream_obj($xdp)]));
$sp = $single->xfaPackets();
var_dump(count($sp), $sp[0]->name, $sp[0]->content);

$deflated = gzcompress('<compressed/>');
$flateObj = '<< /Length ' . strlen($deflated) . " /Filter /FlateDecode >>\nstream\n$deflated\nendstream";
$rawNamePdf = xfa_pdf(
    "[(pdfdoc-caf\xE9) 4 0 R (flate) 5 0 R]",
    [stream_obj('<raw/>'), $flateObj],
);
$withoutId = fn(string $pdf) => preg_replace('/\/ID\s*\[[^\]]*\]/', '', $pdf);
$rawDoc = Pdfium\Document::fromString($rawNamePdf);
$otherDoc = Pdfium\Document::fromString($rawNamePdf);
$rp = $rawDoc->xfaPackets();
echo 'raw name hex: ', bin2hex($rp[0]->name), "\n";
echo 'flate: ', $rp[1]->name, '=', $rp[1]->content, "\n";
echo 'unchanged: ', var_export($withoutId($rawDoc->toString()) === $withoutId($otherDoc->toString()), true), "\n";

foreach ([
    'odd' => '[(a) 4 0 R (dangling)]',
    'broken_ref' => '[(a) 4 0 R (bad) 99 0 R (c) 5 0 R]',
    'non_string_name' => '[123 4 0 R (ok) 5 0 R]',
] as $label => $xfa) {
    $d = Pdfium\Document::fromString(xfa_pdf($xfa, [stream_obj('<1/>'), stream_obj('<2/>')]));
    $ps = $d->xfaPackets();
    echo "$label: ", json_encode(array_map(fn($p) => [$p->name, $p->content], $ps)), "\n";
}
?>
--EXPECT--
array(0) {
}
array(0) {
}
int(6)
0: name="template" content="<template\/>"
1: name="datasets" content="<xfa:datasets><xfa:data><name>Alice<\/name><\/xfa:data><\/xfa:datasets>"
2: name="datasets" content="<xfa:datasets><xfa:data><name>Bob<\/name><\/xfa:data><\/xfa:datasets>"
3: name="empty" content=""
4: name="caf\u00e9" content="<a\/>"
5: name="bin" content="a\u0000b\u0000"
int(4)
bool(true)
bool(true)
bool(true)
bool(true)
int(1)
string(0) ""
string(30) "<xdp:xdp><template/></xdp:xdp>"
raw name hex: 706466646f632d636166e9
flate: flate=<compressed/>
unchanged: true
odd: [["a","<1\/>"]]
broken_ref: [["a","<1\/>"],["c","<2\/>"]]
non_string_name: [["ok","<2\/>"]]
