--TEST--
TextPage::runs() measures gaps and baselines at the size text has on the page, whatever the font size operand, and keeps skewed text, wide unmapped glyphs and mixed-width vertical text together
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

function text(string $content): string
{
    return page_pdf(612, 792, "BT $content ET");
}

$runs = show_runs('matrix_size', text('/F1 1 Tf 12 0 0 12 72 700 Tm (Hello World) Tj'));
var_dump($runs[0]->fontSize);
show_runs('matrix_columns', text('/F1 1 Tf 12 0 0 12 72 700 Tm (Item) Tj 10 0 Td (100) Tj'));
show_runs('scaled_columns', page_pdf(612, 792, 'q 0.1 0 0 0.1 0 0 cm BT /F1 120 Tf 720 7000 Td (Hi there) Tj 1000 0 Td (you) Tj 0 -300 Td (x) Tj ET Q'));
show_runs('scaled_rotated', text('/F1 1 Tf 8.4852814 8.4852814 -8.4852814 8.4852814 200 200 Tm (Hi there) Tj'));
show_runs('negative_size', text('/F1 -12 Tf -1 0 0 -1 72 700 Tm (Hi there) Tj'));
show_runs('negative_plain', text('/F1 -12 Tf 300 700 Td (Hi there) Tj'));
show_runs('condensed', text('/F1 12 Tf 50 Tz 72 700 Td (Hi there) Tj 30 0 Td (you) Tj'));
show_runs('size_change', text('/F1 1 Tf 12 0 0 12 72 700 Tm (Big) Tj 6 0 0 6 90 700 Tm (small) Tj'));

show_runs('skewed', text('/F1 12 Tf 1 0 0.25 1 72 700 Tm (Synthetic italic text) Tj'));
show_runs('skewed_columns', text('/F1 12 Tf 1 0 0.25 1 72 700 Tm (Item) Tj 100 0 Td (100) Tj'));

$pdf = cmap_pdf('BT /F2 12 Tf 72 700 Td (abAAAcd) Tj ET', '<41> <0000>');
$runs = show_runs('unmapped_wide', $pdf);
$chars = Pdfium\Document::fromString($pdf)->page(0)->textPage()->chars();
var_dump($runs[0]->looseBox->right === $chars[6]->looseBox->right);
$pdf = cmap_pdf('BT /F2 12 Tf 72 700 Td (abAA) Tj ET', '<41> <0000>');
$runs = show_runs('unmapped_end', $pdf);
$chars = Pdfium\Document::fromString($pdf)->page(0)->textPage()->chars();
var_dump($runs[0]->looseBox->right === $chars[3]->looseBox->right);
show_runs('unmapped_words', cmap_pdf('BT /F2 12 Tf 72 700 Td (ab AAA cd) Tj ET', '<41> <0000>'));
$runs = show_runs('unmapped_column', cmap_pdf('BT /F2 12 Tf 72 700 Td [(ab) -9000 (A)] TJ ET', '<41> <0000>'));
var_dump($runs[0]->looseBox->right < 100);

show_runs('short_word_back', text('/F1 12 Tf 200 700 Td [(T) 1500 (10)] TJ'));

$map = bfchars('<0001> <65E5>', '<0002> <0069>', '<0003> <0020>');
show_runs('vertical_mixed', vertical_pdf('BT /FV 12 Tf 300 700 Td <000100020001> Tj ET', $map, '/W [2 [250]]'));
show_runs('vertical_scaled', vertical_pdf('BT /FV 1 Tf 12 0 0 12 300 700 Tm <000100020001> Tj ET', $map));
foreach ([700, 612.37, 333.33, 101.19] as $y) {
    show_runs('vertical_space', vertical_pdf("BT /FV 10.7 Tf 300 $y Td <000100030001> Tj ET", $map));
}

show_runs('step_back', text('/F1 12 Tf 1 0 0 1 72 700 Tm (Hi) Tj 1 0 0 1 78.264 700 Tm (x) Tj'));
show_runs('step_back_rtl', cmap_pdf('BT /F2 12 Tf 200 700 Td [(Ai) 400 (Ai)] TJ ET', '<41> <05E9>', '<69> <05D5>'));

$curve = '';
[$x, $y] = [100, 400];
for ($i = 0; $i < 12; $i++) {
    [$cos, $sin] = [cos(deg2rad(0.09 * $i)), sin(deg2rad(0.09 * $i))];
    $curve .= sprintf('%1$.7F %2$.7F %3$.7F %1$.7F %4$.4F %5$.4F Tm (n) Tj ', $cos, $sin, -$sin, $x, $y);
    $x += 6.672 * $cos;
    $y += 6.672 * $sin;
}
$runs = show_runs('curve', text("/F1 12 Tf $curve"));
var_dump(array_column($runs, 'angle'));
?>
--EXPECT--
matrix_size: [["Hello World",0,11]]
float(1)
matrix_columns: [["Item",0,4],["100",5,3]]
scaled_columns: [["Hi there",0,8],["you",9,3],["x",14,1]]
scaled_rotated: [["Hi there",0,8]]
negative_size: [["Hi there",0,8]]
negative_plain: [["Hi there",0,8]]
condensed: [["Hi there",0,8],["you",9,3]]
size_change: [["Big",0,3],["small",3,5]]
skewed: [["Synthetic italic text",0,21]]
skewed_columns: [["Item",0,4],["100",5,3]]
unmapped_wide: [["abcd",0,7]]
bool(true)
unmapped_end: [["ab",0,4]]
bool(true)
unmapped_words: [["ab  cd",0,9]]
unmapped_column: [["ab",0,2]]
bool(true)
short_word_back: [["T",0,1],["10",1,2]]
vertical_mixed: [["日i日",0,3]]
vertical_scaled: [["日i日",0,3]]
vertical_space: [["日 日",0,3]]
vertical_space: [["日 日",0,3]]
vertical_space: [["日 日",0,3]]
vertical_space: [["日 日",0,3]]
step_back: [["Hi",0,2],["x",2,1]]
step_back_rtl: [["וש",0,2],["וש",2,2]]
curve: [["nn",0,2],["nn",2,2],["nn",4,2],["nn",6,2],["nn",8,2],["nn",10,2]]
array(6) {
  [0]=>
  float(0)
  [1]=>
  float(0.18)
  [2]=>
  float(0.36)
  [3]=>
  float(0.54)
  [4]=>
  float(0.72)
  [5]=>
  float(0.9)
}
