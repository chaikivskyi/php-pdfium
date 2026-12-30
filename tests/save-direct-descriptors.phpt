--TEST--
Saving over an existing file leaves no file open, whether it succeeds or fails
--EXTENSIONS--
pdfium
--INI--
sys_temp_dir=/nonexistent-pdfium
--SKIPIF--
<?php if (!is_dir('/proc/self/fd')) die('skip needs /proc'); ?>
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/streams.inc';
$dir = '/tmp/pdfium-descriptors-' . getmypid();
mkdir($dir);
$noise = noise_pdf(1000);
$doc = Pdfium\Document::fromString($noise);
file_put_contents("$dir/src.pdf", $noise);
$lazy = Pdfium\Document::fromFile("$dir/src.pdf", lazy: true);
$fh = fopen("$dir/src.pdf", 'r+');
ftruncate($fh, strlen($noise) - 1000);
fclose($fh);
file_put_contents("$dir/a.pdf", 'old bytes');

$before = open_descriptors();
$results = [];
for ($i = 0; $i < 20; $i++) {
    foreach ([$doc, $lazy] as $source) {
        try { $source->save("$dir/a.pdf"); $result = 'saved'; } catch (Pdfium\PdfiumException $e) { $result = get_class($e); }
        $results[$result] = ($results[$result] ?? 0) + 1;
    }
}
print_r($results);
var_dump(open_descriptors() - $before);
echo implode(' ', array_diff(scandir($dir), ['.', '..'])), "\n";
?>
--CLEAN--
<?php
foreach (glob('/tmp/pdfium-descriptors-*', GLOB_ONLYDIR) as $dir) {
    array_map('unlink', array_merge(glob("$dir/*"), glob("$dir/.pdfium-*")));
    rmdir($dir);
}
?>
--EXPECT--
Array
(
    [saved] => 20
    [Pdfium\FormatException] => 20
)
int(0)
a.pdf src.pdf
