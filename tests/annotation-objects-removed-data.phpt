--TEST--
PDFium quirks: what stays in the saved file after an annotation's object is removed, and the steps that get it out
--EXTENSIONS--
pdfium
--ENV--
ZEND_DONT_UNLOAD_MODULES=1
--FILE--
<?php
require __DIR__ . '/pdf.inc';
require __DIR__ . '/annotation-objects.inc';

use Pdfium\{Bitmap, BitmapFormat, Color, Document, Font, FontType, Rect, UnsupportedException};

[$red, $blue] = [new Color(255, 0, 0), new Color(0, 0, 255)];
$im = 'q 40 0 0 40 150 150 cm /Im Do Q';
$noise = random_bytes(3 * 40 * 40);
$secret = Bitmap::fromPixels($noise, 40, 40, BitmapFormat::Bgr);
$row = substr($noise, 300, 60);
$rgb = implode('', array_map(strrev(...), str_split($row, 3)));
$fontBytes = substr(font_file(), 5000, 60);
$in = fn(string $plain, string ...$needles) => array_filter($needles, fn($needle) => str_contains($plain, $needle)) ? 'there' : 'gone';
$hasImage = fn(string $plain) => $in($plain, $row, $rgb);
$hasFont = fn(string $plain) => $in($plain, $fontBytes);
$has = fn(string $plain) => $in($plain, 'TOPSECRET');
$found = fn(string $plain) => implode(' ', [$hasImage($plain), $hasFont($plain), $has($plain)]);
$twice = function (Document $d, callable $found): string {
    $first = $d->toString();
    $second = Document::fromString($first)->toString();
    return $found(pdf_with_plain_streams($first)) . ', ' . $found(pdf_with_plain_streams($second));
};
$editAll = function (Document $d): void {
    foreach ($d->pages() as $page) {
        rewrite_page($page);
    }
};
$clear = function (Document $d) use ($red): void {
    $d->page(0)->annotation(0)->clearAppearance();
    $d->page(0)->annotation(0)->appendObject(square(110, 110, $red));
};
$ways = [
    'nothing' => fn($d) => null,
    'removeObject()' => function ($d) {
        $a = $d->page(0)->annotation(0);
        foreach (array_reverse(array_keys($a->objects())) as $i) {
            $a->removeObject($i);
        }
    },
    'clearAppearance()' => $clear,
    'clearAppearance(), its page edited' => function ($d) use ($clear) {
        $clear($d);
        rewrite_page($d->page(0));
    },
    'clearAppearance(), every page edited' => function ($d) use ($clear, $editAll) {
        $clear($d);
        $editAll($d);
    },
    'clearAppearance() and remove(), every page edited' => function ($d) use ($editAll) {
        $d->page(0)->annotation(0)->clearAppearance();
        $d->page(0)->annotation(0)->remove();
        $editAll($d);
    },
];
$report = fn(string $label, callable $found, Document $d) => print "  $label: " . $twice($d, $found) . "\n";
$fill = function (Document $doc, callable $add) use ($secret, $red): void {
    foreach ([image_object($doc, $secret, 150, 150), sample_text($doc), square(110, 110, $red)] as $o) {
        $add($o);
    }
};
$stamped = function () use ($fill): Document {
    $doc = Document::fromString(nav_pdf());
    $fill($doc, $doc->page(0)->addAnnotation('Stamp', new Rect(100, 100, 300, 300))->appendObject(...));
    return $doc;
};
$solid = Bitmap::create(4, 4, BitmapFormat::Bgr);
$solid->fillRect(new Color(0, 255, 0), 0, 0, 4, 4);
echo "a page without /Resources\n";
$plain = [
    'removeObject(), then flatten()' => function ($page) {
        $a = $page->annotation(0);
        $a->removeObject(1);
        $a->removeObject(0);
        $page->flatten();
    },
    'the annotation removed' => fn($page) => $page->annotation(0)->remove(),
    'image replaced' => function ($page) use ($solid) {
        $a = $page->annotation(0);
        [$image] = $a->objects();
        $image->setBitmap($solid);
        $a->updateObject($image);
        echo '  the new image: ', pixel_rgba($page->render(72), 170, 792 - 170), "\n";
    },
];
foreach (['added in this Document' => false, 'in an opened file' => true] as $label => $opened) {
    echo " $label\n";
    foreach ($plain as $way => $fn) {
        $doc = $opened ? reopen($stamped()) : $stamped();
        $fn($doc->page(0));
        $report("$way, image", $hasImage, $doc);
        $way === 'image replaced' || $report("$way, font", $hasFont, $doc);
    }
}
echo " on a page of an opened file\n";
$make = function () use ($fill): Document {
    $doc = Document::fromString(nav_pdf());
    $fill($doc, $doc->page(0)->insertObject(...));
    return reopen($doc);
};
$report('nothing removed, image', $hasImage, $make());
$doc = $make();
$page = $doc->page(0);
$page->removeObject(1);
$page->removeObject(0);
$report('Page::removeObject(), image', $hasImage, $doc);
$report('Page::removeObject(), font', $hasFont, $doc);
$doc = $make();
$doc->page(0)->object(0)->setBitmap($solid);
$report('image replaced', $hasImage, $doc);
echo " other content, removed from an opened file\n";
$cmap = '1 begincodespacerange <00> <FF> endcodespacerange 1 beginbfchar <41> <0416> endbfchar';
$pattern = ['/Pattern cs /P1 scn 10 10 80 80 re f', '/Pattern << /P1 8 0 R >>', [stream_obj(SAY . ' 0 0 5 5 re f',
    '/Type /Pattern /PatternType 1 /PaintType 1 /TilingType 1 /BBox [0 0 10 10] /XStep 10 /YStep 10'
    . ' /Resources << /Font << /F1 9 0 R >> >> '), HELVETICA]];
$formDict = '/Resources << /Font << /F1 9 0 R >> /XObject << /Fm 10 0 R /Im 11 0 R >> >> ';
$form = fn(string $content) => ['/Fm Do', '/XObject << /Fm 8 0 R >>', [form_xobject($content, 100, 100, $formDict), HELVETICA,
    form_xobject('1 2 33 44 re f', 100, 100), image_xobject(str_repeat('SECRETPIXELS', 4), 4, 4)]];
$remove = fn($a) => $a->removeObject(0);
$recolour = function ($a) use ($blue) {
    [$o] = $a->objects();
    $o->setFillColor($blue);
    $a->updateObject($o);
};
$cases = [
    'text' => [[SAY, '/Font << /F1 8 0 R >>', [HELVETICA]], 'TOPSECRET', $remove],
    'characters of a font' => [['BT /F1 20 Tf (A) Tj ET', '/Font << /F1 8 0 R >>',
        ['<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /ToUnicode 9 0 R >>', stream_obj($cmap)]], '<41> <0416>', $remove],
    'text in a form' => [$form(SAY), 'TOPSECRET', $remove],
    'path in a nested form' => [$form('/Fm Do'), '1 2 33 44 re', $remove],
    'image in a form' => [$form('q 9 0 0 9 0 0 cm /Im Do Q'), 'SECRETPIXELS', $remove],
    'image mask' => [['q 50 0 0 50 0 0 cm /Im Do Q', '/XObject << /Im 8 0 R >>',
        [image_xobject(extra: '/SMask 9 0 R '), image_xobject('SECRETMASK', 10, 1, '/DeviceGray')]], 'SECRETMASK', $remove],
    'pattern replaced' => [$pattern, 'TOPSECRET', $recolour],
    'soft mask' => [['/G gs 0 0 50 50 re f', '/ExtGState << /G << /SMask << /S /Luminosity /G 8 0 R >> >> >>',
        [form_xobject(SAY, 100, 100, '/Group << /S /Transparency /CS /DeviceGray >> /Resources << /Font << /F1 9 0 R >> >> '), HELVETICA]],
        'TOPSECRET', $remove],
    'ActualText in the content' => [['/Span << /ActualText (TOPSECRET) >> BDC 0 0 5 5 re f EMC', '', []], 'TOPSECRET', $remove],
    'ActualText in /Resources' => [['/Span /M1 BDC 0 0 5 5 re f EMC', '/Properties << /M1 << /ActualText (TOPSECRET) >> >>', []],
        'TOPSECRET', $remove],
];
$holds = fn(string $needle) => fn(string $plain) => $in($plain, $needle);
foreach ($cases as $label => [[$content, $resources, $extra], $needle, $fn]) {
    $doc = Document::fromString(appearance_pdf($content, 'Stamp', $resources, $extra));
    $report("$label, nothing removed", $holds($needle), $doc);
    $fn($doc->page(0)->annotation(0));
    $report("$label, removed", $holds($needle), $doc);
    $clear($doc);
    $report("$label, clearAppearance()", $holds($needle), $doc);
}
echo " a form moved from the page to a stamp in this Document\n";
$doc = Document::fromString(objects_pdf('/Fm1 Do', ['Fm1' => form_xobject(SAY, 100, 100, '/Resources << /Font << /F1 5 0 R >> >> ')]));
$doc->page(0)->addAnnotation('Stamp', new Rect(100, 100, 300, 300))->appendObject($doc->page(0)->removeObject(0));
$report('nothing removed', $has, $doc);
$doc->page(0)->annotation(0)->removeObject(0);
$report('removed', $has, $doc);
$clear($doc);
$report('clearAppearance()', $has, $doc);
echo " the same on a page of an opened file\n";
foreach ([
    'text in a form' => ['/Fm1 Do', ['Fm1' => form_xobject(SAY, 100, 100, '/Resources << /Font << /F1 5 0 R >> >> ')], ''],
    'ActualText in /Resources' => ['/Span /M1 BDC 0 0 5 5 re f EMC', [], '/Properties << /M1 << /ActualText (TOPSECRET) >> >>'],
] as $label => $page) {
    $doc = Document::fromString(objects_pdf(...$page));
    $report("$label, nothing removed", $has, $doc);
    $doc->page(0)->removeObject(0);
    $report("$label, removed", $has, $doc);
}
echo " incremental save\n";
$doc = reopen($stamped());
$clear($doc);
echo '  ', $hasImage(pdf_with_plain_streams($doc->toString(incremental: true))), "\n";
echo "a page with /Resources: image, font, text in a form; saved once, twice / the same from an opened file\n";
$pages = [
    'own /Resources' => ['/Resources << /Font << /F1 9 0 R >> >>'],
    'own /Resources, no content' => ['/Resources << /Font << /F1 9 0 R >> >>', '', ''],
    'shared /Resources' => ['/Resources 6 0 R'],
    'inherited /Resources' => ['', '/Resources 6 0 R'],
    'no /Resources' => [''],
];
foreach ($pages as $label => $setup) {
    foreach (['appendObject() only', 'setAppearance()', 'another tool'] as $kind) {
        echo " $label, $kind\n";
        $build = function () use ($setup, $kind, $secret): Document {
            $other = $kind === 'another tool';
            $doc = three_pages($setup[0], $other ? foreign_stamp(11) : [], $other ? '/Annots [11 0 R]' : '', $setup[1] ?? '', $setup[2] ?? '/Contents 5 0 R');
            $a = annotation_from($doc, $kind);
            $a->appendObject(image_object($doc, $secret, 150, 150));
            $a->appendObject(sample_text($doc));
            $a->appendObject($doc->page(2)->removeObject(0));
            return $doc;
        };
        foreach ($ways as $way => $fn) {
            $seen = [];
            foreach ([$build(), reopen($build())] as $doc) {
                $fn($doc);
                $seen[] = $twice($doc, $found);
            }
            echo "  $way: ", implode(' / ', $seen), "\n";
        }
    }
}
echo " what is kept is still drawn\n";
$doc = $build();
$ways['clearAppearance(), every page edited']($doc);
$render = Document::fromString(reopen($doc)->toString())->page(0)->render(72);
echo '  ', pixel_rgba($render, 120, 792 - 120), ' ', pixel_rgba($render, 410, 792 - 410), ' ', pixel_rgba($render, 170, 792 - 170), "\n";

echo " an object inserted and removed again, on a page without content\n";
$doc = three_pages($pages['own /Resources'][0], contents: '');
annotation_from($doc, 'setAppearance()')->appendObject(image_object($doc, $secret, 150, 150));
$clear($doc);
rewrite_page($doc->page(0));
$doc->page(0)->removeObject(0);
echo '  ', $twice($doc, $hasImage), "\n";

$secretImage = image_xobject('TOPSECRET123', 4, 1);
$imageName = '/XObject << /Im 11 0 R >>';
echo " a pop-up refers to the removed annotation\n";
$popup = fn() => three_pages('', [$secretImage, ...foreign_stamp(12, $im, "/Resources << $imageName >> "),
    '<< /Type /Annot /Subtype /Popup /Rect [0 0 9 9] /Parent 12 0 R >>'], '/Annots [12 0 R 14 0 R]');
foreach (['remove()' => false, 'clearAppearance() and remove()' => true] as $label => $cleared) {
    $doc = $popup();
    $doc->page(2)->removeObject(0);
    $a = $doc->page(0)->annotation(0);
    $cleared && $a->clearAppearance();
    $a->remove();
    $editAll($doc);
    echo "  $label: ", $twice($doc, $has), "\n";
}

echo " other content the appearance takes from the page's /Resources\n";
$pattern = stream_obj(SAY . ' 0 0 5 5 re f', '/Type /Pattern /PatternType 1 /PaintType 1 /TilingType 1 /BBox [0 0 10 10]'
    . ' /XStep 10 /YStep 10 /Resources << /Font << /F1 9 0 R >> >> ');
$mask = form_xobject(SAY, 100, 100, '/Group << /S /Transparency /CS /DeviceGray >> /Resources << /Font << /F1 9 0 R >> >> ');
$cases = [
    'image mask' => [$imageName, $im, [image_xobject(extra: '/SMask 12 0 R '), image_xobject('TOPSECRET1', 10, 1, '/DeviceGray')]],
    'characters of a font' => ['/Font << /F2 11 0 R >>', 'BT /F2 20 Tf 110 110 Td (A) Tj ET',
        ['<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /ToUnicode 12 0 R >>', stream_obj('TOPSECRET')]],
    'soft mask' => ['/ExtGState << /G << /SMask << /S /Luminosity /G 11 0 R >> >> >>', '/G gs 110 110 50 50 re f', [$mask, 'null']],
    'pattern' => ['/Pattern << /P1 11 0 R >>', '/Pattern cs /P1 scn 110 110 80 80 re f', [$pattern, 'null']],
    'colour profile' => ['/ColorSpace << /C1 [/ICCBased 11 0 R] >>', '/C1 cs 1 0 0 sc 110 110 5 5 re f',
        [stream_obj('TOPSECRET', '/N 3 /Alternate /DeviceRGB '), 'null']],
    'ActualText' => ['/Properties << /M1 << /ActualText (TOPSECRET) >> >>', '/Span /M1 BDC 110 110 5 5 re f EMC', ['null', 'null']],
];
foreach ($cases as $label => [$resources, $content, $extra]) {
    $doc = three_pages("/Resources << $resources >>", [...$extra, ...foreign_stamp(13, $content)], '/Annots [13 0 R]');
    $doc->page(2)->removeObject(0);
    echo "  $label: ", $twice($doc, $has);
    $ways['clearAppearance(), every page edited']($doc);
    echo '; ', $twice($doc, $has), "\n";
}

echo " an image removed from a page\n";
$cases = [
    'own /Resources' => ["/Resources << $imageName >>", ''],
    'shared /Resources' => ['/Resources 13 0 R', ''],
    'inherited /Resources' => ['', '/Resources 13 0 R'],
];
foreach ($cases as $label => [$own, $inherited]) {
    $doc = three_pages($own, [$secretImage, stream_obj($im), "<< $imageName >>"], pages: $inherited, contents: '/Contents 12 0 R');
    $doc->page(2)->removeObject(0);
    if ($label === 'own /Resources') {
        $doc->deletePage(1);
    }
    $doc->page(0)->removeObject(0);
    echo "  $label: ", $twice($doc, $has);
    $editAll($doc);
    echo '; every page edited: ', $twice($doc, $has), "\n";
}

echo " used or listed elsewhere in the document\n";
$elsewhere = function (string $label, Document $doc, callable $found) use ($twice, $ways): void {
    echo "  $label: ", $twice($doc, $found);
    $ways['clearAppearance(), every page edited']($doc);
    echo '; ', $twice($doc, $found), "\n";
};
$doc = three_pages("/Resources << $imageName >>", [$secretImage, ...foreign_stamp(12, $im), stream_obj($im)], '/Annots [12 0 R]',
    second: '/Contents 14 0 R');
$doc->page(2)->removeObject(0);
$elsewhere('the image drawn on a page', $doc, $has);
$doc = three_pages($pages['own /Resources'][0]);
$font = Font::load($doc, font_file(), FontType::TrueType);
annotation_from($doc, 'appendObject() only')->appendObject(text_object($doc, $font, 'xyz', 110, 250));
add_text($doc, $doc->page(1), $font, 'xyz', 500);
$elsewhere('the font used on a page', $doc, $hasFont);
$doc = three_pages('', [$secretImage, "<< $imageName >>", ...foreign_stamp(13, $im, '/Resources 12 0 R '),
    ...foreign_stamp(15, RED_SQUARE, '/Resources 12 0 R ')], '/Annots [13 0 R 15 0 R]');
$doc->page(2)->removeObject(0);
$elsewhere('the image listed by another appearance', $doc, $has);
$forms = [
    'its own /Resources' => ['/XObject << /Fm 12 0 R >>', ''],
    "the page's /Resources" => ['/XObject << /Fm 12 0 R >>', '/Resources 11 0 R '],
    "the page's /XObject dictionary" => ['/XObject 14 0 R', '/Resources << /XObject 14 0 R >> '],
];
foreach ($forms as $label => [$listed, $own]) {
    foreach (['clearAppearance(), every page edited', 'clearAppearance() and remove(), every page edited'] as $way) {
        $seen = [];
        foreach ([false, true] as $opened) {
            $doc = three_pages('/Resources 11 0 R', ["<< $listed >>", form_xobject(GREEN_SQUARE, 612, 792, $own), stream_obj('/Fm Do'),
                '<< /Fm 12 0 R >>'], contents: '/Contents 13 0 R');
            annotation_from($doc, 'setAppearance()')->appendObject(image_object($doc, $secret, 150, 150));
            $opened && $doc = reopen($doc);
            $ways[$way]($doc);
            $seen[] = $twice($doc, $hasImage);
        }
        echo "  a form XObject on the page with $label, $way: ", implode(' / ', $seen), "\n";
    }
}

echo " a page PDFium cannot write\n";
$doc = three_pages("/Resources << $imageName " . SHADING_RESOURCES . " >>", [$secretImage, ...foreign_stamp(12, $im), stream_obj('/Sh1 sh')], '/Annots [12 0 R]',
    contents: '/Contents 14 0 R');
$doc->page(2)->removeObject(0);
echo '  ', $has(pdf_with_plain_streams($doc->toString())), "\n";
$ways['clearAppearance(), every page edited']($doc);
expect_throws('  save', UnsupportedException::class, fn() => $doc->toString(), 'PDFium would drop');
echo " a new document from rendered pages\n";
$bitmaps = [];
foreach ($doc->pages() as $page) {
    $bitmaps[] = $page->render(72);
}
echo '  ', $has(pdf_with_plain_streams(Document::fromImages($bitmaps)->toString())), "\n";
?>
--EXPECT--
a page without /Resources
 added in this Document
  removeObject(), then flatten(), image: there, there
  removeObject(), then flatten(), font: there, there
  the annotation removed, image: there, gone
  the annotation removed, font: there, gone
  the new image: 0,255,0,255
  image replaced, image: there, there
 in an opened file
  removeObject(), then flatten(), image: there, there
  removeObject(), then flatten(), font: there, there
  the annotation removed, image: gone, gone
  the annotation removed, font: gone, gone
  the new image: 0,255,0,255
  image replaced, image: there, there
 on a page of an opened file
  nothing removed, image: there, there
  Page::removeObject(), image: gone, gone
  Page::removeObject(), font: gone, gone
  image replaced: gone, gone
 other content, removed from an opened file
  text, nothing removed: there, there
  text, removed: gone, gone
  text, clearAppearance(): gone, gone
  characters of a font, nothing removed: there, there
  characters of a font, removed: there, there
  characters of a font, clearAppearance(): gone, gone
  text in a form, nothing removed: there, there
  text in a form, removed: there, there
  text in a form, clearAppearance(): gone, gone
  path in a nested form, nothing removed: there, there
  path in a nested form, removed: there, there
  path in a nested form, clearAppearance(): gone, gone
  image in a form, nothing removed: there, there
  image in a form, removed: there, there
  image in a form, clearAppearance(): gone, gone
  image mask, nothing removed: there, there
  image mask, removed: there, there
  image mask, clearAppearance(): gone, gone
  pattern replaced, nothing removed: there, there
  pattern replaced, removed: there, there
  pattern replaced, clearAppearance(): gone, gone
  soft mask, nothing removed: there, there
  soft mask, removed: there, there
  soft mask, clearAppearance(): gone, gone
  ActualText in the content, nothing removed: there, there
  ActualText in the content, removed: gone, gone
  ActualText in the content, clearAppearance(): gone, gone
  ActualText in /Resources, nothing removed: there, there
  ActualText in /Resources, removed: there, there
  ActualText in /Resources, clearAppearance(): gone, gone
 a form moved from the page to a stamp in this Document
  nothing removed: there, there
  removed: there, there
  clearAppearance(): gone, gone
 the same on a page of an opened file
  text in a form, nothing removed: there, there
  text in a form, removed: gone, gone
  ActualText in /Resources, nothing removed: there, there
  ActualText in /Resources, removed: there, there
 incremental save
  there
a page with /Resources: image, font, text in a form; saved once, twice / the same from an opened file
 own /Resources, appendObject() only
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), its page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 own /Resources, setAppearance()
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there there, there there there / there there there, there there there
  clearAppearance(), its page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 own /Resources, another tool
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there there, there there there / there there there, there there there
  clearAppearance(), its page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 own /Resources, no content, appendObject() only
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), its page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 own /Resources, no content, setAppearance()
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there there, there there there / there there there, there there there
  clearAppearance(), its page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 own /Resources, no content, another tool
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there there, there there there / there there there, there there there
  clearAppearance(), its page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 shared /Resources, appendObject() only
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), its page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 shared /Resources, setAppearance()
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there there, there there there / there there there, there there there
  clearAppearance(), its page edited: there there there, there there there / there there there, there there there
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 shared /Resources, another tool
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there there, there there there / there there there, there there there
  clearAppearance(), its page edited: there there there, there there there / there there there, there there there
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 inherited /Resources, appendObject() only
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), its page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 inherited /Resources, setAppearance()
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there there, there there there / there there there, there there there
  clearAppearance(), its page edited: there there there, there there there / there there there, there there there
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 inherited /Resources, another tool
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there there, there there there / there there there, there there there
  clearAppearance(), its page edited: there there there, there there there / there there there, there there there
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 no /Resources, appendObject() only
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), its page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 no /Resources, setAppearance()
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), its page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 no /Resources, another tool
  nothing: there there there, there there there / there there there, there there there
  removeObject(): there there there, there there there / there there there, there there there
  clearAppearance(): there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), its page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
  clearAppearance() and remove(), every page edited: there there gone, gone gone gone / gone gone gone, gone gone gone
 what is kept is still drawn
  255,0,0,255 0,255,0,255 255,255,255,255
 an object inserted and removed again, on a page without content
  there, there
 a pop-up refers to the removed annotation
  remove(): there, there
  clearAppearance() and remove(): gone, gone
 other content the appearance takes from the page's /Resources
  image mask: there, there; gone, gone
  characters of a font: there, there; gone, gone
  soft mask: there, there; gone, gone
  pattern: there, there; there, there
  colour profile: there, there; there, there
  ActualText: there, there; there, there
 an image removed from a page
  own /Resources: gone, gone; every page edited: gone, gone
  shared /Resources: there, there; every page edited: gone, gone
  inherited /Resources: there, there; every page edited: gone, gone
 used or listed elsewhere in the document
  the image drawn on a page: there, there; there, there
  the font used on a page: there, there; there, there
  the image listed by another appearance: there, there; there, there
  a form XObject on the page with its own /Resources, clearAppearance(), every page edited: there, gone / gone, gone
  a form XObject on the page with its own /Resources, clearAppearance() and remove(), every page edited: there, gone / gone, gone
  a form XObject on the page with the page's /Resources, clearAppearance(), every page edited: there, there / there, there
  a form XObject on the page with the page's /Resources, clearAppearance() and remove(), every page edited: there, there / there, there
  a form XObject on the page with the page's /XObject dictionary, clearAppearance(), every page edited: there, there / there, there
  a form XObject on the page with the page's /XObject dictionary, clearAppearance() and remove(), every page edited: there, there / there, there
 a page PDFium cannot write
  there
  save: ok
 a new document from rendered pages
  gone
