#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include "zend_exceptions.h"

ZEND_METHOD(Pdfium_Font, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

void pdfium_font_free_obj(zend_object *obj)
{
	pdfium_font *f = pdfium_font_from_obj(obj);

	if (f->rec) {
		pdfium_object_record_release(f->rec);
	}
	zend_object_std_dtor(obj);
}

static FPDF_FONT font_enter(zval *self)
{
	pdfium_font *f = pdfium_font_from_obj(Z_OBJ_P(self));

	if (!f->font) {
		zend_throw_error(NULL, "%s cannot be created outside the extension", ZSTR_VAL(Z_OBJCE_P(self)->name));
		return NULL;
	}
	return pdfium_object_record_enter(f->rec, "font", "its text object") ? f->font : NULL;
}

typedef size_t (*font_name_getter)(FPDF_FONT font, char *buffer, size_t length);

static void font_name_return(INTERNAL_FUNCTION_PARAMETERS, font_name_getter get, const char *oom_what,
	const char *fail_what)
{
	ZEND_PARSE_PARAMETERS_NONE();
	FPDF_FONT font = font_enter(ZEND_THIS);

	if (!font) {
		RETURN_THROWS();
	}
	size_t len = get(font, NULL, 0);

	if (len <= 1) {
		pdfium_leave();
		RETURN_NULL();
	}
	if (!pdfium_string_fits(len)) {
		pdfium_leave();
		pdfium_memory_throw(oom_what);
		RETURN_THROWS();
	}
	zend_string *s = zend_string_alloc(len, 0);
	size_t got = get(font, ZSTR_VAL(s), len);

	pdfium_leave();
	if (got != len) {
		zend_string_efree(s);
		zend_throw_exception(pdfium_ce_format_exception, fail_what, 0);
		RETURN_THROWS();
	}
	size_t str_len = strnlen(ZSTR_VAL(s), len);

	if (!str_len) {
		zend_string_efree(s);
		RETURN_NULL();
	}
	if (str_len < len - 1) {
		s = zend_string_truncate(s, str_len, 0);
	} else {
		ZSTR_LEN(s) = str_len;
	}
	ZSTR_VAL(s)[str_len] = '\0';
	RETURN_STR(s);
}

ZEND_METHOD(Pdfium_Font, baseName)
{
	font_name_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFFont_GetBaseFontName, "reading the font base name",
		"Cannot read the font's base name");
}

ZEND_METHOD(Pdfium_Font, familyName)
{
	font_name_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFFont_GetFamilyName, "reading the font family name",
		"Cannot read the font's family name");
}

ZEND_METHOD(Pdfium_Font, isEmbedded)
{
	ZEND_PARSE_PARAMETERS_NONE();
	FPDF_FONT font = font_enter(ZEND_THIS);

	if (!font) {
		RETURN_THROWS();
	}
	int embedded = FPDFFont_GetIsEmbedded(font);

	pdfium_leave();
	if (embedded < 0) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot read whether the font is embedded", 0);
		RETURN_THROWS();
	}
	RETURN_BOOL(embedded != 0);
}

ZEND_METHOD(Pdfium_Font, data)
{
	ZEND_PARSE_PARAMETERS_NONE();
	FPDF_FONT font = font_enter(ZEND_THIS);

	if (!font) {
		RETURN_THROWS();
	}
	size_t out_len = 0;

	if (!FPDFFont_GetFontData(font, NULL, 0, &out_len) || !out_len) {
		pdfium_leave();
		RETURN_NULL();
	}
	if (!pdfium_string_fits(out_len)) {
		pdfium_leave();
		pdfium_memory_throw("reading the font data");
		RETURN_THROWS();
	}
	zend_string *s = zend_string_alloc(out_len, 0);
	size_t got = 0;
	bool ok = FPDFFont_GetFontData(font, (uint8_t *) ZSTR_VAL(s), out_len, &got);

	pdfium_leave();
	if (!ok || got != out_len) {
		zend_string_efree(s);
		zend_throw_exception(pdfium_ce_format_exception, "Cannot read the font data", 0);
		RETURN_THROWS();
	}
	ZSTR_VAL(s)[out_len] = '\0';
	RETURN_STR(s);
}

ZEND_METHOD(Pdfium_Font, flags)
{
	ZEND_PARSE_PARAMETERS_NONE();
	FPDF_FONT font = font_enter(ZEND_THIS);

	if (!font) {
		RETURN_THROWS();
	}
	int flags = FPDFFont_GetFlags(font);

	pdfium_leave();
	if (flags < 0) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot read the font's flags", 0);
		RETURN_THROWS();
	}
	RETURN_LONG(flags);
}

ZEND_METHOD(Pdfium_Font, weight)
{
	ZEND_PARSE_PARAMETERS_NONE();
	FPDF_FONT font = font_enter(ZEND_THIS);

	if (!font) {
		RETURN_THROWS();
	}
	int weight = FPDFFont_GetWeight(font);

	pdfium_leave();
	if (weight <= 0) {
		RETURN_NULL();
	}
	RETURN_LONG(weight);
}

ZEND_METHOD(Pdfium_Font, italicAngle)
{
	int angle = 0;

	ZEND_PARSE_PARAMETERS_NONE();
	FPDF_FONT font = font_enter(ZEND_THIS);

	if (!font) {
		RETURN_THROWS();
	}
	bool ok = FPDFFont_GetItalicAngle(font, &angle);

	pdfium_leave();
	if (!ok) {
		RETURN_NULL();
	}
	RETURN_LONG(angle);
}

static bool font_size_arg(double size, uint32_t arg, float *out)
{
	if (!zend_finite(size) || size < 0.0 || !pdfium_fits_float(size)) {
		zend_argument_value_error(arg, "must be finite, not negative, and fit in a 32-bit float");
		return false;
	}
	*out = (float) size + 0.0f;
	return true;
}

typedef FPDF_BOOL (*font_metric_getter)(FPDF_FONT font, float font_size, float *out);

static void font_metric_return(INTERNAL_FUNCTION_PARAMETERS, font_metric_getter get)
{
	double size;
	float fsize, val = 0.0f;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_DOUBLE(size)
	ZEND_PARSE_PARAMETERS_END();
	if (!font_size_arg(size, 1, &fsize)) {
		RETURN_THROWS();
	}
	FPDF_FONT font = font_enter(ZEND_THIS);

	if (!font) {
		RETURN_THROWS();
	}
	bool ok = get(font, fsize, &val);

	pdfium_leave();
	if (!ok || !zend_finite(val)) {
		RETURN_NULL();
	}
	RETURN_DOUBLE(pdfium_points(val) + 0.0);
}

ZEND_METHOD(Pdfium_Font, ascent)
{
	font_metric_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFFont_GetAscent);
}

ZEND_METHOD(Pdfium_Font, descent)
{
	font_metric_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFFont_GetDescent);
}

ZEND_METHOD(Pdfium_Font, glyphWidth)
{
	zend_string *ch;
	double size;
	uint32_t cp;
	float fsize, width = 0.0f;

	ZEND_PARSE_PARAMETERS_START(2, 2)
	Z_PARAM_STR(ch)
	Z_PARAM_DOUBLE(size)
	ZEND_PARSE_PARAMETERS_END();
	if (!pdfium_utf8_single_char_arg(ch, 1, &cp) || !font_size_arg(size, 2, &fsize)) {
		RETURN_THROWS();
	}
	FPDF_FONT font = font_enter(ZEND_THIS);

	if (!font) {
		RETURN_THROWS();
	}
	bool ok = FPDFFont_GetGlyphWidth(font, cp, fsize, &width);

	pdfium_leave();
	if (!ok || !zend_finite(width)) {
		RETURN_NULL();
	}
	RETURN_DOUBLE(pdfium_points(width) + 0.0);
}

static FPDF_PATHSEGMENT glyph_segment_get(const void *ctx, int index)
{
	return FPDFGlyphPath_GetGlyphPathSegment(*(const FPDF_GLYPHPATH *) ctx, index);
}

ZEND_METHOD(Pdfium_Font, glyphPath)
{
	zend_string *ch;
	uint32_t cp;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_STR(ch)
	ZEND_PARSE_PARAMETERS_END();
	if (!pdfium_utf8_single_char_arg(ch, 1, &cp)) {
		RETURN_THROWS();
	}
	FPDF_FONT font = font_enter(ZEND_THIS);

	if (!font) {
		RETURN_THROWS();
	}
	FPDF_GLYPHPATH gp = FPDFFont_GetGlyphPath(font, cp, 1.0f);

	if (!gp) {
		pdfium_leave();
		RETURN_NULL();
	}
	int raw_count = FPDFGlyphPath_CountGlyphSegments(gp);

	if (raw_count < 0) {
		pdfium_leave();
		RETURN_NULL();
	}
	const char *oom =
		pdfium_path_segments_fill(return_value, glyph_segment_get, &gp, raw_count, "reading the glyph path");

	pdfium_leave_or_throw(return_value, oom);
}
