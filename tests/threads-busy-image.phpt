--TEST--
While another thread is inside PDFium, ImageObject extraction methods throw BusyException and change nothing
--EXTENSIONS--
pdfium
--SKIPIF--
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';

use Pdfium\Document;

$icc = icc_profile();
$pdf = page_pdf(
    100,
    100,
    'q 10 0 0 10 0 0 cm /Im Do Q',
    '/XObject << /Im 6 0 R >>',
    [
        image_xobject(gzcompress("\xff\x00\x00"), 1, 1, '[/ICCBased 7 0 R]', 8, '/Filter /FlateDecode '),
        stream_obj(gzcompress($icc), '/N 3 /Alternate /DeviceRGB /Filter /FlateDecode '),
    ],
);

$doc = Document::fromString($pdf);
$page = $doc->page(0);
$img = $page->object(0);

$state = fn(): string => with_retry(function () use ($img): string {
    $m = $img->metadata();
    return implode('|', [
        $img->pixelWidth(),
        $img->pixelHeight(),
        $m->colorSpace->name,
        implode(',', $img->filters()),
        strlen($img->rawData() ?? ''),
        strlen($img->decodedData() ?? ''),
        strlen($img->iccProfile() ?? ''),
        $img->bitmap()?->width() ?? 0,
        $img->renderedBitmap()?->width() ?? 0,
    ]);
});

$ops = [
    'ImageObject::pixelWidth()' => fn() => $img->pixelWidth(),
    'ImageObject::pixelHeight()' => fn() => $img->pixelHeight(),
    'ImageObject::metadata()' => fn() => $img->metadata(),
    'ImageObject::rawData()' => fn() => $img->rawData(),
    'ImageObject::decodedData()' => fn() => $img->decodedData(),
    'ImageObject::filters()' => fn() => $img->filters(),
    'ImageObject::iccProfile()' => fn() => $img->iccProfile(),
    'ImageObject::bitmap()' => fn() => $img->bitmap(),
    'ImageObject::renderedBitmap()' => fn() => $img->renderedBitmap(),
];
$busyOps = [];

$renderer = renderer_start();

$end = microtime(true) + 10;
while (count($busyOps) < count($ops) && microtime(true) < $end) {
    foreach ($ops as $name => $try) {
        if (isset($busyOps[$name])) {
            continue;
        }
        $before = $state();
        usleep(random_int(0, 5000));
        try {
            $try();
        } catch (Pdfium\BusyException $e) {
            $busyOps[$name] = $state() === $before;
        }
    }
}

$renders = renderer_stop($renderer);
var_dump($renders > 0);
foreach (array_keys($ops) as $name) {
    echo "busy $name changed nothing: ", ($busyOps[$name] ?? false) ? 'yes' : 'no', "\n";
}
?>
--EXPECT--
bool(true)
busy ImageObject::pixelWidth() changed nothing: yes
busy ImageObject::pixelHeight() changed nothing: yes
busy ImageObject::metadata() changed nothing: yes
busy ImageObject::rawData() changed nothing: yes
busy ImageObject::decodedData() changed nothing: yes
busy ImageObject::filters() changed nothing: yes
busy ImageObject::iccProfile() changed nothing: yes
busy ImageObject::bitmap() changed nothing: yes
busy ImageObject::renderedBitmap() changed nothing: yes
