--TEST--
Document::fromImages() and Page::drawImage() embed a lossless JPEG file PDFium draws correctly, and throw FormatException for a lossless or arithmetic-coded one it would draw black
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/jpeg.inc';

use Pdfium\Document;
use Pdfium\FormatException;

$jfif = "\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00";
$adobe = static fn(int $transform): string => "\xFF\xEE\x00\x0EAdobe\x00\x64\x00\x00\x00\x00" . chr($transform);
$rgb = [200, 100, 50];
$cmyk = [200, 100, 50, 10];
$cases = [
    'gray' => make_lossless_jpeg([200]),
    'gray, JFIF' => make_lossless_jpeg([200], app: $jfif),
    'gray, fill bytes before a marker' => make_lossless_jpeg([200], app: "\xFF\xFF" . $jfif),
    'RGB' => make_lossless_jpeg($rgb),
    'RGB, Adobe' => make_lossless_jpeg($rgb, app: $adobe(0)),
    'YCbCr, JFIF' => make_lossless_jpeg($rgb, app: $jfif),
    'YCbCr, Adobe' => make_lossless_jpeg($rgb, app: $adobe(1)),
    'YCCK, Adobe' => make_lossless_jpeg($cmyk, app: $adobe(2)),
    '2-bit' => make_lossless_jpeg([3], 2),
    '4-bit' => make_lossless_jpeg([12], 4),
    '16-bit' => make_lossless_jpeg([51200], 16),
    'arithmetic sequential' => make_jpeg_header(1, 1, 0xC9),
    'arithmetic progressive' => make_jpeg_header(1, 1, 0xCA),
    'arithmetic lossless' => make_lossless_jpeg([200], sof: 0xCB),
];
$file = tempnam(sys_get_temp_dir(), 'pdfium-jpeg-undrawable-');
try {
    foreach ($cases as $name => $jpeg) {
        file_put_contents($file, $jpeg);
        try {
            $pixels = Document::fromImages([$file])->page(0)->render(dpi: 72)->pixels();
            echo "$name: ", implode(' ', array_reverse(unpack('C3', $pixels))), "\n";
        } catch (FormatException $e) {
            echo "$name: {$e->getMessage()}\n";
        }
    }
    file_put_contents($file, $cases['16-bit']);
    $page = Document::create()->addPage(100, 100);
    try {
        $page->drawImage($file, 0, 0);
    } catch (FormatException $e) {
        echo "drawImage: {$e->getMessage()}\n";
    }
    var_dump(count($page->images()));
} finally {
    unlink($file);
}
?>
--EXPECT--
gray: 200 200 200
gray, JFIF: 200 200 200
gray, fill bytes before a marker: 200 200 200
RGB: 200 100 50
RGB, Adobe: 200 100 50
YCbCr, JFIF: Cannot load JPEG image: PDFium cannot draw this kind of lossless JPEG
YCbCr, Adobe: Cannot load JPEG image: PDFium cannot draw this kind of lossless JPEG
YCCK, Adobe: Cannot load JPEG image: PDFium cannot draw this kind of lossless JPEG
2-bit: Cannot load JPEG image: PDFium cannot draw this kind of lossless JPEG
4-bit: Cannot load JPEG image: PDFium cannot draw this kind of lossless JPEG
16-bit: Cannot load JPEG image: PDFium cannot draw this kind of lossless JPEG
arithmetic sequential: Cannot load JPEG image: PDFium cannot draw arithmetic-coded JPEG
arithmetic progressive: Cannot load JPEG image: PDFium cannot draw arithmetic-coded JPEG
arithmetic lossless: Cannot load JPEG image: PDFium cannot draw arithmetic-coded JPEG
drawImage: Cannot load JPEG image: PDFium cannot draw this kind of lossless JPEG
int(0)
