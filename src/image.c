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
	FPDF_IMAGEOBJ_METADATA meta = {.marked_content_id = -1};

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

static bool string_fits(size_t len)
{
	return len <= SIZE_MAX - sizeof(zend_string) && pdfium_memory_fits(sizeof(zend_string) + len);
}

typedef unsigned long (*image_data_getter)(FPDF_PAGEOBJECT image_object, void *buffer, unsigned long buflen);

static void image_data_return(INTERNAL_FUNCTION_PARAMETERS, image_data_getter get, const char *oom_what,
	const char *fail_what)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	unsigned long len = get(r->obj, NULL, 0);

	if (!len) {
		pdfium_leave();
		RETURN_NULL();
	}
	if (!string_fits(len)) {
		pdfium_leave();
		pdfium_memory_throw(oom_what);
		RETURN_THROWS();
	}
	zend_string *s = zend_string_alloc(len, 0);
	unsigned long got = get(r->obj, ZSTR_VAL(s), len);

	pdfium_leave();
	if (got != len) {
		zend_string_efree(s);
		zend_throw_exception(pdfium_ce_format_exception, fail_what, 0);
		RETURN_THROWS();
	}
	ZSTR_VAL(s)[len] = '\0';
	RETURN_STR(s);
}

ZEND_METHOD(Pdfium_ImageObject, rawData)
{
	image_data_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFImageObj_GetImageDataRaw, "reading the raw image data",
		"Cannot read the raw image data");
}

ZEND_METHOD(Pdfium_ImageObject, decodedData)
{
	image_data_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, FPDFImageObj_GetImageDataDecoded,
		"reading the decoded image data", "Cannot read the decoded image data");
}

static bool filter_append(zval *into, FPDF_PAGEOBJECT obj, int index, bool *oom)
{
	unsigned long len = FPDFImageObj_GetImageFilter(obj, index, NULL, 0);

	if (!len) {
		return true;
	}
	if (!string_fits(len)) {
		*oom = true;
		return false;
	}
	zend_string *s = zend_string_alloc(len, 0);
	unsigned long got = FPDFImageObj_GetImageFilter(obj, index, ZSTR_VAL(s), len);

	if (got != len) {
		zend_string_efree(s);
		return false;
	}
	size_t str_len = ZSTR_VAL(s)[len - 1] == '\0' ? len - 1 : len;

	if (str_len == 0) {
		zend_string_efree(s);
		add_next_index_str(into, ZSTR_EMPTY_ALLOC());
		return true;
	}
	ZSTR_LEN(s) = str_len;
	ZSTR_VAL(s)[str_len] = '\0';
	add_next_index_str(into, s);
	return true;
}

ZEND_METHOD(Pdfium_ImageObject, filters)
{
	bool oom = false, bad = false;
	size_t arr_bytes = 0;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	int count = FPDFImageObj_GetImageFilterCount(r->obj);

	if (count <= 0) {
		ZVAL_EMPTY_ARRAY(return_value);
	} else if (!pdfium_packed_array_bytes(count, &arr_bytes) || !pdfium_memory_fits(arr_bytes)) {
		oom = true;
	} else {
		array_init_size(return_value, (uint32_t) count);
		zend_hash_real_init_packed(Z_ARRVAL_P(return_value));
		for (int i = 0; i < count; i++) {
			if (!filter_append(return_value, r->obj, i, &oom)) {
				bad = !oom;
				break;
			}
		}
	}
	if (bad) {
		pdfium_leave();
		zval_ptr_dtor(return_value);
		ZVAL_NULL(return_value);
		zend_throw_exception(pdfium_ce_format_exception, "Cannot read the image filters", 0);
		RETURN_THROWS();
	}
	pdfium_leave_or_throw(return_value, oom ? "reading the image filters" : NULL);
}

ZEND_METHOD(Pdfium_ImageObject, iccProfile)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	pdfium_page_handle *ph = pdfium_object_record_page(r);

	if (!ph) {
		pdfium_leave();
		RETURN_NULL();
	}
	size_t out_len = 0;

	if (!FPDFImageObj_GetIccProfileDataDecoded(r->obj, ph->page, NULL, 0, &out_len) || !out_len) {
		pdfium_leave();
		RETURN_NULL();
	}
	if (!string_fits(out_len)) {
		pdfium_leave();
		pdfium_memory_throw("reading the image's ICC profile");
		RETURN_THROWS();
	}
	zend_string *s = zend_string_alloc(out_len, 0);
	size_t got = 0;
	bool ok = FPDFImageObj_GetIccProfileDataDecoded(r->obj, ph->page, (uint8_t *) ZSTR_VAL(s), out_len, &got);

	pdfium_leave();
	if (!ok || got != out_len) {
		zend_string_efree(s);
		zend_throw_exception(pdfium_ce_format_exception, "Cannot read the image's ICC profile", 0);
		RETURN_THROWS();
	}
	ZSTR_VAL(s)[out_len] = '\0';
	RETURN_STR(s);
}

ZEND_METHOD(Pdfium_ImageObject, bitmap)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	FPDF_BITMAP bmp = FPDFImageObj_GetBitmap(r->obj);

	if (!bmp) {
		pdfium_leave();
		RETURN_NULL();
	}
	pdfium_bitmap_from_fpdf(return_value, bmp, "the image bitmap");
}

ZEND_METHOD(Pdfium_ImageObject, renderedBitmap)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	if (!r->h) {
		pdfium_leave();
		RETURN_NULL();
	}
	pdfium_page_handle *ph = pdfium_object_record_page(r);
	FPDF_BITMAP bmp = FPDFImageObj_GetRenderedBitmap(r->h->doc, ph ? ph->page : NULL, r->obj);

	if (!bmp) {
		pdfium_leave();
		RETURN_NULL();
	}
	pdfium_bitmap_from_fpdf(return_value, bmp, "the rendered image bitmap");
}
