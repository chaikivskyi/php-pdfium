--TEST--
TextPage::runs() handles joined hyphens, non-BMP surrogate pairs, unmapped/control chars, near-zero angles, degenerate tight boxes and zero fontSize
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

// Joined hyphen across lines splits into two runs with "-" preserved
show_runs('hyphen', lines_pdf('some hyphen-', 'ated'));

// Non-BMP surrogate pairs stay intact with 2-index length matching chars()
$uni = file_get_contents(__DIR__ . '/fixtures/unicode.pdf');
$uniChars = Pdfium\Document::fromString($uni)->page(0)->textPage()->chars();
$uniRuns = show_runs('unicode_pdf', $uni);
var_dump(implode('', array_map(fn($c) => $c->text, array_slice($uniChars, $uniRuns[0]->index, $uniRuns[0]->length))) === $uniRuns[0]->text);

$surRuns = show_runs('surrogate', cmap_pdf('BT /F2 12 Tf 72 700 Td (A hi) Tj ET', '<41> <D83DDE00>'));
var_dump($surRuns[0]->text === "\u{1F600} hi", $surRuns[0]->length === 5);

// Unmapped and control characters omitted from text while index/length stay aligned
show_runs('unmapped_mid', cmap_pdf('BT /F2 12 Tf 72 700 Td (aAb) Tj ET', '<41> <00410000>'));

show_runs('ctrl_mid', lines_pdf('a\002b'));

$unmTrail = cmap_pdf('BT /F2 12 Tf 72 700 Td (xA yz) Tj ET', '<41> <00410000>');
show_runs('unmapped_trail', $unmTrail);

// Run-start unmapped/control, trailing same-object unmapped before break, and unmapped after pending space
$unmStart = cmap_pdf('BT /F2 12 Tf 72 700 Td (Ab) Tj ET', '<41> <0000>');
show_runs('unmapped_start', $unmStart);

$ctrlStart = lines_pdf('\002ab');
show_runs('ctrl_start', $ctrlStart);

$unmEndBreak = cmap_pdf('BT /F2 12 Tf 72 700 Td (xA) Tj 200 0 Td (z) Tj ET', '<41> <00410000>');
show_runs('unmapped_end_break', $unmEndBreak);

$unmAfterSp = cmap_pdf('BT /F2 12 Tf 72 700 Td (x A) Tj 200 0 Td (z) Tj ET', '<41> <0000>');
show_runs('unmapped_after_sp', $unmAfterSp);

// Standalone unmapped-only text produces []
var_dump(runs_of(cmap_pdf('BT /F2 12 Tf 72 700 Td (A) Tj ET', '<41> <0000>')));

// Near-zero negative and positive angles both normalize to 0.0 and stay one run
$nearZero = runs_of(page_pdf(
    612,
    792,
    'BT /F1 12 Tf 1 0 0.000001 1 72 700 Tm (ab) Tj 1 0 -0.000001 1 86 700 Tm (cd) Tj ET'
));
var_dump(count($nearZero), $nearZero[0]->text, $nearZero[0]->angle);

// Non-positive fontSize: 0 Tf yields no chars/runs; negative Tf falls back cleanly without crashing
var_dump(runs_of(page_pdf(612, 792, 'BT /F1 0 Tf 72 700 Td (Hi) Tj ET')));
$negTf = runs_of(page_pdf(612, 792, 'BT /F1 -12 Tf 72 700 Td (Hi there) Tj ET'));
var_dump(count($negTf) > 0, $negTf[0]->fontSize);
foreach ($negTf as $r) {
    if (!is_finite($r->box->left) || $r->box->left > $r->box->right || $r->box->bottom > $r->box->top) {
        echo "bad box\n";
    }
}
?>
--EXPECT--
hyphen: [["some hyphen-",0,12],["ated",12,4]]
unicode_pdf: [["😀�A",0,4]]
bool(true)
surrogate: [["😀 hi",0,5]]
bool(true)
bool(true)
unmapped_mid: [["aAb",0,4]]
ctrl_mid: [["ab",0,3]]
unmapped_trail: [["xA yz",0,6]]
unmapped_start: [["b",1,1]]
ctrl_start: [["ab",1,2]]
unmapped_end_break: [["xA",0,3],["z",4,1]]
unmapped_after_sp: [["x",0,1],["z",4,1]]
array(0) {
}
int(1)
string(4) "abcd"
float(0)
array(0) {
}
bool(true)
float(-12)
