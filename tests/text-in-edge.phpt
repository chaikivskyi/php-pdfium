--TEST--
TextPage::textIn() keeps a character whose centre, computed from its box, is a side of the Rect, wherever the character is
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

$missed = 0;
for ($i = 0; $i < 300; $i++) {
    [$x, $y] = [72 + $i * 1.013, 100 + $i * 2.017];
    $page = Pdfium\Document::fromString(page_pdf(612, 792, "BT /F1 12 Tf $x $y Td (a) Tj ET"))->page(0)->textPage();
    $box = $page->chars()[0]->box;
    [$cx, $cy] = [($box->left + $box->right) / 2, ($box->bottom + $box->top) / 2];
    foreach ([[0, 0, $cx, 792], [$cx, 0, 612, 792], [0, 0, 612, $cy], [0, $cy, 612, 792]] as $sides) {
        $missed += $page->textIn(new Pdfium\Rect(...$sides)) !== 'a';
    }
    foreach ([[0, 0, $cx - 0.01, 792], [$cx + 0.01, 0, 612, 792], [0, 0, 612, $cy - 0.01], [0, $cy + 0.01, 612, 792]] as $sides) {
        $missed += $page->textIn(new Pdfium\Rect(...$sides)) !== '';
    }
}
var_dump($missed);
?>
--EXPECT--
int(0)
