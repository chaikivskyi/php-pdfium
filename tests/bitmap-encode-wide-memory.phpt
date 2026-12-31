--TEST--
Bitmap::toPng() and toJpeg() throw MemoryException instead of exhausting memory when encoding a wide extracted bitmap
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (!Pdfium\PNG_SUPPORT) die('skip needs PNG support'); ?>
<?php if (!Pdfium\JPEG_SUPPORT) die('skip needs JPEG support'); ?>
--INI--
memory_limit=64M
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\MemoryException;

$width = 100000;
$pixels = str_repeat("\x00\x00\x00", $width);
$pdf = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Resources << /XObject << /Im 5 0 R >> >> /Contents 4 0 R >>',
    stream_obj('q 100 0 0 1 0 0 cm /Im Do Q'),
    stream_obj($pixels, "/Type /XObject /Subtype /Image /Width $width /Height 1 /ColorSpace /DeviceRGB /BitsPerComponent 8 "),
]);

$doc = Document::fromString($pdf);
$bmp = $doc->page(0)->images()[0]->bitmap();
unset($doc, $pixels, $pdf);
// Leave 64 KiB usable headroom after the 2 MiB ZEND_MM_CHUNK_SIZE reserve, smaller than the ~300 KB row buffer.
ini_set('memory_limit', (string) (memory_get_usage(true) + 2 * 1024 * 1024 + 64 * 1024));

foreach (['toPng' => fn() => $bmp->toPng(), 'toJpeg' => fn() => $bmp->toJpeg()] as $name => $call) {
    try {
        $call();
        echo "$name: did not throw\n";
    } catch (MemoryException $e) {
        echo "$name: ", str_starts_with($e->getMessage(), 'Allowed memory size of ') ? 'ok' : $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
toPng: ok
toJpeg: ok
