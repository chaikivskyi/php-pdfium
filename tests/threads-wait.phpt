--TEST--
While another thread uses PDFium, a method that needs it waits and then works as it does alone: document and page queries, edits, attachments, forms, signatures, lazy documents, saving, rendering and releasing objects
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (!Pdfium\PNG_SUPPORT) die('skip needs PNG support'); ?>
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';
require __DIR__ . '/form.inc';
$target = sys_get_temp_dir() . '/pdfium-threads-wait-' . getmypid() . '.pdf';
$fixture = __DIR__ . '/fixtures/text-3pages.pdf';

$doc = Pdfium\Document::fromFile($fixture);
$page = $doc->page(1);
$bitmap = $page->render(72);
$lazy = Pdfium\Document::fromFile($fixture, lazy: true);
$signed = Pdfium\Document::fromString(sig_pdf(sig_field('<< /Contents <01> >>')));
$formDoc = Pdfium\Document::fromString(standard_form());
$formPage = $formDoc->page(0);
$fields = fields($formPage);
$order = static fn (Pdfium\Document $doc): string => implode('|', array_map(
    static fn (int $i): string => trim($doc->page($i)->text()), range(0, $doc->pageCount() - 1)));
$edited = static function (callable $edit) use ($fixture, $order): string {
    $doc = Pdfium\Document::fromFile($fixture);
    $page = $doc->page(2);
    $edit($doc, $page);
    return $order($doc) . '|' . $page->rotation() . '|' . serialize($page->cropBox());
};

check_while_rendering([
    'document queries' => fn() => serialize([$doc->pageCount(), $doc->pageLabel(0), $doc->pageSize(0),
        $doc->effectivePermissions(), $doc->version(), $doc->hasValidCrossReferenceTable(), $doc->trailerEnds(),
        $doc->isLinearized(), $doc->javaScripts(), $doc->isTagged()]),
    'page queries' => fn() => serialize([$page->boundingBox(), $page->text()]),
    'render' => fn() => md5($page->render(72)->toPng()),
    'bitmap' => fn() => md5($bitmap->toPng()),
    'lazy' => fn() => $lazy->pageCount() . $lazy->page(2)->text(),
    'signatures' => fn() => $signed->signatureCount() . $signed->signatures()[0]->contents,
    'deletePage' => fn() => $edited(fn ($doc) => $doc->deletePage(0)),
    'movePages' => fn() => $edited(fn ($doc) => $doc->movePages([0], 1)),
    'addPage' => fn() => $edited(fn ($doc) => $doc->addPage(1, 1)),
    'insertPages' => fn() => $edited(fn ($doc) => $doc->insertPages($doc, [0])),
    'setRotation' => fn() => $edited(fn ($doc, $page) => $page->setRotation(90)),
    'setCropBox' => fn() => $edited(fn ($doc, $page) => $page->setCropBox(new Pdfium\Rect(0, 0, 10, 10))),
    'nUp' => fn() => $doc->nUp(100, 100, 1, 1)->pageCount(),
    'create' => fn() => Pdfium\Document::create()->pageCount(),
    'setLanguage' => function () use ($doc): bool {
        $doc->setLanguage('uk');
        return $doc->language() === 'uk';
    },
    'attachments' => function (): bool {
        $doc = Pdfium\Document::fromFile(__DIR__ . '/fixtures/tiny.pdf');
        $file = $doc->addAttachment('f', 'first', 'first');
        $file->setContents('contents');
        $file->setDescription('description');
        $file->setStringValue('ModDate', 'date');
        $kept = $file->contents() === 'contents' && $file->metadata()->description === 'description'
            && $file->hasKey('Size') && $file->stringValue('ModDate') === 'date' && $doc->attachment(0)->name() === 'f';
        $doc->deleteAttachment($file->index());
        return $kept && $doc->attachmentCount() === 0;
    },
    'form' => function () use ($formDoc, $formPage, $fields): string {
        $fields['name']->setValue('waited');
        $fields['agree']->setChecked();
        $fields['country']->select(1);
        return serialize([$formDoc->formType()->name, count($formPage->formFields()), $fields['name']->name(),
            $fields['name']->value(), $fields['agree']->isChecked(), $fields['country']->options(),
            $fields['name']->flags(), $fields['name']->rect()]);
    },
    'flatten' => function (): bool {
        $page = Pdfium\Document::fromString(standard_form())->page(0);
        return $page->flatten() && !$page->formFields();
    },
    'save' => function () use ($doc, $target): int {
        $doc->save($target);
        $count = Pdfium\Document::fromFile($target)->pageCount();
        unlink($target);
        return $count;
    },
    'iterating and releasing' => function () use ($doc): string {
        $text = '';
        foreach ($doc->pages() as $page) {
            $text .= $page->text();
        }
        return $text;
    },
]);
?>
--EXPECT--
rendered meanwhile: yes
document queries: yes
page queries: yes
render: yes
bitmap: yes
lazy: yes
signatures: yes
deletePage: yes
movePages: yes
addPage: yes
insertPages: yes
setRotation: yes
setCropBox: yes
nUp: yes
create: yes
setLanguage: yes
attachments: yes
form: yes
flatten: yes
save: yes
iterating and releasing: yes
