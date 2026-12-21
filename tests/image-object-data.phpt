--TEST--
ImageObject::rawData(), decodedData(), filters() and iccProfile()
--EXTENSIONS--
pdfium
--INI--
memory_limit=256M
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Bitmap;
use Pdfium\BitmapFormat;
use Pdfium\Color;
use Pdfium\ColorSpace;
use Pdfium\Document;

function ascii85_encode(string $data): string
{
    $out = '';
    $len = strlen($data);
    for ($i = 0; $i < $len; $i += 4) {
        $chunk = substr($data, $i, 4);
        $pad = 4 - strlen($chunk);
        if ($pad > 0) {
            $chunk .= str_repeat("\0", $pad);
        }
        $n = unpack('N', $chunk)[1];
        if ($pad === 0 && $n === 0) {
            $out .= 'z';
            continue;
        }
        $digits = '';
        for ($j = 0; $j < 5; $j++) {
            $digits = chr(($n % 85) + 33) . $digits;
            $n = intdiv($n, 85);
        }
        $out .= substr($digits, 0, 5 - $pad);
    }
    return $out . '~>';
}

$rawRgb = "\xff\x00\x80";
$flateSrc = "\x10\x20\x30\x40\x50\x60";
$flateRaw = gzcompress($flateSrc);

$bmp = Bitmap::create(2, 2, BitmapFormat::Bgr);
$bmp->fillRect(new Color(255, 0, 0), 0, 0, 2, 2);
$jpeg = $bmp->toJpeg(90);

$chainedSrc = str_repeat("\x12\x34\x56", 4);
$chainedRaw = ascii85_encode(gzcompress($chainedSrc));

$icc = icc_profile();
$iccFlate = gzcompress($icc);

$content = implode("\n", [
    'q 10 0 0 10 0 0 cm /ImRaw Do Q',
    'q 10 0 0 10 0 0 cm /ImFlate Do Q',
    'q 10 0 0 10 0 0 cm /ImJpeg Do Q',
    'q 10 0 0 10 0 0 cm /ImChain Do Q',
    'q 10 0 0 10 0 0 cm /ImEmpty Do Q',
    'q 10 0 0 10 0 0 cm /ImIcc Do Q',
    'q 2 0 0 2 0 0 cm /Fm1 Do Q',
    "q 10 0 0 10 0 0 cm BI /W 2 /H 1 /CS /RGB /BPC 8 ID \xff\x00\x00\x00\xff\x00 EI Q",
    'q 10 0 0 10 0 0 cm /ImMask Do Q',
    'q 10 0 0 10 0 0 cm /ImBadIcc Do Q',
]);

$pdf = page_pdf(
    612,
    792,
    $content,
    '/XObject << /ImRaw 6 0 R /ImFlate 7 0 R /ImJpeg 8 0 R /ImChain 9 0 R /ImEmpty 10 0 R '
        . '/ImIcc 11 0 R /ImMask 13 0 R /Fm1 14 0 R /ImBadIcc 15 0 R >>',
    [
        image_xobject($rawRgb, 1, 1),
        image_xobject($flateRaw, 2, 1, '/DeviceRGB', 8, '/Filter /FlateDecode '),
        image_xobject($jpeg, 2, 2, '/DeviceRGB', 8, '/Filter /DCTDecode '),
        image_xobject($chainedRaw, 2, 2, '/DeviceRGB', 8, '/Filter [/ASCII85Decode /FlateDecode] '),
        image_xobject('', 1, 1),
        image_xobject("\xff\x00\x00", 1, 1, '[/ICCBased 12 0 R]'),
        stream_obj($iccFlate, '/N 3 /Alternate /DeviceRGB /Filter /FlateDecode '),
        image_mask(),
        form_xobject('q 10 0 0 10 0 0 cm /ImIcc Do Q', 100, 100, '/Resources << /XObject << /ImIcc 11 0 R >> >> '),
        image_xobject("\xff\x00\x00", 1, 1, '[/ICCBased 16 0 R]'),
        stream_obj('not an icc profile', '/N 3 /Alternate /DeviceRGB '),
    ],
);

$doc = Document::fromString($pdf);
$page = $doc->page(0);
$list = $page->objects();

echo "--- unfiltered ---\n";
var_dump(
    $list[0]->filters() === [],
    $list[0]->rawData() === $rawRgb,
    $list[0]->decodedData() === $rawRgb,
    $list[0]->iccProfile() === null,
);

echo "--- flate ---\n";
var_dump(
    $list[1]->filters() === ['FlateDecode'],
    $list[1]->rawData() === $flateRaw,
    $list[1]->decodedData() === $flateSrc,
);

echo "--- jpeg ---\n";
$jpegRaw = $list[2]->rawData();
$jpegDec = $list[2]->decodedData();
var_dump(
    $list[2]->filters() === ['DCTDecode'],
    $jpegRaw === $jpeg,
    str_starts_with($jpegRaw, "\xff\xd8"),
    $jpegDec === $jpeg,
);

echo "--- chained ---\n";
var_dump(
    $list[3]->filters() === ['ASCII85Decode', 'FlateDecode'],
    strlen($list[3]->filters()[0]),
    strlen($list[3]->filters()[1]),
    $list[3]->rawData() === $chainedRaw,
    $list[3]->decodedData() === $chainedSrc,
);

echo "--- empty ---\n";
var_dump(
    $list[4]->rawData(),
    $list[4]->decodedData(),
    $list[4]->filters() === [],
);

echo "--- icc ---\n";
var_dump(
    $list[5]->iccProfile() === $icc,
    $list[6]->object(0)->iccProfile() === $icc,
    $list[9]->metadata()->colorSpace === ColorSpace::IccBased,
    $list[9]->iccProfile() === null,
);

echo "--- inline ---\n";
var_dump(
    $list[7]->filters() === [],
    $list[7]->rawData() === "\xff\x00\x00\x00\xff\x00",
    $list[7]->decodedData() === "\xff\x00\x00\x00\xff\x00",
    $list[7]->iccProfile() === null,
);

echo "--- mask ---\n";
var_dump(
    $list[8]->filters() === [],
    $list[8]->rawData() === "\xa0",
    $list[8]->decodedData() === "\xa0",
    $list[8]->iccProfile() === null,
);

echo "--- detached ---\n";
$det = $list[5];
$det->remove();
$detFiltered = $list[3];
$detFiltered->remove();
var_dump(
    $det->rawData() === "\xff\x00\x00",
    $det->decodedData() === "\xff\x00\x00",
    $det->filters() === [],
    $det->iccProfile() === null,
    $detFiltered->filters() === ['ASCII85Decode', 'FlateDecode'],
    $detFiltered->rawData() === $chainedRaw,
    $detFiltered->decodedData() === $chainedSrc,
);

echo "--- memory_limit ---\n";
$bigRaw = str_repeat('R', 8 << 20);
$bigFlate = gzcompress(str_repeat("\x00", 12 << 20));
$bigIcc = icc_profile(12 << 20);
$bigIccFlate = gzcompress($bigIcc);
$manyFilters = '/Filter [' . str_repeat('/FlateDecode ', 200000) . '] ';
$midFilters = '/Filter [' . str_repeat('/' . str_repeat('F', 200) . ' ', 20000) . '] ';

$oomPdf = page_pdf(
    100,
    100,
    '/BigRaw Do /BigFlate Do /BigIcc Do /ManyF Do /MidF Do',
    '/XObject << /BigRaw 6 0 R /BigFlate 7 0 R /BigIcc 8 0 R /ManyF 10 0 R /MidF 11 0 R >>',
    [
        image_xobject($bigRaw, 1024, 1024),
        image_xobject($bigFlate, 2048, 2048, '/DeviceRGB', 8, '/Filter /FlateDecode '),
        image_xobject("\xff\x00\x00", 1, 1, '[/ICCBased 9 0 R]'),
        stream_obj($bigIccFlate, '/N 3 /Alternate /DeviceRGB /Filter /FlateDecode '),
        image_xobject("\xff", 1, 1, '/DeviceGray', 8, $manyFilters),
        image_xobject("\xff", 1, 1, '/DeviceGray', 8, $midFilters),
    ],
);
unset($bigRaw, $bigFlate, $bigIcc, $bigIccFlate, $manyFilters, $midFilters);
$oomObjs = Document::fromString($oomPdf)->page(0)->objects();
unset($oomPdf);

expect_oom('rawData', fn() => $oomObjs[0]->rawData(), 'reading the raw image data');
expect_oom('decodedData', fn() => $oomObjs[1]->decodedData(), 'reading the decoded image data');
expect_oom('iccProfile', fn() => $oomObjs[2]->iccProfile(), "reading the image's ICC profile");
expect_oom('filters', fn() => $oomObjs[3]->filters(), 'reading the image filters');
expect_oom(
    'filters mid-loop',
    fn() => $oomObjs[4]->filters(),
    'reading the image filters',
    pattern: '/tried to allocate 2\d\d bytes/',
    match: 'MemoryException (mid-loop)',
);
?>
--EXPECT--
--- unfiltered ---
bool(true)
bool(true)
bool(true)
bool(true)
--- flate ---
bool(true)
bool(true)
bool(true)
--- jpeg ---
bool(true)
bool(true)
bool(true)
bool(true)
--- chained ---
bool(true)
int(13)
int(11)
bool(true)
bool(true)
--- empty ---
NULL
NULL
bool(true)
--- icc ---
bool(true)
bool(true)
bool(true)
bool(true)
--- inline ---
bool(true)
bool(true)
bool(true)
bool(true)
--- mask ---
bool(true)
bool(true)
bool(true)
bool(true)
--- detached ---
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
--- memory_limit ---
rawData: MemoryException
decodedData: MemoryException
iccProfile: MemoryException
filters: MemoryException
filters mid-loop: MemoryException (mid-loop)
