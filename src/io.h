#ifndef PDFIUM_IO_H
#define PDFIUM_IO_H

#include "php_pdfium.h"

struct pdfium_output {
	pdfium_buf mem;
	php_stream *file;
	size_t len;
	int error;
	int tmp_error;
	const char *failure;
	bool sibling;
	bool refused;
};

typedef struct {
	int type;
	int lineno;
	zend_string *message;
	zend_string *file;
} pdfium_last_error;

typedef struct {
	zend_error_handling eh;
	bool local;
	const char *local_path;
	int reporting;
	pdfium_last_error outer;
} pdfium_stream_scope;

bool pdfium_memory_has_room(size_t bytes);
void pdfium_memory_forget_denied(void);
bool pdfium_buf_grow(pdfium_buf *b, size_t need);

char *pdfium_shown_path(const char *path);
void pdfium_warn_path(const char *path, const char *format, ...) ZEND_ATTRIBUTE_FORMAT(printf, 2, 3);
void pdfium_throw_path(zend_class_entry *ce, const char *before, const char *path, const char *after);
bool pdfium_scope_begin(pdfium_stream_scope *sc, const char *path);
void pdfium_scope_end(pdfium_stream_scope *sc, bool ok);
bool pdfium_is_unwinding(void);

void pdfium_output_open(pdfium_output *out);
void pdfium_output_close(pdfium_output *out);
void pdfium_output_file_close(pdfium_output *out);
bool pdfium_file_write(php_stream *file, const char *data, size_t len);
bool pdfium_output_write_string(pdfium_output *out, zend_string *data);
bool pdfium_output_each(pdfium_output *out, bool (*write)(void *, const char *, size_t), void *ctx);
bool pdfium_output_produce(pdfium_producer produce, void *ctx, const char *path, pdfium_output *out);

void pdfium_drop_pending_tmp(void);
bool pdfium_replace_file(const char *target, const zend_stat_t *st, const char *path, pdfium_producer produce,
	void *ctx, pdfium_output *out);

void pdfium_local_attach(pdfium_local_file *f, int fd, size_t size);
bool pdfium_refuse_lazy_target(const zend_stat_t *target, const char *path);
void pdfium_local_files_reset(void);

#endif
