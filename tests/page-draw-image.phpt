--TEST--
Page::drawImage() places a Bitmap or a JPEG/PNG file at its pixel size or a given size, rotates it, keeps JPEG bytes and transparency, and rejects bad input
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (!Pdfium\PNG_SUPPORT) die('skip needs PNG support'); ?>
<?php if (!Pdfium\JPEG_SUPPORT) die('skip needs JPEG support'); ?>
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';

use Pdfium\Bitmap;
use Pdfium\Color;
use Pdfium\Document;
use Pdfium\Rect;

$dir = sys_get_temp_dir() . '/php-pdfium-draw-image-' . getmypid();
@mkdir($dir, 0700, true);

function at(Pdfium\Page $page, int $x, int $y): string
{
    return pixel_rgba($page->render(dpi: 72), $x, 99 - $y);
}
function near(Pdfium\Page $page, int $x, int $y, array $rgb): bool
{
    $px = rgba_tuple($page->render(dpi: 72), $x, 99 - $y);
    return max(abs($px[0] - $rgb[0]), abs($px[1] - $rgb[1]), abs($px[2] - $rgb[2])) <= 4;
}
function failure(callable $fn): string
{
    try {
        $fn();
    } catch (Throwable $e) {
        return $e::class . ': ' . $e->getMessage();
    }
    return 'did not throw';
}

$red = Document::create()->addPage(20, 10)->render(dpi: 72, background: new Color(255, 0, 0));

try {
    echo "-- sizes\n";
    [$doc, $page] = blank_page();
    $page->drawImage($red, 10, 10);
    echo rect($page->images()[0]->bounds()), "\n";
    $page->drawImage($red, 0, 50, width: 40);
    echo rect($page->images()[1]->bounds()), "\n";
    $page->drawImage($red, 50, 0, height: 20);
    echo rect($page->images()[2]->bounds()), "\n";
    $page->drawImage($red, 50, 50, 7, 30);
    echo rect($page->images()[3]->bounds()), "\n";
    echo at($page, 15, 15), ' ', at($page, 35, 15), "\n";
    $re = reopen($doc)->page(0);
    echo count($re->images()), ' ', rect($re->images()[3]->bounds()), ' ', at($re, 15, 15), ' ', at($re, 52, 75), "\n";

    echo "-- rotation\n";
    $halves = Bitmap::fromPngString(png_build(20, 10, 8, 2,
        str_repeat("\x00" . str_repeat("\xFF\x00\x00", 10) . str_repeat("\x00\x00\xFF", 10), 10)));
    [$doc, $page] = blank_page();
    $page->drawImage($halves, 50, 50, rotation: 90);
    echo rect($page->images()[0]->bounds()), "\n";
    echo at($page, 55, 45), ' ', at($page, 55, 35), "\n";
    $page->drawImage($red, 50, 50, rotation: -180);
    echo rect($page->images()[1]->bounds()), "\n";

    echo "-- alpha and order\n";
    $half = "$dir/half.png";
    file_put_contents($half, png_build(20, 20, 8, 6, str_repeat("\x00" . str_repeat("\xFF\x00\x00\x80", 20), 20)));
    [$doc, $page] = blank_page();
    $page->drawRect(new Rect(0, 0, 100, 100), new Color(0, 0, 255));
    $page->drawImage($half, 10, 10);
    $page->drawImage($red, 60, 60, under: true);
    foreach ([$page, reopen($doc)->page(0)] as $p) {
        echo is_half_red_over_blue(rgba_tuple($p->render(dpi: 72), 20, 79)) ? 'blended' : at($p, 20, 20), ' ',
            at($p, 65, 65), "\n";
    }

    echo "-- bitmap with alpha\n";
    $source = Document::create()->addPage(20, 20);
    $source->drawRect(new Rect(0, 0, 10, 20), new Color(255, 0, 0, 128));
    foreach ([$source->render(dpi: 72, transparent: true), Bitmap::fromPngString(file_get_contents($half))] as $bitmap) {
        [$doc, $page] = blank_page();
        $page->drawRect(new Rect(0, 0, 100, 100), new Color(0, 0, 255));
        $page->drawImage($bitmap, 10, 10);
        foreach ([$page, reopen($doc)->page(0)] as $p) {
            var_dump(is_half_red_over_blue(rgba_tuple($p->render(dpi: 72), 15, 84)));
            echo at($p, 25, 15), "\n";
        }
    }

    echo "-- gray bitmap\n";
    $gray = Document::create()->addPage(10, 10)->render(dpi: 72, background: new Color(100, 150, 200), format: Pdfium\BitmapFormat::Gray);
    [$doc, $page] = blank_page();
    $page->drawImage($gray, 10, 10);
    echo at($page, 15, 15), ' ', at(reopen($doc)->page(0), 15, 15), "\n";

    echo "-- copy refusal\n";
    [$doc, $a] = blank_page();
    $b = $doc->page(0);
    $a->drawRect(new Rect(0, 0, 10, 10), new Color(0, 0, 0));
    echo failure(fn () => $b->drawImage($red, 0, 0)), "\n";

    echo "-- jpeg\n";
    $jpeg = Document::create()->addPage(16, 12)->render(dpi: 72, background: new Color(0, 200, 50))->toJpeg(95);
    $jpg = "$dir/green.jpg";
    file_put_contents($jpg, $jpeg);
    [$doc, $page] = blank_page();
    $page->drawImage($jpg, 10, 10);
    foreach ([$page, reopen($doc)->page(0)] as $p) {
        $img = $p->images()[0];
        echo rect($img->bounds()), ' ', json_encode($img->filters()), ' ';
        var_dump($img->rawData() === $jpeg && near($p, 15, 15, [0, 200, 50]));
    }

    $tiff = "II\x2A\x00\x08\x00\x00\x00\x01\x00\x12\x01\x03\x00\x01\x00\x00\x00\x06\x00\x00\x00\x00\x00\x00\x00";
    $app1 = "Exif\x00\x00" . $tiff;
    $exif = "\xFF\xD8\xFF\xE1" . pack('n', strlen($app1) + 2) . $app1 . substr($jpeg, 2);
    [$doc, $page] = blank_page();
    $page->drawImage('data://image/jpeg;base64,' . base64_encode($exif), 0, 0);
    $img = reopen($doc)->page(0)->images()[0];
    echo $img->pixelWidth(), 'x', $img->pixelHeight(), ' ', rect($img->bounds()), "\n";
    var_dump($img->rawData() === $exif);

    echo "-- file errors\n";
    file_put_contents("$dir/empty.bin", '');
    file_put_contents("$dir/fake.gif", "GIF89a\x01\x00\x01\x00\x00\x00\x00;");
    file_put_contents("$dir/bad.jpg", "\xFF\xD8\xFF\xE0 not a jpeg");
    file_put_contents("$dir/bad.png", "\x89PNG\r\n\x1a\n not a png");
    [$doc, $page] = blank_page();
    foreach (['missing.png', 'empty.bin', 'fake.gif', 'bad.jpg', 'bad.png'] as $name) {
        $path = "$dir/$name";
        $drawn = failure(fn () => $page->drawImage($path, 0, 0));
        echo $name, ': ', strtok($drawn, ':'), ' ';
        var_dump($drawn === failure(fn () => Document::fromImages([$path])));
    }

    echo "-- argument errors\n";
    $tall = Document::create()->addPage(10, 20)->render(dpi: 72);
    foreach ([
        fn () => $page->drawImage($red, 0, 0, width: 0),
        fn () => $page->drawImage($red, 0, 0, height: -1),
        fn () => $page->drawImage($red, 0, 0, width: 1e-46),
        fn () => $page->drawImage($red, NAN, 0),
        fn () => $page->drawImage($red, 0, 1e39),
        fn () => $page->drawImage($red, 0, 0, rotation: INF),
        fn () => $page->drawImage($tall, 0, 0, width: 3e38),
        fn () => $page->drawImage($red, 0, 0, height: 3e38),
        fn () => $page->drawImage($red, 0, 0, width: 1e-45),
        fn () => $page->drawImage($tall, 0, 0, height: 1e-45),
        fn () => $page->drawImage('', 0, 0),
        fn () => $page->drawImage("a\0b", 0, 0),
        fn () => $page->drawImage(new stdClass(), 0, 0),
    ] as $call) {
        echo failure($call), "\n";
    }
    var_dump(count($page->images()));

    echo "-- rejected alpha bitmap leaves saved pdf unchanged\n";
    [$doc2, $p2] = blank_page();
    $before = strlen($doc2->toString());
    $alphaTall = Document::create()->addPage(10, 20)->render(dpi: 72, transparent: true);
    echo failure(fn () => $p2->drawImage($alphaTall, 0, 0, width: 3e38)), "\n";
    var_dump(strlen($doc2->toString()) === $before, count($p2->images()));

    echo "-- page deleted or flattened while the file is read\n";
    class OnOpen
    {
        public static Closure $onOpen;
        public static string $data;
        public $context;
        private int $pos = 0;
        public function stream_open($path, $mode, $options, &$opened): bool
        {
            (self::$onOpen)();
            return true;
        }
        public function stream_read(int $count): string
        {
            $chunk = substr(self::$data, $this->pos, $count);
            $this->pos += strlen($chunk);
            return $chunk;
        }
        public function stream_eof(): bool
        {
            return $this->pos >= strlen(self::$data);
        }
        public function stream_stat(): array|false
        {
            return false;
        }
    }
    stream_wrapper_register('onopen', OnOpen::class);
    OnOpen::$data = $jpeg;
    [$doc, $page] = blank_page();
    OnOpen::$onOpen = fn () => $doc->deletePage(0);
    echo failure(fn () => $page->drawImage('onopen://x.jpg', 0, 0)), "\n";
    var_dump($doc->pageCount());

    [$doc, $page] = blank_page();
    $page->addAnnotation('Text', new Rect(0, 0, 10, 10));
    OnOpen::$onOpen = fn () => $page->flatten();
    $page->drawImage('onopen://x.jpg', 5, 5);
    echo rect($page->images()[0]->bounds()), ' ', rect(reopen($doc)->page(0)->images()[0]->bounds()), "\n";
} finally {
    array_map(unlink(...), glob("$dir/*"));
    rmdir($dir);
}
?>
--EXPECT--
-- sizes
10 10 30 20
0 50 40 70
50 0 90 20
50 50 57 80
255,0,0,255 255,255,255,255
4 50 50 57 80 255,0,0,255 255,0,0,255
-- rotation
50 30 60 50
255,0,0,255 0,0,255,255
30 40 50 50
-- alpha and order
blended 0,0,255,255
blended 0,0,255,255
-- bitmap with alpha
bool(true)
0,0,255,255
bool(true)
0,0,255,255
bool(true)
128,0,127,255
bool(true)
128,0,127,255
-- gray bitmap
141,141,141,255 141,141,141,255
-- copy refusal
Pdfium\PdfiumException: Page 0 has edits through another Page: edit it through that one, or save first
-- jpeg
10 10 26 22 ["DCTDecode"] bool(true)
10 10 26 22 ["DCTDecode"] bool(true)
16x12 0 0 16 12
bool(true)
-- file errors
missing.png: Pdfium\FileException bool(true)
empty.bin: Pdfium\FormatException bool(true)
fake.gif: Pdfium\FormatException bool(true)
bad.jpg: Pdfium\FormatException bool(true)
bad.png: Pdfium\FormatException bool(true)
-- argument errors
ValueError: Pdfium\Page::drawImage(): Argument #4 ($width) must be finite, greater than 0, and fit in a 32-bit float without rounding to 0
ValueError: Pdfium\Page::drawImage(): Argument #5 ($height) must be finite, greater than 0, and fit in a 32-bit float without rounding to 0
ValueError: Pdfium\Page::drawImage(): Argument #4 ($width) must be finite, greater than 0, and fit in a 32-bit float without rounding to 0
ValueError: Pdfium\Page::drawImage(): Argument #2 ($x) must be finite and fit in a 32-bit float
ValueError: Pdfium\Page::drawImage(): Argument #3 ($y) must be finite and fit in a 32-bit float
ValueError: Pdfium\Page::drawImage(): Argument #6 ($rotation) must be finite and fit in a 32-bit float
ValueError: Pdfium\Page::drawImage(): Argument #4 ($width) gives a height that does not fit in a 32-bit float or rounds to 0
ValueError: Pdfium\Page::drawImage(): Argument #5 ($height) gives a width that does not fit in a 32-bit float or rounds to 0
ValueError: Pdfium\Page::drawImage(): Argument #4 ($width) gives a height that does not fit in a 32-bit float or rounds to 0
ValueError: Pdfium\Page::drawImage(): Argument #5 ($height) gives a width that does not fit in a 32-bit float or rounds to 0
ValueError: Pdfium\Page::drawImage(): Argument #1 ($image) must not be empty
ValueError: Pdfium\Page::drawImage(): Argument #1 ($image) must not contain any null bytes
TypeError: Pdfium\Page::drawImage(): Argument #1 ($image) must be of type Pdfium\Bitmap|string, stdClass given
int(0)
-- rejected alpha bitmap leaves saved pdf unchanged
ValueError: Pdfium\Page::drawImage(): Argument #4 ($width) gives a height that does not fit in a 32-bit float or rounds to 0
bool(true)
int(0)
-- page deleted or flattened while the file is read
Pdfium\PdfiumException: The page was deleted from its document
int(0)
5 5 21 17 5 5 21 17
