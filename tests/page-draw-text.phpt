--TEST--
Page::drawText(): standard font, colour, size, rotation, Ukrainian TTF font caching, invisible OCR text, missing glyphs, subsetFonts, under, and validation errors
--EXTENSIONS--
pdfium
--ENV--
ZEND_DONT_UNLOAD_MODULES=1
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;
use Pdfium\FileException;
use Pdfium\FormatException;
use Pdfium\PdfiumException;
use Pdfium\Rect;

function non_white_pixels(Document $doc, int $page = 0): int
{
    $pixels = $doc->page($page)->render(dpi: 72)->pixels();
    $n = 0;
    for ($i = 0, $len = strlen($pixels); $i < $len; $i += 4) {
        if ($pixels[$i] !== "\xff" || $pixels[$i + 1] !== "\xff" || $pixels[$i + 2] !== "\xff") {
            $n++;
        }
    }
    return $n;
}

echo "-- standard font, colour, size, rotation\n";
$doc = Document::create();
$page = $doc->addPage(300, 200);
$page->drawText('Page 1 of 2', x: 20, y: 20, size: 12, color: new Color(255, 0, 0));
$page->drawText('Rot90', x: 150, y: 150, size: 10, rotation: 90);
$page->drawText('Rot180', x: 200, y: 120, size: 10, rotation: 180);
$page->drawText('Rot270', x: 100, y: 60, size: 10, rotation: 270);
$page->drawText('Rot45', x: 120, y: 100, size: 10, rotation: 45);
$reloaded = Document::fromString($doc->toString());
$text = $reloaded->page(0)->text();
foreach (['Page 1 of 2', 'Rot90', 'Rot180', 'Rot270', 'Rot45'] as $needle) {
    echo "$needle: ", str_contains($text, $needle) ? 'yes' : 'no', "\n";
}
echo 'inked: ', non_white_pixels($reloaded) > 0 ? 'yes' : 'no', "\n";
$chars = $reloaded->page(0)->textPage()->search('Page 1 of 2');
$firstChar = $reloaded->page(0)->textPage()->chars($chars[0]->index, 1)[0];
echo 'color: ', color($firstChar->fillColor), "\n";
echo 'size: ', $firstChar->fontSize, "\n";
$rot90 = $reloaded->page(0)->textPage()->search('Rot90')[0];
$rot90Char = $reloaded->page(0)->textPage()->chars($rot90->index, 1)[0];
echo 'rot90 angle: ', $rot90Char->angle, "\n";

echo "-- invisible OCR layer\n";
$doc = Document::create();
$page = $doc->addPage(300, 100);
$page->drawText('Hidden OCR text', x: 10, y: 40, size: 14, invisible: true);
$reloaded = Document::fromString($doc->toString());
echo 'text: ', json_encode(trim($reloaded->page(0)->text())), "\n";
echo 'search hits: ', count($reloaded->page(0)->textPage()->search('OCR')), "\n";
echo 'inked pixels: ', non_white_pixels($reloaded), "\n";

echo "-- missing glyphs vanish silently (Ukrainian in Helvetica)\n";
$doc = Document::create();
$page = $doc->addPage(300, 100);
$page->drawText('Привіт A', x: 10, y: 40, size: 12);
$reloaded = Document::fromString($doc->toString());
echo 'text: ', json_encode(trim($reloaded->page(0)->text())), "\n";

try {
    $page->drawText('Привіт', x: 10, y: 20);
} catch (Pdfium\PdfiumException $e) {
    echo $e->getMessage(), "\n";
}

echo "-- Ukrainian TTF font and caching across pages\n";
$ttf = __DIR__ . '/fixtures/fonts/PdfiumTestText.ttf';
$doc = Document::create();
for ($i = 0; $i < 20; $i++) {
    $doc->addPage(300, 100)->drawText('Привіт ' . $i, x: 10, y: 40, size: 12, fontFile: $ttf);
}
$full = $doc->toString();
$subset = $doc->toString(subsetFonts: true);
echo 'full > 10000: ', strlen($full) > 10000 ? 'yes' : 'no', "\n";
echo 'cached once (< 100000): ', strlen($full) < 100000 ? 'yes' : 'no', "\n";
echo 'subset smaller: ', strlen($subset) < strlen($full) ? 'yes' : 'no', "\n";
$rFull = Document::fromString($full);
$rSub = Document::fromString($subset);
echo 'page 0: ', trim($rFull->page(0)->text()), "\n";
echo 'page 19: ', trim($rFull->page(19)->text()), "\n";
echo 'subset page 0: ', trim($rSub->page(0)->text()), "\n";
echo 'subset page 19: ', trim($rSub->page(19)->text()), "\n";

echo "-- under\n";
$blue = new Color(0, 0, 255);
$green = new Color(0, 255, 0);
$bar = fn(Color $c, bool $under) => ['I', 0, 0, 100, $c, 'Helvetica-Bold', null, 0.0, false, $under];
$draw = [
    'over' => function ($page) use ($bar, $blue) {
        $page->drawRect(new Rect(0, 0, 100, 30), fill: new Color(255, 0, 0));
        $page->drawText(...$bar($blue, false));
    },
    'under' => function ($page) use ($bar, $blue) {
        $page->drawRect(new Rect(0, 0, 100, 30), fill: new Color(255, 0, 0));
        $page->drawText(...$bar($blue, true));
    },
    'under twice' => function ($page) use ($bar, $blue, $green) {
        $page->drawText(...$bar($blue, true));
        $page->drawText(...$bar($green, true));
    },
    'opaque background' => function ($page) use ($bar, $blue) {
        $page->drawRect(new Rect(0, 0, 100, 100), fill: new Color(255, 0, 0));
        $page->drawText(...$bar($blue, true));
    },
];
foreach ($draw as $name => $fn) {
    [$doc, $page] = blank_page();
    $fn($page);
    foreach (['live' => $doc, 'saved' => reopen($doc)] as $label => $d) {
        $bmp = $d->page(0)->render(dpi: 72);
        echo "$name $label: ", pixel_rgba($bmp, 14, 85), ' | ', pixel_rgba($bmp, 14, 50),
            ' | ', json_encode(trim($d->page(0)->text())), "\n";
    }
}

[$doc, $page] = blank_page();
$page->drawText('Body', 10, 80);
$page->drawText('Mark', 10, 20, under: true);
foreach ([$doc, reopen($doc)] as $d) {
    $text = $d->page(0)->text();
    echo 'mark first: ', strpos($text, 'Mark') < strpos($text, 'Body') ? 'yes' : 'no', "\n";
}

[$doc, $page] = blank_page(200, 100);
$page->drawText('Body', 10, 50);
$page->drawText('Mark', 60, 50, under: true);
foreach ([$doc, reopen($doc)] as $d) {
    echo 'same line: ', trim($d->page(0)->text()), "\n";
}

[$doc, $page] = blank_page();
$page->drawText('Hidden', 10, 40, invisible: true, under: true);
$saved = reopen($doc);
echo 'invisible under: ', non_white_pixels($saved), ' ', trim($saved->page(0)->text()), "\n";

$rotated = [];
foreach ([false, true] as $under) {
    [$doc, $page] = blank_page();
    $page->drawText('Turn', 50, 50, rotation: 45, under: $under);
    $rotated[] = reopen($doc)->page(0)->render(dpi: 72)->pixels();
}
echo 'rotation unchanged: ', $rotated[0] === $rotated[1] ? 'yes' : 'no', "\n";

echo "-- validation errors\n";
$doc = Document::create();
$page = $doc->addPage(100, 100);
$cases = [
    'empty text' => fn() => $page->drawText('', 0, 0),
    'nul text' => fn() => $page->drawText("a\0b", 0, 0),
    'bad utf8' => fn() => $page->drawText("\xff", 0, 0),
    'nan x' => fn() => $page->drawText('a', NAN, 0),
    'inf y' => fn() => $page->drawText('a', 0, INF),
    'huge x' => fn() => $page->drawText('a', 1e39, 0),
    'zero size' => fn() => $page->drawText('a', 0, 0, size: 0),
    'neg size' => fn() => $page->drawText('a', 0, 0, size: -5),
    'tiny size' => fn() => $page->drawText('a', 0, 0, size: 1e-50),
    'nan rotation' => fn() => $page->drawText('a', 0, 0, rotation: NAN),
    'empty font' => fn() => $page->drawText('a', 0, 0, font: ''),
    'empty fontFile' => fn() => $page->drawText('a', 0, 0, fontFile: ''),
    'missing fontFile' => fn() => $page->drawText('a', 0, 0, fontFile: __DIR__ . '/no-such-font.ttf'),
    'bad fontFile' => fn() => $page->drawText('a', 0, 0, fontFile: __DIR__ . '/fixtures/not-a-pdf.txt'),
    'unknown font' => fn() => $page->drawText('a', 0, 0, font: 'NoSuchFontXYZ'),
    'deleted page' => function () {
        $d = Document::create();
        $p = $d->addPage(100, 100);
        $d->deletePage(0);
        $p->drawText('a', 0, 0);
    },
];
foreach ($cases as $name => $fn) {
    try {
        $fn();
        echo "$name: did not throw\n";
    } catch (Throwable $e) {
        echo "$name: ", $e::class, "\n";
    }
}
?>
--EXPECT--
-- standard font, colour, size, rotation
Page 1 of 2: yes
Rot90: yes
Rot180: yes
Rot270: yes
Rot45: yes
inked: yes
color: 255,0,0,255
size: 12
rot90 angle: 270
-- invisible OCR layer
text: "Hidden OCR text"
search hits: 1
inked pixels: 0
-- missing glyphs vanish silently (Ukrainian in Helvetica)
text: "A"
Cannot set text
-- Ukrainian TTF font and caching across pages
full > 10000: yes
cached once (< 100000): yes
subset smaller: yes
page 0: Привіт 0
page 19: Привіт 19
subset page 0: Привіт 0
subset page 19: Привіт 19
-- under
over live: 0,0,255,255 | 0,0,255,255 | "I"
over saved: 0,0,255,255 | 0,0,255,255 | "I"
under live: 255,0,0,255 | 0,0,255,255 | "I"
under saved: 255,0,0,255 | 0,0,255,255 | "I"
under twice live: 0,0,255,255 | 0,0,255,255 | "I"
under twice saved: 0,0,255,255 | 0,0,255,255 | "I"
opaque background live: 255,0,0,255 | 255,0,0,255 | "I"
opaque background saved: 255,0,0,255 | 255,0,0,255 | "I"
mark first: yes
mark first: yes
same line: Body Mark
same line: Body Mark
invisible under: 0 Hidden
rotation unchanged: yes
-- validation errors
empty text: ValueError
nul text: ValueError
bad utf8: ValueError
nan x: ValueError
inf y: ValueError
huge x: ValueError
zero size: ValueError
neg size: ValueError
tiny size: ValueError
nan rotation: ValueError
empty font: ValueError
empty fontFile: ValueError
missing fontFile: Pdfium\FileException
bad fontFile: Pdfium\FormatException
unknown font: Pdfium\PdfiumException
deleted page: Pdfium\PdfiumException
