--TEST--
FormField::setFlags() updates only the given flags, preserves unexposed /Ff bits and subtypes, checks field types, and throws on gone or orphan fields
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/form.inc';

$show = fn(Pdfium\FormFieldFlags $fl) => json_encode(array_keys(array_filter((array) $fl)));

$doc = Pdfium\Document::fromString(standard_form());
$f = field($doc, 'name');
$f->setValue('Alice');
$f->setFlags(readOnly: true);
$reloaded = Pdfium\Document::fromString($doc->toString());
$f2 = field($reloaded, 'name');
var_dump($f2->flags()->readOnly, $f2->value());

$doc = Pdfium\Document::fromString(standard_form());
$by = fields($doc);
$by['name']->setFlags(required: true, noExport: true, multiline: true, password: true);
$by['country']->setFlags(editable: true);
$by['langs']->setFlags(multiSelect: false);
echo 'before: ', $show($by['name']->flags()), ' ', $show($by['country']->flags()), ' ', $show($by['langs']->flags()), "\n";
$reloaded = Pdfium\Document::fromString($doc->toString());
$by2 = fields($reloaded);
echo 'after: ', $show($by2['name']->flags()), ' ', $show($by2['country']->flags()), ' ', $show($by2['langs']->flags()), "\n";

$by['name']->setFlags(required: false, multiline: false);
$by['country']->setFlags(editable: false);
$by['langs']->setFlags(multiSelect: true);
echo 'toggled: ', $show($by['name']->flags()), ' ', $show($by['country']->flags()), ' ', $show($by['langs']->flags()), "\n";

$w = '/Type /Annot /Subtype /Widget /P 3 0 R /F 4';
$doc = Pdfium\Document::fromString(standard_form());
$by = fields($doc);
$by['country']->setFlags(readOnly: true);
$page = $doc->page(0);
$radios = array_values(array_filter($page->formFields(), fn($x) => $x->name() === 'colour'));
$radios[0]->setFlags(readOnly: true);
$reloaded = Pdfium\Document::fromString($doc->toString());
$country2 = field($reloaded, 'country');
$radios2 = array_values(array_filter($reloaded->page(0)->formFields(), fn($x) => $x->name() === 'colour'));
echo 'combo: ', $country2->type()->name, ' ro=', var_export($country2->flags()->readOnly, true), "\n";
foreach ($radios2 as $i => $r) {
    echo "radio$i: ", $r->type()->name, ' ro=', var_export($r->flags()->readOnly, true), "\n";
}

$comb = Pdfium\Document::fromString(form_pdf([
    8 => "<< $w /FT /Tx /Ff 16777216 /T (code) /MaxLen 6 /Rect [10 10 130 30] >>",
]));
$cf = field($comb, 'code');
$cf->setFlags(readOnly: true);
$saved = $comb->toString();
echo 'comb preserved: ', str_contains(pdf_with_plain_streams($saved), '/Ff 16777217') ? 'yes' : 'no', "\n";
$cf2 = field(Pdfium\Document::fromString($saved), 'code');
echo 'comb ro: ', var_export($cf2->flags()->readOnly, true), "\n";

$doc = Pdfium\Document::fromString(standard_form());
$ro = field($doc, 'rocheck');
echo outcome(fn() => $ro->setChecked(true)), "\n";
$ro->setFlags(readOnly: false);
$ro->setChecked(true);
var_dump($ro->isChecked());
$ro->setFlags(readOnly: true);
echo outcome(fn() => $ro->setChecked(false)), "\n";

$by = fields($doc);
echo outcome(fn() => $by['agree']->setFlags(multiline: true)), "\n";
echo outcome(fn() => $by['agree']->setFlags(password: false)), "\n";
echo outcome(fn() => $by['langs']->setFlags(editable: true)), "\n";
echo outcome(fn() => $by['country']->setFlags(multiSelect: true)), "\n";
echo 'agree ro before: ', var_export($by['agree']->flags()->readOnly, true), "\n";
echo outcome(fn() => $by['agree']->setFlags(readOnly: true, multiline: true)), "\n";
echo 'agree ro after: ', var_export($by['agree']->flags()->readOnly, true), "\n";

$page = $doc->page(0);
$name = field($page, 'name');
$name->setFlags();
echo 'noop: ', $show($name->flags()), "\n";
$page->flatten();
echo outcome(fn() => $name->setFlags()), "\n";

$orphanDoc = Pdfium\Document::fromString(form_pdf([], [
    8 => "<< $w /T (orphan) /Rect [10 10 80 30] >>",
]));
$orphan = $orphanDoc->page(0)->formFields()[0];
echo outcome(fn() => $orphan->setFlags(readOnly: true)), "\n";
?>
--EXPECT--
bool(true)
string(5) "Alice"
before: ["required","noExport","multiline","password"] ["editable"] []
after: ["required","noExport","multiline","password"] ["editable"] []
toggled: ["noExport","password"] [] ["multiSelect"]
combo: ComboBox ro=true
radio0: RadioButton ro=true
radio1: RadioButton ro=true
comb preserved: yes
comb ro: true
Pdfium\PdfiumException: PDFium did not change the field; it is read-only
bool(true)
Pdfium\PdfiumException: PDFium did not change the field; it is read-only
Pdfium\PdfiumException: Cannot set the multiline flag of a Checkbox field
Pdfium\PdfiumException: Cannot set the password flag of a Checkbox field
Pdfium\PdfiumException: Cannot set the editable flag of a ListBox field
Pdfium\PdfiumException: Cannot set the multiSelect flag of a ComboBox field
agree ro before: false
Pdfium\PdfiumException: Cannot set the multiline flag of a Checkbox field
agree ro after: false
noop: []
Pdfium\PdfiumException: The form field is gone: its widget was removed or its page flattened
Pdfium\PdfiumException: Cannot set the form field's flags
