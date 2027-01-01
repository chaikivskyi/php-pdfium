--TEST--
save*() and Document::save() turn a failed write into FileException without a notice
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (!Pdfium\PNG_SUPPORT) die('skip needs PNG support'); ?>
<?php if (!Pdfium\JPEG_SUPPORT) die('skip needs JPEG support'); ?>
<?php if (!is_writable('/dev/full')) die('skip /dev/full is not writable'); ?>
--FILE--
<?php
$doc = Pdfium\Document::fromFile(__DIR__ . '/fixtures/tiny.pdf');
$img = $doc->page(0)->render(dpi: 1);
foreach ([fn() => $img->savePng('/dev/full'), fn() => $img->saveJpeg('/dev/full'), fn() => $doc->save('/dev/full')] as $fn) {
    try { $fn(); echo "ok\n"; } catch (Throwable $e) { echo get_class($e), "\n"; }
}
?>
--EXPECT--
Pdfium\FileException
Pdfium\FileException
Pdfium\FileException
