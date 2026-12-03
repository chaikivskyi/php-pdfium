--TEST--
pageMode() maps the catalog's /PageMode to PageMode; absent is UseNone, unknown names are Unknown
--EXTENSIONS--
pdfium
--FILE--
<?php
require __DIR__ . '/pdf.inc';
foreach (['', '/PageMode /UseNone', '/PageMode /UseOutlines', '/PageMode /UseThumbs', '/PageMode /FullScreen', '/PageMode /UseOC', '/PageMode /UseAttachments', '/PageMode /Bogus'] as $c) {
    echo Pdfium\Document::fromString(nav_pdf($c))->pageMode()->name, "\n";
}
echo Pdfium\Document::create()->pageMode()->name, "\n";
?>
--EXPECT--
UseNone
UseNone
UseOutlines
UseThumbs
FullScreen
UseOC
UseAttachments
Unknown
UseNone
