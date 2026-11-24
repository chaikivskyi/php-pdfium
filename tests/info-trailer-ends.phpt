--TEST--
trailerEnds() lists one offset per trailer, counted from the %PDF- header; an incremental save adds one; empty for documents not read from bytes; a linearized file lists its first-page trailer, also once a byte added at its end makes isLinearized() false; the walk stops at PDFium's own xref stream update, which lacks endobj; FormatException once a lazy file cannot be read
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$pdf = nav_pdf();
$ends = Pdfium\Document::fromString($pdf)->trailerEnds();
var_dump(count($ends), $ends[0] > strrpos($pdf, 'trailer') && $ends[0] <= strlen($pdf));
var_dump(Pdfium\Document::fromString(str_repeat('x', 100) . "\n" . $pdf)->trailerEnds() === $ends);
$doc = Pdfium\Document::fromString($pdf);
$doc->setLanguage('en');
$saved = $doc->toString(incremental: true);
$again = Pdfium\Document::fromString($saved)->trailerEnds();
var_dump(count($again), $again[0] === $ends[0], $again[1] > $again[0] && $again[1] <= strlen($saved));
$many = $saved;
for ($i = 0; $i < 18; $i++) {
    $step = Pdfium\Document::fromString($many);
    $step->setLanguage("l$i");
    $many = $step->toString(incremental: true);
}
$all = Pdfium\Document::fromString($many)->trailerEnds();
var_dump(count($all), array_slice($all, 0, 2) === $again, $all === array_values(array_unique($all)) && end($all) <= strlen($many));
$f = __DIR__ . '/fixtures/';
$lin = file_get_contents($f . 'linearized.pdf');
$linEnds = Pdfium\Document::fromString($lin)->trailerEnds();
var_dump(count($linEnds), end($linEnds) === strlen($lin));
$linPadded = Pdfium\Document::fromString($lin . "\n");
var_dump($linPadded->isLinearized(), $linPadded->trailerEnds() === $linEnds);
$xs = file_get_contents($f . 'xref-stream.pdf');
var_dump(Pdfium\Document::fromString($xs)->trailerEnds() === [strlen($xs)]);
$xd = Pdfium\Document::fromString($xs);
$xd->setLanguage('en');
$xinc = $xd->toString(incremental: true);
var_dump(Pdfium\Document::fromString($xinc)->trailerEnds() === [strlen($xs)]);
$xfixed = preg_replace('/endstream(\r?\n)startxref(?!.*startxref)/s', 'endstream$1endobj$1startxref', $xinc);
var_dump(Pdfium\Document::fromString($xfixed)->trailerEnds() === [strlen($xs), strlen($xfixed)]);
$tmp = sys_get_temp_dir() . '/pdfium-trailer-ends-' . getmypid() . '.pdf';
file_put_contents($tmp, $saved);
$lazy = Pdfium\Document::fromFile($tmp, lazy: true);
var_dump(count($lazy->trailerEnds()));
$fh = fopen($tmp, 'r+');
ftruncate($fh, 0);
fclose($fh);
try { $lazy->trailerEnds(); } catch (Pdfium\FormatException $e) { echo get_class($e), "\n"; }
unset($lazy);
unlink($tmp);
var_dump(Pdfium\Document::create()->trailerEnds(), $doc->extractPages([0])->trailerEnds(), Pdfium\Document::merge([$doc])->trailerEnds(), $doc->nUp(612, 792, 2, 1)->trailerEnds());
?>
--EXPECT--
int(1)
bool(true)
bool(true)
int(2)
bool(true)
bool(true)
int(20)
bool(true)
bool(true)
int(2)
bool(true)
bool(false)
bool(true)
bool(true)
bool(true)
bool(true)
int(2)
Pdfium\FormatException
array(0) {
}
array(0) {
}
array(0) {
}
array(0) {
}
