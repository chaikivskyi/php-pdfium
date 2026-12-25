--TEST--
An annotation's objects keep working after Page::transform(), which stretches the drawing with the rectangle it moves; a form object from a PageXObject and a removed stamp can be appended and survive page edits and flattening
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/annotation-objects.inc';

use Pdfium\Annotation;
use Pdfium\Color;
use Pdfium\Document;
use Pdfium\FillMode;
use Pdfium\Matrix;
use Pdfium\Page;
use Pdfium\PageXObject;
use Pdfium\PathObject;
use Pdfium\Rect;

function box(Rect $rect, Color $color): PathObject
{
    $box = PathObject::fromRect($rect);
    $box->setDrawMode(FillMode::Winding, false);
    $box->setFillColor($color);
    return $box;
}

function stamp_on(Page $page): Annotation
{
    return $page->addAnnotation('Stamp', new Rect(100, 100, 300, 300));
}

function colors(Document $doc): string
{
    $bmp = reopen($doc)->page(0)->render(dpi: 72);
    return implode(' | ', array_map(fn($at) => pixel_rgba($bmp, $at, 400 - $at), [60, 140, 160, 250]));
}

echo "-- after transform()\n";
foreach ([false, true] as $move) {
    $doc = Document::create();
    $page = $doc->addPage(400, 400);
    $annotation = stamp_on($page);
    $annotation->appendObject($red = box(new Rect(100, 100, 300, 300), new Color(255, 0, 0)));
    $page->transform(new Matrix(0.5, 0, 0, 0.5, 0, 0), annotations: $move);
    echo rect($annotation->rect()), ': ', colors($doc), "\n";
    $red->setFillColor(new Color(0, 0, 255));
    $annotation->updateObject($red);
    $annotation->appendObject(box(new Rect(100, 100, 200, 200), new Color(0, 255, 0)));
    echo '  edited: ', colors($doc), "\n";
}

echo "-- form objects\n";
$source = Document::fromString(page_pdf(200, 200, '0 0 1 rg 0 0 200 200 re f 1 1 1 rg BT /F1 40 Tf 20 90 Td (Hello) Tj ET'));
$place = new Matrix(1, 0, 0, 1, 100, 100);
$look = fn(Document $d) => reopen($d)->page(0)->render(dpi: 72)->pixels();
$doc = Document::create();
$doc->addPage(400, 400)->stamp(PageXObject::fromPage($doc, $source, 0), $place);
$expected = $look($doc);
foreach (['toFormObject()', 'removed stamp'] as $kind) {
    $doc = Document::create();
    $page = $doc->addPage(400, 400);
    $x = PageXObject::fromPage($doc, $source, 0);
    if ($kind === 'removed stamp') {
        $form = $page->stamp($x, $place);
        $form->remove();
    } else {
        $form = $x->toFormObject();
        $form->setMatrix($place);
    }
    stamp_on($page)->appendObject($form);
    echo "$kind: ", $look($doc) === $expected ? 'drawn' : 'other look';
    rewrite_page($page);
    echo ', page edited: ', $look($doc) === $expected ? 'kept' : 'other look';
    $page->flatten();
    echo ', flattened: ', $look($doc) === $expected ? 'kept' : 'other look', "\n";
}
?>
--EXPECT--
-- after transform()
100 100 300 300: 255,255,255,255 | 255,0,0,255 | 255,0,0,255 | 255,0,0,255
  edited: 255,255,255,255 | 0,255,0,255 | 0,255,0,255 | 0,0,255,255
50 50 150 150: 255,0,0,255 | 255,0,0,255 | 255,255,255,255 | 255,255,255,255
  edited: 0,255,0,255 | 0,0,255,255 | 255,255,255,255 | 255,255,255,255
-- form objects
toFormObject(): drawn, page edited: kept, flattened: kept
removed stamp: drawn, page edited: kept, flattened: kept
