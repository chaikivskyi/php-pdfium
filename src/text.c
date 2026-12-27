#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <math.h>
#include <float.h>
#include <fpdf_text.h>
#include <fpdf_edit.h>
#include <fpdf_searchex.h>
#include "zend_exceptions.h"
#include <limits.h>

#define CHAR_BYTES 1024
#define CHAR_MIN_BYTES 512
#define FONT_BYTES 1024
#define SPAN_BYTES 512
#define RECT_BYTES 160
#define ANGLE_STEPS 1e4

enum {
	CHAR_TEXT,
	CHAR_BOX,
	CHAR_LOOSE_BOX,
	CHAR_X,
	CHAR_Y,
	CHAR_FONT_SIZE,
	CHAR_FONT_NAME,
	CHAR_FONT_WEIGHT,
	CHAR_FONT_FLAGS,
	CHAR_FILL_COLOR,
	CHAR_STROKE_COLOR,
	CHAR_ANGLE,
	CHAR_GENERATED,
	CHAR_HYPHEN,
	CHAR_UNICODE_MAP_ERROR,
};
enum { MATCH_INDEX, MATCH_LENGTH, MATCH_TEXT, MATCH_RECTS };
enum { WEB_LINK_URL, WEB_LINK_INDEX, WEB_LINK_LENGTH, WEB_LINK_RECTS };

typedef struct {
	FPDF_TEXTPAGE tp;
	int chars, text, chr, length;
} index_span;

typedef struct {
	double line;
	float x, y;
	unsigned short unit, space;
	bool boxed;
} placed_char;

bool pdfium_slots_named(zend_class_entry *ce, const char *names)
{
	int slots = 0;

	while (*names) {
		size_t len = strcspn(names, " ");
		zend_property_info *info = zend_hash_str_find_ptr(&ce->properties_info, names, len);

		if (!info || info->offset != (uint32_t) OBJ_PROP_TO_OFFSET(slots)) {
			return false;
		}
		slots++;
		names += len + (names[len] == ' ');
	}
	return slots == ce->default_properties_count;
}

bool pdfium_text_slots_match(void)
{
	return pdfium_slots_named(pdfium_ce_rect, "left bottom right top") &&
		pdfium_slots_named(pdfium_ce_char,
			"text box looseBox x y fontSize fontName "
			"fontWeight fontFlags fillColor strokeColor"
			" angle generated hyphen unicodeMapError") &&
		pdfium_slots_named(pdfium_ce_text_match, "index length text rects") &&
		pdfium_slots_named(pdfium_ce_web_link, "url index length rects");
}

ZEND_METHOD(Pdfium_Char, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

ZEND_METHOD(Pdfium_TextMatch, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

ZEND_METHOD(Pdfium_WebLink, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

bool pdfium_args_finite(const double *args, uint32_t count)
{
	for (uint32_t i = 0; i < count; i++) {
		if (!zend_finite(args[i])) {
			zend_argument_value_error(i + 1, "must be finite");
			return false;
		}
	}
	return true;
}

static bool coords_write(zval *self, zend_class_entry *ce, const char *const *names, const double *coords,
	uint32_t count)
{
	for (uint32_t i = 0; i < count; i++) {
		zend_update_property_double(ce, Z_OBJ_P(self), names[i], strlen(names[i]), coords[i]);
		if (EG(exception)) {
			return false;
		}
	}
	return true;
}

bool pdfium_coords_construct(zval *self, zend_class_entry *ce, const char *const *names, const double *coords,
	uint32_t count)
{
	return pdfium_args_finite(coords, count) && coords_write(self, ce, names, coords, count);
}

const char *pdfium_coords_read(const zval *zv, double *coords, int count, const char *unset, const char *infinite)
{
	bool finite = true;

	for (int i = 0; i < count; i++) {
		zval *coord = OBJ_PROP_NUM(Z_OBJ_P(zv), i);

		ZVAL_DEREF(coord);
		if (Z_TYPE_P(coord) != IS_DOUBLE) {
			return unset;
		}
		coords[i] = Z_DVAL_P(coord);
		finite &= zend_finite(coords[i]) != 0;
	}
	return finite ? NULL : infinite;
}

const char *pdfium_coords_fault(const zval *zv, double *coords, int count)
{
	return pdfium_coords_read(zv, coords, count, "every coordinate set", "finite coordinates");
}

ZEND_METHOD(Pdfium_Rect, __construct)
{
	static const char *const names[] = {"left", "bottom", "right", "top"};
	double sides[RECT_SLOTS];

	ZEND_PARSE_PARAMETERS_START(4, 4)
	Z_PARAM_DOUBLE(sides[RECT_LEFT])
	Z_PARAM_DOUBLE(sides[RECT_BOTTOM])
	Z_PARAM_DOUBLE(sides[RECT_RIGHT])
	Z_PARAM_DOUBLE(sides[RECT_TOP])
	ZEND_PARSE_PARAMETERS_END();

	if (!pdfium_args_finite(sides, RECT_SLOTS)) {
		RETURN_THROWS();
	}
	if (sides[RECT_LEFT] > sides[RECT_RIGHT]) {
		zend_argument_value_error(1, "must not be greater than argument #3 ($right)");
		RETURN_THROWS();
	}
	if (sides[RECT_BOTTOM] > sides[RECT_TOP]) {
		zend_argument_value_error(2, "must not be greater than argument #4 ($top)");
		RETURN_THROWS();
	}
	if (!coords_write(ZEND_THIS, pdfium_ce_rect, names, sides, RECT_SLOTS)) {
		RETURN_THROWS();
	}
}

zval *pdfium_slot(zend_object *obj, int index)
{
	zval *zv = OBJ_PROP_NUM(obj, index);

	Z_PROP_FLAG_P(zv) = 0;
	return zv;
}

float pdfium_float_side(double value)
{
	if (zend_isnan(value)) {
		return 0;
	}
	return value > FLT_MAX ? FLT_MAX : value < -FLT_MAX ? -FLT_MAX : (float) value;
}

double pdfium_points_cached(pdfium_points_cache *cache, float value)
{
	uint32_t bits;

	if (!cache) {
		return pdfium_points(value);
	}
	memcpy(&bits, &value, sizeof(bits));
	uint32_t at = (bits * 2654435761u) >> 24;

	if (cache->bits[at] != bits) {
		cache->bits[at] = bits;
		cache->points[at] = pdfium_points(value);
	}
	return cache->points[at];
}

void pdfium_rect_init_cached(zval *zv, pdfium_points_cache *cache, double x1, double y1, double x2, double y2)
{
	float fx1 = pdfium_float_side(x1), fy1 = pdfium_float_side(y1), fx2 = pdfium_float_side(x2),
		  fy2 = pdfium_float_side(y2);

	object_init_ex(zv, pdfium_ce_rect);
	zend_object *obj = Z_OBJ_P(zv);

	ZVAL_DOUBLE(pdfium_slot(obj, RECT_LEFT), pdfium_points_cached(cache, MIN(fx1, fx2)));
	ZVAL_DOUBLE(pdfium_slot(obj, RECT_BOTTOM), pdfium_points_cached(cache, MIN(fy1, fy2)));
	ZVAL_DOUBLE(pdfium_slot(obj, RECT_RIGHT), pdfium_points_cached(cache, MAX(fx1, fx2)));
	ZVAL_DOUBLE(pdfium_slot(obj, RECT_TOP), pdfium_points_cached(cache, MAX(fy1, fy2)));
}

void pdfium_rect_init(zval *zv, double x1, double y1, double x2, double y2)
{
	pdfium_rect_init_cached(zv, NULL, x1, y1, x2, y2);
}

bool pdfium_char_hyphen(FPDF_TEXTPAGE tp, int c)
{
	return c >= 0 && FPDFText_IsHyphen(tp, c) == 1;
}

static unsigned int code_point(unsigned int prev, unsigned int u, unsigned int next, bool hyphen)
{
	if (hyphen) {
		return '-';
	}
	if (u == PDFIUM_UNMAPPED_MARK) {
		return 0;
	}
	if (pdfium_high_surrogate(u) && pdfium_low_surrogate(next)) {
		return pdfium_surrogate_pair(u, next);
	}
	if (pdfium_low_surrogate(u) && pdfium_high_surrogate(prev)) {
		return 0;
	}
	return u;
}

static void char_text(zval *zv, unsigned int cp)
{
	char buf[4];

	if (!cp) {
		ZVAL_EMPTY_STRING(zv);
		return;
	}
	size_t len = pdfium_utf8_encode(cp, buf);

	if (len == 1) {
		ZVAL_INTERNED_STR(zv, ZSTR_CHAR((unsigned char) buf[0]));
	} else {
		ZVAL_STRINGL(zv, buf, len);
	}
}

static zend_string *units_to_utf8(unsigned short *units, size_t count)
{
	size_t kept = 0;

	for (size_t i = 0; i < count; i++) {
		if (units[i] != PDFIUM_UNMAPPED_MARK) {
			units[kept++] = units[i];
		}
	}
	return pdfium_utf16le_to_utf8(units, kept);
}

static bool span_holds(const index_span *span, int length)
{
	return FPDFText_GetTextIndexFromCharIndex(span->tp, span->chr + length - 1) == span->text + length - 1;
}

static bool span_next(index_span *span)
{
	span->text += span->length;
	span->length = 0;
	span->chr = FPDFText_GetCharIndexFromTextIndex(span->tp, span->text);
	if (span->chr < 0 || span->chr >= span->chars) {
		span->chr = span->chars;
		return false;
	}
	int low = 1, high = span->chars - span->chr;

	if (span_holds(span, high)) {
		low = high;
	}
	while (high - low > 1) {
		int middle = low + (high - low) / 2;

		if (span_holds(span, middle)) {
			low = middle;
		} else {
			high = middle;
		}
	}
	span->length = low;
	return true;
}

static bool in_text(index_span *span, int chr)
{
	while (chr >= span->chr + span->length && span_next(span)) {
	}
	return chr >= span->chr && chr < span->chr + span->length;
}

static int char_at(index_span *span, int text)
{
	if (text < span->text) {
		span->text = span->chr = span->length = 0;
	}
	while (text >= span->text + span->length) {
		if (!span_next(span)) {
			return -1;
		}
	}
	return span->chr + text - span->text;
}

static void mark_text_hyphens(FPDF_TEXTPAGE tp, int chars, unsigned short *units, size_t count)
{
	index_span span = {.tp = tp, .chars = chars};

	for (size_t at = 0; at < count; at++) {
		if (units[at] == PDFIUM_UNMAPPED_MARK && pdfium_char_hyphen(tp, char_at(&span, (int) at))) {
			units[at] = '-';
		}
	}
}

static size_t units_got(int got)
{
	return got > 0 ? (size_t) got - 1 : 0;
}

static bool span_fits(const zval *spans, size_t text_bytes, int rects)
{
	size_t grow = 2 * zend_hash_num_elements(Z_ARRVAL_P(spans)) * sizeof(zval);

	return pdfium_memory_fits(SPAN_BYTES + grow + text_bytes + (size_t) MAX(rects, 0) * RECT_BYTES);
}

static void rects_set(zval *zv, FPDF_TEXTPAGE tp, FPDF_PAGELINK links, int link, int count)
{
	array_init_size(zv, (uint32_t) MAX(count, 0));
	for (int r = 0; r < count; r++) {
		double left = 0, top = 0, right = 0, bottom = 0;
		zval rect;

		if (links) {
			FPDFLink_GetRect(links, link, r, &left, &top, &right, &bottom);
		} else {
			FPDFText_GetRect(tp, r, &left, &top, &right, &bottom);
		}
		pdfium_rect_init(&rect, left, bottom, right, top);
		add_next_index_zval(zv, &rect);
	}
}

static FPDF_TEXTPAGE enter_text_page(zval *self)
{
	if (!pdfium_page_enter(self)) {
		return NULL;
	}
	FPDF_TEXTPAGE tp = FPDFText_LoadPage(pdfium_this_page(self)->page);

	if (!tp) {
		pdfium_leave();
		zend_throw_exception(pdfium_ce_format_exception, "Cannot load page text", 0);
	}
	return tp;
}

void pdfium_leave_or_throw(zval *return_value, const char *oom)
{
	pdfium_leave();
	if (oom) {
		zval_ptr_dtor(return_value);
		ZVAL_NULL(return_value);
		pdfium_memory_throw(oom);
	}
}

void pdfium_utf16le_leave_return(zval *return_value, pdfium_utf16le_getter get, void *source, const char *what)
{
	size_t used = 0;
	bool oom = false;
	zend_string *s = pdfium_utf16le_fetch_under_limit(get, source, &used, &oom);

	if (s) {
		RETVAL_STR(s);
	}
	pdfium_leave_or_throw(return_value, oom ? what : NULL);
}

void pdfium_bytes_leave_return(zval *return_value, pdfium_bytes_getter get, void *source, const char *what,
	zend_class_entry *failure)
{
	size_t len = get(source, NULL, 0);

	if (!len) {
		pdfium_leave();
		return;
	}
	if (!pdfium_string_fits(len)) {
		pdfium_leave();
		pdfium_memory_throwf("reading %s", what);
		return;
	}
	zend_string *s = zend_string_alloc(len, 0);
	size_t got = get(source, ZSTR_VAL(s), len);

	pdfium_leave();
	if (got != len) {
		zend_string_efree(s);
		zend_throw_exception_ex(failure, 0, "Cannot read %s", what);
		return;
	}
	ZSTR_VAL(s)[len] = '\0';
	RETVAL_STR(s);
}

void pdfium_index_error(uint32_t arg, int count, const char *one, const char *none)
{
	if (!count) {
		zend_argument_value_error(arg, "must be %s, but %s", one, none);
	} else {
		zend_argument_value_error(arg, "must be between 0 and %d", count - 1);
	}
}

bool pdfium_int_arg(zend_long v, uint32_t arg)
{
	if (v < INT_MIN || v > INT_MAX) {
		zend_argument_value_error(arg, "must be between %d and %d", INT_MIN, INT_MAX);
		return false;
	}
	return true;
}

bool pdfium_c_string_arg(const zend_string *s, uint32_t arg)
{
	if (!ZSTR_LEN(s)) {
		zend_argument_value_error(arg, "must not be empty");
		return false;
	}
	if (memchr(ZSTR_VAL(s), '\0', ZSTR_LEN(s))) {
		zend_argument_value_error(arg, "must not contain a null byte");
		return false;
	}
	return true;
}

bool pdfium_parse_key(INTERNAL_FUNCTION_PARAMETERS, zend_string **key)
{
	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_STR(*key)
	ZEND_PARSE_PARAMETERS_END_EX(return false);

	return pdfium_c_string_arg(*key, 1);
}

static const char *const value_type_names[] = {
	"Unknown",
	"Boolean",
	"Number",
	"String",
	"Name",
	"Array",
	"Dictionary",
	"Stream",
	"Null",
	"Reference",
};

const char *pdfium_value_type_name(FPDF_OBJECT_TYPE type)
{
	return PDFIUM_CASE_NAME(value_type_names, type);
}

static FPDF_TEXTPAGE this_text_page(zval *self)
{
	return pdfium_text_page_from_obj(Z_OBJ_P(self))->tp;
}

static bool text_page_live(zval *self)
{
	pdfium_text_page *t = pdfium_text_page_from_obj(Z_OBJ_P(self));

	if (!pdfium_page_live(t->ph)) {
		return false;
	}
	return true;
}

static const char *text_of(FPDF_TEXTPAGE tp, zval *return_value)
{
	int count = FPDFText_CountChars(tp);

	if (count <= 0) {
		RETVAL_EMPTY_STRING();
		return NULL;
	}
	if (!pdfium_memory_fits((size_t) count * 8)) {
		return "reading the page text";
	}
	unsigned short *buf = safe_emalloc((size_t) count + 1, sizeof(*buf), 0);
	size_t units = units_got(FPDFText_GetText(tp, 0, count, buf));

	mark_text_hyphens(tp, count, buf, units);
	RETVAL_STR(units_to_utf8(buf, units));
	efree(buf);
	return NULL;
}

double pdfium_char_angle(FPDF_TEXTPAGE tp, int i)
{
	float radians = FPDFText_GetCharAngle(tp, i);
	double steps = radians < 0 ? 0 : (360.0 - radians * 180.0 / M_PI) * ANGLE_STEPS;

	return steps < 1 || steps > 360.0 * ANGLE_STEPS - 1 ? 0 : round(steps) / ANGLE_STEPS;
}

bool pdfium_char_font_read(pdfium_font_cache *cache, FPDF_TEXTPAGE tp, int i, pdfium_char_font *font)
{
	int flags = 0;
	unsigned long len = FPDFText_GetFontInfo(tp, i, cache->buf, cache->cap, &flags);

	if (len > cache->cap) {
		if (!pdfium_memory_fits(FONT_BYTES + len)) {
			return false;
		}
		cache->cap = len;
		cache->buf = erealloc(cache->buf, len);
		len = FPDFText_GetFontInfo(tp, i, cache->buf, len, &flags);
	}
	if (len > 1 &&
		(!cache->name || ZSTR_LEN(cache->name) != len - 1 || memcmp(ZSTR_VAL(cache->name), cache->buf, len - 1))) {
		if (!pdfium_memory_fits(FONT_BYTES + len)) {
			return false;
		}
		if (cache->name) {
			zend_string_release(cache->name);
		}
		cache->name = zend_string_init(cache->buf, len - 1, 0);
	}
	font->name = len > 1 ? cache->name : NULL;
	font->weight = MAX(FPDFText_GetFontWeight(tp, i), 0);
	font->flags = (uint32_t) flags;
	return true;
}

void pdfium_char_font_init(zval *name, zval *weight, zval *flags, const pdfium_char_font *font)
{
	if (font->name) {
		ZVAL_STR_COPY(name, font->name);
	} else {
		ZVAL_NULL(name);
	}
	if (font->weight) {
		ZVAL_LONG(weight, font->weight);
	} else {
		ZVAL_NULL(weight);
	}
	ZVAL_LONG(flags, font->flags);
}

void pdfium_font_cache_free(pdfium_font_cache *cache)
{
	if (cache->name) {
		zend_string_release(cache->name);
	}
	if (cache->buf) {
		efree(cache->buf);
	}
}

static const char *chars_of(FPDF_TEXTPAGE tp, int from, int to, zval *return_value)
{
	pdfium_font_cache fonts = {0};
	pdfium_color_cache fill = {0}, stroke = {0};
	pdfium_points_cache points = {0};
	bool oom = false;
	int count = FPDFText_CountChars(tp);

	if (!pdfium_memory_fits((size_t) (to - from) * (sizeof(zval) + CHAR_MIN_BYTES))) {
		return "reading the page characters";
	}
	array_init_size(return_value, (uint32_t) (to - from));

	unsigned int prev = from > 0 ? FPDFText_GetUnicode(tp, from - 1) : 0;
	unsigned int unit = from < to ? FPDFText_GetUnicode(tp, from) : 0;

	for (int i = from; i < to; i++) {
		double left = 0, right = 0, bottom = 0, top = 0, x = 0, y = 0;
		FS_RECTF loose = {0};
		unsigned int rgba[4];
		FPDF_BOOL got;
		pdfium_char_font font;
		zval zc;

		if (!pdfium_memory_fits(CHAR_BYTES) || !pdfium_char_font_read(&fonts, tp, i, &font)) {
			oom = true;
			break;
		}
		object_init_ex(&zc, pdfium_ce_char);
		zend_object *c = Z_OBJ(zc);

		bool hyphen = pdfium_char_hyphen(tp, i);
		unsigned int next = i + 1 < count ? FPDFText_GetUnicode(tp, i + 1) : 0;

		char_text(pdfium_slot(c, CHAR_TEXT), code_point(prev, unit, next, hyphen));
		prev = unit;
		unit = next;
		FPDFText_GetCharBox(tp, i, &left, &right, &bottom, &top);
		pdfium_rect_init_cached(pdfium_slot(c, CHAR_BOX), &points, left, bottom, right, top);
		FPDFText_GetLooseCharBox(tp, i, &loose);
		pdfium_rect_init_cached(pdfium_slot(c, CHAR_LOOSE_BOX), &points, loose.left, loose.bottom, loose.right,
			loose.top);
		FPDFText_GetCharOrigin(tp, i, &x, &y);
		ZVAL_DOUBLE(pdfium_slot(c, CHAR_X), pdfium_points_cached(&points, (float) x));
		ZVAL_DOUBLE(pdfium_slot(c, CHAR_Y), pdfium_points_cached(&points, (float) y));
		ZVAL_DOUBLE(pdfium_slot(c, CHAR_FONT_SIZE), pdfium_points_cached(&points, (float) FPDFText_GetFontSize(tp, i)));
		pdfium_char_font_init(pdfium_slot(c, CHAR_FONT_NAME), pdfium_slot(c, CHAR_FONT_WEIGHT),
			pdfium_slot(c, CHAR_FONT_FLAGS), &font);
		got = FPDFText_GetFillColor(tp, i, &rgba[0], &rgba[1], &rgba[2], &rgba[3]);
		pdfium_color_init_cached(pdfium_slot(c, CHAR_FILL_COLOR), &fill, got, rgba);
		got = FPDFText_GetStrokeColor(tp, i, &rgba[0], &rgba[1], &rgba[2], &rgba[3]);
		pdfium_color_init_cached(pdfium_slot(c, CHAR_STROKE_COLOR), &stroke, got, rgba);

		ZVAL_DOUBLE(pdfium_slot(c, CHAR_ANGLE), pdfium_char_angle(tp, i));
		ZVAL_BOOL(pdfium_slot(c, CHAR_GENERATED), FPDFText_IsGenerated(tp, i) == 1);
		ZVAL_BOOL(pdfium_slot(c, CHAR_HYPHEN), hyphen);
		ZVAL_BOOL(pdfium_slot(c, CHAR_UNICODE_MAP_ERROR), FPDFText_HasUnicodeMapError(tp, i) == 1);
		add_next_index_zval(return_value, &zc);
	}
	pdfium_font_cache_free(&fonts);
	return oom ? "reading the page characters" : NULL;
}

static placed_char *placed_chars(FPDF_TEXTPAGE tp, int count)
{
	placed_char *chars = safe_emalloc((size_t) count, sizeof(*chars), 0);
	index_span span = {.tp = tp, .chars = count};

	for (int c = 0; c < count; c++) {
		double left = 0, right = 0, bottom = 0, top = 0, x = 0, y = 0;
		unsigned int unit = FPDFText_GetUnicode(tp, c);
		placed_char *pc = &chars[c];

		pc->boxed = FPDFText_GetCharBox(tp, c, &left, &right, &bottom, &top) && left != right && bottom != top;
		pc->x = (float) ((left + right) / 2);
		pc->y = (float) ((bottom + top) / 2);
		pc->space = unit == ' ' || unit == 0xA0 ? (unsigned short) unit : 0;
		pc->line = 0;
		pc->unit = 0;
		if (!pc->boxed) {
			continue;
		}
		FPDFText_GetCharOrigin(tp, c, &x, &y);
		pc->line = y;
		if (pdfium_char_hyphen(tp, c)) {
			pc->unit = '-';
		} else if (unit && unit < PDFIUM_UNMAPPED_MARK && in_text(&span, c)) {
			pc->unit = (unsigned short) unit;
		}
	}
	return chars;
}

static size_t units_in(const placed_char *chars, int count, const double *sides, unsigned short *units)
{
	float left = pdfium_float_side(sides[RECT_LEFT]), bottom = pdfium_float_side(sides[RECT_BOTTOM]);
	float right = pdfium_float_side(sides[RECT_RIGHT]), top = pdfium_float_side(sides[RECT_TOP]);
	size_t kept = 0;
	double line = 0;
	unsigned short spaced = 0;
	bool inside = false, broken = false;

	for (int c = 0; c < count; c++) {
		const placed_char *pc = &chars[c];

		if (pc->boxed && pc->x >= left && pc->x <= right && pc->y >= bottom && pc->y <= top) {
			if (pc->line != line && !inside && broken && kept) {
				units[kept++] = '\r';
				units[kept++] = '\n';
			} else if (spaced) {
				units[kept++] = spaced;
			}
			spaced = 0;
			line = pc->line;
			inside = true;
			broken = false;
			if (pc->unit) {
				units[kept++] = pc->unit;
			}
		} else if (pc->space) {
			if (inside) {
				spaced = pc->space;
				inside = false;
				broken = false;
			}
		} else {
			inside = false;
			broken = true;
		}
	}
	return kept;
}

static const char *texts_in(FPDF_TEXTPAGE tp, const double *sides, uint32_t rects, zval *texts)
{
	int count = FPDFText_CountChars(tp);
	bool fits = true;

	if (count <= 0) {
		for (uint32_t r = 0; r < rects; r++) {
			ZVAL_EMPTY_STRING(&texts[r]);
		}
		return NULL;
	}
	if (!pdfium_memory_fits((size_t) count * (sizeof(placed_char) + 2 * sizeof(unsigned short)))) {
		return "reading the text in the rectangle";
	}
	unsigned short *units = safe_emalloc((size_t) count + 1, 2 * sizeof(*units), 0);
	placed_char *chars = placed_chars(tp, count);

	for (uint32_t r = 0; fits && r < rects; r++) {
		size_t kept = units_in(chars, count, sides + 4 * r, units);

		fits = pdfium_memory_fits(kept * 3 + SPAN_BYTES);
		if (fits) {
			ZVAL_STR(&texts[r], pdfium_utf16le_to_utf8(units, kept));
		}
	}
	efree(units);
	efree(chars);
	return fits ? NULL : "reading the text in the rectangle";
}

static bool gap_unit(unsigned int unit)
{
	return unit == ' ' || unit == '\n' || unit == '\r' || unit == 0xA0;
}

static unsigned int point_before(const unsigned short *units, size_t at)
{
	if (at > 1 && pdfium_low_surrogate(units[at - 1]) && pdfium_high_surrogate(units[at - 2])) {
		return pdfium_surrogate_pair(units[at - 2], units[at - 1]);
	}
	return units[at - 1];
}

static unsigned int point_at(const unsigned short *units, size_t size, size_t at)
{
	if (at + 1 < size && pdfium_high_surrogate(units[at]) && pdfium_low_surrogate(units[at + 1])) {
		return pdfium_surrogate_pair(units[at], units[at + 1]);
	}
	return units[at];
}

static size_t pack_units(const unsigned short *from, size_t size, unsigned short *to, int *first, bool exact)
{
	size_t kept = 0;
	bool run = false;

	for (size_t i = 0; i < size; i++) {
		bool gap = gap_unit(from[i]);

		if ((first && from[i] == PDFIUM_UNMAPPED_MARK) || (gap && run)) {
			continue;
		}
		run = gap;
		if (first) {
			first[kept] = (int) i;
		}
		to[kept++] = gap ? ' ' : exact ? from[i] : pdfium_fold_unit(from[i]);
	}
	return kept;
}

static size_t *needle_links(const unsigned short *needle, size_t length)
{
	size_t *links = safe_emalloc(length, sizeof(*links), 0);

	links[0] = 0;
	for (size_t i = 1, k = 0; i < length; i++) {
		while (k && needle[i] != needle[k]) {
			k = links[k - 1];
		}
		if (needle[i] == needle[k]) {
			k++;
		}
		links[i] = k;
	}
	return links;
}

static bool whole_word(const unsigned short *units, size_t size, size_t from, size_t end)
{
	return !(from && pdfium_word_point(point_before(units, from)) && pdfium_word_point(point_at(units, size, from))) &&
		!(end < size && pdfium_word_point(point_at(units, size, end)) && pdfium_word_point(point_before(units, end)));
}

static size_t unit_end(const unsigned short *text, size_t size, size_t at)
{
	size_t end = at + 1;

	for (size_t i = end; gap_unit(text[at]) && i < size && (gap_unit(text[i]) || text[i] == PDFIUM_UNMAPPED_MARK);
		i++) {
		if (text[i] != PDFIUM_UNMAPPED_MARK) {
			end = i + 1;
		}
	}
	return end;
}

static bool match_append(FPDF_TEXTPAGE tp, int index, int length, const unsigned short *text, size_t size,
	zval *return_value)
{
	int rects = FPDFText_CountRects(tp, index, length);
	zval zm;

	if (!span_fits(return_value, size * 5, rects)) {
		return false;
	}
	unsigned short *units = safe_emalloc(size, sizeof(*units), 0);

	memcpy(units, text, size * sizeof(*units));
	object_init_ex(&zm, pdfium_ce_text_match);
	zend_object *m = Z_OBJ(zm);

	ZVAL_LONG(pdfium_slot(m, MATCH_INDEX), index);
	ZVAL_LONG(pdfium_slot(m, MATCH_LENGTH), length);
	rects_set(pdfium_slot(m, MATCH_RECTS), tp, NULL, 0, rects);
	ZVAL_STR(pdfium_slot(m, MATCH_TEXT), units_to_utf8(units, size));
	efree(units);
	add_next_index_zval(return_value, &zm);
	return true;
}

static const char *search_of(FPDF_TEXTPAGE tp, unsigned short *needle, size_t length, bool exact, bool whole,
	bool overlapping, zval *return_value)
{
	int count = FPDFText_CountChars(tp);
	bool fits = true;

	array_init(return_value);
	if (count <= 0) {
		return NULL;
	}
	if (!pdfium_memory_fits(((size_t) count + 1) * (2 * sizeof(*needle) + sizeof(int)))) {
		return "collecting the search matches";
	}
	unsigned short *text = safe_emalloc((size_t) count + 1, 2 * sizeof(*text), 0), *units = text + count + 1;
	int *first = safe_emalloc((size_t) count + 1, sizeof(*first), 0);
	size_t size = units_got(FPDFText_GetText(tp, 0, count, text));
	index_span span = {.tp = tp, .chars = count};

	mark_text_hyphens(tp, count, text, size);

	size_t packed = pack_units(text, size, units, first, exact);

	length = pack_units(needle, length, needle, NULL, exact);

	size_t *links = needle_links(needle, length);

	for (size_t i = 0, k = 0, next = 0; fits && i < packed; i++) {
		while (k && units[i] != needle[k]) {
			k = links[k - 1];
		}
		if (units[i] != needle[k] || ++k < length) {
			continue;
		}
		size_t from = i + 1 - length;

		k = links[length - 1];
		if (from < next || (whole && !whole_word(units, packed, from, i + 1))) {
			continue;
		}
		size_t end = unit_end(text, size, (size_t) first[i]);
		int index = char_at(&span, first[from]);
		int last = char_at(&span, (int) end - 1);

		fits = match_append(tp, index, last - index + 1, text + first[from], end - (size_t) first[from], return_value);
		next = overlapping ? 0 : i + 1;
	}
	efree(links);
	efree(first);
	efree(text);
	return fits ? NULL : "collecting the search matches";
}

static const char *web_links_of(FPDF_TEXTPAGE tp, zval *return_value)
{
	unsigned short *buf = NULL;
	int cap = 0;
	bool oom = false;

	array_init(return_value);

	FPDF_PAGELINK links = FPDFLink_LoadWebLinks(tp);
	int count = links ? FPDFLink_CountWebLinks(links) : 0;

	for (int i = 0; i < count; i++) {
		int units = FPDFLink_GetURL(links, i, NULL, 0), start = 0, length = 0, n = FPDFLink_CountRects(links, i);
		zval zl;

		if (!span_fits(return_value, (size_t) MAX(units, 0) * 5, n)) {
			oom = true;
			break;
		}
		if (units > cap) {
			cap = units;
			buf = safe_erealloc(buf, (size_t) cap, sizeof(*buf), 0);
		}
		if (!FPDFLink_GetTextRange(links, i, &start, &length)) {
			continue;
		}
		int got = units > 0 ? FPDFLink_GetURL(links, i, buf, units) : 0;

		object_init_ex(&zl, pdfium_ce_web_link);
		zend_object *l = Z_OBJ(zl);

		ZVAL_STR(pdfium_slot(l, WEB_LINK_URL), pdfium_utf16le_to_utf8(buf, units_got(got)));
		ZVAL_LONG(pdfium_slot(l, WEB_LINK_INDEX), start);
		ZVAL_LONG(pdfium_slot(l, WEB_LINK_LENGTH), length);
		rects_set(pdfium_slot(l, WEB_LINK_RECTS), tp, links, i, n);
		add_next_index_zval(return_value, &zl);
	}
	if (links) {
		FPDFLink_CloseWebLinks(links);
	}
	if (buf) {
		efree(buf);
	}
	return oom ? "reading the web links" : NULL;
}

ZEND_METHOD(Pdfium_Page, text)
{
	ZEND_PARSE_PARAMETERS_NONE();
	FPDF_TEXTPAGE tp = enter_text_page(ZEND_THIS);

	if (!tp) {
		RETURN_THROWS();
	}
	const char *oom = text_of(tp, return_value);

	FPDFText_ClosePage(tp);
	pdfium_leave_or_throw(return_value, oom);
}

ZEND_METHOD(Pdfium_TextPage, text)
{
	ZEND_PARSE_PARAMETERS_NONE();
	if (!text_page_live(ZEND_THIS) || !pdfium_enter()) {
		RETURN_THROWS();
	}
	pdfium_leave_or_throw(return_value, text_of(this_text_page(ZEND_THIS), return_value));
}

ZEND_METHOD(Pdfium_TextPage, charCount)
{
	ZEND_PARSE_PARAMETERS_NONE();
	if (!text_page_live(ZEND_THIS) || !pdfium_enter()) {
		RETURN_THROWS();
	}
	int count = FPDFText_CountChars(this_text_page(ZEND_THIS));

	pdfium_leave();
	RETURN_LONG(MAX(count, 0));
}

ZEND_METHOD(Pdfium_TextPage, chars)
{
	zend_long start = 0, length = 0;
	bool rest = true;

	ZEND_PARSE_PARAMETERS_START(0, 2)
	Z_PARAM_OPTIONAL
	Z_PARAM_LONG(start)
	Z_PARAM_LONG_OR_NULL(length, rest)
	ZEND_PARSE_PARAMETERS_END();

	if (!text_page_live(ZEND_THIS)) {
		RETURN_THROWS();
	}
	if (!rest && length < 0) {
		zend_argument_value_error(2, "must not be negative");
		RETURN_THROWS();
	}
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	FPDF_TEXTPAGE tp = this_text_page(ZEND_THIS);
	int count = MAX(FPDFText_CountChars(tp), 0);

	if (start < 0 || start > count) {
		pdfium_leave();
		zend_argument_value_error(1, "must be between 0 and the number of characters (%d)", count);
		RETURN_THROWS();
	}
	int to = rest || length > count - start ? count : (int) (start + length);

	pdfium_leave_or_throw(return_value, chars_of(tp, (int) start, to, return_value));
}

ZEND_METHOD(Pdfium_TextPage, runs)
{
	ZEND_PARSE_PARAMETERS_NONE();
	if (!text_page_live(ZEND_THIS) || !pdfium_enter()) {
		RETURN_THROWS();
	}
	pdfium_leave_or_throw(return_value, pdfium_text_runs(this_text_page(ZEND_THIS), return_value));
}

bool pdfium_rect_sides(const zval *zr, double *sides)
{
	for (int i = 0; i < RECT_SLOTS; i++) {
		zval *side = OBJ_PROP_NUM(Z_OBJ_P(zr), i);

		ZVAL_DEREF(side);
		if (Z_TYPE_P(side) != IS_DOUBLE) {
			return false;
		}
		sides[i] = Z_DVAL_P(side);
	}
	return true;
}

const char *pdfium_rect_fault(const zval *zr, double *sides)
{
	static const char order[] = "finite sides, with left not greater than right "
								"and bottom not greater than top";
	const char *fault = pdfium_coords_read(zr, sides, RECT_SLOTS, "every side set", order);

	if (fault) {
		return fault;
	}
	return sides[RECT_LEFT] > sides[RECT_RIGHT] || sides[RECT_BOTTOM] > sides[RECT_TOP] ? order : NULL;
}

ZEND_METHOD(Pdfium_TextPage, textIn)
{
	zval *zr;
	double sides[RECT_SLOTS];

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJECT_OF_CLASS(zr, pdfium_ce_rect)
	ZEND_PARSE_PARAMETERS_END();

	if (!text_page_live(ZEND_THIS)) {
		RETURN_THROWS();
	}
	const char *fault = pdfium_rect_fault(zr, sides);

	if (fault) {
		zend_argument_value_error(1, "must have %s", fault);
		RETURN_THROWS();
	}
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	pdfium_leave_or_throw(return_value, texts_in(this_text_page(ZEND_THIS), sides, 1, return_value));
}

ZEND_METHOD(Pdfium_TextPage, textInEach)
{
	HashTable *rects;
	zval *zr;
	zend_string *key;
	zend_ulong index;
	uint32_t r = 0;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_ARRAY_HT(rects)
	ZEND_PARSE_PARAMETERS_END();

	if (!text_page_live(ZEND_THIS)) {
		RETURN_THROWS();
	}
	uint32_t count = zend_hash_num_elements(rects);

	if (!pdfium_fits_or_throw((size_t) count * (RECT_SLOTS * sizeof(double) + 2 * sizeof(zval) + SPAN_BYTES),
			"reading the text in the rectangle")) {
		RETURN_THROWS();
	}
	double *sides = safe_emalloc(count, RECT_SLOTS * sizeof(*sides), 0);
	zval *texts = safe_emalloc(count, sizeof(*texts), 0);

	for (r = 0; r < count; r++) {
		ZVAL_UNDEF(&texts[r]);
	}
	r = 0;
	ZEND_HASH_FOREACH_VAL(rects, zr)
	{
		ZVAL_DEREF(zr);
		if (Z_TYPE_P(zr) != IS_OBJECT || Z_OBJCE_P(zr) != pdfium_ce_rect) {
			zend_argument_type_error(1, "must contain only %s objects", ZSTR_VAL(pdfium_ce_rect->name));
			break;
		}
		const char *fault = pdfium_rect_fault(zr, sides + RECT_SLOTS * r++);

		if (fault) {
			zend_argument_value_error(1, "must contain only rectangles with %s", fault);
			break;
		}
	}
	ZEND_HASH_FOREACH_END();

	if (!EG(exception) && pdfium_enter()) {
		pdfium_leave_or_throw(return_value, texts_in(this_text_page(ZEND_THIS), sides, count, texts));
	}
	if (EG(exception)) {
		for (r = 0; r < count; r++) {
			zval_ptr_dtor(&texts[r]);
		}
	} else {
		r = 0;
		array_init_size(return_value, count);
		ZEND_HASH_FOREACH_KEY(rects, index, key)
		{
			if (key) {
				zend_hash_add_new(Z_ARRVAL_P(return_value), key, &texts[r++]);
			} else {
				zend_hash_index_add_new(Z_ARRVAL_P(return_value), index, &texts[r++]);
			}
		}
		ZEND_HASH_FOREACH_END();
	}
	efree(texts);
	efree(sides);
}

ZEND_METHOD(Pdfium_TextPage, search)
{
	zend_string *needle;
	bool match_case = false, whole_word = false, overlapping = false;

	ZEND_PARSE_PARAMETERS_START(1, 4)
	Z_PARAM_STR(needle)
	Z_PARAM_OPTIONAL
	Z_PARAM_BOOL(match_case)
	Z_PARAM_BOOL(whole_word)
	Z_PARAM_BOOL(overlapping)
	ZEND_PARSE_PARAMETERS_END();

	if (!text_page_live(ZEND_THIS)) {
		RETURN_THROWS();
	}
	if (!ZSTR_LEN(needle)) {
		zend_argument_value_error(1, "must not be empty");
		RETURN_THROWS();
	}
	size_t count;

	if (!pdfium_utf16_arg_units(needle, 1, &count) ||
		!pdfium_fits_or_throw(count * (sizeof(unsigned short) + sizeof(size_t)), "converting the needle")) {
		RETURN_THROWS();
	}
	unsigned short *units = pdfium_utf8_to_utf16le_sized(needle, count);

	if (pdfium_enter()) {
		pdfium_leave_or_throw(return_value,
			search_of(this_text_page(ZEND_THIS), units, count, match_case, whole_word, overlapping, return_value));
	}
	efree(units);
}

ZEND_METHOD(Pdfium_TextPage, webLinks)
{
	ZEND_PARSE_PARAMETERS_NONE();
	if (!text_page_live(ZEND_THIS) || !pdfium_enter()) {
		RETURN_THROWS();
	}
	pdfium_leave_or_throw(return_value, web_links_of(this_text_page(ZEND_THIS), return_value));
}

ZEND_METHOD(Pdfium_TextPage, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

ZEND_METHOD(Pdfium_Page, textPage)
{
	pdfium_page_handle *ph = pdfium_this_page(ZEND_THIS);

	ZEND_PARSE_PARAMETERS_NONE();
	object_init_ex(return_value, pdfium_ce_text_page);
	pdfium_text_page *t = pdfium_text_page_from_obj(Z_OBJ_P(return_value));

	t->ph = ph;
	pdfium_page_handle_addref(ph);
	t->tp = enter_text_page(ZEND_THIS);
	if (!t->tp) {
		zval_ptr_dtor(return_value);
		ZVAL_NULL(return_value);
		RETURN_THROWS();
	}
	pdfium_leave();
}

void pdfium_text_page_free_obj(zend_object *obj)
{
	pdfium_text_page *t = pdfium_text_page_from_obj(obj);

	if (t->tp) {
		pdfium_enter_wait();
		FPDFText_ClosePage(t->tp);
		pdfium_leave();
	}
	if (t->ph) {
		pdfium_page_handle_release(t->ph);
	}
	zend_object_std_dtor(obj);
}
