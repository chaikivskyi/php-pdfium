--TEST--
save() and toString() with $subsetFonts shrink TTF fonts loaded by Page::drawText() and keep all text, on repeated, incremental, versioned, encrypted and font-less saves
--EXTENSIONS--
pdfium
--ENV--
ZEND_DONT_UNLOAD_MODULES=1
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;

function stamp_text(Document $doc, int $page, string $string, float $y): void
{
    $doc->page($page)->drawText($string, x: 20, y: $y, size: 20, fontFile: __DIR__ . '/fixtures/fonts/PdfiumTestText.ttf');
}

function texts(string $pdf): string
{
    $out = [];
    foreach (Document::fromString($pdf)->pages() as $page) {
        $out[] = trim($page->text());
    }
    return json_encode($out, JSON_UNESCAPED_UNICODE);
}

$doc = Document::create();
$doc->addPage(300, 300);
stamp_text($doc, 0, 'Привіт', 200);
$full = $doc->toString();
$subset = $doc->toString(subsetFonts: true);
var_dump(strlen($full) > 15000, strlen($subset) < 5000);
echo texts($full), ' ', texts($subset), "\n";

echo "-- repeated\n";
echo texts($doc->toString(subsetFonts: true)), "\n";
stamp_text($doc, 0, 'світ', 100);
echo texts($doc->toString(subsetFonts: true)), "\n";
echo texts($doc->toString()), "\n";

echo "-- incremental\n";
$base = lines_pdf('Hello');
$doc = Document::fromString($base);
stamp_text($doc, 0, 'світ', 100);
$out = $doc->toString(incremental: true, subsetFonts: true);
var_dump(str_starts_with($out, $base), strlen($out) < strlen($doc->toString(incremental: true)));
echo texts($out), "\n";

echo "-- stamped again after reopening\n";
foreach ([false, true] as $first) {
    foreach ([false, true] as $second) {
        $doc = Document::create();
        $doc->addPage(300, 300);
        $doc->addPage(300, 300);
        stamp_text($doc, 0, 'Привіт', 200);
        $doc = Document::fromString($doc->toString(subsetFonts: $first));
        stamp_text($doc, 0, 'світ', 100);
        stamp_text($doc, 1, 'Again', 100);
        echo texts($doc->toString(subsetFonts: $second)), "\n";
    }
}

echo "-- other options\n";
$doc = Document::create();
$doc->addPage(300, 300);
stamp_text($doc, 0, 'Привіт', 200);
$out = $doc->toString(version: 17, subsetFonts: true);
echo substr($out, 0, 8), ' ', texts($out), "\n";
$path = tempnam(sys_get_temp_dir(), 'pdfium');
$doc->save($path, subsetFonts: true);
echo filesize($path) < 5000 ? 'small ' : 'large ', texts(file_get_contents($path)), "\n";
unlink($path);

echo "-- no new fonts, encrypted\n";
echo texts(Document::fromString($base)->toString(subsetFonts: true)), "\n";
$locked = Document::fromFile(__DIR__ . '/fixtures/encrypted-user.pdf', password: 'user');
$want = $locked->page(0)->text();
var_dump(Document::fromString($locked->toString(subsetFonts: true), password: 'user')->page(0)->text() === $want);
var_dump(Document::fromString($locked->toString(removeSecurity: true, subsetFonts: true))->page(0)->text() === $want);
stamp_text($locked, 0, 'Привіт', 20);
$out = Document::fromString($locked->toString(subsetFonts: true), password: 'user')->page(0)->text();
var_dump(str_contains($out, 'Привіт'));

echo "-- copied pages\n";
$source = Document::create();
$source->addPage(300, 300);
stamp_text($source, 0, 'Привіт', 200);
foreach (['extractPages' => $source->extractPages([0]), 'merge' => Document::merge([$source, $source])] as $name => $copy) {
    $out = $copy->toString(subsetFonts: true);
    echo $name, strlen($out) < strlen($copy->toString()) ? ' smaller ' : ' not smaller ', texts($out), "\n";
}
?>
--EXPECT--
bool(true)
bool(true)
["Привіт"] ["Привіт"]
-- repeated
["Привіт"]
["Привіт\r\nсвіт"]
["Привіт\r\nсвіт"]
-- incremental
bool(true)
bool(true)
["Hello\r\nсвіт"]
-- stamped again after reopening
["Привіт\r\nсвіт","Again"]
["Привіт\r\nсвіт","Again"]
["Привіт\r\nсвіт","Again"]
["Привіт\r\nсвіт","Again"]
-- other options
%PDF-1.7 ["Привіт"]
small ["Привіт"]
-- no new fonts, encrypted
["Hello"]
bool(true)
bool(true)
bool(true)
-- copied pages
extractPages smaller ["Привіт"]
merge smaller ["Привіт","Привіт"]
