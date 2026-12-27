--TEST--
Page::fonts() lists each font object that text on the page uses, form XObjects included, in the order text first uses them
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

function load(string $pdf): Pdfium\Page
{
    return Pdfium\Document::fromString($pdf)->page(0);
}

function names(Pdfium\Page $page): string
{
    return json_encode(array_map(fn(Pdfium\Font $f) => $f->baseName, $page->fonts()));
}

function font(string $name): string
{
    return "<< /Type /Font /Subtype /Type1 /BaseFont /$name >>";
}

$doc = Pdfium\Document::fromString(page_pdf(612, 792, 'BT /F1 12 Tf 10 10 Td (A) Tj ET BT /F1 30 Tf 10 50 Td (B) Tj ET'));
$page = $doc->page(0);
$fonts = $page->fonts();
var_dump(count($fonts), $fonts[0]->baseName, $fonts[0]->embedded, $fonts[0]->weight, $fonts[0]->flags);
echo 'family: ', $fonts[0]->familyName !== '' ? 'named' : 'empty', "\n";

$page->drawText('A', 10, 100, fontFile: __DIR__ . '/fixtures/fonts/PdfiumTestText.ttf');
foreach ([$page, reopen($doc)->page(0)] as $p) {
    $f = $p->fonts()[1];
    echo names($p), ' embedded=', var_export($f->embedded, true), ' family=', $f->familyName, "\n";
}

echo 'no text: ', names(load(page_pdf(612, 792, '0 0 5 5 re f'))), "\n";
echo 'unused resource: ', names(load(page_pdf(612, 792, 'BT /F1 12 Tf (A) Tj ET', '/Font << /F1 5 0 R /F2 6 0 R >>', [font('Courier')]))), "\n";
echo 'invisible text: ', names(load(page_pdf(612, 792, 'BT /F1 12 Tf 3 Tr (A) Tj ET'))), "\n";

$form = objects_pdf('/Fm1 Do BT /F1 12 Tf (A) Tj ET', [
    'Fm1' => ['/Fm2 Do', '/XObject << /Fm2 7 0 R >>'],
    'Fm2' => ['BT /F2 12 Tf (B) Tj ET BT /F1 12 Tf (C) Tj ET', '/Font << /F1 5 0 R /F2 8 0 R >>'],
    'Courier' => font('Courier'),
]);
echo 'forms: ', names(load($form)), "\n";

$same = page_pdf(612, 792, 'BT /F1 12 Tf (A) Tj /F2 12 Tf (B) Tj ET', '/Font << /F1 5 0 R /F2 6 0 R >>', [font('Helvetica')]);
echo 'same name: ', names(load($same)), "\n";
echo 'subset: ', names(load(font_pdf('ABCDEF+Arial'))), "\n";

$noName = page_pdf(612, 792, 'BT /F2 12 Tf (A) Tj ET', '/Font << /F2 6 0 R >>', ['<< /Type /Font /Subtype /Type1 >>']);
var_dump(load($noName)->fonts()[0]->baseName);

$type3 = page_pdf(612, 792, 'BT /F2 12 Tf (a) Tj ET', '/Font << /F2 6 0 R >>', [
    '<< /Type /Font /Subtype /Type3 /FontBBox [0 0 10 10] /FontMatrix [0.1 0 0 0.1 0 0] /CharProcs << /a 7 0 R >> '
        . '/Encoding << /Differences [97 /a] >> /FirstChar 97 /LastChar 97 /Widths [10] >>',
    stream_obj('10 0 d0 0 0 5 5 re f'),
]);
$f = load($type3)->fonts()[0];
var_dump($f->embedded, $f->baseName, $f->familyName, $f->weight, $f->flags);

$flagged = page_pdf(612, 792, 'BT /F2 12 Tf (A) Tj ET', '/Font << /F2 6 0 R >>', [
    '<< /Type /Font /Subtype /TrueType /BaseFont /Demo /FontDescriptor 7 0 R >>',
    '<< /Type /FontDescriptor /FontName /Demo /Flags 262178 /StemV 200 /FontBBox [0 0 1000 1000] >>',
]);
$f = load($flagged)->fonts()[0];
var_dump($f->flags, $f->weight);

$copy = clone $fonts[0];
var_dump($copy == $fonts[0], unserialize(serialize($copy)) == $copy);

$flatDoc = Pdfium\Document::fromString(page_pdf(100, 100, 'BT /F1 12 Tf (A) Tj ET'));
$p1 = $flatDoc->page(0);
$p1->addAnnotation('Text', new Pdfium\Rect(0, 0, 10, 10));
$p1->drawRect(new Pdfium\Rect(0, 0, 10, 10), new Pdfium\Color(0, 0, 0));
$p2 = $flatDoc->page(0);
var_dump($p2->flatten());
try {
    $p1->fonts();
    echo "no error\n";
} catch (Pdfium\PdfiumException $e) {
    echo $e->getMessage(), "\n";
}
?>
--EXPECT--
int(1)
string(9) "Helvetica"
bool(false)
int(0)
int(32)
family: named
["Helvetica","PdfiumTestText"] embedded=true family=PdfiumTestText
["Helvetica","PdfiumTestText"] embedded=true family=PdfiumTestText
no text: []
unused resource: ["Helvetica"]
invisible text: ["Helvetica"]
forms: ["Courier","Helvetica"]
same name: ["Helvetica","Helvetica"]
subset: ["ABCDEF+Arial"]
string(0) ""
bool(true)
string(0) ""
string(0) ""
int(0)
int(0)
int(262178)
int(940)
bool(true)
bool(true)
bool(true)
Page 0 was flattened through another Page: call Document::page() again
