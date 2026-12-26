--TEST--
Document::fromImages() builds PDFs from Bitmaps, JPEG and PNG files, embeds JPEG raw, handles DPI, wrappers and errors
--EXTENSIONS--
pdfium
--INI--
memory_limit=128M
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';
require __DIR__ . '/jpeg.inc';

use Pdfium\Bitmap;
use Pdfium\BitmapFormat;
use Pdfium\Color;
use Pdfium\Document;
use Pdfium\FileException;
use Pdfium\FormatException;

$dir = sys_get_temp_dir() . '/php-pdfium-from-images-' . getmypid();
@mkdir($dir, 0700, true);
$tmpFiles = [];

function solid_bmp(int $w, int $h, BitmapFormat $format, Color $color): Bitmap
{
    if ($format === BitmapFormat::Bgra) {
        $px = pack('CCCC', $color->red, $color->green, $color->blue, $color->alpha);
        return Bitmap::fromPngString(png_build($w, $h, 8, 6, str_repeat("\x00" . str_repeat($px, $w), $h)));
    }
    return Document::create()->addPage((float) $w, (float) $h)->render(dpi: 72, background: $color, format: $format);
}

try {
    $gray = solid_bmp(10, 6, BitmapFormat::Gray, new Color(128, 128, 128));
    $bgr = solid_bmp(12, 8, BitmapFormat::Bgr, new Color(220, 40, 20));
    $bgra = solid_bmp(14, 10, BitmapFormat::Bgra, new Color(255, 0, 0, 128));
    $jpegBmp = solid_bmp(16, 12, BitmapFormat::Bgr, new Color(0, 200, 50));
    $jpegBytes = $jpegBmp->toJpeg(95);

    $pngOpaqueBmp = solid_bmp(18, 14, BitmapFormat::Bgr, new Color(20, 60, 210));
    $pngOpaqueBytes = $pngOpaqueBmp->toPng();

    $pngAlphaBmp = solid_bmp(20, 16, BitmapFormat::Bgra, new Color(255, 0, 0, 128));
    $pngAlphaBytes = $pngAlphaBmp->toPng();

    $jpgPath = "$dir/green.jpg";
    $pngPath = "$dir/blue.png";
    $pngAlphaPath = "$dir/alpha.png";
    $emptyPath = "$dir/empty.bin";
    $textPath = "$dir/text.txt";
    $gifPath = "$dir/fake.gif";
    $badJpgPath = "$dir/bad.jpg";
    $badPngPath = "$dir/bad.png";
    $hugePngPath = "$dir/huge.png";
    $tooWideJpgPath = "$dir/too-wide.jpg";
    $hugeJpgPath = "$dir/huge.jpg";
    $largePngPath = "$dir/large.png";

    $tmpFiles = [
        $jpgPath, $pngPath, $pngAlphaPath, $emptyPath, $textPath,
        $gifPath, $badJpgPath, $badPngPath, $hugePngPath, $tooWideJpgPath, $hugeJpgPath, $largePngPath,
    ];

    file_put_contents($jpgPath, $jpegBytes);
    file_put_contents($pngPath, $pngOpaqueBytes);
    file_put_contents($pngAlphaPath, $pngAlphaBytes);
    file_put_contents($emptyPath, '');
    file_put_contents($textPath, 'not an image at all');
    file_put_contents($gifPath, "GIF89a\x01\x00\x01\x00\x00\x00\x00;");
    file_put_contents($badJpgPath, "\xFF\xD8\xFFgarbage");
    file_put_contents($badPngPath, "\x89PNG\r\n\x1A\ngarbage");
    file_put_contents($hugePngPath, png_build(65501, 1, 8, 2, ''));
    file_put_contents($tooWideJpgPath, patch_jpeg_sof($jpegBytes, 1, 65501));
    file_put_contents($hugeJpgPath, patch_jpeg_sof($jpegBytes, 10001, 10001));

    $large = solid_bmp(1500, 1500, BitmapFormat::Bgr, new Color(0, 0, 0));
    file_put_contents($largePngPath, $large->toPng());
    unset($large);

    echo "-- single page default dpi\n";
    $single = Document::fromImages([$bgr]);
    var_dump(
        $single->pageCount(),
        $single->pageSize(0)->width,
        $single->pageSize(0)->height,
        $single->version(),
        $single->hasValidCrossReferenceTable(),
        $single->trailerEnds(),
        $single->isLinearized(),
    );

    echo "-- multi page mixed sources with associative keys\n";
    $bgrx = solid_bmp(2, 2, BitmapFormat::Bgrx, new Color(0x20, 0xC8, 0x10));
    $mixed = Document::fromImages([
        'gray' => $gray,
        'bgr' => $bgr,
        'bgra' => $bgra,
        'jpeg' => $jpgPath,
        'png' => $pngPath,
        5 => $pngAlphaPath,
        'bgrx' => $bgrx,
    ]);
    var_dump($mixed->pageCount());
    for ($i = 0; $i < $mixed->pageCount(); $i++) {
        $sz = $mixed->pageSize($i);
        echo "p$i: {$sz->width}x{$sz->height}\n";
    }

    // Check rendered pixels (including alpha over blue background)
    $blueBg = new Color(0, 0, 255);
    echo 'gray px: ', pixel_rgba($mixed->page(0)->render(72), 5, 3), "\n";
    echo 'bgr px: ', pixel_rgba($mixed->page(1)->render(72), 6, 4), "\n";
    $bgraPx = rgba_tuple($mixed->page(2)->render(72, background: $blueBg), 7, 5);
    echo 'bgra over blue: ', is_half_red_over_blue($bgraPx) ? 'ok' : implode(',', $bgraPx), "\n";
    $jpgPx = rgba_tuple($mixed->page(3)->render(72), 8, 6);
    echo 'jpeg px: ', ($jpgPx[0] < 20 && $jpgPx[1] > 180 && $jpgPx[2] >= 30 && $jpgPx[2] <= 70) ? 'ok' : implode(',', $jpgPx), "\n";
    echo 'png px: ', pixel_rgba($mixed->page(4)->render(72), 9, 7), "\n";
    $pngAlphaPx = rgba_tuple($mixed->page(5)->render(72, background: $blueBg), 10, 8);
    echo 'png alpha over blue: ', is_half_red_over_blue($pngAlphaPx) ? 'ok' : implode(',', $pngAlphaPx), "\n";
    echo 'bgrx px: ', pixel_rgba($mixed->page(6)->render(72), 1, 1), "\n";

    // JPEG passthrough without re-encoding
    $jObj = $mixed->page(3)->images()[0];
    var_dump($jObj->filters(), $jObj->rawData() === $jpegBytes);

    // Round-trip through toString() + reopen
    $re = Document::fromString($mixed->toString());
    var_dump($re->pageCount());
    $reJ = $re->page(3)->images()[0];
    var_dump($reJ->filters(), $reJ->rawData() === $jpegBytes);
    echo 're gray px: ', pixel_rgba($re->page(0)->render(72), 5, 3), "\n";
    echo 're png px: ', pixel_rgba($re->page(4)->render(72), 9, 7), "\n";
    $rePngAlpha = rgba_tuple($re->page(5)->render(72, background: $blueBg), 10, 8);
    echo 're png alpha over blue: ', is_half_red_over_blue($rePngAlpha) ? 'ok' : implode(',', $rePngAlpha), "\n";

    echo "-- custom dpi\n";
    $dpi144 = Document::fromImages([$bgr, $jpgPath], 144.0);
    echo sprintf("144 p0: %gx%g\n", $dpi144->pageSize(0)->width, $dpi144->pageSize(0)->height);
    echo sprintf("144 p1: %gx%g\n", $dpi144->pageSize(1)->width, $dpi144->pageSize(1)->height);

    $dpi300 = Document::fromImages([solid_bmp(300, 600, BitmapFormat::Gray, new Color(0, 0, 0))], 300.0);
    echo sprintf("300 p0: %gx%g\n", $dpi300->pageSize(0)->width, $dpi300->pageSize(0)->height);

    echo "-- validation errors\n";
    expect_throws('empty images', ValueError::class, fn() => Document::fromImages([]), 'must not be empty');
    expect_throws('int element', TypeError::class, fn() => Document::fromImages([123]), 'Pdfium\\Bitmap or string, int given');
    expect_throws('null element', TypeError::class, fn() => Document::fromImages([null]), 'Pdfium\\Bitmap or string, null given');
    expect_throws('object element', TypeError::class, fn() => Document::fromImages([new stdClass()]), 'Pdfium\\Bitmap or string, stdClass given');
    expect_throws('second bad element', TypeError::class, fn() => Document::fromImages([$bgr, 123]), 'Pdfium\\Bitmap or string, int given');
    expect_throws('empty path', ValueError::class, fn() => Document::fromImages(['']), 'must not contain an empty path');
    expect_throws('second empty path', ValueError::class, fn() => Document::fromImages([$bgr, '']), 'must not contain an empty path');
    expect_throws('null byte path', ValueError::class, fn() => Document::fromImages(["a\0b"]), 'null byte');
    expect_throws('dpi 0', ValueError::class, fn() => Document::fromImages([$bgr], 0.0), 'must be finite and greater than 0');
    expect_throws('dpi -72', ValueError::class, fn() => Document::fromImages([$bgr], -72.0), 'must be finite and greater than 0');
    expect_throws('dpi NAN', ValueError::class, fn() => Document::fromImages([$bgr], NAN), 'must be finite and greater than 0');
    expect_throws('dpi INF', ValueError::class, fn() => Document::fromImages([$bgr], INF), 'must be finite and greater than 0');
    expect_throws('dpi -INF', ValueError::class, fn() => Document::fromImages([$bgr], -INF), 'must be finite and greater than 0');
    expect_throws('dpi overflow float', ValueError::class, fn() => Document::fromImages([$bgr], 1e-300));
    expect_throws('dpi overflow double', ValueError::class, fn() => Document::fromImages([$bgr], 1e-320));
    expect_throws('dpi underflow float', ValueError::class, fn() => Document::fromImages([$bgr], 1e300));

    echo "-- mid-loop failures\n";
    expect_throws('missing file', FileException::class, fn() => Document::fromImages([$bgr, "$dir/missing.png"]));
    expect_throws('empty file', FormatException::class, fn() => Document::fromImages([$bgr, $emptyPath]));
    expect_throws('plain text', FormatException::class, fn() => Document::fromImages([$bgr, $textPath]));
    expect_throws('gif header', FormatException::class, fn() => Document::fromImages([$bgr, $gifPath]));
    expect_throws('corrupt jpeg', FormatException::class, fn() => Document::fromImages([$bgr, $badJpgPath]));
    expect_throws('corrupt png', FormatException::class, fn() => Document::fromImages([$bgr, $badPngPath]));
    expect_throws('oversized png', FormatException::class, fn() => Document::fromImages([$bgr, $hugePngPath]));
    expect_throws('oversized jpeg', FormatException::class, fn() => Document::fromImages([$bgr, $tooWideJpgPath]));

    echo "-- raw JPEG passthrough allows > 100,000,000 pixels, progressive and CMYK\n";
    $hugeJpgBytes = file_get_contents($hugeJpgPath);
    $hugeDoc = Document::fromImages([$hugeJpgPath]);
    $hugeObj = $hugeDoc->page(0)->images()[0];
    var_dump($hugeObj->pixelWidth(), $hugeObj->pixelHeight(), $hugeObj->rawData() === $hugeJpgBytes);

    $progJpeg = make_prog_gray_jpeg(180);
    $cmykJpeg = make_cmyk_jpeg(200, 100, 50, 25);
    $extraDoc = Document::fromImages([
        'data://image/jpeg;base64,' . base64_encode($progJpeg),
        'data://image/jpeg;base64,' . base64_encode($cmykJpeg),
    ]);
    $ep0 = $extraDoc->page(0);
    $ep1 = $extraDoc->page(1);
    var_dump(
        $ep0->images()[0]->rawData() === $progJpeg,
        pixel_rgba($ep0->render(72), 0, 0),
        $ep1->images()[0]->rawData() === $cmykJpeg,
        $ep1->images()[0]->metadata()->colorSpace->name,
    );

    expect_oom('tight memory png', fn() => Document::fromImages([$bgr, $largePngPath]), 'decoding the PNG', 3 << 20, match: 'ok');

    echo "-- stream wrappers and open_basedir\n";
    $jpgUri = 'data://image/jpeg;base64,' . base64_encode($jpegBytes);
    $pngUri = 'data://image/png;base64,' . base64_encode($pngOpaqueBytes);
    $wrapped = Document::fromImages([$jpgUri, $pngUri]);
    var_dump($wrapped->pageCount(), $wrapped->page(0)->images()[0]->rawData() === $jpegBytes);
    echo 'wrapped png px: ', pixel_rgba($wrapped->page(1)->render(72), 9, 7), "\n";

    echo "-- referenced elements mutated by stream wrapper\n";
    $GLOBALS['mutPng'] = $pngOpaqueBytes;
    $mutWrapper = new class {
        public $context;
        private string $data = '';
        private int $pos = 0;

        public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
        {
            if (parse_url($path, PHP_URL_HOST) === 'fail') {
                $GLOBALS['mutPath'] = str_repeat('x', 128);
                return false;
            }
            $this->data = $GLOBALS['mutPng'];
            $GLOBALS['mutPath'] = 'replaced';
            $GLOBALS['mutBmp'] = 123;
            $GLOBALS['mutSecondPath'] = '';
            return true;
        }

        public function stream_read(int $count): string
        {
            $chunk = substr($this->data, $this->pos, $count);
            $this->pos += strlen($chunk);
            return $chunk;
        }

        public function stream_eof(): bool
        {
            return $this->pos >= strlen($this->data);
        }

        public function stream_stat(): array|false
        {
            return ['size' => strlen($this->data)];
        }
    };
    stream_wrapper_register('pdfiummut', $mutWrapper::class);
    try {
        $GLOBALS['mutPath'] = 'pdfiummut://fail/' . str_repeat('a', 64);
        expect_throws('mutated failing path', FileException::class, fn() => Document::fromImages([&$GLOBALS['mutPath']]), 'pdfiummut://fail/' . str_repeat('a', 64));

        $GLOBALS['mutPath'] = 'pdfiummut://ok/first';
        $GLOBALS['mutBmp'] = $bgr;
        $GLOBALS['mutSecondPath'] = $jpgPath;
        $snap = Document::fromImages([&$GLOBALS['mutPath'], &$GLOBALS['mutBmp'], &$GLOBALS['mutSecondPath']]);
        var_dump($snap->pageCount(), $snap->page(2)->images()[0]->rawData() === $jpegBytes);
        echo 'snap png px: ', pixel_rgba($snap->page(0)->render(72), 9, 7), "\n";
        echo 'snap bgr px: ', pixel_rgba($snap->page(1)->render(72), 6, 4), "\n";
    } finally {
        stream_wrapper_unregister('pdfiummut');
        unset($GLOBALS['mutPng'], $GLOBALS['mutPath'], $GLOBALS['mutBmp'], $GLOBALS['mutSecondPath']);
    }

    ini_set('open_basedir', $dir);
    $allowed = Document::fromImages([$jpgPath, $pngPath]);
    var_dump($allowed->pageCount());
    expect_throws('open_basedir blocked', FileException::class, fn() => Document::fromImages([$bgr, '/etc/hostname']));
} finally {
    foreach ($tmpFiles as $f) {
        @unlink($f);
    }
    @rmdir($dir);
}
?>
--EXPECT--
-- single page default dpi
int(1)
float(12)
float(8)
NULL
bool(false)
array(0) {
}
NULL
-- multi page mixed sources with associative keys
int(7)
p0: 10x6
p1: 12x8
p2: 14x10
p3: 16x12
p4: 18x14
p5: 20x16
p6: 2x2
gray px: 128,128,128,255
bgr px: 220,40,20,255
bgra over blue: ok
jpeg px: ok
png px: 20,60,210,255
png alpha over blue: ok
bgrx px: 32,200,16,255
array(1) {
  [0]=>
  string(9) "DCTDecode"
}
bool(true)
int(7)
array(1) {
  [0]=>
  string(9) "DCTDecode"
}
bool(true)
re gray px: 128,128,128,255
re png px: 20,60,210,255
re png alpha over blue: ok
-- custom dpi
144 p0: 6x4
144 p1: 8x6
300 p0: 72x144
-- validation errors
empty images: ok
int element: ok
null element: ok
object element: ok
second bad element: ok
empty path: ok
second empty path: ok
null byte path: ok
dpi 0: ok
dpi -72: ok
dpi NAN: ok
dpi INF: ok
dpi -INF: ok
dpi overflow float: ok
dpi overflow double: ok
dpi underflow float: ok
-- mid-loop failures
missing file: ok
empty file: ok
plain text: ok
gif header: ok
corrupt jpeg: ok
corrupt png: ok
oversized png: ok
oversized jpeg: ok
-- raw JPEG passthrough allows > 100,000,000 pixels, progressive and CMYK
int(10001)
int(10001)
bool(true)
bool(true)
string(15) "180,180,180,255"
bool(true)
string(10) "DeviceCmyk"
tight memory png: ok
-- stream wrappers and open_basedir
int(2)
bool(true)
wrapped png px: 20,60,210,255
-- referenced elements mutated by stream wrapper
mutated failing path: ok
int(3)
bool(true)
snap png px: 20,60,210,255
snap bgr px: 220,40,20,255
int(2)
open_basedir blocked: ok
