--TEST--
ImageObject::pixelWidth(), pixelHeight(), metadata(), ImageMetadata and ColorSpace
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\ColorSpace;
use Pdfium\Document;
use Pdfium\ImageMetadata;

echo 'ColorSpace: ', implode(', ', array_map(fn($c) => $c->name, ColorSpace::cases())), "\n";
echo_outcome(fn() => new ImageMetadata());

function dump_meta(string $label, Pdfium\ImageObject $img): void
{
    $m = $img->metadata();
    printf(
        "%s: px=%dx%d meta=%dx%d dpi=%.1fx%.1f bpp=%s cs=%s mcid=%s\n",
        $label,
        $img->pixelWidth(),
        $img->pixelHeight(),
        $m->width,
        $m->height,
        $m->horizontalDpi,
        $m->verticalDpi,
        $m->bitsPerPixel === null ? 'null' : (string) $m->bitsPerPixel,
        $m->colorSpace->name,
        $m->markedContentId === null ? 'null' : (string) $m->markedContentId,
    );
}

$icc = icc_profile();
$content = implode("\n", [
    'q 72 0 0 36 0 0 cm /ImRgb Do Q',
    'q 72 0 0 72 0 0 cm /ImGray Do Q',
    'q 72 0 0 72 0 0 cm /ImCmyk Do Q',
    'q 72 0 0 72 0 0 cm /ImIdx Do Q',
    'q 72 0 0 72 0 0 cm /ImCalG Do Q',
    'q 72 0 0 72 0 0 cm /ImCalR Do Q',
    'q 72 0 0 72 0 0 cm /ImLab Do Q',
    'q 72 0 0 72 0 0 cm /ImIcc Do Q',
    'q 72 0 0 72 0 0 cm /ImSep Do Q',
    'q 72 0 0 72 0 0 cm /ImDevN Do Q',
    '/Figure << /MCID 7 >> BDC q 72 0 0 72 0 0 cm /ImRgb Do Q EMC',
    'q 2 0 0 2 0 0 cm /Fm1 Do Q',
    'q 0 0 0 0 10 10 cm /ImRgb Do Q',
    "q 72 0 0 72 0 0 cm BI /W 2 /H 1 /CS /RGB /BPC 8 ID \xff\x00\x00\x00\xff\x00 EI Q",
    'q 72 0 0 72 0 0 cm /ImMask Do Q',
]);

$pdf = page_pdf(
    612,
    792,
    $content,
    '/XObject << /ImRgb 6 0 R /ImGray 7 0 R /ImCmyk 8 0 R /ImIdx 9 0 R /ImCalG 10 0 R '
        . '/ImCalR 11 0 R /ImLab 12 0 R /ImIcc 13 0 R /ImSep 15 0 R /ImMask 17 0 R /Fm1 18 0 R /ImDevN 19 0 R >>',
    [
        image_xobject(str_repeat("\xff\x00\x00", 8), 4, 2),
        image_xobject("\x80\x40", 2, 1, '/DeviceGray'),
        image_xobject("\xff\x00\x00\x00", 1, 1, '/DeviceCMYK'),
        image_xobject("\x00\x01", 2, 1, '[/Indexed /DeviceRGB 1 <ff000000ff00>]'),
        image_xobject("\x80", 1, 1, '[/CalGray << /WhitePoint [0.9505 1 1.089] >>]'),
        image_xobject("\xff\x00\x00", 1, 1, '[/CalRGB << /WhitePoint [0.9505 1 1.089] >>]'),
        image_xobject("\x80\x80\x80", 1, 1, '[/Lab << /WhitePoint [0.9505 1 1.089] >>]'),
        image_xobject("\xff\x00\x00", 1, 1, '[/ICCBased 14 0 R]'),
        stream_obj($icc, '/N 3 /Alternate /DeviceRGB '),
        image_xobject("\xff", 1, 1, '[/Separation /Spot /DeviceRGB 16 0 R]'),
        '<< /FunctionType 2 /Domain [0 1] /C0 [1 1 1] /C1 [1 0 0] /N 1 >>',
        image_mask(),
        form_xobject('q 36 0 0 36 0 0 cm /ImRgb Do Q', 100, 100, '/Resources << /XObject << /ImRgb 6 0 R >> >> '),
        image_xobject("\xff\x00", 1, 1, '[/DeviceN [/Cyan /Magenta] /DeviceRGB 20 0 R]'),
        '<< /FunctionType 2 /Domain [0 1 0 1] /C0 [1 1 1] /C1 [0 0 1] /N 1 >>',
    ],
);
$doc = Document::fromString($pdf);
$page = $doc->page(0);
$objs = $page->objects();

dump_meta('rgb', $objs[0]);
dump_meta('gray', $objs[1]);
dump_meta('cmyk', $objs[2]);
dump_meta('indexed', $objs[3]);
dump_meta('calgray', $objs[4]);
dump_meta('calrgb', $objs[5]);
dump_meta('lab', $objs[6]);
dump_meta('icc', $objs[7]);
dump_meta('sep', $objs[8]);
dump_meta('devn', $objs[9]);
dump_meta('mcid', $objs[10]);
dump_meta('form', $objs[11]->object(0));

$deg = $objs[12]->metadata();
var_dump(is_finite($deg->horizontalDpi), is_finite($deg->verticalDpi));

dump_meta('inline', $objs[13]);
dump_meta('mask', $objs[14]);

$origMeta = $objs[0]->metadata();
$cloned = clone $origMeta;
$rt = unserialize(serialize($origMeta));
var_dump($cloned == $origMeta, $rt == $origMeta, $rt->colorSpace === ColorSpace::DeviceRgb);

$detached = $objs[0];
$detached->remove();
dump_meta('detached', $detached);

$detachedMcid = $objs[10];
$detachedMcid->remove();
dump_meta('detached mcid', $detachedMcid);
?>
--EXPECT--
ColorSpace: Unknown, DeviceGray, DeviceRgb, DeviceCmyk, CalGray, CalRgb, Lab, IccBased, Separation, DeviceN, Indexed, Pattern
Error: Call to private Pdfium\ImageMetadata::__construct() from global scope
rgb: px=4x2 meta=4x2 dpi=4.0x4.0 bpp=24 cs=DeviceRgb mcid=null
gray: px=2x1 meta=2x1 dpi=2.0x1.0 bpp=8 cs=DeviceGray mcid=null
cmyk: px=1x1 meta=1x1 dpi=1.0x1.0 bpp=24 cs=DeviceCmyk mcid=null
indexed: px=2x1 meta=2x1 dpi=2.0x1.0 bpp=8 cs=Indexed mcid=null
calgray: px=1x1 meta=1x1 dpi=1.0x1.0 bpp=8 cs=CalGray mcid=null
calrgb: px=1x1 meta=1x1 dpi=1.0x1.0 bpp=24 cs=CalRgb mcid=null
lab: px=1x1 meta=1x1 dpi=1.0x1.0 bpp=24 cs=Lab mcid=null
icc: px=1x1 meta=1x1 dpi=1.0x1.0 bpp=24 cs=IccBased mcid=null
sep: px=1x1 meta=1x1 dpi=1.0x1.0 bpp=8 cs=Separation mcid=null
devn: px=1x1 meta=1x1 dpi=1.0x1.0 bpp=24 cs=DeviceN mcid=null
mcid: px=4x2 meta=4x2 dpi=4.0x2.0 bpp=24 cs=DeviceRgb mcid=7
form: px=4x2 meta=4x2 dpi=8.0x4.0 bpp=24 cs=DeviceRgb mcid=null
bool(true)
bool(true)
inline: px=2x1 meta=2x1 dpi=2.0x1.0 bpp=24 cs=DeviceRgb mcid=null
mask: px=2x1 meta=2x1 dpi=2.0x1.0 bpp=1 cs=Unknown mcid=null
bool(true)
bool(true)
bool(true)
detached: px=4x2 meta=4x2 dpi=4.0x4.0 bpp=null cs=Unknown mcid=null
detached mcid: px=4x2 meta=4x2 dpi=4.0x2.0 bpp=null cs=Unknown mcid=7
