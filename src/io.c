#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "io.h"
#include "zend_exceptions.h"
#include "fopen_wrappers.h"
#include "ext/standard/file.h"
#include <errno.h>
#include <sys/stat.h>
#include <unistd.h>
#include <fcntl.h>
#include <limits.h>

bool pdfium_first_arg_given(size_t len)
{
	if (!len) {
		zend_argument_value_error(1, "must not be empty");
		return false;
	}
	return true;
}

static bool write_stream_chunk(void *stream, const char *data, size_t len)
{
	return !pdfium_is_unwinding() && php_stream_write(stream, data, len) == (ssize_t) len && !EG(exception);
}

static bool copy_to_stream(php_stream *stream, const char *path, pdfium_output *out)
{
	bool plain = stream->ops == &php_stream_stdio_ops;
	int quiet = plain ? PHP_STREAM_FLAG_SUPPRESS_ERRORS & ~stream->flags : 0;

	stream->flags |= quiet;
	errno = 0;

	bool ok = pdfium_output_each(out, write_stream_chunk, stream);
	int error = out->error || (plain && !stream->writefilters.head) ? errno : 0;

	stream->flags &= ~quiet;
	if (!ok && error && !EG(exception) && !pdfium_is_unwinding()) {
		pdfium_warn_path(path, "Write failed: %s", strerror(error));
	}
	return ok;
}

static bool write_stream(const char *path, pdfium_output *out, bool may_remove)
{
	php_stream_context *context = php_stream_context_from_zval(NULL, 0);
	php_stream *stream = may_remove ? php_stream_open_wrapper_ex((char *) path, "xb", 0, NULL, context) : NULL;
	bool removable = stream != NULL;
	bool ok;

	if (!stream) {
		stream = php_stream_open_wrapper_ex((char *) path, "wb", REPORT_ERRORS, NULL, context);
	}
	if (!stream) {
		return false;
	}
	bool written = copy_to_stream(stream, path, out);

	ok = php_stream_close(stream) == 0 && written && !EG(exception);
	if (!ok && removable) {
		php_plain_files_wrapper.wops->unlink(&php_plain_files_wrapper, path, 0, NULL);
	}
	return ok;
}

void pdfium_io_reset(void)
{
	pdfium_memory_forget_denied();
	pdfium_local_files_reset();
}

static bool write_local(const char *local_path, const char *path, pdfium_producer produce, void *ctx,
	pdfium_output *out)
{
	char target[MAXPATHLEN];
	zend_stat_t st;

	if (php_check_open_basedir(local_path)) {
		return false;
	}
	bool regular = VCWD_STAT(local_path, &st) == 0 && S_ISREG(st.st_mode);

	if (regular && VCWD_REALPATH(local_path, target)) {
		return !php_check_open_basedir(target) && pdfium_replace_file(target, &st, path, produce, ctx, out);
	}
	if ((regular && pdfium_refuse_lazy_target(&st, path)) || !pdfium_output_produce(produce, ctx, path, out)) {
		return false;
	}
	bool created = VCWD_LSTAT(local_path, &st) != 0;

	return write_stream(path, out, created);
}

void pdfium_save_produced(const char *path, pdfium_producer produce, void *ctx)
{
	pdfium_stream_scope sc;
	pdfium_output out;
	volatile bool ok = false;

	pdfium_output_open(&out);
	if (pdfium_scope_begin(&sc, path)) {
		zend_try
		{
			if (sc.local) {
				ok = write_local(sc.local_path, path, produce, ctx, &out);
			} else {
				ok = pdfium_output_produce(produce, ctx, path, &out) && write_stream(path, &out, false);
			}
		}
		zend_catch
		{
			pdfium_output_close(&out);
			pdfium_drop_pending_tmp();
			pdfium_scope_end(&sc, true);
			zend_bailout();
		}
		zend_end_try();
	}
	pdfium_output_close(&out);
	pdfium_scope_end(&sc, ok);
	if (!ok && !out.refused && !pdfium_is_unwinding()) {
		pdfium_throw_path(pdfium_ce_file_exception, "Cannot write ", path, "");
	}
}

static bool produce_string(void *data, pdfium_output *out)
{
	return pdfium_output_write_string(out, data);
}

void pdfium_write_and_release(zend_string *data, const char *path)
{
	if (!data) {
		return;
	}
	pdfium_save_produced(path, produce_string, data);
	zend_string_release(data);
}

static bool read_all(php_stream *stream, pdfium_buf *out, const char *path, bool local, bool sized)
{
	php_stream_statbuf ssb;

	if (sized && php_stream_stat(stream, &ssb) == 0 && ssb.sb.st_size > 0) {
		if (local && !pdfium_buf_grow(out, ssb.sb.st_size + 1)) {
			return false;
		}
		if (!local && pdfium_memory_has_room(ssb.sb.st_size + 1)) {
			smart_str_alloc(&out->s, ssb.sb.st_size + 1, 0);
		}
	}
	for (;;) {
		size_t used = smart_str_get_len(&out->s);

		if ((!out->s.s || out->s.a == used) && !pdfium_buf_grow(out, 65536)) {
			return false;
		}
		errno = 0;
		ssize_t n = php_stream_read(stream, ZSTR_VAL(out->s.s) + used, out->s.a - used);

		if (n < 0 && errno == EINTR) {
			continue;
		}
		if (n < 0) {
			if (errno) {
				pdfium_warn_path(path, "Read failed: %s", strerror(errno));
			}
			return false;
		}
		if (n == 0) {
			if (php_stream_eof(stream)) {
				return true;
			}
			if (!EG(exception)) {
				pdfium_warn_path(path, "Read stopped before the end of the stream");
			}
			return false;
		}
		ZSTR_LEN(out->s.s) += n;
	}
}

static int open_regular_fd(const char *local_path, const char *path, size_t *size)
{
	zend_stat_t st;

	if (VCWD_STAT(local_path, &st) == 0 && !S_ISREG(st.st_mode)) {
		pdfium_warn_path(path, "Failed to open stream: Not a regular file");
		return -1;
	}

	int fd = VCWD_OPEN(local_path, O_RDONLY | O_NONBLOCK | O_NOCTTY | O_CLOEXEC);

	if (fd < 0) {
		pdfium_warn_path(path, "Failed to open stream: %s", strerror(errno));
		return -1;
	}

	bool statted = zend_fstat(fd, &st) == 0;
	bool other_type = statted && !S_ISREG(st.st_mode);
	int flags = statted && !other_type ? fcntl(fd, F_GETFL) : -1;

	if (flags < 0 || fcntl(fd, F_SETFL, flags & ~O_NONBLOCK) != 0) {
		int error = errno;

		close(fd);
		pdfium_warn_path(path, "Failed to open stream: %s", other_type ? "Not a regular file" : strerror(error));
		return -1;
	}
	if (size) {
		*size = (size_t) st.st_size;
	}
	return fd;
}

static php_stream *open_regular(const char *local_path, const char *path)
{
	int fd = open_regular_fd(local_path, path, NULL);

	if (fd < 0) {
		return NULL;
	}

	php_stream *stream = php_stream_fopen_from_fd(fd, "rb", NULL);

	if (!stream) {
		close(fd);
	}
	return stream;
}

zend_string *pdfium_read_file(const char *path)
{
	pdfium_stream_scope sc;
	pdfium_buf out = {0};
	volatile bool ok = false;

	if (pdfium_scope_begin(&sc, path)) {
		zend_try
		{
			php_stream *stream = NULL;

			if (sc.local && php_check_open_basedir(sc.local_path) == 0) {
				stream = open_regular(sc.local_path, path);
			} else if (!sc.local) {
				stream = php_stream_open_wrapper_ex((char *) path, "rb", REPORT_ERRORS, NULL,
					php_stream_context_from_zval(NULL, 0));
			}
			if (stream) {
				ok =
					read_all(stream, &out, path, sc.local, sc.local || !php_stream_is(stream, PHP_STREAM_IS_USERSPACE));
				php_stream_close(stream);
				ok = ok && !EG(exception);
			}
		}
		zend_catch
		{
			pdfium_scope_end(&sc, true);
			zend_bailout();
		}
		zend_end_try();
	}
	pdfium_scope_end(&sc, ok || out.oom);
	if (out.oom || !ok) {
		smart_str_free(&out.s);
		if (out.oom) {
			char *shown = pdfium_shown_path(path);

			pdfium_memory_throwf("reading %s", shown);
			efree(shown);
		} else if (!pdfium_is_unwinding()) {
			pdfium_throw_path(pdfium_ce_file_exception, "Cannot open ", path, "");
		}
		return NULL;
	}
	return smart_str_extract(&out.s);
}

bool pdfium_local_open(pdfium_local_file *f, const char *path)
{
	pdfium_stream_scope sc;
	volatile int fd = -1;
	size_t size = 0;

	if (pdfium_scope_begin(&sc, path) && sc.local) {
		zend_try
		{
			if (php_check_open_basedir(sc.local_path) == 0) {
				fd = open_regular_fd(sc.local_path, path, &size);
			}
		}
		zend_catch
		{
			pdfium_scope_end(&sc, true);
			zend_bailout();
		}
		zend_end_try();
	}
	pdfium_scope_end(&sc, fd >= 0 || !sc.local);
	if (fd >= 0) {
		pdfium_local_attach(f, fd, size);
	} else if (sc.local) {
		pdfium_throw_path(pdfium_ce_file_exception, "Cannot open ", path, "");
	} else if (strlen(path) > 200) {
		zend_throw_exception_ex(pdfium_ce_unsupported_exception, 0,
			"Lazy loading needs a local file; %.*s... is read through a "
			"stream wrapper",
			(int) MIN(strcspn(path, ":") + 1, 32), path);
	} else {
		pdfium_throw_path(pdfium_ce_unsupported_exception, "Lazy loading needs a local file; ", path,
			" is read through a stream wrapper");
	}
	return fd >= 0;
}
