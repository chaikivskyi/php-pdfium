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

static bool image_pixel_size(FPDF_PAGEOBJECT obj, unsigned int *width, unsigned int *height)
{
	return FPDFImageObj_GetImagePixelSize(obj, width, height) && *width && *height;
}

static double dpi_value(float value)
{
	return zend_finite(value) ? pdfium_points(value) : 0.0;
}

typedef unsigned long (*image_data_getter)(FPDF_PAGEOBJECT image_object, void *buffer, unsigned long buflen);

typedef struct {
	FPDF_PAGEOBJECT obj;
	image_data_getter get;
} image_data_source;

static size_t image_data_get(void *source, void *buf, size_t size)
{
	image_data_source *src = source;

	return src->get(src->obj, buf, (unsigned long) size);
}

static bool filter_append(zval *into, FPDF_PAGEOBJECT obj, int index, bool *oom)
{
	unsigned long len = FPDFImageObj_GetImageFilter(obj, index, NULL, 0);

	if (!len) {
		return true;
	}
	if (!pdfium_string_fits(len)) {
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

typedef struct {
	int sof;
	int precision;
	int components;
	bool jfif;
	bool adobe;
	int adobe_transform;
} jpeg_frame;

// Reads the markers before the first scan. sof stays 0 when there is no frame header.
static jpeg_frame read_jpeg_frame(const unsigned char *data, size_t len)
{
	jpeg_frame frame = {0};
	size_t pos = 2;

	while (pos + 1 < len) {
		if (data[pos] != 0xFF || data[pos + 1] == 0xFF || data[pos + 1] == 0x00) {
			pos++;
			continue;
		}
		int marker = data[pos + 1];

		pos += 2;
		if (marker == 0x01 || (marker >= 0xD0 && marker <= 0xD7)) {
			continue;
		}
		if (marker == 0xD9 || marker == 0xDA || len - pos < 2) {
			break;
		}
		size_t size = ((size_t) data[pos] << 8) | data[pos + 1];

		if (size < 2 || size > len - pos) {
			break;
		}
		const unsigned char *body = data + pos + 2;
		size_t body_len = size - 2;

		if (marker >= 0xC0 && marker <= 0xCF && marker != 0xC4 && marker != 0xC8 && marker != 0xCC) {
			if (!frame.sof && body_len >= 6) {
				frame.sof = marker;
				frame.precision = body[0];
				frame.components = body[5];
			}
		} else if (marker == 0xE0 && body_len >= 14 && !memcmp(body, "JFIF", 5)) {
			frame.jfif = true;
		} else if (marker == 0xEE && body_len >= 12 && !memcmp(body, "Adobe", 5)) {
			frame.adobe = true;
			frame.adobe_transform = body[11];
		}
		pos += size;
	}
	return frame;
}

// PDFium loads these files without an error but draws them black or nearly black.
static bool check_jpeg_drawable(const unsigned char *data, size_t len)
{
	jpeg_frame frame = read_jpeg_frame(data, len);

	if (frame.sof >= 0xC9 && frame.sof <= 0xCB) {
		zend_throw_exception(pdfium_ce_format_exception,
			"Cannot load JPEG image: PDFium cannot draw arithmetic-coded JPEG", 0);
		return false;
	}
	if (frame.sof != 0xC3) {
		return true;
	}
	// libjpeg cannot convert colours in a lossless file, so YCbCr and YCCK fail to decode.
	bool transformed = frame.adobe && frame.adobe_transform != 0;
	bool converts = (frame.components == 3 && (frame.jfif || transformed)) || (frame.components == 4 && transformed);

	if (frame.precision != 8 || converts) {
		zend_throw_exception(pdfium_ce_format_exception,
			"Cannot load JPEG image: PDFium cannot draw this kind of lossless JPEG", 0);
		return false;
	}
	return true;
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

static FPDF_PAGEOBJECT image_object_create(FPDF_DOCUMENT doc, const loaded_image *img, unsigned int *w, unsigned int *h)
{
	FPDF_PAGEOBJECT obj = FPDFPageObj_NewImageObj(doc);

	if (!obj) {
		pdfium_out_of_memory_throw("creating the image object");
		return NULL;
	}
	if (img->is_jpeg) {
		if (!pdfium_image_load_jpeg_mem(NULL, 0, obj, (const unsigned char *) ZSTR_VAL(img->raw), ZSTR_LEN(img->raw), w,
				h)) {
			zend_throw_exception(pdfium_ce_format_exception, "Cannot load JPEG image", 0);
			goto fail;
		}
	} else {
		bool oom = false;

		if (!pdfium_image_set_bitmap_raw(NULL, 0, obj, img->pixels, img->width, img->height, img->stride, img->format,
				&oom)) {
			if (oom) {
				pdfium_out_of_memory_throw("setting the image bitmap");
			} else {
				zend_throw_exception(pdfium_ce_exception, "Cannot set the image bitmap", 0);
			}
			goto fail;
		}
		*w = (unsigned int) img->width;
		*h = (unsigned int) img->height;
	}
	return obj;

fail:
	FPDFPageObj_Destroy(obj);
	return NULL;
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
	unsigned int pw = 0, ph = 0;
	FPDF_PAGEOBJECT img_obj = image_object_create(doc, img, &pw, &ph);
	FPDF_PAGE page = NULL;

	if (!img_obj || (img->is_jpeg && !image_page_size(pw, ph, dpi, &w, &h))) {
		goto fail;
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
			if (zend_str_has_nul_byte(Z_STR_P(zv))) {
				zend_argument_value_error(1, "must not contain any null bytes");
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
		if (!check_jpeg_file_size(len) || !check_jpeg_drawable(data, len)) {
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

static bool append_image_sources(FPDF_DOCUMENT doc, const image_source *sources, size_t n, double dpi)
{
	for (size_t i = 0; i < n; i++) {
		loaded_image img;

		if (!load_image_source(&sources[i], &img)) {
			return false;
		}
		bool ok = append_image_page(doc, (int) i, dpi, &img);

		release_loaded_image(&img);
		if (!ok) {
			return false;
		}
	}
	return true;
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
	volatile double page_dpi = dpi;
	volatile bool ok = false;

	zend_try
	{
		ok = append_image_sources(doc, sources, n, page_dpi);
	}
	zend_catch
	{
		close_partial_doc(doc);
		zend_bailout();
	}
	zend_end_try();
	if (!ok) {
		goto fail;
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

static bool image_side_from_ratio(double side, unsigned int from, unsigned int to, uint32_t arg, const char *other,
	double *out)
{
	*out = side * to / from;
	if (!zend_finite(*out) || !pdfium_fits_float(*out) || (float) *out <= 0.0f) {
		zend_argument_value_error(arg, "gives a %s that does not fit in a 32-bit float or rounds to 0", other);
		return false;
	}
	return true;
}

static bool image_draw_size(unsigned int pw, unsigned int rows, bool no_width, bool no_height, double *width,
	double *height)
{
	if (no_width && no_height) {
		*width = pw;
		*height = rows;
		return true;
	}
	if (no_height) {
		return image_side_from_ratio(*width, pw, rows, 4, "height", height);
	}
	if (no_width) {
		return image_side_from_ratio(*height, rows, pw, 5, "width", width);
	}
	return true;
}

ZEND_METHOD(Pdfium_Page, drawImage)
{
	image_source src = {0};
	double x, y, width = 0.0, height = 0.0, rotation = 0.0;
	bool no_width = true, no_height = true, under = false;

	ZEND_PARSE_PARAMETERS_START(3, 7)
	Z_PARAM_OBJ_OF_CLASS_OR_STR(src.bitmap, pdfium_ce_bitmap, src.path)
	Z_PARAM_DOUBLE(x)
	Z_PARAM_DOUBLE(y)
	Z_PARAM_OPTIONAL
	Z_PARAM_DOUBLE_OR_NULL(width, no_width)
	Z_PARAM_DOUBLE_OR_NULL(height, no_height)
	Z_PARAM_DOUBLE(rotation)
	Z_PARAM_BOOL(under)
	ZEND_PARSE_PARAMETERS_END();
	pdfium_page_handle *ph = pdfium_this_page(ZEND_THIS);

	if ((src.path && !pdfium_c_string_arg(src.path, 1)) || !pdfium_float_arg(x, 2, false) ||
		!pdfium_float_arg(y, 3, false) || (!no_width && !pdfium_float_arg(width, 4, true)) ||
		(!no_height && !pdfium_float_arg(height, 5, true)) || !pdfium_float_arg(rotation, 6, false) ||
		!pdfium_page_usable(ph)) {
		RETURN_THROWS();
	}
	loaded_image img;

	if (!load_image_source(&src, &img)) {
		RETURN_THROWS();
	}
	if (!img.is_jpeg &&
		!image_draw_size((unsigned int) img.width, (unsigned int) img.height, no_width, no_height, &width, &height)) {
		release_loaded_image(&img);
		RETURN_THROWS();
	}
	ph = pdfium_this_page(ZEND_THIS);
	if (!pdfium_page_edit_enter(ph)) {
		release_loaded_image(&img);
		RETURN_THROWS();
	}
	unsigned int pw = 0, rows = 0;
	bool is_jpeg = img.is_jpeg;
	FPDF_PAGEOBJECT obj = image_object_create(ph->h->doc, &img, &pw, &rows);

	release_loaded_image(&img);
	if (!obj) {
		pdfium_leave();
		RETURN_THROWS();
	}
	if (is_jpeg && !image_draw_size(pw, rows, no_width, no_height, &width, &height)) {
		FPDFPageObj_Destroy(obj);
		pdfium_leave();
		RETURN_THROWS();
	}
	FS_MATRIX r;

	pdfium_clockwise_matrix(rotation, 1.0, x, y, &r);
	FS_MATRIX m = {(float) width * r.a, (float) width * r.b, (float) height * r.c, (float) height * r.d, r.e, r.f};

	if (!FPDFPageObj_SetMatrix(obj, &m)) {
		FPDFPageObj_Destroy(obj);
		pdfium_leave();
		zend_throw_exception(pdfium_ce_exception, "Cannot set the image matrix", 0);
		RETURN_THROWS();
	}
	if (!pdfium_page_insert(ph, obj, under, "the image object")) {
		RETURN_THROWS();
	}
	pdfium_leave();
}

void pdfium_page_image_free_obj(zend_object *obj)
{
	pdfium_page_image *img = pdfium_page_image_from_obj(obj);

	if (img->ph) {
		pdfium_page_handle_release(img->ph);
	}
	zend_object_std_dtor(obj);
}

static pdfium_page_image *page_image_enter(zval *self)
{
	pdfium_page_image *img = pdfium_page_image_from_obj(Z_OBJ_P(self));

	if (!img->ph) {
		pdfium_uncreated_throw(Z_OBJ_P(self));
		return NULL;
	}
	if (!pdfium_page_handle_enter(img->ph) || !pdfium_page_check_unreplaced(img->ph)) {
		return NULL;
	}
	return img;
}

static void page_image_bounds(FPDF_PAGEOBJECT obj, const double *parent, double *out)
{
	float l = 0.0f, b = 0.0f, r = 0.0f, t = 0.0f;

	if (!FPDFPageObj_GetBounds(obj, &l, &b, &r, &t) ||
		!pdfium_doubles_finite((const double[]) {l, b, r, t}, RECT_SLOTS)) {
		memset(out, 0, RECT_SLOTS * sizeof(double));
		return;
	}
	double corners[4][2];

	pdfium_matrix_map(parent, l, b, corners[0]);
	pdfium_matrix_map(parent, l, t, corners[1]);
	pdfium_matrix_map(parent, r, b, corners[2]);
	pdfium_matrix_map(parent, r, t, corners[3]);
	double min_x = corners[0][0], max_x = corners[0][0];
	double min_y = corners[0][1], max_y = corners[0][1];

	for (int k = 1; k < 4; k++) {
		if (corners[k][0] < min_x) {
			min_x = corners[k][0];
		}
		if (corners[k][0] > max_x) {
			max_x = corners[k][0];
		}
		if (corners[k][1] < min_y) {
			min_y = corners[k][1];
		}
		if (corners[k][1] > max_y) {
			max_y = corners[k][1];
		}
	}
	if (!pdfium_doubles_finite((const double[]) {min_x, min_y, max_x, max_y}, RECT_SLOTS)) {
		memset(out, 0, RECT_SLOTS * sizeof(double));
		return;
	}
	out[RECT_LEFT] = min_x + 0.0;
	out[RECT_BOTTOM] = min_y + 0.0;
	out[RECT_RIGHT] = max_x + 0.0;
	out[RECT_TOP] = max_y + 0.0;
}

static bool page_image_append(zval *into, pdfium_page_handle *ph, FPDF_PAGEOBJECT obj, const double *parent, bool *oom)
{
	if (!pdfium_memory_fits(sizeof(pdfium_page_image) + sizeof(zval))) {
		*oom = true;
		return false;
	}
	zval zv;

	object_init_ex(&zv, pdfium_ce_page_image);
	pdfium_page_image *img = pdfium_page_image_from_obj(Z_OBJ(zv));

	img->ph = ph;
	pdfium_page_handle_addref(ph);
	img->obj = obj;
	page_image_bounds(obj, parent, img->bounds);
	add_next_index_zval(into, &zv);
	return true;
}

static bool collect_page_images(zval *into, pdfium_page_handle *ph, FPDF_PAGEOBJECT form, const double *parent,
	int depth, bool *oom)
{
	if (depth > PDFIUM_FORM_MAX_DEPTH) {
		return true;
	}
	int count = form ? FPDFFormObj_CountObjects(form) : FPDFPage_CountObjects(ph->page);

	for (int i = 0; i < count; i++) {
		FPDF_PAGEOBJECT obj = form ? FPDFFormObj_GetObject(form, (unsigned long) i) : FPDFPage_GetObject(ph->page, i);

		if (!obj) {
			continue;
		}
		int type = FPDFPageObj_GetType(obj);

		if (type == FPDF_PAGEOBJ_IMAGE) {
			if (!page_image_append(into, ph, obj, parent, oom)) {
				return false;
			}
		} else if (type == FPDF_PAGEOBJ_FORM && depth < PDFIUM_FORM_MAX_DEPTH) {
			FS_MATRIX fm;

			if (!FPDFPageObj_GetMatrix(obj, &fm) ||
				!pdfium_doubles_finite((const double[]) {fm.a, fm.b, fm.c, fm.d, fm.e, fm.f}, MATRIX_SLOTS)) {
				continue;
			}
			double local[MATRIX_SLOTS] = {fm.a, fm.b, fm.c, fm.d, fm.e, fm.f};
			double next[MATRIX_SLOTS];

			pdfium_matrix_product(local, parent, next);
			if (!pdfium_doubles_finite(next, MATRIX_SLOTS)) {
				continue;
			}
			if (!collect_page_images(into, ph, obj, next, depth + 1, oom)) {
				return false;
			}
		}
	}
	return true;
}

ZEND_METHOD(Pdfium_Page, images)
{
	pdfium_page_handle *ph = pdfium_this_page(ZEND_THIS);
	static const double identity[MATRIX_SLOTS] = {1.0, 0.0, 0.0, 1.0, 0.0, 0.0};
	bool oom = false;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_page_enter(ZEND_THIS) || !pdfium_page_check_unreplaced(ph)) {
		RETURN_THROWS();
	}
	array_init(return_value);
	collect_page_images(return_value, ph, NULL, identity, 0, &oom);
	if (oom) {
		pdfium_leave();
		zval_ptr_dtor(return_value);
		ZVAL_NULL(return_value);
		pdfium_memory_throw("listing the page's images");
		RETURN_THROWS();
	}
	pdfium_leave();
}

ZEND_METHOD(Pdfium_PageImage, bounds)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_image *img = page_image_enter(ZEND_THIS);

	if (!img) {
		RETURN_THROWS();
	}
	pdfium_leave();
	pdfium_rect_init(return_value, img->bounds[RECT_LEFT], img->bounds[RECT_BOTTOM], img->bounds[RECT_RIGHT],
		img->bounds[RECT_TOP]);
}

static void page_image_pixel_size_return(INTERNAL_FUNCTION_PARAMETERS, bool want_width)
{
	unsigned int width = 0, height = 0;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_image *img = page_image_enter(ZEND_THIS);

	if (!img) {
		RETURN_THROWS();
	}
	bool ok = image_pixel_size(img->obj, &width, &height);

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

ZEND_METHOD(Pdfium_PageImage, pixelWidth)
{
	page_image_pixel_size_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, true);
}

ZEND_METHOD(Pdfium_PageImage, pixelHeight)
{
	page_image_pixel_size_return(INTERNAL_FUNCTION_PARAM_PASSTHRU, false);
}

ZEND_METHOD(Pdfium_PageImage, metadata)
{
	FPDF_IMAGEOBJ_METADATA meta = {.marked_content_id = -1};

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_image *img = page_image_enter(ZEND_THIS);

	if (!img) {
		RETURN_THROWS();
	}
	bool ok = FPDFImageObj_GetImageMetadata(img->obj, img->ph->page, &meta);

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

	PDFIUM_SET_LONG(obj, "width", (zend_long) meta.width);
	PDFIUM_SET_LONG(obj, "height", (zend_long) meta.height);
	PDFIUM_SET_DOUBLE(obj, "horizontalDpi", dpi_value(meta.horizontal_dpi));
	PDFIUM_SET_DOUBLE(obj, "verticalDpi", dpi_value(meta.vertical_dpi));
	if (meta.bits_per_pixel == 0) {
		PDFIUM_SET_NULL(obj, "bitsPerPixel");
	} else {
		PDFIUM_SET_LONG(obj, "bitsPerPixel", (zend_long) meta.bits_per_pixel);
	}
	zval space;

	ZVAL_OBJ_COPY(&space,
		zend_enum_get_case_cstr(pdfium_ce_color_space, PDFIUM_CASE_NAME(color_space_cases, meta.colorspace)));
	PDFIUM_SET(obj, "colorSpace", &space);
}

ZEND_METHOD(Pdfium_PageImage, filters)
{
	bool oom = false, bad = false;
	size_t arr_bytes = 0;

	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_image *img = page_image_enter(ZEND_THIS);

	if (!img) {
		RETURN_THROWS();
	}
	int count = FPDFImageObj_GetImageFilterCount(img->obj);

	if (count <= 0) {
		ZVAL_EMPTY_ARRAY(return_value);
	} else if (!pdfium_packed_array_bytes(count, &arr_bytes) || !pdfium_memory_fits(arr_bytes)) {
		oom = true;
	} else {
		array_init_size(return_value, (uint32_t) count);
		zend_hash_real_init_packed(Z_ARRVAL_P(return_value));
		for (int i = 0; i < count; i++) {
			if (!filter_append(return_value, img->obj, i, &oom)) {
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

ZEND_METHOD(Pdfium_PageImage, rawData)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_image *img = page_image_enter(ZEND_THIS);

	if (!img) {
		RETURN_THROWS();
	}
	image_data_source src = {img->obj, FPDFImageObj_GetImageDataRaw};

	pdfium_bytes_leave_return(return_value, image_data_get, &src, "the raw image data", pdfium_ce_format_exception);
}

ZEND_METHOD(Pdfium_PageImage, bitmap)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_image *img = page_image_enter(ZEND_THIS);

	if (!img) {
		RETURN_THROWS();
	}
	FPDF_BITMAP bmp = FPDFImageObj_GetBitmap(img->obj);

	if (!bmp) {
		pdfium_leave();
		RETURN_NULL();
	}
	pdfium_bitmap_from_fpdf(return_value, bmp, "the image bitmap");
}

ZEND_METHOD(Pdfium_PageImage, renderedBitmap)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_page_image *img = page_image_enter(ZEND_THIS);

	if (!img) {
		RETURN_THROWS();
	}
	unsigned int width = 0, height = 0;

	if (!image_pixel_size(img->obj, &width, &height)) {
		pdfium_leave();
		RETURN_NULL();
	}
	FPDF_BITMAP bmp = FPDFImageObj_GetRenderedBitmap(img->ph->h->doc, img->ph->page, img->obj);

	if (!bmp) {
		pdfium_leave();
		RETURN_NULL();
	}
	pdfium_bitmap_from_fpdf(return_value, bmp, "the rendered image bitmap");
}
