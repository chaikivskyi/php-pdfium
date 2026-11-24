--TEST--
Page::hasTransparency() is true for blend modes PDFium needs a background alpha for, not for opacity alone; a stale page throws
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$t = fn (string $res) => Pdfium\Document::fromString(page_pdf(100, 100, $res === '' ? '0 0 10 10 re f' : '/G gs 0 0 10 10 re f', $res))->page(0)->hasTransparency();
var_dump($t(''));
foreach (['Difference', 'Screen', 'Multiply', 'Normal'] as $mode) {
    echo $mode, ' ';
    var_dump($t("/ExtGState << /G << /BM /$mode >> >>"));
}
foreach (['/ca 0.5', '/CA 0.5'] as $alpha) {
    echo $alpha, ' ';
    var_dump($t("/ExtGState << /G << $alpha >> >>"));
}
$doc = Pdfium\Document::fromString(nav_pdf());
$p = $doc->page(2);
$doc->deletePage(2);
try { $p->hasTransparency(); } catch (Pdfium\PdfiumException $e) { echo get_class($e), "\n"; }
?>
--EXPECT--
bool(false)
Difference bool(true)
Screen bool(true)
Multiply bool(false)
Normal bool(false)
/ca 0.5 bool(false)
/CA 0.5 bool(false)
Pdfium\PdfiumException
