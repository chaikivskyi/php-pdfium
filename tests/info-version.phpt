--TEST--
Document::version() reads a catalog /Version name of one digit, a dot and one digit, else the header; 0 without a version; null for documents not read from bytes
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$v = fn (string $pdf) => Pdfium\Document::fromString($pdf)->version();
var_dump($v(nav_pdf()), $v(str_replace('%PDF-1.7', '%PDF-1.4', nav_pdf())), $v(str_replace('%PDF-1.7', '%PDF-2.0', nav_pdf())));
var_dump($v(str_replace('%PDF-1.7', '%PDF-1.4', nav_pdf('/Version /2.0'))), $v(str_replace('%PDF-1.7', '%PDF-2.0', nav_pdf('/Version /1.4'))));
var_dump($v(nav_pdf('/Version /2')), $v(nav_pdf('/Version /1.45')), $v(str_replace('%PDF-1.7', '%PDF-x.y', nav_pdf())));
var_dump(Pdfium\Document::fromFile(__DIR__ . '/fixtures/text-3pages.pdf', lazy: true)->version());
$doc = Pdfium\Document::fromString(nav_pdf());
var_dump(Pdfium\Document::create()->version(), $doc->extractPages([0])->version(), Pdfium\Document::merge([$doc])->version(), $doc->nUp(612, 792, 2, 1)->version());
?>
--EXPECT--
int(17)
int(14)
int(20)
int(20)
int(14)
int(17)
int(17)
int(0)
int(17)
NULL
NULL
NULL
NULL
