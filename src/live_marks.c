#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"

ZEND_TLS HashTable live_marks;

void pdfium_live_marks_request_start(void)
{
	zend_hash_init(&live_marks, 0, NULL, NULL, 0);
}

void pdfium_live_marks_trim(void)
{
	if (!zend_hash_num_elements(&live_marks) && !(HT_FLAGS(&live_marks) & HASH_FLAG_UNINITIALIZED)) {
		zend_hash_destroy(&live_marks);
		pdfium_live_marks_request_start();
	}
}

static pdfium_content_mark *live_marks_head(FPDF_PAGEOBJECTMARK mark)
{
	return zend_hash_index_find_ptr(&live_marks, pdfium_pointer_key(mark));
}

static void live_marks_link(pdfium_content_mark *m)
{
	zend_ulong key = pdfium_pointer_key(m->mark);

	m->next = live_marks_head(m->mark);
	if (m->next) {
		m->next->prev = m;
		m->unchecked = m->next->unchecked;
		zend_hash_index_update_ptr(&live_marks, key, m);
	} else {
		zend_hash_index_add_new_ptr(&live_marks, key, m);
	}
}

static void live_marks_unlink(pdfium_content_mark *m)
{
	if (m->next) {
		m->next->prev = m->prev;
	}
	if (m->prev) {
		m->prev->next = m->next;
	} else if (m->next) {
		m->next->unchecked = m->unchecked;
		zend_hash_index_update_ptr(&live_marks, pdfium_pointer_key(m->mark), m->next);
	} else {
		zend_hash_index_del(&live_marks, pdfium_pointer_key(m->mark));
	}
}

static void mark_retire(pdfium_content_mark *m)
{
	live_marks_unlink(m);
	m->mark = NULL;
}

bool pdfium_live_marks_retire_if_lost(pdfium_content_mark *m)
{
	if (!live_marks_head(m->mark)->unchecked) {
		return false;
	}
	if (!pdfium_object_record_freed(m->rec) && pdfium_object_record_has_mark(m->rec, m->mark)) {
		return false;
	}
	mark_retire(m);
	return true;
}

void pdfium_live_marks_retire_all(FPDF_PAGEOBJECTMARK mark)
{
	pdfium_content_mark *m;

	while ((m = live_marks_head(mark))) {
		mark_retire(m);
	}
}

bool pdfium_live_marks_reserve(uint32_t count, size_t extra_bytes)
{
	if (pdfium_table_reserve(&live_marks, count) &&
		pdfium_memory_fits(extra_bytes + (size_t) count * sizeof(pdfium_content_mark))) {
		return true;
	}
	pdfium_live_marks_trim();
	return false;
}

void pdfium_live_marks_track(pdfium_content_mark *m)
{
	pdfium_content_mark *head;

	while ((head = live_marks_head(m->mark)) && pdfium_live_marks_retire_if_lost(head)) {
	}
	live_marks_link(m);
}

void pdfium_live_marks_untrack(pdfium_content_mark *m)
{
	if (m->mark) {
		live_marks_unlink(m);
	}
	pdfium_live_marks_trim();
}

void pdfium_live_marks_note_removal(FPDF_PAGEOBJECTMARK mark)
{
	live_marks_head(mark)->unchecked = true;
}
