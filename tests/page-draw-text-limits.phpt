--TEST--
Page::drawText() limits: rewrite refusals (shadings, Type 3 text, clipping text, tiling patterns), CMYK to RGB conversion, stamp workaround, and rotated page recipe
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\PageXObject;
use Pdfium\UnsupportedException;

echo "-- rewrite refusals on save\n";
$refusals = [
    'shading' => page_pdf(200, 200, '/Sh1 sh', '/Shading << /Sh1 6 0 R >>', [
        '<< /ShadingType 2 /ColorSpace /DeviceRGB /Coords [0 0 100 0] '
            . '/Function << /FunctionType 2 /Domain [0 1] /C0 [1 0 0] /C1 [0 0 1] /N 1 >> >>',
    ]),
    'clipping text' => page_pdf(200, 200, 'q BT /F1 30 Tf 7 Tr 10 10 Td (A) Tj ET 0 0 100 100 re f Q'),
    'tiling pattern' => page_pdf(200, 200, '/Pattern cs /P1 scn 0 0 50 50 re f', '/Pattern << /P1 6 0 R >>', [
        stream_obj('1 0 0 rg 0 0 5 5 re f', '/Type /Pattern /PatternType 1 /PaintType 1 /TilingType 1 '
            . '/BBox [0 0 10 10] /XStep 10 /YStep 10 /Resources << >> '),
    ]),
    'type 3 text' => page_pdf(200, 200, 'BT /F3 20 Tf 10 10 Td (A) Tj ET', '/Font << /F3 6 0 R >>', [
        '<< /Type /Font /Subtype /Type3 /FontBBox [0 0 10 10] /FontMatrix [0.1 0 0 0.1 0 0] '
            . '/CharProcs << /A 7 0 R >> /Encoding << /Differences [65 /A] >> /FirstChar 65 /LastChar 65 '
            . '/Widths [10] /Resources << >> >>',
        stream_obj('10 0 d0 0 0 10 10 re f'),
    ]),
];
foreach ($refusals as $name => $pdf) {
    $doc = Document::fromString($pdf);
    $doc->page(0)->drawText('Label', 10, 10);
    try {
        $doc->toString();
        echo "$name: did not throw\n";
    } catch (UnsupportedException $e) {
        echo "$name: ", $e->getMessage(), "\n";
    }
}

echo "-- workaround: stamp onto a blank page and draw there\n";
$src = Document::fromString($refusals['shading']);
$dst = Document::create();
$blank = $dst->addPage($src->page(0)->width(), $src->page(0)->height());
$xobj = PageXObject::fromPage($dst, $src, 0);
$blank->stamp($xobj);
$blank->drawText('Overlay', 10, 150);
$reloaded = Document::fromString($dst->toString());
echo 'saved text: ', json_encode(trim($reloaded->page(0)->text())), "\n";

echo "-- CMYK is converted to RGB when saving a drawn page\n";
$cmyk = page_pdf(200, 200, '0 1 0 0 k 10 10 50 50 re f');
$doc = Document::fromString($cmyk);
$doc->page(0)->drawText('Note', 10, 100);
$stream = pdf_with_plain_streams($doc->toString());
echo 'has 0 1 0 0 k: ', str_contains($stream, '0 1 0 0 k') ? 'yes' : 'no', "\n";
echo 'has rg operator: ', preg_match('/\brg\b/', $stream) ? 'yes' : 'no', "\n";

echo "-- rotated page recipe (all 4 rotations)\n";
foreach ([0, 90, 180, 270] as $pageRot) {
    $src = Document::create();
    $p = $src->addPage(300, 200);
    $p->setRotation($pageRot);
    $doc = Document::fromString($src->toString());
    $page = $doc->page(0);
    $rot = $page->rotation();
    $box = $page->boundingBox();
    // Desired visual position: (vx, vy) = (20, 20) from bottom-left of the displayed page.
    $vx = 20.0;
    $vy = 20.0;
    [$x, $y, $textRot] = match ($rot) {
        90 => [$box->right - $vy, $box->bottom + $vx, 270.0],
        180 => [$box->right - $vx, $box->top - $vy, 180.0],
        270 => [$box->left + $vy, $box->top - $vx, 90.0],
        default => [$box->left + $vx, $box->bottom + $vy, 0.0],
    };
    $page->drawText('Upright', $x, $y, size: 12, rotation: $textRot);
    $check = Document::fromString($doc->toString());
    $cpage = $check->page(0);
    $bmp = $cpage->render(dpi: 72);
    $pixels = $bmp->pixels();
    $w = $bmp->width();
    $h = $bmp->height();
    $minX = $w;
    $maxX = -1;
    $minY = $h;
    $maxY = -1;
    for ($py = 0; $py < $h; $py++) {
        for ($px = 0; $px < $w; $px++) {
            $i = ($py * $w + $px) * 4;
            if ($pixels[$i] !== "\xff" || $pixels[$i + 1] !== "\xff" || $pixels[$i + 2] !== "\xff") {
                $minX = min($minX, $px);
                $maxX = max($maxX, $px);
                $minY = min($minY, $py);
                $maxY = max($maxY, $py);
            }
        }
    }
    $horizontal = ($maxX - $minX) > ($maxY - $minY);
    $bottomLeft = $minX < 40 && $maxY > $h - 40;
    $ch = $cpage->textPage()->chars(0, 1)[0];
    printf(
        "rot=%d displayed=%dx%d horizontal=%s bottomLeft=%s charAngle=%g\n",
        $pageRot,
        $cpage->width(),
        $cpage->height(),
        $horizontal ? 'yes' : 'no',
        $bottomLeft ? 'yes' : 'no',
        $ch->angle,
    );
}
?>
--EXPECT--
-- rewrite refusals on save
shading: Cannot write page 0: PDFium would drop its shading objects
clipping text: Cannot write page 0: PDFium would drop its clipping text
tiling pattern: Cannot write page 0: PDFium would drop its tiling pattern colours
type 3 text: Cannot write page 0: PDFium would drop its Type 3 text
-- workaround: stamp onto a blank page and draw there
saved text: "Overlay"
-- CMYK is converted to RGB when saving a drawn page
has 0 1 0 0 k: no
has rg operator: yes
-- rotated page recipe (all 4 rotations)
rot=0 displayed=300x200 horizontal=yes bottomLeft=yes charAngle=0
rot=90 displayed=200x300 horizontal=yes bottomLeft=yes charAngle=90
rot=180 displayed=300x200 horizontal=yes bottomLeft=yes charAngle=180
rot=270 displayed=200x300 horizontal=yes bottomLeft=yes charAngle=270
