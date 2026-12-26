#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include "zend_exceptions.h"
#include "fopen_wrappers.h"
#include "ext/standard/file.h"
#include <errno.h>
#include <stdlib.h>
#include <sys/stat.h>
#include <unistd.h>
#include <fcntl.h>
#include <limits.h>
#ifdef HAVE_SYS_XATTR_H
#include <sys/xattr.h>
#ifdef __APPLE__
#define PDFIUM_LISTXATTR(p, b, n) listxattr(p, b, n, 0)
#define PDFIUM_GETXATTR(p, k, b, n) getxattr(p, k, b, n, 0, 0)
#define PDFIUM_FGETXATTR(f, k, b, n) fgetxattr(f, k, b, n, 0, 0)
#define PDFIUM_FSETXATTR(f, k, b, n) fsetxattr(f, k, b, n, 0, 0)
#define PDFIUM_FLISTXATTR(f, b, n) flistxattr(f, b, n, 0)
#define PDFIUM_FREMOVEXATTR(f, k) fremovexattr(f, k, 0)
#else
#define PDFIUM_LISTXATTR(p, b, n) listxattr(p, b, n)
#define PDFIUM_GETXATTR(p, k, b, n) getxattr(p, k, b, n)
#define PDFIUM_FGETXATTR(f, k, b, n) fgetxattr(f, k, b, n)
#define PDFIUM_FSETXATTR(f, k, b, n) fsetxattr(f, k, b, n, 0)
#define PDFIUM_FLISTXATTR(f, b, n) flistxattr(f, b, n)
#define PDFIUM_FREMOVEXATTR(f, k) fremovexattr(f, k)
#endif
#endif

ZEND_TLS size_t denied;

static bool fits(size_t bytes)
{
	if (PG(memory_limit) == -1) {
		return true;
	}
	size_t used = zend_memory_usage(true);
	size_t limit = (size_t) PG(memory_limit);

	return used <= limit && limit - used >= ZEND_MM_CHUNK_SIZE && bytes <= limit - used - ZEND_MM_CHUNK_SIZE;
}

bool pdfium_memory_fits(size_t bytes)
{
	bool ok = fits(bytes);

	denied = ok ? 0 : bytes;
	return ok;
}

void pdfium_memory_throw(const char *what)
{
	size_t tried = denied;

	denied = 0;
	if (PG(memory_limit) == -1) {
		pdfium_out_of_memory_throw(what);
		return;
	}
	if (tried) {
		zend_throw_exception_ex(pdfium_ce_memory_exception, 0,
			"Allowed memory size of %zu bytes exhausted %s (tried to allocate %zu bytes)", (size_t) PG(memory_limit),
			what, tried);
	} else {
		zend_throw_exception_ex(pdfium_ce_memory_exception, 0, "Allowed memory size of %zu bytes exhausted %s",
			(size_t) PG(memory_limit), what);
	}
}

void pdfium_out_of_memory_throw(const char *what)
{
	zend_throw_exception_ex(pdfium_ce_memory_exception, 0, "Out of memory %s", what);
}

void pdfium_out_of_memory_throwf(const char *format, ...)
{
	va_list args;
	char *what;

	va_start(args, format);
	zend_vspprintf(&what, 0, format, args);
	va_end(args);
	pdfium_out_of_memory_throw(what);
	efree(what);
}

void pdfium_memory_throwf(const char *format, ...)
{
	va_list args;
	char *what;

	va_start(args, format);
	zend_vspprintf(&what, 0, format, args);
	va_end(args);
	pdfium_memory_throw(what);
	efree(what);
}

bool pdfium_fits_or_throw(size_t bytes, const char *what)
{
	if (!pdfium_memory_fits(bytes)) {
		pdfium_memory_throw(what);
		return false;
	}
	return true;
}

static bool buf_grow(pdfium_buf *b, size_t need)
{
	size_t used = smart_str_get_len(&b->s);
	size_t doubled = MAX(need, used);
	size_t stepped = MAX(need, MIN(used, (size_t) 1 << 20));
	size_t want;

	if (b->oom) {
		return false;
	}
	if (b->s.s && used + need < b->s.a) {
		return true;
	}
	if (fits(used + doubled)) {
		want = doubled;
	} else if (fits(used + stepped)) {
		want = stepped;
	} else if (pdfium_memory_fits(used + need)) {
		want = need;
	} else {
		b->oom = true;
		return false;
	}
	smart_str_alloc(&b->s, want + 1, 0);
	return true;
}

bool pdfium_buf_append(pdfium_buf *b, const void *data, size_t len)
{
	if (!buf_grow(b, len)) {
		return false;
	}
	smart_str_appendl(&b->s, data, len);
	return true;
}

bool pdfium_path_given(size_t len)
{
	if (!len) {
		zend_argument_value_error(1, "must not be empty");
		return false;
	}
	return true;
}

static char *shown_path(const char *path)
{
	smart_str out = {0};
	const char *p = path;
	const char *first = strstr(path, "://");

	if (!first || first == path ||
		strspn(path,
			"abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456"
			"789+-.") != (size_t) (first - path)) {
		return estrdup(path);
	}

	for (const char *scheme_end; (scheme_end = strstr(p, "://"));) {
		const char *authority = scheme_end + 3;
		const char *at = zend_memrchr(authority, '@', strcspn(authority, "/?#"));

		smart_str_appendl(&out, p, authority - p);
		if (at) {
			smart_str_appends(&out, "...");
		}
		p = at ? at : authority;
	}
	smart_str_appends(&out, p);
	smart_str_0(&out);

	char *shown = estrndup(ZSTR_VAL(out.s), ZSTR_LEN(out.s));

	smart_str_free(&out);
	return shown;
}

static void warn_path(const char *path, const char *format, ...)
{
	char *shown = shown_path(path);
	char *message;
	va_list args;

	va_start(args, format);
	vspprintf(&message, 0, format, args);
	va_end(args);
	php_error_docref1(NULL, shown, E_WARNING, "%s", message);
	efree(message);
	efree(shown);
}

static void throw_path(zend_class_entry *ce, zend_long code, const char *before, const char *path, const char *after)
{
	char *shown = shown_path(path);

	zend_throw_exception_ex(ce, code, "%s%s%s", before, shown, after);
	efree(shown);
}

static bool is_userspace(php_stream_wrapper *wrapper)
{
	return wrapper->wops->label && strcmp(wrapper->wops->label, "user-space") == 0;
}

static bool write_stream(php_stream_wrapper *wrapper, const char *path, zend_string *data, bool may_remove)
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
	errno = 0;
	bool written = php_stream_write(stream, ZSTR_VAL(data), ZSTR_LEN(data)) == (ssize_t) ZSTR_LEN(data);
	int error = errno;

	if (!written && wrapper == &php_plain_files_wrapper && error) {
		warn_path(path, "Write failed: %s", strerror(error));
	}
	ok = php_stream_close(stream) == 0 && written && !EG(exception);
	if (!ok && removable) {
		wrapper->wops->unlink(wrapper, path, 0, NULL);
	}
	return ok;
}

static bool sync_xattrs(const char *from, int fd)
{
#ifndef HAVE_SYS_XATTR_H
	return false;
#else
	ssize_t size = PDFIUM_LISTXATTR(from, NULL, 0);
	char *names = NULL;
	bool ok;

	if (size < 0) {
		if (errno != ENOTSUP) {
			return false;
		}
		size = 0;
	}
	if (size > 0) {
		names = emalloc(size);
		size = PDFIUM_LISTXATTR(from, names, size);
	}
	ok = size >= 0;
	for (char *name = names; ok && name < names + size; name += strlen(name) + 1) {
		ssize_t len = PDFIUM_GETXATTR(from, name, NULL, 0);
		char *want = len >= 0 ? emalloc(len + 1) : NULL;
		char *have = len >= 0 ? emalloc(len + 1) : NULL;

		ok = want && PDFIUM_GETXATTR(from, name, want, len) == len &&
			((PDFIUM_FGETXATTR(fd, name, have, len) == len && memcmp(want, have, len) == 0) ||
				PDFIUM_FSETXATTR(fd, name, want, len) == 0);
		if (want) {
			efree(want);
			efree(have);
		}
	}

	ssize_t extra = ok ? PDFIUM_FLISTXATTR(fd, NULL, 0) : 0;

	if (extra > 0) {
		char *own = emalloc(extra);

		extra = PDFIUM_FLISTXATTR(fd, own, extra);
		ok = extra >= 0;
		for (char *name = own; ok && name < own + extra; name += strlen(name) + 1) {
			bool shared = false;

			for (char *other = names; !shared && other && other < names + size; other += strlen(other) + 1) {
				shared = strcmp(name, other) == 0;
			}
			ok = shared || PDFIUM_FREMOVEXATTR(fd, name) == 0 || strncmp(name, "system.", 7) != 0;
		}
		efree(own);
	} else if (extra < 0 && errno != ENOTSUP) {
		ok = false;
	}
	if (names) {
		efree(names);
	}
	return ok;
#endif
}

static bool write_all(int fd, const char *buf, size_t len)
{
	while (len) {
		ssize_t n = write(fd, buf, len > SSIZE_MAX ? SSIZE_MAX : len);

		if (n < 0 && errno == EINTR) {
			continue;
		}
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

static void sync_dir(const char *target, const char *slash)
{
	char dir[MAXPATHLEN];
	int fd;

	snprintf(dir, sizeof(dir), "%.*s", slash == target ? 1 : (int) (slash - target), target);
	fd = open(dir, O_RDONLY | O_CLOEXEC);
	if (fd >= 0) {
		fsync(fd);
		close(fd);
	}
}

static bool write_fd(int fd, const char *path, zend_string *data, bool trim)
{
	errno = 0;
	bool ok = write_all(fd, ZSTR_VAL(data), ZSTR_LEN(data)) && (!trim || ftruncate(fd, ZSTR_LEN(data)) == 0) &&
		fsync(fd) == 0;
	int error = ok ? 0 : errno ? errno : EIO;

	if (close(fd) != 0 && ok) {
		error = errno;
		ok = false;
	}
	if (!ok) {
		warn_path(path, "Write failed: %s", strerror(error));
	}
	return ok;
}

static bool write_in_place(const char *target, const char *path, zend_string *data)
{
	int fd = VCWD_OPEN(target, O_WRONLY | O_NOFOLLOW | O_CLOEXEC);

	if (fd < 0) {
		warn_path(path, "Failed to open stream: %s", strerror(errno));
		return false;
	}
#ifdef HAVE_POSIX_FALLOCATE
	struct stat st;

	if (fstat(fd, &st) == 0 && (size_t) st.st_size < ZSTR_LEN(data)) {
		int error = posix_fallocate(fd, st.st_size, ZSTR_LEN(data) - st.st_size);

		if (error && error != EINVAL && error != EOPNOTSUPP) {
			close(fd);
			warn_path(path, "Write failed: %s", strerror(error));
			return false;
		}
	}
#endif
	return write_fd(fd, path, data, true);
}

ZEND_TLS char pending_tmp[MAXPATHLEN];
ZEND_TLS pdfium_local_file *local_files;

void pdfium_io_request_start(void)
{
	denied = 0;
	local_files = NULL;
}

static bool read_by_lazy(const zend_stat_t *target, const char *path)
{
	for (pdfium_local_file *f = local_files; f; f = f->next) {
		zend_stat_t own;

		if (zend_fstat(f->fd, &own) == 0 && own.st_dev == target->st_dev && own.st_ino == target->st_ino) {
			warn_path(path,
				"A lazily opened document reads from this file, and it "
				"can only be overwritten in place");
			return true;
		}
	}
	return false;
}

static bool write_replacing(const char *local_path, const char *path, zend_string *data)
{
	char target[MAXPATHLEN], tmp[MAXPATHLEN];
	zend_stat_t st;

	if (php_check_open_basedir(local_path)) {
		return false;
	}
	bool regular = VCWD_STAT(local_path, &st) == 0 && S_ISREG(st.st_mode);

	if (!regular || !VCWD_REALPATH(local_path, target)) {
		if (regular && read_by_lazy(&st, path)) {
			return false;
		}
		bool created = VCWD_LSTAT(local_path, &st) != 0;

		return write_stream(&php_plain_files_wrapper, path, data, created);
	}
	if (php_check_open_basedir(target)) {
		return false;
	}

	const char *slash = strrchr(target, '/');
	int fd = -1;

	if (st.st_nlink == 1 && VCWD_ACCESS(target, W_OK) == 0 &&
		snprintf(tmp, sizeof(tmp), "%.*s/.pdfium-XXXXXX", (int) (slash - target), target) < (int) sizeof(tmp)) {
#ifdef HAVE_MKOSTEMP
		fd = mkostemp(tmp, O_CLOEXEC);
#else
		fd = mkstemp(tmp);
		if (fd >= 0) {
			fcntl(fd, F_SETFD, FD_CLOEXEC);
		}
#endif
	}
	if (fd >= 0) {
		memcpy(pending_tmp, tmp, sizeof(tmp));
		if (fchown(fd, st.st_uid, st.st_gid) != 0 || !sync_xattrs(target, fd) || fchmod(fd, st.st_mode & 07777) != 0) {
			close(fd);
			VCWD_UNLINK(tmp);
			pending_tmp[0] = '\0';
			fd = -1;
		}
	}
	if (fd >= 0) {
		bool ok = write_fd(fd, path, data, false);

		if (ok && VCWD_RENAME(tmp, target) == 0) {
			pending_tmp[0] = '\0';
			sync_dir(target, slash);
			return true;
		}
		VCWD_UNLINK(tmp);
		pending_tmp[0] = '\0';
		if (!ok) {
			return false;
		}
	}
	return !read_by_lazy(&st, path) && write_in_place(target, path, data);
}

typedef struct {
	zend_error_handling eh;
	int reporting;
	bool local;
	php_stream_wrapper *wrapper;
	const char *local_path;
	int last_type;
	int last_lineno;
	zend_string *last_message;
	zend_string *last_file;
} stream_scope;

static void clear_last_error(void)
{
	if (PG(last_error_message)) {
		zend_string_release(PG(last_error_message));
		PG(last_error_message) = NULL;
	}
	if (PG(last_error_file)) {
		zend_string_release(PG(last_error_file));
		PG(last_error_file) = NULL;
	}
	PG(last_error_type) = 0;
	PG(last_error_lineno) = 0;
}

static bool scope_begin(stream_scope *sc, const char *path)
{
	sc->reporting = EG(error_reporting);
	sc->local = true;
	zend_replace_error_handling(EH_THROW, pdfium_ce_file_exception, &sc->eh);
	EG(error_reporting) &= E_FATAL_ERRORS;
	sc->wrapper = php_stream_locate_url_wrapper(path, &sc->local_path, REPORT_ERRORS);
	if (!sc->wrapper || EG(exception)) {
		return false;
	}
	if (sc->wrapper != &php_plain_files_wrapper) {
		zend_restore_error_handling(&sc->eh);
		sc->last_type = PG(last_error_type);
		sc->last_lineno = PG(last_error_lineno);
		sc->last_message = PG(last_error_message);
		sc->last_file = PG(last_error_file);
		PG(last_error_message) = NULL;
		PG(last_error_file) = NULL;
		PG(last_error_type) = 0;
		PG(last_error_lineno) = 0;
		sc->local = false;
		return true;
	}
	if (strlen(sc->local_path) >= MAXPATHLEN) {
		warn_path(path, "Failed to open stream: %s", strerror(ENAMETOOLONG));
		return false;
	}
	return true;
}

static void scope_end(stream_scope *sc, bool ok)
{
	EG(error_reporting) = sc->reporting;
	if (sc->local) {
		zend_restore_error_handling(&sc->eh);
		return;
	}
	if (!ok && !EG(exception) && PG(last_error_message) &&
		(PG(last_error_type) & (E_WARNING | E_CORE_WARNING | E_COMPILE_WARNING | E_USER_WARNING))) {
		zend_throw_exception(pdfium_ce_file_exception, ZSTR_VAL(PG(last_error_message)), 0);
	}
	if (PG(last_error_type) & E_FATAL_ERRORS) {
		if (sc->last_message) {
			zend_string_release(sc->last_message);
		}
		if (sc->last_file) {
			zend_string_release(sc->last_file);
		}
		return;
	}
	clear_last_error();
	PG(last_error_type) = sc->last_type;
	PG(last_error_lineno) = sc->last_lineno;
	PG(last_error_message) = sc->last_message;
	PG(last_error_file) = sc->last_file;
}

static void scope_abort(stream_scope *sc)
{
	if (pending_tmp[0]) {
		VCWD_UNLINK(pending_tmp);
		pending_tmp[0] = '\0';
	}
	scope_end(sc, true);
}

void pdfium_write_and_release(zend_string *data, const char *path)
{
	stream_scope sc;
	volatile bool ok = false;

	if (!data) {
		return;
	}
	if (scope_begin(&sc, path)) {
		zend_try
		{
			ok = sc.local ? write_replacing(sc.local_path, path, data) : write_stream(sc.wrapper, path, data, false);
		}
		zend_catch
		{
			scope_abort(&sc);
			zend_bailout();
		}
		zend_end_try();
	}
	scope_end(&sc, ok);
	zend_string_release(data);
	if (!ok) {
		throw_path(pdfium_ce_file_exception, 0, "Cannot write ", path, "");
	}
}

static bool read_all(php_stream *stream, pdfium_buf *out, const char *path, bool local, bool sized)
{
	php_stream_statbuf ssb;

	if (sized && php_stream_stat(stream, &ssb) == 0 && ssb.sb.st_size > 0) {
		if (local && !buf_grow(out, ssb.sb.st_size + 1)) {
			return false;
		}
		if (!local && fits(ssb.sb.st_size + 1)) {
			smart_str_alloc(&out->s, ssb.sb.st_size + 1, 0);
		}
	}
	for (;;) {
		size_t used = smart_str_get_len(&out->s);

		if ((!out->s.s || out->s.a == used) && !buf_grow(out, 65536)) {
			return false;
		}
		errno = 0;
		ssize_t n = php_stream_read(stream, ZSTR_VAL(out->s.s) + used, out->s.a - used);

		if (n < 0 && errno == EINTR) {
			continue;
		}
		if (n < 0) {
			if (errno) {
				warn_path(path, "Read failed: %s", strerror(errno));
			}
			return false;
		}
		if (n == 0) {
			if (php_stream_eof(stream)) {
				return true;
			}
			if (!EG(exception)) {
				warn_path(path, "Read stopped before the end of the stream");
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
		warn_path(path, "Failed to open stream: Not a regular file");
		return -1;
	}

	int fd = VCWD_OPEN(local_path, O_RDONLY | O_NONBLOCK | O_NOCTTY | O_CLOEXEC);

	if (fd < 0) {
		warn_path(path, "Failed to open stream: %s", strerror(errno));
		return -1;
	}

	bool statted = zend_fstat(fd, &st) == 0;
	bool other_type = statted && !S_ISREG(st.st_mode);
	int flags = statted && !other_type ? fcntl(fd, F_GETFL) : -1;

	if (flags < 0 || fcntl(fd, F_SETFL, flags & ~O_NONBLOCK) != 0) {
		int error = errno;

		close(fd);
		warn_path(path, "Failed to open stream: %s", other_type ? "Not a regular file" : strerror(error));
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
	stream_scope sc;
	pdfium_buf out = {0};
	volatile bool ok = false;

	if (scope_begin(&sc, path)) {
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
				ok = read_all(stream, &out, path, sc.local, sc.local || !is_userspace(sc.wrapper));
				php_stream_close(stream);
				ok = ok && !EG(exception);
			}
		}
		zend_catch
		{
			scope_abort(&sc);
			zend_bailout();
		}
		zend_end_try();
	}
	scope_end(&sc, ok || out.oom);
	if (out.oom || !ok) {
		smart_str_free(&out.s);
		if (out.oom) {
			char *shown = shown_path(path);

			pdfium_memory_throwf("reading %s", shown);
			efree(shown);
		} else {
			throw_path(pdfium_ce_file_exception, 0, "Cannot open ", path, "");
		}
		return NULL;
	}
	return smart_str_extract(&out.s);
}

static int read_block(void *param, unsigned long position, unsigned char *buf, unsigned long size)
{
	pdfium_local_file *f = param;

	while (size) {
		ssize_t n = pread(f->fd, buf, size > SSIZE_MAX ? SSIZE_MAX : size, (off_t) position);

		if (n < 0 && errno == EINTR) {
			continue;
		}
		if (n <= 0) {
			f->read_failed = true;
			return 0;
		}
		buf += n;
		position += n;
		size -= n;
	}
	return 1;
}

bool pdfium_local_open(pdfium_local_file *f, const char *path)
{
	stream_scope sc;
	volatile int fd = -1;
	size_t size = 0;

	if (scope_begin(&sc, path) && sc.local) {
		zend_try
		{
			if (php_check_open_basedir(sc.local_path) == 0) {
				fd = open_regular_fd(sc.local_path, path, &size);
			}
		}
		zend_catch
		{
			scope_abort(&sc);
			zend_bailout();
		}
		zend_end_try();
	}
	scope_end(&sc, fd >= 0 || !sc.local);
	if (fd >= 0) {
		f->access.m_FileLen = size;
		f->access.m_GetBlock = read_block;
		f->access.m_Param = f;
		f->fd = fd;
		f->next = local_files;
		local_files = f;
	} else if (sc.local) {
		throw_path(pdfium_ce_file_exception, 0, "Cannot open ", path, "");
	} else if (strlen(path) > 200) {
		zend_throw_exception_ex(pdfium_ce_unsupported_exception, 0,
			"Lazy loading needs a local file; %.*s... is read through a "
			"stream wrapper",
			(int) MIN(strcspn(path, ":") + 1, 32), path);
	} else {
		throw_path(pdfium_ce_unsupported_exception, 0, "Lazy loading needs a local file; ", path,
			" is read through a stream wrapper");
	}
	return fd >= 0;
}

void pdfium_local_close(pdfium_local_file *f)
{
	pdfium_local_file **p = &local_files;

	if (!f->access.m_GetBlock) {
		return;
	}
	while (*p && *p != f) {
		p = &(*p)->next;
	}
	if (*p) {
		*p = f->next;
	}
	close(f->fd);
	f->access.m_GetBlock = NULL;
}

size_t pdfium_array_bytes(int count, bool packed)
{
	size_t slots = count < HT_MIN_SIZE ? HT_MIN_SIZE : (size_t) count * 2;

	return sizeof(HashTable) + slots * (packed ? sizeof(zval) : PDFIUM_HASH_SLOT_BYTES);
}

bool pdfium_packed_array_bytes(int count, size_t *out)
{
	if (count < 0 || (size_t) count > (SIZE_MAX - sizeof(HashTable)) / (2 * sizeof(zval))) {
		return false;
	}
	*out = pdfium_array_bytes(count, true);
	return true;
}
