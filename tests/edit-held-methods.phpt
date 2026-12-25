--TEST--
Every Page, TextPage, and PageObject method throws the deleted-page message once the page is deleted, also after a failed edit, and the unknown-position message once a failed edit leaves a held page's position unknown; PageIterator::current() then loads the page at key() again
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
function calls(Pdfium\Page $page, Pdfium\TextPage $text, Pdfium\PathObject $obj, Pdfium\FormXObject $form, Pdfium\TextObject $textObj, Pdfium\ImageObject $imageObj): array
{
    $rect = new Pdfium\Rect(0, 0, 612, 792);
    $bmp = Pdfium\Bitmap::create(1, 1);
    $jpeg = $bmp->toJpeg();
    $source = Pdfium\Document::fromString(objects_pdf(''));
    $stamp = Pdfium\PageXObject::fromPage($source, $source, 0);
    $mark = Pdfium\Document::fromString(objects_pdf('/M BMC 0 0 1 1 re f EMC'))->page(0)->object(0)->marks()[0];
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
        'Page::hasTransparency' => fn () => $page->hasTransparency(),
        'Page::text' => fn () => $page->text(),
        'Page::render' => fn () => $page->render(),
        'Page::renderWithMatrix' => fn () => $page->renderWithMatrix(Pdfium\Matrix::identity(), 100, 100),
        'Page::textPage' => fn () => $page->textPage(),
        'Page::openAction' => fn () => $page->openAction(),
        'Page::closeAction' => fn () => $page->closeAction(),
        'Page::links' => fn () => $page->links(),
        'Page::linkAt' => fn () => $page->linkAt(100, 100),
        'Page::linkZOrderAt' => fn () => $page->linkZOrderAt(100, 100),
        'Page::linkAnnotationAt' => fn () => $page->linkAnnotationAt(100, 100),
        'Page::annotationCount' => fn () => $page->annotationCount(),
        'Page::annotations' => fn () => $page->annotations(),
        'Page::annotation' => fn () => $page->annotation(0),
        'Page::objectCount' => fn () => $page->objectCount(),
        'Page::objects' => fn () => $page->objects(),
        'Page::object' => fn () => $page->object(0),
        'Page::removeObject' => fn () => $page->removeObject(0),
        'Page::insertObject' => fn () => $page->insertObject($obj),
        'Page::addAnnotation' => fn () => $page->addAnnotation('Text', $rect),
        'Page::removeAnnotation' => fn () => $page->removeAnnotation(0),
        'Page::formFields' => fn () => $page->formFields(),
        'Page::formFieldAt' => fn () => $page->formFieldAt(100, 100),
        'Page::flatten' => fn () => $page->flatten(),
        'Page::clip' => fn () => $page->clip($rect),
        'Page::stamp' => fn () => $page->stamp($stamp),
        'Page::transform' => fn () => $page->transform(new Pdfium\Matrix()),
        'PageObject::bounds' => fn () => $obj->bounds(),
        'PageObject::matrix' => fn () => $obj->matrix(),
        'PageObject::fillColor' => fn () => $obj->fillColor(),
        'PageObject::strokeColor' => fn () => $obj->strokeColor(),
        'PageObject::fillPattern' => fn () => $obj->fillPattern(),
        'PageObject::strokePattern' => fn () => $obj->strokePattern(),
        'PageObject::setFillColor' => fn () => $obj->setFillColor(new Pdfium\Color(0, 0, 255)),
        'PageObject::setStrokeColor' => fn () => $obj->setStrokeColor(new Pdfium\Color(0, 0, 255)),
        'PageObject::setMatrix' => fn () => $obj->setMatrix(new Pdfium\Matrix()),
        'PageObject::transform' => fn () => $obj->transform(new Pdfium\Matrix()),
        'PageObject::setStrokeWidth' => fn () => $obj->setStrokeWidth(1.0),
        'PageObject::setLineJoin' => fn () => $obj->setLineJoin(Pdfium\LineJoin::Miter),
        'PageObject::setLineCap' => fn () => $obj->setLineCap(Pdfium\LineCap::Butt),
        'PageObject::setDashPattern' => fn () => $obj->setDashPattern([1, 1]),
        'PageObject::setDashPhase' => fn () => $obj->setDashPhase(1.0),
        'PageObject::setBlendMode' => fn () => $obj->setBlendMode(Pdfium\BlendMode::Normal),
        'PageObject::isActive' => fn () => $obj->isActive(),
        'PageObject::setActive' => fn () => $obj->setActive(true),
        'PageObject::isDetached' => fn () => $obj->isDetached(),
        'PageObject::remove' => fn () => $obj->remove(),
        'PageObject::strokeWidth' => fn () => $obj->strokeWidth(),
        'PageObject::lineJoin' => fn () => $obj->lineJoin(),
        'PageObject::lineCap' => fn () => $obj->lineCap(),
        'PageObject::dashPhase' => fn () => $obj->dashPhase(),
        'PageObject::dashArray' => fn () => $obj->dashArray(),
        'PageObject::hasTransparency' => fn () => $obj->hasTransparency(),
        'PageObject::marks' => fn () => $obj->marks(),
        'PageObject::markedContentId' => fn () => $obj->markedContentId(),
        'PageObject::addMark' => fn () => $obj->addMark('A'),
        'PageObject::addExistingMark' => fn () => $obj->addExistingMark($mark),
        'PageObject::removeMark' => fn () => $obj->removeMark($mark),
        'PageObject::clipPaths' => fn () => $obj->clipPaths(),
        'PageObject::transformClipPath' => fn () => $obj->transformClipPath(new Pdfium\Matrix()),
        'PathObject::moveTo' => fn () => $obj->moveTo(0, 0),
        'PathObject::lineTo' => fn () => $obj->lineTo(1, 1),
        'PathObject::bezierTo' => fn () => $obj->bezierTo(1, 0, 1, 1, 0, 1),
        'PathObject::close' => fn () => $obj->close(),
        'PathObject::setDrawMode' => fn () => $obj->setDrawMode(Pdfium\FillMode::Winding, true),
        'PathObject::segments' => fn () => $obj->segments(),
        'PathObject::fillMode' => fn () => $obj->fillMode(),
        'PathObject::isStroked' => fn () => $obj->isStroked(),
        'TextObject::rotatedBounds' => fn () => $textObj->rotatedBounds(),
        'TextObject::text' => fn () => $textObj->text(),
        'TextObject::fontSize' => fn () => $textObj->fontSize(),
        'TextObject::renderMode' => fn () => $textObj->renderMode(),
        'TextObject::renderedBitmap' => fn () => $textObj->renderedBitmap(),
        'TextObject::font' => fn () => $textObj->font(),
        'TextObject::setText' => fn () => $textObj->setText('A'),
        'TextObject::setCharcodes' => fn () => $textObj->setCharcodes([65, 66]),
        'TextObject::setPositions' => fn () => $textObj->setPositions([10.0]),
        'TextObject::setFontSize' => fn () => $textObj->setFontSize(12.0),
        'TextObject::setRenderMode' => fn () => $textObj->setRenderMode(Pdfium\TextRenderMode::Fill),
        'ImageObject::rotatedBounds' => fn () => $imageObj->rotatedBounds(),
        'ImageObject::pixelWidth' => fn () => $imageObj->pixelWidth(),
        'ImageObject::pixelHeight' => fn () => $imageObj->pixelHeight(),
        'ImageObject::metadata' => fn () => $imageObj->metadata(),
        'ImageObject::rawData' => fn () => $imageObj->rawData(),
        'ImageObject::decodedData' => fn () => $imageObj->decodedData(),
        'ImageObject::filters' => fn () => $imageObj->filters(),
        'ImageObject::iccProfile' => fn () => $imageObj->iccProfile(),
        'ImageObject::bitmap' => fn () => $imageObj->bitmap(),
        'ImageObject::renderedBitmap' => fn () => $imageObj->renderedBitmap(),
        'ImageObject::setBitmap' => fn () => $imageObj->setBitmap($bmp),
        'ImageObject::loadJpegString' => fn () => $imageObj->loadJpegString($jpeg),
        'ImageObject::loadJpegFile' => fn () => $imageObj->loadJpegFile('nonexistent.jpg'),
        'FormXObject::objectCount' => fn () => $form->objectCount(),
        'FormXObject::objects' => fn () => $form->objects(),
        'FormXObject::object' => fn () => $form->object(0),
        'FormXObject::removeObject' => fn () => $form->removeObject(0),
        'TextPage::text' => fn () => $text->text(),
        'TextPage::charCount' => fn () => $text->charCount(),
        'TextPage::chars' => fn () => $text->chars(),
        'TextPage::charIndexAt' => fn () => $text->charIndexAt(80, 710),
        'TextPage::textObject' => fn () => $text->textObject(0),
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
function held_objects(Pdfium\Page $page): array
{
    return [$page->object(0), $page->object(1), $page->object(2), $page->object(3)];
}
$doc = Pdfium\Document::fromString(loop_pdf(
    [form_xobject('0 0 3 3 re f', 10, 10), image_xobject()],
    '/XObject << /Fm1 11 0 R /Im1 12 0 R >> ',
    '0 0 5 5 re f /Fm1 Do BT /F1 12 Tf 10 10 Td (A) Tj ET /Im1 Do',
));
$gone = $doc->page(4);
$deleted = calls($gone, $gone->textPage(), ...held_objects($gone));
$doc->deletePage(4);
$page = $doc->page(0);
$lost = calls($page, $page->textPage(), ...held_objects($page));
$methods = [];
foreach ([Pdfium\Page::class, Pdfium\TextPage::class, Pdfium\PageObject::class, Pdfium\PathObject::class, Pdfium\TextObject::class, Pdfium\ImageObject::class, Pdfium\FormXObject::class] as $class) {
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
