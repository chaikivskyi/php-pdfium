--TEST--
PDFium quirks: images in annotations share their data with other uses in the file, and every edit lists them again
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\{Bitmap, BitmapFormat, Color, Document, ImageObject, Rect};

$green = Bitmap::create(8, 8, BitmapFormat::Bgr);
$green->fillRect(new Color(0, 255, 0), 0, 0, 8, 8);
$jpeg = $green->toJpeg();
$draw = 'q 40 0 0 40 0 0 cm /Im Do Q';
$form = stream_obj($draw, '/Type /XObject /Subtype /Form /BBox [0 0 40 40] /Resources << /XObject << /Im 6 0 R >> >>');
$pdf = str_replace('/Contents 4 0 R', '/Contents 4 0 R /Annots [7 0 R 9 0 R]',
    page_pdf(612, 792, 'q 40 0 0 40 200 0 cm /Im Do Q', '/XObject << /Im 6 0 R >>', [
        image_xobject(),
        '<< /Type /Annot /Subtype /Stamp /Rect [0 0 40 40] /AP << /N 8 0 R >> >>',
        $form,
        '<< /Type /Annot /Subtype /Stamp /Rect [100 0 140 40] /AP << /N 10 0 R >> >>',
        $form,
    ]));
$seen = function (Document $doc): string {
    $render = $doc->page(0)->render(72);
    $names = [];
    foreach (['A' => 20, 'B' => 120, 'page' => 220] as $label => $x) {
        [$r, $g] = explode(',', pixel_rgba($render, $x, 770));
        $names[] = "$label " . ($r > 200 ? 'old' : ($g > 200 ? 'new' : '?'));
    }
    return implode(', ', $names);
};
$edits = [
    'nothing' => fn($page, $a, $b) => null,
    'setBitmap() on A' => fn($page, $a, $b) => $a->objects()[0]->setBitmap($green),
    'loadJpegString() on A' => fn($page, $a, $b) => $a->objects()[0]->loadJpegString($jpeg),
    'setBitmap() and updateObject() on A' => function ($page, $a, $b) use ($green) {
        $image = $a->objects()[0];
        $image->setBitmap($green);
        $a->updateObject($image);
    },
    'setBitmap() on A, then an edit of B' => function ($page, $a, $b) use ($green) {
        $a->objects()[0]->setBitmap($green);
        $b->appendObject(square(1, 1, new Color(0, 0, 255), 2));
    },
    'setBitmap() on the page' => fn($page, $a, $b) => $page->objects()[0]->setBitmap($green),
    'new image in A, old one removed' => function ($page, $a, $b) use ($green, &$doc) {
        $image = ImageObject::create($doc);
        $image->setBitmap($green);
        $image->setMatrix($a->objects()[0]->matrix());
        $a->appendObject($image);
        $a->removeObject(0);
    },
];
foreach ($edits as $label => $edit) {
    $doc = Document::fromString($pdf);
    $page = $doc->page(0);
    $edit($page, $page->annotation(0), $page->annotation(1));
    echo "$label\n  drawn: ", $seen($doc), "\n  saved: ", $seen(reopen($doc)), "\n";
}

echo "names listed for the images of one stamp\n";
foreach ([5, 10, 20] as $count) {
    $doc = Document::create();
    $stamp = $doc->addPage(612, 792)->addAnnotation('Stamp', new Rect(0, 0, 612, 792));
    for ($i = 0; $i < $count; $i++) {
        $image = ImageObject::create($doc);
        $image->setBitmap($green);
        $stamp->appendObject($image);
    }
    preg_match('~/XObject\s*<<(.*?)>>~s', $doc->toString(), $m);
    echo "  $count images: ", preg_match_all('~/\w+ \d+ 0 R~', $m[1]), "\n";
}
?>
--EXPECT--
nothing
  drawn: A old, B old, page old
  saved: A old, B old, page old
setBitmap() on A
  drawn: A new, B new, page new
  saved: A old, B old, page old
loadJpegString() on A
  drawn: A new, B new, page new
  saved: A old, B old, page old
setBitmap() and updateObject() on A
  drawn: A new, B new, page new
  saved: A new, B old, page old
setBitmap() on A, then an edit of B
  drawn: A new, B new, page new
  saved: A old, B new, page old
setBitmap() on the page
  drawn: A new, B new, page new
  saved: A old, B old, page new
new image in A, old one removed
  drawn: A new, B old, page old
  saved: A new, B old, page old
names listed for the images of one stamp
  5 images: 15
  10 images: 55
  20 images: 210
