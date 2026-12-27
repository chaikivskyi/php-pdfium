<?php
function png_decode(string $png): array
{
    $pos = 8;
    $idat = '';
    while ($pos < strlen($png)) {
        $len = unpack('N', $png, $pos)[1];
        $type = substr($png, $pos + 4, 4);
        $data = substr($png, $pos + 8, $len);
        if ($type === 'IHDR') {
            ['w' => $width, 'h' => $height, 'type' => $colorType] = unpack('Nw/Nh/Cdepth/Ctype', $data);
        } elseif ($type === 'IDAT') {
            $idat .= $data;
        }
        $pos += 12 + $len;
    }
    $channels = [0 => 1, 2 => 3, 4 => 2, 6 => 4][$colorType];
    $raw = gzuncompress($idat);
    $stride = $width * $channels;
    $rows = [];
    $prev = str_repeat("\0", $stride);
    for ($y = 0; $y < $height; $y++) {
        $filter = ord($raw[$y * ($stride + 1)]);
        $line = substr($raw, $y * ($stride + 1) + 1, $stride);
        $out = '';
        for ($i = 0; $i < $stride; $i++) {
            $a = $i >= $channels ? ord($out[$i - $channels]) : 0;
            $b = ord($prev[$i]);
            $c = $i >= $channels ? ord($prev[$i - $channels]) : 0;
            $pred = match ($filter) {
                0 => 0,
                1 => $a,
                2 => $b,
                3 => intdiv($a + $b, 2),
                4 => png_paeth($a, $b, $c),
            };
            $out .= chr((ord($line[$i]) + $pred) & 0xFF);
        }
        $rows[] = $prev = $out;
    }
    return ['width' => $width, 'height' => $height, 'colorType' => $colorType, 'channels' => $channels, 'rows' => $rows];
}

function png_paeth(int $a, int $b, int $c): int
{
    $p = $a + $b - $c;
    [$pa, $pb, $pc] = [abs($p - $a), abs($p - $b), abs($p - $c)];
    return $pa <= $pb && $pa <= $pc ? $a : ($pb <= $pc ? $b : $c);
}

/** @return list<int> */
function png_pixel(array $img, int $x, int $y): array
{
    return array_values(unpack('C*', substr($img['rows'][$y], $x * $img['channels'], $img['channels'])));
}

function ink_in(array $img, int $from, int $to): bool
{
    for ($y = $from; $y <= $to; $y++) {
        for ($x = $from; $x <= $to; $x++) {
            if (png_pixel($img, $x, $y)[0] < 128) {
                return true;
            }
        }
    }
    return false;
}

function png_render(string $pdf): array
{
    return png_decode(Pdfium\Document::fromString($pdf)->page(0)->render(dpi: 72)->toPng());
}

function png_md5(Pdfium\Page $page, bool $annotations = true, int $dpi = 72): string
{
    return md5($page->render(dpi: $dpi, annotations: $annotations)->toPng());
}

/** Whether any pixel in the rectangle from ($x0, $y0) to ($x1, $y1), both inclusive, differs from white. */
function png_ink_in(array $img, int $x0, int $y0, int $x1, int $y1): bool
{
    for ($y = $y0; $y <= $y1; $y++) {
        for ($x = $x0; $x <= $x1; $x++) {
            if (png_pixel($img, $x, $y) !== [255, 255, 255]) {
                return true;
            }
        }
    }
    return false;
}

/** The bytes of one raw pixel of $b, as a list of ints in the bitmap's byte order. */
function bitmap_pixel(Pdfium\Bitmap $b, int $x, int $y, ?int $bpp = null): array
{
    $bpp ??= intdiv($b->stride(), $b->width());
    $off = $y * $b->stride() + $x * $bpp;
    return array_values(unpack('C*', substr($b->pixels(), $off, $bpp)));
}

function png_chunk(string $type, string $data): string
{
    return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
}

function png_build(
    int $w,
    int $h,
    int $bitDepth,
    int $colorType,
    string $rawScanlines,
    array $extraChunks = [],
    int $interlace = 0,
): string {
    $ihdr = pack('NNCCCCC', $w, $h, $bitDepth, $colorType, 0, 0, $interlace);
    $png = "\x89PNG\r\n\x1a\n" . png_chunk('IHDR', $ihdr);
    foreach ($extraChunks as $type => $data) {
        $png .= png_chunk($type, $data);
    }
    $png .= png_chunk('IDAT', $rawScanlines === '' ? '' : gzcompress($rawScanlines));
    return $png . png_chunk('IEND', '');
}

/** Whether an RGBA pixel matches rgba(255, 0, 0, 128) composited over solid blue. */
function is_half_red_over_blue(array $px): bool
{
    return $px[0] >= 110 && $px[0] <= 145 && $px[1] <= 10 && $px[2] >= 110 && $px[2] <= 145 && $px[3] === 255;
}
