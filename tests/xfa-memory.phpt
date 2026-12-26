--TEST--
Document::xfaPackets() throws MemoryException, not a fatal error, when packets would not fit under memory_limit, returns packets that together fit, and returns an empty list for a non-XFA document however little memory is left
--EXTENSIONS--
pdfium
--INI--
memory_limit=64M
--FILE--
<?php
require __DIR__ . '/pdf.inc';

ini_set('memory_limit', '256M');
$doc = Pdfium\Document::fromString(xfa_pdf('[(small) 4 0 R (big) 5 0 R]', [
    stream_obj('<ok/>'),
    stream_obj(str_repeat('A', 24 << 20)),
]));
ini_set('memory_limit', '64M');
try {
    $doc->xfaPackets();
} catch (Pdfium\MemoryException $e) {
    echo $e->getMessage(), "\n";
}
unset($doc);

$small = Pdfium\Document::fromString(xfa_pdf('[(a) 4 0 R]', [stream_obj('<ok/>')]));
var_dump($small->xfaPackets()[0]->content);
unset($small);

ini_set('memory_limit', '256M');
$entries = '';
$streams = [];
for ($i = 0; $i < 12; $i++) {
    $entries .= sprintf('(p%02d) %d 0 R ', $i, 4 + $i);
    $streams[] = stream_obj(str_repeat('B', 1 << 20));
}
$many = Pdfium\Document::fromString(xfa_pdf("[$entries]", $streams));
unset($entries, $streams);
ini_set('memory_limit', '64M');
$list = $many->xfaPackets();
var_dump(count($list), strlen($list[11]->content));
unset($list, $many);

$none = Pdfium\Document::fromFile(__DIR__ . '/fixtures/tiny.pdf');
ini_set('memory_limit', (string) (memory_get_usage(true) + (1 << 20)));
var_dump($none->xfaPackets());
?>
--EXPECTF--
Allowed memory size of %d bytes exhausted reading the document's XFA packets (tried to allocate %d bytes)
string(5) "<ok/>"
int(12)
int(1048576)
array(0) {
}
