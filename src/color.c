#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_progressive.h>
#include "zend_exceptions.h"

bool pdfium_color_slots_match(void)
{
	return pdfium_slots_named(pdfium_ce_color, "red green blue alpha");
}

bool pdfium_color_scheme_slots_match(void)
{
	return pdfium_slots_named(pdfium_ce_color_scheme, "pathFill pathStroke textFill textStroke");
}

const char *pdfium_color_scheme_fault(const zval *zv, FPDF_COLORSCHEME *out)
{
	FPDF_DWORD *dst[COLOR_SCHEME_SLOTS] = {
		&out->path_fill_color,
		&out->path_stroke_color,
		&out->text_fill_color,
		&out->text_stroke_color,
	};
	unsigned char rgba[COLOR_SLOTS];

	for (int i = 0; i < COLOR_SCHEME_SLOTS; i++) {
		zval *slot = OBJ_PROP_NUM(Z_OBJ_P(zv), i);

		ZVAL_DEREF(slot);
		if (Z_TYPE_P(slot) != IS_OBJECT || Z_OBJCE_P(slot) != pdfium_ce_color) {
			return "every colour set";
		}
		const char *fault = pdfium_color_fault(slot, rgba);

		if (fault) {
			return fault;
		}
		*dst[i] =
			((uint32_t) rgba[3] << 24) | ((uint32_t) rgba[0] << 16) | ((uint32_t) rgba[1] << 8) | (uint32_t) rgba[2];
	}
	return NULL;
}

ZEND_METHOD(Pdfium_ColorScheme, __construct)
{
	static const char *const names[COLOR_SCHEME_SLOTS] = {"pathFill", "pathStroke", "textFill", "textStroke"};
	zval *colors[COLOR_SCHEME_SLOTS];
	unsigned char rgba[COLOR_SLOTS];

	ZEND_PARSE_PARAMETERS_START(COLOR_SCHEME_SLOTS, COLOR_SCHEME_SLOTS)
	Z_PARAM_OBJECT_OF_CLASS(colors[COLOR_SCHEME_PATH_FILL], pdfium_ce_color)
	Z_PARAM_OBJECT_OF_CLASS(colors[COLOR_SCHEME_PATH_STROKE], pdfium_ce_color)
	Z_PARAM_OBJECT_OF_CLASS(colors[COLOR_SCHEME_TEXT_FILL], pdfium_ce_color)
	Z_PARAM_OBJECT_OF_CLASS(colors[COLOR_SCHEME_TEXT_STROKE], pdfium_ce_color)
	ZEND_PARSE_PARAMETERS_END();

	for (uint32_t i = 0; i < COLOR_SCHEME_SLOTS; i++) {
		const char *fault = pdfium_color_fault(colors[i], rgba);

		if (fault) {
			zend_argument_value_error(i + 1, "must have %s", fault);
			RETURN_THROWS();
		}
	}
	for (uint32_t i = 0; i < COLOR_SCHEME_SLOTS; i++) {
		zend_update_property(pdfium_ce_color_scheme, Z_OBJ_P(ZEND_THIS), names[i], strlen(names[i]), colors[i]);
		if (EG(exception)) {
			RETURN_THROWS();
		}
	}
}

bool pdfium_color_args(INTERNAL_FUNCTION_PARAMETERS, zend_long *rgba, bool with_alpha)
{
	if (with_alpha) {
		rgba[3] = 255;

		ZEND_PARSE_PARAMETERS_START(3, 4)
		Z_PARAM_LONG(rgba[0])
		Z_PARAM_LONG(rgba[1])
		Z_PARAM_LONG(rgba[2])
		Z_PARAM_OPTIONAL
		Z_PARAM_LONG(rgba[3])
		ZEND_PARSE_PARAMETERS_END_EX(return false);
	} else {
		ZEND_PARSE_PARAMETERS_START(3, 3)
		Z_PARAM_LONG(rgba[0])
		Z_PARAM_LONG(rgba[1])
		Z_PARAM_LONG(rgba[2])
		ZEND_PARSE_PARAMETERS_END_EX(return false);
	}

	uint32_t count = with_alpha ? COLOR_SLOTS : 3;

	for (uint32_t i = 0; i < count; i++) {
		if (rgba[i] < 0 || rgba[i] > 255) {
			zend_argument_value_error(i + 1, "must be between 0 and 255");
			return false;
		}
	}
	return true;
}

ZEND_METHOD(Pdfium_Color, __construct)
{
	static const char *const names[] = {"red", "green", "blue", "alpha"};
	zend_long c[COLOR_SLOTS];

	if (!pdfium_color_args(INTERNAL_FUNCTION_PARAM_PASSTHRU, c, true)) {
		RETURN_THROWS();
	}
	for (uint32_t i = 0; i < COLOR_SLOTS; i++) {
		zend_update_property_long(pdfium_ce_color, Z_OBJ_P(ZEND_THIS), names[i], strlen(names[i]), c[i]);
		if (EG(exception)) {
			RETURN_THROWS();
		}
	}
}

const char *pdfium_color_fault(const zval *zv, unsigned char *rgba)
{
	bool in_range = true;

	for (int i = 0; i < COLOR_SLOTS; i++) {
		zval *slot = OBJ_PROP_NUM(Z_OBJ_P(zv), i);

		ZVAL_DEREF(slot);
		if (Z_TYPE_P(slot) != IS_LONG) {
			return "every component set";
		}
		zend_long v = Z_LVAL_P(slot);

		if (v < 0 || v > 255) {
			in_range = false;
		} else {
			rgba[i] = (unsigned char) v;
		}
	}
	return in_range ? NULL : "components between 0 and 255";
}

void pdfium_color_init(zval *zv, const zend_long *rgba)
{
	object_init_ex(zv, pdfium_ce_color);
	for (int i = 0; i < COLOR_SLOTS; i++) {
		ZVAL_LONG(pdfium_slot(Z_OBJ_P(zv), i), rgba[i]);
	}
}

void pdfium_color_init_clamped(zval *zv, const unsigned int *rgba)
{
	zend_long channels[COLOR_SLOTS];

	for (int i = 0; i < COLOR_SLOTS; i++) {
		channels[i] = rgba[i] > INT_MAX ? 0 : MIN(rgba[i], 255);
	}
	pdfium_color_init(zv, channels);
}
