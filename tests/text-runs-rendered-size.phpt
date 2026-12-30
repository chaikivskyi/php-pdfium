--TEST--
TextRun::$renderedSize gives the font size as drawn, whatever mix of font size and scaling sets it
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

$sizes = function (string $label, string $pdf): void {
    echo "$label: ", json_encode(array_map(fn($run) => [$run->text, $run->fontSize, $run->renderedSize], runs_of($pdf))), "\n";
};
$text = fn(string $content) => page_pdf(612, 792, "BT $content ET");
$sizes('plain', $text('/F1 12 Tf 72 700 Td (Hi) Tj'));
$sizes('heading', $text('/F1 1 Tf 24 0 0 24 72 700 Tm (Head) Tj 10 0 0 10 72 660 Tm (Body) Tj'));
$sizes('page_scale', page_pdf(612, 792, 'q 0.24 0 0 0.24 0 0 cm BT /F1 50 Tf 300 2900 Td (Hi) Tj ET Q'));
$sizes('rotated', $text('/F1 1 Tf 8.4852814 8.4852814 -8.4852814 8.4852814 200 200 Tm (Hi) Tj'));
$sizes('mirrored', $text('/F1 -12 Tf -1 0 0 -1 72 700 Tm (Hi) Tj'));
$sizes('condensed', $text('/F1 12 Tf 50 Tz 72 700 Td (Hi) Tj'));
$sizes('skewed', $text('/F1 12 Tf 1 0 0.25 1 72 700 Tm (Hi) Tj'));
$sizes('flat', $text('/F1 12 Tf 1 0 0 0 72 700 Tm (H) Tj'));
$sizes('vertical', vertical_pdf('BT /FV 1 Tf 12 0 0 12 300 700 Tm <000100020001> Tj ET', bfchars('<0001> <65E5>', '<0002> <0069>')));
?>
--EXPECT--
plain: [["Hi",12,12]]
heading: [["Head",1,24],["Body",1,10]]
page_scale: [["Hi",50,12]]
rotated: [["Hi",1,12]]
mirrored: [["Hi",-12,12]]
condensed: [["Hi",12,12]]
skewed: [["Hi",12,12]]
flat: [["H",12,0]]
vertical: [["\u65e5i\u65e5",1,12]]
