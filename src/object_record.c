#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_edit.h>

// All wrappers of one object share a record. Its ref on the page handle or form record keeps the
// object's pointer from being freed and reused while it is in the map.

// PHP hashes on the low bits, which are zero in aligned pointers: mix them in. Both steps are bijective.
static zend_ulong record_key(FPDF_PAGEOBJECT obj)
{
#if SIZEOF_ZEND_LONG == 8
	zend_ulong k = (zend_ulong) (uintptr_t) obj * (zend_ulong) 0x9E3779B97F4A7C15ULL;

	return k ^ (k >> 32);
#else
	zend_ulong k = (zend_ulong) (uintptr_t) obj * (zend_ulong) 0x9E3779B9UL;

	return k ^ (k >> 16);
#endif
}

pdfium_object_record *pdfium_object_record_get(pdfium_doc_handle *h, FPDF_PAGEOBJECT obj, pdfium_page_handle *ph,
	pdfium_object_record *parent)
{
	pdfium_object_record *r = zend_hash_index_find_ptr(&h->objects, record_key(obj));

	if (r) {
		r->refs++;
		return r;
	}
	r = emalloc(sizeof(*r));
	r->obj = obj;
	r->h = h;
	r->ph = parent ? NULL : ph;
	r->parent = parent;
	r->refs = 1;
	r->tracked = true;
	pdfium_doc_handle_addref(h);
	if (parent) {
		parent->refs++;
	} else if (ph) {
		pdfium_page_handle_addref(ph);
	}
	zend_hash_index_add_new_ptr(&h->objects, record_key(obj), r);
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
	} else if (r->parent) {
		pdfium_object_record *parent = r->parent;

		r->parent = NULL;
		pdfium_object_record_release(parent);
	}
}

void pdfium_object_record_release(pdfium_object_record *r)
{
	if (--r->refs) {
		return;
	}
	if (!r->tracked) {
		if (r->obj) {
			pdfium_enter_wait();
			FPDFPageObj_Destroy(r->obj);
			pdfium_leave();
		}
		pdfium_doc_handle *h = r->h;

		efree(r);
		if (h) {
			pdfium_doc_handle_release(h);
		}
		return;
	}
	pdfium_doc_handle *h = r->h;

	if (r->obj) {
		zend_hash_index_del(&h->objects, record_key(r->obj));
	}
	record_unlink(r);
	efree(r);
	pdfium_doc_handle_release(h);
}

pdfium_page_handle *pdfium_object_record_page(const pdfium_object_record *r)
{
	while (r->parent) {
		r = r->parent;
	}
	return r->ph;
}

static bool reserve_table(HashTable *ht)
{
	uint32_t count = zend_hash_num_elements(ht);

	if ((HT_FLAGS(ht) & HASH_FLAG_UNINITIALIZED) || count >= ht->nTableSize) {
		// As zend_hash_extend() sizes it: a power of two, two hash slots per bucket.
		size_t size = ht->nTableSize;

		while (size < (size_t) count + 1) {
			size *= 2;
		}
		if (size >= HT_MAX_SIZE || !pdfium_memory_fits(size * (sizeof(Bucket) + 2 * sizeof(uint32_t)))) {
			return false;
		}
		zend_hash_extend(ht, count + 1, 0);
	}
	// Compact the holes left by removals now, so the add does not grow the table.
	if (ht->nNumUsed >= ht->nTableSize) {
		zend_hash_rehash(ht);
	}
	return true;
}

// Reserved before a removal, so it cannot fail once PDFium has handed the object over.
bool pdfium_object_record_reserve(pdfium_doc_handle *h)
{
	return reserve_table(&h->detached);
}

bool pdfium_object_record_reserve_objects(pdfium_doc_handle *h)
{
	return reserve_table(&h->objects);
}

// Reserve first; call after leaving PDFium, as it can release the last ref on the page handle.
void pdfium_object_record_detach(pdfium_object_record *r)
{
	pdfium_doc_handle *h = r->h;

	ZEND_ASSERT(!pdfium_object_record_detached(r));
	ZEND_ASSERT(h->detached.nNumUsed < h->detached.nTableSize);
	zend_hash_index_add_new_ptr(&h->detached, record_key(r->obj), r->obj);
	record_unlink(r);
}

void pdfium_object_record_attach(pdfium_object_record *r, pdfium_page_handle *ph)
{
	ZEND_ASSERT(pdfium_object_record_detached(r));
	if (!r->tracked) {
		if (!r->h) {
			r->h = ph->h;
			pdfium_doc_handle_addref(r->h);
		}
		ZEND_ASSERT(r->h == ph->h);
		ZEND_ASSERT(r->h->objects.nNumUsed < r->h->objects.nTableSize);
		zend_hash_index_add_new_ptr(&r->h->objects, record_key(r->obj), r);
		r->tracked = true;
	} else {
		zend_hash_index_del(&r->h->detached, record_key(r->obj));
	}
	r->ph = ph;
	pdfium_page_handle_addref(ph);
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
	zend_hash_index_del(&h->detached, record_key(r->obj));
	zend_hash_index_del(&h->objects, record_key(r->obj));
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
