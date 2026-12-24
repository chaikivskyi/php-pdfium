--TEST--
TextObject::renderedBitmap() renders scaled BGRA bitmaps, works inside forms and detached, validates scale and bounds, and handles empty/invisible text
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
use Pdfium\TextObject;

function has_visible_pixel(Bitmap $bmp): bool
{
    $w = $bmp->width();
    $h = $bmp->height();
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            if (rgba_tuple($bmp, $x, $y)[3] > 0) {
                return true;
            }
        }
    }
    return false;
}

$content = implode("\n", [
    'BT /F1 24 Tf 72 700 Td (Hello) Tj ET',
    'BT /F1 24 Tf 72 600 Td ( ) Tj ET',
    'BT /F1 24 Tf 3 Tr 72 500 Td (Hidden) Tj ET',
    'BT /F1 24 Tf 72 400 Td () Tj ET',
]);
$doc = Document::fromString(page_pdf(612, 792, $content));
$page = $doc->page(0);
$objs = $page->objects();
echo 'count=', count($objs), "\n";

$hello = $objs[0];
assert($hello instanceof TextObject);
$b1 = $hello->renderedBitmap();
$b2 = $hello->renderedBitmap(2.0);
var_dump($b1 instanceof Bitmap, $b1->format() === BitmapFormat::Bgra, $b1->width() > 0, $b1->height() > 0, has_visible_pixel($b1));
var_dump($b2 instanceof Bitmap, $b2->format() === BitmapFormat::Bgra, has_visible_pixel($b2));
$ratioW = $b2->width() / $b1->width();
$ratioH = $b2->height() / $b1->height();
var_dump($ratioW >= 1.8 && $ratioW <= 2.2, $ratioH >= 1.8 && $ratioH <= 2.2);

// Inside a FormXObject
$formDoc = Document::fromString(objects_pdf(
    'q 1 0 0 1 50 50 cm /Fm1 Do Q',
    ['Fm1' => ['BT /F1 18 Tf 10 20 Td (Form) Tj ET', '/Font << /F1 5 0 R >>']],
));
$formText = $formDoc->page(0)->object(0)->object(0);
assert($formText instanceof TextObject);
$fb = $formText->renderedBitmap(1.0);
var_dump($fb instanceof Bitmap, $fb->format() === BitmapFormat::Bgra, has_visible_pixel($fb));

// Detached (removed) TextObject
$hello->remove();
$db = $hello->renderedBitmap(1.0);
var_dump($db instanceof Bitmap, $db->format() === BitmapFormat::Bgra, has_visible_pixel($db));

// Invalid scale arguments throw ValueError before calling PDFium
foreach ([
    'zero' => 0.0,
    'neg zero' => -0.0,
    'negative' => -1.0,
    'nan' => NAN,
    'inf' => INF,
    'neg inf' => -INF,
    'subnormal to 0f' => 1e-50,
    'overflow float' => 1e300,
] as $label => $scale) {
    expect_throws($label, ValueError::class, fn() => $hello->renderedBitmap($scale));
}

// Huge scale exceeding 65,500 px/side or 100,000,000 total pixels
expect_throws('side limit', ValueError::class, fn() => $hello->renderedBitmap(2000.0), 'limit per side');
expect_throws('total limit', ValueError::class, fn() => $hello->renderedBitmap(1000.0), 'pixel ceiling');

// Space returns null; invisible (3 Tr) returns a transparent bitmap; empty () Tj is dropped by PDFium on load.
foreach ([1 => 'space', 2 => 'invisible', 3 => 'empty'] as $idx => $label) {
    if (!isset($objs[$idx])) {
        echo "$label: absent\n";
        continue;
    }
    $bmp = $objs[$idx]->renderedBitmap();
    echo "$label: ", ($bmp === null ? 'null' : $bmp->width() . 'x' . $bmp->height() . ' visible=' . (has_visible_pixel($bmp) ? 'true' : 'false')), "\n";
}
?>
--EXPECT--
count=3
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
zero: ok
neg zero: ok
negative: ok
nan: ok
inf: ok
neg inf: ok
subnormal to 0f: ok
overflow float: ok
side limit: ok
total limit: ok
space: null
invisible: 74x19 visible=false
empty: absent
