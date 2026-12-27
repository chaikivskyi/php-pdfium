--TEST--
namedDestinations() and namedDestination() throw MemoryException, not a fatal error, when the names would not fit under memory_limit
--EXTENSIONS--
pdfium
--INI--
memory_limit=128M
--FILE--
<?php
require __DIR__ . '/pdf.inc';
function dests_doc(string $names): Pdfium\Document
{
    return Pdfium\Document::fromString(nav_pdf("/Names << /Dests << /Names [$names] >> >>"));
}

$doc = dests_doc('(' . str_repeat('A', 12 << 20) . ') [3 0 R /Fit]');
expect_oom('long name, list', fn() => $doc->namedDestinations(), 'reading the named destinations');
expect_oom('long name, scan', fn() => $doc->namedDestination('é'), 'reading the named destinations');

$names = '';
for ($i = 0; $i < 20000; $i++) {
    $names .= sprintf('(n%05d) [3 0 R /Fit] ', $i);
}
$doc = dests_doc($names);
unset($names);
expect_oom('many names', fn() => $doc->namedDestinations(), 'reading the named destinations');
echo count($doc->namedDestinations()), "\n";
?>
--EXPECT--
long name, list: MemoryException
long name, scan: MemoryException
many names: MemoryException
20000
