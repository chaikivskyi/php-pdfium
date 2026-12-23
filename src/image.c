#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include "zend_enum.h"
#include "zend_exceptions.h"
#include <limits.h>
#include <string.h>

#define PDFIUM_JPEG_MAX_BYTES 0x80000000ULL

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

static bool image_pixel_size(FPDF_PAGEOBJECT obj, unsigned int *width, unsigned int *height)
{
	return FPDFImageObj_GetImagePixelSize(obj, width, height) && *width && *height;
}

static void pixel_size_return(INTERNAL_FUNCTION_PARAMETERS, bool want_width)
{
	unsigned int width = 0, height = 0;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_object_record *r = pdfium_page_object_enter(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	bool ok = image_pixel_size(r->obj, &width, &height);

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
	if (!ok || !meta.width || !meta.height) {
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
	unsigned int width = 0, height = 0;

	if (!image_pixel_size(r->obj, &width, &height)) {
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

#define PDFIUM_LOADED_PAGES_STACK 64

typedef struct {
	FPDF_PAGE stack[PDFIUM_LOADED_PAGES_STACK];
	FPDF_PAGE *pages;
	int count;
} loaded_pages;

bool pdfium_image_obj_is_empty(FPDF_PAGEOBJECT obj)
{
	unsigned int w = 0, h = 0;

	return FPDFPageObj_GetType(obj) == FPDF_PAGEOBJ_IMAGE && !image_pixel_size(obj, &w, &h);
}

static bool collect_loaded_pages(pdfium_doc_handle *h, loaded_pages *lp)
{
	lp->pages = NULL;
	lp->count = 0;
	if (!h) {
		return true;
	}
	size_t count = 0;

	for (pdfium_page_handle *ph = h->pages; ph; ph = ph->next) {
		if (ph->page) {
			count++;
		}
	}
	if (count == 0) {
		return true;
	}
	FPDF_PAGE *pages = lp->stack;

	if (count > PDFIUM_LOADED_PAGES_STACK) {
		if (count > (size_t) INT_MAX || count > SIZE_MAX / sizeof(FPDF_PAGE) ||
			!pdfium_memory_fits(count * sizeof(FPDF_PAGE))) {
			return false;
		}
		pages = safe_emalloc(count, sizeof(FPDF_PAGE), 0);
	}
	int i = 0;

	for (pdfium_page_handle *ph = h->pages; ph; ph = ph->next) {
		if (ph->page) {
			pages[i++] = ph->page;
		}
	}
	lp->pages = pages;
	lp->count = i;
	return true;
}

static void release_loaded_pages(loaded_pages *lp)
{
	if (lp->pages && lp->pages != lp->stack) {
		efree(lp->pages);
	}
	lp->pages = NULL;
	lp->count = 0;
}

typedef struct {
	const unsigned char *data;
	size_t len;
} jpeg_mem_reader;

static int jpeg_mem_get_block(void *param, unsigned long position, unsigned char *buf, unsigned long size)
{
	const jpeg_mem_reader *src = param;

	if (position > src->len || size > src->len - position) {
		return 0;
	}
	if (size > 0) {
		memcpy(buf, src->data + position, size);
	}
	return 1;
}

static bool pdfium_image_set_bitmap_raw(FPDF_PAGE *pages, int page_count, FPDF_PAGEOBJECT obj, unsigned char *pixels,
	int width, int height, int stride, int format, bool *oom)
{
	FPDF_BITMAP bmp = FPDFBitmap_CreateEx(width, height, format, pixels, stride);

	if (!bmp) {
		*oom = true;
		return false;
	}
	bool ok = FPDFImageObj_SetBitmap(pages, page_count, obj, bmp);

	FPDFBitmap_Destroy(bmp);
	return ok;
}

static bool pdfium_image_load_jpeg_mem(FPDF_PAGE *pages, int page_count, FPDF_PAGEOBJECT obj, const unsigned char *data,
	size_t len, unsigned int *out_w, unsigned int *out_h)
{
	jpeg_mem_reader src = {.data = data, .len = len};
	FPDF_FILEACCESS access = {
		.m_FileLen = (unsigned long) len,
		.m_GetBlock = jpeg_mem_get_block,
		.m_Param = &src,
	};

	if (!FPDFImageObj_LoadJpegFileInline(pages, page_count, obj, &access)) {
		return false;
	}
	unsigned int w = 0, h = 0;

	if (!image_pixel_size(obj, &w, &h)) {
		return false;
	}
	if (out_w) {
		*out_w = w;
	}
	if (out_h) {
		*out_h = h;
	}
	return true;
}

static bool check_jpeg_file_size(size_t len)
{
	if (len >= PDFIUM_JPEG_MAX_BYTES) {
		zend_throw_exception(pdfium_ce_format_exception, "JPEG file is too large for PDFium (2 GiB or more)", 0);
		return false;
	}
	return true;
}

static bool check_jpeg_header_or_throw(const unsigned char *data, size_t len)
{
	if (!pdfium_jpeg_header_ok(data, len)) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot load JPEG image", 0);
		return false;
	}
	return true;
}

static void image_load_jpeg(zval *self, const unsigned char *data, size_t len)
{
	if (!check_jpeg_header_or_throw(data, len)) {
		return;
	}
	pdfium_object_record *r = pdfium_page_object_enter_edit(self);

	if (!r) {
		return;
	}
	loaded_pages lp;

	if (!collect_loaded_pages(r->h, &lp)) {
		pdfium_leave();
		pdfium_memory_throw("loading the JPEG image");
		return;
	}
	bool ok = pdfium_image_load_jpeg_mem(lp.pages, lp.count, r->obj, data, len, NULL, NULL);

	release_loaded_pages(&lp);
	pdfium_leave();
	if (!ok) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot load JPEG image", 0);
		return;
	}
	pdfium_page_handle *ph = pdfium_object_record_page(r);

	if (ph) {
		pdfium_page_mark_dirty(ph);
	}
}

ZEND_METHOD(Pdfium_ImageObject, create)
{
	zval *zdoc;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJECT_OF_CLASS(zdoc, pdfium_ce_document)
	ZEND_PARSE_PARAMETERS_END();
	pdfium_doc_handle *h = pdfium_this_document(zdoc);

	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	FPDF_PAGEOBJECT obj = FPDFPageObj_NewImageObj(h->doc);

	pdfium_leave();
	if (!obj) {
		pdfium_out_of_memory_throw("creating the image object");
		RETURN_THROWS();
	}
	RETURN_OBJ(pdfium_page_object_new_owned(pdfium_ce_image_object, h, obj));
}

ZEND_METHOD(Pdfium_ImageObject, setBitmap)
{
	zval *zb;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_OBJECT_OF_CLASS(zb, pdfium_ce_bitmap)
	ZEND_PARSE_PARAMETERS_END();
	pdfium_bitmap *bmp = pdfium_bitmap_from_obj(Z_OBJ_P(zb));
	pdfium_object_record *r = pdfium_page_object_enter_edit(ZEND_THIS);

	if (!r) {
		RETURN_THROWS();
	}
	loaded_pages lp;

	if (!collect_loaded_pages(r->h, &lp)) {
		pdfium_leave();
		pdfium_memory_throw("setting the image bitmap");
		RETURN_THROWS();
	}
	bool oom = false;
	bool ok = pdfium_image_set_bitmap_raw(lp.pages, lp.count, r->obj, bmp->pixels, bmp->width, bmp->height, bmp->stride,
		bmp->format, &oom);

	release_loaded_pages(&lp);
	if (oom) {
		pdfium_leave();
		pdfium_out_of_memory_throw("setting the image bitmap");
		RETURN_THROWS();
	}
	pdfium_page_object_edit_done(r, ok, "bitmap");
}

ZEND_METHOD(Pdfium_ImageObject, loadJpegString)
{
	zend_string *bytes;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_STR(bytes)
	ZEND_PARSE_PARAMETERS_END();
	if (!ZSTR_LEN(bytes)) {
		zend_argument_value_error(1, "must not be empty");
		RETURN_THROWS();
	}
	if (ZSTR_LEN(bytes) >= PDFIUM_JPEG_MAX_BYTES) {
		zend_argument_value_error(1, "must be less than 2 GiB");
		RETURN_THROWS();
	}
	image_load_jpeg(ZEND_THIS, (const unsigned char *) ZSTR_VAL(bytes), ZSTR_LEN(bytes));
}

ZEND_METHOD(Pdfium_ImageObject, loadJpegFile)
{
	char *path;
	size_t path_len;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_PATH(path, path_len)
	ZEND_PARSE_PARAMETERS_END();
	if (!pdfium_path_given(path_len)) {
		RETURN_THROWS();
	}
	// Fail fast before running stream I/O; image_load_jpeg() re-checks under the lock after reading
	// because a stream wrapper can mutate or detach the object or a competing Page handle.
	if (!pdfium_page_object_enter_edit(ZEND_THIS)) {
		RETURN_THROWS();
	}
	pdfium_leave();
	zend_string *bytes = pdfium_read_file(path);

	if (!bytes) {
		RETURN_THROWS();
	}
	if (!ZSTR_LEN(bytes)) {
		zend_string_release(bytes);
		zend_throw_exception(pdfium_ce_format_exception, "Cannot load JPEG image: file is empty", 0);
		RETURN_THROWS();
	}
	if (!check_jpeg_file_size(ZSTR_LEN(bytes))) {
		zend_string_release(bytes);
		RETURN_THROWS();
	}
	image_load_jpeg(ZEND_THIS, (const unsigned char *) ZSTR_VAL(bytes), ZSTR_LEN(bytes));
	zend_string_release(bytes);
}

static void close_partial_doc(FPDF_DOCUMENT doc)
{
	pdfium_enter_wait();
	FPDF_CloseDocument(doc);
	pdfium_leave();
}

typedef struct {
	zend_string *raw;
	unsigned char *decoded;
	unsigned char *pixels;
	int width;
	int height;
	int stride;
	int format;
	bool is_jpeg;
} loaded_image;

static bool image_page_size(unsigned int pw, unsigned int ph, double dpi, float *w, float *h)
{
	double dw = (double) pw * 72.0 / dpi;
	double dh = (double) ph * 72.0 / dpi;

	*w = pdfium_float_side(dw);
	*h = pdfium_float_side(dh);
	if (!zend_finite(dw) || !zend_finite(dh) || !pdfium_fits_float(dw) || !pdfium_fits_float(dh) || *w <= 0.0f ||
		*h <= 0.0f) {
		zend_argument_value_error(2, "produces a page size outside the valid single-precision float range");
		return false;
	}
	return true;
}

static bool append_image_page(FPDF_DOCUMENT doc, int page_index, double dpi, const loaded_image *img)
{
	float w = 0.0f, h = 0.0f;

	if (!img->is_jpeg && !image_page_size((unsigned int) img->width, (unsigned int) img->height, dpi, &w, &h)) {
		return false;
	}
	if (!pdfium_enter()) {
		return false;
	}
	FPDF_PAGEOBJECT img_obj = FPDFPageObj_NewImageObj(doc);
	FPDF_PAGE page = NULL;

	if (!img_obj) {
		pdfium_out_of_memory_throw("creating the image object");
		goto fail;
	}
	if (img->is_jpeg) {
		unsigned int pw = 0, ph = 0;

		if (!pdfium_image_load_jpeg_mem(NULL, 0, img_obj, (const unsigned char *) ZSTR_VAL(img->raw),
				ZSTR_LEN(img->raw), &pw, &ph)) {
			zend_throw_exception(pdfium_ce_format_exception, "Cannot load JPEG image", 0);
			goto fail;
		}
		if (!image_page_size(pw, ph, dpi, &w, &h)) {
			goto fail;
		}
	} else {
		bool oom = false;

		if (!pdfium_image_set_bitmap_raw(NULL, 0, img_obj, img->pixels, img->width, img->height, img->stride,
				img->format, &oom)) {
			if (oom) {
				pdfium_out_of_memory_throw("setting the image bitmap");
			} else {
				zend_throw_exception(pdfium_ce_exception, "Cannot set the image bitmap", 0);
			}
			goto fail;
		}
	}
	page = FPDFPage_New(doc, page_index, w, h);
	if (!page) {
		pdfium_out_of_memory_throw("creating a page");
		goto fail;
	}
	FS_MATRIX m = {w, 0.0f, 0.0f, h, 0.0f, 0.0f};

	if (!FPDFPageObj_SetMatrix(img_obj, &m)) {
		zend_throw_exception(pdfium_ce_exception, "Cannot set the image matrix", 0);
		goto fail;
	}
	// FPDFPage_InsertObject takes ownership immediately and frees the object on failure.
	FPDF_PAGEOBJECT inserted = img_obj;

	img_obj = NULL;
	if (!FPDFPage_InsertObject(page, inserted)) {
		zend_throw_exception(pdfium_ce_exception, "Cannot insert the image object", 0);
		goto fail;
	}
	if (!FPDFPage_GenerateContent(page)) {
		zend_throw_exception(pdfium_ce_exception, "Cannot generate page content", 0);
		goto fail;
	}
	FPDF_ClosePage(page);
	pdfium_leave();
	return true;

fail:
	if (img_obj) {
		FPDFPageObj_Destroy(img_obj);
	}
	if (page) {
		FPDF_ClosePage(page);
	}
	pdfium_leave();
	return false;
}

typedef struct {
	zend_object *bitmap;
	zend_string *path;
} image_source;

static void release_image_sources(image_source *sources, size_t count)
{
	for (size_t i = 0; i < count; i++) {
		if (sources[i].bitmap) {
			OBJ_RELEASE(sources[i].bitmap);
		}
		if (sources[i].path) {
			zend_string_release(sources[i].path);
		}
	}
	efree(sources);
}

static bool snapshot_image_sources(HashTable *ht, image_source **out, size_t *out_count)
{
	size_t count = zend_hash_num_elements(ht);
	zval *zv;

	if (!count) {
		zend_argument_value_error(1, "must not be empty");
		return false;
	}
	if (count > (size_t) INT_MAX || count > SIZE_MAX / sizeof(image_source) ||
		!pdfium_memory_fits(count * sizeof(image_source))) {
		pdfium_memory_throw("reading the image list");
		return false;
	}
	image_source *sources = safe_emalloc(count, sizeof(*sources), 0);
	size_t n = 0;

	ZEND_HASH_FOREACH_VAL(ht, zv)
	{
		ZVAL_DEREF(zv);
		if (Z_TYPE_P(zv) == IS_STRING) {
			if (!Z_STRLEN_P(zv)) {
				zend_argument_value_error(1, "must not contain an empty path");
				goto fail;
			}
			if (memchr(Z_STRVAL_P(zv), '\0', Z_STRLEN_P(zv))) {
				zend_argument_value_error(1, "must not contain a null byte");
				goto fail;
			}
			sources[n].bitmap = NULL;
			sources[n].path = zend_string_copy(Z_STR_P(zv));
			n++;
		} else if (Z_TYPE_P(zv) == IS_OBJECT && Z_OBJCE_P(zv) == pdfium_ce_bitmap) {
			GC_ADDREF(Z_OBJ_P(zv));
			sources[n].bitmap = Z_OBJ_P(zv);
			sources[n].path = NULL;
			n++;
		} else {
			zend_argument_type_error(1, "must contain only Pdfium\\Bitmap or string, %s given",
				zend_zval_type_name(zv));
			goto fail;
		}
	}
	ZEND_HASH_FOREACH_END();
	*out = sources;
	*out_count = n;
	return true;

fail:
	release_image_sources(sources, n);
	return false;
}

static void release_loaded_image(loaded_image *img)
{
	if (img->raw) {
		zend_string_release(img->raw);
		img->raw = NULL;
	}
	if (img->decoded) {
		efree(img->decoded);
		img->decoded = NULL;
	}
}

static bool load_image_source(const image_source *src, loaded_image *img)
{
	memset(img, 0, sizeof(*img));
	if (src->bitmap) {
		pdfium_bitmap *bmp = pdfium_bitmap_from_obj(src->bitmap);

		img->pixels = bmp->pixels;
		img->width = bmp->width;
		img->height = bmp->height;
		img->stride = bmp->stride;
		img->format = bmp->format;
		return true;
	}
	img->raw = pdfium_read_file(ZSTR_VAL(src->path));
	if (!img->raw) {
		return false;
	}
	const unsigned char *data = (const unsigned char *) ZSTR_VAL(img->raw);
	size_t len = ZSTR_LEN(img->raw);

	if (pdfium_is_jpeg_magic(data, len)) {
		if (!check_jpeg_file_size(len) || !check_jpeg_header_or_throw(data, len)) {
			goto fail;
		}
		img->is_jpeg = true;
		return true;
	}
	if (pdfium_is_png_magic(data, len)) {
		bool ok = pdfium_png_decode(data, len, &img->decoded, &img->width, &img->height, &img->stride, &img->format);

		zend_string_release(img->raw);
		img->raw = NULL;
		if (!ok) {
			return false;
		}
		img->pixels = img->decoded;
		return true;
	}
	zend_throw_exception(pdfium_ce_format_exception, "Unsupported or unrecognized image format (expected JPEG or PNG)",
		0);

fail:
	release_loaded_image(img);
	return false;
}

ZEND_METHOD(Pdfium_Document, fromImages)
{
	HashTable *ht;
	double dpi = 72.0;

	ZEND_PARSE_PARAMETERS_START(1, 2)
	Z_PARAM_ARRAY_HT(ht)
	Z_PARAM_OPTIONAL
	Z_PARAM_DOUBLE(dpi)
	ZEND_PARSE_PARAMETERS_END();

	if (!zend_finite(dpi) || dpi <= 0.0) {
		zend_argument_value_error(2, "must be finite and greater than 0");
		RETURN_THROWS();
	}
	image_source *sources = NULL;
	size_t n = 0;

	if (!snapshot_image_sources(ht, &sources, &n)) {
		RETURN_THROWS();
	}
	FPDF_DOCUMENT doc = NULL;

	if (!pdfium_enter()) {
		goto fail;
	}
	doc = FPDF_CreateNewDocument();
	pdfium_leave();
	if (!doc) {
		pdfium_out_of_memory_throw("creating a new document");
		goto fail;
	}
	for (size_t i = 0; i < n; i++) {
		loaded_image img;

		if (!load_image_source(&sources[i], &img)) {
			goto fail;
		}
		bool ok = append_image_page(doc, (int) i, dpi, &img);

		release_loaded_image(&img);
		if (!ok) {
			goto fail;
		}
	}
	release_image_sources(sources, n);

	pdfium_doc_handle *h = pdfium_doc_handle_create(NULL);

	h->doc = doc;
	RETURN_OBJ(pdfium_document_new(h));

fail:
	release_image_sources(sources, n);
	if (doc) {
		close_partial_doc(doc);
	}
	RETURN_THROWS();
}
