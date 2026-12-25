--TEST--
TextObject::text() follows an /ActualText changed through a shared mark, also from another page or a removed object
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\Document;

const TEXT = 'BT /F1 12 Tf 10 10 Td (Hi) Tj ET ';

function lists_doc(): Document
{
    $page = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 99 99] /Contents 5 0 R /Resources << /Font << /F1 6 0 R >> /Properties << /MC0 7 0 R >> >> >>';
    return Document::fromString(build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
        $page,
        $page,
        stream_obj('/P /MC0 BDC ' . TEXT . 'EMC'),
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        '<< /ActualText (old) >>',
    ]));
}

$edits = [
    'setParam' => fn($m) => $m->setParam('ActualText', 'new'),
    'setBlobParam' => fn($m) => $m->setBlobParam('ActualText', 'raw'),
    'removeParam' => fn($m) => $m->removeParam('ActualText'),
];
foreach ($edits as $name => $edit) {
    $doc = lists_doc();
    $mark = $doc->page(0)->object(0)->marks()[0];
    $page = $doc->page(1);
    $text = $page->object(0);
    echo "$name, another page: ", $text->text();
    $edit($mark);
    echo ' ', $text->text(), ' ', $page->text(), "\n";

    $doc = Document::fromString(objects_pdf('/Span << /ActualText (old) >> BDC 0 0 5 5 re f ' . TEXT . 'EMC'));
    $page = $doc->page(0);
    [$path, $text] = $page->objects();
    $page->removeObject(0);
    echo "$name, a removed object: ", $text->text();
    $edit($path->marks()[0]);
    echo ' ', $text->text(), ' ', $page->text(), "\n";
}

$page = Document::fromString(objects_pdf('/Span << /ActualText (old) >> BDC 0 0 5 5 re f ' . TEXT . 'EMC'))->page(0);
[$path, $text] = $page->objects();
$page->removeObject(0);
echo 'removeMark, a removed object: ', $text->text();
$path->removeMark($path->marks()[0]);
echo ' ', $text->text(), ' ', $page->text(), "\n";
?>
--EXPECT--
setParam, another page: old new new
setParam, a removed object: old new new
setBlobParam, another page: old raw raw
setBlobParam, a removed object: old raw raw
removeParam, another page: old Hi Hi
removeParam, a removed object: old Hi Hi
removeMark, a removed object: old Hi Hi
