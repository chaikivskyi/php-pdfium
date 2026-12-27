--TEST--
TextPage::runs() measures each gap at its own text's horizontal scale and vertical advance, keeps marks of every plane, leaves out what text() leaves out, and takes time in proportion to the characters
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

$text = fn(string $content) => page_pdf(612, 792, "BT /F1 12 Tf 72 700 Td $content ET");
show_runs('scale_narrow_first', $text('50 Tz (Hi) Tj 100 Tz [(Hello) -700 (World)] TJ'));
show_runs('scale_wide_first', $text('300 Tz (Hi) Tj 100 Tz [(Item) -2200 (100)] TJ'));
show_runs('scale_per_word', $text('80 Tz (Some ) Tj 110 Tz (words ) Tj 95 Tz (here) Tj'));

$map = bfchars('<0001> <65E5>', '<0002> <0069>');
foreach ([-400, -2200] as $advance) {
    show_runs("vertical$advance", vertical_pdf('BT /FV 12 Tf 300 700 Td <00010002000200020001> Tj ET', $map, "/W2 [2 [$advance 250 880]]"));
    show_runs("vertical{$advance}_90", vertical_pdf('BT /FV 12 Tf 0 1 -1 0 300 300 Tm <00010002000200020001> Tj ET', $map, "/W2 [2 [$advance 250 880]]"));
}
foreach ([-100, -300, -340] as $advance) {
    show_runs("vertical_first$advance", vertical_pdf('BT /FV 12 Tf 300 700 Td <000200010001> Tj ET', $map, "/W2 [2 [$advance 125 880]]"));
}
show_runs('vertical_first_90', vertical_pdf('BT /FV 12 Tf 0 1 -1 0 300 300 Tm <000200010001> Tj ET', $map, '/W2 [2 [-300 125 880]]'));
foreach (['00B4', '3099'] as $accent) {
    show_runs('vertical_accents', vertical_pdf('BT /FV 12 Tf 300 700 Td <000100020002000200020001> Tj ET', bfchars('<0001> <65E5>', "<0002> <$accent>")));
}
show_runs('vertical_gap', vertical_pdf('BT /FV 12 Tf 300 700 Td [<00010002> 1500 <00020001>] TJ ET', $map, '/W2 [2 [-400 250 880]]'));

$codes = '';
for ($i = 0; $i < 6000; $i++) {
    $codes .= sprintf('%04X', 1000 + $i % 600);
}
$widths = '/W2 [1000 [' . str_repeat('-400 500 880 ', 600) . ']]';
var_dump(count(runs_of(vertical_pdf("BT /FV 1 Tf 300 700 Td <$codes> Tj ET", '1 beginbfrange <03E8> <063F> <4E00> endbfrange', $widths))));

show_runs('mark_plane_1', cmap_pdf('BT /F2 12 Tf 72 700 Td (xM) Tj 9 4 Td (A) Tj 7 -4 Td (y) Tj ET', '<41> <D834DD65>'));

$dropped = [];
for ($base = 0; $base < 0x10000; $base += 0x40) {
    if ($base >= 0xD800 && $base < 0xE000) {
        continue;
    }
    $map = [];
    $content = 'BT /F2 12 Tf 10 10 Td ';
    for ($i = 0; $i < 0x40; $i++) {
        $map[] = sprintf('<%02X> <%04X>', $i + 0x30, $base + $i);
        $content .= sprintf('<%02X> Tj 9 0 Td ', $i + 0x30);
    }
    $page = Pdfium\Document::fromString(cmap_pdf("$content ET", ...$map))->page(0)->textPage();
    $plain = fn(string $s) => preg_replace('/[\s\x{A0}\x{1680}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}]+/u', '', $s);
    if ($plain($page->text()) !== $plain(implode('', array_column($page->runs(), 'text')))) {
        $dropped[] = dechex($base);
    }
}
var_dump($dropped);

$linear = function (string $pdf): bool {
    $page = Pdfium\Document::fromString($pdf)->page(0)->textPage();
    $time = ['chars' => INF, 'runs' => INF];
    for ($k = 0; $k < 3; $k++) {
        foreach ($time as $method => $best) {
            $start = hrtime(true);
            $page->$method();
            $time[$method] = min($best, hrtime(true) - $start);
        }
    }
    return $time['runs'] < 10 * $time['chars'];
};
var_dump($linear($text(str_repeat('(' . str_repeat('a\002', 5000) . ') Tj ', 4))));
var_dump($linear(cmap_pdf('BT /F2 1 Tf 72 700 Td [(x)' . str_repeat(' -900 (A)', 20000) . '] TJ ET', '<41> <05B8>')));
?>
--EXPECT--
scale_narrow_first: [["HiHello World",0,13]]
scale_wide_first: [["HiItem",0,6],["100",7,3]]
scale_per_word: [["Some words here",0,15]]
vertical-400: [["日iii日",0,5]]
vertical-400_90: [["日iii日",0,5]]
vertical-2200: [["日iii日",0,5]]
vertical-2200_90: [["日iii日",0,5]]
vertical_first-100: [["i日日",0,3]]
vertical_first-300: [["i日日",0,3]]
vertical_first-340: [["i日日",0,3]]
vertical_first_90: [["i日日",0,3]]
vertical_accents: [["日´´´´日",0,6]]
vertical_accents: [["日゙゙゙゙日",0,6]]
vertical_gap: [["日i",0,2],["i日",2,2]]
int(1)
mark_plane_1: [["xM𝅥y",0,5]]
array(0) {
}
bool(true)
bool(true)
