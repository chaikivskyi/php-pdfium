--TEST--
While another thread uses PDFium, the annotation methods wait for it and then work as they do alone
--EXTENSIONS--
pdfium
--SKIPIF--
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';
$apage = Pdfium\Document::fromString(annots_pdf(
    '<< /Type /Annot /Subtype /Text /Rect [10 10 30 30] /Popup 7 0 R /Contents (note) >>',
    '<< /Type /Annot /Subtype /Popup /Rect [40 10 90 30] /Parent 6 0 R >>',
    '<< /Type /Annot /Subtype /Link /Rect [10 40 30 60] /A << /S /URI /URI (https://example.com/) >> >>',
    '<< /Type /Annot /Subtype /FileAttachment /Rect [10 70 30 90] >>',
))->page(0);
[$note, , $link, $clip] = $apage->annotations();
$clip->setAttachment('held.txt', 'held');

check_while_rendering([
    'annotations()' => fn() => count($apage->annotations()) === 4,
    'addAnnotation() and remove()' => function () use ($apage): bool {
        $added = $apage->addAnnotation('Square', new Pdfium\Rect(0, 0, 5, 5));
        $listed = $added->index() === 4;
        $added->remove();
        return $listed && $apage->annotationCount() === 4;
    },
    'type()' => fn() => $note->type() === 'Text',
    'linkedAnnotation()' => fn() => $note->linkedAnnotation('Popup')->type() === 'Popup',
    'link()' => fn() => $link->link()->action->uri === 'https://example.com/',
    'setUri()' => function () use ($link): bool {
        $link->setUri('https://example.com/new');
        $set = $link->link()->action->uri === 'https://example.com/new';
        $link->setUri('https://example.com/');
        return $set;
    },
    'setAttachment() and attachment()' => function () use ($clip): bool {
        $clip->setAttachment('new.txt', 'n');
        $file = $clip->attachment();
        return $file->name() === 'new.txt' && $file->contents() === 'n';
    },
    'setFlags()' => function () use ($note): bool {
        $note->setFlags(Pdfium\Annotation::FLAG_HIDDEN);
        $set = $note->flags() === Pdfium\Annotation::FLAG_HIDDEN;
        $note->setFlags(0);
        return $set;
    },
    'releasing' => function () use ($apage): bool {
        $released = $apage->annotation(0);
        $releasedFile = $apage->annotation(3)->attachment();
        unset($released, $releasedFile);
        return true;
    },
]);
?>
--EXPECT--
rendered meanwhile: yes
annotations(): yes
addAnnotation() and remove(): yes
type(): yes
linkedAnnotation(): yes
link(): yes
setUri(): yes
setAttachment() and attachment(): yes
setFlags(): yes
releasing: yes
