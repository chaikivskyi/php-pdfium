#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "io.h"
#include <errno.h>
#include <limits.h>
#include <unistd.h>

ZEND_TLS pdfium_local_file *local_files;

static bool read_by_lazy(const zend_stat_t *target)
{
	for (pdfium_local_file *f = local_files; f; f = f->next) {
		zend_stat_t own;

		if (zend_fstat(f->fd, &own) == 0 && own.st_dev == target->st_dev && own.st_ino == target->st_ino) {
			return true;
		}
	}
	return false;
}

bool pdfium_refuse_lazy_target(const zend_stat_t *target, const char *path)
{
	if (!read_by_lazy(target)) {
		return false;
	}
	pdfium_warn_path(path, "A lazily opened document reads from this file, and it can only be overwritten in place");
	return true;
}

static bool read_at(int fd, char *buf, size_t len, off_t offset)
{
	while (len) {
		ssize_t n = pread(fd, buf, MIN(len, (size_t) SSIZE_MAX), offset);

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
		offset += n;
		len -= n;
	}
	return true;
}

static int read_block(void *param, unsigned long position, unsigned char *buf, unsigned long size)
{
	pdfium_local_file *f = param;

	if (!read_at(f->fd, (char *) buf, size, (off_t) position)) {
		f->read_failed = true;
		return 0;
	}
	return 1;
}

void pdfium_local_attach(pdfium_local_file *f, int fd, size_t size)
{
	f->access.m_FileLen = size;
	f->access.m_GetBlock = read_block;
	f->access.m_Param = f;
	f->fd = fd;
	f->next = local_files;
	local_files = f;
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

void pdfium_local_files_reset(void)
{
	local_files = NULL;
}
