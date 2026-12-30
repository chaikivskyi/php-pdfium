--TEST--
While another thread is inside PDFium, page composing, drawing and listing methods and named destinations throw BusyException and change nothing
--EXTENSIONS--
pdfium
--SKIPIF--
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--ENV--
ZEND_DONT_UNLOAD_MODULES=1
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;
use Pdfium\PageXObject;
use Pdfium\Rect;

$source = Document::fromString(page_pdf(100, 100, '0 0 10 10 re f'));
$open = static function () use ($source): array {
    return with_retry(static function () use ($source): array {
        $doc = Document::fromString(page_pdf(100, 100, 'q 10 0 0 10 0 0 cm /Im Do Q', '/XObject << /Im 6 0 R >>', [image_xobject()]));
        $page = $doc->page(0);
        $black = $source->page(0)->render(72, region: new Rect(0, 0, 10, 10));
        return [$doc, $page, PageXObject::fromPage($doc, $source, 0), $page->images()[0], $black, $page->textPage()];
    });
};
$state = static function (array $parts): string {
    return with_retry(static function () use ($parts): string {
        $page = $parts[1];
        return implode('|', [$page->width(), $page->height(), $page->text(), count($page->images()), md5($page->render(72)->toPng())]);
    });
};
$parts = $open();
$initial = $state($parts);

$ops = [
    'PageXObject::fromPage()' => fn(array $p) => PageXObject::fromPage($p[0], $source, 0),
    'Page::stamp()' => fn(array $p) => $p[1]->stamp($p[2], x: 40, y: 40, scale: 0.5, under: true),
    'Page::drawText()' => fn(array $p) => $p[1]->drawText('Busy', 10, 10),
    'Page::measureText()' => fn(array $p) => $p[1]->measureText('Busy'),
    'Page::images()' => fn(array $p) => $p[1]->images(),
    'PageImage::renderedBitmap()' => fn(array $p) => $p[3]->renderedBitmap(),
    'Page::drawRect()' => fn(array $p) => $p[1]->drawRect(new Rect(60, 60, 80, 80), fill: new Color(0, 0, 0)),
    'Page::drawLine()' => fn(array $p) => $p[1]->drawLine(10, 90, 90, 90),
    'Page::drawImage()' => fn(array $p) => $p[1]->drawImage($p[4], x: 20, y: 60),
    'Page::fonts()' => fn(array $p) => $p[1]->fonts(),
    'TextPage::runs()' => fn(array $p) => $p[5]->runs(),
    'Document::namedDestinations()' => fn(array $p) => $p[0]->namedDestinations(),
    'Document::namedDestination()' => fn(array $p) => $p[0]->namedDestination('intro'),
];

$busyOps = [];
$renderer = null;
$renders = 0;

try {
    $renderer = renderer_start();
    $end = microtime(true) + 10;
    while (count($busyOps) < count($ops) && microtime(true) < $end) {
        foreach ($ops as $name => $try) {
            if (isset($busyOps[$name])) {
                continue;
            }
            usleep(random_int(0, 5000));
            try {
                $try($parts);
                $parts = $open();
            } catch (Pdfium\BusyException $e) {
                $busyOps[$name] = $state($parts) === $initial;
            }
        }
    }
} finally {
    if ($renderer !== null) {
        $renders = renderer_stop($renderer);
    }
}
var_dump($renders > 0);
foreach (array_keys($ops) as $name) {
    echo "busy $name changed nothing: ", ($busyOps[$name] ?? false) ? 'yes' : 'no', "\n";
}
?>
--EXPECT--
bool(true)
busy PageXObject::fromPage() changed nothing: yes
busy Page::stamp() changed nothing: yes
busy Page::drawText() changed nothing: yes
busy Page::measureText() changed nothing: yes
busy Page::images() changed nothing: yes
busy PageImage::renderedBitmap() changed nothing: yes
busy Page::drawRect() changed nothing: yes
busy Page::drawLine() changed nothing: yes
busy Page::drawImage() changed nothing: yes
busy Page::fonts() changed nothing: yes
busy TextPage::runs() changed nothing: yes
busy Document::namedDestinations() changed nothing: yes
busy Document::namedDestination() changed nothing: yes
