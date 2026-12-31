#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include "zend_exceptions.h"

#if PHP_PDFIUM_JPEG
#include <setjmp.h>
#include <stdio.h>
#include <jpeglib.h>
#include <jerror.h>

#define PDFIUM_JPEG_CHUNK 16384
#define PDFIUM_JPEG_MAX_SCANS 500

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
	cinfo->input_components = pdfium_out_channels(img->format, false);
	cinfo->in_color_space = img->format == FPDFBitmap_Gray ? JCS_GRAYSCALE : JCS_RGB;
	jpeg_set_defaults(cinfo);
	jpeg_set_quality(cinfo, quality, TRUE);
	jpeg_start_compress(cinfo, TRUE);
	for (JDIMENSION y = 0; y < cinfo->image_height; y++) {
		pdfium_bitmap_row_out(img, y, row, false);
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

zend_string *pdfium_jpeg_encode(const pdfium_bitmap *img, int quality)
{
	if (!pdfium_fits_or_throw(sizeof(jpeg_dest) +
				(size_t) img->width * (size_t) pdfium_out_channels(img->format, false),
			"encoding the JPEG")) {
		return NULL;
	}
	struct jpeg_compress_struct cinfo;
	jpeg_err err;
	jpeg_dest *dest = emalloc(sizeof(*dest));
	pdfium_buf out = {0};
	unsigned char *row = safe_emalloc(img->width, pdfium_out_channels(img->format, false), 0);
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

typedef struct {
	unsigned char *pixels;
	unsigned char *row;
	int width;
	int height;
	int stride;
	int format;
	bool failed_thrown;
} jpeg_decode_state;

// Each scan walks the whole image, so a small file with many empty scans could take minutes.
static void jpeg_on_progress(j_common_ptr cinfo)
{
	jpeg_err *err = (jpeg_err *) cinfo->err;

	if (((j_decompress_ptr) cinfo)->input_scan_number > PDFIUM_JPEG_MAX_SCANS) {
		snprintf(err->message, sizeof(err->message), "more than %d scans", PDFIUM_JPEG_MAX_SCANS);
		longjmp(err->jmp, 1);
	}
}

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

static bool jpeg_read(j_decompress_ptr cinfo, jpeg_err *err, struct jpeg_source_mgr *src,
	struct jpeg_progress_mgr *progress, jpeg_decode_state *s)
{
	if (setjmp(err->jmp)) {
		return false;
	}
	jpeg_create_decompress(cinfo);
	cinfo->src = src;
	cinfo->progress = progress;
	if (jpeg_read_header(cinfo, TRUE) != JPEG_HEADER_OK) {
		return false;
	}

	if (!pdfium_decoded_dims_ok((unsigned long) cinfo->image_width, (unsigned long) cinfo->image_height, "JPEG")) {
		s->failed_thrown = true;
		return false;
	}
	bool is_gray = cinfo->jpeg_color_space == JCS_GRAYSCALE;
	bool is_cmyk = cinfo->jpeg_color_space == JCS_CMYK || cinfo->jpeg_color_space == JCS_YCCK;

	cinfo->out_color_space = is_gray ? JCS_GRAYSCALE : is_cmyk ? JCS_CMYK : JCS_RGB;
	int out_fmt = is_gray ? FPDFBitmap_Gray : FPDFBitmap_BGR;
	int w = (int) cinfo->image_width;
	int h = (int) cinfo->image_height;
	int out_stride = w * pdfium_format_bpp(out_fmt);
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

bool pdfium_jpeg_decode(const unsigned char *data, size_t len, unsigned char **pixels, int *width, int *height,
	int *stride, int *format)
{
	if (!pdfium_is_jpeg_magic(data, len)) {
		zend_throw_exception(pdfium_ce_format_exception, "Cannot decode JPEG: not a JPEG file", 0);
		return false;
	}
	struct jpeg_decompress_struct cinfo;
	jpeg_err err;
	struct jpeg_source_mgr src;
	struct jpeg_progress_mgr progress = {.progress_monitor = jpeg_on_progress};
	jpeg_decode_state s = {0};

	memset(&cinfo, 0, sizeof(cinfo));
	cinfo.err = jpeg_err_init(&err);
	jpeg_src_setup(&src, data, len);

	bool ok = jpeg_read(&cinfo, &err, &src, &progress, &s);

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

#else

static void not_compiled_in(void)
{
	zend_throw_exception(pdfium_ce_unsupported_exception, "JPEG support is not compiled in; rebuild with libjpeg", 0);
}

zend_string *pdfium_jpeg_encode(const pdfium_bitmap *img, int quality)
{
	not_compiled_in();
	return NULL;
}

bool pdfium_jpeg_decode(const unsigned char *data, size_t len, unsigned char **pixels, int *width, int *height,
	int *stride, int *format)
{
	not_compiled_in();
	return false;
}

#endif
