--TEST--
Page::linkZOrderAt() gives the index in the page's annotation list of the topmost link at a point, from the same per-page list linkAt() keeps, testing only each link's /Rect, not its quads or hidden flag
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$doc = Pdfium\Document::fromString(annots_pdf(
    '<< /Type /Annot /Subtype /Text /Rect [100 100 120 120] >>',
    '<< /Type /Annot /Subtype /Link /Rect [10 10 50 50] /A << /S /URI /URI (http://one) >> >>',
    '!<< /Type /Annot /Subtype /Link /Rect [30 30 70 70] /A << /S /URI /URI (http://two) >> >>',
));
$page = $doc->page(0);
var_dump($page->linkZOrderAt(20, 20), $page->linkZOrderAt(40, 40), $page->linkZOrderAt(110, 110), $page->linkZOrderAt(200, 200));
echo $page->annotation($page->linkZOrderAt(40, 40))->link()->action->uri, "\n";
$page->removeAnnotation(0);
var_dump($page->linkZOrderAt(20, 20));
var_dump(Pdfium\Document::fromString($doc->toString())->page(0)->linkZOrderAt(20, 20));
foreach ([[NAN, 1], [1, INF]] as [$x, $y]) {
    try { $page->linkZOrderAt($x, $y); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }
}
$quads = Pdfium\Document::fromString(annots_pdf(
    '<< /Type /Annot /Subtype /Link /Rect [10 10 100 100] /QuadPoints [10 30 30 30 10 10 30 10] /A << /S /URI /URI (http://q) >> >>',
    '<< /Type /Annot /Subtype /Link /Rect [200 200 250 250] /F 2 /A << /S /URI /URI (http://hidden) >> >>',
))->page(0);
var_dump($quads->linkZOrderAt(80, 80), $quads->linkZOrderAt(220, 220));
?>
--EXPECT--
int(1)
int(2)
NULL
NULL
http://two
int(1)
int(0)
Pdfium\Page::linkZOrderAt(): Argument #1 ($x) must be finite
Pdfium\Page::linkZOrderAt(): Argument #2 ($y) must be finite
int(0)
int(1)
