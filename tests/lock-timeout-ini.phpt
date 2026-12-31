--TEST--
pdfium.lock_timeout waits without a limit by default, and ini_set() takes numbers and refuses anything else
--EXTENSIONS--
pdfium
--FILE--
<?php
var_dump(ini_get('pdfium.lock_timeout'));
foreach (['0', '2.5', '-1', '1e300', '', 'soon', '5s'] as $value) {
    echo "'$value': ", ini_set('pdfium.lock_timeout', $value) === false ? 'refused' : 'taken', ', ', ini_get('pdfium.lock_timeout'), "\n";
}
var_dump(Pdfium\Document::create()->pageCount());
?>
--EXPECT--
string(2) "-1"
'0': taken, 0
'2.5': taken, 2.5
'-1': taken, -1
'1e300': taken, 1e300
'': refused, 1e300
'soon': refused, 1e300
'5s': refused, 1e300
int(0)
