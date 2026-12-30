--TEST--
Saving to the read end of a pipe fails at once instead of waiting for it
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/streams.inc';

$code = 'try { Pdfium\Document::create()->save("php://stdin"); echo "saved"; }'
    . ' catch (Pdfium\FileException $e) { echo $e->getMessage(); }';
$child = proc_open(php_command('-r ' . escapeshellarg($code)), [['pipe', 'r'], ['pipe', 'w']], $pipes);
$read = [$pipes[1]];
$none = null;
if (stream_select($read, $none, $none, 20)) {
    echo stream_get_contents($pipes[1]), "\n";
} else {
    echo "still waiting\n";
}
fclose($pipes[0]);
proc_terminate($child, 9);
proc_close($child);
?>
--EXPECT--
Cannot write php://stdin
