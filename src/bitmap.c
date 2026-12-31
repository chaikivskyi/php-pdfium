#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include "zend_enum.h"
#include "zend_exceptions.h"
#include <math.h>
#include <float.h>
#include <setjmp.h>
#include <stdio.h>
#include <png.h>
#include <jpeglib.h>
#include <jerror.h>

#define PDFIUM_MAX_PIXELS 100000000
#define PDFIUM_JPEG_CHUNK 16384
#define PDFIUM_MAX_PAGE_SIDE (1 << 22)

static pdfium_bitmap *this_bitmap(zval *self)
{
	return pdfium_bitmap_from_obj(Z_OBJ_P(self));
}

static int pixels_for(double points, double dpi)
{
	double px = round(points * dpi / 72.0);

	return !(px >= 1) ? 1 : px > INT_MAX ? INT_MAX : (int) px;
}

static double dpi_to_fit(double w, double h, zend_long max_w, zend_long max_h, bool *by_height)
{
	double across = max_w && w > 0 ? (double) max_w * 72.0 / w : ZEND_INFINITY;
	double down = max_h && h > 0 ? (double) max_h * 72.0 / h : ZEND_INFINITY;
	double dpi = MIN(across, down);

	*by_height = !max_w || down < across;
	return zend_finite(dpi) ? dpi : 150.0;
}

static int format_bpp(int format)
{
	return format == FPDFBitmap_Gray ? 1 : format == FPDFBitmap_BGR ? 3 : 4;
}

static int out_channels(int format, bool keep_alpha)
{
	if (format == FPDFBitmap_Gray) {
		return 1;
	}
	return 3 + (format == FPDFBitmap_BGRA && keep_alpha);
}

static const char *const bitmap_format_cases[] = {"Gray", "Bgr", "Bgrx", "Bgra"};
static const char *const render_target_cases[] = {"Screen", "Print"};

static int format_from_enum(zend_object *case_obj)
{
	int i = PDFIUM_CASE_INDEX(bitmap_format_cases, Z_STR_P(zend_enum_fetch_case_name(case_obj)));

	return i < 0 ? FPDFBitmap_BGRA : FPDFBitmap_Gray + i;
}

static zend_object *format_to_enum(int format)
{
	return zend_enum_get_case_cstr(pdfium_ce_bitmap_format,
		PDFIUM_CASE_NAME(bitmap_format_cases, format - FPDFBitmap_Gray));
}

static int target_from_enum(zend_object *case_obj)
{
	return PDFIUM_CASE_INDEX(render_target_cases, Z_STR_P(zend_enum_fetch_case_name(case_obj)));
}

static int render_target_of(zend_object *target_obj)
{
	return target_obj ? target_from_enum(target_obj) : 0;
}

typedef enum { DIMS_OK, DIMS_SIDE, DIMS_TOTAL } dims_status;

static dims_status dims_check(int w, int h)
{
	if (w > JPEG_MAX_DIMENSION || h > JPEG_MAX_DIMENSION) {
		return DIMS_SIDE;
	}
	if ((double) w * (double) h > PDFIUM_MAX_PIXELS) {
		return DIMS_TOTAL;
	}
	return DIMS_OK;
}

static bool render_size_ok(int w, int h, uint32_t arg, const char *what)
{
	dims_status status = dims_check(w, h);

	if (status == DIMS_SIDE) {
		zend_argument_value_error(arg, "renders %s at %dx%d pixels, above the %d-pixel limit per side", what, w, h,
			(int) JPEG_MAX_DIMENSION);
		return false;
	}
	if (status == DIMS_TOTAL) {
		zend_argument_value_error(arg, "renders %s at %dx%d pixels, above the %d-pixel ceiling", what, w, h,
			PDFIUM_MAX_PIXELS);
		return false;
	}
	return true;
}

bool pdfium_doubles_finite(const double *values, int count)
{
	for (int i = 0; i < count; i++) {
		if (!zend_finite(values[i])) {
			return false;
		}
	}
	return true;
}

bool pdfium_fits_float(double v)
{
	return v >= -FLT_MAX && v <= FLT_MAX;
}

bool pdfium_result_finite(const double *values, int count)
{
	if (pdfium_doubles_finite(values, count)) {
		return true;
	}
	zend_throw_error(zend_ce_arithmetic_error, "Result is not finite");
	return false;
}

void pdfium_matrix_product(const double *first, const double *second, double *out)
{
	out[MATRIX_A] = first[MATRIX_A] * second[MATRIX_A] + first[MATRIX_B] * second[MATRIX_C];
	out[MATRIX_B] = first[MATRIX_A] * second[MATRIX_B] + first[MATRIX_B] * second[MATRIX_D];
	out[MATRIX_C] = first[MATRIX_C] * second[MATRIX_A] + first[MATRIX_D] * second[MATRIX_C];
	out[MATRIX_D] = first[MATRIX_C] * second[MATRIX_B] + first[MATRIX_D] * second[MATRIX_D];
	out[MATRIX_E] = first[MATRIX_E] * second[MATRIX_A] + first[MATRIX_F] * second[MATRIX_C] + second[MATRIX_E];
	out[MATRIX_F] = first[MATRIX_E] * second[MATRIX_B] + first[MATRIX_F] * second[MATRIX_D] + second[MATRIX_F];
}

void pdfium_matrix_map(const double *m, double x, double y, double *out)
{
	out[POINT_X] = m[MATRIX_A] * x + m[MATRIX_C] * y + m[MATRIX_E];
	out[POINT_Y] = m[MATRIX_B] * x + m[MATRIX_D] * y + m[MATRIX_F];
}

bool pdfium_matrix_invert(const double *m, double *out)
{
	double bc = m[MATRIX_B] * m[MATRIX_C];
	double err = fma(-m[MATRIX_B], m[MATRIX_C], bc);
	double det = fma(m[MATRIX_A], m[MATRIX_D], -bc) + err;

	if (!isnormal(det)) {
		return false;
	}
	out[MATRIX_A] = m[MATRIX_D] / det;
	out[MATRIX_B] = -m[MATRIX_B] / det;
	out[MATRIX_C] = -m[MATRIX_C] / det;
	out[MATRIX_D] = m[MATRIX_A] / det;
	out[MATRIX_E] = -(m[MATRIX_E] * out[MATRIX_A] + m[MATRIX_F] * out[MATRIX_C]);
	out[MATRIX_F] = -(m[MATRIX_E] * out[MATRIX_B] + m[MATRIX_F] * out[MATRIX_D]);
	return pdfium_doubles_finite(out, MATRIX_SLOTS);
}

static pdfium_bitmap *bitmap_init_obj(zval *return_value, unsigned char *pixels, int width, int height, int stride,
	int format)
{
	object_init_ex(return_value, pdfium_ce_bitmap);
	pdfium_bitmap *img = this_bitmap(return_value);

	img->pixels = pixels;
	img->width = width;
	img->height = height;
	img->stride = stride;
	img->format = format;
	return img;
}

static void unpremultiply_row(unsigned char *dst, const unsigned char *src, int w)
{
	for (int x = 0; x < w; x++, src += 4, dst += 4) {
		unsigned int a = src[3];

		if (a > 0 && a < 255) {
			for (int c = 0; c < 3; c++) {
				dst[c] = (unsigned char) MIN(255, (src[c] * 255 + a / 2) / a);
			}
			dst[3] = (unsigned char) a;
		} else {
			memcpy(dst, src, 4);
		}
	}
}

void pdfium_bitmap_from_fpdf(zval *return_value, FPDF_BITMAP bmp, const char *what)
{
	int w = FPDFBitmap_GetWidth(bmp);
	int h = FPDFBitmap_GetHeight(bmp);
	int src_stride = FPDFBitmap_GetStride(bmp);
	int fmt = FPDFBitmap_GetFormat(bmp);
	const unsigned char *buf = (const unsigned char *) FPDFBitmap_GetBuffer(bmp);
	bool valid_fmt = fmt == FPDFBitmap_Gray || fmt == FPDFBitmap_BGR || fmt == FPDFBitmap_BGRx ||
		fmt == FPDFBitmap_BGRA || fmt == FPDFBitmap_BGRA_Premul;
	int out_fmt = fmt == FPDFBitmap_BGRA_Premul ? FPDFBitmap_BGRA : fmt;
	int bpp = format_bpp(out_fmt);
	bool bad_dims = w <= 0 || h <= 0 || src_stride <= 0 || !buf || !valid_fmt || w > INT_MAX / bpp;
	int out_stride = bad_dims ? 0 : w * bpp;

	if (bad_dims || src_stride < out_stride || (size_t) out_stride > SIZE_MAX / (size_t) h) {
		FPDFBitmap_Destroy(bmp);
		pdfium_leave();
		zend_throw_exception_ex(pdfium_ce_format_exception, 0, "Cannot read %s", what);
		return;
	}
	size_t bytes = (size_t) out_stride * (size_t) h;

	if (!pdfium_memory_fits(bytes)) {
		FPDFBitmap_Destroy(bmp);
		pdfium_leave();
		pdfium_memory_throwf("reading %s", what);
		return;
	}
	unsigned char *pixels = safe_emalloc((size_t) out_stride, (size_t) h, 0);

	for (int y = 0; y < h; y++) {
		const unsigned char *src = buf + (size_t) y * (size_t) src_stride;
		unsigned char *dst = pixels + (size_t) y * (size_t) out_stride;

		if (fmt == FPDFBitmap_BGRA_Premul) {
			unpremultiply_row(dst, src, w);
		} else {
			memcpy(dst, src, (size_t) out_stride);
		}
	}
	FPDFBitmap_Destroy(bmp);
	pdfium_leave();
	bitmap_init_obj(return_value, pixels, w, h, out_stride, out_fmt);
}

static unsigned char luma(const unsigned char *bgr)
{
	return (unsigned char) ((299 * bgr[2] + 587 * bgr[1] + 114 * bgr[0] + 500) / 1000);
}

static void *compact_gray(unsigned char *pixels, size_t count)
{
	for (size_t i = 0; i < count; i++) {
		pixels[i] = luma(pixels + i * 4);
	}
	return erealloc(pixels, count);
}

static void desaturate(unsigned char *pixels, size_t count, int step)
{
	for (size_t i = 0; i < count; i++) {
		unsigned char *p = pixels + i * (size_t) step;
		unsigned char g = luma(p);

		p[0] = p[1] = p[2] = g;
	}
}

static bool capture_transform(FPDF_PAGE page, int start_x, int start_y, int size_x, int size_y, int rot, int w, int h,
	double *to_page, double *to_pixel)
{
	double p0x, p0y, p1x, p1y, p2x, p2y;

	if (!FPDF_DeviceToPage(page, start_x, start_y, size_x, size_y, rot, 0, 0, &p0x, &p0y) ||
		!FPDF_DeviceToPage(page, start_x, start_y, size_x, size_y, rot, w, 0, &p1x, &p1y) ||
		!FPDF_DeviceToPage(page, start_x, start_y, size_x, size_y, rot, 0, h, &p2x, &p2y)) {
		return false;
	}
	to_page[MATRIX_A] = (p1x - p0x) / (double) w;
	to_page[MATRIX_B] = (p1y - p0y) / (double) w;
	to_page[MATRIX_C] = (p2x - p0x) / (double) h;
	to_page[MATRIX_D] = (p2y - p0y) / (double) h;
	to_page[MATRIX_E] = p0x;
	to_page[MATRIX_F] = p0y;
	return pdfium_doubles_finite(to_page, MATRIX_SLOTS) && pdfium_matrix_invert(to_page, to_pixel);
}

static bool region_place(FPDF_PAGE page, const double *sides, double dpi, int page_w, int page_h, int rot, int *w,
	int *h, int *x0, int *y0)
{
	FS_RECTF box;
	int ax = 0, ay = 0, bx = 0, by = 0, page_rot;

	if (!FPDF_GetPageBoundingBox(page, &box) || sides[RECT_RIGHT] <= box.left || sides[RECT_LEFT] >= box.right ||
		sides[RECT_TOP] <= box.bottom || sides[RECT_BOTTOM] >= box.top) {
		return false;
	}
	*w = pixels_for(sides[RECT_RIGHT] - sides[RECT_LEFT], dpi);
	*h = pixels_for(sides[RECT_TOP] - sides[RECT_BOTTOM], dpi);
	page_rot = pdfium_page_rotation(page);
	if ((page_rot + rot) & 1) {
		int swap = *w;

		*w = *h;
		*h = swap;
	}
	FPDF_PageToDevice(page, 0, 0, page_w, page_h, rot, sides[RECT_LEFT], sides[RECT_TOP], &ax, &ay);
	FPDF_PageToDevice(page, 0, 0, page_w, page_h, rot, sides[RECT_RIGHT], sides[RECT_BOTTOM], &bx, &by);
	*x0 = MIN(ax, bx);
	*y0 = MIN(ay, by);
	if (*x0 == INT_MIN) {
		*x0 = INT_MIN + 1;
	}
	if (*y0 == INT_MIN) {
		*y0 = INT_MIN + 1;
	}
	return true;
}

typedef struct {
	bool transparent, annotations, grayscale;
	zval *background;
	int target;
	zend_object *format_obj;
} render_opts;

typedef struct {
	unsigned char *pixels;
	FPDF_BITMAP bitmap;
	int out_format;
	bool grayscale;
} render_surface;

static render_opts render_opts_default(void)
{
	return (render_opts) {
		.annotations = true,
	};
}

static bool render_resolve_bg(const render_opts *o, uint32_t bg_arg, unsigned char *rgba)
{
	if (o->background) {
		const char *fault = pdfium_color_fault(o->background, rgba);

		if (fault) {
			zend_argument_value_error(bg_arg, "must have %s", fault);
			return false;
		}
		return true;
	}
	if (o->transparent) {
		rgba[0] = rgba[1] = rgba[2] = rgba[3] = 0;
	} else {
		rgba[0] = rgba[1] = rgba[2] = rgba[3] = 255;
	}
	return true;
}

static int render_out_format(const render_opts *o, const unsigned char *bg)
{
	if (o->format_obj) {
		return format_from_enum(o->format_obj);
	}
	if (bg[3] < 255) {
		return FPDFBitmap_BGRA;
	}
	return o->grayscale ? FPDFBitmap_Gray : FPDFBitmap_BGRx;
}

static bool render_transparent_format_ok(const render_opts *o, uint32_t arg)
{
	if (o->transparent && o->format_obj && format_from_enum(o->format_obj) != FPDFBitmap_BGRA) {
		zend_argument_value_error(arg,
			"cannot keep transparency in %s; use BitmapFormat::Bgra or leave "
			"$format out",
			PDFIUM_CASE_NAME(bitmap_format_cases, format_from_enum(o->format_obj) - FPDFBitmap_Gray));
		return false;
	}
	return true;
}

static int render_flags(const render_opts *o)
{
	int flags = 0;

	if (o->annotations) {
		flags |= FPDF_ANNOT;
	}
	if (o->grayscale) {
		flags |= FPDF_GRAYSCALE;
	}
	if (o->target) {
		flags |= FPDF_PRINTING;
	}
	return flags;
}

/* The caller holds the PDFium lock and releases it if this fails. */
static bool render_surface_open(render_surface *s, int w, int h, int out_format, const unsigned char *bg,
	bool grayscale)
{
	int render_format = (out_format == FPDFBitmap_BGRA || out_format == FPDFBitmap_BGR) ? out_format : FPDFBitmap_BGRx;
	int render_bpp = format_bpp(render_format);
	size_t count = (size_t) w * (size_t) h;

	if (!pdfium_memory_fits(count * (size_t) (render_bpp + out_channels(out_format, true)))) {
		pdfium_memory_throwf("rendering %dx%d pixels", w, h);
		return false;
	}
	unsigned char *pixels = safe_emalloc((size_t) w * (size_t) render_bpp, (size_t) h, 0);
	FPDF_BITMAP bitmap = FPDFBitmap_CreateEx(w, h, render_format, pixels, w * render_bpp);

	if (!bitmap) {
		efree(pixels);
		pdfium_out_of_memory_throwf("allocating a %dx%d bitmap", w, h);
		return false;
	}
	FPDF_DWORD fill = ((FPDF_DWORD) (render_format == FPDFBitmap_BGRA ? bg[3] : 0xFF) << 24) |
		((FPDF_DWORD) bg[0] << 16) | ((FPDF_DWORD) bg[1] << 8) | (FPDF_DWORD) bg[2];

	if (!FPDFBitmap_FillRect(bitmap, 0, 0, w, h, fill)) {
		FPDFBitmap_Destroy(bitmap);
		efree(pixels);
		pdfium_out_of_memory_throwf("filling a %dx%d bitmap", w, h);
		return false;
	}
	s->pixels = pixels;
	s->bitmap = bitmap;
	s->out_format = out_format;
	s->grayscale = grayscale;
	return true;
}

static void render_surface_finish(zval *return_value, render_surface *s, int w, int h, bool has_transform,
	const double *to_page, const double *to_pixel)
{
	FPDFBitmap_Destroy(s->bitmap);
	pdfium_leave();
	size_t count = (size_t) w * (size_t) h;
	unsigned char *pixels = s->pixels;

	if (s->out_format == FPDFBitmap_Gray) {
		pixels = compact_gray(pixels, count);
	} else if (s->grayscale) {
		desaturate(pixels, count, format_bpp(s->out_format));
	}
	pdfium_bitmap *img = bitmap_init_obj(return_value, pixels, w, h, w * format_bpp(s->out_format), s->out_format);

	if (has_transform) {
		img->has_transform = true;
		memcpy(img->to_page, to_page, sizeof(img->to_page));
		memcpy(img->to_pixel, to_pixel, sizeof(img->to_pixel));
	}
}

ZEND_METHOD(Pdfium_Page, render)
{
	double dpi = 150.0;
	bool dpi_is_null = true, max_w_is_null = true, max_h_is_null = true;
	zend_long max_w = 0, max_h = 0;
	zval *region = NULL;
	double sides[RECT_SLOTS];
	zend_long rotation = 0;
	unsigned char bg[COLOR_SLOTS];
	zend_object *target_obj = NULL;
	bool forms = false;
	bool forms_is_null = true;
	render_opts opts = render_opts_default();

	ZEND_PARSE_PARAMETERS_START(0, 12)
	Z_PARAM_OPTIONAL
	Z_PARAM_DOUBLE_OR_NULL(dpi, dpi_is_null)
	Z_PARAM_OBJECT_OF_CLASS_OR_NULL(region, pdfium_ce_rect)
	Z_PARAM_BOOL(opts.transparent)
	Z_PARAM_BOOL(opts.annotations)
	Z_PARAM_BOOL(opts.grayscale)
	Z_PARAM_LONG(rotation)
	Z_PARAM_OBJECT_OF_CLASS_OR_NULL(opts.background, pdfium_ce_color)
	Z_PARAM_OBJ_OF_CLASS(target_obj, pdfium_ce_render_target)
	Z_PARAM_BOOL_OR_NULL(forms, forms_is_null)
	Z_PARAM_OBJ_OF_CLASS_OR_NULL(opts.format_obj, pdfium_ce_bitmap_format)
	Z_PARAM_LONG_OR_NULL(max_w, max_w_is_null)
	Z_PARAM_LONG_OR_NULL(max_h, max_h_is_null)
	ZEND_PARSE_PARAMETERS_END();
	pdfium_page_handle *p = pdfium_this_page(ZEND_THIS);

	opts.target = render_target_of(target_obj);

	if (!pdfium_page_live(p)) {
		RETURN_THROWS();
	}
	bool fit = !max_w_is_null || !max_h_is_null;

	if (dpi_is_null) {
		dpi = 150.0;
	} else if (fit) {
		zend_argument_value_error(1, "must be null when $maxWidth or $maxHeight is given");
		RETURN_THROWS();
	}
	if (!zend_finite(dpi) || dpi <= 0.0 || dpi > 2400.0) {
		zend_argument_value_error(1, "must be finite, greater than 0 and at most 2400");
		RETURN_THROWS();
	}
	if (!max_w_is_null && (max_w < 1 || max_w > JPEG_MAX_DIMENSION)) {
		zend_argument_value_error(11, "must be between 1 and %d", (int) JPEG_MAX_DIMENSION);
		RETURN_THROWS();
	}
	if (!max_h_is_null && (max_h < 1 || max_h > JPEG_MAX_DIMENSION)) {
		zend_argument_value_error(12, "must be between 1 and %d", (int) JPEG_MAX_DIMENSION);
		RETURN_THROWS();
	}
	const char *fault = region ? pdfium_rect_fault(region, sides) : NULL;

	if (region && !fault && (sides[RECT_LEFT] == sides[RECT_RIGHT] || sides[RECT_BOTTOM] == sides[RECT_TOP])) {
		fault = "a width and a height";
	}
	if (fault) {
		zend_argument_value_error(2, "must have %s", fault);
		RETURN_THROWS();
	}
	if (rotation < 0 || rotation > 270 || rotation % 90) {
		zend_argument_value_error(6, "must be 0, 90, 180 or 270");
		RETURN_THROWS();
	}
	if (!render_resolve_bg(&opts, 7, bg)) {
		RETURN_THROWS();
	}
	int rot = (int) (rotation / 90);
	if (!render_transparent_format_ok(&opts, 10)) {
		RETURN_THROWS();
	}
	int out_format = render_out_format(&opts, bg);

	if (!pdfium_page_enter(ZEND_THIS)) {
		RETURN_THROWS();
	}
	float page_wf = FPDF_GetPageWidthF(p->page);
	float page_hf = FPDF_GetPageHeightF(p->page);
	uint32_t size_arg = region ? 2 : 1;

	if (fit) {
		double fit_w = region ? sides[RECT_RIGHT] - sides[RECT_LEFT] : page_wf;
		double fit_h = region ? sides[RECT_TOP] - sides[RECT_BOTTOM] : page_hf;
		bool swap = (region ? pdfium_page_rotation(p->page) + rot : rot) & 1;
		bool by_height;

		dpi = dpi_to_fit(swap ? fit_h : fit_w, swap ? fit_w : fit_h, max_w, max_h, &by_height);
		size_arg = by_height ? 12 : 11;
	}
	int page_w = pixels_for((rot & 1) ? page_hf : page_wf, dpi);
	int page_h = pixels_for((rot & 1) ? page_wf : page_hf, dpi);
	int w = page_w, h = page_h, x0 = 0, y0 = 0;

	if (region) {
		if (page_w > PDFIUM_MAX_PAGE_SIDE || page_h > PDFIUM_MAX_PAGE_SIDE) {
			pdfium_leave();
			zend_argument_value_error(2,
				"needs the whole page at %dx%d pixels, above "
				"the %d-pixel limit per side "
				"for a region",
				page_w, page_h, PDFIUM_MAX_PAGE_SIDE);
			RETURN_THROWS();
		}
		if (!region_place(p->page, sides, dpi, page_w, page_h, rot, &w, &h, &x0, &y0)) {
			pdfium_leave();
			zend_argument_value_error(2, "must overlap the page");
			RETURN_THROWS();
		}
	}
	if (!render_size_ok(w, h, size_arg, region ? "the region" : "the page")) {
		pdfium_leave();
		RETURN_THROWS();
	}
	render_surface s;

	if (!render_surface_open(&s, w, h, out_format, bg, opts.grayscale)) {
		pdfium_leave();
		RETURN_THROWS();
	}
	bool draw_forms = forms_is_null ? opts.annotations : forms;
	FPDF_FORMHANDLE form = draw_forms ? pdfium_page_form(p) : NULL;
	int flags = render_flags(&opts);
	FPDF_RenderPageBitmap(s.bitmap, p->page, -x0, -y0, page_w, page_h, rot, flags);
	if (form) {
		FPDF_FFLDraw(form, s.bitmap, p->page, -x0, -y0, page_w, page_h, rot, flags);
	}
	double to_page[MATRIX_SLOTS], to_pixel[MATRIX_SLOTS];
	bool has_transform = page_wf > 0 && page_hf > 0 &&
		capture_transform(p->page, -x0, -y0, page_w, page_h, rot, w, h, to_page, to_pixel);

	render_surface_finish(return_value, &s, w, h, has_transform, to_page, to_pixel);
}

ZEND_METHOD(Pdfium_Bitmap, width)
{
	ZEND_PARSE_PARAMETERS_NONE();
	RETURN_LONG(this_bitmap(ZEND_THIS)->width);
}

ZEND_METHOD(Pdfium_Bitmap, height)
{
	ZEND_PARSE_PARAMETERS_NONE();
	RETURN_LONG(this_bitmap(ZEND_THIS)->height);
}

ZEND_METHOD(Pdfium_Bitmap, format)
{
	ZEND_PARSE_PARAMETERS_NONE();
	RETURN_OBJ_COPY(format_to_enum(this_bitmap(ZEND_THIS)->format));
}

ZEND_METHOD(Pdfium_Bitmap, stride)
{
	ZEND_PARSE_PARAMETERS_NONE();
	RETURN_LONG(this_bitmap(ZEND_THIS)->stride);
}

ZEND_METHOD(Pdfium_Bitmap, pixels)
{
	ZEND_PARSE_PARAMETERS_NONE();

	const pdfium_bitmap *img = this_bitmap(ZEND_THIS);
	size_t len = (size_t) img->stride * (size_t) img->height;

	if (!pdfium_fits_or_throw(len, "copying the bitmap's pixels")) {
		RETURN_THROWS();
	}
	RETURN_STRINGL((const char *) img->pixels, len);
}

static void bitmap_map(INTERNAL_FUNCTION_PARAMETERS, bool to_pixel)
{
	double v[2], out[POINT_SLOTS];

	ZEND_PARSE_PARAMETERS_START(2, 2)
	Z_PARAM_DOUBLE(v[0])
	Z_PARAM_DOUBLE(v[1])
	ZEND_PARSE_PARAMETERS_END();

	if (!pdfium_args_finite(v, 2)) {
		RETURN_THROWS();
	}
	const pdfium_bitmap *img = this_bitmap(ZEND_THIS);

	if (!img->has_transform) {
		RETURN_NULL();
	}
	pdfium_matrix_map(to_pixel ? img->to_pixel : img->to_page, v[0], v[1], out);
	if (!pdfium_result_finite(out, POINT_SLOTS)) {
		RETURN_THROWS();
	}
	if (!to_pixel) {
		object_init_ex(return_value, pdfium_ce_point);
		PDFIUM_SET_DOUBLE(Z_OBJ_P(return_value), "x", out[POINT_X] + 0.0);
		PDFIUM_SET_DOUBLE(Z_OBJ_P(return_value), "y", out[POINT_Y] + 0.0);
		return;
	}
	double rx = round(out[POINT_X]);
	double ry = round(out[POINT_Y]);

	if (!ZEND_DOUBLE_FITS_LONG(rx) || !ZEND_DOUBLE_FITS_LONG(ry)) {
		zend_throw_error(zend_ce_arithmetic_error, "Result does not fit in an integer");
		RETURN_THROWS();
	}
	array_init_size(return_value, 2);
	add_next_index_long(return_value, (zend_long) rx);
	add_next_index_long(return_value, (zend_long) ry);
}

ZEND_METHOD(Pdfium_Bitmap, toPage)
{
	bitmap_map(INTERNAL_FUNCTION_PARAM_PASSTHRU, false);
}
ZEND_METHOD(Pdfium_Bitmap, toPixel)
{
	bitmap_map(INTERNAL_FUNCTION_PARAM_PASSTHRU, true);
}

static unsigned char on_white(unsigned char c, unsigned char a)
{
	return (unsigned char) ((c * a + 255 * (255 - a) + 127) / 255);
}

static void row_out(const pdfium_bitmap *img, int y, unsigned char *out, bool keep_alpha)
{
	int step = format_bpp(img->format);
	const unsigned char *src = img->pixels + (size_t) y * (size_t) img->stride;
	bool has_alpha = img->format == FPDFBitmap_BGRA;
	bool composite = has_alpha && !keep_alpha;

	if (img->format == FPDFBitmap_Gray) {
		memcpy(out, src, (size_t) img->width);
		return;
	}
	for (int x = img->width; x > 0; x--, src += step) {
		unsigned char a = has_alpha ? src[3] : 255;

		*out++ = composite ? on_white(src[2], a) : src[2];
		*out++ = composite ? on_white(src[1], a) : src[1];
		*out++ = composite ? on_white(src[0], a) : src[0];
		if (has_alpha && keep_alpha) {
			*out++ = a;
		}
	}
}

#define PDFIUM_PNG_MSG 200

static void png_on_error(png_structp png, png_const_charp msg)
{
	snprintf(png_get_error_ptr(png), PDFIUM_PNG_MSG, "%s", msg);
	png_longjmp(png, 1);
}

static void png_on_warning(png_structp png, png_const_charp msg)
{
}

static void png_on_write(png_structp png, png_bytep data, size_t len)
{
	if (!pdfium_buf_append(png_get_io_ptr(png), data, len)) {
		png_error(png, "memory_limit reached");
	}
}

static void png_on_flush(png_structp png)
{
}

static bool png_write(png_structp png, png_infop info, const pdfium_bitmap *img, pdfium_buf *out, unsigned char *row)
{
	if (setjmp(png_jmpbuf(png))) {
		return false;
	}
	png_set_write_fn(png, out, png_on_write, png_on_flush);
	int color_type = img->format == FPDFBitmap_Gray ? PNG_COLOR_TYPE_GRAY
		: img->format == FPDFBitmap_BGRA            ? PNG_COLOR_TYPE_RGBA
													: PNG_COLOR_TYPE_RGB;

	png_set_IHDR(png, info, img->width, img->height, 8, color_type, PNG_INTERLACE_NONE, PNG_COMPRESSION_TYPE_DEFAULT,
		PNG_FILTER_TYPE_DEFAULT);
	png_write_info(png, info);
	for (int y = 0, h = img->height; y < h; y++) {
		row_out(img, y, row, true);
		png_write_row(png, row);
	}
	png_write_end(png, info);
	return true;
}

static zend_string *encode_png(const pdfium_bitmap *img)
{
	if (!pdfium_fits_or_throw((size_t) img->width * (size_t) out_channels(img->format, true), "encoding the PNG")) {
		return NULL;
	}
	char message[PDFIUM_PNG_MSG] = "out of memory";
	png_structp png = png_create_write_struct(PNG_LIBPNG_VER_STRING, message, png_on_error, png_on_warning);
	png_infop info = png ? png_create_info_struct(png) : NULL;
	pdfium_buf out = {0};
	bool created = info != NULL;
	bool ok = false;

	if (created) {
		unsigned char *row = safe_emalloc(img->width, out_channels(img->format, true), 0);

		ok = png_write(png, info, img, &out, row);
		efree(row);
	}
	png_destroy_write_struct(&png, &info);
	if (!ok) {
		smart_str_free(&out.s);
		if (!created) {
			pdfium_out_of_memory_throw("encoding the PNG");
		} else if (out.oom) {
			pdfium_memory_throw("encoding the PNG");
		} else {
			zend_throw_exception_ex(pdfium_ce_exception, 0, "Cannot encode PNG: %s", message);
		}
		return NULL;
	}
	return smart_str_extract(&out.s);
}

typedef struct {
	struct jpeg_error_mgr pub;
	jmp_buf jmp;
	char message[JMSG_LENGTH_MAX];
} jpeg_err;

typedef struct {
	struct jpeg_destination_mgr pub;
	pdfium_buf *out;
	JOCTET chunk[PDFIUM_JPEG_CHUNK];
} jpeg_dest;

static void jpeg_on_error(j_common_ptr cinfo)
{
	jpeg_err *err = (jpeg_err *) cinfo->err;

	err->pub.format_message(cinfo, err->message);
	longjmp(err->jmp, 1);
}

static void jpeg_on_message(j_common_ptr cinfo)
{
}

static void jpeg_dest_init(j_compress_ptr cinfo)
{
	jpeg_dest *dest = (jpeg_dest *) cinfo->dest;

	dest->pub.next_output_byte = dest->chunk;
	dest->pub.free_in_buffer = PDFIUM_JPEG_CHUNK;
}

static boolean jpeg_dest_flush(j_compress_ptr cinfo)
{
	jpeg_dest *dest = (jpeg_dest *) cinfo->dest;

	if (!pdfium_buf_append(dest->out, dest->chunk, PDFIUM_JPEG_CHUNK)) {
		ERREXIT(cinfo, JERR_FILE_WRITE);
	}
	jpeg_dest_init(cinfo);
	return TRUE;
}

static void jpeg_dest_term(j_compress_ptr cinfo)
{
	jpeg_dest *dest = (jpeg_dest *) cinfo->dest;

	if (!pdfium_buf_append(dest->out, dest->chunk, PDFIUM_JPEG_CHUNK - dest->pub.free_in_buffer)) {
		ERREXIT(cinfo, JERR_FILE_WRITE);
	}
}

static bool jpeg_write(j_compress_ptr cinfo, jpeg_err *err, jpeg_dest *dest, const pdfium_bitmap *img,
	unsigned char *row, int quality)
{
	if (setjmp(err->jmp)) {
		return false;
	}
	jpeg_create_compress(cinfo);
	cinfo->dest = &dest->pub;
	cinfo->image_width = img->width;
	cinfo->image_height = img->height;
	cinfo->input_components = out_channels(img->format, false);
	cinfo->in_color_space = img->format == FPDFBitmap_Gray ? JCS_GRAYSCALE : JCS_RGB;
	jpeg_set_defaults(cinfo);
	jpeg_set_quality(cinfo, quality, TRUE);
	jpeg_start_compress(cinfo, TRUE);
	for (JDIMENSION y = 0; y < cinfo->image_height; y++) {
		row_out(img, y, row, false);
		jpeg_write_scanlines(cinfo, &row, 1);
	}
	jpeg_finish_compress(cinfo);
	return true;
}

static struct jpeg_error_mgr *jpeg_err_init(jpeg_err *err)
{
	struct jpeg_error_mgr *mgr = jpeg_std_error(&err->pub);

	err->pub.error_exit = jpeg_on_error;
	err->pub.output_message = jpeg_on_message;
	return mgr;
}

static zend_string *encode_jpeg(const pdfium_bitmap *img, int quality)
{
	if (!pdfium_fits_or_throw(sizeof(jpeg_dest) + (size_t) img->width * (size_t) out_channels(img->format, false),
			"encoding the JPEG")) {
		return NULL;
	}
	struct jpeg_compress_struct cinfo;
	jpeg_err err;
	jpeg_dest *dest = emalloc(sizeof(*dest));
	pdfium_buf out = {0};
	unsigned char *row = safe_emalloc(img->width, out_channels(img->format, false), 0);
	bool ok;

	memset(&cinfo, 0, sizeof(cinfo));
	cinfo.err = jpeg_err_init(&err);
	dest->pub.init_destination = jpeg_dest_init;
	dest->pub.empty_output_buffer = jpeg_dest_flush;
	dest->pub.term_destination = jpeg_dest_term;
	dest->out = &out;

	ok = jpeg_write(&cinfo, &err, dest, img, row, quality);
	jpeg_destroy_compress(&cinfo);
	efree(row);
	efree(dest);
	if (!ok) {
		smart_str_free(&out.s);
		if (out.oom) {
			pdfium_memory_throw("encoding the JPEG");
		} else {
			zend_throw_exception_ex(pdfium_ce_exception, 0, "Cannot encode JPEG: %s", err.message);
		}
		return NULL;
	}
	return smart_str_extract(&out.s);
}

static bool quality_ok(zend_long quality, uint32_t arg)
{
	if (quality < 1 || quality > 100) {
		zend_argument_value_error(arg, "must be between 1 and 100");
		return false;
	}
	return true;
}

static bool decoded_dims_ok(unsigned long w, unsigned long h, const char *kind)
{
	if (w < 1 || h < 1) {
		zend_throw_exception_ex(pdfium_ce_format_exception, 0,
			"Cannot decode %s: image dimensions must be at least 1x1", kind);
		return false;
	}
	if (w > JPEG_MAX_DIMENSION || h > JPEG_MAX_DIMENSION) {
		zend_throw_exception_ex(pdfium_ce_format_exception, 0,
			"%s image is %lux%lu pixels, above the %d-pixel limit per side", kind, w, h, (int) JPEG_MAX_DIMENSION);
		return false;
	}
	if (dims_check((int) w, (int) h) == DIMS_TOTAL) {
		zend_throw_exception_ex(pdfium_ce_format_exception, 0, "%s image is %lux%lu pixels, above the %d-pixel ceiling",
			kind, w, h, PDFIUM_MAX_PIXELS);
		return false;
	}
	return true;
}

typedef struct {
	const unsigned char *data;
	size_t len;
	size_t offset;
} png_read_src;

typedef struct {
	png_read_src src;
	unsigned char *pixels;
	png_bytep *rows;
	int width;
	int height;
	int stride;
	int format;
	bool failed_thrown;
} png_decode_state;

static void png_on_read(png_structp png, png_bytep out, size_t count)
{
	png_read_src *src = png_get_io_ptr(png);

	if (count > src->len - src->offset) {
		png_error(png, "unexpected end of data");
	}
	memcpy(out, src->data + src->offset, count);
	src->offset += count;
}

static bool png_read(png_structp png, png_infop info, png_decode_state *s)
{
	if (setjmp(png_jmpbuf(png))) {
		return false;
	}
	png_set_read_fn(png, &s->src, png_on_read);
	png_read_info(png, info);

	png_uint_32 w = png_get_image_width(png, info);
	png_uint_32 h = png_get_image_height(png, info);
	int bit_depth = png_get_bit_depth(png, info);
	int color_type = png_get_color_type(png, info);

	if (!decoded_dims_ok((unsigned long) w, (unsigned long) h, "PNG")) {
		s->failed_thrown = true;
		return false;
	}

	bool has_trns = png_get_valid(png, info, PNG_INFO_tRNS) != 0;
	bool has_alpha = (color_type & PNG_COLOR_MASK_ALPHA) != 0 || has_trns;
	int out_fmt;

	if (bit_depth == 16) {
		png_set_strip_16(png);
	}
	if (color_type == PNG_COLOR_TYPE_GRAY && !has_alpha) {
		if (bit_depth < 8) {
			png_set_expand_gray_1_2_4_to_8(png);
		}
		out_fmt = FPDFBitmap_Gray;
	} else {
		if (color_type == PNG_COLOR_TYPE_PALETTE) {
			png_set_palette_to_rgb(png);
		}
		if (color_type == PNG_COLOR_TYPE_GRAY || color_type == PNG_COLOR_TYPE_GRAY_ALPHA) {
			png_set_gray_to_rgb(png);
		}
		if (has_trns) {
			png_set_tRNS_to_alpha(png);
		}
		png_set_bgr(png);
		out_fmt = has_alpha ? FPDFBitmap_BGRA : FPDFBitmap_BGR;
	}
	png_set_interlace_handling(png);
	png_read_update_info(png, info);

	int out_stride = (int) w * format_bpp(out_fmt);

	if (png_get_rowbytes(png, info) != (size_t) out_stride) {
		png_error(png, "unexpected row size");
	}
	size_t pixel_bytes = (size_t) out_stride * (size_t) h;
	size_t row_ptrs_bytes = (size_t) h * sizeof(png_bytep);

	if (!pdfium_fits_or_throw(pixel_bytes + row_ptrs_bytes, "decoding the PNG")) {
		s->failed_thrown = true;
		return false;
	}
	s->pixels = emalloc(pixel_bytes);
	s->rows = emalloc(row_ptrs_bytes);
	for (png_uint_32 y = 0; y < h; y++) {
		s->rows[y] = s->pixels + (size_t) y * (size_t) out_stride;
	}
	png_read_image(png, s->rows);
	png_read_end(png, NULL);
	s->width = (int) w;
	s->height = (int) h;
	s->stride = out_stride;
	s->format = out_fmt;
	return true;
}

bool pdfium_png_decode(const unsigned char *data, size_t len, unsigned char **pixels, int *width, int *height,
	int *stride, int *format)
{
	if (!pdfium_is_png_magic(data, len)) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot decode PNG: not a PNG file", 0);
		return false;
	}
	char message[PDFIUM_PNG_MSG] = "out of memory";
	png_structp png = png_create_read_struct(PNG_LIBPNG_VER_STRING, message, png_on_error, png_on_warning);
	png_infop info = png ? png_create_info_struct(png) : NULL;
	png_decode_state s = {.src = {.data = data, .len = len, .offset = 0}};
	bool created = info != NULL;
	bool ok = false;

	if (created) {
		ok = png_read(png, info, &s);
	}
	if (s.rows) {
		efree(s.rows);
	}
	png_destroy_read_struct(&png, &info, NULL);
	if (!ok) {
		if (s.pixels) {
			efree(s.pixels);
		}
		if (!created) {
			pdfium_out_of_memory_throw("decoding the PNG");
		} else if (!s.failed_thrown) {
			zend_throw_exception_ex(pdfium_ce_format_exception, 0, "Cannot decode PNG: %s", message);
		}
		return false;
	}
	*pixels = s.pixels;
	*width = s.width;
	*height = s.height;
	*stride = s.stride;
	*format = s.format;
	return true;
}

typedef struct {
	unsigned char *pixels;
	unsigned char *row;
	int width;
	int height;
	int stride;
	int format;
	bool failed_thrown;
} jpeg_decode_state;

static void jpeg_src_init(j_decompress_ptr cinfo)
{
}

static boolean jpeg_src_fill(j_decompress_ptr cinfo)
{
	ERREXIT(cinfo, JERR_INPUT_EOF);
	return FALSE;
}

static void jpeg_src_skip(j_decompress_ptr cinfo, long num_bytes)
{
	struct jpeg_source_mgr *pub = cinfo->src;

	if (num_bytes <= 0) {
		return;
	}
	size_t skip = (size_t) num_bytes;

	if (skip > pub->bytes_in_buffer) {
		ERREXIT(cinfo, JERR_INPUT_EOF);
	}
	pub->next_input_byte += skip;
	pub->bytes_in_buffer -= skip;
}

static void jpeg_src_term(j_decompress_ptr cinfo)
{
}

static void jpeg_src_setup(struct jpeg_source_mgr *src, const unsigned char *data, size_t len)
{
	memset(src, 0, sizeof(*src));
	src->init_source = jpeg_src_init;
	src->fill_input_buffer = jpeg_src_fill;
	src->skip_input_data = jpeg_src_skip;
	src->resync_to_restart = jpeg_resync_to_restart;
	src->term_source = jpeg_src_term;
	src->next_input_byte = (const JOCTET *) data;
	src->bytes_in_buffer = len;
}

static bool jpeg_probe_header(j_decompress_ptr cinfo, jpeg_err *err, struct jpeg_source_mgr *src)
{
	if (setjmp(err->jmp)) {
		return false;
	}
	jpeg_create_decompress(cinfo);
	cinfo->src = src;
	return jpeg_read_header(cinfo, TRUE) == JPEG_HEADER_OK && cinfo->image_width > 0 && cinfo->image_height > 0 &&
		cinfo->image_width <= JPEG_MAX_DIMENSION && cinfo->image_height <= JPEG_MAX_DIMENSION;
}

// PDFium's FPDFImageObj_LoadJpegFileInline() returns true on invalid input without replacing the
// image, so validate the header (without decompressing or applying Bitmap's pixel ceiling) first.
bool pdfium_jpeg_header_ok(const unsigned char *data, size_t len)
{
	if (!pdfium_is_jpeg_magic(data, len)) {
		return false;
	}
	struct jpeg_decompress_struct cinfo;
	jpeg_err err;
	struct jpeg_source_mgr src;

	memset(&cinfo, 0, sizeof(cinfo));
	cinfo.err = jpeg_err_init(&err);
	jpeg_src_setup(&src, data, len);

	bool ok = jpeg_probe_header(&cinfo, &err, &src);

	jpeg_destroy_decompress(&cinfo);
	return ok;
}

static unsigned char cmyk_channel(unsigned char ink, unsigned char k, bool adobe)
{
	unsigned int a = adobe ? ink : (unsigned int) (255 - ink);
	unsigned int b = adobe ? k : (unsigned int) (255 - k);

	return (unsigned char) ((a * b + 127) / 255);
}

static bool jpeg_coef_bytes(const struct jpeg_decompress_struct *cinfo, size_t w, size_t h, size_t *out)
{
	*out = 0;
	// libjpeg allocates full-image virtual DCT coefficient arrays for progressive and
	// non-interleaved (multi-scan) baseline JPEGs.
	if ((!cinfo->progressive_mode && cinfo->comps_in_scan >= cinfo->num_components) || cinfo->num_components <= 0 ||
		!cinfo->comp_info) {
		return true;
	}
	int max_h = 1, max_v = 1;
	size_t blocks_per_mcu = 0;

	for (int i = 0; i < cinfo->num_components; i++) {
		int hs = MAX(1, cinfo->comp_info[i].h_samp_factor);
		int vs = MAX(1, cinfo->comp_info[i].v_samp_factor);

		max_h = MAX(max_h, hs);
		max_v = MAX(max_v, vs);
		size_t blocks = (size_t) hs * (size_t) vs;

		if (blocks > SIZE_MAX - blocks_per_mcu) {
			return false;
		}
		blocks_per_mcu += blocks;
	}
	size_t block_bytes = (size_t) DCTSIZE2 * sizeof(JCOEF);

	if (blocks_per_mcu > SIZE_MAX / block_bytes) {
		return false;
	}
	size_t per_mcu = blocks_per_mcu * block_bytes;
	size_t mcu_w = (size_t) max_h * DCTSIZE;
	size_t mcu_h = (size_t) max_v * DCTSIZE;
	size_t mcus_x = (w + mcu_w - 1) / mcu_w;
	size_t mcus_y = (h + mcu_h - 1) / mcu_h;

	if (mcus_y && mcus_x > SIZE_MAX / mcus_y) {
		return false;
	}
	size_t mcus = mcus_x * mcus_y;

	if (per_mcu && mcus > SIZE_MAX / per_mcu) {
		return false;
	}
	*out = mcus * per_mcu;
	return true;
}

static bool jpeg_read(j_decompress_ptr cinfo, jpeg_err *err, struct jpeg_source_mgr *src, jpeg_decode_state *s)
{
	if (setjmp(err->jmp)) {
		return false;
	}
	jpeg_create_decompress(cinfo);
	cinfo->src = src;
	if (jpeg_read_header(cinfo, TRUE) != JPEG_HEADER_OK) {
		return false;
	}

	if (!decoded_dims_ok((unsigned long) cinfo->image_width, (unsigned long) cinfo->image_height, "JPEG")) {
		s->failed_thrown = true;
		return false;
	}
	bool is_gray = cinfo->jpeg_color_space == JCS_GRAYSCALE;
	bool is_cmyk = cinfo->jpeg_color_space == JCS_CMYK || cinfo->jpeg_color_space == JCS_YCCK;

	cinfo->out_color_space = is_gray ? JCS_GRAYSCALE : is_cmyk ? JCS_CMYK : JCS_RGB;
	int out_fmt = is_gray ? FPDFBitmap_Gray : FPDFBitmap_BGR;
	int w = (int) cinfo->image_width;
	int h = (int) cinfo->image_height;
	int out_stride = w * format_bpp(out_fmt);
	size_t pixel_bytes = (size_t) out_stride * (size_t) h;
	size_t tmp_row_bytes = (size_t) w * (size_t) (is_gray ? 0 : is_cmyk ? 4 : 3);

	size_t coef_bytes = 0;

	if (!jpeg_coef_bytes(cinfo, (size_t) w, (size_t) h, &coef_bytes) ||
		pixel_bytes + tmp_row_bytes > SIZE_MAX - coef_bytes) {
		pdfium_out_of_memory_throw("decoding the JPEG");
		s->failed_thrown = true;
		return false;
	}
	if (!pdfium_fits_or_throw(pixel_bytes + tmp_row_bytes + coef_bytes, "decoding the JPEG")) {
		s->failed_thrown = true;
		return false;
	}
	jpeg_start_decompress(cinfo);
	s->pixels = emalloc(pixel_bytes);
	if (tmp_row_bytes) {
		s->row = emalloc(tmp_row_bytes);
	}
	bool adobe = cinfo->saw_Adobe_marker != 0;

	while (cinfo->output_scanline < cinfo->output_height) {
		unsigned char *dst = s->pixels + (size_t) cinfo->output_scanline * (size_t) out_stride;

		if (is_gray) {
			jpeg_read_scanlines(cinfo, &dst, 1);
		} else {
			JSAMPROW row = s->row;

			jpeg_read_scanlines(cinfo, &row, 1);
			const unsigned char *in = s->row;

			if (is_cmyk) {
				for (int x = 0; x < w; x++, in += 4, dst += 3) {
					dst[0] = cmyk_channel(in[2], in[3], adobe);
					dst[1] = cmyk_channel(in[1], in[3], adobe);
					dst[2] = cmyk_channel(in[0], in[3], adobe);
				}
			} else {
				for (int x = 0; x < w; x++, in += 3, dst += 3) {
					dst[0] = in[2];
					dst[1] = in[1];
					dst[2] = in[0];
				}
			}
		}
	}
	jpeg_finish_decompress(cinfo);
	s->width = w;
	s->height = h;
	s->stride = out_stride;
	s->format = out_fmt;
	return true;
}

static bool decode_jpeg(const unsigned char *data, size_t len, unsigned char **pixels, int *width, int *height,
	int *stride, int *format)
{
	if (!pdfium_is_jpeg_magic(data, len)) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot decode JPEG: not a JPEG file", 0);
		return false;
	}
	struct jpeg_decompress_struct cinfo;
	jpeg_err err;
	struct jpeg_source_mgr src;
	jpeg_decode_state s = {0};

	memset(&cinfo, 0, sizeof(cinfo));
	cinfo.err = jpeg_err_init(&err);
	jpeg_src_setup(&src, data, len);

	bool ok = jpeg_read(&cinfo, &err, &src, &s);

	jpeg_destroy_decompress(&cinfo);
	if (s.row) {
		efree(s.row);
	}
	if (!ok) {
		if (s.pixels) {
			efree(s.pixels);
		}
		if (!s.failed_thrown) {
			zend_throw_exception_ex(pdfium_ce_format_exception, 0, "Cannot decode JPEG: %s", err.message);
		}
		return false;
	}
	*pixels = s.pixels;
	*width = s.width;
	*height = s.height;
	*stride = s.stride;
	*format = s.format;
	return true;
}

typedef bool (*image_decoder)(const unsigned char *data, size_t len, unsigned char **pixels, int *width, int *height,
	int *stride, int *format);

static void decode_bytes(INTERNAL_FUNCTION_PARAMETERS, image_decoder decode)
{
	zend_string *bytes;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_STR(bytes)
	ZEND_PARSE_PARAMETERS_END();

	if (!ZSTR_LEN(bytes)) {
		zend_argument_value_error(1, "must not be empty");
		RETURN_THROWS();
	}
	unsigned char *pixels;
	int width, height, stride, format;

	if (!decode((const unsigned char *) ZSTR_VAL(bytes), ZSTR_LEN(bytes), &pixels, &width, &height, &stride, &format)) {
		RETURN_THROWS();
	}
	bitmap_init_obj(return_value, pixels, width, height, stride, format);
}

ZEND_METHOD(Pdfium_Bitmap, fromPngString)
{
	decode_bytes(INTERNAL_FUNCTION_PARAM_PASSTHRU, pdfium_png_decode);
}

ZEND_METHOD(Pdfium_Bitmap, fromJpegString)
{
	decode_bytes(INTERNAL_FUNCTION_PARAM_PASSTHRU, decode_jpeg);
}

ZEND_METHOD(Pdfium_Bitmap, toPng)
{
	ZEND_PARSE_PARAMETERS_NONE();

	zend_string *png = encode_png(this_bitmap(ZEND_THIS));
	if (!png) {
		RETURN_THROWS();
	}
	RETURN_STR(png);
}

ZEND_METHOD(Pdfium_Bitmap, toJpeg)
{
	zend_long quality = 85;

	ZEND_PARSE_PARAMETERS_START(0, 1)
	Z_PARAM_OPTIONAL
	Z_PARAM_LONG(quality)
	ZEND_PARSE_PARAMETERS_END();

	if (!quality_ok(quality, 1)) {
		RETURN_THROWS();
	}
	zend_string *jpeg = encode_jpeg(this_bitmap(ZEND_THIS), (int) quality);
	if (!jpeg) {
		RETURN_THROWS();
	}
	RETURN_STR(jpeg);
}

ZEND_METHOD(Pdfium_Bitmap, savePng)
{
	char *path;
	size_t path_len;

	ZEND_PARSE_PARAMETERS_START(1, 1)
	Z_PARAM_PATH(path, path_len)
	ZEND_PARSE_PARAMETERS_END();

	if (!pdfium_first_arg_given(path_len)) {
		RETURN_THROWS();
	}
	pdfium_write_and_release(encode_png(this_bitmap(ZEND_THIS)), path);
}

ZEND_METHOD(Pdfium_Bitmap, saveJpeg)
{
	char *path;
	size_t path_len;
	zend_long quality = 85;

	ZEND_PARSE_PARAMETERS_START(1, 2)
	Z_PARAM_PATH(path, path_len)
	Z_PARAM_OPTIONAL
	Z_PARAM_LONG(quality)
	ZEND_PARSE_PARAMETERS_END();

	if (!pdfium_first_arg_given(path_len) || !quality_ok(quality, 2)) {
		RETURN_THROWS();
	}
	pdfium_write_and_release(encode_jpeg(this_bitmap(ZEND_THIS), (int) quality), path);
}

void pdfium_bitmap_free_obj(zend_object *obj)
{
	pdfium_bitmap *img = pdfium_bitmap_from_obj(obj);

	if (img->pixels) {
		efree(img->pixels);
	}
	zend_object_std_dtor(obj);
}
