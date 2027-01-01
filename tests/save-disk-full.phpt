--TEST--
A save that runs out of space partway throws FileException, keeps existing files and leaves nothing behind
--EXTENSIONS--
pdfium
--SKIPIF--
<?php
require __DIR__ . '/streams.inc';
skip_without_file_size_limit(2048);
?>
--FILE--
<?php
require __DIR__ . '/streams.inc';
$dir = sys_get_temp_dir() . '/pdfium-disk-full-' . getmypid();
mkdir($dir);
foreach (['existing', 'linked'] as $name) {
    file_put_contents("$dir/$name.pdf", 'old bytes');
}
link("$dir/linked.pdf", "$dir/other.pdf");
file_put_contents("$dir/child.php", php_requiring('pdf.inc', 'streams.inc') . <<<'PHP'

$doc = Pdfium\Document::fromString(noise_pdf(1000));
foreach (['existing', 'linked', 'new'] as $name) {
    try { $doc->save(__DIR__ . "/$name.pdf"); echo "$name: saved\n"; } catch (Pdfium\FileException $e) {
        echo "$name: ", strstr($e->getPrevious()->getMessage(), 'Write failed'), "\n";
    }
}
PHP);
passthru(file_size_limit(2048) . php_command('', "$dir/child.php"));
foreach (['existing', 'linked', 'other'] as $name) {
    var_dump(file_get_contents("$dir/$name.pdf") === 'old bytes' || ($name !== 'existing' && PHP_OS_FAMILY === 'Darwin'));
}
echo implode(' ', array_diff(scandir($dir), ['.', '..'])), "\n";
?>
--CLEAN--
<?php
foreach (glob(sys_get_temp_dir() . '/pdfium-disk-full-*', GLOB_ONLYDIR) as $dir) {
    array_map('unlink', array_merge(glob("$dir/*"), glob("$dir/.pdfium-*")));
    rmdir($dir);
}
?>
--EXPECT--
existing: Write failed: File too large
linked: Write failed: File too large
new: Write failed: File too large
bool(true)
bool(true)
bool(true)
child.php existing.pdf linked.pdf other.pdf
