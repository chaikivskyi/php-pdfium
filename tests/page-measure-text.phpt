--TEST--
Page::measureText(): standard and TTF widths, right-alignment, shared font cache, does not dirty page, validation errors, and stream wrapper deleting page during font read in drawText() and measureText()
--EXTENSIONS--
pdfium
--ENV--
ZEND_DONT_UNLOAD_MODULES=1
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\FileException;
use Pdfium\FormatException;
use Pdfium\PdfiumException;

echo "-- standard font\n";
$doc = Document::create();
$page = $doc->addPage(300, 100);
$wEmpty = $page->measureText('');
$w12 = $page->measureText('Hello', 12.0);
$w24 = $page->measureText('Hello', 24.0);
$wSpaced = $page->measureText('A B', 12.0);
$wTight = $page->measureText('AB', 12.0);
var_dump(
    $wEmpty === 0.0,
    $w12 > 0.0,
    abs($w24 - 2.0 * $w12) < 0.05,
    $wSpaced > $wTight,
);

echo "-- right-alignment\n";
$label = 'Page 1 of 2';
$lw = $page->measureText($label, size: 12.0);
$page->drawText($label, x: 280.0 - $lw, y: 40.0, size: 12.0);
$reloaded = Document::fromString($doc->toString())->page(0);
$tp = $reloaded->textPage();
$match = $tp->search($label)[0];
$chars = $tp->chars($match->index, $match->length);
$last = end($chars);
var_dump(abs($last->box->right - 280.0) < 3.0);

echo "-- Ukrainian TTF and shared font cache\n";
$ttf = __DIR__ . '/fixtures/fonts/PdfiumTestText.ttf';
$ttfDoc = Document::create();
$ttfPage = $ttfDoc->addPage(300, 100);
$uw = $ttfPage->measureText('Привіт', size: 10.0, fontFile: $ttf);
var_dump($uw === 36.0);
$ttfPage->drawText('Привіт', x: 10, y: 40, size: 10.0, fontFile: $ttf);
$saved = $ttfDoc->toString();
var_dump(strlen($saved) > 10000 && strlen($saved) < 100000);
var_dump(trim(Document::fromString($saved)->page(0)->text()) === 'Привіт');

echo "-- does not mark page dirty\n";
$shading = Document::fromString(page_pdf(100, 100, '/Sh1 sh', SHADING_RESOURCES));
$shPage = $shading->page(0);
var_dump($shPage->measureText('Label', 12.0) > 0.0);
var_dump(strlen($shading->toString()) > 0);

echo "-- validation errors\n";
$cases = [
    'bad utf8' => fn() => $page->measureText("\xff"),
    'nul text' => fn() => $page->measureText("a\0b"),
    'zero size' => fn() => $page->measureText('a', size: 0),
    'neg size' => fn() => $page->measureText('a', size: -1),
    'tiny size' => fn() => $page->measureText('a', size: 1e-50),
    'nan size' => fn() => $page->measureText('a', size: NAN),
    'inf size' => fn() => $page->measureText('a', size: INF),
    'empty font' => fn() => $page->measureText('a', font: ''),
    'empty fontFile' => fn() => $page->measureText('a', fontFile: ''),
    'missing fontFile' => fn() => $page->measureText('a', fontFile: __DIR__ . '/no-such-font.ttf'),
    'bad fontFile' => fn() => $page->measureText('a', fontFile: __DIR__ . '/fixtures/not-a-pdf.txt'),
    'unknown font' => fn() => $page->measureText('a', font: 'NoSuchFontXYZ'),
    'deleted page' => function () {
        $d = Document::create();
        $p = $d->addPage(100, 100);
        $d->deletePage(0);
        $p->measureText('a');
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

echo "-- stream wrapper deleting page during font read\n";
class DeletingFontStream
{
    public static ?Document $doc = null;
    public static string $bytes = '';
    private int $pos = 0;
    public mixed $context = null;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        $this->pos = 0;
        self::$doc?->deletePage(0);
        return true;
    }

    public function stream_read(int $count): string
    {
        $chunk = substr(self::$bytes, $this->pos, $count);
        $this->pos += strlen($chunk);
        return $chunk;
    }

    public function stream_eof(): bool
    {
        return $this->pos >= strlen(self::$bytes);
    }

    public function stream_stat(): array
    {
        return ['size' => strlen(self::$bytes)];
    }
}

stream_wrapper_register('delfont', DeletingFontStream::class);
DeletingFontStream::$bytes = file_get_contents($ttf);
try {
    foreach (['drawText', 'measureText'] as $method) {
        $d = Document::create();
        $p = $d->addPage(200, 100);
        DeletingFontStream::$doc = $d;
        try {
            if ($method === 'drawText') {
                $p->drawText('A', 10, 10, fontFile: 'delfont://font.ttf');
            } else {
                $p->measureText('A', fontFile: 'delfont://font.ttf');
            }
            echo "$method: did not throw\n";
        } catch (PdfiumException $e) {
            echo "$method: ", $e->getMessage(), "\n";
        }
    }
} finally {
    DeletingFontStream::$doc = null;
    stream_wrapper_unregister('delfont');
}
?>
--EXPECT--
-- standard font
bool(true)
bool(true)
bool(true)
bool(true)
-- right-alignment
bool(true)
-- Ukrainian TTF and shared font cache
bool(true)
bool(true)
bool(true)
-- does not mark page dirty
bool(true)
bool(true)
-- validation errors
bad utf8: ValueError
nul text: ValueError
zero size: ValueError
neg size: ValueError
tiny size: ValueError
nan size: ValueError
inf size: ValueError
empty font: ValueError
empty fontFile: ValueError
missing fontFile: Pdfium\FileException
bad fontFile: Pdfium\FormatException
unknown font: Pdfium\PdfiumException
deleted page: Pdfium\PdfiumException
-- stream wrapper deleting page during font read
drawText: The page was deleted from its document
measureText: The page was deleted from its document
