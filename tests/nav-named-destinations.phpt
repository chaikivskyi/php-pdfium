--TEST--
namedDestinations() lists name-tree and old-style destinations, and namedDestination() finds one by name
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$doc = Pdfium\Document::fromString(nav_pdf(
    '/Names << /Dests << /Names [(12) [3 0 R /XYZ 10 20 0] (chap) << /D [3 0 R /Fit] >> (gone) [99 0 R /Fit]] >> >> '
    . '/Dests << /old [3 0 R /Fit] >>'
));
$all = $doc->namedDestinations();
echo implode(',', array_column($all, 'name')), "\n";
var_dump($all[0]->name === '12', $all[2]->destination);
echo get_class($all[1]), ' ', $all[1]->destination->pageIndex, ' ', $all[1]->destination->view, "\n";
var_dump($doc->namedDestination('12')->x);
var_dump($doc->namedDestination('old')->view);
var_dump($doc->namedDestination('nope'), $doc->namedDestination('gone'), $doc->namedDestination(''));
expect_throws('null byte', ValueError::class, fn() => $doc->namedDestination("12\0"), 'must not contain any null bytes');

$wide = Pdfium\Document::fromString(nav_pdf(
    '/Names << /Dests << /Names [<FEFF00E9> [4 0 R /Fit]] >> >> /Dests << /caf#E9 [5 0 R /Fit] >>'
));
var_dump(array_column($wide->namedDestinations(), 'name') === ['é', 'café']);
var_dump($wide->namedDestination('é')->pageIndex, $wide->namedDestination('café')->pageIndex);
var_dump($wide->namedDestination('è'), $wide->namedDestination("\xff"));

$unsorted = Pdfium\Document::fromString(nav_pdf('/Names << /Dests << /Names [(z) [3 0 R /Fit] (a) [4 0 R /Fit] () [5 0 R /Fit] (n) 7 (after) [3 0 R /Fit]] >> >>'));
var_dump(array_column($unsorted->namedDestinations(), 'name') === ['z', 'a', '', 'after']);
var_dump($unsorted->namedDestination('a'), $unsorted->namedDestination(''));

$copy = clone $all[0];
var_dump($copy == $all[0], unserialize(serialize($copy)) == $copy);

$none = Pdfium\Document::fromString(nav_pdf());
var_dump($none->namedDestinations(), $none->namedDestination('a'), $none->namedDestination('é'));

$names = '';
for ($i = 0; $i < 5000; $i++) {
    $names .= sprintf('(n%04d) [3 0 R /Fit] ', $i);
}
$many = Pdfium\Document::fromString(nav_pdf("/Names << /Dests << /Names [$names] >> >>"));
$start = hrtime(true);
$all = $many->namedDestinations();
var_dump((hrtime(true) - $start) / 1e9 < 5, count($all), $all[4999]->name);
?>
--EXPECT--
12,chap,gone,old
bool(true)
NULL
Pdfium\NamedDestination 0 Fit
float(10)
string(3) "Fit"
NULL
NULL
NULL
null byte: ok
bool(true)
int(1)
int(2)
NULL
NULL
bool(true)
NULL
NULL
bool(true)
bool(true)
array(0) {
}
NULL
NULL
bool(true)
int(5000)
string(5) "n4999"
