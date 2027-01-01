--TEST--
Without JPEG support, each method that needs it throws UnsupportedException after checking its arguments and writes no file; JPEG files can still be embedded
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (Pdfium\JPEG_SUPPORT) die('skip needs a build without JPEG support'); ?>
--FILE--
<?php
require __DIR__ . '/jpeg.inc';

use Pdfium\Bitmap;
use Pdfium\Document;

$doc = Document::create();
$page = $doc->addPage(20, 10);
$bmp = $page->render(dpi: 72);
$existing = tempnam(sys_get_temp_dir(), 'pdfium-codec-jpeg-');
$new = "$existing-new.jpg";
$jpeg = "$existing.jpg";
file_put_contents($existing, 'keep');
file_put_contents($jpeg, make_prog_gray_jpeg(180));

function attempt(string $what, callable $call): void
{
    try {
        $call();
        echo "$what: no exception\n";
    } catch (Throwable $e) {
        echo "$what: ", get_class($e), ": {$e->getMessage()}\n";
    }
}

try {
    attempt('toJpeg', fn() => $bmp->toJpeg());
    attempt('saveJpeg over a file', fn() => $bmp->saveJpeg($existing));
    attempt('saveJpeg to a new file', fn() => $bmp->saveJpeg($new));
    attempt('fromJpegString', fn() => Bitmap::fromJpegString("\xFF\xD8\xFF"));
    var_dump(file_get_contents($existing), file_exists($new));

    echo "-- argument errors come first\n";
    attempt('toJpeg', fn() => $bmp->toJpeg(0));
    attempt('saveJpeg', fn() => $bmp->saveJpeg(''));
    attempt('saveJpeg', fn() => $bmp->saveJpeg($new, 101));
    attempt('fromJpegString', fn() => Bitmap::fromJpegString(''));

    echo "-- what needs no JPEG support still works\n";
    $image = Document::fromImages([$jpeg])->page(0)->images()[0];
    var_dump($image->rawData() === file_get_contents($jpeg));
    $page->drawImage($jpeg, 0, 0);
    var_dump($page->images()[0]->rawData() === file_get_contents($jpeg));
} finally {
    foreach ([$existing, $new, $jpeg] as $file) {
        if (file_exists($file)) {
            unlink($file);
        }
    }
}
?>
--EXPECT--
toJpeg: Pdfium\UnsupportedException: JPEG support is not compiled in; rebuild with libjpeg
saveJpeg over a file: Pdfium\UnsupportedException: JPEG support is not compiled in; rebuild with libjpeg
saveJpeg to a new file: Pdfium\UnsupportedException: JPEG support is not compiled in; rebuild with libjpeg
fromJpegString: Pdfium\UnsupportedException: JPEG support is not compiled in; rebuild with libjpeg
string(4) "keep"
bool(false)
-- argument errors come first
toJpeg: ValueError: Pdfium\Bitmap::toJpeg(): Argument #1 ($quality) must be between 1 and 100
saveJpeg: ValueError: Pdfium\Bitmap::saveJpeg(): Argument #1 ($path) must not be empty
saveJpeg: ValueError: Pdfium\Bitmap::saveJpeg(): Argument #2 ($quality) must be between 1 and 100
fromJpegString: ValueError: Pdfium\Bitmap::fromJpegString(): Argument #1 ($bytes) must not be empty
-- what needs no JPEG support still works
bool(true)
bool(true)
