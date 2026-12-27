--TEST--
FormField::fontSize(), fontColor() and script() read /DA style and /AA JavaScript (including inherited /Parent scripts), normalise -0.0 and fractional sizes, and handle missing, empty, orphan and flattened fields
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/form.inc';

$w = '/Type /Annot /Subtype /Widget /P 3 0 R /F 4';
$doc = Pdfium\Document::fromString(form_pdf([
    8 => "<< $w /FT /Tx /T (rgb) /Rect [10 250 150 270] /DA (/Helv 12 Tf 0.5 0.25 1 rg) "
        . "/AA << /K << /S /JavaScript /JS (k_fn\\(\\)) >> "
        . "/F << /S /JavaScript /JS <FEFF00630061006600E9> >> "
        . "/V << /S /JavaScript /JS (v_fn\\(\\)) >> "
        . "/C << /S /JavaScript /JS (c_fn\\(\\)) >> >> >>",
    9 => "<< $w /FT /Tx /T (frac) /Rect [10 220 150 240] /DA (/Helv 10.2 Tf 0.5 g) >>",
    10 => "<< $w /FT /Tx /T (auto) /Rect [10 190 150 210] /DA (/Helv 0 Tf 1 0 0 0 k) >>",
    18 => "<< $w /FT /Tx /T (negzero) /Rect [160 190 250 210] /DA (/Helv -0 Tf) >>",
    11 => "<< $w /FT /Tx /T (huge) /Rect [10 160 150 180] /DA (/Helv 1e40 Tf) >>",
    12 => "<< $w /FT /Tx /T (noda) /Rect [10 130 150 150] >>",
    13 => "<< $w /FT /Btn /T (cb) /V /Off /AS /Off /Rect [10 100 30 120] >>",
    14 => "<< $w /FT /Btn /Ff 65536 /T (btn) /Rect [40 100 90 120] /AA << /K << /S /JavaScript /JS () >> >> >>",
    15 => "<< $w /FT /Sig /T (sig) /Rect [100 100 180 120] >>",
    16 => '<< /FT /Btn /Ff 32768 /T (rad) /Kids [17 0 R] /AA << /V << /S /JavaScript /JS (parent_v\\(\\)) >> >> >>',
    17 => "<< $w /Parent 16 0 R /AS /Off /Rect [10 70 30 90] >>",
], [
    19 => "<< $w /T (orphan) /Rect [10 40 80 60] >>",
]));

$page = $doc->page(0);
$by = fields($page);
foreach (['rgb', 'frac', 'auto', 'negzero', 'huge', 'noda', 'cb', 'btn', 'sig', 'rad'] as $n) {
    $fs = $by[$n]->fontSize();
    $fsOut = $fs === null ? 'null' : var_export($fs, true);
    if ($fs === 0.0) {
        $fsOut .= ' sign=' . (sprintf('%+.1f', $fs) === '+0.0' ? '+' : '-');
    }
    echo "$n: size=$fsOut color=", color($by[$n]->fontColor()), "\n";
}

$rgb = $by['rgb'];
foreach (Pdfium\FieldEvent::cases() as $ev) {
    echo 'rgb.', $ev->name, ': ', var_export($rgb->script($ev), true), "\n";
}
echo 'btn.Keystroke: ', var_export($by['btn']->script(Pdfium\FieldEvent::Keystroke), true), "\n";
echo 'btn.Format: ', var_export($by['btn']->script(Pdfium\FieldEvent::Format), true), "\n";
echo 'rad.Validate: ', var_export($by['rad']->script(Pdfium\FieldEvent::Validate), true), "\n";
echo 'rad.Keystroke: ', var_export($by['rad']->script(Pdfium\FieldEvent::Keystroke), true), "\n";

$orphan = $page->formFields()[count($page->formFields()) - 1];
echo 'orphan: size=', var_export($orphan->fontSize(), true),
    ' color=', color($orphan->fontColor()),
    ' script=', var_export($orphan->script(Pdfium\FieldEvent::Keystroke), true), "\n";

$noAcroDa = Pdfium\Document::fromString(build_pdf([
    '<< /Type /Catalog /Pages 2 0 R /AcroForm << /Fields [4 0 R 5 0 R] >> >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Annots [4 0 R 5 0 R] >>',
    '<< /Type /Annot /Subtype /Widget /FT /Tx /T (bare) /Rect [10 10 100 30] >>',
    '<< /Type /Annot /Subtype /Widget /FT /Btn /T (barecb) /V /Off /AS /Off /Rect [10 40 30 60] >>',
]));
foreach ($noAcroDa->page(0)->formFields() as $bf) {
    echo 'noAcroDa.', $bf->name(), ': size=', var_export($bf->fontSize(), true), ' color=', color($bf->fontColor()), "\n";
}

$page->flatten();
echo outcome(fn() => $rgb->fontSize()), "\n";
echo outcome(fn() => $rgb->fontColor()), "\n";
echo outcome(fn() => $rgb->script(Pdfium\FieldEvent::Keystroke)), "\n";
?>
--EXPECT--
rgb: size=12.0 color=128,64,255,255
frac: size=10.2 color=128,128,128,255
auto: size=0.0 sign=+ color=0,255,255,255
negzero: size=0.0 sign=+ color=null
huge: size=null color=null
noda: size=12.0 color=0,0,0,255
cb: size=12.0 color=0,0,0,255
btn: size=12.0 color=0,0,0,255
sig: size=12.0 color=0,0,0,255
rad: size=12.0 color=0,0,0,255
rgb.Keystroke: 'k_fn()'
rgb.Format: 'café'
rgb.Validate: 'v_fn()'
rgb.Calculate: 'c_fn()'
btn.Keystroke: NULL
btn.Format: NULL
rad.Validate: 'parent_v()'
rad.Keystroke: NULL
orphan: size=NULL color=null script=NULL
noAcroDa.bare: size=0.0 color=null
noAcroDa.barecb: size=0.0 color=null
Pdfium\PdfiumException: The form field is gone: its widget was removed or its page flattened
Pdfium\PdfiumException: The form field is gone: its widget was removed or its page flattened
Pdfium\PdfiumException: The form field is gone: its widget was removed or its page flattened
