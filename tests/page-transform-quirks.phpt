--TEST--
PDFium quirks of Page::transform(), clip() and stamp(), as the behaviour docs describe them
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;
use Pdfium\Matrix;
use Pdfium\Page;
use Pdfium\PageXObject;
use Pdfium\Rect;

function box(Page $page, int $index = 0): string
{
    return rect($page->object($index)->bounds());
}

function pixels(Page $page): string
{
    $bmp = $page->render(dpi: 72);
    return pixel_rgba($bmp, 10, 90) . ' | ' . pixel_rgba($bmp, 90, 10);
}

$half = new Matrix(0.5, 0, 0, 0.5, 0, 0);
$whole = new Rect(0, 0, 100, 100);
$red = page_pdf(100, 100, '1 0 0 rg 0 0 80 80 re f');
$blue = page_pdf(100, 100, '0 0 1 rg 0 0 100 100 re f');

echo "-- edit after clipping and scaling\n";
$scaled = page_pdf(100, 100, '2 0 0 2 0 0 cm 1 0 0 rg 0 0 40 40 re f');
foreach ([
    ['clip(), transform(matrix)', $red, function (Page $p) use ($half, $whole) { $p->clip($whole); $p->transform($half); }],
    ['transform(matrix), clip()', $red, function (Page $p) use ($half, $whole) { $p->transform($half); $p->clip($whole); }],
    ['transform(matrix, clip)', $red, fn(Page $p) => $p->transform($half, $whole)],
    ['own matrix, transform(clip), transform(matrix)', $scaled, function (Page $p) use ($half, $whole) { $p->transform(clip: $whole); $p->transform($half); }],
    ['own matrix, transform(matrix), transform(clip)', $scaled, function (Page $p) use ($half, $whole) { $p->transform($half); $p->transform(clip: $whole); }],
    ['own matrix, transform(matrix, clip)', $scaled, fn(Page $p) => $p->transform($half, $whole)],
] as [$label, $pdf, $change]) {
    $doc = Document::fromString($pdf);
    $page = $doc->page(0);
    $change($page);
    $page->object(0)->setFillColor(new Color(0, 255, 0));
    echo "$label: ", box($page), ' saved ', box(reopen($doc)->page(0)), "\n";
}

echo "-- /Contents array shared by two pages\n";
$leaf = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Contents 5 0 R >>';
$shared = build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
    $leaf,
    $leaf,
    '[6 0 R]',
    stream_obj('1 0 0 rg 0 0 80 80 re f'),
]);
$doc = Document::fromString($shared);
$doc->page(0)->transform($half);
echo 'page 0 scaled: page 1 ', box(reopen($doc)->page(1)), "\n";
$doc->page(1)->transform($half);
echo 'both scaled: page 0 ', box(reopen($doc)->page(0)), "\n";
$doc = Document::fromString($shared);
$doc->page(0)->clip(new Rect(0, 0, 30, 30));
echo 'page 0 clipped: page 1 has ', count(reopen($doc)->page(1)->object(0)->clipPaths()), " clip path\n";

echo "-- content after an extra Q\n";
foreach ([
    'transform' => fn(Page $p) => $p->transform($half, new Rect(0, 0, 30, 30)),
    'clip' => fn(Page $p) => $p->clip(new Rect(0, 0, 30, 30)),
] as $label => $change) {
    $doc = Document::fromString(page_pdf(100, 100, 'q 1 0 0 rg 0 0 80 80 re f Q Q 0 1 0 rg 0 80 80 20 re f'));
    $change($doc->page(0));
    $page = reopen($doc)->page(0);
    foreach ([0, 1] as $i) {
        echo "$label: ", box($page, $i), ', clip paths ', count($page->object($i)->clipPaths()), "\n";
    }
}

echo "-- stamp under a clipped page\n";
$doc = Document::fromString($red);
$page = $doc->page(0);
$page->transform($half, new Rect(0, 0, 50, 50));
$page->stamp(PageXObject::fromPage($doc, Document::fromString($blue), 0), under: true);
echo pixels($page), "\nsaved ", pixels(reopen($doc)->page(0)), "\n";

echo "-- letterhead under a shrunken page, on a new page\n";
$source = Document::fromString($red);
$source->page(0)->transform($half, new Rect(0, 0, 50, 50));
$doc = Document::create();
$page = $doc->addPage(100, 100);
$page->stamp(PageXObject::fromPage($doc, Document::fromString($blue), 0));
$page->stamp(PageXObject::fromPage($doc, $source, 0));
echo pixels($page), "\nsaved ", pixels(reopen($doc)->page(0)), "\n";

echo "-- pattern shared by two pages\n";
$tile = '/Type /Pattern /PatternType 1 /PaintType 1 /TilingType 1 /BBox [0 0 40 40] /XStep 40 /YStep 40 /Matrix [1 0 0 1 0 0] /Resources << >> ';
$leaf = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Resources << /Pattern << /P1 6 0 R >> >> /Contents 5 0 R >>';
$doc = Document::fromString(build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
    $leaf,
    $leaf,
    stream_obj('/Pattern cs /P1 scn 0 0 100 100 re f'),
    stream_obj('0 0 1 rg 0 0 20 20 re f', $tile),
]));
$at = fn(Document $d) => pixel_rgba($d->page(1)->render(dpi: 72), 15, 84);
echo 'page 1 before ', $at(reopen($doc)), "\n";
$doc->page(0)->transform(clip: $whole);
echo 'page 0 clipped ', $at(reopen($doc)), "\n";
$doc->page(0)->transform($half);
echo 'page 0 scaled ', $at(reopen($doc)), "\n";

echo "-- shading pattern shared by two pages\n";
$doc = Document::fromString(build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
    $leaf,
    $leaf,
    stream_obj('/Pattern cs /P1 scn 0 0 100 100 re f'),
    '<< /Type /Pattern /PatternType 2 /Shading << /ShadingType 2 /ColorSpace /DeviceRGB /Coords [0 0 100 0] /Extend [true true]'
        . ' /Function << /FunctionType 2 /Domain [0 1] /C0 [1 0 0] /C1 [0 0 1] /N 1 >> >> >>',
]));
$middle = fn(Document $d) => pixel_rgba($d->page(1)->render(dpi: 72), 60, 50);
$before = $middle($doc);
$doc->page(0)->transform($half);
echo 'page 1 after page 0 scaled: ', $middle(reopen($doc)) === $before ? 'same' : 'changed', "\n";

echo "-- annotations\n";
$doc = Document::fromString(annots_pdf(
    '<< /Type /Annot /Subtype /Square /Rect [100 100 200 200] >>',
    '<< /Type /Annot /Subtype /Popup /Rect [100 100 200 200] >>',
    '<< /Type /Annot /Subtype /Ink /Rect [100 100 200 200] /InkList [[100 100 200 200]] >>',
));
$page = $doc->page(0);
$page->transform($half, annotations: true);
foreach ($page->annotations() as $a) {
    echo $a->type(), ' ', rect($a->rect()), "\n";
}
echo implode(' ', array_map(point(...), $page->annotation(2)->inkStrokes()[0])), "\n";

echo "-- stamp on a rotated page\n";
$doc = Document::create();
$page = $doc->addPage(100, 100);
$page->setRotation(90);
$page->stamp(PageXObject::fromPage($doc, Document::fromString(page_pdf(100, 100, '0 0 1 rg 0 0 20 20 re f')), 0));
echo pixels(reopen($doc)->page(0)), ' | ', pixel_rgba($page->render(dpi: 72), 10, 10), "\n";

echo "-- bounds of a detached form object\n";
$doc = Document::create();
$form = PageXObject::fromPage($doc, Document::fromString($blue), 0)->toFormObject();
echo rect($form->bounds()), ' | ';
$form->setMatrix($half);
echo rect($form->bounds()), "\n";
?>
--EXPECT--
-- edit after clipping and scaling
clip(), transform(matrix): 0 0 40 40 saved 0 0 20 20
transform(matrix), clip(): 0 0 40 40 saved 0 0 40 40
transform(matrix, clip): 0 0 40 40 saved 0 0 40 40
own matrix, transform(clip), transform(matrix): 0 0 40 40 saved 0 0 20 20
own matrix, transform(matrix), transform(clip): 0 0 40 40 saved 0 0 40 40
own matrix, transform(matrix, clip): 0 0 40 40 saved 0 0 40 40
-- /Contents array shared by two pages
page 0 scaled: page 1 0 0 40 40
both scaled: page 0 0 0 20 20
page 0 clipped: page 1 has 1 clip path
-- content after an extra Q
transform: 0 0 40 40, clip paths 1
transform: 0 80 80 100, clip paths 0
clip: 0 0 80 80, clip paths 1
clip: 0 80 80 100, clip paths 1
-- stamp under a clipped page
255,0,0,255 | 0,0,255,255
saved 255,0,0,255 | 255,255,255,255
-- letterhead under a shrunken page, on a new page
255,0,0,255 | 0,0,255,255
saved 255,0,0,255 | 0,0,255,255
-- pattern shared by two pages
page 1 before 0,0,255,255
page 0 clipped 0,0,255,255
page 0 scaled 255,255,255,255
-- shading pattern shared by two pages
page 1 after page 0 scaled: changed
-- annotations
Square 50 50 100 100
Popup 100 100 200 200
Ink 49.75 49.75 100.25 100.25
100,100 200,200
-- stamp on a rotated page
255,255,255,255 | 255,255,255,255 | 0,0,255,255
-- bounds of a detached form object
0 0 0 0 | 0 0 50 50
