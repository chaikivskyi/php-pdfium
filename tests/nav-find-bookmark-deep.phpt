--TEST--
findBookmark() searches an outline up to 100 levels deep, the depth bookmarks() reads, and throws FormatException for a deeper one instead of letting PDFium's recursive search run out of stack; an empty title is refused before the outline is walked
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
function chain(int $levels): Pdfium\Document
{
    $objs = ['<< /Type /Outlines /First 7 0 R /Last 7 0 R >>'];
    for ($i = 1; $i <= $levels; $i++) {
        $objs[] = "<< /Title (L$i) /Parent " . ($i + 5) . ' 0 R' . ($i < $levels ? ' /First ' . ($i + 7) . ' 0 R /Last ' . ($i + 7) . ' 0 R' : '') . ' >>';
    }
    return Pdfium\Document::fromString(nav_pdf('/Outlines 6 0 R', $objs));
}
$ok = chain(100);
var_dump($ok->findBookmark('L100')->title, $ok->findBookmark('L1')->children[0]->title, $ok->findBookmark('missing'));
foreach ([101, 5000] as $levels) {
    try { chain($levels)->findBookmark('L1'); } catch (Pdfium\FormatException $e) { echo get_class($e), ': ', $e->getMessage(), "\n"; }
}
try { chain(101)->findBookmark(''); } catch (ValueError $e) { echo get_class($e), "\n"; }
?>
--EXPECT--
string(4) "L100"
string(2) "L2"
NULL
Pdfium\FormatException: The outline nests deeper than 100 levels
Pdfium\FormatException: The outline nests deeper than 100 levels
ValueError
