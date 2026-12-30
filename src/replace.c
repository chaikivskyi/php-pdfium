#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "io.h"
#include "php_open_temporary_file.h"
#include <errno.h>
#include <sys/stat.h>
#include <unistd.h>
#include <fcntl.h>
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

#ifndef PHP_TMP_FILE_TRACK
#define PHP_TMP_FILE_TRACK 0
#define php_untrack_temporary_file(path)
#endif

ZEND_TLS zend_string *pending_tmp;

static void forget_pending_tmp(void)
{
	php_untrack_temporary_file(pending_tmp);
	zend_string_release(pending_tmp);
	pending_tmp = NULL;
}

void pdfium_drop_pending_tmp(void)
{
	if (pending_tmp) {
		VCWD_UNLINK(ZSTR_VAL(pending_tmp));
		forget_pending_tmp();
	}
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

static bool write_file_chunk(void *file, const char *data, size_t len)
{
	return pdfium_file_write(file, data, len);
}

static bool synced(php_stream *file, bool written, const char *path)
{
	if (written && php_stream_sync(file, false) == 0) {
		return true;
	}
	pdfium_warn_path(path, "Write failed: %s", strerror(errno ? errno : EIO));
	return false;
}

static php_stream *open_fd(int fd)
{
	php_stream *file = php_stream_fopen_from_fd(fd, "r+b", NULL);

	file->flags |= PHP_STREAM_FLAG_SUPPRESS_ERRORS;
	return file;
}

static bool write_in_place(const char *target, const char *path, pdfium_output *out)
{
	int fd = VCWD_OPEN(target, O_WRONLY | O_NOFOLLOW | O_CLOEXEC);

	if (fd < 0) {
		pdfium_warn_path(path, "Failed to open stream: %s", strerror(errno));
		return false;
	}

	php_stream *file = open_fd(fd);
#ifdef HAVE_POSIX_FALLOCATE
	struct stat st;

	if (fstat(fd, &st) == 0 && (size_t) st.st_size < out->len) {
		int error = posix_fallocate(fd, st.st_size, out->len - st.st_size);

		if (error && error != EINVAL && error != EOPNOTSUPP) {
			php_stream_close(file);
			pdfium_warn_path(path, "Write failed: %s", strerror(error));
			return false;
		}
	}
#endif
	errno = 0;

	bool ok =
		synced(file, pdfium_output_each(out, write_file_chunk, file) && ftruncate(fd, (off_t) out->len) == 0, path);

	php_stream_close(file);
	return ok;
}

static bool may_replace(const char *target, const zend_stat_t *st)
{
	return st->st_nlink == 1 && VCWD_ACCESS(target, W_OK) == 0;
}

static bool copy_attributes(const char *target, const zend_stat_t *st, int fd)
{
	return fchown(fd, st->st_uid, st->st_gid) == 0 && sync_xattrs(target, fd) && fchmod(fd, st->st_mode & 07777) == 0;
}

static int make_sibling(const char *target)
{
	char dir[MAXPATHLEN];
	size_t len = strrchr(target, '/') - target;

	snprintf(dir, sizeof(dir), "%.*s", len ? (int) len : 1, target);
	if (VCWD_ACCESS(dir, W_OK | X_OK) != 0) {
		return -1;
	}

	int fd = php_open_temporary_fd_ex(dir, ".pdfium-", &pending_tmp, PHP_TMP_FILE_SILENT | PHP_TMP_FILE_TRACK);

	if (fd < 0) {
		return -1;
	}
	/* PHP falls back to its temporary directory, from where the file could not be renamed */
	if ((size_t) (strrchr(ZSTR_VAL(pending_tmp), '/') - ZSTR_VAL(pending_tmp)) != len ||
		memcmp(ZSTR_VAL(pending_tmp), target, len) != 0) {
		close(fd);
		pdfium_drop_pending_tmp();
		return -1;
	}
	fcntl(fd, F_SETFD, FD_CLOEXEC);
	return fd;
}

static bool open_sibling(const char *target, const zend_stat_t *st, pdfium_output *out, int *fd)
{
	if (!may_replace(target, st)) {
		return false;
	}
	*fd = make_sibling(target);
	if (*fd < 0) {
		return false;
	}
	if (!copy_attributes(target, st, *fd)) {
		close(*fd);
		pdfium_drop_pending_tmp();
		return false;
	}
	out->file = open_fd(*fd);
	out->sibling = true;
	out->failure = "Write failed";
	return true;
}

static bool replace_by_rename(const char *target, const char *path, pdfium_output *out, int fd)
{
	zend_stat_t st;
	bool exists = VCWD_STAT(target, &st) == 0;

	/* The target may have changed while PDFium wrote the document */
	if (!exists || (may_replace(target, &st) && copy_attributes(target, &st, fd))) {
		if (!synced(out->file, true, path)) {
			pdfium_drop_pending_tmp();
			return false;
		}
		if (VCWD_RENAME(ZSTR_VAL(pending_tmp), target) == 0) {
			forget_pending_tmp();
			sync_dir(target, strrchr(target, '/'));
			return true;
		}
	}
	pdfium_drop_pending_tmp();
	return !(exists && pdfium_refuse_lazy_target(&st, path)) && write_in_place(target, path, out);
}

bool pdfium_replace_file(const char *target, const zend_stat_t *st, const char *path, pdfium_producer produce,
	void *ctx, pdfium_output *out)
{
	int fd;

	if (!open_sibling(target, st, out, &fd)) {
		return !pdfium_refuse_lazy_target(st, path) && pdfium_output_produce(produce, ctx, path, out) &&
			write_in_place(target, path, out);
	}
	if (!pdfium_output_produce(produce, ctx, path, out)) {
		pdfium_drop_pending_tmp();
		return false;
	}
	return replace_by_rename(target, path, out, fd);
}
