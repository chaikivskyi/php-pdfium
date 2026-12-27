#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include "zend_exceptions.h"

// Edited pages are written to their content stream before saving, flattening or copying pages. Until
// then the Document holds a ref on the page handle, so dropping the Page does not lose the edits.

ZEND_TLS int failure_page;
ZEND_TLS const char *failure_lost;

static bool edited_elsewhere(const pdfium_page_handle *ph)
{
	pdfium_page_handle *edited = pdfium_page_edited_copy(ph->h, ph->index);

	return edited && edited != ph;
}

static bool page_edit_refused(const pdfium_page_handle *ph)
{
	return ph->outdated || edited_elsewhere(ph);
}

static void page_edit_refused_throw(const pdfium_page_handle *ph)
{
	if (ph->outdated) {
		zend_throw_exception_ex(pdfium_ce_exception, 0,
			"Page %d was written through another Page since this one was loaded: call Document::page() "
			"again",
			ph->index);
	} else {
		zend_throw_exception_ex(pdfium_ce_exception, 0,
			"Page %d has edits through another Page: edit it through that one, or save first", ph->index);
	}
}

static void page_outdate_others(pdfium_page_handle *ph)
{
	for (pdfium_page_handle *other = ph->h->pages; other; other = other->next) {
		if (other != ph && pdfium_page_placed_at(other, ph->index)) {
			other->outdated = true;
		}
	}
}

bool pdfium_page_edit_enter(pdfium_page_handle *ph)
{
	if (!pdfium_page_usable(ph) || !pdfium_enter() || !pdfium_page_check_unreplaced(ph)) {
		return false;
	}
	if (page_edit_refused(ph)) {
		pdfium_leave();
		page_edit_refused_throw(ph);
		return false;
	}
	return true;
}

bool pdfium_page_prepare_rewrite(pdfium_page_handle *ph)
{
	if (page_edit_refused(ph)) {
		pdfium_leave();
		page_edit_refused_throw(ph);
		return false;
	}
	if (!pdfium_page_write_back(ph)) {
		pdfium_leave();
		pdfium_write_back_fail(ph->h, "");
		return false;
	}
	return true;
}

FPDF_PAGE pdfium_page_reload(pdfium_page_handle *ph)
{
	page_outdate_others(ph);
	ph->outdated = true;
	return FPDF_LoadPage(ph->h->doc, ph->index);
}

void pdfium_page_mark_dirty(pdfium_page_handle *ph)
{
	ph->dirty = true;
	if (!ph->held && ph->h->document_alive) {
		pdfium_page_handle_addref(ph);
		ph->held = true;
	}
}

// fills and strokes say what obj paints: objects inherit colour state they do not use. A tile PDFium cannot
// render (empty /BBox) is missed and written as the light grey PDFium reports.
static bool paints_tiling_pattern(FPDF_DOCUMENT doc, FPDF_PAGEOBJECT obj, bool fills, bool strokes)
{
	FPDF_BITMAP tile;

	if (fills && (tile = FPDFPageObj_GetRenderedFillPattern(doc, obj))) {
		FPDFBitmap_Destroy(tile);
		return true;
	}
	if (strokes && (tile = FPDFPageObj_GetRenderedStrokePattern(doc, obj))) {
		FPDFBitmap_Destroy(tile);
		return true;
	}
	return false;
}

// FPDFPage_GenerateContent (chromium/8125) drops shadings, Type 3 text, text clips and tiling patterns.
// Form XObject streams are not rewritten, so they do not count.
const char *pdfium_object_lost_on_rewrite(FPDF_DOCUMENT doc, FPDF_PAGE page, FPDF_PAGEOBJECT obj)
{
	switch (FPDFPageObj_GetType(obj)) {
	case FPDF_PAGEOBJ_SHADING:
		return "shading objects";
	case FPDF_PAGEOBJ_TEXT: {
		// No call names the font type: only a Type 3 font is embedded with no font data.
		FPDF_FONT font = FPDFTextObj_GetFont(obj);
		size_t len;

		if (font && FPDFFont_GetIsEmbedded(font) == 1 && FPDFFont_GetFontData(font, NULL, 0, &len) && len == 0) {
			return "Type 3 text";
		}
		FPDF_TEXT_RENDERMODE mode = FPDFTextObj_GetTextRenderMode(obj);

		if (mode >= FPDF_TEXTRENDERMODE_FILL_CLIP && mode <= FPDF_TEXTRENDERMODE_CLIP) {
			return "clipping text";
		}
		bool fills = mode == FPDF_TEXTRENDERMODE_FILL || mode == FPDF_TEXTRENDERMODE_FILL_STROKE;
		bool strokes = mode == FPDF_TEXTRENDERMODE_STROKE || mode == FPDF_TEXTRENDERMODE_FILL_STROKE;

		if (paints_tiling_pattern(doc, obj, fills, strokes)) {
			return "tiling pattern colours";
		}
		break;
	}
	case FPDF_PAGEOBJ_PATH: {
		int fillmode;
		FPDF_BOOL stroke;

		if (FPDFPath_GetDrawMode(obj, &fillmode, &stroke) &&
			paints_tiling_pattern(doc, obj, fillmode != FPDF_FILLMODE_NONE, stroke)) {
			return "tiling pattern colours";
		}
		break;
	}
	case FPDF_PAGEOBJ_IMAGE: {
		// Only an image mask (1 bit, no colour space) paints with the fill colour.
		FPDF_IMAGEOBJ_METADATA meta;

		if (FPDFImageObj_GetImageMetadata(obj, page, &meta) && meta.colorspace == FPDF_COLORSPACE_UNKNOWN &&
			meta.bits_per_pixel == 1 && paints_tiling_pattern(doc, obj, true, false)) {
			return "tiling pattern colours";
		}
		break;
	}
	default:
		break;
	}
	return NULL;
}

// Inactive objects are not written, so they do not count.
static const char *lost_on_write_back(FPDF_DOCUMENT doc, FPDF_PAGE page)
{
	int count = FPDFPage_CountObjects(page);

	for (int i = 0; i < count; i++) {
		FPDF_PAGEOBJECT obj = FPDFPage_GetObject(page, i);
		FPDF_BOOL active;

		if (FPDFPageObj_GetIsActive(obj, &active) && !active) {
			continue;
		}
		const char *lost = pdfium_object_lost_on_rewrite(doc, page, obj);

		if (lost) {
			return lost;
		}
	}
	return NULL;
}

// FPDFPage_GenerateContent (chromium/8125) writes non-RGB/Gray colours as black, and no call names an
// object's colour space, so every colour is reset to the RGB PDFium reports.
bool pdfium_object_colors_to_rgb(FPDF_PAGEOBJECT obj)
{
	unsigned int r, g, b, a;

	if (FPDFPageObj_GetFillColor(obj, &r, &g, &b, &a) && !FPDFPageObj_SetFillColor(obj, r, g, b, a)) {
		return false;
	}
	return !FPDFPageObj_GetStrokeColor(obj, &r, &g, &b, &a) || FPDFPageObj_SetStrokeColor(obj, r, g, b, a);
}

static bool colors_to_rgb(FPDF_PAGE page)
{
	int count = FPDFPage_CountObjects(page);

	for (int i = 0; i < count; i++) {
		if (!pdfium_object_colors_to_rgb(FPDFPage_GetObject(page, i))) {
			return false;
		}
	}
	return true;
}

// Call inside pdfium_enter(). Keeps the hold: drop it with pdfium_doc_drop_holds() after leaving, as
// releasing a page handle can close the page, which enters PDFium.
bool pdfium_page_write_back(pdfium_page_handle *ph)
{
	ZEND_ASSERT(ph->page || !ph->dirty);
	if (!ph->dirty || !ph->page) {
		return true;
	}
	const char *lost = lost_on_write_back(ph->h->doc, ph->page);
	failure_page = ph->index;
	failure_lost = lost;
	if (lost) {
		return false;
	}
	if (!colors_to_rgb(ph->page) || !FPDFPage_GenerateContent(ph->page)) {
		return false;
	}
	ph->dirty = false;
	page_outdate_others(ph);
	return true;
}

static bool page_listed(const pdfium_page_handle *ph, const int *indexes, uint32_t n)
{
	for (uint32_t i = 0; i < n; i++) {
		if (indexes[i] == ph->index) {
			return true;
		}
	}
	return false;
}

// indexes NULL means every page; a copy writes only the pages it copies, so others cannot refuse it.
bool pdfium_doc_write_back(pdfium_doc_handle *h, const int *indexes, uint32_t n)
{
	for (pdfium_page_handle *ph = h->pages; ph; ph = ph->next) {
		if ((!indexes || page_listed(ph, indexes, n)) && !pdfium_page_write_back(ph)) {
			return false;
		}
	}
	return true;
}

void pdfium_write_back_fail(pdfium_doc_handle *h, const char *of)
{
	pdfium_doc_drop_holds(h, false);
	if (failure_lost) {
		zend_throw_exception_ex(pdfium_ce_unsupported_exception, 0, "Cannot write page %d%s: PDFium would drop its %s",
			failure_page, of, failure_lost);
	} else {
		zend_throw_exception_ex(pdfium_ce_exception, 0, "Cannot write the content of page %d%s", failure_page, of);
	}
}

// Call outside pdfium_enter(): releasing a handle can close its page.
void pdfium_doc_drop_holds(pdfium_doc_handle *h, bool dirty_too)
{
	pdfium_page_handle *next;

	for (pdfium_page_handle *ph = h->pages; ph; ph = next) {
		next = ph->next;
		if (ph->held && (dirty_too || !ph->dirty)) {
			ph->held = false;
			pdfium_page_handle_release(ph);
		}
	}
}
