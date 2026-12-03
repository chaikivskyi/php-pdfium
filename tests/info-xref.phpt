--TEST--
hasValidCrossReferenceTable() is false when PDFium had to rebuild the cross-reference table, and for documents not read from bytes
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$pdf = nav_pdf();
$broken = preg_replace('/startxref\n\d+/', "startxref\n9", $pdf);
$doc = Pdfium\Document::fromString($broken);
var_dump(Pdfium\Document::fromString($pdf)->hasValidCrossReferenceTable(), $doc->hasValidCrossReferenceTable(), $doc->pageCount());
$src = Pdfium\Document::fromString($pdf);
var_dump(Pdfium\Document::create()->hasValidCrossReferenceTable(), $src->extractPages([0])->hasValidCrossReferenceTable(), Pdfium\Document::merge([$src])->hasValidCrossReferenceTable(), $src->nUp(612, 792, 2, 1)->hasValidCrossReferenceTable());
?>
--EXPECT--
bool(true)
bool(false)
int(3)
bool(false)
bool(false)
bool(false)
bool(false)
