#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>

// All wrappers of one object share a record. Its ref on the page handle, annotation or form record keeps the
// object's pointer from being freed and reused while it is in the map.

pdfium_object_record *pdfium_object_record_find(pdfium_doc_handle *h, FPDF_PAGEOBJECT obj)
{
	return zend_hash_index_find_ptr(&h->objects, pdfium_pointer_key(obj));
}

pdfium_object_record *pdfium_object_record_get(pdfium_doc_handle *h, FPDF_PAGEOBJECT obj, pdfium_page_handle *ph,
	pdfium_annotation *annot, pdfium_object_record *parent)
{
	pdfium_object_record *r = pdfium_object_record_find(h, obj);

	if (r) {
		r->refs++;
		return r;
	}
	r = emalloc(sizeof(*r));
	r->obj = obj;
	r->h = h;
	r->ph = parent || annot ? NULL : ph;
	r->annot = parent ? NULL : annot;
	r->parent = parent;
	r->refs = 1;
	r->tracked = true;
	pdfium_doc_handle_addref(h);
	if (parent) {
		parent->refs++;
	} else if (annot) {
		GC_ADDREF(&annot->std);
	} else if (ph) {
		pdfium_page_handle_addref(ph);
	}
	zend_hash_index_add_new_ptr(&h->objects, pdfium_pointer_key(obj), r);
	return r;
}

pdfium_object_record *pdfium_object_record_create_standalone(FPDF_PAGEOBJECT obj)
{
	return pdfium_object_record_create_owned(NULL, obj);
}

pdfium_object_record *pdfium_object_record_create_owned(pdfium_doc_handle *h, FPDF_PAGEOBJECT obj)
{
	pdfium_object_record *r = emalloc(sizeof(*r));

	r->obj = obj;
	r->h = h;
	r->ph = NULL;
	r->annot = NULL;
	r->parent = NULL;
	r->refs = 1;
	r->tracked = false;
	if (h) {
		pdfium_doc_handle_addref(h);
	}
	return r;
}

static void record_unlink(pdfium_object_record *r)
{
	if (r->ph) {
		pdfium_page_handle *ph = r->ph;

		r->ph = NULL;
		pdfium_page_handle_release(ph);
	} else if (r->annot) {
		pdfium_annotation *annot = r->annot;

		r->annot = NULL;
		OBJ_RELEASE(&annot->std);
	} else if (r->parent) {
		pdfium_object_record *parent = r->parent;

		r->parent = NULL;
		pdfium_object_record_release(parent);
	}
}

void pdfium_object_record_addref(pdfium_object_record *r)
{
	r->refs++;
}

void pdfium_object_record_release(pdfium_object_record *r)
{
	if (--r->refs) {
		return;
	}
	pdfium_doc_handle *h = r->h;

	if (r->tracked && r->obj) {
		zend_hash_index_del(&h->objects, pdfium_pointer_key(r->obj));
	}
	if (r->obj && pdfium_object_record_detached(r)) {
		pdfium_enter_wait();
		FPDFPageObj_Destroy(r->obj);
		pdfium_leave();
	}
	record_unlink(r);
	efree(r);
	if (h) {
		pdfium_doc_handle_release(h);
	}
}

bool pdfium_object_record_freed(const pdfium_object_record *r)
{
	for (; r; r = r->parent) {
		if (!r->obj) {
			return true;
		}
	}
	return false;
}

bool pdfium_object_record_has_mark(const pdfium_object_record *r, FPDF_PAGEOBJECTMARK mark)
{
	int count = FPDFPageObj_CountMarks(r->obj);

	for (int i = 0; i < count; i++) {
		if (FPDFPageObj_GetMark(r->obj, (unsigned long) i) == mark) {
			return true;
		}
	}
	return false;
}

static const pdfium_object_record *record_root(const pdfium_object_record *r)
{
	while (r->parent) {
		r = r->parent;
	}
	return r;
}

pdfium_annotation *pdfium_object_record_annotation(const pdfium_object_record *r)
{
	return record_root(r)->annot;
}

pdfium_page_handle *pdfium_object_record_page(const pdfium_object_record *r)
{
	r = record_root(r);
	return r->annot ? r->annot->ph : r->ph;
}

void pdfium_object_record_mark_dirty(pdfium_object_record *r)
{
	pdfium_page_handle *ph = record_root(r)->ph;

	if (ph) {
		pdfium_page_mark_dirty(ph);
	}
}

void pdfium_object_record_detach(pdfium_object_record *r)
{
	ZEND_ASSERT(!pdfium_object_record_detached(r));
	record_unlink(r);
}

static void record_track(pdfium_object_record *r, pdfium_doc_handle *h)
{
	ZEND_ASSERT(pdfium_object_record_detached(r));
	if (r->tracked) {
		return;
	}
	if (!r->h) {
		r->h = h;
		pdfium_doc_handle_addref(h);
	}
	ZEND_ASSERT(r->h == h);
	ZEND_ASSERT(h->objects.nNumUsed < h->objects.nTableSize);
	zend_hash_index_add_new_ptr(&h->objects, pdfium_pointer_key(r->obj), r);
	r->tracked = true;
}

void pdfium_object_record_attach(pdfium_object_record *r, pdfium_page_handle *ph)
{
	record_track(r, ph->h);
	r->ph = ph;
	pdfium_page_handle_addref(ph);
}

void pdfium_object_record_attach_annotation(pdfium_object_record *r, pdfium_annotation *a)
{
	record_track(r, a->ph->h);
	r->annot = a;
	GC_ADDREF(&a->std);
}

static bool record_within(const pdfium_object_record *r, const pdfium_object_record *ancestor)
{
	for (r = r->parent; r; r = r->parent) {
		if (r == ancestor) {
			return true;
		}
	}
	return false;
}

void pdfium_object_record_forget(pdfium_object_record *r)
{
	pdfium_doc_handle *h = r->h;
	zend_ulong key;
	pdfium_object_record *inner;

	ZEND_ASSERT(pdfium_object_record_detached(r));
	if (!r->tracked) {
		r->obj = NULL;
		return;
	}
	zend_hash_index_del(&h->objects, pdfium_pointer_key(r->obj));
	r->obj = NULL;
	// Safe while iterating: deleting only marks the bucket unused.
	ZEND_HASH_FOREACH_NUM_KEY_PTR(&h->objects, key, inner)
	{
		if (record_within(inner, r)) {
			zend_hash_index_del(&h->objects, key);
			inner->obj = NULL;
		}
	}
	ZEND_HASH_FOREACH_END();
}
