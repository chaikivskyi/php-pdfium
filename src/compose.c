#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include <fpdf_ppo.h>
#include <math.h>
#include "ext/standard/html.h"
#include "zend_exceptions.h"

ZEND_METHOD(Pdfium_PageXObject, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

void pdfium_page_xobject_free_obj(zend_object *obj)
{
	pdfium_page_xobject *x = pdfium_page_xobject_from_obj(obj);

	if (x->xobject) {
		pdfium_enter_wait();
		FPDF_CloseXObject(x->xobject);
		pdfium_leave();
	}
	if (x->h) {
		pdfium_doc_handle_release(x->h);
	}
	zend_object_std_dtor(obj);
}

ZEND_METHOD(Pdfium_PageXObject, fromPage)
{
	zval *zdoc, *zsource;
	zend_long index;
	bool remove_security = false;

	ZEND_PARSE_PARAMETERS_START(3, 4)
	Z_PARAM_OBJECT_OF_CLASS(zdoc, pdfium_ce_document)
	Z_PARAM_OBJECT_OF_CLASS(zsource, pdfium_ce_document)
	Z_PARAM_LONG(index)
	Z_PARAM_OPTIONAL
	Z_PARAM_BOOL(remove_security)
	ZEND_PARSE_PARAMETERS_END();

	pdfium_doc_handle *h = pdfium_this_document(zdoc);
	pdfium_doc_handle *src = pdfium_this_document(zsource);

	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	int page_count = FPDF_GetPageCount(src->doc);

	if (index < 0 || index >= page_count) {
		pdfium_leave();
		pdfium_index_error(3, page_count, "a page index", "the source document has no pages");
		RETURN_THROWS();
	}
	if (src != h && !remove_security && pdfium_is_encrypted(src)) {
		pdfium_leave();
		zend_throw_exception(pdfium_ce_unsupported_exception,
			"The source document is encrypted and its page "
			"leaves its encryption; pass removeSecurity: true to copy it",
			0);
		RETURN_THROWS();
	}
	int page = (int) index;

	if (!pdfium_doc_write_back(src, &page, 1)) {
		pdfium_leave();
		pdfium_write_back_fail(src, src != h ? " of the source document" : "");
		RETURN_THROWS();
	}
	FPDF_XOBJECT xobject = FPDF_NewXObjectFromPage(h->doc, src->doc, page);
	bool unread = src->file.read_failed;

	if (unread && xobject) {
		FPDF_CloseXObject(xobject);
		xobject = NULL;
	}
	pdfium_leave();
	pdfium_doc_drop_holds(src, false);
	if (unread) {
		zend_throw_exception(pdfium_ce_format_exception, pdfium_read_failed_message, 0);
		RETURN_THROWS();
	}
	if (!xobject) {
		zend_throw_exception_ex(pdfium_ce_exception, 0, "Cannot copy page %d", page);
		RETURN_THROWS();
	}
	object_init_ex(return_value, pdfium_ce_page_x_object);
	pdfium_page_xobject *x = pdfium_page_xobject_from_obj(Z_OBJ_P(return_value));

	x->xobject = xobject;
	x->h = h;
	pdfium_doc_handle_addref(h);
}

void pdfium_clockwise_matrix(double degrees, double scale, double x, double y, FS_MATRIX *out)
{
	static const double quarter_turns[4][2] = {{1, 0}, {0, -1}, {-1, 0}, {0, 1}};
	double c, s;

	degrees = fmod(degrees, 360.0);
	degrees += degrees > 180.0 ? -360.0 : degrees <= -180.0 ? 360.0 : 0.0;
	if (fmod(degrees, 90.0) == 0.0) {
		int q = ((int) (degrees / 90.0) + 4) % 4;

		c = quarter_turns[q][0];
		s = quarter_turns[q][1];
	} else {
		double rad = -degrees * (M_PI / 180.0);

		c = cos(rad);
		s = sin(rad);
	}
	*out = (FS_MATRIX) {(float) (scale * c), (float) (scale * s), (float) (-scale * s), (float) (scale * c), (float) x,
		(float) y};
}

bool pdfium_float_arg(double value, uint32_t arg, bool positive)
{
	if (!zend_finite(value) || !pdfium_fits_float(value) || (positive && (value <= 0.0 || (float) value <= 0.0f))) {
		zend_argument_value_error(arg,
			positive ? "must be finite, greater than 0, and fit in a 32-bit float without rounding to 0"
					 : "must be finite and fit in a 32-bit float");
		return false;
	}
	return true;
}

bool pdfium_page_insert(pdfium_page_handle *ph, FPDF_PAGEOBJECT obj, bool under, const char *what)
{
	int count = FPDFPage_CountObjects(ph->page);

	if (count < 0) {
		FPDFPageObj_Destroy(obj);
		pdfium_leave();
		zend_throw_exception_ex(pdfium_ce_format_exception, 0, "Cannot read the objects of page %d", ph->index);
		return false;
	}
	if (!FPDFPage_InsertObjectAtIndex(ph->page, obj, under ? 0 : (size_t) count)) {
		pdfium_leave();
		zend_throw_exception_ex(pdfium_ce_exception, 0, "Cannot insert %s", what);
		return false;
	}
	pdfium_page_mark_dirty(ph);
	return true;
}

ZEND_METHOD(Pdfium_Page, stamp)
{
	zval *zx;
	double x = 0.0, y = 0.0, scale = 1.0, rotation = 0.0;
	bool under = false;

	ZEND_PARSE_PARAMETERS_START(1, 6)
	Z_PARAM_OBJECT_OF_CLASS(zx, pdfium_ce_page_x_object)
	Z_PARAM_OPTIONAL
	Z_PARAM_DOUBLE(x)
	Z_PARAM_DOUBLE(y)
	Z_PARAM_DOUBLE(scale)
	Z_PARAM_DOUBLE(rotation)
	Z_PARAM_BOOL(under)
	ZEND_PARSE_PARAMETERS_END();
	pdfium_page_handle *ph = pdfium_this_page(ZEND_THIS);

	if (!pdfium_float_arg(x, 2, false) || !pdfium_float_arg(y, 3, false) || !pdfium_float_arg(scale, 4, true) ||
		!pdfium_float_arg(rotation, 5, false)) {
		RETURN_THROWS();
	}
	if (!pdfium_page_usable(ph)) {
		RETURN_THROWS();
	}
	pdfium_page_xobject *xobj = pdfium_page_xobject_from_obj(Z_OBJ_P(zx));

	if (xobj->h != ph->h) {
		zend_argument_value_error(1, "must belong to this page's document");
		RETURN_THROWS();
	}
	if (!pdfium_page_edit_enter(ph)) {
		RETURN_THROWS();
	}
	FPDF_PAGEOBJECT form = FPDF_NewFormObjectFromXObject(xobj->xobject);

	if (!form) {
		pdfium_leave();
		pdfium_out_of_memory_throw("creating the form object");
		RETURN_THROWS();
	}
	FS_MATRIX m;

	pdfium_clockwise_matrix(rotation, scale, x, y, &m);
	FPDFPageObj_TransformF(form, &m);
	if (!pdfium_page_insert(ph, form, under, "the stamped page")) {
		RETURN_THROWS();
	}
	pdfium_leave();
}

static bool compose_color_arg(const zval *zcolor, uint32_t arg, unsigned char *rgba)
{
	const char *fault = zcolor ? pdfium_color_fault(zcolor, rgba) : NULL;

	if (fault) {
		zend_argument_value_error(arg, "must have %s", fault);
		return false;
	}
	return true;
}

static bool compose_rect_arg(const zval *zr, uint32_t arg, float *left, float *bottom, float *w, float *h)
{
	double sides[RECT_SLOTS];
	const char *fault = pdfium_rect_fault(zr, sides);

	if (fault) {
		zend_argument_value_error(arg, "must have %s", fault);
		return false;
	}
	double rw = sides[RECT_RIGHT] - sides[RECT_LEFT], rh = sides[RECT_TOP] - sides[RECT_BOTTOM];

	if (!pdfium_fits_float(sides[RECT_LEFT]) || !pdfium_fits_float(sides[RECT_BOTTOM]) ||
		!pdfium_fits_float(sides[RECT_RIGHT]) || !pdfium_fits_float(sides[RECT_TOP]) || !pdfium_fits_float(rw) ||
		!pdfium_fits_float(rh)) {
		zend_argument_value_error(arg, "must have sides, a width and a height that fit in a 32-bit float");
		return false;
	}
	*left = (float) sides[RECT_LEFT];
	*bottom = (float) sides[RECT_BOTTOM];
	*w = (float) rw;
	*h = (float) rh;
	return true;
}

static void compose_draw_path(pdfium_page_handle *ph, FPDF_PAGEOBJECT path, const unsigned char *fill,
	const unsigned char *stroke, double width, bool under, const char *what)
{
	if (!FPDFPath_SetDrawMode(path, fill ? FPDF_FILLMODE_WINDING : FPDF_FILLMODE_NONE, stroke != NULL) ||
		(fill && !FPDFPageObj_SetFillColor(path, fill[0], fill[1], fill[2], fill[3])) ||
		(stroke &&
			(!FPDFPageObj_SetStrokeColor(path, stroke[0], stroke[1], stroke[2], stroke[3]) ||
				!FPDFPageObj_SetStrokeWidth(path, (float) width)))) {
		FPDFPageObj_Destroy(path);
		pdfium_leave();
		zend_throw_exception(pdfium_ce_exception, "Cannot set up the path object", 0);
		return;
	}
	if (pdfium_page_insert(ph, path, under, what)) {
		pdfium_leave();
	}
}

ZEND_METHOD(Pdfium_Page, drawRect)
{
	zval *zr, *zfill = NULL, *zstroke = NULL;
	double width = 1.0;
	float left, bottom, w, h;
	bool under = false;
	unsigned char fill[COLOR_SLOTS], stroke[COLOR_SLOTS];

	ZEND_PARSE_PARAMETERS_START(1, 5)
	Z_PARAM_OBJECT_OF_CLASS(zr, pdfium_ce_rect)
	Z_PARAM_OPTIONAL
	Z_PARAM_OBJECT_OF_CLASS_OR_NULL(zfill, pdfium_ce_color)
	Z_PARAM_OBJECT_OF_CLASS_OR_NULL(zstroke, pdfium_ce_color)
	Z_PARAM_DOUBLE(width)
	Z_PARAM_BOOL(under)
	ZEND_PARSE_PARAMETERS_END();
	pdfium_page_handle *ph = pdfium_this_page(ZEND_THIS);

	if (!zfill && !zstroke) {
		zend_argument_value_error(2, "must not be null when argument #3 ($stroke) is null");
		RETURN_THROWS();
	}
	if (!pdfium_float_arg(width, 4, true) || !compose_rect_arg(zr, 1, &left, &bottom, &w, &h) ||
		!compose_color_arg(zfill, 2, fill) || !compose_color_arg(zstroke, 3, stroke) || !pdfium_page_edit_enter(ph)) {
		RETURN_THROWS();
	}
	FPDF_PAGEOBJECT path = FPDFPageObj_CreateNewRect(left, bottom, w, h);

	if (!path) {
		pdfium_leave();
		pdfium_out_of_memory_throw("creating the path object");
		RETURN_THROWS();
	}
	compose_draw_path(ph, path, zfill ? fill : NULL, zstroke ? stroke : NULL, width, under, "the rectangle");
}

ZEND_METHOD(Pdfium_Page, drawLine)
{
	double x1, y1, x2, y2, width = 1.0;
	zval *zcolor = NULL;
	bool under = false;
	unsigned char rgba[COLOR_SLOTS] = {0, 0, 0, 255};

	ZEND_PARSE_PARAMETERS_START(4, 7)
	Z_PARAM_DOUBLE(x1)
	Z_PARAM_DOUBLE(y1)
	Z_PARAM_DOUBLE(x2)
	Z_PARAM_DOUBLE(y2)
	Z_PARAM_OPTIONAL
	Z_PARAM_OBJECT_OF_CLASS_OR_NULL(zcolor, pdfium_ce_color)
	Z_PARAM_DOUBLE(width)
	Z_PARAM_BOOL(under)
	ZEND_PARSE_PARAMETERS_END();
	pdfium_page_handle *ph = pdfium_this_page(ZEND_THIS);

	if (!pdfium_float_arg(x1, 1, false) || !pdfium_float_arg(y1, 2, false) || !pdfium_float_arg(x2, 3, false) ||
		!pdfium_float_arg(y2, 4, false) || !pdfium_float_arg(width, 6, true) || !compose_color_arg(zcolor, 5, rgba) ||
		!pdfium_page_edit_enter(ph)) {
		RETURN_THROWS();
	}
	FPDF_PAGEOBJECT path = FPDFPageObj_CreateNewPath((float) x1, (float) y1);

	if (!path) {
		pdfium_leave();
		pdfium_out_of_memory_throw("creating the path object");
		RETURN_THROWS();
	}
	if (!FPDFPath_LineTo(path, (float) x2, (float) y2)) {
		FPDFPageObj_Destroy(path);
		pdfium_leave();
		zend_throw_exception(pdfium_ce_exception, "Cannot set up the path object", 0);
		RETURN_THROWS();
	}
	compose_draw_path(ph, path, NULL, rgba, width, under, "the line");
}

static zend_string *font_cache_key(const zend_string *font_name, const zend_string *font_file)
{
	const zend_string *src = font_file ? font_file : font_name;
	zend_string *key = zend_string_alloc(2 + ZSTR_LEN(src), 0);

	ZSTR_VAL(key)[0] = font_file ? 'F' : 'S';
	ZSTR_VAL(key)[1] = ':';
	memcpy(ZSTR_VAL(key) + 2, ZSTR_VAL(src), ZSTR_LEN(src) + 1);
	return key;
}

/*
 * Loads (or fetches from the document's font cache) the font selected by
 * font_name/font_file. On success, returns the page's current handle with the
 * PDFium lock held and *out set; on failure, throws and returns NULL with the
 * lock released. Reading font_file can run a PHP stream wrapper that flattens
 * the page, which frees any handle taken before this call.
 */
static pdfium_page_handle *compose_load_font(zval *page, zend_string *font_name, zend_string *font_file, bool need_edit,
	FPDF_FONT *out)
{
	pdfium_page_handle *ph = pdfium_this_page(page);

	if (!pdfium_page_usable(ph)) {
		return NULL;
	}
	zend_string *std_default = NULL;
	zend_string *key = NULL;
	zend_string *font_data = NULL;
	bool ok = false;

	if (!font_file && !font_name) {
		std_default = zend_string_init("Helvetica", sizeof("Helvetica") - 1, 0);
		font_name = std_default;
	}
	key = font_cache_key(font_name, font_file);
	FPDF_FONT fpdf_font = zend_hash_find_ptr(&ph->h->fonts, key);

	if (!fpdf_font && font_file) {
		font_data = pdfium_read_file(ZSTR_VAL(font_file));
		if (!font_data) {
			goto done;
		}
		if (!ZSTR_LEN(font_data)) {
			zend_throw_exception(pdfium_ce_format_exception, "Cannot load font file: file is empty", 0);
			goto done;
		}
		if ((uint64_t) ZSTR_LEN(font_data) > UINT32_MAX) {
			zend_throw_exception(pdfium_ce_format_exception, "Cannot load font file: file is 4 GiB or more", 0);
			goto done;
		}
		/* A PHP stream wrapper may have flattened, deleted or moved the page while reading font_file. */
		ph = pdfium_this_page(page);
		if (!pdfium_page_usable(ph)) {
			goto done;
		}
	}
	if (need_edit ? !pdfium_page_edit_enter(ph) : !pdfium_enter()) {
		goto done;
	}
	/* Recheck in case a re-entrant stream wrapper cached the font during pdfium_read_file(). */
	fpdf_font = zend_hash_find_ptr(&ph->h->fonts, key);
	if (!fpdf_font) {
		if (font_file) {
			fpdf_font = FPDFText_LoadFont(ph->h->doc, (const uint8_t *) ZSTR_VAL(font_data),
				(uint32_t) ZSTR_LEN(font_data), FPDF_FONT_TRUETYPE, true);
			zend_string_release(font_data);
			font_data = NULL;
			if (!fpdf_font) {
				pdfium_leave();
				zend_throw_exception(pdfium_ce_format_exception, "Cannot load font file", 0);
				goto done;
			}
		} else {
			fpdf_font = FPDFText_LoadStandardFont(ph->h->doc, ZSTR_VAL(font_name));
			if (!fpdf_font) {
				pdfium_leave();
				zend_throw_exception(pdfium_ce_exception, "Cannot load the standard font", 0);
				goto done;
			}
		}
		if (!zend_hash_add_ptr(&ph->h->fonts, key, fpdf_font)) {
			FPDFFont_Close(fpdf_font);
			pdfium_leave();
			zend_throw_exception(pdfium_ce_exception, "Cannot cache the loaded font", 0);
			goto done;
		}
	}
	*out = fpdf_font;
	ok = true;

done:
	if (font_data) {
		zend_string_release(font_data);
	}
	zend_string_release(key);
	if (std_default) {
		zend_string_release(std_default);
	}
	return ok ? ph : NULL;
}

ZEND_METHOD(Pdfium_Page, drawText)
{
	zend_string *text, *font_name = NULL, *font_file = NULL;
	double x, y, size = 12.0, rotation = 0.0;
	zval *zcolor = NULL;
	bool invisible = false;
	unsigned char rgba[COLOR_SLOTS] = {0, 0, 0, 255};

	ZEND_PARSE_PARAMETERS_START(3, 9)
	Z_PARAM_STR(text)
	Z_PARAM_DOUBLE(x)
	Z_PARAM_DOUBLE(y)
	Z_PARAM_OPTIONAL
	Z_PARAM_DOUBLE(size)
	Z_PARAM_OBJECT_OF_CLASS_OR_NULL(zcolor, pdfium_ce_color)
	Z_PARAM_PATH_STR(font_name)
	Z_PARAM_PATH_STR_OR_NULL(font_file)
	Z_PARAM_DOUBLE(rotation)
	Z_PARAM_BOOL(invisible)
	ZEND_PARSE_PARAMETERS_END();

	if (!ZSTR_LEN(text)) {
		zend_argument_value_error(1, "must not be empty");
		RETURN_THROWS();
	}
	if (!pdfium_float_arg(x, 2, false) || !pdfium_float_arg(y, 3, false) || !pdfium_float_arg(size, 4, true) ||
		!pdfium_float_arg(rotation, 8, false)) {
		RETURN_THROWS();
	}
	if (!compose_color_arg(zcolor, 5, rgba)) {
		RETURN_THROWS();
	}
	if (font_file) {
		if (!ZSTR_LEN(font_file)) {
			zend_argument_value_error(7, "must not be empty");
			RETURN_THROWS();
		}
	} else if (font_name && !ZSTR_LEN(font_name)) {
		zend_argument_value_error(6, "must not be empty");
		RETURN_THROWS();
	}
	unsigned short *units = pdfium_utf16_arg(text, 1, "drawing text");

	if (!units) {
		RETURN_THROWS();
	}
	FPDF_FONT fpdf_font;
	pdfium_page_handle *ph = compose_load_font(ZEND_THIS, font_name, font_file, true, &fpdf_font);

	if (!ph) {
		efree(units);
		RETURN_THROWS();
	}
	FPDF_PAGEOBJECT obj = FPDFPageObj_CreateTextObj(ph->h->doc, fpdf_font, (float) size + 0.0f);

	if (!obj) {
		pdfium_leave();
		pdfium_out_of_memory_throw("creating the text object");
		goto fail;
	}
	if (!FPDFText_SetText(obj, units)) {
		FPDFPageObj_Destroy(obj);
		pdfium_leave();
		zend_throw_exception(pdfium_ce_exception, "Cannot set text", 0);
		goto fail;
	}
	if (zcolor && !FPDFPageObj_SetFillColor(obj, rgba[0], rgba[1], rgba[2], rgba[3])) {
		FPDFPageObj_Destroy(obj);
		pdfium_leave();
		zend_throw_exception(pdfium_ce_exception, "Cannot set text colour", 0);
		goto fail;
	}
	if (invisible && !FPDFTextObj_SetTextRenderMode(obj, FPDF_TEXTRENDERMODE_INVISIBLE)) {
		FPDFPageObj_Destroy(obj);
		pdfium_leave();
		zend_throw_exception(pdfium_ce_exception, "Cannot set text render mode", 0);
		goto fail;
	}
	FS_MATRIX m;

	pdfium_clockwise_matrix(rotation, 1.0, x, y, &m);
	FPDFPageObj_TransformF(obj, &m);
	if (!FPDFPage_InsertObject(ph->page, obj)) {
		pdfium_leave();
		zend_throw_exception(pdfium_ce_exception, "Cannot insert the text object", 0);
		goto fail;
	}
	pdfium_page_mark_dirty(ph);
	pdfium_leave();

fail:
	efree(units);
}

static bool compose_validate_utf8(const zend_string *text, uint32_t arg)
{
	if (memchr(ZSTR_VAL(text), '\0', ZSTR_LEN(text))) {
		zend_argument_value_error(arg, "must not contain a null byte");
		return false;
	}
	size_t pos = 0;
	const unsigned char *s = (const unsigned char *) ZSTR_VAL(text);
	size_t len = ZSTR_LEN(text);

	while (pos < len) {
		zend_result status;

		php_next_utf8_char(s, len, &pos, &status);
		if (status != SUCCESS) {
			zend_argument_value_error(arg, "must be valid UTF-8");
			return false;
		}
	}
	return true;
}

ZEND_METHOD(Pdfium_Page, measureText)
{
	zend_string *text, *font_name = NULL, *font_file = NULL;
	double size = 12.0;

	ZEND_PARSE_PARAMETERS_START(1, 4)
	Z_PARAM_STR(text)
	Z_PARAM_OPTIONAL
	Z_PARAM_DOUBLE(size)
	Z_PARAM_PATH_STR(font_name)
	Z_PARAM_PATH_STR_OR_NULL(font_file)
	ZEND_PARSE_PARAMETERS_END();

	if (!pdfium_float_arg(size, 2, true)) {
		RETURN_THROWS();
	}
	if (font_file) {
		if (!ZSTR_LEN(font_file)) {
			zend_argument_value_error(4, "must not be empty");
			RETURN_THROWS();
		}
	} else if (font_name && !ZSTR_LEN(font_name)) {
		zend_argument_value_error(3, "must not be empty");
		RETURN_THROWS();
	}
	if (!compose_validate_utf8(text, 1)) {
		RETURN_THROWS();
	}
	FPDF_FONT fpdf_font;

	if (!compose_load_font(ZEND_THIS, font_name, font_file, false, &fpdf_font)) {
		RETURN_THROWS();
	}
	float fsize = (float) size + 0.0f;
	double total = 0.0;
	size_t pos = 0;
	const unsigned char *s = (const unsigned char *) ZSTR_VAL(text);
	size_t len = ZSTR_LEN(text);

	while (pos < len) {
		zend_result status;
		unsigned int cp = php_next_utf8_char(s, len, &pos, &status);
		float w = 0.0f;

		if (FPDFFont_GetGlyphWidth(fpdf_font, (uint32_t) cp, fsize, &w) && zend_finite(w)) {
			total += pdfium_points(w);
		}
	}
	pdfium_leave();
	if (!zend_finite(total)) {
		zend_throw_error(zend_ce_arithmetic_error, "Result is not finite");
		RETURN_THROWS();
	}
	RETURN_DOUBLE(total + 0.0);
}
