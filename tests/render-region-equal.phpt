--TEST--
Page::render(region:) gives the same pixels as that area of the full render, on a rotated page with an offset crop box and on a form page
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

function pixel_rows(Pdfium\Bitmap $bitmap, int $x, int $y, int $width, int $height): array
{
    $pixels = $bitmap->pixels();
    $stride = $bitmap->stride();
    $bytes = intdiv($stride, $bitmap->width());
    $rows = [];
    for ($row = $y; $row < $y + $height; $row++) {
        $rows[] = substr($pixels, $row * $stride + $x * $bytes, $width * $bytes);
    }
    return $rows;
}

$content = '1 0 0 rg 10 10 50 30 re f 0 1 0 rg 80 40 40 50 re f 0 0 1 rg 150 5 40 20 re f';
$plain = page_pdf(200, 100, $content);
$rotated = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 100] /CropBox [20 10 180 90] /Rotate 90 /Contents 4 0 R >>',
    stream_obj($content),
]);
$form = file_get_contents(__DIR__ . '/fixtures/form.pdf');
$cases = [
    [$plain, new Pdfium\Rect(30, 20, 130, 70), 30, 30, 100, 50],
    [$rotated, new Pdfium\Rect(30, 20, 130, 70), 10, 10, 50, 100],
    [$form, new Pdfium\Rect(50, 580, 450, 700), 50, 92, 400, 120],
];
foreach ($cases as [$pdf, $rect, $x, $y, $w, $h]) {
    foreach ([72, 144] as $dpi) {
        $s = $dpi / 72;
        $page = Pdfium\Document::fromString($pdf)->page(0);
        $full = $page->render(dpi: $dpi);
        $part = $page->render(dpi: $dpi, region: $rect);
        // Compared as raw pixels: decoding PNGs in PHP takes minutes under Valgrind.
        var_dump(
            $part->width() === $w * $s && $part->height() === $h * $s && $part->format() === $full->format()
                && pixel_rows($part, 0, 0, $w * $s, $h * $s) === pixel_rows($full, $x * $s, $y * $s, $w * $s, $h * $s),
        );
    }
}
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
