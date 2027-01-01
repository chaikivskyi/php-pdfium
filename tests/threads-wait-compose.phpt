--TEST--
While another thread uses PDFium, page composing, drawing and listing methods and named destinations wait for it and then give the same page as they do alone
--EXTENSIONS--
pdfium
--SKIPIF--
<?php if (!Pdfium\PNG_SUPPORT) die('skip needs PNG support'); ?>
<?php require __DIR__ . '/threads.inc'; threads_skipif(); ?>
--ENV--
ZEND_DONT_UNLOAD_MODULES=1
--FILE--
<?php
require __DIR__ . '/threads.inc';
require __DIR__ . '/pdf.inc';

use Pdfium\Color;
use Pdfium\Document;
use Pdfium\PageXObject;
use Pdfium\Rect;

$source = Document::fromString(page_pdf(100, 100, '0 0 10 10 re f'));
$open = static function () use ($source): array {
    $doc = Document::fromString(page_pdf(100, 100, 'q 10 0 0 10 0 0 cm /Im Do Q', '/XObject << /Im 6 0 R >>', [image_xobject()]));
    $page = $doc->page(0);
    $black = $source->page(0)->render(72, region: new Rect(0, 0, 10, 10));
    return [$doc, $page, PageXObject::fromPage($doc, $source, 0), $page->images()[0], $black, $page->textPage()];
};
$state = static function (array $parts): string {
    $page = $parts[1];
    return implode('|', [$page->width(), $page->height(), $page->text(), count($page->images()), md5($page->render(72)->toPng())]);
};

$ops = [
    'PageXObject::fromPage()' => fn(array $p) => PageXObject::fromPage($p[0], $source, 0),
    'Page::stamp()' => fn(array $p) => $p[1]->stamp($p[2], x: 40, y: 40, scale: 0.5, under: true),
    'Page::drawText()' => fn(array $p) => $p[1]->drawText('Text', 10, 10),
    'Page::measureText()' => fn(array $p) => $p[1]->measureText('Text'),
    'Page::images()' => fn(array $p) => $p[1]->images(),
    'PageImage::renderedBitmap()' => fn(array $p) => $p[3]->renderedBitmap(),
    'Page::drawRect()' => fn(array $p) => $p[1]->drawRect(new Rect(60, 60, 80, 80), fill: new Color(0, 0, 0)),
    'Page::drawLine()' => fn(array $p) => $p[1]->drawLine(10, 90, 90, 90),
    'Page::drawImage()' => fn(array $p) => $p[1]->drawImage($p[4], x: 20, y: 60),
    'Page::fonts()' => fn(array $p) => $p[1]->fonts(),
    'TextPage::runs()' => fn(array $p) => $p[5]->runs(),
    'Document::namedDestinations()' => fn(array $p) => $p[0]->namedDestinations(),
    'Document::namedDestination()' => fn(array $p) => $p[0]->namedDestination('intro'),
];

check_while_rendering(array_map(static fn (callable $op): callable => static function () use ($op, $open, $state): string {
    $parts = $open();
    $op($parts);
    return $state($parts);
}, $ops));
?>
--EXPECT--
rendered meanwhile: yes
PageXObject::fromPage(): yes
Page::stamp(): yes
Page::drawText(): yes
Page::measureText(): yes
Page::images(): yes
PageImage::renderedBitmap(): yes
Page::drawRect(): yes
Page::drawLine(): yes
Page::drawImage(): yes
Page::fonts(): yes
TextPage::runs(): yes
Document::namedDestinations(): yes
Document::namedDestination(): yes
