#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>
#include <fpdf_text.h>
#include "zend_exceptions.h"
#include "zend_strtod.h"

ZEND_METHOD(Pdfium_Page, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

ZEND_METHOD(Pdfium_PageIterator, __construct)
{
	ZEND_PARSE_PARAMETERS_NONE();
}

static bool round_trips(float value, int digits, double *parsed)
{
	char buf[32];

	*parsed = zend_strtod(zend_gcvt(value, digits, '.', 'e', buf), NULL);
	return (float) *parsed == value;
}

double pdfium_points(float value)
{
	double shortest = value, parsed;
	int low = 1, high = 10;

	if (value > -16777216.0f && value < 16777216.0f && value == (float) (int) value) {
		return value;
	}
	while (low < high) {
		int digits = (low + high) / 2;

		if (round_trips(value, digits, &parsed)) {
			shortest = parsed;
			high = digits;
		} else {
			low = digits + 1;
		}
	}
	return shortest;
}

bool pdfium_page_live(pdfium_page_handle *ph)
{
	if (ph->state == PDFIUM_PAGE_DELETED) {
		zend_throw_exception(pdfium_ce_exception, "The page was deleted from its document", 0);
		return false;
	}
	if (ph->state == PDFIUM_PAGE_LOST) {
		zend_throw_exception(pdfium_ce_exception,
			"The page's position is unknown after a failed edit "
			"of its document; load the document again",
			0);
		return false;
	}
	return true;
}

/* FPDFPage_GetRotation() documents 0 to 3, but guard against a hostile page. */
int pdfium_page_rotation(FPDF_PAGE page)
{
	int rotation = FPDFPage_GetRotation(page);

	return rotation < 0 || rotation > 3 ? 0 : rotation;
}

bool pdfium_page_placed_at(const pdfium_page_handle *ph, int index)
{
	return ph->state == PDFIUM_PAGE_PLACED && ph->index == index;
}

ZEND_METHOD(Pdfium_Page, index)
{
	pdfium_page_handle *ph = pdfium_this_page(ZEND_THIS);

	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_page_live(ph)) {
		RETURN_THROWS();
	}
	RETURN_LONG(ph->index);
}

ZEND_METHOD(Pdfium_Page, width)
{
	pdfium_page_handle *ph = pdfium_this_page(ZEND_THIS);

	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_page_enter(ZEND_THIS)) {
		RETURN_THROWS();
	}
	float width = FPDF_GetPageWidthF(ph->page);
	pdfium_leave();
	RETURN_DOUBLE(pdfium_points(width));
}

ZEND_METHOD(Pdfium_Page, height)
{
	pdfium_page_handle *ph = pdfium_this_page(ZEND_THIS);

	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_page_enter(ZEND_THIS)) {
		RETURN_THROWS();
	}
	float height = FPDF_GetPageHeightF(ph->page);
	pdfium_leave();
	RETURN_DOUBLE(pdfium_points(height));
}

ZEND_METHOD(Pdfium_Page, rotation)
{
	pdfium_page_handle *ph = pdfium_this_page(ZEND_THIS);

	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_page_enter(ZEND_THIS)) {
		RETURN_THROWS();
	}
	int rotation = pdfium_page_rotation(ph->page);

	pdfium_leave();
	RETURN_LONG(rotation * 90);
}

ZEND_METHOD(Pdfium_Page, text)
{
	pdfium_page_handle *ph = pdfium_this_page(ZEND_THIS);
	FPDF_TEXTPAGE tp;
	int count, got;
	unsigned short *buf;

	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_page_enter(ZEND_THIS)) {
		RETURN_THROWS();
	}
	tp = FPDFText_LoadPage(ph->page);
	if (!tp) {
		pdfium_leave();
		zend_throw_exception(pdfium_ce_format_exception, "Cannot load page text", 0);
		RETURN_THROWS();
	}
	count = FPDFText_CountChars(tp);
	if (count <= 0) {
		FPDFText_ClosePage(tp);
		pdfium_leave();
		RETURN_EMPTY_STRING();
	}
	if (!pdfium_memory_fits((size_t) count * 8)) {
		FPDFText_ClosePage(tp);
		pdfium_leave();
		zend_throw_exception(pdfium_ce_memory_exception, "Page text needs more memory than memory_limit leaves", 0);
		RETURN_THROWS();
	}
	buf = safe_emalloc((size_t) count + 1, sizeof(*buf), 0);
	got = FPDFText_GetText(tp, 0, count, buf);
	FPDFText_ClosePage(tp);
	pdfium_leave();
	RETVAL_STR(pdfium_utf16le_to_utf8(buf, got > 0 ? (size_t) got - 1 : 0));
	efree(buf);
}

zend_object *pdfium_page_new(pdfium_doc_handle *h)
{
	zval zv;

	object_init_ex(&zv, pdfium_ce_page);
	pdfium_page_handle *ph = ecalloc(1, sizeof(*ph));

	ph->h = h;
	ph->refs = 1;
	pdfium_doc_handle_addref(h);
	pdfium_page_from_obj(Z_OBJ(zv))->ph = ph;
	return Z_OBJ(zv);
}

static void handle_link(pdfium_page_handle *ph, FPDF_PAGE page, int index)
{
	pdfium_doc_handle *h = ph->h;

	ph->page = page;
	ph->index = index;
	ph->next = h->pages;
	if (h->pages) {
		h->pages->prev = ph;
	}
	h->pages = ph;
}

zend_object *pdfium_page_attach(zend_object *obj, FPDF_PAGE page, int index)
{
	handle_link(pdfium_page_from_obj(obj)->ph, page, index);
	return obj;
}

// A new Page shares this copy so it sees the unwritten edits. There is at most one: edits through
// another copy are refused.
pdfium_page_handle *pdfium_page_edited_copy(pdfium_doc_handle *h, int index)
{
	for (pdfium_page_handle *ph = h->pages; ph; ph = ph->next) {
		if (ph->dirty && pdfium_page_placed_at(ph, index)) {
			return ph;
		}
	}
	return NULL;
}

zend_object *pdfium_page_load(pdfium_doc_handle *h, zend_long index, int *page_count)
{
	zend_object *obj = pdfium_page_new(h);

	if (!pdfium_enter()) {
		OBJ_RELEASE(obj);
		return NULL;
	}
	*page_count = FPDF_GetPageCount(h->doc);
	bool in_range = index >= 0 && index < *page_count;
	pdfium_page_handle *edited = in_range ? pdfium_page_edited_copy(h, (int) index) : NULL;
	FPDF_PAGE page = in_range && !edited ? FPDF_LoadPage(h->doc, (int) index) : NULL;

	pdfium_leave();
	if (edited) {
		pdfium_page *p = pdfium_page_from_obj(obj);

		pdfium_page_handle_release(p->ph);
		p->ph = edited;
		pdfium_page_handle_addref(edited);
		return obj;
	}
	if (!page) {
		OBJ_RELEASE(obj);
		if (in_range) {
			zend_throw_exception_ex(pdfium_ce_format_exception, 0, "Cannot load page %d", (int) index);
		}
		return NULL;
	}
	return pdfium_page_attach(obj, page, (int) index);
}

void pdfium_pages_deleted(pdfium_doc_handle *h, int index)
{
	for (pdfium_page_handle *ph = h->pages; ph; ph = ph->next) {
		if (ph->state != PDFIUM_PAGE_PLACED) {
			continue;
		}
		if (ph->index == index) {
			ph->state = PDFIUM_PAGE_DELETED;
			ph->dirty = false;
		} else if (ph->index > index) {
			ph->index--;
		}
	}
}

void pdfium_pages_inserted(pdfium_doc_handle *h, int index, int count)
{
	for (pdfium_page_handle *ph = h->pages; ph; ph = ph->next) {
		if (ph->state == PDFIUM_PAGE_PLACED && ph->index >= index) {
			ph->index += count;
		}
	}
}

void pdfium_pages_moved(pdfium_doc_handle *h, const pdfium_moved_page *sorted, int count, int to)
{
	for (pdfium_page_handle *ph = h->pages; ph; ph = ph->next) {
		if (ph->state != PDFIUM_PAGE_PLACED) {
			continue;
		}
		int lo = 0, hi = count;

		while (lo < hi) {
			int mid = lo + (hi - lo) / 2;

			if (sorted[mid].index < ph->index) {
				lo = mid + 1;
			} else {
				hi = mid;
			}
		}
		if (lo < count && sorted[lo].index == ph->index) {
			ph->index = to + sorted[lo].order;
		} else {
			int r = ph->index - lo;

			ph->index = r < to ? r : r + count;
		}
	}
}

void pdfium_pages_lost(pdfium_doc_handle *h)
{
	for (pdfium_page_handle *ph = h->pages; ph; ph = ph->next) {
		if (ph->state == PDFIUM_PAGE_PLACED) {
			ph->state = PDFIUM_PAGE_LOST;
			ph->dirty = false;
		}
	}
}

void pdfium_page_handle_addref(pdfium_page_handle *ph)
{
	ph->refs++;
}

static void form_unload(pdfium_page_handle *ph)
{
	if (ph->form_loaded) {
		FORM_OnBeforeClosePage(ph->page, ph->h->form);
		ph->form_loaded = false;
	}
}

void pdfium_uncreated_throw(const zend_object *obj)
{
	zend_throw_error(NULL, "%s cannot be created outside the extension", ZSTR_VAL(obj->ce->name));
}

void pdfium_page_handle_release(pdfium_page_handle *ph)
{
	if (--ph->refs) {
		return;
	}
	if (ph->page) {
		pdfium_enter_wait();
		form_unload(ph);
		FPDF_ClosePage(ph->page);
		pdfium_leave();
		if (ph->prev) {
			ph->prev->next = ph->next;
		} else {
			ph->h->pages = ph->next;
		}
		if (ph->next) {
			ph->next->prev = ph->prev;
		}
	}
	pdfium_doc_handle_release(ph->h);
	efree(ph);
}

FPDF_FORMHANDLE pdfium_page_form(pdfium_page_handle *ph)
{
	FPDF_FORMHANDLE form = pdfium_doc_handle_form(ph->h);

	if (ph->form_changes != ph->h->form_changes) {
		form_unload(ph);
	}
	if (form && !ph->form_loaded) {
		FORM_OnAfterLoadPage(ph->page, form);
		ph->form_loaded = true;
		ph->form_changes = ph->h->form_changes;
	}
	return form;
}

static bool page_swap_handle(pdfium_page *p, FPDF_PAGE fresh, const char *reason)
{
	pdfium_page_handle *old = p->ph;
	pdfium_page_handle *ph = ecalloc(1, sizeof(*ph));

	old->replaced_by = reason;
	ph->h = old->h;
	ph->refs = 1;
	ph->index = old->index;
	pdfium_doc_handle_addref(old->h);
	if (fresh) {
		handle_link(ph, fresh, old->index);
	}
	p->ph = ph;
	pdfium_page_handle_release(old);
	if (!fresh) {
		zend_throw_exception_ex(pdfium_ce_format_exception, 0, "Cannot load page %d", ph->index);
		return false;
	}
	return true;
}

bool pdfium_page_rewrite_done(pdfium_page *p, const char *reason)
{
	pdfium_page_handle *ph = p->ph;
	FPDF_PAGE fresh = pdfium_page_reload(ph);

	pdfium_leave();
	pdfium_doc_drop_holds(ph->h, false);
	return page_swap_handle(p, fresh, reason);
}

bool pdfium_page_usable(pdfium_page_handle *ph)
{
	if (!pdfium_page_live(ph)) {
		return false;
	}
	if (!ph->page) {
		zend_throw_exception_ex(pdfium_ce_format_exception, 0, "Cannot load page %d", ph->index);
		return false;
	}
	return true;
}

bool pdfium_page_handle_enter(pdfium_page_handle *ph)
{
	return pdfium_page_usable(ph) && pdfium_enter();
}

bool pdfium_page_check_unreplaced(const pdfium_page_handle *ph)
{
	if (!ph->replaced_by) {
		return true;
	}
	pdfium_leave();
	zend_throw_exception_ex(pdfium_ce_exception, 0, "Page %d was %s through another Page: call Document::page() again",
		ph->index, ph->replaced_by);
	return false;
}

bool pdfium_page_enter(zval *self)
{
	return pdfium_page_handle_enter(pdfium_this_page(self));
}

zend_object *pdfium_page_iterator_create(pdfium_doc_handle *h)
{
	zval zv;

	object_init_ex(&zv, pdfium_ce_page_iterator);
	pdfium_page_iterator_from_obj(Z_OBJ(zv))->h = h;
	pdfium_doc_handle_addref(h);
	return Z_OBJ(zv);
}

static pdfium_page_iterator *this_iterator(zval *self)
{
	return pdfium_page_iterator_from_obj(Z_OBJ_P(self));
}

static void iterator_drop_current(pdfium_page_iterator *it)
{
	zval_ptr_dtor(&it->current);
	ZVAL_UNDEF(&it->current);
}

ZEND_METHOD(Pdfium_PageIterator, current)
{
	pdfium_page_iterator *it = this_iterator(ZEND_THIS);

	ZEND_PARSE_PARAMETERS_NONE();
	if (!Z_ISUNDEF(it->current)) {
		pdfium_page_handle *ph = pdfium_page_from_obj(Z_OBJ(it->current))->ph;

		if (pdfium_page_placed_at(ph, it->index)) {
			RETURN_COPY(&it->current);
		}
		iterator_drop_current(it);
	}
	int page_count;
	zend_object *obj = pdfium_page_load(it->h, it->index, &page_count);

	if (!obj) {
		if (!EG(exception)) {
			zend_throw_exception(pdfium_ce_exception, "Iterator is past the last page", 0);
		}
		RETURN_THROWS();
	}
	ZVAL_OBJ(&it->current, obj);
	RETURN_COPY(&it->current);
}

ZEND_METHOD(Pdfium_PageIterator, key)
{
	ZEND_PARSE_PARAMETERS_NONE();
	RETURN_LONG(this_iterator(ZEND_THIS)->index);
}

ZEND_METHOD(Pdfium_PageIterator, next)
{
	pdfium_page_iterator *it = this_iterator(ZEND_THIS);

	ZEND_PARSE_PARAMETERS_NONE();
	iterator_drop_current(it);
	it->index++;
}

ZEND_METHOD(Pdfium_PageIterator, rewind)
{
	pdfium_page_iterator *it = this_iterator(ZEND_THIS);

	ZEND_PARSE_PARAMETERS_NONE();
	iterator_drop_current(it);
	it->index = 0;
}

ZEND_METHOD(Pdfium_PageIterator, valid)
{
	pdfium_page_iterator *it = this_iterator(ZEND_THIS);

	ZEND_PARSE_PARAMETERS_NONE();
	if (!pdfium_enter()) {
		RETURN_THROWS();
	}
	bool valid = it->index < FPDF_GetPageCount(it->h->doc);
	pdfium_leave();
	RETURN_BOOL(valid);
}

void pdfium_page_free_obj(zend_object *obj)
{
	pdfium_page *p = pdfium_page_from_obj(obj);

	if (p->ph) {
		pdfium_page_handle_release(p->ph);
	}
	zend_object_std_dtor(obj);
}

void pdfium_page_iterator_free_obj(zend_object *obj)
{
	pdfium_page_iterator *it = pdfium_page_iterator_from_obj(obj);

	zval_ptr_dtor(&it->current);
	if (it->h) {
		pdfium_doc_handle_release(it->h);
	}
	zend_object_std_dtor(obj);
}
