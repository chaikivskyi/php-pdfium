--TEST--
isLinearized() checks the bytes the document was opened from; false for a small plain file, null for documents not read from bytes, and FormatException once a lazy file cannot be read
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$f = __DIR__ . '/fixtures/';
foreach (['linearized.pdf', 'text-3pages.pdf'] as $name) {
    var_dump(Pdfium\Document::fromFile($f . $name)->isLinearized(), Pdfium\Document::fromFile($f . $name, lazy: true)->isLinearized(), Pdfium\Document::fromString(file_get_contents($f . $name))->isLinearized());
}
var_dump(Pdfium\Document::fromString(nav_pdf())->isLinearized(), Pdfium\Document::create()->isLinearized());
$doc = Pdfium\Document::fromFile($f . 'linearized.pdf');
$doc->deletePage(0);
var_dump($doc->isLinearized(), $doc->extractPages([0])->isLinearized());
$tmp = sys_get_temp_dir() . '/pdfium-linearized-' . getmypid() . '.pdf';
copy($f . 'linearized.pdf', $tmp);
$lazy = Pdfium\Document::fromFile($tmp, lazy: true);
$fh = fopen($tmp, 'r+');
ftruncate($fh, 0);
fclose($fh);
try { $lazy->isLinearized(); } catch (Pdfium\FormatException $e) { echo get_class($e), "\n"; }
unset($lazy);
unlink($tmp);
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(false)
bool(false)
bool(false)
bool(false)
NULL
bool(true)
NULL
Pdfium\FormatException
