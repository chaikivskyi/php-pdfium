--TEST--
While another thread is inside PDFium, path, pattern and clip methods throw BusyException and change nothing; releasing a standalone PathObject never does
--EXTENSIONS--
pdfium
--SKIPIF--
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\FillMode;
use Pdfium\LineCap;
use Pdfium\LineJoin;
use Pdfium\Matrix;
use Pdfium\PathObject;
use Pdfium\Rect;

$pattern = '/Type /Pattern /PatternType 1 /PaintType 1 /TilingType 1 /BBox [0 0 10 10] /XStep 10 /YStep 10 /Resources << >> ';
$pdf = page_pdf(
    200,
    200,
    implode("\n", [
        '0 0 1 rg 2 w [3 1] 0.5 d 10 10 m 30 10 l 30 30 l B',
        '10 10 m 40 10 l 40 40 l S',
        'q 10 20 30 40 re W n 1 0 0 rg 0 0 100 100 re f Q',
        '/Pattern cs /P1 scn 10 10 20 20 re f',
        '/Pattern CS /P1 SCN 2 w 10 10 m 30 30 l S',
    ]),
    '/Pattern << /P1 6 0 R >>',
    [stream_obj('1 0 0 rg 0 0 5 5 re f 0 0 1 rg 5 5 5 5 re f', $pattern)],
);

$doc = Document::fromString($pdf);
$page = $doc->page(0);
[$path, $closePath, $clipped, $fillPatObj, $strokePatObj] = $page->objects();

$clipPdf = page_pdf(100, 100, '1 0 0 rg 0 0 100 100 re f');
$clipDoc = Document::fromString($clipPdf);
$clipPage = $clipDoc->page(0);
$clipChild = $clipPage->object(0);

$drawToggle = false;
$joinToggle = false;
$capToggle = false;

$state = function () use ($page, $path, $closePath, $clipped, &$clipChild): string {
    return with_retry(function () use ($page, $path, $closePath, $clipped, &$clipChild): string {
        $pSegs = $path->segments();
        $cSegs = $closePath->segments();
        $lastClose = $cSegs[count($cSegs) - 1]->closes ? 1 : 0;
        $clipPt = $clipped->clipPaths()[0][0]->point;
        return implode('|', [
            $page->objectCount(),
            count($pSegs),
            $path->fillMode()->name,
            $path->isStroked() ? 1 : 0,
            $path->dashPhase(),
            $path->lineJoin()->name,
            $path->lineCap()->name,
            count($cSegs) . ':' . $lastClose,
            $clipPt->x . ',' . $clipPt->y,
            count($clipChild->clipPaths()),
        ]);
    });
};

$ops = [
    'PathObject::create()' => fn() => PathObject::create(10, 20),
    'PathObject::fromRect()' => fn() => PathObject::fromRect(new Rect(10, 20, 30, 40)),
    'PathObject::moveTo()' => fn() => $path->moveTo(random_int(1, 50), random_int(1, 50)),
    'PathObject::lineTo()' => fn() => $path->lineTo(random_int(1, 50), random_int(1, 50)),
    'PathObject::bezierTo()' => fn() => $path->bezierTo(1, 2, 3, 4, random_int(1, 50), random_int(1, 50)),
    'PathObject::close()' => fn() => $closePath->close(),
    'PathObject::segments()' => fn() => $path->segments(),
    'PathObject::fillMode()' => fn() => $path->fillMode(),
    'PathObject::isStroked()' => fn() => $path->isStroked(),
    'PathObject::setDrawMode()' => function () use ($path, &$drawToggle) {
        $drawToggle = !$drawToggle;
        $path->setDrawMode($drawToggle ? FillMode::Alternate : FillMode::Winding, $drawToggle);
    },
    'PageObject::setDashPhase()' => fn() => $path->setDashPhase(random_int(0, 10) / 2.0),
    'PageObject::lineJoin()' => fn() => $path->lineJoin(),
    'PageObject::setLineJoin()' => function () use ($path, &$joinToggle) {
        $joinToggle = !$joinToggle;
        $path->setLineJoin($joinToggle ? LineJoin::Round : LineJoin::Bevel);
    },
    'PageObject::lineCap()' => fn() => $path->lineCap(),
    'PageObject::setLineCap()' => function () use ($path, &$capToggle) {
        $capToggle = !$capToggle;
        $path->setLineCap($capToggle ? LineCap::Round : LineCap::ProjectingSquare);
    },
    'PageObject::fillPattern()' => fn() => $fillPatObj->fillPattern(),
    'PageObject::strokePattern()' => fn() => $strokePatObj->strokePattern(),
    'PageObject::clipPaths()' => fn() => $clipped->clipPaths(),
    'PageObject::transformClipPath()' => fn() => $clipped->transformClipPath(Matrix::identity()->translate(1, 1)),
    'Page::clip()' => function () use ($clipPdf, &$clipDoc, &$clipPage, &$clipChild) {
        $clipPage->clip(new Rect(10, 10, 50, 50));
        $clipChild = with_retry(fn() => $clipPage->object(0));
        if (count(with_retry(fn() => $clipChild->clipPaths())) >= 5) {
            $clipDoc = with_retry(fn() => Document::fromString($clipPdf));
            $clipPage = with_retry(fn() => $clipDoc->page(0));
            $clipChild = with_retry(fn() => $clipPage->object(0));
        }
    },
];
$busyOps = [];
$releaseNeverBusy = true;

$renderer = renderer_start();

$end = microtime(true) + 10;
while (count($busyOps) < count($ops) && microtime(true) < $end) {
    $standalone = with_retry(fn() => PathObject::create(1, 2));
    usleep(random_int(0, 5000));
    try {
        unset($standalone);
    } catch (Pdfium\BusyException $e) {
        $releaseNeverBusy = false;
    }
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
echo 'release never busy: ', $releaseNeverBusy ? 'yes' : 'no', "\n";
?>
--EXPECT--
bool(true)
busy PathObject::create() changed nothing: yes
busy PathObject::fromRect() changed nothing: yes
busy PathObject::moveTo() changed nothing: yes
busy PathObject::lineTo() changed nothing: yes
busy PathObject::bezierTo() changed nothing: yes
busy PathObject::close() changed nothing: yes
busy PathObject::segments() changed nothing: yes
busy PathObject::fillMode() changed nothing: yes
busy PathObject::isStroked() changed nothing: yes
busy PathObject::setDrawMode() changed nothing: yes
busy PageObject::setDashPhase() changed nothing: yes
busy PageObject::lineJoin() changed nothing: yes
busy PageObject::setLineJoin() changed nothing: yes
busy PageObject::lineCap() changed nothing: yes
busy PageObject::setLineCap() changed nothing: yes
busy PageObject::fillPattern() changed nothing: yes
busy PageObject::strokePattern() changed nothing: yes
busy PageObject::clipPaths() changed nothing: yes
busy PageObject::transformClipPath() changed nothing: yes
busy Page::clip() changed nothing: yes
release never busy: yes
