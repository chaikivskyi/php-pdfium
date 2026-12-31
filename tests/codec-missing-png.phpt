--TEST--
Without PNG support, each method that needs it throws UnsupportedException after checking its arguments, writes no file and leaves the document usable
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (Pdfium\PNG_SUPPORT) die('skip needs a build without PNG support'); ?>
--FILE--
<?php
require __DIR__ . '/jpeg.inc';

use Pdfium\Bitmap;
use Pdfium\Document;

$doc = Document::create();
$page = $doc->addPage(20, 10);
$bmp = $page->render(dpi: 72);
$png = 'data://image/png;base64,' . base64_encode("\x89PNG\r\n\x1a\n");
$existing = tempnam(sys_get_temp_dir(), 'pdfium-codec-png-');
$new = "$existing.png";
$jpeg = "$existing.jpg";
file_put_contents($existing, 'keep');
file_put_contents($jpeg, make_jpeg_header(8, 8));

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
    attempt('toPng', fn() => $bmp->toPng());
    attempt('savePng over a file', fn() => $bmp->savePng($existing));
    attempt('savePng to a new file', fn() => $bmp->savePng($new));
    attempt('fromPngString', fn() => Bitmap::fromPngString("\x89PNG\r\n\x1a\n"));
    attempt('fromImages', fn() => Document::fromImages([$bmp, $jpeg, $png]));
    attempt('drawImage', fn() => $page->drawImage($png, 0, 0));
    var_dump(file_get_contents($existing), file_exists($new));

    echo "-- argument errors come first\n";
    attempt('savePng', fn() => $bmp->savePng(''));
    attempt('fromPngString', fn() => Bitmap::fromPngString(''));

    echo "-- what needs no PNG support still works\n";
    $page->drawImage($bmp, 0, 0);
    var_dump(count(Document::fromString($doc->toString())->page(0)->images()));
    var_dump(Document::fromImages([$bmp, $jpeg])->pageCount());
    var_dump(strlen($bmp->pixels()) === $bmp->stride() * $bmp->height());
} finally {
    foreach ([$existing, $new, $jpeg] as $file) {
        if (file_exists($file)) {
            unlink($file);
        }
    }
}
?>
--EXPECT--
toPng: Pdfium\UnsupportedException: PNG support is not compiled in; rebuild with libpng
savePng over a file: Pdfium\UnsupportedException: PNG support is not compiled in; rebuild with libpng
savePng to a new file: Pdfium\UnsupportedException: PNG support is not compiled in; rebuild with libpng
fromPngString: Pdfium\UnsupportedException: PNG support is not compiled in; rebuild with libpng
fromImages: Pdfium\UnsupportedException: PNG support is not compiled in; rebuild with libpng
drawImage: Pdfium\UnsupportedException: PNG support is not compiled in; rebuild with libpng
string(4) "keep"
bool(false)
-- argument errors come first
savePng: ValueError: Pdfium\Bitmap::savePng(): Argument #1 ($path) must not be empty
fromPngString: ValueError: Pdfium\Bitmap::fromPngString(): Argument #1 ($bytes) must not be empty
-- what needs no PNG support still works
int(1)
int(2)
bool(true)
