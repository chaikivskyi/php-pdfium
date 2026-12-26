--TEST--
Broken forms (loops and 60 levels in the /Parent chain, no /FT, no /AcroForm or /Fields, odd /Annots entries, bad /Opt, /MaxLen and /Rect, comb, password and rich-text fields) neither crash nor hang any form method
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/form.inc';

function show(mixed $v): string
{
    return match (true) {
        $v instanceof UnitEnum => $v->name,
        $v instanceof Pdfium\FormFieldFlags => implode(',', array_keys(array_filter(get_object_vars($v)))),
        $v instanceof Pdfium\Rect => sprintf('%g,%g,%g,%g', $v->left, $v->bottom, $v->right, $v->top),
        $v instanceof Pdfium\Color => sprintf('%d,%d,%d,%d', $v->red, $v->green, $v->blue, $v->alpha),
        is_array($v) => '[' . implode('|', array_map(fn($o) => $o->label . ($o->selected ? '*' : ''), $v)) . ']',
        default => json_encode($v),
    };
}

function exercise(string $name, string $pdf, ?string $fill = null): void
{
    echo "$name\n";
    $doc = Pdfium\Document::fromString($pdf);
    echo '  formType: ', outcome(fn() => $doc->formType(), 'show'), "\n";
    $page = $doc->page(0);
    $fields = $page->formFields();
    echo '  fields: ', count($fields), "\n";
    echo '  formFieldAt: ', outcome(fn() => $page->formFieldAt(200, 710)?->name(), 'show'), "\n";
    foreach ($fields as $i => $f) {
        echo "  [$i]\n";
        foreach (['name', 'alternateName', 'type', 'value', 'exportValue', 'isChecked', 'options', 'flags', 'fontSize', 'fontColor', 'rect', 'controlIndex', 'controlCount'] as $m) {
            echo "    $m: ", outcome(fn() => $f->$m(), 'show'), "\n";
        }
        echo '    script: ', outcome(fn() => $f->script(Pdfium\FieldEvent::Keystroke), 'show'), "\n";
        echo '    setValue: ', outcome(fn() => $f->setValue($fill ?? 'x') ?? 'ok', 'show'), "\n";
        if ($fill !== null) {
            echo '    value after: ', outcome(fn() => $f->value(), 'show'), "\n";
        }
        echo '    setChecked: ', outcome(fn() => $f->setChecked() ?? 'ok', 'show'), "\n";
        echo '    select: ', outcome(fn() => $f->select(0) ?? 'ok', 'show'), "\n";
        echo '    setFlags: ', outcome(fn() => $f->setFlags(noExport: true) ?? 'ok', 'show'), "\n";
    }
    echo '  flatten: ', outcome(fn() => $page->flatten(), 'show'), "\n";
    echo '  after: ', outcome(fn() => count($page->formFields()), 'show'), "\n";
    echo '  saved: ', outcome(fn() => count(Pdfium\Document::fromString($doc->toString())->page(0)->formFields()), 'show'), "\n";
}

$w = '/Type /Annot /Subtype /Widget /P 3 0 R /F 4';
$r = '/Rect [100 700 300 720]';
$text = fn(string $more = '', string $name = 'a') => "<< $w /FT /Tx /T ($name) $r $more >>";

exercise('parent loop', form_pdf([
    8 => "<< $w /Parent 9 0 R /FT /Tx /T (a) $r >>",
    9 => '<< /T (b) /Parent 8 0 R /Kids [8 0 R] >>',
]));

$deep = [8 => "<< $w /Parent 9 0 R $r >>"];
for ($i = 9; $i < 68; $i++) {
    $deep[$i] = '<< /T (p' . $i . ') /Parent ' . ($i + 1) . ' 0 R /Kids [' . ($i - 1) . ' 0 R] >>';
}
$deep[68] = '<< /T (top) /FT /Tx /Kids [67 0 R] >>';
exercise('parent chain of 60', form_pdf($deep, [4 => '<< /Fields [68 0 R] /DA (/Helv 12 Tf 0 g) >>']));

exercise('no FT', form_pdf([8 => "<< $w /T (a) $r >>"]));

exercise('widget outside /Fields', form_pdf([8 => $text()], [4 => '<< /Fields [] /DA (/Helv 12 Tf 0 g) >>']));
exercise('no /Fields', form_pdf([8 => $text()], [4 => '<< /DA (/Helv 12 Tf 0 g) >>']));
exercise('no /AcroForm', form_pdf([8 => $text()], [1 => '<< /Type /Catalog /Pages 2 0 R >>']));

exercise('odd /Annots', form_pdf([8 => $text(name: 'first'), 9 => $text(name: 'second')], [
    3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Annots [8 0 R 42 null 99 0 R 9 0 R] >>',
    4 => '<< /Fields [8 0 R 9 0 R] /DA (/Helv 12 Tf 0 g) >>',
]));

$choice = fn(string $ff, string $opt) => "<< $w /FT /Ch /Ff $ff /T (c) /Opt $opt $r >>";
exercise('/Opt with a number', form_pdf([8 => $choice('131072', '[5 (ok) 7]')]));
exercise('/Opt nested wrongly', form_pdf([8 => $choice('2097152', '[[(a)] [(a) (b) (c)] [] (ok)]')]));
exercise('/Opt not an array', form_pdf([8 => $choice('131072', '(x)')]));
exercise('/MaxLen 0', form_pdf([8 => $text('/MaxLen 0 /V (abc)')]), 'abcdefgh');
exercise('/MaxLen -1', form_pdf([8 => $text('/MaxLen -1 /V (abc)')]), 'abcdefgh');
exercise('/Rect of three numbers', form_pdf([8 => "<< $w /FT /Tx /T (a) /Rect [100 700 300] >>"]));
exercise('comb', form_pdf([8 => $text('/Ff 16777216 /MaxLen 4 /V (ab)')]), 'abcdefgh');
exercise('password', form_pdf([8 => $text('/Ff 8192 /V (secret)')]), 'abcdefgh');
exercise('rich text', form_pdf([8 => $text('/Ff 33554432 /V (plain) /RV (<body><p>rich</p></body>)')]));
?>
--EXPECT--
parent loop
  formType: AcroForm
  fields: 1
  formFieldAt: "b.a"
  [0]
    name: "b.a"
    alternateName: null
    type: Text
    value: ""
    exportValue: null
    isChecked: false
    options: []
    flags: 
    fontSize: 12
    fontColor: 0,0,0,255
    rect: 100,700,300,720
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: "ok"
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a Text field
    select: Pdfium\PdfiumException: Cannot select an option of a Text field
    setFlags: "ok"
  flatten: true
  after: 0
  saved: 0
parent chain of 60
  formType: AcroForm
  fields: 1
  formFieldAt: null
  [0]
    name: ""
    alternateName: null
    type: Unknown
    value: ""
    exportValue: null
    isChecked: false
    options: []
    flags: 
    fontSize: null
    fontColor: null
    rect: 100,700,300,720
    controlIndex: Pdfium\PdfiumException: Cannot read the field's place in its group
    controlCount: Pdfium\PdfiumException: Cannot read the field's place in its group
    script: null
    setValue: Pdfium\PdfiumException: Cannot set the text of an Unknown field
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck an Unknown field
    select: Pdfium\PdfiumException: Cannot select an option of an Unknown field
    setFlags: Pdfium\PdfiumException: Cannot set the form field's flags
  flatten: true
  after: 0
  saved: 0
no FT
  formType: AcroForm
  fields: 1
  formFieldAt: null
  [0]
    name: ""
    alternateName: null
    type: Unknown
    value: ""
    exportValue: null
    isChecked: false
    options: []
    flags: 
    fontSize: null
    fontColor: null
    rect: 100,700,300,720
    controlIndex: Pdfium\PdfiumException: Cannot read the field's place in its group
    controlCount: Pdfium\PdfiumException: Cannot read the field's place in its group
    script: null
    setValue: Pdfium\PdfiumException: Cannot set the text of an Unknown field
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck an Unknown field
    select: Pdfium\PdfiumException: Cannot select an option of an Unknown field
    setFlags: Pdfium\PdfiumException: Cannot set the form field's flags
  flatten: true
  after: 0
  saved: 0
widget outside /Fields
  formType: AcroForm
  fields: 1
  formFieldAt: "a"
  [0]
    name: "a"
    alternateName: null
    type: Text
    value: ""
    exportValue: null
    isChecked: false
    options: []
    flags: 
    fontSize: 12
    fontColor: 0,0,0,255
    rect: 100,700,300,720
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: "ok"
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a Text field
    select: Pdfium\PdfiumException: Cannot select an option of a Text field
    setFlags: "ok"
  flatten: true
  after: 0
  saved: 0
no /Fields
  formType: AcroForm
  fields: 1
  formFieldAt: "a"
  [0]
    name: "a"
    alternateName: null
    type: Text
    value: ""
    exportValue: null
    isChecked: false
    options: []
    flags: 
    fontSize: 12
    fontColor: 0,0,0,255
    rect: 100,700,300,720
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: "ok"
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a Text field
    select: Pdfium\PdfiumException: Cannot select an option of a Text field
    setFlags: "ok"
  flatten: true
  after: 0
  saved: 0
no /AcroForm
  formType: None
  fields: 1
  formFieldAt: "a"
  [0]
    name: "a"
    alternateName: null
    type: Text
    value: ""
    exportValue: null
    isChecked: false
    options: []
    flags: 
    fontSize: 0
    fontColor: null
    rect: 100,700,300,720
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: "ok"
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a Text field
    select: Pdfium\PdfiumException: Cannot select an option of a Text field
    setFlags: "ok"
  flatten: true
  after: 0
  saved: 0
odd /Annots
  formType: AcroForm
  fields: 2
  formFieldAt: "second"
  [0]
    name: "first"
    alternateName: null
    type: Text
    value: ""
    exportValue: null
    isChecked: false
    options: []
    flags: 
    fontSize: 12
    fontColor: 0,0,0,255
    rect: 100,700,300,720
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: "ok"
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a Text field
    select: Pdfium\PdfiumException: Cannot select an option of a Text field
    setFlags: "ok"
  [1]
    name: "second"
    alternateName: null
    type: Text
    value: ""
    exportValue: null
    isChecked: false
    options: []
    flags: 
    fontSize: 12
    fontColor: 0,0,0,255
    rect: 100,700,300,720
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: "ok"
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a Text field
    select: Pdfium\PdfiumException: Cannot select an option of a Text field
    setFlags: "ok"
  flatten: true
  after: 0
  saved: 0
/Opt with a number
  formType: AcroForm
  fields: 1
  formFieldAt: "c"
  [0]
    name: "c"
    alternateName: null
    type: ComboBox
    value: ""
    exportValue: null
    isChecked: false
    options: [|ok|]
    flags: 
    fontSize: 12
    fontColor: 0,0,0,255
    rect: 100,700,300,720
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: Pdfium\PdfiumException: Cannot set the text of a ComboBox field that is not editable
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a ComboBox field
    select: "ok"
    setFlags: "ok"
  flatten: true
  after: 0
  saved: 0
/Opt nested wrongly
  formType: AcroForm
  fields: 1
  formFieldAt: "c"
  [0]
    name: "c"
    alternateName: null
    type: ListBox
    value: ""
    exportValue: null
    isChecked: false
    options: [|b||ok]
    flags: multiSelect
    fontSize: 12
    fontColor: 0,0,0,255
    rect: 100,700,300,720
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: Pdfium\PdfiumException: Cannot set the text of a ListBox field
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a ListBox field
    select: "ok"
    setFlags: "ok"
  flatten: true
  after: 0
  saved: 0
/Opt not an array
  formType: AcroForm
  fields: 1
  formFieldAt: "c"
  [0]
    name: "c"
    alternateName: null
    type: ComboBox
    value: ""
    exportValue: null
    isChecked: false
    options: []
    flags: 
    fontSize: 12
    fontColor: 0,0,0,255
    rect: 100,700,300,720
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: Pdfium\PdfiumException: Cannot set the text of a ComboBox field that is not editable
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a ComboBox field
    select: ValueError: Pdfium\FormField::select(): Argument #1 ($option) must be an option index, but the field has no options
    setFlags: "ok"
  flatten: true
  after: 0
  saved: 0
/MaxLen 0
  formType: AcroForm
  fields: 1
  formFieldAt: "a"
  [0]
    name: "a"
    alternateName: null
    type: Text
    value: "abc"
    exportValue: null
    isChecked: false
    options: []
    flags: 
    fontSize: 12
    fontColor: 0,0,0,255
    rect: 100,700,300,720
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: "ok"
    value after: "abcdefgh"
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a Text field
    select: Pdfium\PdfiumException: Cannot select an option of a Text field
    setFlags: "ok"
  flatten: true
  after: 0
  saved: 0
/MaxLen -1
  formType: AcroForm
  fields: 1
  formFieldAt: "a"
  [0]
    name: "a"
    alternateName: null
    type: Text
    value: "abc"
    exportValue: null
    isChecked: false
    options: []
    flags: 
    fontSize: 12
    fontColor: 0,0,0,255
    rect: 100,700,300,720
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: "ok"
    value after: "abcdefgh"
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a Text field
    select: Pdfium\PdfiumException: Cannot select an option of a Text field
    setFlags: "ok"
  flatten: true
  after: 0
  saved: 0
/Rect of three numbers
  formType: AcroForm
  fields: 1
  formFieldAt: null
  [0]
    name: "a"
    alternateName: null
    type: Text
    value: ""
    exportValue: null
    isChecked: false
    options: []
    flags: 
    fontSize: 12
    fontColor: 0,0,0,255
    rect: 0,0,0,0
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: "ok"
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a Text field
    select: Pdfium\PdfiumException: Cannot select an option of a Text field
    setFlags: "ok"
  flatten: true
  after: 0
  saved: 0
comb
  formType: AcroForm
  fields: 1
  formFieldAt: "a"
  [0]
    name: "a"
    alternateName: null
    type: Text
    value: "ab"
    exportValue: null
    isChecked: false
    options: []
    flags: 
    fontSize: 12
    fontColor: 0,0,0,255
    rect: 100,700,300,720
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: "ok"
    value after: "abcd"
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a Text field
    select: Pdfium\PdfiumException: Cannot select an option of a Text field
    setFlags: "ok"
  flatten: true
  after: 0
  saved: 0
password
  formType: AcroForm
  fields: 1
  formFieldAt: "a"
  [0]
    name: "a"
    alternateName: null
    type: Text
    value: "secret"
    exportValue: null
    isChecked: false
    options: []
    flags: password
    fontSize: 12
    fontColor: 0,0,0,255
    rect: 100,700,300,720
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: "ok"
    value after: "abcdefgh"
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a Text field
    select: Pdfium\PdfiumException: Cannot select an option of a Text field
    setFlags: "ok"
  flatten: true
  after: 0
  saved: 0
rich text
  formType: AcroForm
  fields: 1
  formFieldAt: "a"
  [0]
    name: "a"
    alternateName: null
    type: Text
    value: "plain"
    exportValue: null
    isChecked: false
    options: []
    flags: 
    fontSize: 12
    fontColor: 0,0,0,255
    rect: 100,700,300,720
    controlIndex: 0
    controlCount: 1
    script: null
    setValue: "ok"
    setChecked: Pdfium\PdfiumException: Cannot check or uncheck a Text field
    select: Pdfium\PdfiumException: Cannot select an option of a Text field
    setFlags: "ok"
  flatten: true
  after: 0
  saved: 0
