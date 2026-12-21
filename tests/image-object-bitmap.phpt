--TEST--
ImageObject::bitmap() and renderedBitmap()
--EXTENSIONS--
pdfium
--INI--
memory_limit=256M
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Bitmap;
use Pdfium\BitmapFormat;
use Pdfium\Document;

function fmt_px(Bitmap $bmp, int $x, int $y): string
{
    $fmt = $bmp->format();
    if ($fmt === BitmapFormat::Bgrx || $fmt === BitmapFormat::Bgra) {
        return 'rgba=(' . pixel_rgba($bmp, $x, $y) . ')';
    }
    $bpp = $fmt === BitmapFormat::Gray ? 1 : 3;
    $off = $y * $bmp->stride() + $x * $bpp;
    $p = array_values(unpack("C$bpp", substr($bmp->pixels(), $off, $bpp)));
    return $fmt === BitmapFormat::Gray ? "gray={$p[0]}" : "rgb=({$p[2]},{$p[1]},{$p[0]})";
}

function dump_bmp(string $label, ?Bitmap $bmp): void
{
    if ($bmp === null) {
        echo "$label: null\n";
        return;
    }
    echo "$label: {$bmp->width()}x{$bmp->height()} {$bmp->format()->name} p0=", fmt_px($bmp, 0, 0), "\n";
}

$rgb2x2 = "\xff\x00\x00\x00\xff\x00\x00\x00\xff\xff\xff\xff";
$gray2x1 = "\x20\xe0";
$cmyk1x1 = "\x00\xff\xff\x00";
$idx2x1 = "\x00\x01";
$smaskRed = "\xff\x00\x00\xff\x00\x00";
$smaskAlpha = "\x00\x80";

$content = implode("\n", [
    'q 20 0 0 20 0 0 cm /ImRgb Do Q',
    'q 20 0 0 10 0 0 cm /ImGray Do Q',
    'q 10 0 0 10 0 0 cm /ImCmyk Do Q',
    'q 20 0 0 10 0 0 cm /ImIdx Do Q',
    'q 20 0 0 10 0 0 cm /ImSmask Do Q',
    'q 0 10 -20 0 30 0 cm /ImRgb Do Q',
    'q 1 0 0 rg 20 0 0 10 0 0 cm /ImMask Do Q',
    "q 20 0 0 10 0 0 cm BI /W 2 /H 1 /CS /RGB /BPC 8 ID \xff\x00\x00\x00\xff\x00 EI Q",
    'q 2 0 0 2 0 0 cm /FmOuter Do Q',
    'q 20.4 0 0 10.6 0 0 cm /ImRgb Do Q',
    'q -20 0 0 -10 20 10 cm /ImRgb Do Q',
    'q 0 0 0 0 10 10 cm /ImRgb Do Q',
    'q 20 0 0 10 0 0 cm /ImMasked Do Q',
]);

$pdf = page_pdf(
    612,
    792,
    $content,
    '/XObject << /ImRgb 6 0 R /ImGray 7 0 R /ImCmyk 8 0 R /ImIdx 9 0 R /ImSmask 10 0 R /ImMask 12 0 R /FmOuter 13 0 R /ImMasked 15 0 R >>',
    [
        image_xobject($rgb2x2, 2, 2),
        image_xobject($gray2x1, 2, 1, '/DeviceGray'),
        image_xobject($cmyk1x1, 1, 1, '/DeviceCMYK'),
        image_xobject($idx2x1, 2, 1, '[/Indexed /DeviceRGB 1 <ff000000ff00>]'),
        image_xobject($smaskRed, 2, 1, '/DeviceRGB', 8, '/SMask 11 0 R '),
        image_xobject($smaskAlpha, 2, 1, '/DeviceGray'),
        image_mask(),
        form_xobject('/FmInner Do', 100, 100, '/Resources << /XObject << /FmInner 14 0 R >> >> '),
        form_xobject('q 20 0 0 10 0 0 cm /ImSmask Do Q', 100, 100, '/Resources << /XObject << /ImSmask 10 0 R >> >> '),
        image_xobject($smaskRed, 2, 1, '/DeviceRGB', 8, '/Mask 16 0 R '),
        image_mask("\x40"),
    ],
);

$doc = Document::fromString($pdf);
$page = $doc->page(0);
$list = $page->objects();

$rgbBmp = $list[0]->bitmap();
dump_bmp('rgb raw', $rgbBmp);
echo 'rgb raw p1=', fmt_px($rgbBmp, 1, 0), ' p2=', fmt_px($rgbBmp, 0, 1), ' p3=', fmt_px($rgbBmp, 1, 1), "\n";
var_dump($rgbBmp->toPage(0, 0), $rgbBmp->toPixel(0, 0), strlen($rgbBmp->toPng()) > 0, strlen($rgbBmp->toJpeg()) > 0);
$rgbRen = $list[0]->renderedBitmap();
dump_bmp('rgb ren', $rgbRen);
var_dump($rgbRen->toPage(0, 0), $rgbRen->toPixel(0, 0));

dump_bmp('gray raw', $list[1]->bitmap());
dump_bmp('gray ren', $list[1]->renderedBitmap());

dump_bmp('cmyk raw', $list[2]->bitmap());
dump_bmp('cmyk ren', $list[2]->renderedBitmap());

dump_bmp('idx raw', $list[3]->bitmap());
dump_bmp('idx ren', $list[3]->renderedBitmap());

$smaskRaw = $list[4]->bitmap();
$smaskRen = $list[4]->renderedBitmap();
dump_bmp('smask raw', $smaskRaw);
dump_bmp('smask ren', $smaskRen);
echo 'smask ren left=', fmt_px($smaskRen, 2, 5), ' right=', fmt_px($smaskRen, 15, 5), "\n";

$rotRaw = $list[5]->bitmap();
$rotRen = $list[5]->renderedBitmap();
dump_bmp('rot raw', $rotRaw);
dump_bmp('rot ren', $rotRen);

dump_bmp('mask raw', $list[6]->bitmap());
$maskRen = $list[6]->renderedBitmap();
dump_bmp('mask ren', $maskRen);
echo 'mask ren left=', fmt_px($maskRen, 2, 5), ' right=', fmt_px($maskRen, 15, 5), "\n";

dump_bmp('inline raw', $list[7]->bitmap());
dump_bmp('inline ren', $list[7]->renderedBitmap());

$nested = $list[8]->object(0)->object(0);
dump_bmp('nested raw', $nested->bitmap());
dump_bmp('nested ren', $nested->renderedBitmap());

dump_bmp('frac ren', $list[9]->renderedBitmap());
dump_bmp('flip ren', $list[10]->renderedBitmap());
dump_bmp('degen ren', $list[11]->renderedBitmap());

dump_bmp('explicit mask raw', $list[12]->bitmap());
$explicitMaskRen = $list[12]->renderedBitmap();
dump_bmp('explicit mask ren', $explicitMaskRen);
echo 'explicit mask ren left=', fmt_px($explicitMaskRen, 2, 5), ' right=', fmt_px($explicitMaskRen, 15, 5), "\n";

$det = $list[4];
$det->remove();
dump_bmp('detached raw', $det->bitmap());
$detRen = $det->renderedBitmap();
dump_bmp('detached ren', $detRen);
echo 'detached ren left=', fmt_px($detRen, 2, 5), ' right=', fmt_px($detRen, 15, 5), "\n";

$keepRaw = $list[0]->bitmap();
$keepRen = $list[0]->renderedBitmap();
unset($list, $det, $nested, $page, $doc);
var_dump($keepRaw->width(), $keepRaw->height(), strlen($keepRaw->toPng()) > 0, strlen($keepRen->toPng()) > 0);

$bigFlate = gzcompress(str_repeat("\x00", 2048 * 2048 * 3));
$oomPdf = page_pdf(
    100,
    100,
    'q 2048 0 0 2048 0 0 cm /Big Do Q',
    '/XObject << /Big 6 0 R >>',
    [image_xobject($bigFlate, 2048, 2048, '/DeviceRGB', 8, '/Filter /FlateDecode ')],
);
unset($bigFlate);
$bigObj = Document::fromString($oomPdf)->page(0)->object(0);
unset($oomPdf);

foreach (['bitmap' => 'reading the image bitmap', 'renderedBitmap' => 'reading the rendered image bitmap'] as $method => $what) {
    expect_oom($method, fn() => $bigObj->$method(), $what);
}
?>
--EXPECT--
rgb raw: 2x2 Bgr p0=rgb=(255,0,0)
rgb raw p1=rgb=(0,255,0) p2=rgb=(0,0,255) p3=rgb=(255,255,255)
NULL
NULL
bool(true)
bool(true)
rgb ren: 20x20 Bgra p0=rgba=(255,0,0,255)
NULL
NULL
gray raw: 2x1 Gray p0=gray=32
gray ren: 20x10 Bgra p0=rgba=(32,32,32,255)
cmyk raw: 1x1 Bgr p0=rgb=(238,29,35)
cmyk ren: 10x10 Bgra p0=rgba=(238,29,35,255)
idx raw: 2x1 Bgr p0=rgb=(255,0,0)
idx ren: 20x10 Bgra p0=rgba=(255,0,0,255)
smask raw: 2x1 Bgr p0=rgb=(255,0,0)
smask ren: 20x10 Bgra p0=rgba=(255,0,0,0)
smask ren left=rgba=(255,0,0,0) right=rgba=(255,0,0,128)
rot raw: 2x2 Bgr p0=rgb=(255,0,0)
rot ren: 20x10 Bgra p0=rgba=(0,255,0,255)
mask raw: 2x1 Gray p0=gray=0
mask ren: 20x10 Bgra p0=rgba=(255,0,0,0)
mask ren left=rgba=(255,0,0,0) right=rgba=(255,0,0,255)
inline raw: 2x1 Bgr p0=rgb=(255,0,0)
inline ren: 20x10 Bgra p0=rgba=(255,0,0,255)
nested raw: 2x1 Bgr p0=rgb=(255,0,0)
nested ren: 20x10 Bgra p0=rgba=(255,0,0,0)
frac ren: 21x11 Bgra p0=rgba=(255,0,0,255)
flip ren: 20x10 Bgra p0=rgba=(255,255,255,255)
degen ren: null
explicit mask raw: 2x1 Bgr p0=rgb=(255,0,0)
explicit mask ren: 20x10 Bgra p0=rgba=(255,0,0,255)
explicit mask ren left=rgba=(255,0,0,255) right=rgba=(255,0,0,0)
detached raw: 2x1 Bgr p0=rgb=(255,0,0)
detached ren: 20x10 Bgra p0=rgba=(255,0,0,0)
detached ren left=rgba=(255,0,0,0) right=rgba=(255,0,0,128)
int(2)
int(2)
bool(true)
bool(true)
bitmap: MemoryException
renderedBitmap: MemoryException
