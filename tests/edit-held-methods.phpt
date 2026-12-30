--TEST--
Every Page, TextPage, and PageImage method throws the deleted-page message once the page is deleted, also after a failed edit, and the unknown-position message once a failed edit leaves a held page's position unknown; PageIterator::current() then loads the page at key() again
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
function calls(Pdfium\Page $page, Pdfium\TextPage $text, Pdfium\PageImage $image): array
{
    $rect = new Pdfium\Rect(0, 0, 612, 792);
    $source = Pdfium\Document::fromString(objects_pdf(''));
    $stamp = Pdfium\PageXObject::fromPage($source, $source, 0);
    $bitmap = $source->page(0)->render(dpi: 1);
    return [
        'Page::index' => fn () => $page->index(),
        'Page::width' => fn () => $page->width(),
        'Page::height' => fn () => $page->height(),
        'Page::rotation' => fn () => $page->rotation(),
        'Page::setRotation' => fn () => $page->setRotation(90),
        'Page::mediaBox' => fn () => $page->mediaBox(),
        'Page::setMediaBox' => fn () => $page->setMediaBox($rect),
        'Page::cropBox' => fn () => $page->cropBox(),
        'Page::setCropBox' => fn () => $page->setCropBox($rect),
        'Page::bleedBox' => fn () => $page->bleedBox(),
        'Page::setBleedBox' => fn () => $page->setBleedBox($rect),
        'Page::trimBox' => fn () => $page->trimBox(),
        'Page::setTrimBox' => fn () => $page->setTrimBox($rect),
        'Page::artBox' => fn () => $page->artBox(),
        'Page::setArtBox' => fn () => $page->setArtBox($rect),
        'Page::boundingBox' => fn () => $page->boundingBox(),
        'Page::text' => fn () => $page->text(),
        'Page::render' => fn () => $page->render(),
        'Page::textPage' => fn () => $page->textPage(),
        'Page::links' => fn () => $page->links(),
        'Page::annotationCount' => fn () => $page->annotationCount(),
        'Page::annotations' => fn () => $page->annotations(),
        'Page::annotation' => fn () => $page->annotation(0),
        'Page::addAnnotation' => fn () => $page->addAnnotation('Text', $rect),
        'Page::removeAnnotation' => fn () => $page->removeAnnotation(0),
        'Page::formFields' => fn () => $page->formFields(),
        'Page::flatten' => fn () => $page->flatten(),
        'Page::stamp' => fn () => $page->stamp($stamp),
        'Page::drawText' => fn () => $page->drawText('A', 0, 0),
        'Page::measureText' => fn () => $page->measureText('A'),
        'Page::drawRect' => fn () => $page->drawRect($rect, new Pdfium\Color(0, 0, 0)),
        'Page::drawLine' => fn () => $page->drawLine(0, 0, 1, 1),
        'Page::drawImage' => fn () => $page->drawImage($bitmap, 0, 0),
        'Page::images' => fn () => $page->images(),
        'Page::fonts' => fn () => $page->fonts(),
        'PageImage::bounds' => fn () => $image->bounds(),
        'PageImage::pixelWidth' => fn () => $image->pixelWidth(),
        'PageImage::pixelHeight' => fn () => $image->pixelHeight(),
        'PageImage::metadata' => fn () => $image->metadata(),
        'PageImage::filters' => fn () => $image->filters(),
        'PageImage::rawData' => fn () => $image->rawData(),
        'PageImage::bitmap' => fn () => $image->bitmap(),
        'PageImage::renderedBitmap' => fn () => $image->renderedBitmap(),
        'TextPage::text' => fn () => $text->text(),
        'TextPage::charCount' => fn () => $text->charCount(),
        'TextPage::chars' => fn () => $text->chars(),
        'TextPage::runs' => fn () => $text->runs(),
        'TextPage::textIn' => fn () => $text->textIn($rect),
        'TextPage::textInEach' => fn () => $text->textInEach([$rect]),
        'TextPage::search' => fn () => $text->search('A'),
        'TextPage::webLinks' => fn () => $text->webLinks(),
    ];
}
function refused(string $state, array $calls): void
{
    $messages = [];
    foreach ($calls as $name => $f) {
        try { $f(); $messages[] = "$name does not throw"; } catch (Pdfium\PdfiumException $e) { $messages[] = $e->getMessage(); }
    }
    echo "$state: ", implode(' | ', array_unique($messages)), "\n";
}
$doc = Pdfium\Document::fromString(loop_pdf(
    [form_xobject('0 0 3 3 re f', 10, 10), image_xobject()],
    '/XObject << /Fm1 11 0 R /Im1 12 0 R >> ',
    '0 0 5 5 re f /Fm1 Do BT /F1 12 Tf 10 10 Td (A) Tj ET /Im1 Do',
));
$gone = $doc->page(4);
$deleted = calls($gone, $gone->textPage(), $gone->images()[0]);
$doc->deletePage(4);
$page = $doc->page(0);
$lost = calls($page, $page->textPage(), $page->images()[0]);
$methods = [];
foreach ([Pdfium\Page::class, Pdfium\TextPage::class, Pdfium\PageImage::class] as $class) {
    foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if ($method->getDeclaringClass()->getName() === $class && !$method->isStatic()) {
            $methods[] = substr(strrchr($class, '\\'), 1) . '::' . $method->getName();
        }
    }
}
echo 'not called: ', json_encode(array_values(array_diff($methods, array_keys($deleted)))), "\n";
refused('deleted', $deleted);
$it = $doc->pages();
$it->rewind();
$held = $it->current();
try { $doc->movePages([0], 1); } catch (Pdfium\PdfiumException $e) { echo $e->getMessage(), "\n"; }
refused('position unknown', $lost);
refused('held by the iterator', ['Page::index' => fn () => $held->index()]);
refused('deleted, after the failed edit', $deleted);
$current = $it->current();
var_dump($current !== $held, $current->index());
?>
--EXPECT--
not called: []
deleted: The page was deleted from its document
Cannot move the pages: the document's page order is now undefined; load the document again
position unknown: The page's position is unknown after a failed edit of its document; load the document again
held by the iterator: The page's position is unknown after a failed edit of its document; load the document again
deleted, after the failed edit: The page was deleted from its document
bool(true)
int(0)
