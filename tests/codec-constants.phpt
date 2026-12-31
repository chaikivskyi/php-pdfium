--TEST--
PNG_SUPPORT and JPEG_SUPPORT say which codecs the build has, and phpinfo() agrees
--EXTENSIONS--
pdfium
--FILE--
<?php
ob_start();
phpinfo(INFO_MODULES);
$info = ob_get_clean();
foreach (['PNG' => Pdfium\PNG_SUPPORT, 'JPEG' => Pdfium\JPEG_SUPPORT] as $codec => $supported) {
    $row = "$codec support => " . ($supported ? 'enabled' : 'disabled') . "\n";
    var_dump(is_bool($supported), str_contains($info, $row));
}
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
