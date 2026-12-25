--TEST--
Removing many content marks while the script holds them does not take time quadratic in their number
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\PdfiumException;

$slow = getenv('USE_ZEND_ALLOC') === '0';
define('COUNT', $slow ? 1000 : 20000);

function remove_all(string $label, array $objects, array $marks, ?callable $after = null): void
{
    global $slow;
    $start = hrtime(true);
    foreach ($objects as $i => $object) {
        $object->removeMark($marks[$i]);
        if ($after) {
            $after($object);
        }
    }
    $seconds = (hrtime(true) - $start) / 1e9;
    $gone = 0;
    foreach ($marks as $mark) {
        try {
            $mark->name();
        } catch (PdfiumException) {
            $gone++;
        }
    }
    echo "$label: ", $slow || $seconds < 2.5 ? 'fast' : "slow: $seconds s", ', ',
        $gone === count($marks) ? 'all gone' : "only $gone gone", "\n";
}

$paths = str_repeat('0 0 5 5 re f ', COUNT);
$nested = '/Out BMC ' . str_repeat('/In BMC 0 0 5 5 re f EMC ', COUNT) . 'EMC';

$objects = page_objects($paths . $paths);
remove_all('own marks', $objects, array_map(fn($o) => $o->addMark('A'), $objects));

$cases = [
    'shared mark' => null,
    'shared mark, new ones added' => fn($o, $mark) => $o->addMark('B'),
    'shared mark, put back' => fn($o, $mark) => $o->addExistingMark($mark),
    'shared mark, put back and listed' => function ($o, $mark) use (&$listed) {
        $o->addExistingMark($mark);
        $listed[] = $o->marks()[0];
    },
];
foreach ($cases as $label => $after) {
    $objects = page_objects($paths);
    $listed = [];
    $mark = array_pop($objects)->addMark('A');
    foreach ($objects as $object) {
        $object->addExistingMark($mark);
    }
    remove_all($label, $objects, array_map(fn($o) => $o->marks()[0], $objects), $after ? fn($o) => $after($o, $mark) : null);
}

$objects = page_objects($nested);
remove_all('shared outer mark', $objects, array_map(fn($o) => $o->marks()[0], $objects));
?>
--EXPECT--
own marks: fast, all gone
shared mark: fast, all gone
shared mark, new ones added: fast, all gone
shared mark, put back: fast, all gone
shared mark, put back and listed: fast, all gone
shared outer mark: fast, all gone
