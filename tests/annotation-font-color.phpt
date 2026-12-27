--TEST--
Annotation::fontColor() reads FreeText and Widget font colours (including /AcroForm /DA fallback and FreeText black default), and Annotation::setFontColor() changes FreeText text colour, drops /AP, re-renders cleanly, rejects other subtypes and bad channels, and throws when removed
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/form.inc';

function color_counts(Pdfium\Bitmap $bm): array
{
    $raw = $bm->pixels();
    $stride = $bm->stride();
    $w = $bm->width();
    $h = $bm->height();
    $reds = 0;
    $blues = 0;
    for ($y = 0; $y < $h; $y++) {
        $row = $y * $stride;
        for ($x = 0; $x < $w; $x++) {
            $o = $row + $x * 4;
            $b = ord($raw[$o]);
            $g = ord($raw[$o + 1]);
            $r = ord($raw[$o + 2]);
            if ($r > 200 && $g < 50 && $b < 50) {
                $reds++;
            } elseif ($b > 200 && $r < 50 && $g < 50) {
                $blues++;
            }
        }
    }
    return [$reds, $blues];
}

$doc = Pdfium\Document::fromString(build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] >>',
]));
$page = $doc->page(0);
$created = $page->addAnnotation('FreeText', new Pdfium\Rect(10, 10, 190, 60));
$created->setStringValue('Contents', 'AAAA');
echo 'created initial: ', color($created->fontColor()), "\n";
$created->setFontColor(10, 20, 30);
echo 'created set: ', color($created->fontColor()), "\n";
$reloaded = Pdfium\Document::fromString($doc->toString());
echo 'created reloaded: ', color($reloaded->page(0)->annotation(0)->fontColor()), "\n";

$doc = Pdfium\Document::fromString(build_pdf([
    '<< /Type /Catalog /Pages 2 0 R /AcroForm << /Fields [4 0 R] /DR << /Font << /Helv 5 0 R >> >> >> >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Annots [4 0 R 6 0 R 7 0 R 8 0 R] >>',
    '<< /Type /Annot /Subtype /Widget /FT /Tx /T (w) /Rect [10 150 150 170] /DA (/Helv 12 Tf 0.5 0.25 1 rg) >>',
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    '<< /Type /Annot /Subtype /FreeText /Rect [10 10 190 60] /Contents (AAAA) /DA (/Helv 24 Tf 1 0 0 rg) >>',
    '<< /Type /Annot /Subtype /Square /Rect [10 70 50 100] >>',
    '<< /Type /Annot /Subtype /Text /Rect [60 70 90 100] >>',
]));
$page = $doc->page(0);
[$widget, $ft, $square, $text] = $page->annotations();

[$r1, $b1] = color_counts($page->render(72));
echo 'before: ap=', var_export($ft->hasKey('AP'), true), ' red=', ($r1 > 0 ? 'yes' : 'no'), ' blue=', ($b1 > 0 ? 'yes' : 'no'), "\n";
$ft->setFontColor(0, 0, 255);
echo 'after set: ap=', var_export($ft->hasKey('AP'), true), ' color=', color($ft->fontColor()), "\n";
[$r2, $b2] = color_counts($page->render(72));
echo 'after render: ap=', var_export($ft->hasKey('AP'), true), ' red=', ($r2 > 0 ? 'yes' : 'no'), ' blue=', ($b2 > 0 ? 'yes' : 'no'), "\n";
$reloaded = Pdfium\Document::fromString($doc->toString());
[$r3, $b3] = color_counts($reloaded->page(0)->render(72));
echo 'ft reloaded: color=', color($reloaded->page(0)->annotation(1)->fontColor()), ' red=', ($r3 > 0 ? 'yes' : 'no'), ' blue=', ($b3 > 0 ? 'yes' : 'no'), "\n";

echo 'widget color: ', color($widget->fontColor()), "\n";
echo outcome(fn() => $widget->setFontColor(0, 0, 0)), "\n";
echo 'square color: ', color($square->fontColor()), "\n";
echo outcome(fn() => $square->setFontColor(0, 0, 0)), "\n";
echo 'text color: ', color($text->fontColor()), "\n";
echo outcome(fn() => $text->setFontColor(0, 0, 0)), "\n";

foreach ([[-1, 0, 0], [0, -1, 0], [0, 0, -1], [256, 0, 0], [0, 256, 0], [0, 0, 256]] as $rgb) {
    echo outcome(fn() => $ft->setFontColor(...$rgb)), "\n";
}
echo outcome(fn() => $ft->setFontColor(0, 0, 0, 255)), "\n";

$noAcro = Pdfium\Document::fromString(build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Annots [4 0 R] >>',
    '<< /Type /Annot /Subtype /FreeText /Rect [10 10 190 60] /Contents (NoDA) >>',
]));
echo 'existing no AcroForm: ', color($noAcro->page(0)->annotation(0)->fontColor()), "\n";

$withAcro = Pdfium\Document::fromString(build_pdf([
    '<< /Type /Catalog /Pages 2 0 R /AcroForm << /Fields [] /DA (/Helv 12 Tf 0 1 0 rg) >> >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Annots [4 0 R 5 0 R 6 0 R] >>',
    '<< /Type /Annot /Subtype /FreeText /Rect [10 10 190 60] /Contents (NoDA) >>',
    '<< /Type /Annot /Subtype /FreeText /Rect [10 70 190 120] /Contents (EmptyDA) /DA () >>',
    '<< /Type /Annot /Subtype /FreeText /Rect [10 130 190 180] /Contents (SizeOnly) /DA (/Helv 16 Tf) >>',
]));
$acroPage = $withAcro->page(0);
echo 'existing AcroForm no DA: ', color($acroPage->annotation(0)->fontColor()), "\n";
echo 'existing AcroForm empty DA: ', color($acroPage->annotation(1)->fontColor()), "\n";
echo 'existing AcroForm size-only DA: ', color($acroPage->annotation(2)->fontColor()), "\n";
$createdAcro = $acroPage->addAnnotation('FreeText', new Pdfium\Rect(10, 10, 190, 60));
echo 'created with AcroForm DA: ', color($createdAcro->fontColor()), "\n";

$ft->remove();
echo outcome(fn() => $ft->fontColor()), "\n";
echo outcome(fn() => $ft->setFontColor(0, 0, 0)), "\n";
?>
--EXPECT--
created initial: 0,0,0,255
created set: 10,20,30,255
created reloaded: 10,20,30,255
before: ap=true red=yes blue=no
after set: ap=false color=0,0,255,255
after render: ap=true red=no blue=yes
ft reloaded: color=0,0,255,255 red=no blue=yes
widget color: 128,64,255,255
Pdfium\PdfiumException: Cannot set the font colour of a Widget annotation
square color: null
Pdfium\PdfiumException: Cannot set the font colour of a Square annotation
text color: null
Pdfium\PdfiumException: Cannot set the font colour of a Text annotation
ValueError: Pdfium\Annotation::setFontColor(): Argument #1 ($red) must be between 0 and 255
ValueError: Pdfium\Annotation::setFontColor(): Argument #2 ($green) must be between 0 and 255
ValueError: Pdfium\Annotation::setFontColor(): Argument #3 ($blue) must be between 0 and 255
ValueError: Pdfium\Annotation::setFontColor(): Argument #1 ($red) must be between 0 and 255
ValueError: Pdfium\Annotation::setFontColor(): Argument #2 ($green) must be between 0 and 255
ValueError: Pdfium\Annotation::setFontColor(): Argument #3 ($blue) must be between 0 and 255
ArgumentCountError: Pdfium\Annotation::setFontColor() expects exactly 3 arguments, 4 given
existing no AcroForm: 0,0,0,255
existing AcroForm no DA: 0,255,0,255
existing AcroForm empty DA: 0,255,0,255
existing AcroForm size-only DA: null
created with AcroForm DA: 0,255,0,255
Pdfium\PdfiumException: The annotation was removed from its page
Pdfium\PdfiumException: The annotation was removed from its page
