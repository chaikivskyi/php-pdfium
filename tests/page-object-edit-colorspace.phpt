--TEST--
Writing back an edited page writes colours in other colour spaces (CMYK, Separation, ICCBased, Lab, Indexed, CalRGB) as the RGB PDFium draws them, for paths, text, image masks and the colour a form XObject inherits, so the page looks the same
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;

// One 20 x 20 cell each, 25 points apart from x = 10; the last square is the one edited.
$cells = [
    'path k' => '0 1 0 0 k %X 10 20 20 re f',
    'path K' => '/DeviceCMYK CS 0 0 1 0 SC 6 w %X 20 m %R 20 l S',
    'path cs' => '/DeviceCMYK cs 1 0 0 0 sc %X 10 20 20 re f',
    'text k' => '0 0 1 0 k BT /F1 30 Tf %X 10 Td (I) Tj ET',
    'text K' => '1 0 0 0 K 1 Tr 2 w BT /F1 30 Tf %X 10 Td (I) Tj ET 0 Tr',
    'separation' => '/Sp cs 1 scn %X 10 20 20 re f',
    'icc' => '/Icc cs 0 1 1 0 sc %X 10 20 20 re f',
    'lab' => '/Lab cs 50 80 0 sc %X 10 20 20 re f',
    'indexed' => '/Ix cs 1 sc %X 10 20 20 re f',
    'calrgb' => '/Cal cs 0 1 0 sc %X 10 20 20 re f',
    'gray' => '0.5 g %X 10 20 20 re f',
    'image mask' => '0 1 1 0 k q 20 0 0 20 %X 10 cm /Mk Do Q',
    'form k' => '1 0 1 0 k q 1 0 0 1 %X 0 cm /Fm Do Q',
    'k, ca 0.5' => 'q /Ga gs 0 1 0 0 k %X 10 20 20 re f Q',
    'rgb' => '1 0 0 rg 0 1 0 RG %X 10 20 20 re B',
];
$content = '';
$x = 10;
$at = [];
foreach ($cells as $name => $ops) {
    $content .= str_replace(['%X', '%R'], [$x, $x + 20], $ops) . "\n";
    $at[$name] = $x;
    $x += 25;
}
$content .= "0 0 1 rg $x 10 20 20 re f";
$width = $x + 30;
// The ICC profile (object 6) is not one PDFium can read, so it uses /Alternate.
$resources = '/ColorSpace << /Sp [/Separation /Spot /DeviceCMYK << /FunctionType 2 /Domain [0 1] /C0 [0 0 0 0] '
    . '/C1 [0 1 0 0] /N 1 >>] /Icc [/ICCBased 6 0 R] /Lab [/Lab << /WhitePoint [0.9505 1 1.089] >>] '
    . '/Ix [/Indexed /DeviceRGB 1 <FF000000FF00>] /Cal [/CalRGB << /WhitePoint [0.9505 1 1.089] >>] >> '
    . '/XObject << /Mk 7 0 R /Fm 8 0 R >> /ExtGState << /Ga << /ca 0.5 >> >>';
$pdf = page_pdf($width, 50, $content, $resources, [
    stream_obj('not a profile', '/N 4 /Alternate /DeviceCMYK '),
    stream_obj("\x00", '/Type /XObject /Subtype /Image /Width 1 /Height 1 /ImageMask true /BitsPerComponent 1 '),
    form_xobject('0 10 20 20 re f', 20, 50),
]);

function differences(string $before, string $after, int $width, array $at): string
{
    $a = Document::fromString($before)->page(0)->render(72)->pixels();
    $b = Document::fromString($after)->page(0)->render(72)->pixels();
    $out = '';
    foreach ($at as $name => $x) {
        $max = 0;
        for ($y = 21; $y < 39; $y++) {
            for ($i = ($y * $width + $x + 1) * 4, $end = $i + 18 * 4; $i < $end; $i += 4) {
                for ($k = 0; $k < 3; $k++) {
                    $max = max($max, abs(ord($a[$i + $k]) - ord($b[$i + $k])));
                }
            }
        }
        $out .= sprintf("%s: %s\n", $name, $max <= 1 ? 'same' : "differs by $max");
    }
    return $out;
}

$doc = Document::fromString($pdf);
$objects = iterator_to_array($doc->page(0)->objects());
end($objects)->setFillColor(new Color(0, 255, 0));
$saved = $doc->toString();
echo differences($pdf, $saved, $width, $at);

echo "-- the colours are written as rg and RG\n";
$stream = page_stream($saved);
var_dump(preg_match('/\b(k|K|cs|CS|sc|SC|scn|SCN|g|G)\b/', $stream));
// 0 1 0 0 k is drawn as 237 2 140; 0 0 1 0 K as 255 241 1.
var_dump(str_contains($stream, '.92941177 .007843138 .54901963 rg'), str_contains($stream, '1 .94509804 .003921569 RG'));
// The 0.5 opacity is kept to the 8 bits PageObject::fillColor() reports.
var_dump(str_contains($saved, '/ca .5019608'));
echo 'fill: ', color(Document::fromString($saved)->page(0)->object(0)->fillColor()), "\n";

echo "-- the objects keep the colours they report\n";
foreach ($objects as $i => $o) {
    if ($i !== count($objects) - 1 && $o->fillColor() != Document::fromString($pdf)->page(0)->object($i)->fillColor()) {
        echo "$i changed\n";
    }
}

echo "-- an unedited page keeps its colour spaces\n";
var_dump(pdf_stream_contains(Document::fromString($pdf)->toString(), "0 1 0 0 k {$at['path k']} 10 20 20 re f"));
?>
--EXPECT--
path k: same
path K: same
path cs: same
text k: same
text K: same
separation: same
icc: same
lab: same
indexed: same
calrgb: same
gray: same
image mask: same
form k: same
k, ca 0.5: same
rgb: same
-- the colours are written as rg and RG
int(0)
bool(true)
bool(true)
bool(true)
fill: 237,2,140,255
-- the objects keep the colours they report
-- an unedited page keeps its colour spaces
bool(true)
