--TEST--
ContentMark::name(), params() and blobParam() throw MemoryException when the result would not fit under memory_limit, and work again once it does
--EXTENSIONS--
pdfium
--INI--
memory_limit=256M
--FILE--
<?php
require __DIR__ . '/pdf.inc';

$keys = implode(' ', array_map(fn($i) => "/k$i 1", range(0, 99999)));
$pdf = page_pdf(
    612,
    792,
    '/P /MC0 BDC 0 0 5 5 re f EMC /P /MC1 BDC 0 0 5 5 re f EMC /P /MC2 BDC 0 0 5 5 re f EMC',
    '/Properties << /MC0 6 0 R /MC1 7 0 R /MC2 8 0 R >>',
    ['<< /S (' . str_repeat('a', 6 << 20) . ') >>', "<< $keys >>", '<< /A (' . str_repeat('a', 5 << 19) . ") $keys >>"],
);
$doc = Pdfium\Document::fromString($pdf);
unset($pdf, $keys);
[$string, $many, $both] = $doc->page(0)->objects();
$long = $string->marks()[0];
$wide = $many->marks()[0];
$mixed = $both->marks()[0];
$named = $many->addMark(str_repeat('n', 6 << 20));

expect_oom('long string', fn() => $long->params(), "reading the content mark's parameters");
expect_oom('blob', fn() => $long->blobParam('S'), "reading the content mark's blob");
expect_oom('many keys', fn() => $wide->params(), "reading the content mark's parameters");
expect_oom('string before many keys', fn() => $mixed->params(), "reading the content mark's parameters");
expect_oom('long name', fn() => $named->name(), "reading the content mark's name");
echo strlen($long->params()['S']), ' ', strlen($long->blobParam('S')), ' ',
    strlen($named->name()), "\n";
?>
--EXPECT--
long string: MemoryException
blob: MemoryException
many keys: MemoryException
string before many keys: MemoryException
long name: MemoryException
6291456 6291456 6291456
