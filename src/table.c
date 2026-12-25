#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"

// PHP hashes on the low bits, which are zero in aligned pointers: mix them in. Both steps are bijective.
zend_ulong pdfium_pointer_key(const void *ptr)
{
#if SIZEOF_ZEND_LONG == 8
	zend_ulong k = (zend_ulong) (uintptr_t) ptr * (zend_ulong) 0x9E3779B97F4A7C15ULL;

	return k ^ (k >> 32);
#else
	zend_ulong k = (zend_ulong) (uintptr_t) ptr * (zend_ulong) 0x9E3779B9UL;

	return k ^ (k >> 16);
#endif
}

bool pdfium_table_reserve(HashTable *ht, uint32_t extra)
{
	uint32_t count = zend_hash_num_elements(ht);
	size_t need = (size_t) count + (count >> 5) + extra;

	if ((HT_FLAGS(ht) & HASH_FLAG_UNINITIALIZED) || need > ht->nTableSize) {
		// As zend_hash_extend() sizes it: a power of two, two hash slots per bucket.
		size_t size = ht->nTableSize;

		while (size < need) {
			size *= 2;
		}
		if (size >= HT_MAX_SIZE || !pdfium_memory_fits(size * PDFIUM_HASH_SLOT_BYTES)) {
			return false;
		}
		zend_hash_extend(ht, (uint32_t) size, 0);
	}
	// Compact the holes left by removals now, so the adds do not grow the table.
	if ((size_t) ht->nNumUsed + extra > ht->nTableSize) {
		zend_hash_rehash(ht);
	}
	return true;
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
