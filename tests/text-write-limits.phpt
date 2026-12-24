--TEST--
PDFium quirks: a page's existing font replaces a new one with the same name and type when the page is written, also when it is a subset loaded with $cid false, setText() keeps the ActualText of a tagged object, and setPositions() on text with character or word spacing is saved short by it
--EXTENSIONS--
pdfium
--ENV--
ZEND_DONT_UNLOAD_MODULES=1
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\FontType;
use Pdfium\Matrix;
use Pdfium\Page;
use Pdfium\Rect;
use Pdfium\TextObject;

function blank(Page $page): bool
{
    return trim($page->render(72, region: new Rect(0, 90, 300, 130))->pixels(), "\xff") === '';
}

function test_font(Document $doc, bool $cid): Font
{
    return Font::load($doc, font_file(), FontType::TrueType, $cid);
}

echo "-- stamped again after a save\n";
foreach ([false, true] as $subset) {
    foreach ([false, true] as $cid) {
        $doc = Document::create();
        $doc->addPage(300, 300);
        add_text($doc, $doc->page(0), test_font($doc, false), 'AB', 200);
        $doc = reopen($doc, $subset);
        add_text($doc, $doc->page(0), test_font($doc, $cid), 'CDE', 100);
        $live = blank($doc->page(0));
        $saved = reopen($doc)->page(0);
        echo $subset ? 'subset' : 'whole', ', then cid ', json_encode($cid), ': live ', $live ? 'blank' : 'drawn',
            ', saved ', blank($saved) ? 'blank' : 'drawn', ' ', json_encode($saved->text()), "\n";
    }
}

echo "-- Helvetica already on the page\n";
$doc = Document::fromString(objects_pdf('BT /F1 20 Tf 20 200 Td (Old) Tj ET'));
$standard = add_text($doc, $doc->page(0), Font::standard($doc, 'Helvetica'), 'Résumé', 100);
echo $standard->text(), ' ', reopen($doc)->page(0)->object(1)->text(), "\n";
$doc = Document::fromString(objects_pdf('BT /F1 20 Tf 20 200 Td (Old) Tj ET'));
add_text($doc, $doc->page(0), test_font($doc, true), 'світ', 100);
echo reopen($doc)->page(0)->object(1)->text(), "\n";

echo "-- ActualText\n";
$tagged = objects_pdf('/Span << /ActualText (Old) >> BDC BT /F1 20 Tf 20 200 Td (Old) Tj ET EMC');
$doc = Document::fromString($tagged);
$old = $doc->page(0)->object(0);
$old->setText('New');
echo $old->text(), ' ', reopen($doc)->page(0)->text(), "\n";
$old->remove();
add_text($doc, $doc->page(0), Font::standard($doc, 'Helvetica'), 'New', 200);
echo reopen($doc)->page(0)->text(), "\n";

echo "-- positions with spacing\n";
$places = fn(Page $page) => implode(' ', array_map(fn($char) => round($char->x), $page->textPage()->chars()));
foreach (['0 Tc', '5 Tc', '5 Tw'] as $spacing) {
    $doc = Document::fromString(objects_pdf("BT /F1 20 Tf $spacing 20 200 Td (A C) Tj ET"));
    $page = $doc->page(0);
    $page->object(0)->setPositions([40, 80]);
    $live = $places($page);
    echo "$spacing: live $live, saved ", $places(reopen($doc)->page(0)), "\n";
}
$page->object(0)->remove();
$new = TextObject::create($doc, Font::standard($doc, 'Helvetica'), 20.0);
$new->setText('A C');
$new->setPositions([40, 80]);
$new->setMatrix(new Matrix(1, 0, 0, 1, 20, 200));
$page->insertObject($new);
echo 'new object: ', $places(reopen($doc)->page(0)), "\n";
?>
--EXPECT--
-- stamped again after a save
whole, then cid false: live drawn, saved drawn "AB\r\nCDE"
whole, then cid true: live drawn, saved drawn "AB\r\nCDE"
subset, then cid false: live drawn, saved blank "AB\r\nCDE"
subset, then cid true: live drawn, saved drawn "AB\r\nCDE"
-- Helvetica already on the page
Résumé RØsumØ
світ
-- ActualText
Old Old
New
-- positions with spacing
0 Tc: live 20 60 100, saved 20 60 100
5 Tc: live 20 60 100, saved 20 55 90
5 Tw: live 20 60 100, saved 20 60 95
new object: 20 60 100
