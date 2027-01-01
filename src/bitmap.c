#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include "zend_enum.h"
#include "zend_exceptions.h"
#include <math.h>
#include <float.h>
#include <stdio.h>

#define PDFIUM_MAX_PIXELS 100000000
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

int pdfium_format_bpp(int format)
{
	return format == FPDFBitmap_Gray ? 1 : format == FPDFBitmap_BGR ? 3 : 4;
}

int pdfium_out_channels(int format, bool keep_alpha)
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
	if (w > PDFIUM_MAX_BITMAP_SIDE || h > PDFIUM_MAX_BITMAP_SIDE) {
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
			PDFIUM_MAX_BITMAP_SIDE);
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
	int bpp = pdfium_format_bpp(out_fmt);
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
	int render_bpp = pdfium_format_bpp(render_format);
	size_t count = (size_t) w * (size_t) h;

	if (!pdfium_memory_fits(count * (size_t) (render_bpp + pdfium_out_channels(out_format, true)))) {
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
		desaturate(pixels, count, pdfium_format_bpp(s->out_format));
	}
	pdfium_bitmap *img =
		bitmap_init_obj(return_value, pixels, w, h, w * pdfium_format_bpp(s->out_format), s->out_format);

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
	if (!max_w_is_null && (max_w < 1 || max_w > PDFIUM_MAX_BITMAP_SIDE)) {
		zend_argument_value_error(11, "must be between 1 and %d", PDFIUM_MAX_BITMAP_SIDE);
		RETURN_THROWS();
	}
	if (!max_h_is_null && (max_h < 1 || max_h > PDFIUM_MAX_BITMAP_SIDE)) {
		zend_argument_value_error(12, "must be between 1 and %d", PDFIUM_MAX_BITMAP_SIDE);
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

void pdfium_bitmap_row_out(const pdfium_bitmap *img, int y, unsigned char *out, bool keep_alpha)
{
	int step = pdfium_format_bpp(img->format);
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

static bool quality_ok(zend_long quality, uint32_t arg)
{
	if (quality < 1 || quality > 100) {
		zend_argument_value_error(arg, "must be between 1 and 100");
		return false;
	}
	return true;
}

bool pdfium_decoded_dims_ok(unsigned long w, unsigned long h, const char *kind)
{
	if (w < 1 || h < 1) {
		zend_throw_exception_ex(pdfium_ce_format_exception, 0,
			"Cannot decode %s: image dimensions must be at least 1x1", kind);
		return false;
	}
	if (w > PDFIUM_MAX_BITMAP_SIDE || h > PDFIUM_MAX_BITMAP_SIDE) {
		zend_throw_exception_ex(pdfium_ce_format_exception, 0,
			"%s image is %lux%lu pixels, above the %d-pixel limit per side", kind, w, h, PDFIUM_MAX_BITMAP_SIDE);
		return false;
	}
	if (dims_check((int) w, (int) h) == DIMS_TOTAL) {
		zend_throw_exception_ex(pdfium_ce_format_exception, 0, "%s image is %lux%lu pixels, above the %d-pixel ceiling",
			kind, w, h, PDFIUM_MAX_PIXELS);
		return false;
	}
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
	decode_bytes(INTERNAL_FUNCTION_PARAM_PASSTHRU, pdfium_jpeg_decode);
}

ZEND_METHOD(Pdfium_Bitmap, toPng)
{
	ZEND_PARSE_PARAMETERS_NONE();

	zend_string *png = pdfium_png_encode(this_bitmap(ZEND_THIS));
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
	zend_string *jpeg = pdfium_jpeg_encode(this_bitmap(ZEND_THIS), (int) quality);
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
	pdfium_write_and_release(pdfium_png_encode(this_bitmap(ZEND_THIS)), path);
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
	pdfium_write_and_release(pdfium_jpeg_encode(this_bitmap(ZEND_THIS), (int) quality), path);
}

void pdfium_bitmap_free_obj(zend_object *obj)
{
	pdfium_bitmap *img = pdfium_bitmap_from_obj(obj);

	if (img->pixels) {
		efree(img->pixels);
	}
	zend_object_std_dtor(obj);
}
