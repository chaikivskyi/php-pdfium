--TEST--
Documents, pages, iterators, bitmaps, attachments, annotations, form fields, page XObjects and page images compare equal only to themselves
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
$imgDoc = Pdfium\Document::fromString(noise_pdf(4));
$im = $imgDoc->page(0)->images()[0];
$px = Pdfium\PageXObject::fromPage($a, $b, 0);
$a->addAttachment('one.txt', '1');
$att = $a->attachment(0);
$pairs = [
    [$a, $b], [$a, Pdfium\Document::fromFile($f . 'tiny.pdf')], [$pa, $b->page(2)], [$a->pages(), $b->pages()],
    [$ia, $b->page(0)->render(dpi: 10)], [$pa->textPage(), $pa->textPage()], [$an, $annotated->annotation(0)],
    [$fa[0], $fa[1]], [$im, $imgDoc->page(0)->images()[0]],
    [$px, Pdfium\PageXObject::fromPage($a, $b, 0)], [$att, $a->attachment(0)],
];
foreach ($pairs as [$x, $y]) {
    var_dump($x == $y);
}
var_dump(in_array($b, [$a]), $a == $a, $pa == $pa, $ia == $ia, $an == $an, $im == $im, $px == $px, $att == $att, in_array($a, [$b, $a], true));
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
bool(true)
