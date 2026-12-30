#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "io.h"
#include <errno.h>

#define OUTPUT_MEMORY ((size_t) 2 << 20)

void pdfium_output_file_close(pdfium_output *out)
{
	php_stream *file = out->file;

	out->file = NULL;
	if (file) {
		php_stream_close(file);
	}
}

void pdfium_output_open(pdfium_output *out)
{
	memset(out, 0, sizeof(*out));
	out->failure = "Cannot create a temporary file";
}

void pdfium_output_close(pdfium_output *out)
{
	pdfium_output_file_close(out);
	smart_str_free(&out->mem.s);
}

bool pdfium_file_write(php_stream *file, const char *data, size_t len)
{
	return php_stream_write(file, data, len) == (ssize_t) len;
}

static bool file_read(php_stream *file, char *buf, size_t len)
{
	while (len) {
		ssize_t n = php_stream_read(file, buf, len);

		if (n == 0) {
			errno = EIO;
		}
		if (n <= 0) {
			return false;
		}
		buf += n;
		len -= n;
	}
	return true;
}

static bool output_spill(pdfium_output *out)
{
	out->file = php_stream_fopen_tmpfile();
	if (!out->file) {
		return false;
	}
	out->file->flags |= PHP_STREAM_FLAG_SUPPRESS_ERRORS;
	out->failure = "Cannot write the temporary file";
	if (out->len && !pdfium_file_write(out->file, ZSTR_VAL(out->mem.s.s), out->len)) {
		return false;
	}
	smart_str_free(&out->mem.s);
	return true;
}

static bool output_unspill(pdfium_output *out, size_t need)
{
	size_t kept = smart_str_get_len(&out->mem.s);

	out->mem.oom = false;
	if (need > SIZE_MAX - out->len || !pdfium_buf_grow(&out->mem, out->len - kept + need)) {
		return false;
	}
	if (kept < out->len) {
		if (php_stream_rewind(out->file) != 0 || !file_read(out->file, ZSTR_VAL(out->mem.s.s), out->len)) {
			return false;
		}
		ZSTR_LEN(out->mem.s.s) = out->len;
	}
	pdfium_output_file_close(out);
	return true;
}

bool pdfium_output_write(pdfium_output *out, const void *data, size_t len)
{
	if (out->error) {
		return false;
	}
	if (!out->file && (out->tmp_error || len <= OUTPUT_MEMORY - out->len) && pdfium_buf_append(&out->mem, data, len)) {
		out->len += len;
		return true;
	}
	pdfium_memory_forget_denied();
	if (out->tmp_error) {
		out->error = out->tmp_error;
		return false;
	}
	errno = 0;
	if ((!out->file && !output_spill(out)) || !pdfium_file_write(out->file, data, len)) {
		int error = errno ? errno : EIO;

		if (out->sibling || !output_unspill(out, len)) {
			pdfium_memory_forget_denied();
			out->error = error;
			return false;
		}
		out->tmp_error = error;
		smart_str_appendl(&out->mem.s, data, len);
	}
	out->len += len;
	return true;
}

bool pdfium_output_write_string(pdfium_output *out, zend_string *data)
{
	if (out->file) {
		return pdfium_output_write(out, ZSTR_VAL(data), ZSTR_LEN(data));
	}
	out->mem.s.s = zend_string_copy(data);
	out->len = ZSTR_LEN(data);
	return true;
}

bool pdfium_output_each(pdfium_output *out, bool (*write)(void *, const char *, size_t), void *ctx)
{
	char chunk[65536];

	if (!out->file && !out->tmp_error) {
		return write(ctx, ZSTR_VAL(out->mem.s.s), out->len);
	}
	if (out->file && php_stream_rewind(out->file) != 0) {
		out->error = errno;
		return false;
	}
	for (size_t done = 0, n; done < out->len; done += n) {
		n = MIN(sizeof(chunk), out->len - done);
		if (out->file && !file_read(out->file, chunk, n)) {
			out->error = errno;
			return false;
		}
		if (!write(ctx, out->file ? chunk : ZSTR_VAL(out->mem.s.s) + done, n)) {
			return false;
		}
	}
	return true;
}

bool pdfium_output_produce(pdfium_producer produce, void *ctx, const char *path, pdfium_output *out)
{
	bool produced = produce(ctx, out);

	if (out->error) {
		pdfium_warn_path(path, "%s: %s", out->failure, strerror(out->error));
		return false;
	}
	out->refused = !produced;
	return produced;
}
