--TEST--
findBookmark() returns the first entry whose title matches, ignoring case, with its children; null when none matches; ValueError for an empty, invalid UTF-8 or NUL-containing title
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$doc = Pdfium\Document::fromString(nav_pdf('/Outlines 6 0 R', [
    '<< /Type /Outlines /First 7 0 R /Last 9 0 R /Count 3 >>',
    '<< /Title (Chapter 1) /Parent 6 0 R /Next 9 0 R /First 8 0 R /Last 11 0 R /Count 2 /Dest [3 0 R /XYZ 72 700 2] /C [1 0 0.5] /F 3 >>',
    '<< /Title (Section 1.1) /Parent 7 0 R /Next 11 0 R /Dest [4 0 R /FitH 500] >>',
    '<< /Title (Chapter 2) /Parent 6 0 R /Prev 7 0 R /First 10 0 R /Last 10 0 R /Count -1 /A << /S /URI /URI (https://example.com/) >> /F 2 >>',
    '<< /Title (Hidden) /Parent 9 0 R /A << /S /GoTo /D [5 0 R /Fit] >> >>',
    '<< /Title <FEFF00C400DF> /Parent 7 0 R /Prev 8 0 R /A << /S /GoToR /F (other.pdf) /D [0 /Fit] >> >>',
]));
$b = $doc->findBookmark('Chapter 1');
echo $b->title, ' ', implode(',', array_map(fn ($c) => $c->title, $b->children)), ' ', $b->destination->pageIndex, "\n";
echo $doc->findBookmark('Hidden')->action->destination->pageIndex, "\n";
echo $doc->findBookmark("\u{C4}\u{DF}")->action->type, "\n";
echo $doc->findBookmark('CHAPTER 1')->title, "\n";
var_dump($doc->findBookmark('Chapter'), $doc->findBookmark('Missing'));
var_dump($doc->findBookmark('Chapter 1') == $doc->bookmarks()[0]);
$loop = Pdfium\Document::fromString(nav_pdf('/Outlines 6 0 R', [
    '<< /Type /Outlines /First 7 0 R /Last 8 0 R >>',
    '<< /Title (A) /Parent 6 0 R /Next 8 0 R >>',
    '<< /Title (B) /Parent 6 0 R /Next 7 0 R >>',
]));
var_dump($loop->findBookmark('B')->title, $loop->findBookmark('C'));
$nested = Pdfium\Document::fromString(nav_pdf('/Outlines 6 0 R', [
    '<< /Type /Outlines /First 7 0 R /Last 7 0 R >>',
    '<< /Title (A) /Parent 6 0 R /First 8 0 R /Last 8 0 R >>',
    '<< /Title (B) /Parent 7 0 R /First 7 0 R /Last 7 0 R >>',
]));
$found = $nested->findBookmark('B');
var_dump($found->title, count($found->children), $found->children[0]->title ?? null);
foreach (["", "\xFF", "A\0B"] as $bad) {
    try { $doc->findBookmark($bad); } catch (ValueError $e) { echo get_class($e), ': ', $e->getMessage(), "\n"; }
}
var_dump(Pdfium\Document::create()->findBookmark('A'));
?>
--EXPECT--
Chapter 1 Section 1.1,Äß 0
2
GoToR
Chapter 1
NULL
NULL
bool(true)
string(1) "B"
NULL
string(1) "B"
int(1)
string(1) "A"
ValueError: Pdfium\Document::findBookmark(): Argument #1 ($title) must not be empty
ValueError: Pdfium\Document::findBookmark(): Argument #1 ($title) must be valid UTF-8
ValueError: Pdfium\Document::findBookmark(): Argument #1 ($title) must not contain any null bytes
NULL
