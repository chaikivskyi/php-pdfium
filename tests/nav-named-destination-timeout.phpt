--TEST--
namedDestination() stops soon after max_execution_time runs out while searching tens of thousands of entries that are not destinations
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (getenv('USE_ZEND_ALLOC') === '0') die('skip timing differs without the Zend allocator'); ?>
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$names = '';
for ($i = 0; $i < 40000; $i++) {
    $names .= sprintf('/n%05d 7 ', $i);
}
$doc = Pdfium\Document::fromString(nav_pdf("/Dests << $names >>"));
$start = hrtime(true);
register_shutdown_function(function () use ($start) {
    echo (hrtime(true) - $start) / 1e9 < 6 ? "stopped early\n" : "ran to the end\n";
});
set_time_limit(1);
$doc->namedDestination('é');
echo "not reached\n";
?>
--EXPECTF--
Fatal error: Maximum execution time of 1 second exceeded in %s on line %d
stopped early
