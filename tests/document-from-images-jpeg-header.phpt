--TEST--
Document::fromImages() and Page::drawImage() embed a JPEG file PDFium can read as it is, and throw FormatException for one it cannot
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/jpeg.inc';

use Pdfium\Document;
use Pdfium\FormatException;

$file = tempnam(sys_get_temp_dir(), 'pdfium-jpeg-header-');
$header = make_jpeg_header(1, 1);
$cases = [
    'progressive' => make_prog_gray_jpeg(180),
    'cmyk' => make_cmyk_jpeg(1, 2, 3, 4),
    'widest' => make_jpeg_header(65500, 1),
    'lossless' => make_jpeg_header(1, 1, 0xC3),
    'garbage' => "\xFF\xD8\xFFgarbage",
    'too wide' => make_jpeg_header(65501, 1),
    'no width' => make_jpeg_header(0, 1),
    'no height' => make_jpeg_header(1, 0),
    'hierarchical' => make_jpeg_header(1, 1, 0xC5),
    'cut before the scan' => substr($header, 0, strpos($header, "\xFF\xDA")),
];
try {
    foreach ($cases as $name => $jpeg) {
        file_put_contents($file, $jpeg);
        try {
            $image = Document::fromImages([$file])->page(0)->images()[0];
            echo "$name: {$image->pixelWidth()}x{$image->pixelHeight()} ",
                $image->rawData() === $jpeg ? 'embedded as it is' : 'changed', "\n";
        } catch (FormatException $e) {
            echo "$name: {$e->getMessage()}\n";
        }
    }

    $page = Document::create()->addPage(100, 100);
    file_put_contents($file, $cases['garbage']);
    try {
        $page->drawImage($file, 0, 0);
    } catch (FormatException $e) {
        echo "drawImage: {$e->getMessage()}\n";
    }
    file_put_contents($file, $cases['progressive']);
    $page->drawImage($file, 0, 0);
    var_dump(count($page->images()));
} finally {
    unlink($file);
}
?>
--EXPECT--
progressive: 1x1 embedded as it is
cmyk: 1x1 embedded as it is
widest: 65500x1 embedded as it is
lossless: 1x1 embedded as it is
garbage: Cannot load JPEG image
too wide: Cannot load JPEG image
no width: Cannot load JPEG image
no height: Cannot load JPEG image
hierarchical: Cannot load JPEG image
cut before the scan: Cannot load JPEG image
drawImage: Cannot load JPEG image
int(1)
