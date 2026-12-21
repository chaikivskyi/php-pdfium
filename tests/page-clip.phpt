--TEST--
Page::clip() clips page content in place, flushes pending edits, checks refused write-back, invalidates stale PageObjects/copies, keeps annotations and form fields valid, and validates Rect
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/form.inc';

use Pdfium\Color;
use Pdfium\Document;
use Pdfium\PathObject;
use Pdfium\Rect;

function fmt_clips(Pdfium\PageObject $obj): string
{
    $out = [];
    foreach ($obj->clipPaths() as $path) {
        $pts = array_map(fn($s) => "{$s->type->name}({$s->point->x},{$s->point->y})", $path);
        $out[] = implode(' ', $pts);
    }
    return implode(' | ', $out);
}

function raw_rect(float|null $l, float|null $b, float|null $r, float|null $t): Rect
{
    $rc = new ReflectionClass(Rect::class);
    $rect = $rc->newInstanceWithoutConstructor();
    foreach (['left' => $l, 'bottom' => $b, 'right' => $r, 'top' => $t] as $k => $v) {
        if ($v !== null) {
            $rc->getProperty($k)->setValue($rect, $v);
        }
    }
    return $rect;
}

echo "-- clip full-page red rect to (10,10,50,50)\n";
$doc = Document::fromString(page_pdf(100, 100, '1 0 0 rg 0 0 100 100 re f'));
$page = $doc->page(0);
$clip = new Rect(10, 10, 50, 50);
var_dump($page->clip($clip));
$bmp = $page->render(dpi: 72);
echo 'inside=(30,69): ', pixel_rgba($bmp, 30, 69), "\n";
echo 'outside-bl=(5,94): ', pixel_rgba($bmp, 5, 94), "\n";
echo 'outside-tr=(80,19): ', pixel_rgba($bmp, 80, 19), "\n";
echo 'clip: ', fmt_clips($page->object(0)), "\n";
$re = Document::fromString($doc->toString())->page(0);
$reBmp = $re->render(dpi: 72);
echo 'reopened inside=(30,69): ', pixel_rgba($reBmp, 30, 69), "\n";
echo 'reopened outside-bl=(5,94): ', pixel_rgba($reBmp, 5, 94), "\n";
echo 'reopened clip: ', fmt_clips($re->object(0)), "\n";

echo "-- edit before clip flushes edit first\n";
$doc = Document::fromString(page_pdf(100, 100, '1 0 0 rg 0 0 100 100 re f'));
$page = $doc->page(0);
$page->object(0)->setFillColor(new Color(0, 255, 0));
$page->clip(new Rect(10, 10, 50, 50));
$bmp = $page->render(dpi: 72);
echo 'after clip inside=(30,69): ', pixel_rgba($bmp, 30, 69), ' outside=(80,19): ', pixel_rgba($bmp, 80, 19), "\n";
$re = Document::fromString($doc->toString())->page(0);
$reBmp = $re->render(dpi: 72);
echo 'reopened inside=(30,69): ', pixel_rgba($reBmp, 30, 69), ' outside=(80,19): ', pixel_rgba($reBmp, 80, 19), "\n";
echo 'reopened clip: ', fmt_clips($re->object(0)), "\n";

echo "-- refused write-back interaction (shading)\n";
$doc = Document::fromString(every_object_pdf());
$page = $doc->page(0);
$page->clip(new Rect(10, 10, 50, 50));
echo 'unedited shading clip: ', fmt_clips($page->object(0)), "\n";
echo 'unedited shading count: ', $page->objectCount(), "\n";
$doc = Document::fromString(every_object_pdf());
$page = $doc->page(0);
$obj = $page->object(0);
$obj->setFillColor(new Color(0, 255, 0));
echo_outcome(fn() => $page->clip(new Rect(10, 10, 50, 50)));
echo 'still unclipped: ', fmt_clips($obj), "\n";
echo 'still edited: ', color($obj->fillColor()), "\n";

echo "-- refused write-back interaction (tiling pattern)\n";
$pattern = '/Type /Pattern /PatternType 1 /PaintType 1 /TilingType 1 /BBox [0 0 10 10] /XStep 10 /YStep 10 /Resources << >> ';
$tilePdf = page_pdf(
    100,
    100,
    "1 0 0 rg 0 0 100 100 re f\n/Pattern cs /P1 scn 10 10 40 40 re f",
    '/Pattern << /P1 6 0 R >>',
    [stream_obj('0 0 1 rg 0 0 5 5 re f', $pattern)],
);
$doc = Document::fromString($tilePdf);
$page = $doc->page(0);
$page->clip(new Rect(5, 5, 60, 60));
echo 'unedited pattern clip: ', fmt_clips($page->object(0)), "\n";
$doc = Document::fromString($tilePdf);
$page = $doc->page(0);
$obj = $page->object(0);
$obj->setFillColor(new Color(0, 255, 0));
echo_outcome(fn() => $page->clip(new Rect(5, 5, 60, 60)));
echo 'still unclipped: ', fmt_clips($obj), "\n";
echo 'still edited: ', color($obj->fillColor()), "\n";

echo "-- stale PageObject and shared edited copy\n";
$doc = Document::fromString(page_pdf(100, 100, '1 0 0 rg 0 0 100 100 re f'));
$pageA = $doc->page(0);
$oldObj = $pageA->object(0);
$oldObj->setFillColor(new Color(0, 0, 255));
$pageB = $doc->page(0);
$pageA->clip(new Rect(10, 10, 50, 50));
echo_outcome(fn() => $oldObj->bounds());
echo_outcome(fn() => $oldObj->clipPaths());
echo_outcome(fn() => $pageB->objectCount());
echo_outcome(fn() => $pageB->objects());
echo_outcome(fn() => $pageB->object(0));
echo_outcome(fn() => $pageB->removeObject(0));
echo_outcome(fn() => $pageB->insertObject(PathObject::create(0, 0)));
echo_outcome(fn() => $pageB->clip(new Rect(0, 0, 50, 50)));
echo_outcome(fn() => $pageB->flatten());

echo "-- independent copy becomes outdated\n";
$doc = Document::fromString(page_pdf(100, 100, '1 0 0 rg 0 0 100 100 re f'));
$pageA = $doc->page(0);
$other = $doc->page(0);
$pageA->clip(new Rect(10, 10, 50, 50));
echo_outcome(fn() => $other->object(0)->setFillColor(new Color(0, 255, 0)));
echo_outcome(fn() => $other->clip(new Rect(0, 0, 40, 40)));
echo_outcome(fn() => $other->flatten());
$fresh = $doc->page(0);
echo 'fresh clip: ', fmt_clips($fresh->object(0)), "\n";

echo "-- conflicting edit refused\n";
$doc = Document::fromString(page_pdf(100, 100, '1 0 0 rg 0 0 100 100 re f'));
$pageA = $doc->page(0);
$pageB = $doc->page(0);
$pageA->object(0)->setFillColor(new Color(0, 255, 0));
echo_outcome(fn() => $pageB->clip(new Rect(10, 10, 50, 50)));

echo "-- annotations and form fields remain valid after clip\n";
$doc = Document::fromString(standard_form());
$page = $doc->page(0);
$annot = $page->annotation(0);
$annotType = $annot->type();
$field = field($page, 'name');
$field->setValue('Alice');
$page->clip(new Rect(0, 0, 300, 750));
echo 'annot type: ', $annot->type(), ' same=', ($annot->type() === $annotType ? 'yes' : 'no'), "\n";
echo 'field value: ', $field->value(), "\n";
$field->setValue('Bob');
echo 'field updated: ', $field->value(), "\n";
echo 'page annotations=', $page->annotationCount(), ' fields=', count($page->formFields()), "\n";

echo "-- edits after clip save without losing clip\n";
$doc = Document::fromString(page_pdf(100, 100, '1 0 0 rg 0 0 100 100 re f'));
$page = $doc->page(0);
$page->clip(new Rect(10, 10, 50, 50));
$page->object(0)->setFillColor(new Color(0, 0, 255));
$re = Document::fromString($doc->toString())->page(0);
$reBmp = $re->render(dpi: 72);
echo 'inside=(30,69): ', pixel_rgba($reBmp, 30, 69), ' outside=(80,19): ', pixel_rgba($reBmp, 80, 19), "\n";
echo 'clip: ', fmt_clips($re->object(0)), "\n";

echo "-- clipping twice in a row\n";
$doc = Document::fromString(page_pdf(100, 100, '1 0 0 rg 0 0 100 100 re f'));
$page = $doc->page(0);
$page->clip(new Rect(10, 10, 60, 60));
$page->clip(new Rect(20, 20, 50, 50));
$bmp = $page->render(dpi: 72);
echo 'inside=(35,64): ', pixel_rgba($bmp, 35, 64), ' mid=(15,84): ', pixel_rgba($bmp, 15, 84), "\n";

echo "-- FormXObject and child invalidated by clip\n";
$formDoc = Document::fromString(every_object_pdf());
$formPage = $formDoc->page(0);
$formObj = $formPage->object(4);
$formChild = $formObj->object(0);
$formPage->clip(new Rect(10, 10, 50, 50));
echo_outcome(fn() => $formObj->bounds());
echo_outcome(fn() => $formChild->bounds());

echo "-- deleted page\n";
$doc = Document::fromString(page_pdf(100, 100, '1 0 0 rg 0 0 100 100 re f'));
$page = $doc->page(0);
$doc->deletePage(0);
echo_outcome(fn() => $page->clip(new Rect(0, 0, 50, 50)));
echo_outcome(fn() => $page->clip(raw_rect(null, 0, 50, 50)));

echo "-- validation\n";
$doc = Document::fromString(page_pdf(100, 100, '1 0 0 rg 0 0 100 100 re f'));
$page = $doc->page(0);
foreach ([
    'unset' => raw_rect(null, 0, 50, 50),
    'nan' => raw_rect(NAN, 0, 50, 50),
    'inf' => raw_rect(0, 0, INF, 50),
    'ninf' => raw_rect(-INF, 0, 50, 50),
    'left==right' => new Rect(10, 0, 10, 50),
    'float-round-equal' => new Rect(100.0, 0, 100.0 + 1e-10, 50),
    'bottom==top' => new Rect(0, 10, 50, 10),
    'left>right' => raw_rect(50, 0, 10, 50),
    'bottom>top' => raw_rect(0, 50, 50, 10),
] as $name => $rect) {
    echo "$name: ";
    echo_outcome(fn() => $page->clip($rect));
}
?>
--EXPECT--
-- clip full-page red rect to (10,10,50,50)
NULL
inside=(30,69): 255,0,0,255
outside-bl=(5,94): 255,255,255,255
outside-tr=(80,19): 255,255,255,255
clip: MoveTo(10,10) LineTo(50,10) LineTo(50,50) LineTo(10,50) LineTo(10,10)
reopened inside=(30,69): 255,0,0,255
reopened outside-bl=(5,94): 255,255,255,255
reopened clip: MoveTo(10,10) LineTo(50,10) LineTo(50,50) LineTo(10,50) LineTo(10,10)
-- edit before clip flushes edit first
after clip inside=(30,69): 0,255,0,255 outside=(80,19): 255,255,255,255
reopened inside=(30,69): 0,255,0,255 outside=(80,19): 255,255,255,255
reopened clip: MoveTo(10,10) LineTo(50,10) LineTo(50,50) LineTo(10,50) LineTo(10,10)
-- refused write-back interaction (shading)
unedited shading clip: MoveTo(10,10) LineTo(50,10) LineTo(50,50) LineTo(10,50) LineTo(10,10)
unedited shading count: 5
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its shading objects
still unclipped: 
still edited: 0,255,0,255
-- refused write-back interaction (tiling pattern)
unedited pattern clip: MoveTo(5,5) LineTo(60,5) LineTo(60,60) LineTo(5,60) LineTo(5,5)
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its tiling pattern colours
still unclipped: 
still edited: 0,255,0,255
-- stale PageObject and shared edited copy
Pdfium\PdfiumException: The page object is gone: its page was clipped; list the objects again
Pdfium\PdfiumException: The page object is gone: its page was clipped; list the objects again
Pdfium\PdfiumException: Page 0 was clipped through another Page: call Document::page() again
Pdfium\PdfiumException: Page 0 was clipped through another Page: call Document::page() again
Pdfium\PdfiumException: Page 0 was clipped through another Page: call Document::page() again
Pdfium\PdfiumException: Page 0 was clipped through another Page: call Document::page() again
Pdfium\PdfiumException: Page 0 was clipped through another Page: call Document::page() again
Pdfium\PdfiumException: Page 0 was written through another Page since this one was loaded: call Document::page() again
Pdfium\PdfiumException: Page 0 was written through another Page since this one was loaded: call Document::page() again
-- independent copy becomes outdated
Pdfium\PdfiumException: Page 0 was written through another Page since this one was loaded: call Document::page() again
Pdfium\PdfiumException: Page 0 was written through another Page since this one was loaded: call Document::page() again
Pdfium\PdfiumException: Page 0 was written through another Page since this one was loaded: call Document::page() again
fresh clip: MoveTo(10,10) LineTo(50,10) LineTo(50,50) LineTo(10,50) LineTo(10,10)
-- conflicting edit refused
Pdfium\PdfiumException: Page 0 has edits through another Page: edit it through that one, or save first
-- annotations and form fields remain valid after clip
annot type: Link same=yes
field value: Alice
field updated: Bob
page annotations=13 fields=12
-- edits after clip save without losing clip
inside=(30,69): 0,0,255,255 outside=(80,19): 255,255,255,255
clip: MoveTo(10,10) LineTo(50,10) LineTo(50,50) LineTo(10,50) LineTo(10,10)
-- clipping twice in a row
inside=(35,64): 255,0,0,255 mid=(15,84): 255,255,255,255
-- FormXObject and child invalidated by clip
Pdfium\PdfiumException: The page object is gone: its page was clipped; list the objects again
Pdfium\PdfiumException: The page object is gone: its page was clipped; list the objects again
-- deleted page
Pdfium\PdfiumException: The page was deleted from its document
Pdfium\PdfiumException: The page was deleted from its document
-- validation
unset: ValueError: Pdfium\Page::clip(): Argument #1 ($rect) must have every side set
nan: ValueError: Pdfium\Page::clip(): Argument #1 ($rect) must have finite sides, with left less than right and bottom less than top
inf: ValueError: Pdfium\Page::clip(): Argument #1 ($rect) must have finite sides, with left less than right and bottom less than top
ninf: ValueError: Pdfium\Page::clip(): Argument #1 ($rect) must have finite sides, with left less than right and bottom less than top
left==right: ValueError: Pdfium\Page::clip(): Argument #1 ($rect) must have finite sides, with left less than right and bottom less than top
float-round-equal: ValueError: Pdfium\Page::clip(): Argument #1 ($rect) must have finite sides, with left less than right and bottom less than top
bottom==top: ValueError: Pdfium\Page::clip(): Argument #1 ($rect) must have finite sides, with left less than right and bottom less than top
left>right: ValueError: Pdfium\Page::clip(): Argument #1 ($rect) must have finite sides, with left less than right and bottom less than top
bottom>top: ValueError: Pdfium\Page::clip(): Argument #1 ($rect) must have finite sides, with left less than right and bottom less than top
