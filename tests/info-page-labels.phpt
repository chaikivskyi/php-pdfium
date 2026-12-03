--TEST--
pageLabel() returns each page's label as UTF-8, cut at U+0000, empty for a range without /P and /S, the page number for a page no range covers, null without /PageLabels; a bad index throws like page()
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$doc = Pdfium\Document::fromString(nav_pdf('/PageLabels << /Nums [0 << /S /r >> 2 << /S /D /P (A-) /St 5 >>] >>'));
var_dump($doc->pageLabel(0), $doc->pageLabel(1), $doc->pageLabel(2));
var_dump(Pdfium\Document::fromString(nav_pdf('/PageLabels << /Nums [0 << /P <FEFF00C4> >>] >>'))->pageLabel(1));
var_dump(Pdfium\Document::fromString(nav_pdf('/PageLabels << /Nums [0 << >>] >>'))->pageLabel(0));
$gap = Pdfium\Document::fromString(nav_pdf('/PageLabels << /Nums [1 << /S /r >>] >>'));
var_dump($gap->pageLabel(0), $gap->pageLabel(1), Pdfium\Document::fromString(nav_pdf('/PageLabels << /Nums [] >>'))->pageLabel(2));
$nul = Pdfium\Document::fromString(nav_pdf('/PageLabels << /Nums [0 << /P <FEFF00410000> >> 1 << /P <FEFF00000041> >>] >>'));
var_dump($nul->pageLabel(0), $nul->pageLabel(1));
$created = Pdfium\Document::create();
$created->addPage(100, 100);
var_dump(Pdfium\Document::fromString(nav_pdf())->pageLabel(0), $created->pageLabel(0));
foreach ([fn () => $doc->pageLabel(3), fn () => $doc->pageLabel(-1), fn () => Pdfium\Document::fromFile(__DIR__ . '/fixtures/empty.pdf')->pageLabel(0)] as $f) {
    try { $f(); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }
}
?>
--EXPECT--
string(1) "i"
string(2) "ii"
string(3) "A-5"
string(2) "Ä"
string(0) ""
string(1) "1"
string(1) "i"
string(1) "3"
string(1) "A"
string(0) ""
NULL
NULL
Pdfium\Document::pageLabel(): Argument #1 ($index) must be between 0 and 2
Pdfium\Document::pageLabel(): Argument #1 ($index) must be between 0 and 2
Pdfium\Document::pageLabel(): Argument #1 ($index) must be a page index, but the document has no pages
