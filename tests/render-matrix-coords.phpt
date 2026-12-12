--TEST--
Bitmap::toPage() and toPixel() work on Page::renderWithMatrix() across page rotations, cropped pages and arbitrary transforms
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\{Document, Matrix, Point, Rect};

$checkPage = function (Document $doc, float $cx, float $cy, string $uri): void {
    $page = $doc->page(0);
    $pw = $page->width();
    $ph = $page->height();
    $rotSize = (int) ceil($pw + $ph);

    $cases = [
        [Matrix::identity(), (int) ceil($pw), (int) ceil($ph)],
        [Matrix::identity()->scale(2, 2)->translate(-15, -10), (int) ceil($pw * 2), (int) ceil($ph * 2)],
        [Matrix::identity()->translate(-$pw / 2, -$ph / 2)->rotate(30)->translate($rotSize / 2, $rotSize / 2), $rotSize, $rotSize],
    ];

    $saved = [];
    foreach ($cases as [$m, $w, $h]) {
        $bm = $page->renderWithMatrix($m, $w, $h);
        $px = $bm->toPixel($cx, $cy);
        $inBounds = $px !== null
            && $px[0] >= 0 && $px[0] < $bm->width()
            && $px[1] >= 0 && $px[1] < $bm->height();
        $off = $px[1] * $bm->stride() + $px[0] * 4;
        $bgrx = array_values(unpack('C4', substr($bm->pixels(), $off, 4)));
        $pt = $bm->toPage($px[0], $px[1]);
        $hit = $pt instanceof Point && $page->linkAt($pt->x, $pt->y)?->action?->uri === $uri;
        var_dump($inBounds, $bgrx === [0, 0, 255, 255], $hit);
        $saved[] = [$bm, $px[0], $px[1], [$pt, $px]];
    }

    unset($page, $doc);
    foreach ($saved as [$bm, $x, $y, $before]) {
        var_dump([$bm->toPage($x, $y), $bm->toPixel($cx, $cy)] == $before);
    }
};

foreach ([0, 90, 180, 270] as $rot) {
    $uri = "https://example.test/rot-$rot";
    $pdf = build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 60] /Rotate $rot /Contents 4 0 R /Annots [5 0 R] >>",
        stream_obj('1 0 0 rg 20 10 30 20 re f'),
        "<< /Type /Annot /Subtype /Link /Rect [20 10 50 30] /A << /S /URI /URI ($uri) >> >>",
    ]);
    $checkPage(Document::fromString($pdf), 35.0, 20.0, $uri);
}

foreach ([0, 90, 180, 270] as $rot) {
    $uri = "https://example.test/cropped-$rot";
    $croppedPdf = build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /CropBox [20 30 140 130] /Rotate $rot /Contents 4 0 R /Annots [5 0 R] >>",
        stream_obj('1 0 0 rg 50 60 30 30 re f'),
        "<< /Type /Annot /Subtype /Link /Rect [50 60 80 90] /A << /S /URI /URI ($uri) >> >>",
    ]);
    $checkPage(Document::fromString($croppedPdf), 65.0, 75.0, $uri);
}

$a4Pdf = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Contents 4 0 R /Annots [5 0 R] >>',
    stream_obj('1 0 0 rg 100 200 100 60 re f'),
    '<< /Type /Annot /Subtype /Link /Rect [100 200 200 260] /A << /S /URI /URI (https://example.test/a4) >> >>',
]);
$checkPage(Document::fromString($a4Pdf), 150.0, 230.0, 'https://example.test/a4');

$a4EdgePdf = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Contents 4 0 R >>',
    stream_obj('1 0 0 rg 590.5 4.5 1 1 re f'),
]);
$edgeBm = Document::fromString($a4EdgePdf)->page(0)->renderWithMatrix(Matrix::identity()->translate(-560, -800)->scale(10, 10), 400, 500);
$edgePixels = $edgeBm->pixels();
$redX = $redY = [];
for ($y = 0; $y < $edgeBm->height(); $y++) {
    for ($x = 0; $x < $edgeBm->width(); $x++) {
        $off = $y * $edgeBm->stride() + $x * 4;
        if (substr($edgePixels, $off, 3) === "\0\0\xff") {
            $redX[] = $x;
            $redY[] = $y;
        }
    }
}
var_dump($edgeBm->toPixel(590.5, 5.5) === [min($redX), min($redY)]);
var_dump($edgeBm->toPixel(591.5, 4.5) === [max($redX) + 1, max($redY) + 1]);

$disjoint = Document::create()->addPage(100, 100);
$disjoint->setCropBox(new Rect(200, 200, 300, 300));
$disjointBm = $disjoint->renderWithMatrix(Matrix::identity(), 100, 100);
var_dump($disjointBm->toPage(0, 0), $disjointBm->toPixel(0.0, 0.0));
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
NULL
NULL
