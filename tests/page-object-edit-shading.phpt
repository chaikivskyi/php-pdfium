--TEST--
Writing back an edited page that holds a shading object throws UnsupportedException, since PDFium would drop it; a shading inside a form XObject survives
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;

function edited_doc(string $pdf): Document
{
    $doc = Document::fromString($pdf);
    $doc->page(0)->object(0)->setFillColor(new Color(0, 255, 0));
    return $doc;
}

function tree(Pdfium\Page|Pdfium\FormXObject $parent, string $indent = ''): string
{
    $out = '';
    foreach ($parent->objects() as $o) {
        $out .= $indent . (new ReflectionClass($o))->getShortName() . "\n";
        if ($o instanceof Pdfium\FormXObject) {
            $out .= tree($o, "$indent  ");
        }
    }
    return $out;
}

function describe(Pdfium\Page $page): string
{
    $out = [];
    foreach ($page->objects() as $o) {
        $b = $o->bounds();
        $out[] = sprintf('%s %g %g %g %g', (new ReflectionClass($o))->getShortName(), $b->left, $b->bottom, $b->right, $b->top);
    }
    return implode("\n", $out);
}

$shadingRes = '/Shading << /Sh1 << /ShadingType 2 /ColorSpace /DeviceRGB /Coords [0 0 100 0] '
    . '/Function << /FunctionType 2 /Domain [0 1] /C0 [1 0 0] /C1 [0 0 1] /N 1 >> >> >>';

echo "-- every write-back path refuses\n";
$doc = Document::fromString(every_object_pdf());
$page = $doc->page(0);
$page->object(0)->setFillColor(new Color(0, 255, 0));
echo_outcome(fn() => $doc->toString());
// refused again: the page stays edited
echo_outcome(fn() => $doc->toString());
$tmp = sys_get_temp_dir() . '/pdfium-edit-shading-' . getmypid() . '.pdf';
echo_outcome(fn() => $doc->save($tmp));
var_dump(file_exists($tmp));
echo_outcome(fn() => $doc->extractPages([0]));
echo_outcome(fn() => $page->flatten());
echo 'still edited: ', color($page->object(0)->fillColor()), "\n";

echo "-- a hidden shading is left out, so the page is written\n";
$page->object(3)->setActive(false);
echo describe(Document::fromString($doc->toString())->page(0)), "\n";
$page->object(3)->setActive(true);

echo "-- removing the shading lets the edit be written\n";
$page->object(3)->remove();
$re = Document::fromString($doc->toString());
echo describe($re->page(0)), "\n";
echo 'saved: ', color($re->page(0)->object(0)->fillColor()), "\n";

echo "-- shading only inside a form XObject saves and survives\n";
$doc = edited_doc(objects_pdf('1 0 0 rg 10 10 20 20 re f /Fm1 Do', ['Fm1' => ['/Sh1 sh', $shadingRes]]));
$re = Document::fromString($doc->toString())->page(0);
echo tree($re);
echo 'saved: ', color($re->object(0)->fillColor()), "\n";

echo "-- shading in a nested form XObject saves and survives\n";
$inner = form_xobject('/Sh1 sh', 100, 100, "/Resources << $shadingRes >> ");
$doc = edited_doc(objects_pdf('1 0 0 rg 10 10 20 20 re f /Fm1 Do', [
    'Fm1' => ['/Fm2 Do', '/XObject << /Fm2 7 0 R >>'],
    'Fm2' => $inner,
]));
$re = Document::fromString($doc->toString())->page(0);
echo tree($re);
echo 'saved: ', color($re->object(0)->fillColor()), "\n";

echo "-- a shading on an unedited page saves\n";
$doc = Document::fromString(every_object_pdf());
$re = Document::fromString($doc->toString());
echo describe($re->page(0)), "\n";

echo "-- unedited objects survive an edit\n";
$content = <<<'PDF'
q 1 0 0 rg 10 20 30 40 re f Q
BT /F1 12 Tf 100 700 Td (Hi) Tj ET
q 50 0 0 50 200 200 cm /Im1 Do Q
q 2 0 0 2 300 300 cm /Fm1 Do Q
PDF;
$pdf = objects_pdf($content, ['Fm1' => ['0 0 1 rg 0 0 10 10 re f', ''], 'Im1' => image_xobject()]);
$before = describe(Document::fromString($pdf)->page(0));
$re = Document::fromString(edited_doc($pdf)->toString())->page(0);
var_dump(describe($re) === $before);
echo $before, "\n";
echo 'edited: ', color($re->object(0)->fillColor()), "\n";
?>
--CLEAN--
<?php
array_map('unlink', glob(sys_get_temp_dir() . '/pdfium-edit-shading-*.pdf'));
?>
--EXPECTF--
-- every write-back path refuses
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its shading objects
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its shading objects
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its shading objects
bool(false)
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its shading objects
Pdfium\UnsupportedException: Cannot write page 0: PDFium would drop its shading objects
still edited: 0,255,0,255
-- a hidden shading is left out, so the page is written
PathObject 10 20 40 60
TextObject %s
ImageObject 200 200 250 250
FormXObject 300 300 320 320
-- removing the shading lets the edit be written
PathObject 10 20 40 60
TextObject %s
ImageObject 200 200 250 250
FormXObject 300 300 320 320
saved: 0,255,0,255
-- shading only inside a form XObject saves and survives
PathObject
FormXObject
  ShadingObject
saved: 0,255,0,255
-- shading in a nested form XObject saves and survives
PathObject
FormXObject
  FormXObject
    ShadingObject
saved: 0,255,0,255
-- a shading on an unedited page saves
PathObject %s
TextObject %s
ImageObject %s
ShadingObject %s
FormXObject %s
-- unedited objects survive an edit
bool(true)
PathObject 10 20 40 60
TextObject %s
ImageObject 200 200 250 250
FormXObject 300 300 320 320
edited: 0,255,0,255
