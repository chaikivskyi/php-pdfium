--TEST--
ImageObject::create(), setBitmap(), loadJpegString(), loadJpegFile(), in-place replacement, lifetime, and validation
--EXTENSIONS--
pdfium
--INI--
memory_limit=256M
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/png.inc';
require __DIR__ . '/jpeg.inc';

use Pdfium\Bitmap;
use Pdfium\BitmapFormat;
use Pdfium\Color;
use Pdfium\Document;
use Pdfium\FileException;
use Pdfium\FillMode;
use Pdfium\FormatException;
use Pdfium\ImageObject;
use Pdfium\Matrix;
use Pdfium\PathObject;
use Pdfium\PdfiumException;
use Pdfium\Rect;
use Pdfium\UnsupportedException;

function make_jpeg(int $w, int $h, Color $c): string
{
    $b = Bitmap::create($w, $h, BitmapFormat::Bgr);
    $b->fillRect($c, 0, 0, $w, $h);
    return $b->toJpeg(100);
}

function matrix_str(Matrix $m): string
{
    return sprintf('%g,%g,%g,%g,%g,%g', $m->a, $m->b, $m->c, $m->d, $m->e, $m->f);
}

function shared_image_pdf(): string
{
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 20 20] /Resources << /XObject << /Im1 7 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 20 20] /Resources << /XObject << /Im1 7 0 R >> >> /Contents 6 0 R >>',
        stream_obj('q 20 0 0 20 0 0 cm /Im1 Do Q'),
        stream_obj('q 20 0 0 20 0 0 cm /Im1 Do Q'),
        image_xobject("\xff\x00\x00", 1, 1),
    ]);
}

function single_image_pdf(): string
{
    return page_pdf(
        40,
        40,
        'q 20 0 0 15 5 10 cm /Im1 Do Q',
        '/XObject << /Im1 6 0 R >>',
        [image_xobject("\xff\x00\x00", 1, 1)],
    );
}

echo "-- create defaults\n";
$doc = Document::create();
$empty = ImageObject::create($doc);
var_dump($empty->isDetached());
expect_throws('pixelWidth', FormatException::class, fn() => $empty->pixelWidth());
expect_throws('pixelHeight', FormatException::class, fn() => $empty->pixelHeight());
expect_throws('metadata', FormatException::class, fn() => $empty->metadata());
var_dump(
    $empty->rawData(),
    $empty->decodedData(),
    $empty->iccProfile(),
    $empty->bitmap(),
    $empty->renderedBitmap(),
    $empty->filters(),
);
expect_throws('remove uninserted', PdfiumException::class, fn() => $empty->remove(), 'The page object is not on a page');

echo "-- insert empty ImageObject and save\n";
$ep = $doc->addPage(40, 40);
$ep->insertObject($empty);
var_dump($empty->isDetached(), $ep->objectCount());
echo 'before save render: ', pixel_rgba($ep->render(72), 20, 20), "\n";
echo 'before save matrix: ', pixel_rgba($ep->renderWithMatrix(Matrix::identity(), 40, 40), 20, 20), "\n";
var_dump($empty->isActive());
$emptySaved = $doc->toString();
echo 'after save render: ', pixel_rgba($ep->render(72), 20, 20), "\n";
echo 'after save matrix: ', pixel_rgba($ep->renderWithMatrix(Matrix::identity(), 40, 40), 20, 20), "\n";
var_dump($empty->isActive());
$emptyRe = Document::fromString($emptySaved);
var_dump($emptyRe->pageCount(), $emptyRe->page(0)->objectCount());
$emptyRe->page(0)->render(72);
echo "empty save ok\n";

echo "-- many empty ImageObjects keep active flags across render\n";
$mp = $doc->addPage(40, 40);
$many = [];
for ($i = 0; $i < 18; $i++) {
    $im = ImageObject::create($doc);
    if ($i === 0) {
        $im->setActive(false);
    }
    $mp->insertObject($im);
    $many[] = $im;
}
echo 'many before save render: ', pixel_rgba($mp->render(72), 20, 20), "\n";
echo 'many before save matrix: ', pixel_rgba($mp->renderWithMatrix(Matrix::identity(), 40, 40), 20, 20), "\n";
$doc->toString();
echo 'many after save render: ', pixel_rgba($mp->render(72), 20, 20), "\n";
echo 'many after save matrix: ', pixel_rgba($mp->renderWithMatrix(Matrix::identity(), 40, 40), 20, 20), "\n";
$activeOk = !$many[0]->isActive();
for ($i = 1; $i < 18; $i++) {
    $activeOk = $activeOk && $many[$i]->isActive();
}
var_dump($activeOk);

echo "-- remove after insert\n";
$empty->setActive(false);
echo 'inactive empty render: ', pixel_rgba($ep->render(72), 20, 20), "\n";
$empty->setActive(true);
echo 'reactivated empty render: ', pixel_rgba($ep->render(72), 20, 20), "\n";
$epBlue = Bitmap::create(1, 1, BitmapFormat::Bgr);
$epBlue->fillRect(new Color(0, 0, 255), 0, 0, 1, 1);
$empty->setBitmap($epBlue);
$empty->setMatrix(new Matrix(40, 0, 0, 40, 0, 0));
echo 'populated empty render: ', pixel_rgba($ep->render(72), 20, 20), "\n";
$empty->remove();
var_dump($empty->isDetached());
expect_throws('remove twice', PdfiumException::class, fn() => $empty->remove(), 'The page object is already removed');
$empty->setBitmap(Bitmap::create(2, 2, BitmapFormat::Gray));
var_dump($empty->pixelWidth(), $empty->pixelHeight());
$empty->loadJpegString(make_jpeg(3, 2, new Color(0, 200, 50)));
var_dump($empty->pixelWidth(), $empty->pixelHeight(), $empty->filters());

echo "-- setBitmap all formats\n";
$doc2 = Document::create();
$p2 = $doc2->addPage(80, 40);
$bg = PathObject::fromRect(new Rect(0, 0, 80, 40));
$bg->setDrawMode(FillMode::Winding, false);
$bg->setFillColor(new Color(0, 0, 255));
$p2->insertObject($bg);

$gray = Bitmap::create(2, 2, BitmapFormat::Gray);
$gray->fillRect(new Color(128, 128, 128), 0, 0, 2, 2);
$imgGray = ImageObject::create($doc2);
$imgGray->setBitmap($gray);
$imgGray->setMatrix(new Matrix(20, 0, 0, 40, 0, 0));
$p2->insertObject($imgGray);

$bgr = Bitmap::create(2, 2, BitmapFormat::Bgr);
$bgr->fillRect(new Color(220, 40, 20), 0, 0, 2, 2);
$imgBgr = ImageObject::create($doc2);
$imgBgr->setBitmap($bgr);
$imgBgr->setMatrix(new Matrix(20, 0, 0, 40, 20, 0));
$p2->insertObject($imgBgr);

$bgrx = Bitmap::fromPixels(str_repeat("\x10\xc8\x20\x7f", 4), 2, 2, BitmapFormat::Bgrx, 8);
$imgBgrx = ImageObject::create($doc2);
$imgBgrx->setBitmap($bgrx);
$imgBgrx->setMatrix(new Matrix(20, 0, 0, 40, 40, 0));
$p2->insertObject($imgBgrx);

$bgra = Bitmap::create(2, 2, BitmapFormat::Bgra);
$bgra->fillRect(new Color(255, 0, 0, 128), 0, 0, 2, 2);
$imgBgra = ImageObject::create($doc2);
$imgBgra->setBitmap($bgra);
$imgBgra->setMatrix(new Matrix(20, 0, 0, 40, 60, 0));
$p2->insertObject($imgBgra);

$rendered = $p2->render(72);
echo 'gray: ', pixel_rgba($rendered, 10, 20), "\n";
echo 'bgr: ', pixel_rgba($rendered, 30, 20), "\n";
echo 'bgrx: ', pixel_rgba($rendered, 50, 20), "\n";
$alphaPx = rgba_tuple($rendered, 70, 20);
echo 'bgra blended: ', is_half_red_over_blue($alphaPx) ? 'ok' : implode(',', $alphaPx), "\n";

$re2 = Document::fromString($doc2->toString())->page(0);
$renderedRe = $re2->render(72);
echo 're gray: ', pixel_rgba($renderedRe, 10, 20), "\n";
echo 're bgr: ', pixel_rgba($renderedRe, 30, 20), "\n";
echo 're bgrx: ', pixel_rgba($renderedRe, 50, 20), "\n";
$alphaRe = rgba_tuple($renderedRe, 70, 20);
echo 're bgra blended: ', is_half_red_over_blue($alphaRe) ? 'ok' : implode(',', $alphaRe), "\n";

$paddedRow = str_repeat("\x1E\xC8\x0A", 2) . str_repeat("\xAA", 6);
$padded = Bitmap::fromPixels($paddedRow . $paddedRow, 2, 2, BitmapFormat::Bgr, 12);
$padDoc = Document::create();
$padPage = $padDoc->addPage(20, 20);
$padImg = ImageObject::create($padDoc);
$padImg->setBitmap($padded);
$padImg->setMatrix(new Matrix(20, 0, 0, 20, 0, 0));
$padPage->insertObject($padImg);
echo 'padded stride: ', pixel_rgba($padPage->render(72), 10, 10), "\n";

echo "-- loadJpegString and loadJpegFile\n";
$jpegBytes = make_jpeg(4, 3, new Color(0, 200, 50));
$dir = sys_get_temp_dir() . '/php-pdfium-img-obj-' . getmypid();
@mkdir($dir, 0700, true);
$jpgPath = "$dir/green.jpg";
$emptyPath = "$dir/empty.jpg";
$badPath = "$dir/bad.jpg";
$tmpFiles = [$jpgPath, $emptyPath, $badPath];
file_put_contents($jpgPath, $jpegBytes);
file_put_contents($emptyPath, '');
file_put_contents($badPath, 'not a jpeg');

try {
    $docJ = Document::create();
    $pJ = $docJ->addPage(40, 20);
    $j1 = ImageObject::create($docJ);
    $j1->loadJpegString($jpegBytes);
    $j1->setMatrix(new Matrix(20, 0, 0, 20, 0, 0));
    $pJ->insertObject($j1);

    $j2 = ImageObject::create($docJ);
    $j2->loadJpegFile($jpgPath);
    $j2->setMatrix(new Matrix(20, 0, 0, 20, 20, 0));
    $pJ->insertObject($j2);

    var_dump($j1->filters(), $j1->rawData() === $jpegBytes, $j1->pixelWidth(), $j1->pixelHeight());
    var_dump($j2->filters(), $j2->rawData() === $jpegBytes, $j2->pixelWidth(), $j2->pixelHeight());

    $rJ = $pJ->render(72);
    $c1 = rgba_tuple($rJ, 10, 10);
    $c2 = rgba_tuple($rJ, 30, 10);
    echo 'jpeg render: ', ($c1[1] > 180 && $c1[0] < 20 && $c2[1] > 180 && $c2[0] < 20) ? 'ok' : implode(',', $c1) . ' ' . implode(',', $c2), "\n";

    $reJ = Document::fromString($docJ->toString())->page(0);
    $reJ1 = $reJ->object(0);
    $reJ2 = $reJ->object(1);
    var_dump($reJ1->filters(), $reJ1->rawData() === $jpegBytes, $reJ2->filters(), $reJ2->rawData() === $jpegBytes);

    echo "-- in-place replacement preserves matrix\n";
    $docR = Document::fromString(single_image_pdf());
    $pR = $docR->page(0);
    $imgR = $pR->object(0);
    $origMat = matrix_str($imgR->matrix());
    $blue = Bitmap::create(2, 2, BitmapFormat::Bgr);
    $blue->fillRect(new Color(0, 0, 255), 0, 0, 2, 2);
    $imgR->setBitmap($blue);
    echo 'after setBitmap matrix same: ', (matrix_str($imgR->matrix()) === $origMat) ? 'true' : matrix_str($imgR->matrix()), "\n";
    echo 'after setBitmap pixel: ', pixel_rgba($pR->render(72), 15, 22), "\n";
    $reR = Document::fromString($docR->toString())->page(0);
    echo 'saved setBitmap matrix same: ', (matrix_str($reR->object(0)->matrix()) === $origMat) ? 'true' : matrix_str($reR->object(0)->matrix()), "\n";
    echo 'saved setBitmap pixel: ', pixel_rgba($reR->render(72), 15, 22), "\n";

    $greenJpeg = make_jpeg(2, 2, new Color(0, 255, 0));
    $imgR->loadJpegString($greenJpeg);
    echo 'after loadJpegString matrix same: ', (matrix_str($imgR->matrix()) === $origMat) ? 'true' : matrix_str($imgR->matrix()), "\n";
    $gp = rgba_tuple($pR->render(72), 15, 22);
    echo 'after loadJpegString pixel: ', ($gp[1] > 235 && $gp[0] < 20 && $gp[2] < 20) ? 'ok' : implode(',', $gp), "\n";
    $reR2 = Document::fromString($docR->toString())->page(0);
    $gp2 = rgba_tuple($reR2->render(72), 15, 22);
    echo 'saved loadJpegString pixel: ', ($gp2[1] > 235 && $gp2[0] < 20 && $gp2[2] < 20) ? 'ok' : implode(',', $gp2), "\n";

    echo "-- shared XObject image cache invalidation\n";
    $shared = Document::fromString(shared_image_pdf());
    $sp0 = $shared->page(0);
    $sp1 = $shared->page(1);
    echo 'shared before: ', pixel_rgba($sp0->render(72), 10, 10), ' ', pixel_rgba($sp1->render(72), 10, 10), "\n";
    $sp0->object(0)->setBitmap($blue);
    echo 'shared after setBitmap: ', pixel_rgba($sp0->render(72), 10, 10), ' ', pixel_rgba($sp1->render(72), 10, 10), "\n";
    $shared2 = Document::fromString(shared_image_pdf());
    $sq0 = $shared2->page(0);
    $sq1 = $shared2->page(1);
    echo 'shared2 before: ', pixel_rgba($sq0->render(72), 10, 10), ' ', pixel_rgba($sq1->render(72), 10, 10), "\n";
    $sq0->object(0)->loadJpegString($greenJpeg);
    $s0px = rgba_tuple($sq0->render(72), 10, 10);
    $s1px = rgba_tuple($sq1->render(72), 10, 10);
    echo 'shared2 after loadJpegString: ',
        ($s0px[1] > 235 && $s0px[0] < 20) ? 'ok' : implode(',', $s0px), ' ',
        ($s1px[1] > 235 && $s1px[0] < 20) ? 'ok' : implode(',', $s1px), "\n";

    echo "-- collect_loaded_pages heap fallback (>64 loaded pages)\n";
    $manyPagesDoc = Document::create();
    $heldPages = [];
    for ($i = 0; $i < 66; $i++) {
        $heldPages[] = $manyPagesDoc->addPage(20, 20);
    }
    $hpImg = ImageObject::create($manyPagesDoc);
    $hpImg->setBitmap($blue);
    $hpImg->setMatrix(new Matrix(20, 0, 0, 20, 0, 0));
    $heldPages[0]->insertObject($hpImg);
    echo 'heap fallback before loadJpegString: ', pixel_rgba($heldPages[0]->render(72), 10, 10), "\n";
    $hpImg->loadJpegString($greenJpeg);
    $hpPx = rgba_tuple($heldPages[0]->render(72), 10, 10);
    echo 'heap fallback after loadJpegString: ', ($hpPx[1] > 235 && $hpPx[0] < 20) ? 'ok' : implode(',', $hpPx), "\n";
    var_dump($hpImg->pixelWidth(), $hpImg->pixelHeight(), $hpImg->filters());
    unset($hpImg, $heldPages, $manyPagesDoc);

    echo "-- competing Page copy refuses edits\n";
    $comp = Document::fromString(single_image_pdf());
    $cpA = $comp->page(0);
    $cpB = $comp->page(0);
    $cpA->object(0)->setMatrix(new Matrix(20, 0, 0, 15, 5, 10));
    $imgB = $cpB->object(0);
    expect_throws('competing setBitmap', PdfiumException::class, fn() => $imgB->setBitmap($blue), 'another Page');
    expect_throws('competing loadJpegString', PdfiumException::class, fn() => $imgB->loadJpegString($greenJpeg), 'another Page');
    expect_throws('competing loadJpegFile', PdfiumException::class, fn() => $imgB->loadJpegFile($jpgPath), 'another Page');

    echo "-- FormXObject refuses edits\n";
    $formWithImg = build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 40 40] /Resources << /XObject << /Fm1 5 0 R >> >> /Contents 4 0 R >>',
        stream_obj('q 1 0 0 1 0 0 cm /Fm1 Do Q'),
        form_xobject('q 10 0 0 10 0 0 cm /Im1 Do Q', 10, 10, '/Resources << /XObject << /Im1 6 0 R >> >> '),
        image_xobject("\xff\x00\x00", 1, 1),
    ]);
    $formImg = Document::fromString($formWithImg)->page(0)->object(0)->object(0);
    expect_throws('form setBitmap', UnsupportedException::class, fn() => $formImg->setBitmap($blue), 'form XObject');
    expect_throws('form loadJpegString', UnsupportedException::class, fn() => $formImg->loadJpegString($greenJpeg), 'form XObject');
    expect_throws('form loadJpegFile', UnsupportedException::class, fn() => $formImg->loadJpegFile($jpgPath), 'form XObject');

    echo "-- lifetime and ownership\n";
    $loopDoc = Document::create();
    for ($i = 0; $i < 1000; $i++) {
        $tmpImg = ImageObject::create($loopDoc);
        if ($i % 2 === 0) {
            $tmpImg->setBitmap($blue);
        }
    }
    unset($tmpImg, $loopDoc);
    echo "gc ok\n";

    $owner = Document::create();
    $orphan = ImageObject::create($owner);
    unset($owner);
    $orphan->setBitmap($blue);
    var_dump($orphan->pixelWidth(), $orphan->pixelHeight());
    unset($orphan);
    echo "orphan ok\n";

    $docA = Document::create();
    $docB = Document::create();
    $pB = $docB->addPage(40, 40);
    $imgA = ImageObject::create($docA);
    expect_throws('cross-doc insert', ValueError::class, fn() => $pB->insertObject($imgA), "must belong to this page's document");
    var_dump($imgA->isDetached(), $pB->objectCount());

    echo "-- validation\n";
    expect_throws('empty jpeg bytes', ValueError::class, fn() => $imgA->loadJpegString(''), 'must not be empty');
    expect_throws('empty jpeg path', ValueError::class, fn() => $imgA->loadJpegFile(''), 'must not be empty');
    expect_throws('bad jpeg bytes', FormatException::class, fn() => $imgA->loadJpegString('not a jpeg'));
    expect_throws('magic garbage jpeg', FormatException::class, fn() => $imgA->loadJpegString("\xff\xd8\xff\xe0garbage"));
    expect_throws('truncated jpeg', FormatException::class, fn() => $imgA->loadJpegString(substr($jpegBytes, 0, 20)));
    expect_throws('missing jpeg file', FileException::class, fn() => $imgA->loadJpegFile("$dir/missing.jpg"));
    expect_throws('empty jpeg file', FormatException::class, fn() => $imgA->loadJpegFile($emptyPath), 'file is empty');
    expect_throws('bad jpeg file', FormatException::class, fn() => $imgA->loadJpegFile($badPath));

    echo "-- invalid loadJpegString leaves existing image intact\n";
    $baseGray = Bitmap::create(1, 1, BitmapFormat::Gray)->toJpeg();
    $hugeJpeg = patch_jpeg_sof($baseGray, 10001, 10001);
    $tooWideJpeg = patch_jpeg_sof($baseGray, 1, 65501);

    $keepImg = ImageObject::create($docA);
    $keepImg->setBitmap($blue);
    expect_throws('bad over bitmap', FormatException::class, fn() => $keepImg->loadJpegString('not a jpeg'));
    expect_throws('too wide over bitmap', FormatException::class, fn() => $keepImg->loadJpegString($tooWideJpeg));
    var_dump($keepImg->pixelWidth(), $keepImg->pixelHeight(), $keepImg->filters());

    echo "-- raw JPEG passthrough allows > 100,000,000 pixels\n";
    $hugeImg = ImageObject::create($docA);
    $hugeImg->loadJpegString($hugeJpeg);
    var_dump($hugeImg->pixelWidth(), $hugeImg->pixelHeight(), $hugeImg->filters(), $hugeImg->rawData() === $hugeJpeg);

    echo "-- raw JPEG passthrough for progressive and CMYK JPEGs\n";
    $progJpeg = make_prog_gray_jpeg(180);
    $progDoc = Document::create();
    $progPage = $progDoc->addPage(10, 10);
    $progImg = ImageObject::create($progDoc);
    $progImg->loadJpegString($progJpeg);
    $progImg->setMatrix(new Matrix(10, 0, 0, 10, 0, 0));
    $progPage->insertObject($progImg);
    var_dump($progImg->rawData() === $progJpeg, $progImg->filters(), pixel_rgba($progPage->render(72), 5, 5));

    $cmykJpeg = make_cmyk_jpeg(200, 100, 50, 25, 0);
    $cmykImg = ImageObject::create($progDoc);
    $cmykImg->loadJpegString($cmykJpeg);
    $cmykImg->setMatrix(new Matrix(10, 0, 0, 10, 0, 0));
    $progPage->insertObject($cmykImg);
    var_dump($cmykImg->rawData() === $cmykJpeg, $cmykImg->filters(), $cmykImg->metadata()->colorSpace->name);

    echo "-- stream wrapper and open_basedir\n";
    $dataUri = 'data://image/jpeg;base64,' . base64_encode($jpegBytes);
    $imgW = ImageObject::create($docA);
    $imgW->loadJpegFile($dataUri);
    var_dump($imgW->rawData() === $jpegBytes);

    ini_set('open_basedir', $dir);
    $imgOk = ImageObject::create($docA);
    $imgOk->loadJpegFile($jpgPath);
    var_dump($imgOk->rawData() === $jpegBytes);
    expect_throws('open_basedir', FileException::class, fn() => $imgOk->loadJpegFile('/etc/hostname'));
} finally {
    foreach ($tmpFiles as $f) {
        @unlink($f);
    }
    @rmdir($dir);
}
?>
--EXPECT--
-- create defaults
bool(true)
pixelWidth: ok
pixelHeight: ok
metadata: ok
NULL
NULL
NULL
NULL
NULL
array(0) {
}
remove uninserted: ok
-- insert empty ImageObject and save
bool(false)
int(1)
before save render: 255,255,255,255
before save matrix: 255,255,255,255
bool(true)
after save render: 255,255,255,255
after save matrix: 255,255,255,255
bool(true)
int(1)
int(0)
empty save ok
-- many empty ImageObjects keep active flags across render
many before save render: 255,255,255,255
many before save matrix: 255,255,255,255
many after save render: 255,255,255,255
many after save matrix: 255,255,255,255
bool(true)
-- remove after insert
inactive empty render: 255,255,255,255
reactivated empty render: 255,255,255,255
populated empty render: 0,0,255,255
bool(true)
remove twice: ok
int(2)
int(2)
int(3)
int(2)
array(1) {
  [0]=>
  string(9) "DCTDecode"
}
-- setBitmap all formats
gray: 128,128,128,255
bgr: 220,40,20,255
bgrx: 32,200,16,255
bgra blended: ok
re gray: 128,128,128,255
re bgr: 220,40,20,255
re bgrx: 32,200,16,255
re bgra blended: ok
padded stride: 10,200,30,255
-- loadJpegString and loadJpegFile
array(1) {
  [0]=>
  string(9) "DCTDecode"
}
bool(true)
int(4)
int(3)
array(1) {
  [0]=>
  string(9) "DCTDecode"
}
bool(true)
int(4)
int(3)
jpeg render: ok
array(1) {
  [0]=>
  string(9) "DCTDecode"
}
bool(true)
array(1) {
  [0]=>
  string(9) "DCTDecode"
}
bool(true)
-- in-place replacement preserves matrix
after setBitmap matrix same: true
after setBitmap pixel: 0,0,255,255
saved setBitmap matrix same: true
saved setBitmap pixel: 0,0,255,255
after loadJpegString matrix same: true
after loadJpegString pixel: ok
saved loadJpegString pixel: ok
-- shared XObject image cache invalidation
shared before: 255,0,0,255 255,0,0,255
shared after setBitmap: 0,0,255,255 0,0,255,255
shared2 before: 255,0,0,255 255,0,0,255
shared2 after loadJpegString: ok ok
-- collect_loaded_pages heap fallback (>64 loaded pages)
heap fallback before loadJpegString: 0,0,255,255
heap fallback after loadJpegString: ok
int(2)
int(2)
array(1) {
  [0]=>
  string(9) "DCTDecode"
}
-- competing Page copy refuses edits
competing setBitmap: ok
competing loadJpegString: ok
competing loadJpegFile: ok
-- FormXObject refuses edits
form setBitmap: ok
form loadJpegString: ok
form loadJpegFile: ok
-- lifetime and ownership
gc ok
int(2)
int(2)
orphan ok
cross-doc insert: ok
bool(true)
int(0)
-- validation
empty jpeg bytes: ok
empty jpeg path: ok
bad jpeg bytes: ok
magic garbage jpeg: ok
truncated jpeg: ok
missing jpeg file: ok
empty jpeg file: ok
bad jpeg file: ok
-- invalid loadJpegString leaves existing image intact
bad over bitmap: ok
too wide over bitmap: ok
int(2)
int(2)
array(0) {
}
-- raw JPEG passthrough allows > 100,000,000 pixels
int(10001)
int(10001)
array(1) {
  [0]=>
  string(9) "DCTDecode"
}
bool(true)
-- raw JPEG passthrough for progressive and CMYK JPEGs
bool(true)
array(1) {
  [0]=>
  string(9) "DCTDecode"
}
string(15) "180,180,180,255"
bool(true)
array(1) {
  [0]=>
  string(9) "DCTDecode"
}
string(10) "DeviceCmyk"
-- stream wrapper and open_basedir
bool(true)
bool(true)
open_basedir: ok
