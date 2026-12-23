--TEST--
Documents, pages, iterators, bitmaps, annotations, form fields and page objects compare equal only to themselves
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$f = __DIR__ . '/fixtures/';
$a = Pdfium\Document::fromFile($f . 'tiny.pdf');
$b = Pdfium\Document::fromFile($f . 'text-3pages.pdf');
$pa = $a->page(0);
$ia = $pa->render(dpi: 10);
$annotated = Pdfium\Document::fromString(annot_pdf())->page(0);
$an = $annotated->annotation(0);
require __DIR__ . '/form.inc';
$fa = Pdfium\Document::fromString(standard_form())->page(0)->formFields();
$objectsPage = Pdfium\Document::fromString(objects_pdf('0 0 5 5 re f'))->page(0);
$po = $objectsPage->object(0);
$textPage = Pdfium\Document::fromString(objects_pdf('BT /F1 12 Tf 10 10 Td (A) Tj ET BT /F1 12 Tf 10 30 Td (B) Tj ET'))->page(0);
$textObj = $textPage->object(0);
$font = $textObj->font();
$otherFont = $textPage->object(1)->font();
$pairs = [
    [$a, $b], [$a, Pdfium\Document::fromFile($f . 'tiny.pdf')], [$pa, $b->page(2)], [$a->pages(), $b->pages()],
    [$ia, $b->page(0)->render(dpi: 10)], [$pa->textPage(), $pa->textPage()], [$an, $annotated->annotation(0)],
    [$fa[0], $fa[1]], [$po, $objectsPage->object(0)], [$font, $otherFont], [$textObj->font(), $textObj->font()],
];
foreach ($pairs as [$x, $y]) {
    var_dump($x == $y);
}
var_dump(in_array($b, [$a]), $a == $a, $pa == $pa, $ia == $ia, $an == $an, $po == $po, $font == $font, in_array($a, [$b, $a], true));
?>
--EXPECT--
bool(false)
bool(false)
bool(false)
bool(false)
bool(false)
bool(false)
bool(false)
bool(false)
bool(false)
bool(false)
bool(false)
bool(false)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
