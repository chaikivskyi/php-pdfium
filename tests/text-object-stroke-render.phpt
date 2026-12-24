--TEST--
PDFium quirk: new text in a stroke mode renders without its outline until setStrokeWidth(), although strokeWidth() is 1.0 and the saved file shows it
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;
use Pdfium\Font;
use Pdfium\Matrix;
use Pdfium\TextObject;
use Pdfium\TextRenderMode;

foreach ([TextRenderMode::Stroke, TextRenderMode::FillStroke] as $mode) {
    foreach ([false, true] as $width) {
        $doc = Document::create();
        $page = $doc->addPage(300, 300);
        $text = TextObject::create($doc, Font::standard($doc, 'Helvetica'), 24.0);
        $text->setText('ABC');
        $text->setRenderMode($mode);
        echo $mode->name, $width ? ' with' : ' without', ' setStrokeWidth(): ', json_encode($text->strokeWidth(), JSON_PRESERVE_ZERO_FRACTION);
        if ($width) {
            $text->setStrokeWidth(1.0);
        }
        $text->setMatrix(new Matrix(1, 0, 0, 1, 20, 100));
        $page->insertObject($text);
        $live = $page->render(72)->pixels();
        $saved = Document::fromString($doc->toString())->page(0)->render(72)->pixels();
        echo $live === $saved ? ', live as saved' : ', live differs', trim($saved, "\xff") === '' ? ', saved blank' : '', "\n";
    }
}
?>
--EXPECT--
Stroke without setStrokeWidth(): 1.0, live differs
Stroke with setStrokeWidth(): 1.0, live as saved
FillStroke without setStrokeWidth(): 1.0, live differs
FillStroke with setStrokeWidth(): 1.0, live as saved
