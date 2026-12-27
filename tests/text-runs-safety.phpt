--TEST--
TextPage::runs() throws MemoryException under memory_limit for many runs, a huge run, and a huge pending-space span, never starts the cycle collector under lock, and TextRun clones and serializes cleanly
--EXTENSIONS--
pdfium
--INI--
memory_limit=128M
--FILE--
<?php
require __DIR__ . '/pdf.inc';

const GREW = '/tried to allocate (?!1024 |1152 )/';

// 1. Many separate runs under tight memory_limit
$manyContent = 'BT /F1 12 Tf ';
for ($i = 0; $i < 2500; $i++) {
    $manyContent .= sprintf('%.3F 0 0 rg 72 700 Td (x) Tj ', ($i % 2) * 1.0);
}
$manyTp = Pdfium\Document::fromString(page_pdf(612, 792, $manyContent . 'ET'))->page(0)->textPage();
expect_oom('many', fn() => $manyTp->runs(), 'reading the page text runs', (2 << 20) + 131072, GREW);
var_dump(count($manyTp->runs()));

// 2. Huge single run under tight memory_limit
$hugeTp = Pdfium\Document::fromString(text_pdf(200000))->page(0)->textPage();
expect_oom('huge', fn() => $hugeTp->runs(), 'reading the page text runs', (2 << 20) + 100000, GREW);
$hugeRuns = $hugeTp->runs();
var_dump(count($hugeRuns), strlen($hugeRuns[0]->text));

// 3. Many pending spaces (NBSP 0xA0) under tight memory_limit
$nbspChunk = str_repeat("\240", 10000);
$pendingPdf = page_pdf(612, 792, 'BT /F1 1 Tf 0 0 Td (A) Tj ' . str_repeat("($nbspChunk) Tj ", 20) . '(B) Tj ET');
$pendingTp = Pdfium\Document::fromString($pendingPdf)->page(0)->textPage();
expect_oom('pending', fn() => $pendingTp->runs(), 'reading the page text runs', (2 << 20) + 100000, GREW);
var_dump(count($pendingTp->runs()));

// 4. Cycle collector is not started while holding PDFium
$gcContent = 'BT /F1 12 Tf 72 700 Td ';
for ($i = 0; $i < 50; $i++) {
    $gcContent .= sprintf('%.3F 0 0 rg (x) Tj ', $i / 50);
}
$doc = Pdfium\Document::fromString(page_pdf(612, 792, $gcContent . 'ET'));
$tp = $doc->page(0)->textPage();
$cycle = new stdClass;
$cycle->self = $cycle;
$cycle->page = $doc->page(0)->textPage();
unset($cycle);
$keep = [];
while (gc_status()['roots'] < gc_status()['threshold'] - 5) {
    $o = new stdClass;
    $keep[] = $o;
    unset($o);
}
$before = gc_status()['runs'];
$runs = $tp->runs();
var_dump(count($runs), gc_status()['runs'] === $before);
var_dump(gc_collect_cycles() > 0);

// 5. TextRun clone and serialize round-trip
$run = $runs[0];
var_dump(clone $run == $run, unserialize(serialize($run)) == $run);
?>
--EXPECT--
many: MemoryException
int(2500)
huge: MemoryException
int(1)
int(200000)
pending: MemoryException
int(2)
int(50)
bool(true)
bool(true)
bool(true)
bool(true)
