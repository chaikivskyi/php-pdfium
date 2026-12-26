--TEST--
Page::boundingBox() includes boxes the page takes from its page tree, a held Page keeps it across a move, the page-editing recipe restores it, and it follows a box set through another Page object
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
$doc = Pdfium\Document::fromString(build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R 5 0 R] /Count 3 /MediaBox [0 0 612 792] >>',
    '<< /Type /Pages /Parent 2 0 R /Kids [4 0 R 6 0 R] /Count 2 /MediaBox [10 20 300 400] /CropBox [30 40 100 150] /Rotate 90 >>',
    '<< /Type /Page /Parent 3 0 R >>',
    '<< /Type /Page /Parent 2 0 R >>',
    '<< /Type /Page /Parent 3 0 R >>',
]));
$box = fn (?Pdfium\Rect $r) => $r ? "$r->left $r->bottom $r->right $r->top" : 'null';
$page = $doc->page(0);
echo $box($page->mediaBox()), ', ', $box($page->cropBox()), ', ', $box($page->boundingBox()), "\n";
$r = $page->rotation();
$media = $page->mediaBox();
$crop = $page->cropBox();
$shown = $page->boundingBox();
$doc->movePages([0], 2);
echo $box($page->boundingBox()), ', ', $box($doc->page(2)->boundingBox()), "\n";
$moved = $doc->page(2);
$moved->setRotation($r);
$moved->setMediaBox($media ?? $shown);
$moved->setCropBox($crop ?? $shown);
echo $box($moved->boundingBox()), ' ', $moved->rotation(), ' ', $moved->width(), 'x', $moved->height(), "\n";
$held = $doc->page(0);
$doc->page(0)->setCropBox(new Pdfium\Rect(30, 40, 80, 100));
echo $box($held->boundingBox()), "\n";
?>
--EXPECT--
null, null, 30 40 100 150
30 40 100 150, 0 0 612 792
30 40 100 150 90 110x70
30 40 80 100
