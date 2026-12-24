--TEST--
A removed page object is freed with its last PHP reference, not with its document
--EXTENSIONS--
pdfium
--SKIPIF--
<?php
if (!is_readable('/proc/self/status')) die('skip needs /proc/self/status');
if (getenv('LD_PRELOAD') || getenv('USE_ZEND_ALLOC') === '0') die('skip memory checkers inflate the resident size');
?>
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Bitmap;
use Pdfium\BitmapFormat;
use Pdfium\Document;
use Pdfium\ImageObject;

function rss_mb(): float
{
    preg_match('/VmRSS:\s+(\d+)/', file_get_contents('/proc/self/status'), $m);
    return $m[1] / 1024;
}

$bitmap = Bitmap::fromPixels(str_repeat("\1\2\3", 1000 * 1000), 1000, 1000, BitmapFormat::Bgr);
$doc = Document::fromString(objects_pdf(''));
$page = $doc->page(0);
$cycle = function (bool $viaPage) use ($doc, $page, $bitmap): void {
    $image = ImageObject::create($doc);
    $image->setBitmap($bitmap);
    $page->insertObject($image);
    $viaPage ? $page->removeObject(0) : $image->remove();
};
$cycle(true);
$cycle(false);
$before = rss_mb();
for ($i = 0; $i < 30; $i++) {
    $cycle($i % 2 === 0);
}
$grown = rss_mb() - $before;
var_dump($page->objectCount());
echo $grown < 20 ? "freed\n" : sprintf("grew by %.1f MB\n", $grown);
?>
--EXPECT--
int(0)
freed
