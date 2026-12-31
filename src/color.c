#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include "zend_exceptions.h"

static const char *const channel_names[COLOR_SLOTS] = {"red", "green", "blue", "alpha"};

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
	zend_long c[COLOR_SLOTS];

	if (!pdfium_color_args(INTERNAL_FUNCTION_PARAM_PASSTHRU, c, true)) {
		RETURN_THROWS();
	}
	for (uint32_t i = 0; i < COLOR_SLOTS; i++) {
		zend_update_property_long(pdfium_ce_color, Z_OBJ_P(ZEND_THIS), channel_names[i], strlen(channel_names[i]),
			c[i]);
		if (EG(exception)) {
			RETURN_THROWS();
		}
	}
}

const char *pdfium_color_fault(const zval *zv, unsigned char *rgba)
{
	bool in_range = true;

	for (int i = 0; i < COLOR_SLOTS; i++) {
		zval rv;
		zval *channel =
			zend_read_property(pdfium_ce_color, Z_OBJ_P(zv), channel_names[i], strlen(channel_names[i]), true, &rv);

		ZVAL_DEREF(channel);
		if (Z_TYPE_P(channel) != IS_LONG) {
			return "every component set";
		}
		zend_long v = Z_LVAL_P(channel);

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
		zend_update_property_long(pdfium_ce_color, Z_OBJ_P(zv), channel_names[i], strlen(channel_names[i]), rgba[i]);
	}
}

unsigned int pdfium_color_channel(unsigned int channel)
{
	return channel > INT_MAX ? 0 : MIN(channel, 255);
}

void pdfium_color_init_clamped(zval *zv, const unsigned int *rgba)
{
	zend_long channels[COLOR_SLOTS];

	for (int i = 0; i < COLOR_SLOTS; i++) {
		channels[i] = pdfium_color_channel(rgba[i]);
	}
	pdfium_color_init(zv, channels);
}

void pdfium_color_init_cached(zval *zv, pdfium_color_cache *cache, bool known, const unsigned int *rgba)
{
	if (!known) {
		ZVAL_NULL(zv);
	} else if (cache->color && !memcmp(cache->rgba, rgba, sizeof(cache->rgba))) {
		ZVAL_OBJ_COPY(zv, cache->color);
	} else {
		pdfium_color_init_clamped(zv, rgba);
		memcpy(cache->rgba, rgba, sizeof(cache->rgba));
		cache->color = Z_OBJ_P(zv);
	}
}
