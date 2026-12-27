--TEST--
Page::boundingBox() is the crop box clipped to the media box, unrotated; a stale page throws
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$r = fn (Pdfium\Rect $b) => "$b->left $b->bottom $b->right $b->top\n";
$f = __DIR__ . '/fixtures/';
echo $r(Pdfium\Document::fromFile($f . 'text-3pages.pdf')->page(0)->boundingBox());
echo $r(Pdfium\Document::fromFile($f . 'cropped.pdf')->page(0)->boundingBox());
echo $r(Pdfium\Document::fromFile($f . 'rotated.pdf')->page(0)->boundingBox());
echo $r(Pdfium\Document::fromString(nav_pdf(pageExtra: ['/CropBox [-50 -50 300 900]', '', '']))->page(0)->boundingBox());
$doc = Pdfium\Document::fromString(nav_pdf());
$p = $doc->page(2);
$doc->deletePage(2);
try { $p->boundingBox(); } catch (Pdfium\PdfiumException $e) { echo get_class($e), "\n"; }
?>
--EXPECT--
0 0 612 792
0 0 300 400
0 0 300 400
0 0 300 792
Pdfium\PdfiumException
