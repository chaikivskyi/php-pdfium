--TEST--
PDFium quirks: an annotation's objects on a page with /Resources, and what an appearance without its own loses
--EXTENSIONS--
pdfium
--ENV--
ZEND_DONT_UNLOAD_MODULES=1
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/annotation-objects.inc';

use Pdfium\{Bitmap, BitmapFormat, Color, Document, Rect};

$rect = new Rect(100, 100, 300, 300);
$area = new Rect(105, 240, 180, 275);
$solid = Bitmap::create(4, 4, BitmapFormat::Bgr);
$solid->fillRect(new Color(0, 255, 0), 0, 0, 4, 4);
/** One page with /Resources, and an image, a text and a half transparent square appended. */
$make = function (string $kind) use ($solid): Document {
    $doc = Document::fromString(str_replace('/Contents 4 0 R', '/Contents 4 0 R' . ($kind === 'another tool' ? ' /Annots [6 0 R]' : ''),
        page_pdf(612, 792, GREEN_SQUARE, '', $kind === 'another tool' ? foreign_stamp(6) : [])));
    $a = annotation_from($doc, $kind);
    $a->appendObject(image_object($doc, $solid, 150, 150));
    $a->appendObject(sample_text($doc));
    $a->appendObject(square(210, 110, new Color(0, 0, 255, 128)));
    return $doc;
};
$pixels = fn(Document $d) => $d->page(0)->render(72, $area)->pixels();
$drawn = $pixels($make('appendObject() only'));
$blank = $pixels(Document::fromString(page_pdf(612, 792, GREEN_SQUARE)));
$look = function (Document $d) use ($pixels, $drawn, $blank): string {
    $render = $d->page(0)->render(72);
    return implode(' ', [
        pixel_rgba($render, 170, 792 - 170) === '0,255,0,255' ? 'image' : '-',
        pixel_rgba($render, 220, 792 - 120) === '127,127,255,255' ? 'opacity' : '-',
        match ($pixels($d)) {
            $drawn => 'font',
            $blank => '-',
            default => 'another font',
        },
    ]);
};
$copy = function (Document $d): Document {
    $new = Document::create();
    $new->insertPages($d);
    return $new;
};
$events = [
    'nothing' => fn($d) => $d,
    'insertPages()' => $copy,
    'merge()' => fn($d) => Document::merge([$d]),
    'clip()' => function ($d) {
        $d->page(0)->clip(new Rect(0, 0, 600, 700));
        return $d;
    },
    'page edited' => function ($d) {
        rewrite_page($d->page(0));
        return $d;
    },
    'flatten()' => function ($d) {
        $d->page(0)->flatten();
        return $d;
    },
    'insertPages(), then flatten()' => function ($d) use ($copy) {
        $d = $copy($d);
        $d->page(0)->flatten();
        return $d;
    },
];
echo "what is drawn after a save\n";
foreach (['appendObject() only', 'clearAppearance() first', 'rendered Ink', 'setAppearance()', 'another tool'] as $kind) {
    echo " $kind\n";
    foreach ($events as $event => $fn) {
        $seen = [];
        foreach ([false, true] as $opened) {
            $doc = $fn($opened ? reopen($make($kind)) : $make($kind));
            $doc->toString();
            $seen[] = $look($doc);
            $seen[] = $look(reopen($doc));
        }
        echo "  $event: ", implode(', ', array_unique($seen)), "\n";
    }
}
echo "page edited before the append\n";
$doc = Document::fromString(page_pdf(612, 792, GREEN_SQUARE));
rewrite_page($doc->page(0));
$a = annotation_from($doc, 'setAppearance()');
$a->appendObject(image_object($doc, $solid, 150, 150));
$a->appendObject(sample_text($doc));
echo '  ', $look(reopen($doc)), "\n";
echo "the other page edited, with shared /Resources\n";
$doc = three_pages('/Resources 6 0 R');
$a = annotation_from($doc, 'setAppearance()');
$a->appendObject(image_object($doc, $solid, 150, 150));
$a->appendObject(sample_text($doc));
rewrite_page($doc->page(1));
echo '  ', $look(reopen($doc)), "\n";
echo "flatten(), with inherited /Resources\n";
$doc = three_pages('', pages: '/Resources 6 0 R');
$a = annotation_from($doc, 'setAppearance()');
$a->appendObject(image_object($doc, $solid, 150, 150));
$a->appendObject(sample_text($doc));
$a->appendObject(square(210, 110, new Color(0, 0, 255, 128)));
echo '  ', $look(reopen($doc)), "\n";
$doc->page(0)->flatten();
echo '  ', $look(reopen($doc)), "\n";

echo "updateObject(), page edited\n";
$doc = Document::fromString(page_pdf(612, 792, GREEN_SQUARE));
$a = annotation_from($doc, 'setAppearance()');
$o = $a->objects()[0];
$o->setFillColor(new Color(0, 0, 255, 128));
$a->updateObject($o);
$colour = fn() => pixel_rgba(reopen($doc)->page(0)->render(72), 290, 792 - 290);
echo '  ', $colour();
rewrite_page($doc->page(0));
echo ' ', $colour(), "\n";

$im = 'q 40 0 0 40 150 150 cm /Im Do Q';
$doc = Document::fromString(str_replace('/Contents 4 0 R', '/Contents 4 0 R /Annots [6 0 R]',
    page_pdf(612, 792, GREEN_SQUARE, '/XObject << /Im 8 0 R >>', [...foreign_stamp(6, $im), image_xobject()])));
$a = $doc->page(0)->annotation(0);
$o = $a->objects()[0];
$o->setBitmap($solid);
$a->updateObject($o);
$colour = fn() => pixel_rgba(reopen($doc)->page(0)->render(72), 170, 792 - 170);
echo '  ', $colour();
rewrite_page($doc->page(0));
echo ' ', $colour(), "\n";

echo "names taken from the page's /Resources, page edited\n";
$named = fn(string $content, array $extra = []) => Document::fromString(page_pdf(612, 792, $content,
    '/XObject << /Im 6 0 R /Fm 7 0 R >> /ExtGState << /G << /ca 0.5 >> >> /Font << /F2 8 0 R >>',
    [image_xobject(), $extra[0] ?? 'null', '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>']));
foreach (['image' => $im, 'opacity' => '/G gs 1 0 0 rg 150 150 40 40 re f', 'font' => 'BT /F2 40 Tf 150 150 Td (iii) Tj ET'] as $label => $content) {
    foreach (['setAppearance(), nothing appended', 'form XObject on the page'] as $where) {
        echo "  $label, $where:";
        $renders = [];
        foreach ([false, true] as $edited) {
            if ($where === 'form XObject on the page') {
                $doc = $named('/Fm Do', [form_xobject($content, 612, 792)]);
            } else {
                $doc = $named(GREEN_SQUARE);
                $doc->page(0)->addAnnotation('Stamp', $rect)->setAppearance($content);
            }
            $renders[] = $doc->page(0)->render(72)->pixels();
            $edited && rewrite_page($doc->page(0));
            $renders[] = reopen($doc)->page(0)->render(72)->pixels();
        }
        echo $renders[1] === $renders[0] ? ' kept' : ' changed', $renders[3] === $renders[0] ? ' kept' : ' changed', "\n";
    }
}

echo "a form XObject moved from the page to a stamp\n";
$names = '/XObject << /Im 6 0 R >> /ExtGState << /G << /ca 0.5 >> >> /Font << /F2 8 0 R >>';
$contents = ['image' => $im, 'opacity' => '/G gs 1 0 0 rg 150 150 40 40 re f', 'font' => 'BT /F2 40 Tf 150 150 Td (iii) Tj ET'];
foreach (['its own /Resources' => "/Resources << $names >> ", "the page's /Resources" => ''] as $label => $own) {
    foreach ($contents as $what => $content) {
        $doc = $named('/Fm Do', [form_xobject($content, 612, 792, $own)]);
        $before = $doc->page(0)->render(72)->pixels();
        $doc->page(0)->addAnnotation('Stamp', new Rect(0, 0, 612, 792))->appendObject($doc->page(0)->removeObject(0));
        echo "  $label, $what:";
        foreach ([$doc, reopen($doc)] as $d) {
            echo $d->page(0)->render(72)->pixels() === $before ? ' kept' : ' changed';
        }
        echo "\n";
    }
}

echo "\$subsetFonts, page edited\n";
foreach (['appendObject() only', 'setAppearance()'] as $kind) {
    $doc = Document::fromString(page_pdf(612, 792, GREEN_SQUARE));
    annotation_from($doc, $kind)->appendObject(sample_text($doc));
    foreach ([false, true] as $edited) {
        $edited && rewrite_page($doc->page(0));
        echo "  $kind", $edited ? ', edited: ' : ': ', $pixels(reopen($doc, true)) === $drawn ? 'font' : '-', "\n";
    }
}
?>
--EXPECT--
what is drawn after a save
 appendObject() only
  nothing: image opacity font
  insertPages(): image opacity font
  merge(): image opacity font
  clip(): image opacity font
  page edited: image opacity font
  flatten(): image opacity font
  insertPages(), then flatten(): image opacity font
 clearAppearance() first
  nothing: image opacity font
  insertPages(): image opacity font
  merge(): image opacity font
  clip(): image opacity font
  page edited: image opacity font
  flatten(): image opacity font
  insertPages(), then flatten(): image opacity font
 rendered Ink
  nothing: image opacity font
  insertPages(): image opacity font
  merge(): image opacity font
  clip(): image opacity font
  page edited: image opacity font
  flatten(): image opacity font
  insertPages(), then flatten(): image opacity font
 setAppearance()
  nothing: image opacity font
  insertPages(): image opacity font
  merge(): image opacity font
  clip(): image opacity font
  page edited: - - another font
  flatten(): - opacity font
  insertPages(), then flatten(): - opacity font
 another tool
  nothing: image opacity font
  insertPages(): image opacity font
  merge(): image opacity font
  clip(): image opacity font
  page edited: - - another font
  flatten(): - opacity font
  insertPages(), then flatten(): - opacity font
page edited before the append
  - - another font
the other page edited, with shared /Resources
  image - font
flatten(), with inherited /Resources
  image opacity font
  - - another font
updateObject(), page edited
  127,127,255,255 0,0,255,255
  0,255,0,255 255,255,255,255
names taken from the page's /Resources, page edited
  image, setAppearance(), nothing appended: kept changed
  image, form XObject on the page: kept changed
  opacity, setAppearance(), nothing appended: kept changed
  opacity, form XObject on the page: kept changed
  font, setAppearance(), nothing appended: kept changed
  font, form XObject on the page: kept changed
a form XObject moved from the page to a stamp
  its own /Resources, image: kept kept
  its own /Resources, opacity: kept kept
  its own /Resources, font: kept kept
  the page's /Resources, image: changed changed
  the page's /Resources, opacity: changed changed
  the page's /Resources, font: changed changed
$subsetFonts, page edited
  appendObject() only: font
  appendObject() only, edited: font
  setAppearance(): font
  setAppearance(), edited: -
