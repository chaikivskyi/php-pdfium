--TEST--
A thread that uses PDFium in a tight loop hands it over to a waiting thread instead of taking it straight back
--EXTENSIONS--
pdfium
--SKIPIF--
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--FILE--
<?php
require __DIR__ . '/pdf.inc';

$stop = sys_get_temp_dir() . '/pdfium-lock-order-' . getmypid();
$runtime = new parallel\Runtime(__DIR__ . '/pdf.inc');
$future = $runtime->run(static function (string $stop): int {
    // signatures() finds nothing here, so nearly all of the loop's time is spent inside PDFium.
    $doc = Pdfium\Document::fromString(sig_pdf(str_repeat('<< /FT /Tx >> ', 2000)));
    touch("$stop.started");
    $calls = 0;
    for ($end = microtime(true) + 20; !file_exists($stop) && microtime(true) < $end;) {
        for ($i = 0; $i < 20; $i++, $calls++) {
            $doc->signatures();
        }
    }
    return $calls;
}, [$stop]);
for ($end = microtime(true) + 10; !file_exists("$stop.started") && microtime(true) < $end; usleep(1000));

$doc = Pdfium\Document::fromFile(__DIR__ . '/fixtures/a4.pdf');
$waits = 100;
for ($i = 0; $i < $waits; $i++) {
    usleep(50);
    $doc->pageCount();
}
touch($stop);
$calls = $future->value();
unlink($stop);
unlink("$stop.started");
$perWait = $calls / $waits;
echo 'calls of the loop per wait: ', $perWait < 12 ? 'few' : $perWait, "\n";
?>
--EXPECT--
calls of the loop per wait: few
