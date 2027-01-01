--TEST--
Page::render(maxWidth:, maxHeight:) scales the page or region to fit in pixels, up or down, after rotation; refuses $dpi beside them, sizes out of range and images over the limits
--EXTENSIONS--
pdfium
zlib
--SKIPIF--
<?php if (!Pdfium\PNG_SUPPORT) die('skip needs PNG support'); ?>
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';

$size = fn(Pdfium\Bitmap $b) => $b->width() . 'x' . $b->height();
$load = fn($w, $h, $content = '') => Pdfium\Document::fromString(page_pdf($w, $h, $content))->page(0);
$page = $load(200, 100, '1 0 0 rg 0 80 20 20 re f');

echo "-- fit\n";
echo $size($page->render(maxWidth: 400)), "\n";
echo $size($page->render(maxHeight: 400)), "\n";
echo $size($page->render(maxWidth: 400, maxHeight: 400)), "\n";
echo $size($page->render(maxWidth: 400, maxHeight: 50)), "\n";
echo $size($page->render(maxWidth: 1, maxHeight: 1)), "\n";
echo $size($load(10, 10)->render(maxWidth: 400)), "\n";

echo "-- default and null dpi\n";
echo $size($page->render()), ' ', $size($page->render(null)), ' ', $size($page->render(dpi: null, maxWidth: null, maxHeight: null)), "\n";

echo "-- rotation\n";
foreach ([0, 90, 180, 270] as $rotation) {
    echo $size($page->render(rotation: $rotation, maxWidth: 300, maxHeight: 300)), "\n";
}
$turned = Pdfium\Document::fromFile(__DIR__ . '/fixtures/rotated.pdf')->page(0);
echo $turned->width(), 'x', $turned->height(), ' ', $size($turned->render(maxWidth: 100)), ' ', $size($turned->render(rotation: 90, maxWidth: 100)), "\n";

echo "-- region\n";
$region = new Pdfium\Rect(0, 80, 40, 100);
echo $size($page->render(region: $region, maxWidth: 100)), ' ', $size($page->render(region: $region, rotation: 90, maxWidth: 100)), "\n";
echo $size($turned->render(region: new Pdfium\Rect(50, 100, 150, 150), maxHeight: 100)), "\n";

echo "-- page with a side of 0: that side's limit is ignored\n";
$flat = fn($crop) => Pdfium\Document::fromString(str_replace('/MediaBox', "/CropBox [$crop] /MediaBox", page_pdf(200, 100, "")))->page(0);
foreach (['200 0 300 100', '0 100 200 200'] as $crop) {
    $p = $flat($crop);
    echo $p->width(), 'x', $p->height(), ':';
    foreach ([[], ['maxWidth' => 400], ['maxHeight' => 400], ['maxWidth' => 400, 'maxHeight' => 400], ['rotation' => 90, 'maxWidth' => 400], ['rotation' => 90, 'maxHeight' => 400]] as $args) {
        echo ' ', $size($p->render(...$args));
    }
    echo "\n";
}

echo "-- pixels\n";
$full = $page->render(maxWidth: 400);
$png = png_decode($full->toPng());
var_dump(png_pixel($png, 20, 20) === [255, 0, 0], png_pixel($png, 60, 20) === [255, 255, 255]);
var_dump($full->pixels() === $page->render(dpi: 144)->pixels());
echo json_encode($full->toPixel(100, 50)), "\n";
$png = png_decode($page->render(region: $region, maxWidth: 400)->toPng());
var_dump(png_pixel($png, 100, 100) === [255, 0, 0], png_pixel($png, 300, 100) === [255, 255, 255]);

echo "-- never over, and one side exact\n";
$bad = 0;
foreach ([[595.28, 841.89], [612, 792], [841.89, 595.28], [333.33, 77.7], [0.7, 1300.1]] as [$w, $h]) {
    $odd = Pdfium\Document::create()->addPage($w, $h);
    $part = new Pdfium\Rect($w * 0.13, $h * 0.21, $w * 0.77, $h * 0.93);
    for ($max = 1; $max <= 260; $max += 7) {
        foreach ([null, $part] as $area) {
            $b = $odd->render(region: $area, maxWidth: $max, maxHeight: $max + 3);
            $over = $b->width() > $max || $b->height() > $max + 3;
            $bad += $over || ($b->width() !== $max && $b->height() !== $max + 3);
        }
    }
}
var_dump($bad);

echo "-- refused\n";
$thin = $load(10, 14400);
foreach ([
    fn() => $page->render(dpi: 72, maxWidth: 100),
    fn() => $page->render(dpi: 150.0, maxHeight: 100),
    fn() => $page->render(maxWidth: 0),
    fn() => $page->render(maxWidth: 65501),
    fn() => $page->render(maxHeight: -1),
    fn() => $page->render(maxHeight: PHP_INT_MAX),
    fn() => $thin->render(maxWidth: 100),
    fn() => $thin->render(maxWidth: 100, maxHeight: 65500) && print("fits\n"),
    fn() => $load(14400, 10)->render(maxHeight: 100),
    fn() => $load(100, 100)->render(maxWidth: 20000, maxHeight: 20000),
    fn() => $load(100, 100)->render(region: new Pdfium\Rect(0, 0, 50, 50), maxHeight: 20000),
    fn() => $load(100, 100)->render(region: new Pdfium\Rect(0, 0, 0.001, 0.001), maxWidth: 100),
    fn() => $page->render(region: new Pdfium\Rect(300, 300, 400, 400), maxWidth: 100),
] as $fn) {
    try { $fn(); } catch (ValueError $e) { echo $e->getMessage(), "\n"; }
}
?>
--EXPECT--
-- fit
400x200
800x400
400x200
100x50
1x1
400x400
-- default and null dpi
417x208 417x208 417x208
-- rotation
300x150
150x300
300x150
150x300
400x300 100x75 100x133
-- region
100x50 100x200
50x100
-- page with a side of 0: that side's limit is ignored
0x100: 1x208 1x208 1x400 1x400 400x1 208x1
200x0: 417x1 400x1 417x1 400x1 1x417 1x400
-- pixels
bool(true)
bool(true)
bool(true)
[200,100]
bool(true)
bool(true)
-- never over, and one side exact
int(0)
-- refused
Pdfium\Page::render(): Argument #1 ($dpi) must be null when $maxWidth or $maxHeight is given
Pdfium\Page::render(): Argument #1 ($dpi) must be null when $maxWidth or $maxHeight is given
Pdfium\Page::render(): Argument #11 ($maxWidth) must be between 1 and 65500
Pdfium\Page::render(): Argument #11 ($maxWidth) must be between 1 and 65500
Pdfium\Page::render(): Argument #12 ($maxHeight) must be between 1 and 65500
Pdfium\Page::render(): Argument #12 ($maxHeight) must be between 1 and 65500
Pdfium\Page::render(): Argument #11 ($maxWidth) renders the page at 100x144000 pixels, above the 65500-pixel limit per side
fits
Pdfium\Page::render(): Argument #12 ($maxHeight) renders the page at 144000x100 pixels, above the 65500-pixel limit per side
Pdfium\Page::render(): Argument #11 ($maxWidth) renders the page at 20000x20000 pixels, above the 100000000-pixel ceiling
Pdfium\Page::render(): Argument #12 ($maxHeight) renders the region at 20000x20000 pixels, above the 100000000-pixel ceiling
Pdfium\Page::render(): Argument #2 ($region) needs the whole page at 10000000x10000000 pixels, above the 4194304-pixel limit per side for a region
Pdfium\Page::render(): Argument #2 ($region) must overlap the page
