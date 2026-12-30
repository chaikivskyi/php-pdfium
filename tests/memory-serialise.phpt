--TEST--
toString() throws MemoryException, not a fatal error, when the output would pass memory_limit, and save() writes the file
--EXTENSIONS--
pdfium
--INI--
memory_limit=32M
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$doc = Pdfium\Document::fromString(noise_pdf(600));
$path = sys_get_temp_dir() . '/pdfium-memory-serialise-' . getmypid() . '.pdf';
$big = Pdfium\Document::merge(array_fill(0, 40, $doc));
foreach ([fn() => $big->toString(), fn() => $big->save($path)] as $fn) {
    try { $fn(); echo "serialised\n"; } catch (Pdfium\MemoryException $e) { echo get_class($e), "\n"; }
}
var_dump(file_exists($path), strlen($doc->toString()) > 3 * 600 * 600);
unlink($path);
ini_set('memory_limit', (string) (memory_get_usage(true) + (1 << 20)));
try { $doc->toString(); } catch (Pdfium\MemoryException $e) { echo get_class($e), "\n"; }
$doc->save($path);
ini_set('memory_limit', '32M');
var_dump(Pdfium\Document::fromFile($path)->pageCount(), filesize($path) > 3 * 600 * 600);
?>
--CLEAN--
<?php
array_map('unlink', glob(sys_get_temp_dir() . '/pdfium-memory-serialise-*.pdf'));
?>
--EXPECT--
Pdfium\MemoryException
serialised
bool(true)
bool(true)
Pdfium\MemoryException
int(1)
bool(true)
