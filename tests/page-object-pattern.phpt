--TEST--
PageObject::fillPattern() and strokePattern() render tiling patterns as Bitmaps and return null otherwise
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
use Pdfium\Document;
use Pdfium\MemoryException;

$tile = '1 0 0 rg 0 0 5 5 re f 0 0 1 rg 5 5 5 5 re f';
$fill = '/Pattern cs /P1 scn 10 10 80 80 re f';

function pattern_pdf(string $content, int $size = 10): string
{
    $pattern = "/Type /Pattern /PatternType 1 /PaintType %d /TilingType 1 /BBox [0 0 $size $size] /XStep $size /YStep $size /Resources << >> ";
    $patterns = '/Pattern << /P1 6 0 R /P2 7 0 R >> /ColorSpace << /CS1 [/Pattern /DeviceRGB] >>';
    return page_pdf(612, 792, "1 0 0 rg 300 300 10 10 re f\n$content", "$patterns /XObject << /Im 8 0 R /Rgb 9 0 R /Fm1 10 0 R >>", [
        stream_obj($GLOBALS['tile'], sprintf($pattern, 1)),
        stream_obj('0 0 5 5 re f', sprintf($pattern, 2)),
        stream_obj("\x40\x80", '/Type /XObject /Subtype /Image /Width 2 /Height 2 /ImageMask true /BitsPerComponent 1 '),
        image_xobject(),
        form_xobject($GLOBALS['fill'], 100, 100, "/Resources << $patterns >> "),
    ]);
}

function bpp(BitmapFormat $fmt): int
{
    return match ($fmt) {
        BitmapFormat::Gray => 1,
        BitmapFormat::Bgr => 3,
        BitmapFormat::Bgrx, BitmapFormat::Bgra => 4,
    };
}

function has_rgb(Bitmap $bmp, int $r, int $g, int $b): bool
{
    $step = bpp($bmp->format());
    if ($step < 3) {
        return false;
    }
    $px = $bmp->pixels();
    $w = $bmp->width();
    $h = $bmp->height();
    $stride = $bmp->stride();
    for ($y = 0; $y < $h; $y++) {
        $row = $y * $stride;
        for ($x = 0; $x < $w; $x++) {
            $i = $row + $x * $step;
            if (ord($px[$i]) === $b && ord($px[$i + 1]) === $g && ord($px[$i + 2]) === $r) {
                return true;
            }
        }
    }
    return false;
}

function check_bitmap(?Bitmap $bmp): void
{
    var_dump($bmp instanceof Bitmap);
    var_dump($bmp->width() > 0, $bmp->height() > 0);
    $bpp = bpp($bmp->format());
    var_dump($bmp->stride() === $bmp->width() * $bpp);
    $px = $bmp->pixels();
    var_dump($px !== '' && strlen($px) === $bmp->stride() * $bmp->height());
    var_dump(str_starts_with($bmp->toPng(), "\x89PNG\r\n\x1a\n"));
}

echo "-- coloured tiling fill pattern\n";
$page = Document::fromString(pattern_pdf($fill))->page(0);
$o = $page->object(1);
$bmp = $o->fillPattern();
check_bitmap($bmp);
var_dump(has_rgb($bmp, 255, 0, 0), has_rgb($bmp, 0, 0, 255));
var_dump($o->strokePattern());

echo "-- tiling stroke pattern\n";
$o = Document::fromString(pattern_pdf('/Pattern CS /P1 SCN 4 w 10 10 m 80 80 l S'))->page(0)->object(1);
$bmp = $o->strokePattern();
check_bitmap($bmp);
var_dump(has_rgb($bmp, 255, 0, 0), has_rgb($bmp, 0, 0, 255));
var_dump($o->fillPattern());

echo "-- uncoloured tiling pattern\n";
$o = Document::fromString(pattern_pdf('/CS1 cs 0 1 0 /P2 scn 10 10 80 80 re f'))->page(0)->object(1);
$bmp = $o->fillPattern();
check_bitmap($bmp);
var_dump(has_rgb($bmp, 0, 255, 0));
var_dump($o->strokePattern());

echo "-- objects without a tiling pattern\n";
foreach (Document::fromString(every_object_pdf())->page(0)->objects() as $obj) {
    echo (new ReflectionClass($obj))->getShortName(), ': ';
    var_dump($obj->fillPattern() === null && $obj->strokePattern() === null);
}

echo "-- object inside a FormXObject\n";
$form = Document::fromString(pattern_pdf('/Fm1 Do'))->page(0)->object(1);
var_dump($form->fillPattern(), $form->strokePattern());
$inner = $form->object(0);
$bmp = $inner->fillPattern();
check_bitmap($bmp);
var_dump(has_rgb($bmp, 255, 0, 0), has_rgb($bmp, 0, 0, 255));
var_dump($inner->strokePattern());

echo "-- replacing fill pattern with plain colour\n";
$doc = Document::fromString(pattern_pdf($fill));
$o = $doc->page(0)->object(1);
var_dump($o->fillPattern() instanceof Bitmap);
$o->setFillColor(new Color(0, 255, 0));
var_dump($o->fillPattern());

echo "-- removed object with pattern\n";
$doc = Document::fromString(pattern_pdf($fill));
$removed = $doc->page(0)->removeObject(1);
$bmp = $removed->fillPattern();
check_bitmap($bmp);
var_dump(has_rgb($bmp, 255, 0, 0), has_rgb($bmp, 0, 0, 255));
var_dump($removed->strokePattern());

echo "-- tight memory_limit\n";
$big = Document::fromString(pattern_pdf($fill, 2000))->page(0)->object(1);
$limit = ini_get('memory_limit');
ini_set('memory_limit', (string) (memory_get_usage(true) + (1 << 20)));
try {
    $big->fillPattern();
    echo "unexpected success\n";
} catch (MemoryException $e) {
    echo 'MemoryException: ', str_contains($e->getMessage(), 'Allowed memory size') ? 'ok' : $e->getMessage(), "\n";
} finally {
    ini_set('memory_limit', $limit);
}
?>
--EXPECT--
-- coloured tiling fill pattern
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
NULL
-- tiling stroke pattern
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
NULL
-- uncoloured tiling pattern
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
NULL
-- objects without a tiling pattern
PathObject: bool(true)
TextObject: bool(true)
ImageObject: bool(true)
ShadingObject: bool(true)
FormXObject: bool(true)
-- object inside a FormXObject
NULL
NULL
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
NULL
-- replacing fill pattern with plain colour
bool(true)
NULL
-- removed object with pattern
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
NULL
-- tight memory_limit
MemoryException: ok
