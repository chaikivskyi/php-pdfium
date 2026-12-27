--TEST--
PDFIUM_BUILD is a PDFium build number, VERSION is the extension version
--EXTENSIONS--
pdfium
--FILE--
<?php
var_dump(is_int(Pdfium\PDFIUM_BUILD) && Pdfium\PDFIUM_BUILD > 0);
var_dump(Pdfium\VERSION === phpversion('pdfium'));
?>
--EXPECT--
bool(true)
bool(true)
