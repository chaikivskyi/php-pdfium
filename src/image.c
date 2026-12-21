#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include "zend_enum.h"
#include "zend_exceptions.h"

enum {
	IMG_META_WIDTH,
	IMG_META_HEIGHT,
	IMG_META_HORIZONTAL_DPI,
	IMG_META_VERTICAL_DPI,
	IMG_META_BITS_PER_PIXEL,
	IMG_META_COLOR_SPACE,
	IMG_META_MARKED_CONTENT_ID,
};

static const char *const color_space_cases[] = {
	"Unknown",
	"DeviceGray",
	"DeviceRgb",
	"DeviceCmyk",
	"CalGray",
	"CalRgb",
	"Lab",
	"IccBased",
	"Separation",
	"DeviceN",
	"Indexed",
	"Pattern",
};

ZEND_METHOD(Pdfium_ImageMetadata, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

bool pdfium_image_slots_match(void)
{
	return pdfium_slots_named(pdfium_ce_image_metadata,
		"width height horizontalDpi verticalDpi bitsPerPixel colorSpace markedContentId");
}

static void pixel_size_return(INTERNAL_FUNCTION_PARAMETERS, bool want_width)
{
	unsigned int width = 0, height = 0;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	bool ok = FPDFImageObj_GetImagePixelSize(r->obj, &width, &height);

	pdfium_leave();
	if (!ok) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot read the image's pixel size", 0);
		RETURN_THROWS();
	}
	unsigned int value = want_width ? width : height;

#if SIZEOF_ZEND_LONG == 4
	if (value > (unsigned int) ZEND_LONG_MAX) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot read the image's pixel size", 0);
		RETURN_THROWS();
	}
#endif
	RETURN_LONG((zend_long) value);
}

ZEND_METHOD(Pdfium_ImageObject, pixelWidth)
{
	pixel_size_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, true);
}

ZEND_METHOD(Pdfium_ImageObject, pixelHeight)
{
	pixel_size_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, false);
}

static double dpi_value(float value)
{
	return zend_finite(value) ? pdfium_points(value) : 0.0;
}

ZEND_METHOD(Pdfium_ImageObject, metadata)
{
	FPDF_IMAGEOBJ_METADATA meta = {0};

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	pdfium_page_handle *ph = pdfium_object_record_page(r);
	bool ok = FPDFImageObj_GetImageMetadata(r->obj, ph ? ph->page : NULL, &meta);

	pdfium_leave();
	if (!ok) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot read the image's metadata", 0);
		RETURN_THROWS();
	}
#if SIZEOF_ZEND_LONG == 4
	if (meta.width > (unsigned int) ZEND_LONG_MAX || meta.height > (unsigned int) ZEND_LONG_MAX ||
		meta.bits_per_pixel > (unsigned int) ZEND_LONG_MAX) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot read the image's metadata", 0);
		RETURN_THROWS();
	}
#endif
	object_init_ex(return_value, pdfium_ce_image_metadata);
	zend_object *obj = Z_OBJ_P(return_value);

	ZVAL_LONG(pdfium_slot(obj, IMG_META_WIDTH), (zend_long) meta.width);
	ZVAL_LONG(pdfium_slot(obj, IMG_META_HEIGHT), (zend_long) meta.height);
	ZVAL_DOUBLE(pdfium_slot(obj, IMG_META_HORIZONTAL_DPI), dpi_value(meta.horizontal_dpi));
	ZVAL_DOUBLE(pdfium_slot(obj, IMG_META_VERTICAL_DPI), dpi_value(meta.vertical_dpi));
	if (meta.bits_per_pixel == 0) {
		ZVAL_NULL(pdfium_slot(obj, IMG_META_BITS_PER_PIXEL));
	} else {
		ZVAL_LONG(pdfium_slot(obj, IMG_META_BITS_PER_PIXEL), (zend_long) meta.bits_per_pixel);
	}
	ZVAL_OBJ_COPY(pdfium_slot(obj, IMG_META_COLOR_SPACE),
		zend_enum_get_case_cstr(pdfium_ce_color_space, PDFIUM_CASE_NAME(color_space_cases, meta.colorspace)));
	if (meta.marked_content_id < 0) {
		ZVAL_NULL(pdfium_slot(obj, IMG_META_MARKED_CONTENT_ID));
	} else {
		ZVAL_LONG(pdfium_slot(obj, IMG_META_MARKED_CONTENT_ID), meta.marked_content_id);
	}
}
