#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include "zend_exceptions.h"

#if PHP_PDFIUM_PNG
#include <setjmp.h>
#include <png.h>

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
		pdfium_bitmap_row_out(img, y, row, true);
		png_write_row(png, row);
	}
	png_write_end(png, info);
	return true;
}

zend_string *pdfium_png_encode(const pdfium_bitmap *img)
{
	if (!pdfium_fits_or_throw((size_t) img->width * (size_t) pdfium_out_channels(img->format, true),
			"encoding the PNG")) {
		return NULL;
	}
	char message[PDFIUM_PNG_MSG] = "out of memory";
	png_structp png = png_create_write_struct(PNG_LIBPNG_VER_STRING, message, png_on_error, png_on_warning);
	png_infop info = png ? png_create_info_struct(png) : NULL;
	pdfium_buf out = {0};
	bool created = info != NULL;
	bool ok = false;

	if (created) {
		unsigned char *row = safe_emalloc(img->width, pdfium_out_channels(img->format, true), 0);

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

	if (!pdfium_decoded_dims_ok((unsigned long) w, (unsigned long) h, "PNG")) {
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

	int out_stride = (int) w * pdfium_format_bpp(out_fmt);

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

#else

static void not_compiled_in(void)
{
	zend_throw_exception(pdfium_ce_unsupported_exception, "PNG support is not compiled in; rebuild with libpng", 0);
}

zend_string *pdfium_png_encode(const pdfium_bitmap *img)
{
	not_compiled_in();
	return NULL;
}

bool pdfium_png_decode(const unsigned char *data, size_t len, unsigned char **pixels, int *width, int *height,
	int *stride, int *format)
{
	not_compiled_in();
	return false;
}

#endif
