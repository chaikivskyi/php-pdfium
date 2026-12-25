--TEST--
While another thread is inside PDFium, PageXObject::fromPage(), toFormObject(), Page::stamp() and Page::transform() throw BusyException and change nothing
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
use Pdfium\Matrix;
use Pdfium\PageXObject;

$source = Document::fromString(page_pdf(100, 100, '0 0 10 10 re f'));
$open = static function () use ($source): array {
    return with_retry(static function () use ($source): array {
        $doc = Document::fromString(page_pdf(100, 100, '0 0 10 10 re f'));
        return [$doc, $doc->page(0), PageXObject::fromPage($doc, $source, 0)];
    });
};
$state = static function (array $parts): string {
    return with_retry(static function () use ($parts): string {
        $b = $parts[1]->object(0)->bounds();
        return $parts[1]->objectCount() . " $b->left $b->bottom $b->right $b->top";
    });
};
$parts = $open();
$initial = $state($parts);

$ops = [
    'PageXObject::fromPage()' => fn(array $p) => PageXObject::fromPage($p[0], $source, 0),
    'PageXObject::toFormObject()' => fn(array $p) => $p[2]->toFormObject(),
    'Page::stamp()' => fn(array $p) => $p[1]->stamp($p[2], new Matrix(0.5, 0, 0, 0.5, 0, 0), true),
    'Page::transform()' => fn(array $p) => $p[1]->transform(new Matrix(0.5, 0, 0, 0.5, 0, 0), annotations: true),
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
busy PageXObject::toFormObject() changed nothing: yes
busy Page::stamp() changed nothing: yes
busy Page::transform() changed nothing: yes
