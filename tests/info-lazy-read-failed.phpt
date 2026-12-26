--TEST--
trailerEnds() and isLinearized() throw only for their own failed reads, not an earlier one; a failed read in isLinearized() leaves the document savable, one in trailerEnds() does not
--EXTENSIONS--
pdfium
--FILE--
<?php
$dir = sys_get_temp_dir() . '/pdfium-lazy-read-failed-' . getmypid();
mkdir($dir);
$src = "$dir/src.pdf";
$bytes = file_get_contents(__DIR__ . '/fixtures/linearized.pdf');
$cut = function (int $size) use ($src) {
    $fh = fopen($src, 'r+');
    ftruncate($fh, $size);
    fclose($fh);
};
$try = function (string $what, callable $fn) {
    try { $r = $fn(); echo "$what: ", var_export(is_array($r) ? count($r) : $r, true), "\n"; }
    catch (Pdfium\PdfiumException $e) { echo "$what: ", get_class($e), "\n"; }
};

// An earlier failed page load no longer makes the queries throw once the file reads again.
file_put_contents($src, $bytes);
$doc = Pdfium\Document::fromFile($src, lazy: true);
$n = $doc->pageCount();
$cut(0);
for ($i = 0; $i < $n; $i++) {
    try { $doc->page($i); } catch (Pdfium\FormatException $e) {}
}
file_put_contents($src, $bytes);
$try('trailerEnds after an earlier failure', fn () => $doc->trailerEnds());
$try('isLinearized after an earlier failure', fn () => $doc->isLinearized());
$try('toString still refuses', fn () => $doc->toString());
unset($doc);

// A failed read in isLinearized() does not stop a later save.
file_put_contents($src, $bytes);
$doc = Pdfium\Document::fromFile($src, lazy: true);
$cut(0);
$try('isLinearized on a cut file', fn () => $doc->isLinearized());
file_put_contents($src, $bytes);
$try('toString after isLinearized failed', fn () => strlen($doc->toString()) > 0);
unset($doc);

// A failed read in trailerEnds() does, as it went through the document's own parser.
file_put_contents($src, $bytes);
$doc = Pdfium\Document::fromFile($src, lazy: true);
$cut(0);
$try('trailerEnds on a cut file', fn () => $doc->trailerEnds());
file_put_contents($src, $bytes);
$try('toString after trailerEnds failed', fn () => $doc->toString());
unset($doc);

unlink($src);
rmdir($dir);
?>
--CLEAN--
<?php
foreach (glob(sys_get_temp_dir() . '/pdfium-lazy-read-failed-*', GLOB_ONLYDIR) as $dir) {
    array_map('unlink', glob("$dir/*"));
    rmdir($dir);
}
?>
--EXPECT--
trailerEnds after an earlier failure: 2
isLinearized after an earlier failure: true
toString still refuses: Pdfium\FormatException
isLinearized on a cut file: Pdfium\FormatException
toString after isLinearized failed: true
trailerEnds on a cut file: Pdfium\FormatException
toString after trailerEnds failed: Pdfium\FormatException
