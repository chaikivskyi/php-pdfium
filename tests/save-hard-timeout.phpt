--TEST--
A save over an existing file that PHP's hard timeout ends leaves the old file and nothing else
--EXTENSIONS--
pdfium
--SKIPIF--
<?php
if (PHP_OS_FAMILY !== 'Linux' || PHP_ZTS) die('skip needs the hard timeout signal of NTS PHP on Linux');
$since = [80200 => 80237, 80300 => 80338, 80400 => 80429, 80500 => 80514, 80600 => 80601][intdiv(PHP_VERSION_ID, 100) * 100] ?? 0;
if (PHP_VERSION_ID < $since) die('skip this PHP does not track temporary files');
?>
--FILE--
<?php
require __DIR__ . '/streams.inc';
$dir = sys_get_temp_dir() . '/pdfium-hard-timeout-' . getmypid();
mkdir($dir);
file_put_contents("$dir/a.pdf", 'old bytes');
file_put_contents("$dir/child.php", php_requiring('pdf.inc') . <<<'PHP'

$big = Pdfium\Document::merge(array_fill(0, 30, Pdfium\Document::fromString(noise_pdf(1000))));
set_time_limit(100);
$big->save(__DIR__ . '/a.pdf');
echo "saved\n";
PHP);
$child = proc_open('exec ' . quiet_php_command('-d', 'memory_limit=512M', "$dir/child.php"), [2 => ['file', '/dev/null', 'w']], $pipes);
$siblings = fn () => glob("$dir/.pdfium-*");
while (!$siblings() && proc_get_status($child)['running']) { usleep(1000); }
echo count($siblings()), " file while saving\n";
$sigprof = 27;
do {
    proc_terminate($child, $sigprof);
    usleep(1000);
    $status = proc_get_status($child);
} while ($status['running']);
var_dump($status['exitcode'], file_get_contents("$dir/a.pdf"), count($siblings()));
?>
--CLEAN--
<?php
foreach (glob(sys_get_temp_dir() . '/pdfium-hard-timeout-*', GLOB_ONLYDIR) as $dir) {
    array_map('unlink', array_merge(glob("$dir/*"), glob("$dir/.pdfium-*")));
    rmdir($dir);
}
?>
--EXPECT--
1 file while saving
int(124)
string(9) "old bytes"
int(0)
