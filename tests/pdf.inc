<?php
/** @param string[] $objs object bodies, numbered from 1; object 1 is the catalog */
function build_pdf(array $objs, string $trailer = ''): string
{
    $pdf = "%PDF-1.7\n";
    $xref = '';
    foreach ($objs as $i => $body) {
        $xref .= sprintf("%010d 00000 n \n", strlen($pdf));
        $pdf .= ($i + 1) . " 0 obj\n$body\nendobj\n";
    }
    $size = count($objs) + 1;
    return $pdf . "xref\n0 $size\n0000000000 65535 f \n$xref"
        . "trailer\n<< /Size $size /Root 1 0 R $trailer>>\nstartxref\n" . strlen($pdf) . "\n%%EOF\n";
}

/** The file with every stream that zlib can read appended in plain form. */
function pdf_with_plain_streams(string $pdf): string
{
    preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $m);
    return implode("\n", [$pdf, ...array_filter(array_map(@gzuncompress(...), $m[1]), is_string(...))]);
}

function pdf_stream_contains(string $pdf, string $needle): bool
{
    preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $m);
    foreach ($m[1] as $data) {
        $plain = @gzuncompress($data);
        if (str_contains($plain === false ? $data : $plain, $needle)) {
            return true;
        }
    }
    return false;
}

function stream_obj(string $data, string $dict = ''): string
{
    return "<< $dict/Length " . strlen($data) . " >>\nstream\n$data\nendstream";
}

function form_xobject(string $content, int $w, int $h, string $dict = ''): string
{
    return stream_obj($content, "/Type /XObject /Subtype /Form /BBox [0 0 $w $h] $dict");
}

/** One page whose content stream is $content, with Helvetica as /F1 and $resources added. */
function page_pdf(int $w, int $h, string $content, string $resources = '', array $extra = []): string
{
    return build_pdf(array_merge([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $w $h] /Resources << /Font << /F1 5 0 R >> $resources >> /Contents 4 0 R >>",
        stream_obj($content),
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ], $extra));
}

// A $side x $side image of random RGB pixels, stored raw: serialising writes every byte of it, and neither PNG
// nor JPEG can compress it. Rendered at 72 DPI, one point is one pixel.
function noise_pdf(int $side): string
{
    return page_pdf($side, $side, "q $side 0 0 $side 0 0 cm /Im Do Q", '/XObject << /Im 6 0 R >>', [stream_obj(
        random_bytes(3 * $side * $side),
        "/Type /XObject /Subtype /Image /Width $side /Height $side /ColorSpace /DeviceRGB /BitsPerComponent 8 ",
    )]);
}

// PDFium reads at most 32767 characters from one string operand, so the text goes out 10000 at a time.
function text_pdf(int $chars): string
{
    return page_pdf(612, 792, 'BT /F1 1 Tf 0 0 Td ' . str_repeat('(' . str_repeat('x', 10000) . ') Tj ', intdiv($chars, 10000)) . 'ET');
}

function cmap_pdf(string $content, string ...$bfchars): string
{
    $cmap = '/CIDInit /ProcSet findresource begin 12 dict begin begincmap /CMapName /X def 1 begincodespacerange <00> <FF> '
        . 'endcodespacerange ' . count($bfchars) . ' beginbfchar ' . implode(' ', $bfchars)
        . ' endbfchar endcmap CMapName currentdict /CMap defineresource pop end end';
    return page_pdf(612, 792, $content, '/Font << /F2 6 0 R >>', [
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /ToUnicode 7 0 R >>',
        stream_obj($cmap),
    ]);
}

function lines_pdf(string ...$lines): string
{
    $content = '';
    foreach ($lines as $i => $line) {
        $content .= 'BT /F1 12 Tf 72 ' . (700 - 100 * $i) . ' Td (' . $line . ') Tj ET ';
    }
    return page_pdf(612, 792, $content);
}

function annot_pdf(): string
{
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Contents 4 0 R /Annots [5 0 R] >>',
        stream_obj(''),
        '<< /Type /Annot /Subtype /Square /Rect [10 60 40 90] /F 4 /AP << /N 6 0 R >> >>',
        form_xobject('0 g 0 0 30 30 re f', 30, 30),
    ]);
}

function nav_pdf(string $catalog = '', array $extra = [], array $pageExtra = ['', '', ''], string $trailer = ''): string
{
    $pages = [];
    for ($i = 0; $i < 3; $i++) {
        $pages[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] ' . ($pageExtra[$i] ?? '') . ' >>';
    }
    return build_pdf(array_merge([
        "<< /Type /Catalog /Pages 2 0 R $catalog >>",
        '<< /Type /Pages /Kids [3 0 R 4 0 R 5 0 R] /Count 3 >>',
    ], $pages, $extra), $trailer);
}

function annots_pdf(string ...$annots): string
{
    $refs = [];
    $objs = [];
    foreach ($annots as $a) {
        if (str_starts_with($a, '!')) {
            $refs[] = substr($a, 1);
        } else {
            $refs[] = (6 + count($objs)) . ' 0 R';
            $objs[] = $a;
        }
    }
    return nav_pdf(extra: $objs, pageExtra: ['/Annots [' . implode(' ', $refs) . ']', '', '']);
}

/** An annotation (object 6) on the first page with $content as its normal appearance (object 7); $extra starts at object 8. */
function appearance_pdf(string $content, string $subtype = 'Stamp', string $resources = '', array $extra = []): string
{
    return nav_pdf(extra: [
        "<< /Type /Annot /Subtype /$subtype /Rect [0 0 200 200] /AP << /N 7 0 R >> >>",
        form_xobject($content, 200, 200, "/Resources << $resources >> "),
        ...$extra,
    ], pageExtra: ['/Annots [6 0 R]', '', '']);
}

/** A Stamp (object 6) whose normal appearance has the states $first (object 7) and B (object 8), with $state choosing one. */
function states_pdf(string $state, string $a, string $b, string $resources = '', string $first = 'A'): string
{
    return nav_pdf(extra: [
        "<< /Type /Annot /Subtype /Stamp /Rect [0 0 200 200] $state /AP << /N << /$first 7 0 R /B 8 0 R >> >> >>",
        form_xobject($a, 200, 200),
        form_xobject($b, 200, 200, "/Resources << $resources >> "),
    ], pageExtra: ['/Annots [6 0 R]', '', '']);
}

function attach_pdf(string $names, array $extra = [], string $catalog = ''): string
{
    return nav_pdf("/Names << /EmbeddedFiles << /Names [$names] >> >> $catalog", $extra);
}

function file_spec(string $name, int $stream, string $more = ''): string
{
    return "<< /Type /Filespec /F ($name) /UF ($name) /EF << /F $stream 0 R >> $more >>";
}

function font_pdf(string $baseFont): string
{
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 300] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
        stream_obj("BT /F1 100 Tf 100 100 Td (A) Tj ET"),
        "<< /Type /Font /Subtype /TrueType /BaseFont /$baseFont >>",
    ]);
}

function to_unicode_cmap(array $map): string
{
    $chars = '';
    foreach ($map as $code => $cp) {
        $chars .= sprintf("<%04X> <%04X>\n", $code, $cp);
    }
    return "/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n/CMapName /Test def\n/CMapType 2 def\n"
        . "1 begincodespacerange\n<0000> <FFFF>\nendcodespacerange\n"
        . count($map) . " beginbfchar\n{$chars}endbfchar\nendcmap\nend\nend\n";
}

function js_pdf(string $names, array $extra): string
{
    return nav_pdf("/Names << /JavaScript << /Names [$names] >> >>", $extra);
}

function xfa_pdf(string $xfa, array $streams): string
{
    return build_pdf([
        "<< /Type /Catalog /Pages 2 0 R /AcroForm << /Fields [] /XFA $xfa >> >>",
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] >>',
        ...$streams,
    ]);
}

function letters_pdf(int $n = 4): string
{
    $kids = [];
    for ($i = 0; $i < $n; $i++) {
        $kids[] = (4 + 2 * $i) . ' 0 R';
    }
    return tree_pdf($n, implode(' ', $kids), $n);
}

function tree_pdf(int $letters, string $kids, int $count, array $extra = [], string $resources = '', ?string $content = null): string
{
    $objs = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        "<< /Type /Pages /Kids [$kids] /Count $count >>",
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];
    for ($i = 0; $i < $letters; $i++) {
        $objs[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R >> $resources>> /Contents "
            . (5 + 2 * $i) . ' 0 R >>';
        $objs[] = stream_obj($content ?? 'BT /F1 24 Tf 72 700 Td (' . chr(65 + $i) . ') Tj ET');
    }
    return build_pdf(array_merge($objs, $extra));
}

/** @param array<array{string, int}> $nodes */
function nodes_pdf(array $nodes, string $root = '', bool $pageResources = true, string $font = 'Helvetica'): string
{
    $objs = ['<< /Type /Catalog /Pages 2 0 R >>', '', "<< /Type /Font /Subtype /Type1 /BaseFont /$font >>"];
    $kids = [];
    $letter = 0;
    foreach ($nodes as [$attributes, $count]) {
        $node = count($objs) + 1;
        $kids[] = "$node 0 R";
        $objs[] = '';
        $pages = [];
        for ($i = 0; $i < $count; $i++) {
            $pages[] = (count($objs) + 1) . ' 0 R';
            $objs[] = "<< /Type /Page /Parent $node 0 R " . ($pageResources ? '/Resources << /Font << /F1 3 0 R >> >> ' : '')
                . '/Contents ' . (count($objs) + 2) . ' 0 R >>';
            $objs[] = stream_obj('BT /F1 24 Tf 10 10 Td (' . chr(65 + $letter++) . ') Tj ET');
        }
        $objs[$node - 1] = '<< /Type /Pages /Parent 2 0 R /Kids [' . implode(' ', $pages) . "] /Count $count $attributes >>";
    }
    $objs[1] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . "] /Count $letter $root >>";
    return build_pdf($objs);
}

function untyped_pdf(string $type = ''): string
{
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 /MediaBox [0 0 300 400] /Rotate 90 >>',
        "<< $type /Parent 2 0 R /Resources << /Font << /F1 5 0 R >> >> /Contents 6 0 R >>",
        '<< /Parent 2 0 R /Rotate 180 /Resources << /Font << /F1 5 0 R >> >> /Contents 7 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        stream_obj('BT /F1 24 Tf 10 10 Td (A) Tj ET'),
        stream_obj('BT /F1 24 Tf 10 10 Td (B) Tj ET'),
    ]);
}

function order(Pdfium\Document $doc): string
{
    $s = '';
    for ($i = 0; $i < $doc->pageCount(); $i++) {
        try { $s .= trim($doc->page($i)->text()) ?: '_'; } catch (Pdfium\FormatException) { $s .= '!'; }
    }
    return $s;
}

function twice_pdf(): string
{
    return tree_pdf(3, '4 0 R 6 0 R 4 0 R', 3);
}

/** tree_pdf() whose second kid (object 10) is a Pages node listing the root again; $extra starts at object 11. */
function loop_pdf(array $extra = [], string $resources = '', ?string $content = null): string
{
    return tree_pdf(3, '4 0 R 10 0 R', 5, ['<< /Type /Pages /Parent 2 0 R /Kids [6 0 R 2 0 R 8 0 R] /Count 3 >>', ...$extra], $resources, $content);
}

function liar_pdf(int $count): string
{
    return tree_pdf(3, '4 0 R 6 0 R 8 0 R', $count);
}

function boxes_pdf(): string
{
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R 4 0 R 5 0 R] /Count 3 /MediaBox [0 0 612 792] /CropBox [10 10 600 780] /Rotate 90 >>',
        '<< /Type /Page /Parent 2 0 R >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 400] /CropBox [20 30 280 370] /BleedBox [1 2 3 4] /TrimBox [5 6 7 8] /ArtBox [9 10 11 12] >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 400] /CropBox [110 60 10 10] >>',
    ]);
}

function sig_pdf(string $fields, array $extra = []): string
{
    return nav_pdf("/AcroForm << /Fields [$fields] /SigFlags 3 >>", $extra);
}

function sig_field(string $value): string
{
    return "<< /FT /Sig /T (Sig) /V $value >>";
}

function echo_outcome(callable $f): void
{
    try {
        $f();
        echo "no exception\n";
    } catch (Throwable $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}

function color(?Pdfium\Color $c): string
{
    return $c ? "$c->red,$c->green,$c->blue,$c->alpha" : 'null';
}

function point(Pdfium\Point $p): string
{
    return "$p->x,$p->y";
}

function quad(Pdfium\Quad $q): string
{
    return "$q->x1 $q->y1 $q->x2 $q->y2 $q->x3 $q->y3 $q->x4 $q->y4";
}

function rect(Pdfium\Rect $r): string
{
    return implode(' ', array_map(fn($v) => round($v, 3), [$r->left, $r->bottom, $r->right, $r->top]));
}

function words(Pdfium\Page $page): string
{
    return implode(' ', preg_split('/\s+/', trim($page->text())));
}

function first_char_at(Pdfium\Page $page): string
{
    $c = $page->textPage()->chars()[0];
    return round($c->x, 2) . ',' . round($c->y, 2);
}

function form_pdf(array $fields, array $extra = [], array $page2Annots = []): string
{
    $objs = $fields + $extra;
    $annots = [];
    $roots = [];
    ksort($objs);
    foreach ($objs as $n => $body) {
        $widget = str_contains($body, '/Subtype /Widget');
        if ($widget && in_array($n, $page2Annots, true)) {
            continue;
        }
        if ($widget || str_contains($body, '/Subtype /Link')) {
            $annots[] = "$n 0 R";
        }
        if (isset($fields[$n]) && !str_contains($body, '/Parent')) {
            $roots[] = "$n 0 R";
        }
    }
    $p2 = implode(' ', array_map(fn($n) => "$n 0 R", $page2Annots));
    $all = [
        1 => '<< /Type /Catalog /Pages 2 0 R /AcroForm 4 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R 6 0 R] /Count 2 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Annots [' . implode(' ', $annots) . '] >>',
        4 => '<< /Fields [' . implode(' ', $roots) . '] /DA (/Helv 12 Tf 0 g) /DR << /Font << /Helv 5 0 R >> >> >>',
        5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        6 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Annots [$p2] >>",
    ];
    $objs = $extra + $fields + $all;
    $list = [];
    for ($i = 1, $max = max(array_keys($objs)); $i <= $max; $i++) {
        $list[] = $objs[$i] ?? 'null';
    }
    return build_pdf($list);
}

/** The document's bytes with the trailing /ID array stripped, so saves that differ only in it compare equal. */
function pdf_saved(Pdfium\Document $doc): string
{
    $s = $doc->toString();
    $i = strrpos($s, '/ID');
    return substr($s, 0, $i) . substr($s, strpos($s, ']', $i) + 1);
}

/** A Color whose components were never set, as if made without its constructor. */
function unset_color(): Pdfium\Color
{
    return (new ReflectionClass(Pdfium\Color::class))->newInstanceWithoutConstructor();
}

/** A Color with an out-of-range component, as if unserialised from hostile data. */
function out_of_range_color(): Pdfium\Color
{
    return unserialize('O:12:"Pdfium\Color":4:{s:3:"red";i:300;s:5:"green";i:0;s:4:"blue";i:0;s:5:"alpha";i:255;}');
}

const HELVETICA = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
const SHADING_RESOURCES = '/Shading << /Sh1 << /ShadingType 2 /ColorSpace /DeviceRGB /Coords [0 0 100 0] '
    . '/Function << /FunctionType 2 /Domain [0 1] /C0 [1 0 0] /C1 [0 0 1] /N 1 >> >> >>';

/** $xobjects are numbered from object 6 in the order given, so a form's resources can name another as N 0 R. */
function objects_pdf(string $content, array $xobjects = [], string $resources = ''): string
{
    $names = '';
    $extra = [];
    foreach ($xobjects as $name => $xobject) {
        $names .= "/$name " . (count($extra) + 6) . ' 0 R ';
        $extra[] = is_array($xobject)
            ? form_xobject($xobject[0], 100, 100, "/Resources << $xobject[1] >> ")
            : $xobject;
    }
    if ($names !== '') {
        $resources .= " /XObject << $names>>";
    }
    return page_pdf(612, 792, $content, $resources, $extra);
}

function content_streams_pdf(array $streams, string $resources = '', array $extra = []): string
{
    $refs = implode(' ', array_map(fn($i) => ($i + 4) . ' 0 R', array_keys($streams)));
    return build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Resources << $resources >> /Contents [$refs] >>",
        ...array_map('stream_obj', $streams),
        ...$extra,
    ]);
}

function page_objects(string $content): array
{
    return Pdfium\Document::fromString(objects_pdf($content))->page(0)->objects();
}

function mark_calls(Pdfium\ContentMark $m): array
{
    return [
        'name' => fn() => $m->name(),
        'params' => fn() => $m->params(),
        'blobParam' => fn() => $m->blobParam('S'),
        'setParam' => fn() => $m->setParam('S', 'x'),
        'setBlobParam' => fn() => $m->setBlobParam('S', 'x'),
        'removeParam' => fn() => $m->removeParam('S'),
    ];
}

function image_xobject(
    string $data = "\xff\x00\x00",
    int $w = 1,
    int $h = 1,
    string $cs = '/DeviceRGB',
    int $bpc = 8,
    string $extra = '',
): string {
    return stream_obj($data, "/Type /XObject /Subtype /Image /Width $w /Height $h /ColorSpace $cs /BitsPerComponent $bpc $extra");
}

function image_mask(string $data = "\xa0", int $w = 2, int $h = 1): string
{
    return stream_obj($data, "/Type /XObject /Subtype /Image /Width $w /Height $h /ImageMask true /BitsPerComponent 1 ");
}

function icc_profile(int $padTo = 0): string
{
    $xyz = fn(int $x, int $y, int $z) => "XYZ \0\0\0\0" . pack('NNN', $x, $y, $z);
    $curv = "curv\0\0\0\0\0\0\0\0";
    $descText = "s\0";
    $desc = "desc\0\0\0\0" . pack('N', strlen($descText)) . $descText . str_repeat("\0", 80);
    $cprt = "text\0\0\0\0c\0";
    $tags = [
        'desc' => $desc,
        'cprt' => $cprt,
        'wtpt' => $xyz(0x0000f6d6, 0x00010000, 0x0000d32d),
        'rXYZ' => $xyz(0x00006fa2, 0x000038f5, 0x00000390),
        'gXYZ' => $xyz(0x00006299, 0x0000b785, 0x000018da),
        'bXYZ' => $xyz(0x000024a0, 0x00000f84, 0x0000b6cf),
        'rTRC' => $curv,
        'gTRC' => $curv,
        'bTRC' => $curv,
    ];
    $headerLen = 128;
    $offset = $headerLen + 4 + count($tags) * 12;
    $table = pack('N', count($tags));
    $body = '';
    foreach ($tags as $sig => $data) {
        $pad = (4 - (strlen($data) % 4)) % 4;
        $table .= $sig . pack('NN', $offset, strlen($data));
        $body .= $data . str_repeat("\0", $pad);
        $offset += strlen($data) + $pad;
    }
    $icc = str_repeat("\0", $headerLen) . $table . $body;
    if ($padTo > strlen($icc)) {
        $icc .= str_repeat("\0", $padTo - strlen($icc));
    }
    $icc = substr_replace($icc, pack('N', strlen($icc)), 0, 4);
    $icc = substr_replace($icc, pack('N', 0x02100000), 8, 4);
    $icc = substr_replace($icc, 'mntr', 12, 4);
    $icc = substr_replace($icc, 'RGB ', 16, 4);
    $icc = substr_replace($icc, 'XYZ ', 20, 4);
    $icc = substr_replace($icc, 'acsp', 36, 4);
    $icc = substr_replace($icc, pack('NNN', 0x0000f6d6, 0x00010000, 0x0000d32d), 68, 12);
    return $icc;
}

function every_object_pdf(string $formContent = '0 0 1 rg 0 0 10 10 re f'): string
{
    $content = <<<'PDF'
    q 1 0 0 rg 10 20 30 40 re f Q
    BT /F1 12 Tf 100 700 Td (Hi) Tj ET
    q 50 0 0 50 200 200 cm /Im1 Do Q
    /Sh1 sh
    q 2 0 0 2 300 300 cm /Fm1 Do Q
    PDF;
    return objects_pdf($content, ['Fm1' => [$formContent, ''], 'Im1' => image_xobject()], SHADING_RESOURCES);
}

// Each object of $parent, nested form XObjects indented under theirs: class and bottom-left corner.
function types(Pdfium\Page|Pdfium\FormXObject $parent, string $indent = ''): string
{
    $out = '';
    foreach ($parent->objects() as $o) {
        $b = $o->bounds();
        $out .= sprintf("%s%s %g %g\n", $indent, (new ReflectionClass($o))->getShortName(), $b->left, $b->bottom);
        if ($o instanceof Pdfium\FormXObject) {
            $out .= types($o, "$indent  ");
        }
    }
    return $out;
}

function lefts(Pdfium\Page $page): string
{
    return implode(',', array_map(fn($o) => $o->bounds()->left, $page->objects()));
}

// The decoded stream of the first page's /Contents, when it is a single stream.
function page_stream(string $pdf): string
{
    preg_match('/\/Contents (\d+) 0 R/', $pdf, $ref);
    preg_match('/(?:^|\n)' . $ref[1] . ' 0 obj\s*<<.*?>>\s*stream\r?\n(.*?)\r?\nendstream/s', $pdf, $m);
    $plain = @gzuncompress($m[1]);
    return $plain === false ? $m[1] : $plain;
}

function edit_and_save(string $pdf): string
{
    $doc = Pdfium\Document::fromString($pdf);
    $doc->page(0)->object(0)->setFillColor(new Pdfium\Color(0, 255, 0));
    return $doc->toString();
}

// toString() twice: a refused write-back leaves the page edited.
function try_every_write_back(Pdfium\Document $doc, Pdfium\Page $page, string $tmp): void
{
    $page->object(0)->setFillColor(new Pdfium\Color(0, 255, 0));
    echo_outcome(fn() => $doc->toString());
    echo_outcome(fn() => $doc->toString());
    echo_outcome(fn() => $doc->save($tmp));
    var_dump(file_exists($tmp));
    echo_outcome(fn() => $doc->extractPages([0]));
    echo_outcome(fn() => $doc->nUp(612, 792, 2, 1));
    echo_outcome(fn() => Pdfium\Document::merge([$doc]));
    echo_outcome(fn() => Pdfium\Document::create()->insertPages($doc));
    echo_outcome(fn() => $page->flatten());
    echo 'still edited: ', color($page->object(0)->fillColor()), "\n";
}

/** @return array{0:int,1:int,2:int,3:int} */
function rgba_tuple(Pdfium\Bitmap $bmp, int $x, int $y): array
{
    $off = ($y * $bmp->stride()) + $x * 4;
    $px = unpack('Cb/Cg/Cr/Ca', substr($bmp->pixels(), $off, 4));
    return [$px['r'], $px['g'], $px['b'], $px['a']];
}

function pixel_rgba(Pdfium\Bitmap $bmp, int $x, int $y): string
{
    return implode(',', rgba_tuple($bmp, $x, $y));
}

function fmt_pt(?Pdfium\Point $p): string
{
    return $p === null ? 'null' : "($p->x,$p->y)";
}

function dump_segments(array $segments, string $indent = '  '): void
{
    foreach ($segments as $s) {
        printf(
            "%s%s %s c1=%s c2=%s closes=%s\n",
            $indent,
            $s->type->name,
            fmt_pt($s->point),
            fmt_pt($s->control1),
            fmt_pt($s->control2),
            $s->closes ? 'true' : 'false',
        );
    }
}

function dump_path(Pdfium\PathObject $p): void
{
    echo 'mode=', $p->fillMode()->name, ' stroked=', $p->isStroked() ? 'true' : 'false', "\n";
    dump_segments($p->segments());
}

function check_all_methods_covered(string $class, array $calls): void
{
    $methods = [];
    foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if ($method->getDeclaringClass()->getName() === $class && !$method->isStatic() && !$method->isConstructor()) {
            $methods[] = $method->getName();
        }
    }
    $missing = array_values(array_diff($methods, array_keys($calls)));
    echo substr(strrchr($class, '\\'), 1), ' not called: ', json_encode($missing), "\n";
}

function assert_all_throw(string $label, array $calls): void
{
    $messages = [];
    foreach ($calls as $name => $fn) {
        try {
            $fn();
            $messages[] = "$name did not throw";
        } catch (Pdfium\PdfiumException $e) {
            $messages[] = $e->getMessage();
        }
    }
    echo "$label: ", implode(' | ', array_unique($messages)), "\n";
}

function expect_throws(string $label, string $class, callable $fn, ?string $substr = null): void
{
    try {
        $fn();
        echo "$label: did not throw\n";
    } catch (Throwable $e) {
        $ok = $e instanceof $class && ($substr === null || str_contains($e->getMessage(), $substr));
        echo "$label: ", $ok ? 'ok' : $e::class . ': ' . $e->getMessage(), "\n";
    }
}

function font_file(string $name = 'PdfiumTestText.ttf'): string
{
    return file_get_contents(__DIR__ . "/fixtures/fonts/$name");
}

function text_object(Pdfium\Document $doc, Pdfium\Font $font, string|array $content, float $x, float $y, float $size = 20.0): Pdfium\TextObject
{
    $text = Pdfium\TextObject::create($doc, $font, $size);
    is_array($content) ? $text->setCharcodes($content) : $text->setText($content);
    $text->setMatrix(new Pdfium\Matrix(1, 0, 0, 1, $x, $y));
    return $text;
}

function image_object(Pdfium\Document $doc, Pdfium\Bitmap $bitmap, float $x, float $y, float $side = 40): Pdfium\ImageObject
{
    $image = Pdfium\ImageObject::create($doc);
    $image->setBitmap($bitmap);
    $image->setMatrix(new Pdfium\Matrix($side, 0, 0, $side, $x, $y));
    return $image;
}

/** Adds $content to the page, 20 points from the left: a string as text, an array as character codes. */
function add_text(Pdfium\Document $doc, Pdfium\Page $page, Pdfium\Font $font, string|array $content, float $y, float $size = 20.0): Pdfium\TextObject
{
    $page->insertObject($text = text_object($doc, $font, $content, 20, $y, $size));
    return $text;
}

function square(float $x, float $y, Pdfium\Color $c, float $side = 20): Pdfium\PathObject
{
    $o = Pdfium\PathObject::fromRect(new Pdfium\Rect($x, $y, $x + $side, $y + $side));
    $o->setDrawMode(Pdfium\FillMode::Winding, false);
    $o->setFillColor($c);
    return $o;
}

function reopen(Pdfium\Document $doc, bool $subset = false): Pdfium\Document
{
    return Pdfium\Document::fromString($doc->toString(subsetFonts: $subset));
}

function expect_oom(
    string $label,
    callable $fn,
    string $what,
    int $headroom = 4 << 20,
    ?string $pattern = null,
    string $match = 'MemoryException',
): void {
    $old = ini_get('memory_limit');
    gc_mem_caches();
    ini_set('memory_limit', (string) (memory_get_usage(true) + $headroom));
    try {
        $fn();
        echo "$label: did not throw\n";
    } catch (Pdfium\MemoryException $e) {
        $msg = $e->getMessage();
        $ok = str_contains($msg, "exhausted $what") && ($pattern === null || preg_match($pattern, $msg) === 1);
        echo "$label: ", $ok ? $match : $msg, "\n";
    } finally {
        ini_set('memory_limit', $old);
    }
}
