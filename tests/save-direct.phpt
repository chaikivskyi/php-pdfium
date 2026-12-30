--TEST--
save() over an existing file writes straight into the replacement file, without PHP's temporary directory
--EXTENSIONS--
pdfium
--INI--
sys_temp_dir=/nonexistent-pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$dir = '/tmp/pdfium-direct-' . getmypid();
mkdir($dir);
$noise = noise_pdf(1000);
var_dump(strlen($noise) > 5 << 19);
$reason = function (Pdfium\Document $doc, string $path) use ($dir): void {
    try { $doc->save($path); echo "saved\n"; } catch (Pdfium\PdfiumException $e) {
        echo get_class($e), ': ', str_replace($dir, 'DIR', $e->getPrevious()?->getMessage() ?? $e->getMessage()), "\n";
    }
};

file_put_contents("$dir/a.pdf", 'old bytes');
chmod("$dir/a.pdf", 0640);
$reason(Pdfium\Document::fromString($noise), "$dir/a.pdf");
clearstatcache();
printf("%o\n", fileperms("$dir/a.pdf") & 07777);
$saved = Pdfium\Document::fromFile("$dir/a.pdf");
var_dump($saved->pageCount(), $saved->page(0)->render(dpi: 10)->width() > 0);
echo implode(' ', array_diff(scandir($dir), ['.', '..'])), "\n";

file_put_contents("$dir/src.pdf", $noise);
$lazy = Pdfium\Document::fromFile("$dir/src.pdf", lazy: true);
link("$dir/src.pdf", "$dir/link.pdf");
$reason($lazy, "$dir/src.pdf");
var_dump(file_get_contents("$dir/src.pdf") === $noise);
unlink("$dir/link.pdf");

$fh = fopen("$dir/src.pdf", 'r+');
ftruncate($fh, strlen($noise) - 1000);
fclose($fh);
file_put_contents("$dir/a.pdf", 'old bytes');
$reason($lazy, "$dir/a.pdf");
var_dump(file_get_contents("$dir/a.pdf") === 'old bytes');
echo implode(' ', array_diff(scandir($dir), ['.', '..'])), "\n";
?>
--CLEAN--
<?php
foreach (glob('/tmp/pdfium-direct-*', GLOB_ONLYDIR) as $dir) {
    array_map('unlink', array_merge(glob("$dir/*"), glob("$dir/.pdfium-*")));
    rmdir($dir);
}
?>
--EXPECT--
bool(true)
saved
640
int(1)
bool(true)
a.pdf
Pdfium\FileException: Pdfium\Document::save(DIR/src.pdf): A lazily opened document reads from this file, and it can only be overwritten in place
bool(true)
Pdfium\FormatException: The document's file could not be read in full: a read failed, or the file changed or was truncated after the document was opened
bool(true)
a.pdf src.pdf
