--TEST--
While another thread is inside PDFium, PageXObject::fromPage(), Page::stamp(), Page::drawText() and Page::images() throw BusyException and change nothing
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

use Pdfium\Document;
use Pdfium\PageXObject;

$source = Document::fromString(page_pdf(100, 100, '0 0 10 10 re f'));
$open = static function () use ($source): array {
    return with_retry(static function () use ($source): array {
        $doc = Document::fromString(page_pdf(100, 100, 'q 10 0 0 10 0 0 cm /Im Do Q', '/XObject << /Im 6 0 R >>', [image_xobject()]));
        $page = $doc->page(0);
        return [$doc, $page, PageXObject::fromPage($doc, $source, 0), $page->images()[0]];
    });
};
$state = static function (array $parts): string {
    return with_retry(static function () use ($parts): string {
        return $parts[1]->text() . '|' . count($parts[1]->images());
    });
};
$parts = $open();
$initial = $state($parts);

$ops = [
    'PageXObject::fromPage()' => fn(array $p) => PageXObject::fromPage($p[0], $source, 0),
    'Page::stamp()' => fn(array $p) => $p[1]->stamp($p[2], x: 0, y: 0, scale: 0.5, under: true),
    'Page::drawText()' => fn(array $p) => $p[1]->drawText('Busy', 10, 10),
    'Page::measureText()' => fn(array $p) => $p[1]->measureText('Busy'),
    'Page::images()' => fn(array $p) => $p[1]->images(),
    'PageImage::renderedBitmap()' => fn(array $p) => $p[3]->renderedBitmap(),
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
