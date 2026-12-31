--TEST--
Page::images() and PageImage: top-level and nested form XObject images, bounds, metadata, filters, rawData, bitmap, survives drawText/stamp, throws after flatten/deletePage
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (!Pdfium\JPEG_SUPPORT) die('skip needs JPEG support'); ?>
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\ColorSpace;
use Pdfium\Document;
use Pdfium\PageImage;
use Pdfium\PageXObject;
use Pdfium\PdfiumException;

// 2x1 RGB raw image (object 6) drawn directly at (10, 20) scaled 20x10,
// and again inside /Fm (object 7) shifted by (100, 50) scaled 2x.
$raw = "\xff\x00\x00\x00\x00\xff";
$pdf = page_pdf(
    400,
    300,
    "q 20 0 0 10 10 20 cm /Im Do Q\nq 2 0 0 2 100 50 cm /Fm Do Q",
    '/XObject << /Im 6 0 R /Fm 7 0 R >>',
    [
        stream_obj($raw, '/Type /XObject /Subtype /Image /Width 2 /Height 1 /ColorSpace /DeviceRGB /BitsPerComponent 8 '),
        form_xobject('q 20 0 0 10 5 10 cm /Im Do Q', 100, 100, '/Resources << /XObject << /Im 6 0 R >> >> '),
    ],
);

$doc = Document::fromString($pdf);
$page = $doc->page(0);
$images = $page->images();
echo 'count: ', count($images), "\n";
echo 'all PageImage: ', ($images[0] instanceof PageImage && $images[1] instanceof PageImage) ? 'yes' : 'no', "\n";

foreach ($images as $i => $img) {
    $b = $img->bounds();
    $m = $img->metadata();
    printf(
        "img %d: %dx%d bounds=(%g,%g,%g,%g) cs=%s bpp=%d filters=%s raw=%s bmp=%dx%d\n",
        $i,
        $img->pixelWidth(),
        $img->pixelHeight(),
        $b->left,
        $b->bottom,
        $b->right,
        $b->top,
        $m->colorSpace->name,
        $m->bitsPerPixel,
        json_encode($img->filters()),
        bin2hex($img->rawData()),
        $img->bitmap()->width(),
        $img->bitmap()->height(),
    );
}

echo "-- survives drawText and stamp while iterating\n";
$stampDoc = Document::create();
$stampDoc->addPage(50, 50)->drawText('X', 5, 5);
$xobj = PageXObject::fromPage($doc, $stampDoc, 0);
foreach ($images as $i => $img) {
    $b = $img->bounds();
    $page->drawText("Img $i", $b->left, $b->top + 2, size: 8);
    $page->stamp($xobj);
    echo "still alive $i: ", $img->pixelWidth(), 'x', $img->pixelHeight(), "\n";
}

echo "-- throws after flatten\n";
$page->addAnnotation('Square', new Pdfium\Rect(0, 0, 10, 10));
var_dump($page->flatten());
try {
    $images[0]->pixelWidth();
    echo "did not throw after flatten\n";
} catch (PdfiumException $e) {
    echo "flatten: ", $e::class, "\n";
}

echo "-- throws after deletePage\n";
$doc2 = Document::fromString($pdf);
$imgs2 = $doc2->page(0)->images();
$doc2->deletePage(0);
try {
    $imgs2[0]->bounds();
    echo "did not throw after deletePage\n";
} catch (PdfiumException $e) {
    echo "delete: ", $e::class, "\n";
}

echo "-- fromImages JPEG rawData & filters\n";
$jpeg = __DIR__ . '/fixtures/temp-page-image-test.jpg';
$bmp = Document::create()->addPage(4, 2)->render(dpi: 72);
file_put_contents($jpeg, $bmp->toJpeg(80));
try {
    $jdoc = Document::fromImages([$jpeg]);
    $jimg = $jdoc->page(0)->images()[0];
    echo 'jpeg: ', $jimg->pixelWidth(), 'x', $jimg->pixelHeight(), ' filters=', json_encode($jimg->filters()), ' raw_magic=', bin2hex(substr($jimg->rawData(), 0, 2)), "\n";
} finally {
    @unlink($jpeg);
}
?>
--EXPECT--
count: 2
all PageImage: yes
img 0: 2x1 bounds=(10,20,30,30) cs=DeviceRgb bpp=24 filters=[] raw=ff00000000ff bmp=2x1
img 1: 2x1 bounds=(110,70,150,90) cs=DeviceRgb bpp=24 filters=[] raw=ff00000000ff bmp=2x1
-- survives drawText and stamp while iterating
still alive 0: 2x1
still alive 1: 2x1
-- throws after flatten
bool(true)
flatten: Pdfium\PdfiumException
-- throws after deletePage
delete: Pdfium\PdfiumException
-- fromImages JPEG rawData & filters
jpeg: 4x2 filters=["DCTDecode"] raw_magic=ffd8
