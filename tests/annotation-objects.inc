<?php

use Pdfium\{Annotation, Document, Font, FontType, Page, PathObject, Point, Rect, TextObject};

const RED_SQUARE = '1 0 0 rg 280 280 20 20 re f';
const GREEN_SQUARE = '0 1 0 rg 400 400 20 20 re f';
const SAY = 'BT /F1 5 Tf (TOPSECRET) Tj ET';

function sample_text(Document $doc): TextObject
{
    return text_object($doc, Font::load($doc, font_file(), FontType::TrueType), 'xyz', 110, 250);
}

/** Makes PDFium rewrite the page, with an object that draws nothing. */
function rewrite_page(Page $page): void
{
    $page->insertObject(PathObject::fromRect(new Rect(0, 0, 1, 1)));
}

/** A Stamp from another tool whose appearance has no /Resources, as objects $n and $n + 1. */
function foreign_stamp(int $n, string $content = RED_SQUARE, string $dict = ''): array
{
    return [
        '<< /Type /Annot /Subtype /Stamp /Rect [100 100 300 300] /AP << /N ' . ($n + 1) . ' 0 R >> >>',
        stream_obj($content, "/Type /XObject /Subtype /Form /BBox [100 100 300 300] $dict"),
    ];
}

/** An annotation of the first page to append to, made in one of several ways. */
function annotation_from(Document $doc, string $kind): Annotation
{
    $page = $doc->page(0);
    if ($kind === 'another tool') {
        return $page->annotation(0);
    }
    $a = $page->addAnnotation($kind === 'rendered Ink' ? 'Ink' : 'Stamp', new Rect(100, 100, 300, 300));
    if ($kind === 'rendered Ink') {
        $a->addInkStroke([new Point(110, 280), new Point(290, 290)]);
        $page->render(72);
    } elseif ($kind !== 'appendObject() only') {
        $a->setAppearance(RED_SQUARE);
        if ($kind === 'clearAppearance() first') {
            $a->clearAppearance();
            $a = $page->annotation(0);
        }
    }
    return $a;
}

/** Three pages: two with the /Resources in $res (or in $pages, inherited), and one that draws SAY in a form; $extra starts at object 11. */
function three_pages(string $res, array $extra = [], string $annots = '', string $pages = '',
    string $contents = '/Contents 5 0 R', string $second = '/Contents 5 0 R'): Document
{
    return Document::fromString(build_pdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        "<< /Type /Pages /Kids [3 0 R 4 0 R 7 0 R] /Count 3 $pages >>",
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] $res $contents $annots >>",
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] $res $second >>",
        stream_obj(GREEN_SQUARE),
        '<< /Font << /F1 9 0 R >> >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 8 0 R /Resources << /XObject << /Fm1 10 0 R >> >> >>',
        stream_obj('/Fm1 Do'),
        HELVETICA,
        form_xobject(SAY, 100, 100, '/Resources << /Font << /F1 9 0 R >> >> '),
        ...$extra,
    ]));
}
