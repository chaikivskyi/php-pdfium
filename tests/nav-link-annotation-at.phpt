--TEST--
Page::linkAnnotationAt() returns the topmost link at a point as an Annotation on this page, and null when there is none or its annotation was removed from the page (or flattened) since the page's links were read; the first call of linkAt(), linkZOrderAt() or linkAnnotationAt() for a page reads them, and a link added after that is not found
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
$a = $page->linkAnnotationAt(40, 40);
var_dump(get_class($a), $a->index(), $a->link() == $page->linkAt(40, 40));
echo $page->linkAnnotationAt(20, 20)->link()->action->uri, "\n";
var_dump($page->linkAnnotationAt(200, 200), $page->linkAnnotationAt(110, 110));

$page->removeAnnotation(2);
var_dump($page->linkAnnotationAt(40, 40), $page->linkAnnotationAt(20, 20)->index());
$page->removeAnnotation(0);
var_dump($page->linkZOrderAt(20, 20), $page->linkAnnotationAt(20, 20)->index());
$page->addAnnotation('Link', new Pdfium\Rect(200, 200, 250, 250))->setUri('http://new');
var_dump($page->linkAnnotationAt(220, 220));

$fresh = Pdfium\Document::fromString(annots_pdf('<< /Type /Annot /Subtype /Text /Rect [100 100 120 120] >>'))->page(0);
$fresh->addAnnotation('Link', new Pdfium\Rect(200, 200, 250, 250))->setUri('http://early');
var_dump($fresh->linkZOrderAt(220, 220), $fresh->linkAnnotationAt(220, 220)->index());
$fresh->addAnnotation('Link', new Pdfium\Rect(300, 300, 350, 350))->setUri('http://late');
var_dump($fresh->linkAt(320, 320), $fresh->linkAnnotationAt(320, 320));

foreach ([[NAN, 1], [1, INF]] as [$x, $y]) {
    try { $page->linkAnnotationAt($x, $y); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }
}
$kept = $page->linkAnnotationAt(20, 20);
unset($page, $doc, $a);
echo $kept->link()->action->uri, "\n";

$flat = Pdfium\Document::fromString(annots_pdf(
    '<< /Type /Annot /Subtype /Link /Rect [10 10 50 50] /A << /S /URI /URI (http://flat) >> >>',
))->page(0);
var_dump($flat->linkAnnotationAt(20, 20)->index(), $flat->flatten());
var_dump($flat->linkAt(20, 20)->action->uri, $flat->linkZOrderAt(20, 20), $flat->linkAnnotationAt(20, 20));
?>
--EXPECT--
string(17) "Pdfium\Annotation"
int(2)
bool(true)
http://one
NULL
NULL
NULL
int(1)
int(1)
int(0)
NULL
int(1)
int(1)
NULL
NULL
Pdfium\Page::linkAnnotationAt(): Argument #1 ($x) must be finite
Pdfium\Page::linkAnnotationAt(): Argument #2 ($y) must be finite
http://one
int(0)
bool(true)
string(11) "http://flat"
int(0)
NULL
