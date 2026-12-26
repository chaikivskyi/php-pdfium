--TEST--
While another thread is inside PDFium, FormField::setFlags(), fontSize(), fontColor(), script(), Annotation::fontColor(), Annotation::setFontColor() and Document::xfaPackets() throw BusyException and change nothing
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

$ops = [
    'setFlags()' => [
        function () use ($field) {
            $field->setFlags(readOnly: true);
            with_retry(fn() => $field->setFlags(readOnly: false));
        },
        fn() => with_retry(fn() => $field->flags()->readOnly) === false,
    ],
    'fontSize()' => [
        fn() => $field->fontSize(),
        fn() => with_retry(fn() => $field->fontSize()) === 12.0,
    ],
    'FormField::fontColor()' => [
        fn() => $field->fontColor(),
        fn() => with_retry(fn() => $field->fontColor()->red) === 128,
    ],
    'script()' => [
        fn() => $field->script(Pdfium\FieldEvent::Keystroke),
        fn() => with_retry(fn() => $field->script(Pdfium\FieldEvent::Keystroke)) === 'k()',
    ],
    'Annotation::fontColor()' => [
        fn() => $freeText->fontColor(),
        fn() => with_retry(fn() => $freeText->fontColor()->red) === 255,
    ],
    'Annotation::setFontColor()' => [
        function () use ($freeText) {
            $freeText->setFontColor(0, 0, 255);
            with_retry(fn() => $freeText->setFontColor(255, 0, 0));
        },
        fn() => with_retry(fn() => $freeText->fontColor()->red) === 255,
    ],
    'xfaPackets()' => [
        fn() => $xfaDoc->xfaPackets(),
        fn() => with_retry(fn() => $xfaDoc->xfaPackets()[0]->name) === 'template',
    ],
];

$seenBusy = [];
$renderer = renderer_start();
$end = microtime(true) + 10;
while (count($seenBusy) < count($ops) && microtime(true) < $end) {
    foreach ($ops as $name => [$try, $unchanged]) {
        if (isset($seenBusy[$name])) {
            continue;
        }
        usleep(random_int(0, 5000));
        try {
            $try();
        } catch (Pdfium\BusyException $e) {
            $seenBusy[$name] = $unchanged();
        }
    }
}
renderer_stop($renderer);

foreach ($ops as $name => $unused) {
    echo $name, ': ', ($seenBusy[$name] ?? false) ? 'yes' : 'no', "\n";
}
?>
--EXPECT--
setFlags(): yes
fontSize(): yes
FormField::fontColor(): yes
script(): yes
Annotation::fontColor(): yes
Annotation::setFontColor(): yes
xfaPackets(): yes
