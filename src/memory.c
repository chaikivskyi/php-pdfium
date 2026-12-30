#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "io.h"
#include "zend_exceptions.h"

ZEND_TLS size_t denied;

bool pdfium_memory_has_room(size_t bytes)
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
	bool ok = pdfium_memory_has_room(bytes);

	denied = ok ? 0 : bytes;
	return ok;
}

void pdfium_memory_forget_denied(void)
{
	denied = 0;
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

bool pdfium_buf_grow(pdfium_buf *b, size_t need)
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
	if (pdfium_memory_has_room(used + doubled)) {
		want = doubled;
	} else if (pdfium_memory_has_room(used + stepped)) {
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
	if (!pdfium_buf_grow(b, len)) {
		return false;
	}
	smart_str_appendl(&b->s, data, len);
	return true;
}

bool pdfium_packed_array_bytes(int count, size_t *out)
{
	size_t fixed = sizeof(HashTable) + HT_HASH_SIZE(HT_MIN_MASK);

	if (count < 0 || (size_t) count > (SIZE_MAX - fixed) / (2 * sizeof(zval))) {
		return false;
	}
	size_t slots = count < HT_MIN_SIZE ? HT_MIN_SIZE : (size_t) count * 2;

	*out = sizeof(HashTable) + HT_PACKED_SIZE_EX(slots, HT_MIN_MASK);
	return true;
}
