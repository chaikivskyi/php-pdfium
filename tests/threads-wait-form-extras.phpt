--TEST--
While another thread uses PDFium, FormField::setFlags(), fontSize(), fontColor(), script(), Annotation::fontColor(), Annotation::setFontColor() and Document::xfaPackets() wait for it and then work as they do alone
--EXTENSIONS--
pdfium
--SKIPIF--
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';

$formDoc = Pdfium\Document::fromString(build_pdf([
    '<< /Type /Catalog /Pages 2 0 R /AcroForm << /Fields [4 0 R] /DR << /Font << /Helv 5 0 R >> >> >> >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Annots [4 0 R 6 0 R] >>',
    '<< /Type /Annot /Subtype /Widget /FT /Tx /T (name) /Rect [10 150 150 170] /DA (/Helv 12 Tf 0.5 0.25 1 rg) /AA << /K << /S /JavaScript /JS (k\\(\\)) >> >> >>',
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    '<< /Type /Annot /Subtype /FreeText /Rect [10 10 190 60] /Contents (Hi) /DA (/Helv 12 Tf 1 0 0 rg) >>',
]));
$page = $formDoc->page(0);
$field = $page->formFields()[0];
$freeText = $page->annotation(1);

$xfaDoc = Pdfium\Document::fromString(xfa_pdf('[(template) 4 0 R]', [stream_obj('<template/>')]));

check_while_rendering([
    'setFlags()' => function () use ($field): bool {
        $field->setFlags(readOnly: true);
        $set = $field->flags()->readOnly;
        $field->setFlags(readOnly: false);
        return $set && !$field->flags()->readOnly;
    },
    'fontSize()' => fn() => $field->fontSize() === 12.0,
    'FormField::fontColor()' => fn() => $field->fontColor()->red === 128,
    'script()' => fn() => $field->script(Pdfium\FieldEvent::Keystroke) === 'k()',
    'Annotation::fontColor() and setFontColor()' => function () use ($freeText): bool {
        $freeText->setFontColor(0, 0, 255);
        $set = $freeText->fontColor()->blue === 255;
        $freeText->setFontColor(255, 0, 0);
        return $set && $freeText->fontColor()->red === 255;
    },
    'xfaPackets()' => fn() => $xfaDoc->xfaPackets()[0]->name === 'template',
]);
?>
--EXPECT--
rendered meanwhile: yes
setFlags(): yes
fontSize(): yes
FormField::fontColor(): yes
script(): yes
Annotation::fontColor() and setFontColor(): yes
xfaPackets(): yes
