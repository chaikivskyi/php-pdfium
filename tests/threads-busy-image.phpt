--TEST--
While another thread is inside PDFium, ImageObject methods and Document::fromImages() throw BusyException and change nothing
--EXTENSIONS--
pdfium
--SKIPIF--
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';

use Pdfium\Bitmap;
use Pdfium\BitmapFormat;
use Pdfium\Color;
use Pdfium\Document;
use Pdfium\ImageObject;

$icc = icc_profile();
$pdf = page_pdf(
    100,
    100,
    'q 10 0 0 10 0 0 cm /Im Do Q q 10 0 0 10 20 0 cm /Im2 Do Q',
    '/XObject << /Im 6 0 R /Im2 8 0 R >>',
    [
        image_xobject(gzcompress("\xff\x00\x00"), 1, 1, '[/ICCBased 7 0 R]', 8, '/Filter /FlateDecode '),
        stream_obj(gzcompress($icc), '/N 3 /Alternate /DeviceRGB /Filter /FlateDecode '),
        image_xobject(gzcompress("\x00\x00\xff"), 1, 1, '/DeviceRGB', 8, '/Filter /FlateDecode '),
    ],
);

$doc = Document::fromString($pdf);
$page = $doc->page(0);
$img = $page->object(0);
$mut = $page->object(1);

$state = static fn(ImageObject $obj): string => with_retry(function () use ($obj): string {
    $m = $obj->metadata();
    return implode('|', [
        $obj->pixelWidth(),
        $obj->pixelHeight(),
        $m->colorSpace->name,
        implode(',', $obj->filters()),
        strlen($obj->rawData() ?? ''),
        strlen($obj->decodedData() ?? ''),
        strlen($obj->iccProfile() ?? ''),
        $obj->bitmap()?->width() ?? 0,
        $obj->renderedBitmap()?->width() ?? 0,
    ]);
});

$imgInitial = $state($img);

$bmp = Bitmap::create(1, 1, BitmapFormat::Bgr);
$bmp->fillRect(new Color(0, 255, 0), 0, 0, 1, 1);
$jpegBytes = $bmp->toJpeg(100);
$pngBytes = $bmp->toPng();
$jpegFile = sys_get_temp_dir() . '/php-pdfium-busy-image-' . getmypid() . '.jpg';
$pngFile = sys_get_temp_dir() . '/php-pdfium-busy-image-' . getmypid() . '.png';

$ops = [
    'ImageObject::pixelWidth()' => [$img, fn() => $img->pixelWidth()],
    'ImageObject::pixelHeight()' => [$img, fn() => $img->pixelHeight()],
    'ImageObject::metadata()' => [$img, fn() => $img->metadata()],
    'ImageObject::rawData()' => [$img, fn() => $img->rawData()],
    'ImageObject::decodedData()' => [$img, fn() => $img->decodedData()],
    'ImageObject::filters()' => [$img, fn() => $img->filters()],
    'ImageObject::iccProfile()' => [$img, fn() => $img->iccProfile()],
    'ImageObject::bitmap()' => [$img, fn() => $img->bitmap()],
    'ImageObject::renderedBitmap()' => [$img, fn() => $img->renderedBitmap()],
    'ImageObject::create()' => [$img, fn() => ImageObject::create($doc)],
    'ImageObject::setBitmap()' => [$mut, fn() => $mut->setBitmap($bmp)],
    'ImageObject::loadJpegString()' => [$mut, fn() => $mut->loadJpegString($jpegBytes)],
    'ImageObject::loadJpegFile()' => [$mut, fn() => $mut->loadJpegFile($jpegFile)],
    'Document::fromImages()' => [$img, fn() => Document::fromImages([$bmp])],
    'Document::fromImages(file)' => [$img, fn() => Document::fromImages([$pngFile, $bmp])],
];
$busyOps = [];
$bitmapDecodeOk = false;
$renderer = null;
$renders = 0;

try {
    file_put_contents($jpegFile, $jpegBytes);
    file_put_contents($pngFile, $pngBytes);
    $renderer = renderer_start();
    $bitmapDecodeOk = Bitmap::fromPngString($pngBytes)->width() === 1
        && Bitmap::fromPngFile($pngFile)->width() === 1
        && Bitmap::fromJpegString($jpegBytes)->width() === 1
        && Bitmap::fromJpegFile($jpegFile)->width() === 1;
    $end = microtime(true) + 10;
    while (count($busyOps) < count($ops) && microtime(true) < $end) {
        foreach ($ops as $name => [$target, $try]) {
            if (isset($busyOps[$name])) {
                continue;
            }
            $before = $state($target);
            usleep(random_int(0, 5000));
            try {
                $try();
            } catch (Pdfium\BusyException $e) {
                $busyOps[$name] = $state($target) === $before;
            }
        }
    }
} finally {
    if ($renderer !== null) {
        $renders = renderer_stop($renderer);
    }
    @unlink($jpegFile);
    @unlink($pngFile);
}
var_dump($renders > 0);
echo "bitmap decoders never busy: ", $bitmapDecodeOk ? 'yes' : 'no', "\n";
echo "fixture unchanged: ", $state($img) === $imgInitial ? 'yes' : 'no', "\n";
foreach (array_keys($ops) as $name) {
    echo "busy $name changed nothing: ", ($busyOps[$name] ?? false) ? 'yes' : 'no', "\n";
}
?>
--EXPECT--
bool(true)
bitmap decoders never busy: yes
fixture unchanged: yes
busy ImageObject::pixelWidth() changed nothing: yes
busy ImageObject::pixelHeight() changed nothing: yes
busy ImageObject::metadata() changed nothing: yes
busy ImageObject::rawData() changed nothing: yes
busy ImageObject::decodedData() changed nothing: yes
busy ImageObject::filters() changed nothing: yes
busy ImageObject::iccProfile() changed nothing: yes
busy ImageObject::bitmap() changed nothing: yes
busy ImageObject::renderedBitmap() changed nothing: yes
busy ImageObject::create() changed nothing: yes
busy ImageObject::setBitmap() changed nothing: yes
busy ImageObject::loadJpegString() changed nothing: yes
busy ImageObject::loadJpegFile() changed nothing: yes
busy Document::fromImages() changed nothing: yes
busy Document::fromImages(file) changed nothing: yes
