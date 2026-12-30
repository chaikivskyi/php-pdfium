#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "io.h"
#include "zend_exceptions.h"
#include <errno.h>

char *pdfium_shown_path(const char *path)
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

void pdfium_warn_path(const char *path, const char *format, ...)
{
	char *message;
	va_list args;

	va_start(args, format);
	vspprintf(&message, 0, format, args);
	va_end(args);
#if PHP_VERSION_ID >= 80600
	php_error_docref(NULL, E_WARNING, "%s", message);
#else
	char *shown = pdfium_shown_path(path);

	php_error_docref1(NULL, shown, E_WARNING, "%s", message);
	efree(shown);
#endif
	efree(message);
}

void pdfium_throw_path(zend_class_entry *ce, const char *before, const char *path, const char *after)
{
	char *shown = pdfium_shown_path(path);

	zend_throw_exception_ex(ce, 0, "%s%s%s", before, shown, after);
	efree(shown);
}

static void swap_last_error(pdfium_last_error *other)
{
	pdfium_last_error current = {
		.type = PG(last_error_type),
		.lineno = PG(last_error_lineno),
		.message = PG(last_error_message),
		.file = PG(last_error_file),
	};

	PG(last_error_type) = other->type;
	PG(last_error_lineno) = other->lineno;
	PG(last_error_message) = other->message;
	PG(last_error_file) = other->file;
	*other = current;
}

bool pdfium_scope_begin(pdfium_stream_scope *sc, const char *path)
{
	memset(sc, 0, sizeof(*sc));
	sc->local = true;
	sc->reporting = EG(error_reporting);
	EG(error_reporting) &= E_FATAL_ERRORS;
	zend_replace_error_handling(EH_THROW, pdfium_ce_file_exception, &sc->eh);

	php_stream_wrapper *wrapper = php_stream_locate_url_wrapper(path, &sc->local_path, REPORT_ERRORS);

	if (!wrapper || EG(exception)) {
		return false;
	}
	if (wrapper != &php_plain_files_wrapper) {
		zend_restore_error_handling(&sc->eh);
		sc->local = false;
		swap_last_error(&sc->outer);
		return true;
	}
	if (strlen(sc->local_path) >= MAXPATHLEN) {
		pdfium_warn_path(path, "Failed to open stream: %s", strerror(ENAMETOOLONG));
		return false;
	}
	return true;
}

void pdfium_scope_end(pdfium_stream_scope *sc, bool ok)
{
	EG(error_reporting) = sc->reporting;
	if (sc->local) {
		zend_restore_error_handling(&sc->eh);
		return;
	}
	if (!ok && !EG(exception) && !pdfium_is_unwinding() && PG(last_error_message) &&
		(PG(last_error_type) & (E_WARNING | E_CORE_WARNING | E_COMPILE_WARNING | E_USER_WARNING))) {
		zend_throw_exception(pdfium_ce_file_exception, ZSTR_VAL(PG(last_error_message)), 0);
	}
	if (!(PG(last_error_type) & E_FATAL_ERRORS)) {
		swap_last_error(&sc->outer);
	}
	if (sc->outer.message) {
		zend_string_release(sc->outer.message);
	}
	if (sc->outer.file) {
		zend_string_release(sc->outer.file);
	}
}

bool pdfium_is_unwinding(void)
{
#ifdef ZEND_HAS_OOM
	if (ZEND_HAS_OOM()) {
		return true;
	}
#endif
	return EG(exception) && (zend_is_unwind_exit(EG(exception)) || zend_is_graceful_exit(EG(exception)));
}
