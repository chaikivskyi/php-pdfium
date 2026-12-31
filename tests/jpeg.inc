<?php
/** Standard all-1 DQT and DC/AC Huffman tables used by synthetic 1x1 JPEG test fixtures. */
function jpeg_test_tables(): string
{
    return "\xFF\xDB\x00\x43\x00" . str_repeat("\x01", 64)
        . "\xFF\xC4\x00\x1E\x00" . pack('C16', 0, 0, 0, 11, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0)
        . pack('C11', 0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10)
        . "\xFF\xC4\x00\x14\x10" . pack('C16', 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0) . "\x00";
}

/** Encodes one or more DC samples (plus optional AC EOB bit) with 0xFF byte stuffing. */
function jpeg_encode_dc_scan(array $samples, bool $withAcEob = true): string
{
    $bits = '';
    $pushBits = static function (int $val, int $len) use (&$bits): void {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits .= ($val >> $i) & 1 ? '1' : '0';
        }
    };
    foreach ($samples as $sample) {
        $diff = ($sample - 128) * 8;
        if ($diff === 0) {
            $pushBits(0, 4);
        } else {
            $abs = abs($diff);
            $cat = 0;
            while ($abs > 0) {
                $cat++;
                $abs >>= 1;
            }
            $mag = $diff > 0 ? $diff : ((1 << $cat) - 1 + $diff);
            $pushBits($cat, 4);
            $pushBits($mag, $cat);
        }
        if ($withAcEob) {
            $pushBits(0, 1);
        }
    }
    while ((strlen($bits) % 8) !== 0) {
        $bits .= '1';
    }
    $scan = '';
    for ($i = 0; $i < strlen($bits); $i += 8) {
        $byte = bindec(substr($bits, $i, 8));
        $scan .= chr($byte);
        if ($byte === 0xFF) {
            $scan .= "\x00";
        }
    }
    return $scan;
}

/** Builds a minimal valid 1x1 4-component baseline CMYK/YCCK JPEG. */
function make_cmyk_jpeg(int $c, int $m, int $y, int $k, int $adobeTransform = -1): string
{
    $jpeg = "\xFF\xD8";
    if ($adobeTransform >= 0) {
        $jpeg .= "\xFF\xEE\x00\x0EAdobe\x00\x64\x00\x00\x00\x00" . chr($adobeTransform);
    }
    return $jpeg
        . jpeg_test_tables()
        . "\xFF\xC0\x00\x14\x08\x00\x01\x00\x01\x04"
        . "\x01\x11\x00\x02\x11\x00\x03\x11\x00\x04\x11\x00"
        . "\xFF\xDA\x00\x0E\x04\x01\x00\x02\x00\x03\x00\x04\x00\x00\x3F\x00"
        . jpeg_encode_dc_scan([$c, $m, $y, $k])
        . "\xFF\xD9";
}

/** Builds a minimal valid 1x1 progressive grayscale JPEG. */
function make_prog_gray_jpeg(int $sample): string
{
    return "\xFF\xD8"
        . jpeg_test_tables()
        . "\xFF\xC2\x00\x0B\x08\x00\x01\x00\x01\x01\x01\x11\x00"
        . "\xFF\xDA\x00\x08\x01\x01\x00\x00\x00\x00" . jpeg_encode_dc_scan([$sample], false)
        . "\xFF\xDA\x00\x08\x01\x01\x00\x01\x3F\x00\x7F"
        . "\xFF\xD9";
}

/** Builds a 1x1 grayscale progressive JPEG with the given number of scans, all but the first of them empty. */
function make_many_scans_jpeg(int $sample, int $scans): string
{
    $empty = "\xFF\xDA\x00\x08\x01\x01\x00\x01\x3F\x00\x7F";
    return substr(make_prog_gray_jpeg($sample), 0, -2) . str_repeat($empty, $scans - 2) . "\xFF\xD9";
}

/** Builds a valid 1x1 lossless (SOF3) JPEG with one sample per component; $app goes right after SOI. */
function make_lossless_jpeg(array $samples, int $precision = 8, string $app = '', int $sof = 0xC3): string
{
    $bits = '';
    foreach ($samples as $sample) {
        $diff = $sample - (1 << ($precision - 1));
        $size = $diff === 0 ? 0 : strlen(decbin(abs($diff)));
        $bits .= sprintf('%05b', $size);
        if ($size > 0) {
            $bits .= sprintf("%0{$size}b", $diff > 0 ? $diff : (1 << $size) - 1 + $diff);
        }
    }
    $scan = '';
    foreach (str_split($bits, 8) as $byte) {
        $scan .= chr(bindec(str_pad($byte, 8, '1')));
    }
    $count = count($samples);
    $frame = $header = '';
    for ($i = 1; $i <= $count; $i++) {
        $frame .= chr($i) . "\x11\x00";
        $header .= chr($i) . "\x00";
    }
    return "\xFF\xD8" . $app
        . "\xFF\xC4\x00\x24\x00" . pack('C16', 0, 0, 0, 0, 17, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0) . pack('C17', ...range(0, 16))
        . "\xFF" . chr($sof) . pack('nCnnC', 8 + 3 * $count, $precision, 1, 1, $count) . $frame
        . "\xFF\xDA" . pack('nC', 6 + 2 * $count, $count) . $header . "\x01\x00\x00"
        . str_replace("\xFF", "\xFF\x00", $scan) . "\xFF\xD9";
}

/** Builds a minimal valid 1x1 3-component non-progressive multi-scan (non-interleaved) baseline JPEG. */
function make_non_interleaved_rgb_jpeg(int $y, int $cb, int $cr): string
{
    $jpeg = "\xFF\xD8"
        . jpeg_test_tables()
        . "\xFF\xC0\x00\x11\x08\x00\x01\x00\x01\x03"
        . "\x01\x11\x00\x02\x11\x00\x03\x11\x00";
    foreach ([1 => $y, 2 => $cb, 3 => $cr] as $compId => $sample) {
        $jpeg .= "\xFF\xDA\x00\x08\x01" . chr($compId) . "\x00\x00\x3F\x00" . jpeg_encode_dc_scan([$sample]);
    }
    return $jpeg . "\xFF\xD9";
}

/** Builds a minimal header-only JPEG for dimension and memory-limit tests. */
function make_jpeg_header(int $w, int $h, int $sof = 0xC0, int $components = 1, bool $withDqt = false): string
{
    $jpeg = "\xFF\xD8";
    if ($withDqt) {
        $jpeg .= "\xFF\xDB\x00\x43\x00" . str_repeat("\x01", 64);
    }
    $comps = '';
    for ($i = 1; $i <= $components; $i++) {
        $comps .= chr($i) . "\x11\x00";
    }
    $sofLen = 8 + 3 * $components;
    $se = $sof === 0xC2 ? 0 : 0x3F;
    return $jpeg
        . "\xFF" . chr($sof) . pack('nCnnC', $sofLen, 8, $h, $w, $components) . $comps
        . "\xFF\xDA\x00\x08\x01\x01\x00\x00" . chr($se) . "\x00\x00\xFF\xD9";
}

/** Replaces the height and width fields in the first SOF0..SOF3 marker of a JPEG. */
function patch_jpeg_sof(string $jpeg, int $h, int $w): string
{
    $pos = 2;
    while ($pos + 4 < strlen($jpeg) && ord($jpeg[$pos]) === 0xFF) {
        $marker = ord($jpeg[$pos + 1]);
        if ($marker >= 0xC0 && $marker <= 0xC3) {
            return substr_replace($jpeg, pack('nn', $h, $w), $pos + 5, 4);
        }
        $pos += 2 + unpack('n', substr($jpeg, $pos + 2, 2))[1];
    }
    throw new RuntimeException('No SOF marker found in JPEG');
}
