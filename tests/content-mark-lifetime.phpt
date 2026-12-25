--TEST--
A ContentMark outlives its PageObject, Page and Document, works when the object is removed, and throws PdfiumException after page delete, clip, transform or flatten
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';

use Pdfium\ContentMark;
use Pdfium\Document;
use Pdfium\Rect;

function show(ContentMark $m): void
{
    echo $m->name(), ' ', json_encode($m->params()), ' ', $m->blobParam('S'), "\n";
}

function marked_pdf(): string
{
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R 7 0 R] /Count 2 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Resources << >> /Contents 4 0 R /Annots [5 0 R] >>',
        stream_obj('/Span << /MCID 1 /S (Hi) >> BDC 0 0 5 5 re f EMC'),
        '<< /Type /Annot /Subtype /Square /Rect [10 60 40 90] /F 4 /AP << /N 6 0 R >> >>',
        form_xobject('0 g 0 0 30 30 re f', 30, 30),
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Resources << >> >>',
    ]);
}

$doc = Document::fromString(marked_pdf());
$page = $doc->page(0);
$object = $page->object(0);
$mark = $object->marks()[0];
check_all_methods_covered(ContentMark::class, mark_calls($mark));
unset($object, $page, $doc);
gc_collect_cycles();
show($mark);

$object = Document::fromString(marked_pdf())->page(0)->object(0);
$mark = $object->marks()[0];
$object->remove();
unset($object);
show($mark);

$breaks = [
    'deleted' => fn(Document $doc) => $doc->deletePage(0),
    'clipped' => fn(Document $doc, Pdfium\Page $page) => $page->clip(new Rect(0, 0, 50, 50)),
    'transformed' => fn(Document $doc, Pdfium\Page $page) => $page->transform(new Pdfium\Matrix(0.5, 0, 0, 0.5, 0, 0)),
    'flattened' => fn(Document $doc, Pdfium\Page $page) => $page->flatten(),
];
foreach ($breaks as $label => $break) {
    $doc = Document::fromString(marked_pdf());
    $page = $doc->page(0);
    $mark = $page->object(0)->marks()[0];
    $break($doc, $page);
    assert_all_throw($label, mark_calls($mark));
}

echo "-- removeMark rejects a mark whose owner is gone\n";
$twoPages = fn() => Document::fromString(build_pdf([
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R 5 0 R] /Count 2 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Resources << >> /Contents 4 0 R /Annots [6 0 R] >>',
    stream_obj('/Span << /MCID 1 >> BDC 0 0 5 5 re f EMC'),
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Resources << >> /Contents 4 0 R >>',
    '<< /Type /Annot /Subtype /Square /Rect [10 60 40 90] /F 4 /AP << /N 7 0 R >> >>',
    form_xobject('0 g 0 0 30 30 re f', 30, 30),
]));
foreach ([
    'deleted' => fn(Document $doc, Pdfium\Page $p0) => $doc->deletePage(0),
    'clipped' => fn(Document $doc, Pdfium\Page $p0) => $p0->clip(new Rect(0, 0, 50, 50)),
    'transformed' => fn(Document $doc, Pdfium\Page $p0) => $p0->transform(new Pdfium\Matrix(0.5, 0, 0, 0.5, 0, 0)),
    'flattened' => fn(Document $doc, Pdfium\Page $p0) => $p0->flatten(),
] as $label => $break) {
    foreach ([true, false] as $share) {
        $doc = $twoPages();
        $p0 = $doc->page(0);
        $o0 = $p0->object(0);
        $o1 = $doc->page(1)->object(0);
        $mark = $o0->addMark('Shared');
        if ($share) {
            $o1->addExistingMark($mark);
        }
        $break($doc, $p0);
        echo_outcome(fn() => $o1->removeMark($mark));
    }
}
$doc = $twoPages();
$p0 = $doc->page(0);
$a = $p0->addAnnotation('Stamp', new Rect(0, 0, 50, 50));
$a->appendObject(square(5, 5, new Pdfium\Color(255, 0, 0)));
$ao = $a->object(0);
$am = $ao->addMark('Annot');
$o1 = $doc->page(1)->object(0);
$o1->addExistingMark($am);
$p0->removeAnnotation($a->index());
echo_outcome(fn() => $o1->removeMark($am));
?>
--EXPECT--
ContentMark not called: []
Span {"MCID":1,"S":"Hi"} Hi
Span {"MCID":1,"S":"Hi"} Hi
deleted: The page was deleted from its document
clipped: The content mark is gone: its page was clipped; list the objects again
transformed: The content mark is gone: its page was transformed; list the objects again
flattened: The content mark is gone: its page was flattened; list the objects again
-- removeMark rejects a mark whose owner is gone
Pdfium\PdfiumException: The page was deleted from its document
Pdfium\PdfiumException: The page was deleted from its document
Pdfium\PdfiumException: The content mark is gone: its page was clipped; list the objects again
Pdfium\PdfiumException: The content mark is gone: its page was clipped; list the objects again
Pdfium\PdfiumException: The content mark is gone: its page was transformed; list the objects again
Pdfium\PdfiumException: The content mark is gone: its page was transformed; list the objects again
Pdfium\PdfiumException: The content mark is gone: its page was flattened; list the objects again
Pdfium\PdfiumException: The content mark is gone: its page was flattened; list the objects again
Pdfium\PdfiumException: The annotation was removed from its page
