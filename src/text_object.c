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

ZEND_METHOD(Pdfium_TextObject, create)
{
	zval *zdoc, *zfont;
	double size;

	ZEND_PARSE_PARAMETERS_START(3, 3)
	Z_PARAM_OBJECT_OF_CLASS(zdoc, pdfium_ce_document)
	Z_PARAM_OBJECT_OF_CLASS(zfont, pdfium_ce_font)
	Z_PARAM_DOUBLE(size)
	ZEND_PARSE_PARAMETERS_END();
	if (!zend_finite(size) || !pdfium_fits_float(size)) {
		zend_argument_value_error(3, "must be finite and fit in a 32-bit float");
		RETURN_THROWS();
	}
	pdfium_doc_handle *h = pdfium_this_document(zdoc);
	pdfium_doc_handle *font_h = pdfium_font_from_obj(Z_OBJ_P(zfont))->h;

	if (font_h && font_h != h) {
		zend_argument_value_error(2, "must belong to the given document");
		RETURN_THROWS();
	}
	FPDF_FONT font = pdfium_font_enter(zfont);

	if (!font) {
		RETURN_THROWS();
	}
	FPDF_PAGEOBJECT obj = FPDFPageObj_CreateTextObj(h->doc, font, (float) size + 0.0f);

	pdfium_leave();
	if (!obj) {
		pdfium_out_of_memory_throw("creating the text object");
		RETURN_THROWS();
	}
	RETURN_OBJ(pdfium_page_object_new_owned(pdfium_ce_text_object, h, obj));
}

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
	if (pdfium_object_record_annotation(r)) {
		pdfium_leave();
		zend_throw_exception(pdfium_ce_exception, "Cannot read the text of an annotation's text object", 0);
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
	pdfium_font_init(return_value, r->h, font, r);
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
	RETURN_OBJ_COPY(
		zend_enum_get_case_cstr(pdfium_ce_text_render_mode, PDFIUM_CASE_NAME(text_render_mode_cases, mode + 1)));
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

ZEND_METHOD(Pdfium_TextObject, setText)
{
	zend_string *text;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_STR(text)
	ZEND_PARSE_PARAMETERS_END();
	if (!ZSTR_LEN(text)) {
		zend_argument_value_error(1, "must not be empty");
		RETURN_THROWS();
	}
	unsigned short *units = pdfium_utf16_arg(text, 1, "setting the text");

	if (!units) {
		RETURN_THROWS();
	}
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		efree(units);
		RETURN_THROWS();
	}
	bool ok = FPDFText_SetText(r->obj, units);

	efree(units);
	pdfium_page_object_edit_done(r, ok, "text");
}

static void *number_list_alloc(HashTable *ht, size_t size, const char *what)
{
	size_t count = zend_hash_num_elements(ht);

	if (!count) {
		zend_argument_value_error(1, "must not be empty");
		return NULL;
	}
	return pdfium_fits_or_throw(count * size, what) ? safe_emalloc(count, size, 0) : NULL;
}

static bool charcodes_read(HashTable *ht, uint32_t *codes)
{
	zval *zv;
	size_t n = 0;

	ZEND_HASH_FOREACH_VAL(ht, zv)
	{
		ZVAL_DEREF(zv);
		if (Z_TYPE_P(zv) != IS_LONG) {
			zend_argument_type_error(1, "must contain only int, %s given", zend_zval_type_name(zv));
			return false;
		}
		if (Z_LVAL_P(zv) < 0 || (uint64_t) Z_LVAL_P(zv) > UINT32_MAX) {
			zend_argument_value_error(1, "must contain only integers between 0 and 4294967295");
			return false;
		}
		codes[n++] = (uint32_t) Z_LVAL_P(zv);
	}
	ZEND_HASH_FOREACH_END();
	return true;
}

ZEND_METHOD(Pdfium_TextObject, setCharcodes)
{
	HashTable *ht;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_ARRAY_HT(ht)
	ZEND_PARSE_PARAMETERS_END();
	uint32_t *codes = number_list_alloc(ht, sizeof(*codes), "setting the character codes");

	if (!codes) {
		RETURN_THROWS();
	}
	pdfium_object_record *r = charcodes_read(ht, codes) ? pdfium_page_object_enter_edit(ZEND_THIS) : NULL;

	if (!r) {
		efree(codes);
		RETURN_THROWS();
	}
	bool ok = FPDFText_SetCharcodes(r->obj, codes, zend_hash_num_elements(ht));

	efree(codes);
	pdfium_page_object_edit_done(r, ok, "character codes");
}

static bool positions_read(HashTable *ht, float *positions)
{
	zval *zv;
	size_t n = 0;

	ZEND_HASH_FOREACH_VAL(ht, zv)
	{
		ZVAL_DEREF(zv);
		if (Z_TYPE_P(zv) != IS_LONG && Z_TYPE_P(zv) != IS_DOUBLE) {
			zend_argument_type_error(1, "must contain only int or float, %s given", zend_zval_type_name(zv));
			return false;
		}
		double d = zval_get_double(zv);

		if (!zend_finite(d) || !pdfium_fits_float(d)) {
			zend_argument_value_error(1, "must contain only numbers that are finite and fit in a 32-bit float");
			return false;
		}
		positions[n++] = (float) d + 0.0f;
	}
	ZEND_HASH_FOREACH_END();
	return true;
}

ZEND_METHOD(Pdfium_TextObject, setPositions)
{
	HashTable *ht;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_ARRAY_HT(ht)
	ZEND_PARSE_PARAMETERS_END();
	float *positions = number_list_alloc(ht, sizeof(*positions), "setting the character positions");

	if (!positions) {
		RETURN_THROWS();
	}
	pdfium_object_record *r = positions_read(ht, positions) ? pdfium_page_object_enter_edit(ZEND_THIS) : NULL;

	if (!r) {
		efree(positions);
		RETURN_THROWS();
	}
	bool ok = FPDFText_SetPositions(r->obj, positions, zend_hash_num_elements(ht));

	efree(positions);
	pdfium_page_object_edit_done(r, ok, "character positions");
}

ZEND_METHOD(Pdfium_TextObject, setFontSize)
{
	double size;
	float fsize;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_DOUBLE(size)
	ZEND_PARSE_PARAMETERS_END();
	if (!pdfium_font_size_arg(size, 1, &fsize)) {
		RETURN_THROWS();
	}
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	pdfium_page_object_edit_done(r, FPDFTextObj_SetFontSize(r->obj, fsize), "font size");
}

ZEND_METHOD(Pdfium_TextObject, setRenderMode)
{
	zend_object *mode;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJ_OF_CLASS(mode, pdfium_ce_text_render_mode)
	ZEND_PARSE_PARAMETERS_END();
	int idx = PDFIUM_CASE_INDEX(text_render_mode_cases, Z_STR_P(zend_enum_fetch_case_name(mode)));

	if (!idx) {
		zend_argument_value_error(1, "must not be TextRenderMode::Unknown");
		RETURN_THROWS();
	}
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	pdfium_page_object_edit_done(r, FPDFTextObj_SetTextRenderMode(r->obj, (FPDF_TEXT_RENDERMODE) (idx - 1)),
		"text rendering mode");
}
