#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php_pdfium.h"
#include <fpdf_annot.h>

ZEND_METHOD(Pdfium_Annotation, supportsObjects)
{
	ZEND_PARSE_PARAMETERS_NONE();
	pdfium_annotation *a = pdfium_annotation_enter(Z_OBJ_P(ZEND_THIS));

	if (!a) {
		RETURN_THROWS();
	}
	bool supported = FPDFAnnot_IsObjectSupportedSubtype(FPDFAnnot_GetSubtype(a->annot));

	pdfium_leave();
	RETURN_BOOL(supported);
}

pdfium_annotation *pdfium_annotation_objects_enter(zval *self)
{
	return pdfium_annotation_enter(Z_OBJ_P(self));
}
