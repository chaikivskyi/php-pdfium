--TEST--
Bitmap PNG and JPEG decoders handle round-trips, PNG colour types/interlacing, CMYK JPEGs, wrappers, limits and errors
--EXTENSIONS--
pdfium
zlib
--INI--
memory_limit=128M
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';
require __DIR__ . '/jpeg.inc';

function png_adam7_rgb(array $grid): string
{
    $h = count($grid);
    $w = count($grid[0]);
    $passes = [
        [0, 8, 0, 8],
        [0, 8, 4, 8],
        [4, 4, 0, 8],
        [0, 4, 2, 4],
        [2, 4, 0, 2],
        [0, 2, 1, 2],
        [1, 2, 0, 1],
    ];
    $raw = '';
    foreach ($passes as [$y0, $dy, $x0, $dx]) {
        for ($y = $y0; $y < $h; $y += $dy) {
            if ($x0 >= $w) {
                continue;
            }
            $raw .= "\x00";
            for ($x = $x0; $x < $w; $x += $dx) {
                [$r, $g, $b] = $grid[$y][$x];
                $raw .= pack('CCC', $r, $g, $b);
            }
        }
    }
    return png_build($w, $h, 8, 2, $raw, [], 1);
}

class MemImgStream
{
    public static array $files = [];
    private string $data = '';
    private int $pos = 0;
    public mixed $context = null;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        if (!array_key_exists($path, self::$files)) {
            return false;
        }
        $this->data = self::$files[$path];
        $this->pos = 0;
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

    public function stream_stat(): array
    {
        return ['size' => strlen($this->data)];
    }
}

stream_wrapper_register('memimg', MemImgStream::class);

$dir = sys_get_temp_dir() . '/php-pdfium-decode-' . getmypid();
mkdir($dir, 0700, true);
$tmpFiles = [];
$writeTmp = static function (string $name, string $bytes) use ($dir, &$tmpFiles): string {
    $path = "$dir/$name";
    file_put_contents($path, $bytes);
    $tmpFiles[] = $path;
    return $path;
};

try {
    // 1. PNG round-trips for Gray, Bgr, Bgrx (-> Bgr), and Bgra (straight alpha preserved)
    $graySrc = Pdfium\Bitmap::fromPixels(pack('C4', 0, 64, 128, 255), 2, 2, Pdfium\BitmapFormat::Gray);
    $grayPng = $graySrc->toPng();
    $grayDec = Pdfium\Bitmap::fromPngString($grayPng);
    $grayFileDec = Pdfium\Bitmap::fromPngFile($writeTmp('gray.png', $grayPng));
    var_dump(
        $grayDec->format() === Pdfium\BitmapFormat::Gray,
        $grayDec->width() === 2,
        $grayDec->height() === 2,
        $grayDec->stride() === 2,
        $grayDec->pixels() === $graySrc->pixels(),
        $grayDec->toPage(0, 0) === null,
        $grayDec->toPixel(0, 0) === null,
        $grayFileDec->pixels() === $graySrc->pixels(),
    );

    $bgrSrc = Pdfium\Bitmap::fromPixels(pack('C6', 10, 20, 30, 200, 150, 100), 2, 1, Pdfium\BitmapFormat::Bgr);
    $bgrDec = Pdfium\Bitmap::fromPngString($bgrSrc->toPng());
    var_dump(
        $bgrDec->format() === Pdfium\BitmapFormat::Bgr,
        $bgrDec->stride() === 6,
        $bgrDec->pixels() === $bgrSrc->pixels(),
    );

    $bgrxSrc = Pdfium\Bitmap::fromPixels(pack('C8', 11, 22, 33, 99, 44, 55, 66, 0), 2, 1, Pdfium\BitmapFormat::Bgrx);
    $bgrxDec = Pdfium\Bitmap::fromPngString($bgrxSrc->toPng());
    var_dump(
        $bgrxDec->format() === Pdfium\BitmapFormat::Bgr,
        $bgrxDec->stride() === 6,
        $bgrxDec->pixels() === pack('C6', 11, 22, 33, 44, 55, 66),
    );

    $bgraSrc = Pdfium\Bitmap::fromPixels(pack('C8', 10, 20, 30, 64, 100, 150, 200, 0), 2, 1, Pdfium\BitmapFormat::Bgra);
    $bgraDec = Pdfium\Bitmap::fromPngString($bgraSrc->toPng());
    var_dump(
        $bgraDec->format() === Pdfium\BitmapFormat::Bgra,
        $bgraDec->stride() === 8,
        $bgraDec->pixels() === $bgraSrc->pixels(),
        $bgraDec->toPage(0, 0) === null,
        $bgraDec->toPixel(0, 0) === null,
    );

    // 2. Hand-crafted PNGs covering 1/2/4/16-bit gray, 16-bit RGB, palette, tRNS, Gray+Alpha, Adam7
    $g1 = Pdfium\Bitmap::fromPngString(png_build(2, 1, 1, 0, "\x00\x40"));
    $g2 = Pdfium\Bitmap::fromPngString(png_build(4, 1, 2, 0, "\x00\x1B"));
    $g4 = Pdfium\Bitmap::fromPngString(png_build(2, 1, 4, 0, "\x00\x5A"));
    $g16 = Pdfium\Bitmap::fromPngString(png_build(2, 1, 16, 0, "\x00" . pack('nn', 0x1234, 0xABCD)));
    var_dump(
        $g1->format() === Pdfium\BitmapFormat::Gray && $g1->pixels() === pack('C2', 0, 255),
        $g2->format() === Pdfium\BitmapFormat::Gray && $g2->pixels() === pack('C4', 0, 85, 170, 255),
        $g4->format() === Pdfium\BitmapFormat::Gray && $g4->pixels() === pack('C2', 85, 170),
        $g16->format() === Pdfium\BitmapFormat::Gray && $g16->pixels() === pack('C2', 0x12, 0xAB),
    );

    $rgb16 = Pdfium\Bitmap::fromPngString(png_build(1, 1, 16, 2, "\x00" . pack('nnn', 0x1234, 0x5678, 0x9ABC)));
    var_dump(
        $rgb16->format() === Pdfium\BitmapFormat::Bgr,
        $rgb16->pixels() === pack('C3', 0x9A, 0x56, 0x12),
    );

    $pal = Pdfium\Bitmap::fromPngString(png_build(2, 1, 8, 3, "\x00\x00\x01", [
        'PLTE' => pack('C6', 255, 0, 0, 0, 128, 255),
    ]));
    var_dump(
        $pal->format() === Pdfium\BitmapFormat::Bgr,
        $pal->pixels() === pack('C6', 0, 0, 255, 255, 128, 0),
    );

    $palTrns = Pdfium\Bitmap::fromPngString(png_build(3, 1, 8, 3, "\x00\x00\x01\x02", [
        'PLTE' => pack('C9', 255, 0, 0, 0, 255, 0, 0, 0, 255),
        'tRNS' => pack('C2', 64, 200),
    ]));
    var_dump(
        $palTrns->format() === Pdfium\BitmapFormat::Bgra,
        $palTrns->pixels() === pack('C12', 0, 0, 255, 64, 0, 255, 0, 200, 255, 0, 0, 255),
    );

    $rgbTrns = Pdfium\Bitmap::fromPngString(png_build(2, 1, 8, 2, "\x00" . pack('C6', 0x10, 0x20, 0x30, 0x10, 0x20, 0x31), [
        'tRNS' => pack('nnn', 0x0010, 0x0020, 0x0030),
    ]));
    $rgb16Trns = Pdfium\Bitmap::fromPngString(png_build(2, 1, 16, 2, "\x00" . pack('nnnnnn', 0x1020, 0x3040, 0x5060, 0x1020, 0x3040, 0x5061), [
        'tRNS' => pack('nnn', 0x1020, 0x3040, 0x5060),
    ]));
    var_dump(
        $rgbTrns->format() === Pdfium\BitmapFormat::Bgra,
        $rgbTrns->pixels() === pack('C8', 0x30, 0x20, 0x10, 0, 0x31, 0x20, 0x10, 255),
        $rgb16Trns->format() === Pdfium\BitmapFormat::Bgra
            && $rgb16Trns->pixels() === pack('C8', 0x50, 0x30, 0x10, 0, 0x50, 0x30, 0x10, 255),
    );

    $grayTrns = Pdfium\Bitmap::fromPngString(png_build(2, 1, 8, 0, "\x00\x7F\x80", [
        'tRNS' => pack('n', 0x007F),
    ]));
    $g4Trns = Pdfium\Bitmap::fromPngString(png_build(2, 1, 4, 0, "\x00\x5A", [
        'tRNS' => pack('n', 0x0005),
    ]));
    $g16Trns = Pdfium\Bitmap::fromPngString(png_build(2, 1, 16, 0, "\x00" . pack('nn', 0x1234, 0xABCD), [
        'tRNS' => pack('n', 0x1234),
    ]));
    $pal4 = Pdfium\Bitmap::fromPngString(png_build(2, 1, 4, 3, "\x00\x01", [
        'PLTE' => pack('C6', 255, 0, 0, 0, 128, 255),
    ]));
    var_dump(
        $grayTrns->format() === Pdfium\BitmapFormat::Bgra,
        $grayTrns->pixels() === pack('C8', 0x7F, 0x7F, 0x7F, 0, 0x80, 0x80, 0x80, 255),
        $g4Trns->format() === Pdfium\BitmapFormat::Bgra && $g4Trns->pixels() === pack('C8', 85, 85, 85, 0, 170, 170, 170, 255),
        $g16Trns->format() === Pdfium\BitmapFormat::Bgra && $g16Trns->pixels() === pack('C8', 0x12, 0x12, 0x12, 0, 0xAB, 0xAB, 0xAB, 255),
        $pal4->format() === Pdfium\BitmapFormat::Bgr && $pal4->pixels() === pack('C6', 0, 0, 255, 255, 128, 0),
    );

    $ga = Pdfium\Bitmap::fromPngString(png_build(2, 1, 8, 4, "\x00" . pack('C4', 10, 50, 200, 255)));
    var_dump(
        $ga->format() === Pdfium\BitmapFormat::Bgra,
        $ga->pixels() === pack('C8', 10, 10, 10, 50, 200, 200, 200, 255),
    );

    $grid = [
        [[255, 0, 0], [0, 255, 0], [0, 0, 255]],
        [[10, 20, 30], [40, 50, 60], [70, 80, 90]],
        [[255, 255, 0], [0, 255, 255], [255, 0, 255]],
    ];
    $adam7 = Pdfium\Bitmap::fromPngString(png_adam7_rgb($grid));
    $adam7Ok = $adam7->format() === Pdfium\BitmapFormat::Bgr && $adam7->width() === 3 && $adam7->height() === 3;
    for ($y = 0; $y < 3; $y++) {
        for ($x = 0; $x < 3; $x++) {
            [$r, $g, $b] = $grid[$y][$x];
            $adam7Ok = $adam7Ok && bitmap_pixel($adam7, $x, $y) === [$b, $g, $r];
        }
    }
    var_dump($adam7Ok);

    // 3. JPEG round-trips for Gray and Bgr, plus Adobe and non-Adobe CMYK
    $jpgGraySrc = Pdfium\Bitmap::create(8, 8, Pdfium\BitmapFormat::Gray);
    $jpgGraySrc->fillRect(new Pdfium\Color(200, 200, 200), 0, 0, 8, 8);
    $jpgGrayBytes = $jpgGraySrc->toJpeg(100);
    $jpgGrayDec = Pdfium\Bitmap::fromJpegString($jpgGrayBytes);
    $jpgGrayFile = Pdfium\Bitmap::fromJpegFile($writeTmp('gray.jpg', $jpgGrayBytes));
    var_dump(
        $jpgGrayDec->format() === Pdfium\BitmapFormat::Gray,
        $jpgGrayDec->width() === 8,
        $jpgGrayDec->height() === 8,
        $jpgGrayDec->stride() === 8,
        abs(bitmap_pixel($jpgGrayDec, 4, 4)[0] - 200) <= 2,
        $jpgGrayDec->toPage(0, 0) === null,
        $jpgGrayDec->toPixel(0, 0) === null,
        $jpgGrayFile->pixels() === $jpgGrayDec->pixels(),
    );

    $jpgBgrSrc = Pdfium\Bitmap::create(8, 8, Pdfium\BitmapFormat::Bgr);
    $jpgBgrSrc->fillRect(new Pdfium\Color(220, 40, 20), 0, 0, 8, 8);
    $jpgBgrBytes = $jpgBgrSrc->toJpeg(100);
    $jpgBgrDec = Pdfium\Bitmap::fromJpegString($jpgBgrBytes);
    $jpgBgrFile = Pdfium\Bitmap::fromJpegFile($writeTmp('bgr.jpg', $jpgBgrBytes));
    $px = bitmap_pixel($jpgBgrDec, 4, 4);
    var_dump(
        $jpgBgrDec->format() === Pdfium\BitmapFormat::Bgr,
        $jpgBgrDec->stride() === 24,
        abs($px[0] - 20) <= 3 && abs($px[1] - 40) <= 3 && abs($px[2] - 220) <= 3,
        $jpgBgrFile->pixels() === $jpgBgrDec->pixels(),
    );

    $cmykPlain = Pdfium\Bitmap::fromJpegString(make_cmyk_jpeg(200, 100, 50, 25));
    $cmykAdobe = Pdfium\Bitmap::fromJpegString(make_cmyk_jpeg(200, 100, 50, 25, 0));
    $ycckAdobe = Pdfium\Bitmap::fromJpegString(make_cmyk_jpeg(128, 128, 128, 255, 2));
    $progGray = Pdfium\Bitmap::fromJpegString(make_prog_gray_jpeg(180));
    $multiRgb = Pdfium\Bitmap::fromJpegString(make_non_interleaved_rgb_jpeg(128, 200, 100));
    $multiPx = bitmap_pixel($multiRgb, 0, 0);
    var_dump(
        $cmykPlain->format() === Pdfium\BitmapFormat::Bgr,
        bitmap_pixel($cmykPlain, 0, 0) === [185, 140, 50],
        $cmykAdobe->format() === Pdfium\BitmapFormat::Bgr,
        bitmap_pixel($cmykAdobe, 0, 0) === [5, 10, 20],
        $ycckAdobe->format() === Pdfium\BitmapFormat::Bgr,
        bitmap_pixel($ycckAdobe, 0, 0) === [127, 127, 127],
        $progGray->format() === Pdfium\BitmapFormat::Gray && bitmap_pixel($progGray, 0, 0) === [180],
        $multiRgb->format() === Pdfium\BitmapFormat::Bgr
            && abs($multiPx[0] - 255) <= 3 && abs($multiPx[1] - 123) <= 3 && abs($multiPx[2] - 89) <= 3,
    );

    // EXIF Orientation=6 is not applied
    $exifBase = Pdfium\Bitmap::fromPixels(pack('C6', 0, 0, 255, 255, 0, 0), 2, 1, Pdfium\BitmapFormat::Bgr)->toJpeg(100);
    $tiff = "II\x2A\x00\x08\x00\x00\x00" . pack('v', 1) . pack('vvVV', 0x0112, 3, 1, 6) . "\x00\x00\x00\x00";
    $app1 = "Exif\x00\x00" . $tiff;
    $exifDec = Pdfium\Bitmap::fromJpegString("\xFF\xD8\xFF\xE1" . pack('n', strlen($app1) + 2) . $app1 . substr($exifBase, 2));
    var_dump($exifDec->width() === 2, $exifDec->height() === 1);

    // 4. Stream wrappers and nonexistent file
    MemImgStream::$files['memimg://a.png'] = $bgrSrc->toPng();
    MemImgStream::$files['memimg://a.jpg'] = $jpgBgrBytes;
    var_dump(
        Pdfium\Bitmap::fromPngFile('memimg://a.png')->pixels() === $bgrSrc->pixels(),
        Pdfium\Bitmap::fromJpegFile('memimg://a.jpg')->pixels() === $jpgBgrDec->pixels(),
    );

    foreach (['fromPngFile', 'fromJpegFile'] as $method) {
        expect_throws("$method missing", Pdfium\FileException::class, fn() => Pdfium\Bitmap::$method("$dir/does-not-exist.img"));
    }

    // 5. Argument validation and format errors
    foreach (['fromPngString', 'fromJpegString', 'fromPngFile', 'fromJpegFile'] as $method) {
        expect_throws($method, ValueError::class, fn() => Pdfium\Bitmap::$method(''), 'must not be empty');
    }

    $emptyFile = $writeTmp('empty.bin', '');
    expect_throws('empty png', Pdfium\FormatException::class, fn() => Pdfium\Bitmap::fromPngFile($emptyFile));
    expect_throws('empty jpg', Pdfium\FormatException::class, fn() => Pdfium\Bitmap::fromJpegFile($emptyFile));

    $validPng = $bgrSrc->toPng();
    foreach (['hello', $jpgBgrBytes, substr($validPng, 0, 40)] as $i => $bad) {
        expect_throws("png bad $i", Pdfium\FormatException::class, fn() => Pdfium\Bitmap::fromPngString($bad));
    }
    foreach (['hello', $validPng, substr($jpgBgrBytes, 0, 40), substr($jpgBgrBytes, 0, -2)] as $i => $bad) {
        expect_throws("jpg bad $i", Pdfium\FormatException::class, fn() => Pdfium\Bitmap::fromJpegString($bad));
    }

    // 6. Oversized header bombs rejected before allocation
    expect_throws('png 65501x1', Pdfium\FormatException::class, fn() => Pdfium\Bitmap::fromPngString(png_build(65501, 1, 8, 2, '')), '65501x1 pixels, above the 65500-pixel limit per side');
    expect_throws('png 10001x10001', Pdfium\FormatException::class, fn() => Pdfium\Bitmap::fromPngString(png_build(10001, 10001, 8, 2, '')), '10001x10001 pixels, above the 100000000-pixel ceiling');
    expect_throws('jpg 65501x1', Pdfium\FormatException::class, fn() => Pdfium\Bitmap::fromJpegString(make_jpeg_header(65501, 1)), 'Maximum supported image dimension is 65500 pixels');
    expect_throws('jpg 10001x10001', Pdfium\FormatException::class, fn() => Pdfium\Bitmap::fromJpegString(make_jpeg_header(10001, 10001)), '10001x10001 pixels, above the 100000000-pixel ceiling');

    // 7. Tight memory_limit throws MemoryException
    $large = Pdfium\Bitmap::create(1500, 1500, Pdfium\BitmapFormat::Bgr);
    $largePng = $large->toPng();
    $largeJpg = $large->toJpeg(90);
    unset($large);

    expect_oom('png mem', fn() => Pdfium\Bitmap::fromPngString($largePng), 'decoding the PNG', 3 << 20, match: 'ok');
    expect_oom('jpg mem', fn() => Pdfium\Bitmap::fromJpegString($largeJpg), 'decoding the JPEG', 3 << 20, match: 'ok');
    // Header-only 10000x10000 JPEG fails memory_limit before jpeg_start_decompress() parses tables
    expect_oom('jpg header mem', fn() => Pdfium\Bitmap::fromJpegString(make_jpeg_header(10000, 10000)), 'decoding the JPEG', 3 << 20, match: 'ok');
    // 2000x2000 gray pixels (4 MB) fit under 6 MB, but progressive DCT buffers (+8 MB) do not
    expect_oom('jpg prog mem', fn() => Pdfium\Bitmap::fromJpegString(make_jpeg_header(2000, 2000, 0xC2, 1, true)), 'decoding the JPEG', 6 << 20, match: 'ok');
    // 2000x2000 RGB pixels (12 MB) fit under 14 MB usable, but non-interleaved DCT buffers (+24 MB) do not
    expect_oom('jpg multi mem', fn() => Pdfium\Bitmap::fromJpegString(make_jpeg_header(2000, 2000, 0xC0, 3, true)), 'decoding the JPEG', 16 << 20, match: 'ok');
    // 65500x1 RGB unrounded (~0.75 MiB total) fits under 2 MiB usable, but MCU-rounded DCT buffers (~3.00 MiB) do not
    expect_oom('jpg thin prog mem', fn() => Pdfium\Bitmap::fromJpegString(make_jpeg_header(65500, 1, 0xC2, 3, true)), 'decoding the JPEG', 4 << 20, match: 'ok');
    unset($largePng, $largeJpg);

    // 8. open_basedir enforcement (must be last because it can only be tightened)
    ini_set('open_basedir', $dir);
    var_dump(
        Pdfium\Bitmap::fromPngFile("$dir/gray.png")->width() === 2,
        Pdfium\Bitmap::fromJpegFile("$dir/gray.jpg")->width() === 8,
    );
    foreach (['fromPngFile', 'fromJpegFile'] as $method) {
        try {
            Pdfium\Bitmap::$method('/etc/hostname');
            echo "$method basedir: did not throw\n";
        } catch (Pdfium\FileException $e) {
            echo "$method basedir: ", str_contains($e->getPrevious()?->getMessage() ?? '', 'open_basedir restriction in effect') ? 'ok' : $e->getMessage(), "\n";
        }
    }
} finally {
    foreach ($tmpFiles as $f) {
        @unlink($f);
    }
    @rmdir($dir);
}
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
fromPngFile missing: ok
fromJpegFile missing: ok
fromPngString: ok
fromJpegString: ok
fromPngFile: ok
fromJpegFile: ok
empty png: ok
empty jpg: ok
png bad 0: ok
png bad 1: ok
png bad 2: ok
jpg bad 0: ok
jpg bad 1: ok
jpg bad 2: ok
jpg bad 3: ok
png 65501x1: ok
png 10001x10001: ok
jpg 65501x1: ok
jpg 10001x10001: ok
png mem: ok
jpg mem: ok
jpg header mem: ok
jpg prog mem: ok
jpg multi mem: ok
jpg thin prog mem: ok
bool(true)
bool(true)
fromPngFile basedir: ok
fromJpegFile basedir: ok
