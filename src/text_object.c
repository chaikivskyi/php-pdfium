#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include <fpdf_text.h>
#include "zend_enum.h"
#include "zend_exceptions.h"

#define HYPHEN_MARK 0x0002

static const char *const text_render_mode_cases[] = {
	"Unknown",
	"Fill",
	"Stroke",
	"FillStroke",
	"Invisible",
	"FillClip",
	"StrokeClip",
	"FillStrokeClip",
	"Clip",
};

static bool is_special_mark(unsigned short u)
{
	return u == PDFIUM_UNMAPPED_MARK || u == HYPHEN_MARK;
}

static size_t normalize_special_marks(FPDF_TEXTPAGE tp, FPDF_PAGEOBJECT obj, unsigned short *units, size_t n)
{
	int chars = FPDFText_CountChars(tp);
	int c = 0;
	bool missing_unmapped = false, missing_hyphen = false;
	size_t kept = 0;

	for (size_t i = 0; i < n; i++) {
		unsigned short u = units[i];

		if (!is_special_mark(u)) {
			units[kept++] = u;
			continue;
		}
		bool *missing = u == PDFIUM_UNMAPPED_MARK ? &missing_unmapped : &missing_hyphen;

		if (*missing) {
			continue;
		}
		int scan = c;

		while (scan < chars && (FPDFText_GetTextObject(tp, scan) != obj || FPDFText_GetUnicode(tp, scan) != u)) {
			scan++;
		}
		if (scan < chars) {
			if (FPDFText_IsHyphen(tp, scan) == 1) {
				units[kept++] = '-';
			}
			c = scan + 1;
		} else {
			*missing = true;
		}
	}
	return kept;
}

ZEND_METHOD(Pdfium_TextObject, text)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	pdfium_page_handle *ph = pdfium_object_record_page(r);

	if (!ph) {
		pdfium_leave();
		zend_throw_exception(pdfium_ce_exception, "Cannot read the text of a detached text object", 0);
		RETURN_THROWS();
	}
	FPDF_TEXTPAGE tp = pdfium_page_text_cache(ph);

	if (!tp) {
		pdfium_leave();
		zend_throw_exception(pdfium_ce_format_exception, "Cannot load page text", 0);
		RETURN_THROWS();
	}
	unsigned long bytes = FPDFTextObj_GetText(r->obj, tp, NULL, 0);

	if (bytes <= 2) {
		pdfium_leave();
		RETURN_EMPTY_STRING();
	}
	if ((size_t) bytes > SIZE_MAX / 4 ||
		!pdfium_memory_fits(sizeof(zend_string) + (size_t) bytes + ((size_t) bytes / 2) * 3)) {
		pdfium_leave();
		pdfium_memory_throw("reading the text object's text");
		RETURN_THROWS();
	}
	unsigned short *units = emalloc(bytes);
	unsigned long got = FPDFTextObj_GetText(r->obj, tp, units, bytes);
	size_t count = got <= bytes ? got / 2 : 0, n = 0;
	bool has_special_mark = false;

	while (n < count && units[n]) {
		has_special_mark = has_special_mark || is_special_mark(units[n]);
		n++;
	}
	size_t kept = has_special_mark ? normalize_special_marks(tp, r->obj, units, n) : n;

	pdfium_leave();
	if (!kept) {
		efree(units);
		RETURN_EMPTY_STRING();
	}
	zend_string *out = pdfium_utf16le_to_utf8(units, kept);

	efree(units);
	RETURN_STR(out);
}

ZEND_METHOD(Pdfium_TextObject, fontSize)
{
	float size = 0.0f;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	bool ok = FPDFTextObj_GetFontSize(r->obj, &size);

	pdfium_leave();
	if (!ok || !zend_finite(size)) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot read the text object's font size", 0);
		RETURN_THROWS();
	}
	RETURN_DOUBLE(pdfium_points(size));
}

ZEND_METHOD(Pdfium_TextObject, renderMode)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	FPDF_TEXT_RENDERMODE mode = FPDFTextObj_GetTextRenderMode(r->obj);

	pdfium_leave();
	int idx = mode >= 0 && mode <= FPDF_TEXTRENDERMODE_LAST ? mode + 1 : 0;

	RETURN_OBJ_COPY(zend_enum_get_case_cstr(pdfium_ce_text_render_mode, text_render_mode_cases[idx]));
}

ZEND_METHOD(Pdfium_TextObject, renderedBitmap)
{
	double scale = 1.0;

	ZEND_PARSE_PARAMETERS_START(0, 1)
	Z_PARAM_OPTIONAL
	Z_PARAM_DOUBLE(scale)
	ZEND_PARSE_PARAMETERS_END();

	if (!zend_finite(scale) || scale <= 0.0 || !pdfium_fits_float(scale) || (float) scale <= 0.0f) {
		zend_argument_value_error(1, "must be finite, greater than 0, and fit in a 32-bit float without rounding to 0");
		RETURN_THROWS();
	}
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	if (!r->h) {
		pdfium_leave();
		RETURN_NULL();
	}
	float left, bottom, right, top;

	if (FPDFPageObj_GetBounds(r->obj, &left, &bottom, &right, &top) && zend_finite(left) && zend_finite(bottom) &&
		zend_finite(right) && zend_finite(top)) {
		int w = 0, h = 0;
		pdfium_scale_status status = pdfium_bitmap_scaled_bounds_check(left, bottom, right, top, (float) scale, &w, &h);

		if (status != PDFIUM_SCALE_OK) {
			pdfium_leave();
			pdfium_bitmap_scaled_bounds_throw(status, w, h, 1, "the text object", "reading the rendered text bitmap");
			RETURN_THROWS();
		}
	}
	pdfium_page_handle *ph = pdfium_object_record_page(r);
	FPDF_BITMAP bmp = FPDFTextObj_GetRenderedBitmap(r->h->doc, ph ? ph->page : NULL, r->obj, (float) scale);

	if (!bmp) {
		pdfium_leave();
		RETURN_NULL();
	}
	pdfium_bitmap_from_fpdf(return_value, bmp, "the rendered text bitmap");
}

ZEND_METHOD(Pdfium_TextObject, font)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	FPDF_FONT font = FPDFTextObj_GetFont(r->obj);

	pdfium_leave();
	if (!font) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot read the text object's font", 0);
		RETURN_THROWS();
	}
	object_init_ex(return_value, pdfium_ce_font);
	pdfium_font *f = pdfium_font_from_obj(Z_OBJ_P(return_value));

	f->font = font;
	f->rec = r;
	pdfium_object_record_addref(r);
}
