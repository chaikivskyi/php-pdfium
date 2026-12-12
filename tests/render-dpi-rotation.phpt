--TEST--
Page::render() supports fractional DPI and extra quarter-turn rotation, including with region and coordinates
--EXTENSIONS--
pdfium
zlib
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';

$blank = Pdfium\Document::fromString(page_pdf(100, 100, ''))->page(0);
$frac = $blank->render(dpi: 72.5);
var_dump($frac->width(), $frac->height());

$poster = Pdfium\Document::fromString(page_pdf(1000, 500, ''))->page(0)->render(dpi: 0.5);
var_dump($poster->width(), $poster->height());

foreach ([0, 0.0, -1, NAN, INF, -INF, 2400.1] as $badDpi) {
    try {
        $blank->render(dpi: $badDpi);
        echo "unexpected\n";
    } catch (ValueError $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}

$corner = Pdfium\Document::fromString(page_pdf(100, 50, '1 0 0 rg 0 30 20 20 re f'))->page(0);
$expected = [
    0 => [100, 50, 10, 10, 90, 40],
    90 => [50, 100, 40, 10, 10, 90],
    180 => [100, 50, 90, 40, 10, 10],
    270 => [50, 100, 10, 90, 40, 10],
];
foreach ($expected as $rot => [$ew, $eh, $rx, $ry, $wx, $wy]) {
    $bm = $corner->render(dpi: 72, rotation: $rot);
    $png = png_decode($bm->toPng());
    var_dump(
        $bm->width() === $ew,
        $bm->height() === $eh,
        png_pixel($png, $rx, $ry) === [255, 0, 0],
        png_pixel($png, $wx, $wy) === [255, 255, 255]
    );
}

foreach ([-90, 45, 360] as $badRot) {
    try {
        $corner->render(dpi: 72, rotation: $badRot);
        echo "unexpected\n";
    } catch (ValueError $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}

$rotPage = Pdfium\Document::fromFile(__DIR__ . '/fixtures/rotated.pdf')->page(0);
$rot180 = $rotPage->render(dpi: 72, rotation: 90);
var_dump($rot180->width(), $rot180->height());
$rotFullPng = png_decode($rot180->toPng());
$rotPart = $rotPage->render(dpi: 72, region: new Pdfium\Rect(50, 100, 150, 250), rotation: 90);
$rotPartPng = png_decode($rotPart->toPng());
$slice = [];
for ($y = 0; $y < 150; $y++) {
    $slice[] = substr($rotFullPng['rows'][100 + $y], 150 * 3, 100 * 3);
}
var_dump($rotPart->width() === 100, $rotPart->height() === 150, $rotPartPng['rows'] === $slice);

$rotContent = Pdfium\Document::fromString(build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 100] /Rotate 90 /Contents 4 0 R >>',
    stream_obj('1 0 0 rg 10 10 50 30 re f 0 1 0 rg 80 40 40 50 re f'),
]))->page(0);
$rcFull = png_decode($rotContent->render(dpi: 72, rotation: 90)->toPng());
$rcPart = png_decode($rotContent->render(dpi: 72, region: new Pdfium\Rect(20, 10, 140, 80), rotation: 90)->toPng());
$rcSlice = [];
for ($y = 0; $y < 70; $y++) {
    $rcSlice[] = substr($rcFull['rows'][10 + $y], 60 * 3, 120 * 3);
}
var_dump($rcFull['width'] === 200, $rcFull['height'] === 100, $rcPart['rows'] === $rcSlice);

$oddPage = Pdfium\Document::fromString(page_pdf(200, 100, '1 0 0 rg 30 20 50 40 re f 0 1 0 rg 100 30 30 40 re f'))->page(0);
$oddFull = png_decode($oddPage->render(dpi: 72, rotation: 90)->toPng());
$oddPart = png_decode($oddPage->render(dpi: 72, region: new Pdfium\Rect(20, 10, 140, 80), rotation: 90)->toPng());
$oddSlice = [];
for ($y = 0; $y < 120; $y++) {
    $oddSlice[] = substr($oddFull['rows'][20 + $y], 10 * 3, 70 * 3);
}
var_dump($oddFull['width'] === 100, $oddFull['height'] === 200, $oddPart['width'] === 70, $oddPart['height'] === 120, $oddPart['rows'] === $oddSlice);

$r180Full = png_decode($oddPage->render(dpi: 72, rotation: 180)->toPng());
$r180Part = png_decode($oddPage->render(dpi: 72, region: new Pdfium\Rect(20, 10, 140, 80), rotation: 180)->toPng());
$r180Slice = [];
for ($y = 0; $y < 70; $y++) {
    $r180Slice[] = substr($r180Full['rows'][10 + $y], 60 * 3, 120 * 3);
}
var_dump($r180Part['width'] === 120, $r180Part['height'] === 70, $r180Part['rows'] === $r180Slice);

$r270Full = png_decode($oddPage->render(dpi: 72, rotation: 270)->toPng());
$r270Part = png_decode($oddPage->render(dpi: 72, region: new Pdfium\Rect(20, 10, 140, 80), rotation: 270)->toPng());
$r270Slice = [];
for ($y = 0; $y < 120; $y++) {
    $r270Slice[] = substr($r270Full['rows'][60 + $y], 20 * 3, 70 * 3);
}
var_dump($r270Part['width'] === 70, $r270Part['height'] === 120, $r270Part['rows'] === $r270Slice);

$tinyHuge = $oddPage->render(dpi: 1e-15, region: new Pdfium\Rect(-1e18, 0, 20, 20));
var_dump($tinyHuge->width() === 14, $tinyHuge->height() === 1);

$regRot = $corner->render(dpi: 72, region: new Pdfium\Rect(10, 10, 40, 20), rotation: 90);
var_dump($regRot->width(), $regRot->height());

$tall = Pdfium\Document::fromString(page_pdf(100, 150000, ''))->page(0);
try {
    $tall->render(dpi: 2400, region: new Pdfium\Rect(0, 0, 10, 10), rotation: 90);
    echo "unexpected\n";
} catch (ValueError $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n";
}

$doc = Pdfium\Document::create();
$linkPage = $doc->addPage(100, 100);
$link = $linkPage->addAnnotation('Link', new Pdfium\Rect(20, 60, 50, 80));
$link->setUri('https://example.test/rot');
$saved = $doc->toString();
unset($link, $linkPage, $doc);
$doc = Pdfium\Document::fromString($saved);
$linkPage = $doc->page(0);

foreach ([0, 90, 180, 270] as $rot) {
    $bm = $linkPage->render(dpi: 150, rotation: $rot);
    $px = $bm->toPixel(35, 70);
    $pt = $bm->toPage($px[0], $px[1]);
    var_dump(
        $px[0] >= 0 && $px[0] < $bm->width() && $px[1] >= 0 && $px[1] < $bm->height(),
        $linkPage->linkAt($pt->x, $pt->y)?->action?->uri === 'https://example.test/rot'
    );

    $reg = $linkPage->render(dpi: 150, region: new Pdfium\Rect(10, 50, 60, 90), rotation: $rot);
    $rpx = $reg->toPixel(35, 70);
    $rpt = $reg->toPage($rpx[0], $rpx[1]);
    var_dump(
        $rpx[0] >= 0 && $rpx[0] < $reg->width() && $rpx[1] >= 0 && $rpx[1] < $reg->height(),
        $linkPage->linkAt($rpt->x, $rpt->y)?->action?->uri === 'https://example.test/rot'
    );
}

$linkPage->setRotation(90);
foreach ([0, 90, 180, 270] as $rot) {
    $reg = $linkPage->render(dpi: 150, region: new Pdfium\Rect(10, 50, 60, 90), rotation: $rot);
    $rpx = $reg->toPixel(35, 70);
    $rpt = $reg->toPage($rpx[0], $rpx[1]);
    var_dump(
        $rpx[0] >= 0 && $rpx[0] < $reg->width() && $rpx[1] >= 0 && $rpx[1] < $reg->height(),
        $linkPage->linkAt($rpt->x, $rpt->y)?->action?->uri === 'https://example.test/rot'
    );
}

$fracBm = $linkPage->render(dpi: 96.5, rotation: 90);
$fpx = $fracBm->toPixel(35, 70);
$fpt = $fracBm->toPage($fpx[0], $fpx[1]);
$fracReg = $linkPage->render(dpi: 96.5, region: new Pdfium\Rect(10, 50, 60, 90), rotation: 90);
$frpx = $fracReg->toPixel(35, 70);
$frpt = $fracReg->toPage($frpx[0], $frpx[1]);
var_dump(
    $linkPage->linkAt($fpt->x, $fpt->y)?->action?->uri === 'https://example.test/rot',
    $linkPage->linkAt($frpt->x, $frpt->y)?->action?->uri === 'https://example.test/rot'
);
?>
--EXPECT--
int(101)
int(101)
int(7)
int(3)
ValueError: Pdfium\Page::render(): Argument #1 ($dpi) must be finite, greater than 0 and at most 2400
ValueError: Pdfium\Page::render(): Argument #1 ($dpi) must be finite, greater than 0 and at most 2400
ValueError: Pdfium\Page::render(): Argument #1 ($dpi) must be finite, greater than 0 and at most 2400
ValueError: Pdfium\Page::render(): Argument #1 ($dpi) must be finite, greater than 0 and at most 2400
ValueError: Pdfium\Page::render(): Argument #1 ($dpi) must be finite, greater than 0 and at most 2400
ValueError: Pdfium\Page::render(): Argument #1 ($dpi) must be finite, greater than 0 and at most 2400
ValueError: Pdfium\Page::render(): Argument #1 ($dpi) must be finite, greater than 0 and at most 2400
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
ValueError: Pdfium\Page::render(): Argument #6 ($rotation) must be 0, 90, 180 or 270
ValueError: Pdfium\Page::render(): Argument #6 ($rotation) must be 0, 90, 180 or 270
ValueError: Pdfium\Page::render(): Argument #6 ($rotation) must be 0, 90, 180 or 270
int(300)
int(400)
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
int(10)
int(30)
ValueError: Pdfium\Page::render(): Argument #2 ($region) needs the whole page at 5000000x3333 pixels, above the 4194304-pixel limit per side for a region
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
