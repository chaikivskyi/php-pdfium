/* This is a generated file, edit the .stub.php file instead.
 * Stub hash: afb1a998e9c7c906915e1017a9e4e5ad71008c39 */

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_Pdfium_Document___construct, 0, 0, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_fromFile, 0, 1, Pdfium\\Document, 0)
	ZEND_ARG_TYPE_INFO(0, path, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, password, IS_STRING, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, lazy, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_create, 0, 0, Pdfium\\Document, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_fromString, 0, 1, Pdfium\\Document, 0)
	ZEND_ARG_TYPE_INFO(0, bytes, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, password, IS_STRING, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Document_pageCount, 0, 0, IS_LONG, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Document_count arginfo_class_Pdfium_Document_pageCount

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Document_pageLabel, 0, 1, IS_STRING, 1)
	ZEND_ARG_TYPE_INFO(0, index, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_pageSize, 0, 1, Pdfium\\Size, 0)
	ZEND_ARG_TYPE_INFO(0, index, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_pageMode, 0, 0, Pdfium\\PageMode, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_metadata, 0, 0, Pdfium\\Metadata, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_permissions, 0, 0, Pdfium\\Permissions, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Document_effectivePermissions arginfo_class_Pdfium_Document_permissions

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Document_version, 0, 0, IS_LONG, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Document_hasValidCrossReferenceTable, 0, 0, _IS_BOOL, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Document_trailerEnds, 0, 0, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Document_isLinearized, 0, 0, _IS_BOOL, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Document_isTagged arginfo_class_Pdfium_Document_hasValidCrossReferenceTable

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Document_language, 0, 0, IS_STRING, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Document_setLanguage, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, language, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Document_permanentId arginfo_class_Pdfium_Document_language

#define arginfo_class_Pdfium_Document_changingId arginfo_class_Pdfium_Document_language

#define arginfo_class_Pdfium_Document_bookmarks arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_findBookmark, 0, 1, Pdfium\\Bookmark, 1)
	ZEND_ARG_TYPE_INFO(0, title, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Document_javaScripts arginfo_class_Pdfium_Document_trailerEnds

#define arginfo_class_Pdfium_Document_attachmentCount arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_Document_attachments arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_attachment, 0, 1, Pdfium\\Attachment, 0)
	ZEND_ARG_TYPE_INFO(0, index, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_addAttachment, 0, 2, Pdfium\\Attachment, 0)
	ZEND_ARG_TYPE_INFO(0, name, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO(0, contents, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, description, IS_STRING, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Document_deleteAttachment, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, index, IS_LONG, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Document_signatureCount arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_Document_signatures arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_formType, 0, 0, Pdfium\\FormType, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Document_xfaPackets arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_page, 0, 1, Pdfium\\Page, 0)
	ZEND_ARG_TYPE_INFO(0, index, IS_LONG, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Document_deletePage arginfo_class_Pdfium_Document_deleteAttachment

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_addPage, 0, 2, Pdfium\\Page, 0)
	ZEND_ARG_TYPE_INFO(0, width, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, height, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, index, IS_LONG, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Document_insertPages, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, source, Pdfium\\Document, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, indexes, IS_ARRAY, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, index, IS_LONG, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, removeSecurity, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Document_movePages, 0, 2, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, indexes, IS_ARRAY, 0)
	ZEND_ARG_TYPE_INFO(0, to, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_pages, 0, 0, Pdfium\\PageIterator, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Document_getIterator arginfo_class_Pdfium_Document_pages

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_extractPages, 0, 1, Pdfium\\Document, 0)
	ZEND_ARG_TYPE_INFO(0, indexes, IS_ARRAY, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, removeSecurity, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_nUp, 0, 4, Pdfium\\Document, 0)
	ZEND_ARG_TYPE_INFO(0, width, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, height, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, columns, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, rows, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, removeSecurity, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_merge, 0, 1, Pdfium\\Document, 0)
	ZEND_ARG_TYPE_INFO(0, documents, IS_ARRAY, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, removeSecurity, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_fromImages, 0, 1, Pdfium\\Document, 0)
	ZEND_ARG_TYPE_INFO(0, images, IS_ARRAY, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, dpi, IS_DOUBLE, 0, "72.0")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Document_save, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, path, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, removeSecurity, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, incremental, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, version, IS_LONG, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, subsetFonts, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Document_toString, 0, 0, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, removeSecurity, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, incremental, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, version, IS_LONG, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, subsetFonts, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Metadata___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_AttachmentMetadata___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_Signature___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_Permissions___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_Size___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_FormFieldOption___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_FormFieldFlags___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_XfaPacket___construct arginfo_class_Pdfium_Document___construct

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_Pdfium_Rect___construct, 0, 0, 4)
	ZEND_ARG_TYPE_INFO(0, left, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, bottom, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, right, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, top, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_Pdfium_Color___construct, 0, 0, 3)
	ZEND_ARG_TYPE_INFO(0, red, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, green, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, blue, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, alpha, IS_LONG, 0, "255")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_Pdfium_ColorScheme___construct, 0, 0, 4)
	ZEND_ARG_OBJ_INFO(0, pathFill, Pdfium\\Color, 0)
	ZEND_ARG_OBJ_INFO(0, pathStroke, Pdfium\\Color, 0)
	ZEND_ARG_OBJ_INFO(0, textFill, Pdfium\\Color, 0)
	ZEND_ARG_OBJ_INFO(0, textStroke, Pdfium\\Color, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_Pdfium_Matrix___construct, 0, 0, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, a, IS_DOUBLE, 0, "1.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, b, IS_DOUBLE, 0, "0.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, c, IS_DOUBLE, 0, "0.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, d, IS_DOUBLE, 0, "1.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, e, IS_DOUBLE, 0, "0.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, f, IS_DOUBLE, 0, "0.0")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Matrix_identity, 0, 0, Pdfium\\Matrix, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Matrix_multiply, 0, 1, Pdfium\\Matrix, 0)
	ZEND_ARG_OBJ_INFO(0, other, Pdfium\\Matrix, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Matrix_translate, 0, 2, Pdfium\\Matrix, 0)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Matrix_scale arginfo_class_Pdfium_Matrix_translate

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Matrix_rotate, 0, 1, Pdfium\\Matrix, 0)
	ZEND_ARG_TYPE_INFO(0, degrees, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, counterClockwise, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Matrix_mirror, 0, 2, Pdfium\\Matrix, 0)
	ZEND_ARG_TYPE_INFO(0, x, _IS_BOOL, 0)
	ZEND_ARG_TYPE_INFO(0, y, _IS_BOOL, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Matrix_skew, 0, 2, Pdfium\\Matrix, 0)
	ZEND_ARG_TYPE_INFO(0, xDegrees, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, yDegrees, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Matrix_apply, 0, 1, Pdfium\\Point, 0)
	ZEND_ARG_OBJ_INFO(0, point, Pdfium\\Point, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Matrix_applyToRect, 0, 1, Pdfium\\Rect, 0)
	ZEND_ARG_OBJ_INFO(0, rect, Pdfium\\Rect, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Matrix_invert, 0, 0, Pdfium\\Matrix, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Char___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_TextMatch___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_WebLink___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_Bookmark___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_Link___construct arginfo_class_Pdfium_Document___construct

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_Pdfium_Quad___construct, 0, 0, 8)
	ZEND_ARG_TYPE_INFO(0, x1, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y1, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, x2, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y2, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, x3, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y3, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, x4, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y4, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_INFO_EX(arginfo_class_Pdfium_Point___construct, 0, 0, 2)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Border___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_Destination___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_Action___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_JavaScript___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_ContentMark___construct arginfo_class_Pdfium_Document___construct

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_ContentMark_name, 0, 0, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_ContentMark_params arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_ContentMark_blobParam, 0, 1, IS_STRING, 1)
	ZEND_ARG_TYPE_INFO(0, key, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_ContentMark_setParam, 0, 2, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, key, IS_STRING, 0)
	ZEND_ARG_TYPE_MASK(0, value, MAY_BE_LONG|MAY_BE_DOUBLE|MAY_BE_STRING, NULL)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_ContentMark_setBlobParam, 0, 2, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, key, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO(0, value, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_ContentMark_removeParam, 0, 1, _IS_BOOL, 0)
	ZEND_ARG_TYPE_INFO(0, key, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Page___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_Page_index arginfo_class_Pdfium_Document_pageCount

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_width, 0, 0, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Page_height arginfo_class_Pdfium_Page_width

#define arginfo_class_Pdfium_Page_rotation arginfo_class_Pdfium_Document_pageCount

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_setRotation, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, degrees, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_mediaBox, 0, 0, Pdfium\\Rect, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_setMediaBox, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, box, Pdfium\\Rect, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Page_cropBox arginfo_class_Pdfium_Page_mediaBox

#define arginfo_class_Pdfium_Page_setCropBox arginfo_class_Pdfium_Page_setMediaBox

#define arginfo_class_Pdfium_Page_bleedBox arginfo_class_Pdfium_Page_mediaBox

#define arginfo_class_Pdfium_Page_setBleedBox arginfo_class_Pdfium_Page_setMediaBox

#define arginfo_class_Pdfium_Page_trimBox arginfo_class_Pdfium_Page_mediaBox

#define arginfo_class_Pdfium_Page_setTrimBox arginfo_class_Pdfium_Page_setMediaBox

#define arginfo_class_Pdfium_Page_artBox arginfo_class_Pdfium_Page_mediaBox

#define arginfo_class_Pdfium_Page_setArtBox arginfo_class_Pdfium_Page_setMediaBox

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_boundingBox, 0, 0, Pdfium\\Rect, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Page_hasTransparency arginfo_class_Pdfium_Document_hasValidCrossReferenceTable

#define arginfo_class_Pdfium_Page_text arginfo_class_Pdfium_ContentMark_name

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_render, 0, 0, Pdfium\\Bitmap, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, dpi, IS_DOUBLE, 0, "150.0")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, region, Pdfium\\Rect, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, transparent, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, annotations, _IS_BOOL, 0, "true")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, grayscale, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, rotation, IS_LONG, 0, "0")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, background, Pdfium\\Color, 1, "null")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, colorScheme, Pdfium\\ColorScheme, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, fillToStroke, _IS_BOOL, 0, "false")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, target, Pdfium\\RenderTarget, 0, "Pdfium\\RenderTarget::Screen")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, smoothText, _IS_BOOL, 0, "true")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, smoothImages, _IS_BOOL, 0, "true")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, smoothPaths, _IS_BOOL, 0, "true")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, forceHalftone, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, limitImageCache, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, forms, _IS_BOOL, 1, "null")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, format, Pdfium\\BitmapFormat, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_renderWithMatrix, 0, 3, Pdfium\\Bitmap, 0)
	ZEND_ARG_OBJ_INFO(0, matrix, Pdfium\\Matrix, 0)
	ZEND_ARG_TYPE_INFO(0, width, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, height, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, transparent, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, annotations, _IS_BOOL, 0, "true")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, grayscale, _IS_BOOL, 0, "false")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, background, Pdfium\\Color, 1, "null")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, target, Pdfium\\RenderTarget, 0, "Pdfium\\RenderTarget::Screen")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, smoothText, _IS_BOOL, 0, "true")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, smoothImages, _IS_BOOL, 0, "true")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, smoothPaths, _IS_BOOL, 0, "true")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, forceHalftone, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, limitImageCache, _IS_BOOL, 0, "false")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, format, Pdfium\\BitmapFormat, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_textPage, 0, 0, Pdfium\\TextPage, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_openAction, 0, 0, Pdfium\\Action, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Page_closeAction arginfo_class_Pdfium_Page_openAction

#define arginfo_class_Pdfium_Page_links arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_linkAt, 0, 2, Pdfium\\Link, 1)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_linkZOrderAt, 0, 2, IS_LONG, 1)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_linkAnnotationAt, 0, 2, Pdfium\\Annotation, 1)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Page_annotationCount arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_Page_annotations arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_annotation, 0, 1, Pdfium\\Annotation, 0)
	ZEND_ARG_TYPE_INFO(0, index, IS_LONG, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Page_objectCount arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_Page_objects arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_object, 0, 1, Pdfium\\PageObject, 0)
	ZEND_ARG_TYPE_INFO(0, index, IS_LONG, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Page_removeObject arginfo_class_Pdfium_Page_object

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_insertObject, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, object, Pdfium\\PageObject, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, index, IS_LONG, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_addAnnotation, 0, 2, Pdfium\\Annotation, 0)
	ZEND_ARG_TYPE_INFO(0, type, IS_STRING, 0)
	ZEND_ARG_OBJ_INFO(0, rect, Pdfium\\Rect, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Page_removeAnnotation arginfo_class_Pdfium_Document_deleteAttachment

#define arginfo_class_Pdfium_Page_formFields arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_formFieldAt, 0, 2, Pdfium\\FormField, 1)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_flatten, 0, 0, _IS_BOOL, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, forPrint, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_clip, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, rect, Pdfium\\Rect, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_stamp, 0, 1, Pdfium\\FormXObject, 0)
	ZEND_ARG_OBJ_INFO(0, xObject, Pdfium\\PageXObject, 0)
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, matrix, Pdfium\\Matrix, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, under, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_transform, 0, 0, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, matrix, Pdfium\\Matrix, 1, "null")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, clip, Pdfium\\Rect, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, annotations, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Annotation___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_Annotation_index arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_Annotation_type arginfo_class_Pdfium_ContentMark_name

#define arginfo_class_Pdfium_Annotation_rect arginfo_class_Pdfium_Page_mediaBox

#define arginfo_class_Pdfium_Annotation_setRect arginfo_class_Pdfium_Page_clip

#define arginfo_class_Pdfium_Annotation_flags arginfo_class_Pdfium_Document_pageCount

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_setFlags, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, flags, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Annotation_color, 0, 0, Pdfium\\Color, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Annotation_interiorColor arginfo_class_Pdfium_Annotation_color

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_setColor, 0, 3, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, red, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, green, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, blue, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, alpha, IS_LONG, 0, "255")
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Annotation_setInteriorColor arginfo_class_Pdfium_Annotation_setColor

#define arginfo_class_Pdfium_Annotation_fontColor arginfo_class_Pdfium_Annotation_color

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_setFontColor, 0, 3, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, red, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, green, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, blue, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Annotation_border, 0, 0, Pdfium\\Border, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_setBorder, 0, 3, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, horizontalRadius, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, verticalRadius, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, width, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Annotation_quadPoints arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_addQuadPoints, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, quad, Pdfium\\Quad, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_setQuadPoints, 0, 2, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, index, IS_LONG, 0)
	ZEND_ARG_OBJ_INFO(0, quad, Pdfium\\Quad, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Annotation_vertices arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_line, 0, 0, IS_ARRAY, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Annotation_inkStrokes arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_addInkStroke, 0, 1, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, points, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_removeInkStrokes, 0, 0, IS_VOID, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Annotation_hasKey arginfo_class_Pdfium_ContentMark_removeParam

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_valueType, 0, 1, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO(0, key, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Annotation_stringValue arginfo_class_Pdfium_ContentMark_blobParam

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_numberValue, 0, 1, IS_DOUBLE, 1)
	ZEND_ARG_TYPE_INFO(0, key, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Annotation_linkedAnnotation, 0, 1, Pdfium\\Annotation, 1)
	ZEND_ARG_TYPE_INFO(0, key, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Annotation_setStringValue arginfo_class_Pdfium_ContentMark_setBlobParam

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_appearance, 0, 0, IS_STRING, 1)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, mode, IS_LONG, 0, "Pdfium\\Annotation::APPEARANCE_NORMAL")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_setAppearance, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, stream, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, mode, IS_LONG, 0, "Pdfium\\Annotation::APPEARANCE_NORMAL")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_clearAppearance, 0, 0, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, mode, IS_LONG, 0, "Pdfium\\Annotation::APPEARANCE_NORMAL")
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Annotation_supportsObjects arginfo_class_Pdfium_Document_hasValidCrossReferenceTable

#define arginfo_class_Pdfium_Annotation_objectCount arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_Annotation_objects arginfo_class_Pdfium_Document_trailerEnds

#define arginfo_class_Pdfium_Annotation_object arginfo_class_Pdfium_Page_object

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_appendObject, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, object, Pdfium\\PageObject, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Annotation_updateObject arginfo_class_Pdfium_Annotation_appendObject

#define arginfo_class_Pdfium_Annotation_removeObject arginfo_class_Pdfium_Document_deleteAttachment

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Annotation_link, 0, 0, Pdfium\\Link, 1)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_setUri, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, uri, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Annotation_attachment, 0, 0, Pdfium\\Attachment, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Annotation_setAttachment arginfo_class_Pdfium_Document_addAttachment

#define arginfo_class_Pdfium_Annotation_remove arginfo_class_Pdfium_Annotation_removeInkStrokes

#define arginfo_class_Pdfium_Attachment___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_Attachment_index arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_Attachment_name arginfo_class_Pdfium_ContentMark_name

#define arginfo_class_Pdfium_Attachment_contents arginfo_class_Pdfium_Document_language

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Attachment_metadata, 0, 0, Pdfium\\AttachmentMetadata, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Attachment_setContents, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, contents, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Attachment_setDescription, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, description, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Attachment_hasKey arginfo_class_Pdfium_ContentMark_removeParam

#define arginfo_class_Pdfium_Attachment_valueType arginfo_class_Pdfium_Annotation_valueType

#define arginfo_class_Pdfium_Attachment_stringValue arginfo_class_Pdfium_ContentMark_blobParam

#define arginfo_class_Pdfium_Attachment_setStringValue arginfo_class_Pdfium_ContentMark_setBlobParam

#define arginfo_class_Pdfium_FormField___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_FormField_name arginfo_class_Pdfium_ContentMark_name

#define arginfo_class_Pdfium_FormField_alternateName arginfo_class_Pdfium_Document_language

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_FormField_type, 0, 0, Pdfium\\FormFieldType, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_FormField_value arginfo_class_Pdfium_ContentMark_name

#define arginfo_class_Pdfium_FormField_exportValue arginfo_class_Pdfium_Document_language

#define arginfo_class_Pdfium_FormField_isChecked arginfo_class_Pdfium_Document_hasValidCrossReferenceTable

#define arginfo_class_Pdfium_FormField_rect arginfo_class_Pdfium_Page_boundingBox

#define arginfo_class_Pdfium_FormField_controlIndex arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_FormField_controlCount arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_FormField_options arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_FormField_flags, 0, 0, Pdfium\\FormFieldFlags, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_FormField_setFlags, 0, 0, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, readOnly, _IS_BOOL, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, required, _IS_BOOL, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, noExport, _IS_BOOL, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, multiline, _IS_BOOL, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, password, _IS_BOOL, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, editable, _IS_BOOL, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, multiSelect, _IS_BOOL, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_FormField_fontSize, 0, 0, IS_DOUBLE, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_FormField_fontColor arginfo_class_Pdfium_Annotation_color

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_FormField_script, 0, 1, IS_STRING, 1)
	ZEND_ARG_OBJ_INFO(0, event, Pdfium\\FieldEvent, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_FormField_setValue, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, value, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_FormField_setChecked, 0, 0, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, checked, _IS_BOOL, 0, "true")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_FormField_select, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, option, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, selected, _IS_BOOL, 0, "true")
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_TextPage___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_TextPage_text arginfo_class_Pdfium_ContentMark_name

#define arginfo_class_Pdfium_TextPage_charCount arginfo_class_Pdfium_Document_pageCount

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_TextPage_chars, 0, 0, IS_ARRAY, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, start, IS_LONG, 0, "0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, length, IS_LONG, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_TextPage_charIndexAt, 0, 2, IS_LONG, 1)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, xTolerance, IS_DOUBLE, 0, "0.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, yTolerance, IS_DOUBLE, 0, "0.0")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_TextPage_textObject, 0, 1, Pdfium\\TextObject, 1)
	ZEND_ARG_TYPE_INFO(0, index, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_TextPage_textIn, 0, 1, IS_STRING, 0)
	ZEND_ARG_OBJ_INFO(0, rect, Pdfium\\Rect, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_TextPage_textInEach, 0, 1, IS_ARRAY, 0)
	ZEND_ARG_TYPE_INFO(0, rects, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_TextPage_search, 0, 1, IS_ARRAY, 0)
	ZEND_ARG_TYPE_INFO(0, needle, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, matchCase, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, wholeWord, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, overlapping, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_TextPage_webLinks arginfo_class_Pdfium_Document_trailerEnds

#define arginfo_class_Pdfium_PageIterator___construct arginfo_class_Pdfium_Document___construct

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_PageIterator_current, 0, 0, Pdfium\\Page, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PageIterator_key arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_PageIterator_next arginfo_class_Pdfium_Annotation_removeInkStrokes

#define arginfo_class_Pdfium_PageIterator_rewind arginfo_class_Pdfium_Annotation_removeInkStrokes

#define arginfo_class_Pdfium_PageIterator_valid arginfo_class_Pdfium_Document_hasValidCrossReferenceTable

#define arginfo_class_Pdfium_Bitmap___construct arginfo_class_Pdfium_Document___construct

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Bitmap_create, 0, 2, Pdfium\\Bitmap, 0)
	ZEND_ARG_TYPE_INFO(0, width, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, height, IS_LONG, 0)
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, format, Pdfium\\BitmapFormat, 0, "Pdfium\\BitmapFormat::Bgra")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Bitmap_fromPixels, 0, 4, Pdfium\\Bitmap, 0)
	ZEND_ARG_TYPE_INFO(0, pixels, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO(0, width, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, height, IS_LONG, 0)
	ZEND_ARG_OBJ_INFO(0, format, Pdfium\\BitmapFormat, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, stride, IS_LONG, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Bitmap_fromPngString, 0, 1, Pdfium\\Bitmap, 0)
	ZEND_ARG_TYPE_INFO(0, bytes, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Bitmap_fromPngFile, 0, 1, Pdfium\\Bitmap, 0)
	ZEND_ARG_TYPE_INFO(0, path, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Bitmap_fromJpegString arginfo_class_Pdfium_Bitmap_fromPngString

#define arginfo_class_Pdfium_Bitmap_fromJpegFile arginfo_class_Pdfium_Bitmap_fromPngFile

#define arginfo_class_Pdfium_Bitmap_width arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_Bitmap_height arginfo_class_Pdfium_Document_pageCount

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Bitmap_format, 0, 0, Pdfium\\BitmapFormat, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Bitmap_stride arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_Bitmap_pixels arginfo_class_Pdfium_ContentMark_name

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Bitmap_fillRect, 0, 5, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, color, Pdfium\\Color, 0)
	ZEND_ARG_TYPE_INFO(0, x, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, width, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO(0, height, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Bitmap_toPage, 0, 2, Pdfium\\Point, 1)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Bitmap_toPixel, 0, 2, IS_ARRAY, 1)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Bitmap_toPng arginfo_class_Pdfium_ContentMark_name

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Bitmap_toJpeg, 0, 0, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, quality, IS_LONG, 0, "85")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Bitmap_savePng, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, path, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Bitmap_saveJpeg, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, path, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, quality, IS_LONG, 0, "85")
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PathSegment___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_ImageMetadata___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_PageObject___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_PageObject_bounds arginfo_class_Pdfium_Page_boundingBox

#define arginfo_class_Pdfium_PageObject_matrix arginfo_class_Pdfium_Matrix_identity

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_PageObject_setMatrix, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, matrix, Pdfium\\Matrix, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PageObject_transform arginfo_class_Pdfium_PageObject_setMatrix

#define arginfo_class_Pdfium_PageObject_fillColor arginfo_class_Pdfium_Annotation_color

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_PageObject_setFillColor, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, color, Pdfium\\Color, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PageObject_strokeColor arginfo_class_Pdfium_Annotation_color

#define arginfo_class_Pdfium_PageObject_setStrokeColor arginfo_class_Pdfium_PageObject_setFillColor

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_PageObject_fillPattern, 0, 0, Pdfium\\Bitmap, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PageObject_strokePattern arginfo_class_Pdfium_PageObject_fillPattern

#define arginfo_class_Pdfium_PageObject_strokeWidth arginfo_class_Pdfium_Page_width

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_PageObject_setStrokeWidth, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, width, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_PageObject_lineJoin, 0, 0, Pdfium\\LineJoin, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_PageObject_setLineJoin, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, join, Pdfium\\LineJoin, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_PageObject_lineCap, 0, 0, Pdfium\\LineCap, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_PageObject_setLineCap, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, cap, Pdfium\\LineCap, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PageObject_dashPhase arginfo_class_Pdfium_Page_width

#define arginfo_class_Pdfium_PageObject_dashArray arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_PageObject_setDashPattern, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, lengths, IS_ARRAY, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, phase, IS_DOUBLE, 0, "0.0")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_PageObject_setDashPhase, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, phase, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PageObject_hasTransparency arginfo_class_Pdfium_Document_hasValidCrossReferenceTable

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_PageObject_setBlendMode, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, mode, Pdfium\\BlendMode, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PageObject_isActive arginfo_class_Pdfium_Document_hasValidCrossReferenceTable

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_PageObject_setActive, 0, 0, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, active, _IS_BOOL, 0, "true")
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PageObject_isDetached arginfo_class_Pdfium_Document_hasValidCrossReferenceTable

#define arginfo_class_Pdfium_PageObject_remove arginfo_class_Pdfium_Annotation_removeInkStrokes

#define arginfo_class_Pdfium_PageObject_marks arginfo_class_Pdfium_Document_trailerEnds

#define arginfo_class_Pdfium_PageObject_markedContentId arginfo_class_Pdfium_Document_version

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_PageObject_addMark, 0, 1, Pdfium\\ContentMark, 0)
	ZEND_ARG_TYPE_INFO(0, name, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_PageObject_addExistingMark, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, mark, Pdfium\\ContentMark, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PageObject_removeMark arginfo_class_Pdfium_PageObject_addExistingMark

#define arginfo_class_Pdfium_PageObject_clipPaths arginfo_class_Pdfium_Document_trailerEnds

#define arginfo_class_Pdfium_PageObject_transformClipPath arginfo_class_Pdfium_PageObject_setMatrix

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_TextObject_create, 0, 3, Pdfium\\TextObject, 0)
	ZEND_ARG_OBJ_INFO(0, document, Pdfium\\Document, 0)
	ZEND_ARG_OBJ_INFO(0, font, Pdfium\\Font, 0)
	ZEND_ARG_TYPE_INFO(0, fontSize, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_TextObject_rotatedBounds, 0, 0, Pdfium\\Quad, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_TextObject_text arginfo_class_Pdfium_ContentMark_name

#define arginfo_class_Pdfium_TextObject_fontSize arginfo_class_Pdfium_Page_width

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_TextObject_renderMode, 0, 0, Pdfium\\TextRenderMode, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_TextObject_renderedBitmap, 0, 0, Pdfium\\Bitmap, 1)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, scale, IS_DOUBLE, 0, "1.0")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_TextObject_font, 0, 0, Pdfium\\Font, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_TextObject_setText, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, text, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_TextObject_setCharcodes, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, charcodes, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_TextObject_setPositions, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, positions, IS_ARRAY, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_TextObject_setFontSize, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, fontSize, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_TextObject_setRenderMode, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, mode, Pdfium\\TextRenderMode, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Font_standard, 0, 2, Pdfium\\Font, 0)
	ZEND_ARG_OBJ_INFO(0, document, Pdfium\\Document, 0)
	ZEND_ARG_TYPE_INFO(0, name, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Font_load, 0, 3, Pdfium\\Font, 0)
	ZEND_ARG_OBJ_INFO(0, document, Pdfium\\Document, 0)
	ZEND_ARG_TYPE_INFO(0, data, IS_STRING, 0)
	ZEND_ARG_OBJ_INFO(0, type, Pdfium\\FontType, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, cid, _IS_BOOL, 0, "true")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Font_loadCidType2, 0, 4, Pdfium\\Font, 0)
	ZEND_ARG_OBJ_INFO(0, document, Pdfium\\Document, 0)
	ZEND_ARG_TYPE_INFO(0, data, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO(0, toUnicodeCMap, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO(0, cidToGidMap, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Font___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_Font_baseName arginfo_class_Pdfium_Document_language

#define arginfo_class_Pdfium_Font_familyName arginfo_class_Pdfium_Document_language

#define arginfo_class_Pdfium_Font_isEmbedded arginfo_class_Pdfium_Document_hasValidCrossReferenceTable

#define arginfo_class_Pdfium_Font_data arginfo_class_Pdfium_Document_language

#define arginfo_class_Pdfium_Font_flags arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_Font_weight arginfo_class_Pdfium_Document_version

#define arginfo_class_Pdfium_Font_italicAngle arginfo_class_Pdfium_Document_version

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Font_ascent, 0, 1, IS_DOUBLE, 1)
	ZEND_ARG_TYPE_INFO(0, fontSize, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Font_descent arginfo_class_Pdfium_Font_ascent

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Font_glyphWidth, 0, 2, IS_DOUBLE, 1)
	ZEND_ARG_TYPE_INFO(0, char, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO(0, fontSize, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Font_glyphPath, 0, 1, IS_ARRAY, 1)
	ZEND_ARG_TYPE_INFO(0, char, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_PathObject_create, 0, 2, Pdfium\\PathObject, 0)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_PathObject_fromRect, 0, 1, Pdfium\\PathObject, 0)
	ZEND_ARG_OBJ_INFO(0, rect, Pdfium\\Rect, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_PathObject_moveTo, 0, 2, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PathObject_lineTo arginfo_class_Pdfium_PathObject_moveTo

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_PathObject_bezierTo, 0, 6, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, x1, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y1, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, x2, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y2, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, x3, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y3, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PathObject_close arginfo_class_Pdfium_Annotation_removeInkStrokes

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_PathObject_setDrawMode, 0, 2, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, fillMode, Pdfium\\FillMode, 0)
	ZEND_ARG_TYPE_INFO(0, stroke, _IS_BOOL, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PathObject_segments arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_PathObject_fillMode, 0, 0, Pdfium\\FillMode, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PathObject_isStroked arginfo_class_Pdfium_Document_hasValidCrossReferenceTable

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_ImageObject_create, 0, 1, Pdfium\\ImageObject, 0)
	ZEND_ARG_OBJ_INFO(0, document, Pdfium\\Document, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_ImageObject_setBitmap, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, bitmap, Pdfium\\Bitmap, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_ImageObject_loadJpegString, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, bytes, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_ImageObject_loadJpegFile arginfo_class_Pdfium_Bitmap_savePng

#define arginfo_class_Pdfium_ImageObject_rotatedBounds arginfo_class_Pdfium_TextObject_rotatedBounds

#define arginfo_class_Pdfium_ImageObject_pixelWidth arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_ImageObject_pixelHeight arginfo_class_Pdfium_Document_pageCount

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_ImageObject_metadata, 0, 0, Pdfium\\ImageMetadata, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_ImageObject_rawData arginfo_class_Pdfium_Document_language

#define arginfo_class_Pdfium_ImageObject_decodedData arginfo_class_Pdfium_Document_language

#define arginfo_class_Pdfium_ImageObject_filters arginfo_class_Pdfium_Document_trailerEnds

#define arginfo_class_Pdfium_ImageObject_iccProfile arginfo_class_Pdfium_Document_language

#define arginfo_class_Pdfium_ImageObject_bitmap arginfo_class_Pdfium_PageObject_fillPattern

#define arginfo_class_Pdfium_ImageObject_renderedBitmap arginfo_class_Pdfium_PageObject_fillPattern

#define arginfo_class_Pdfium_FormXObject_objectCount arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_FormXObject_objects arginfo_class_Pdfium_Document_trailerEnds

#define arginfo_class_Pdfium_FormXObject_object arginfo_class_Pdfium_Page_object

#define arginfo_class_Pdfium_FormXObject_removeObject arginfo_class_Pdfium_Page_object

#define arginfo_class_Pdfium_PageXObject___construct arginfo_class_Pdfium_Document___construct

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_PageXObject_fromPage, 0, 3, Pdfium\\PageXObject, 0)
	ZEND_ARG_OBJ_INFO(0, document, Pdfium\\Document, 0)
	ZEND_ARG_OBJ_INFO(0, source, Pdfium\\Document, 0)
	ZEND_ARG_TYPE_INFO(0, index, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, removeSecurity, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_PageXObject_toFormObject, 0, 0, Pdfium\\FormXObject, 0)
ZEND_END_ARG_INFO()

ZEND_METHOD(Pdfium_Document, __construct);
ZEND_METHOD(Pdfium_Document, fromFile);
ZEND_METHOD(Pdfium_Document, create);
ZEND_METHOD(Pdfium_Document, fromString);
ZEND_METHOD(Pdfium_Document, pageCount);
ZEND_METHOD(Pdfium_Document, pageLabel);
ZEND_METHOD(Pdfium_Document, pageSize);
ZEND_METHOD(Pdfium_Document, pageMode);
ZEND_METHOD(Pdfium_Document, metadata);
ZEND_METHOD(Pdfium_Document, permissions);
ZEND_METHOD(Pdfium_Document, effectivePermissions);
ZEND_METHOD(Pdfium_Document, version);
ZEND_METHOD(Pdfium_Document, hasValidCrossReferenceTable);
ZEND_METHOD(Pdfium_Document, trailerEnds);
ZEND_METHOD(Pdfium_Document, isLinearized);
ZEND_METHOD(Pdfium_Document, isTagged);
ZEND_METHOD(Pdfium_Document, language);
ZEND_METHOD(Pdfium_Document, setLanguage);
ZEND_METHOD(Pdfium_Document, permanentId);
ZEND_METHOD(Pdfium_Document, changingId);
ZEND_METHOD(Pdfium_Document, bookmarks);
ZEND_METHOD(Pdfium_Document, findBookmark);
ZEND_METHOD(Pdfium_Document, javaScripts);
ZEND_METHOD(Pdfium_Document, attachmentCount);
ZEND_METHOD(Pdfium_Document, attachments);
ZEND_METHOD(Pdfium_Document, attachment);
ZEND_METHOD(Pdfium_Document, addAttachment);
ZEND_METHOD(Pdfium_Document, deleteAttachment);
ZEND_METHOD(Pdfium_Document, signatureCount);
ZEND_METHOD(Pdfium_Document, signatures);
ZEND_METHOD(Pdfium_Document, formType);
ZEND_METHOD(Pdfium_Document, xfaPackets);
ZEND_METHOD(Pdfium_Document, page);
ZEND_METHOD(Pdfium_Document, deletePage);
ZEND_METHOD(Pdfium_Document, addPage);
ZEND_METHOD(Pdfium_Document, insertPages);
ZEND_METHOD(Pdfium_Document, movePages);
ZEND_METHOD(Pdfium_Document, pages);
ZEND_METHOD(Pdfium_Document, extractPages);
ZEND_METHOD(Pdfium_Document, nUp);
ZEND_METHOD(Pdfium_Document, merge);
ZEND_METHOD(Pdfium_Document, fromImages);
ZEND_METHOD(Pdfium_Document, save);
ZEND_METHOD(Pdfium_Document, toString);
ZEND_METHOD(Pdfium_Metadata, __construct);
ZEND_METHOD(Pdfium_AttachmentMetadata, __construct);
ZEND_METHOD(Pdfium_Signature, __construct);
ZEND_METHOD(Pdfium_Permissions, __construct);
ZEND_METHOD(Pdfium_Size, __construct);
ZEND_METHOD(Pdfium_FormFieldOption, __construct);
ZEND_METHOD(Pdfium_FormFieldFlags, __construct);
ZEND_METHOD(Pdfium_XfaPacket, __construct);
ZEND_METHOD(Pdfium_Rect, __construct);
ZEND_METHOD(Pdfium_Color, __construct);
ZEND_METHOD(Pdfium_ColorScheme, __construct);
ZEND_METHOD(Pdfium_Matrix, __construct);
ZEND_METHOD(Pdfium_Matrix, identity);
ZEND_METHOD(Pdfium_Matrix, multiply);
ZEND_METHOD(Pdfium_Matrix, translate);
ZEND_METHOD(Pdfium_Matrix, scale);
ZEND_METHOD(Pdfium_Matrix, rotate);
ZEND_METHOD(Pdfium_Matrix, mirror);
ZEND_METHOD(Pdfium_Matrix, skew);
ZEND_METHOD(Pdfium_Matrix, apply);
ZEND_METHOD(Pdfium_Matrix, applyToRect);
ZEND_METHOD(Pdfium_Matrix, invert);
ZEND_METHOD(Pdfium_Char, __construct);
ZEND_METHOD(Pdfium_TextMatch, __construct);
ZEND_METHOD(Pdfium_WebLink, __construct);
ZEND_METHOD(Pdfium_Bookmark, __construct);
ZEND_METHOD(Pdfium_Link, __construct);
ZEND_METHOD(Pdfium_Quad, __construct);
ZEND_METHOD(Pdfium_Point, __construct);
ZEND_METHOD(Pdfium_Border, __construct);
ZEND_METHOD(Pdfium_Destination, __construct);
ZEND_METHOD(Pdfium_Action, __construct);
ZEND_METHOD(Pdfium_JavaScript, __construct);
ZEND_METHOD(Pdfium_ContentMark, __construct);
ZEND_METHOD(Pdfium_ContentMark, name);
ZEND_METHOD(Pdfium_ContentMark, params);
ZEND_METHOD(Pdfium_ContentMark, blobParam);
ZEND_METHOD(Pdfium_ContentMark, setParam);
ZEND_METHOD(Pdfium_ContentMark, setBlobParam);
ZEND_METHOD(Pdfium_ContentMark, removeParam);
ZEND_METHOD(Pdfium_Page, __construct);
ZEND_METHOD(Pdfium_Page, index);
ZEND_METHOD(Pdfium_Page, width);
ZEND_METHOD(Pdfium_Page, height);
ZEND_METHOD(Pdfium_Page, rotation);
ZEND_METHOD(Pdfium_Page, setRotation);
ZEND_METHOD(Pdfium_Page, mediaBox);
ZEND_METHOD(Pdfium_Page, setMediaBox);
ZEND_METHOD(Pdfium_Page, cropBox);
ZEND_METHOD(Pdfium_Page, setCropBox);
ZEND_METHOD(Pdfium_Page, bleedBox);
ZEND_METHOD(Pdfium_Page, setBleedBox);
ZEND_METHOD(Pdfium_Page, trimBox);
ZEND_METHOD(Pdfium_Page, setTrimBox);
ZEND_METHOD(Pdfium_Page, artBox);
ZEND_METHOD(Pdfium_Page, setArtBox);
ZEND_METHOD(Pdfium_Page, boundingBox);
ZEND_METHOD(Pdfium_Page, hasTransparency);
ZEND_METHOD(Pdfium_Page, text);
ZEND_METHOD(Pdfium_Page, render);
ZEND_METHOD(Pdfium_Page, renderWithMatrix);
ZEND_METHOD(Pdfium_Page, textPage);
ZEND_METHOD(Pdfium_Page, openAction);
ZEND_METHOD(Pdfium_Page, closeAction);
ZEND_METHOD(Pdfium_Page, links);
ZEND_METHOD(Pdfium_Page, linkAt);
ZEND_METHOD(Pdfium_Page, linkZOrderAt);
ZEND_METHOD(Pdfium_Page, linkAnnotationAt);
ZEND_METHOD(Pdfium_Page, annotationCount);
ZEND_METHOD(Pdfium_Page, annotations);
ZEND_METHOD(Pdfium_Page, annotation);
ZEND_METHOD(Pdfium_Page, objectCount);
ZEND_METHOD(Pdfium_Page, objects);
ZEND_METHOD(Pdfium_Page, object);
ZEND_METHOD(Pdfium_Page, removeObject);
ZEND_METHOD(Pdfium_Page, insertObject);
ZEND_METHOD(Pdfium_Page, addAnnotation);
ZEND_METHOD(Pdfium_Page, removeAnnotation);
ZEND_METHOD(Pdfium_Page, formFields);
ZEND_METHOD(Pdfium_Page, formFieldAt);
ZEND_METHOD(Pdfium_Page, flatten);
ZEND_METHOD(Pdfium_Page, clip);
ZEND_METHOD(Pdfium_Page, stamp);
ZEND_METHOD(Pdfium_Page, transform);
ZEND_METHOD(Pdfium_Annotation, __construct);
ZEND_METHOD(Pdfium_Annotation, index);
ZEND_METHOD(Pdfium_Annotation, type);
ZEND_METHOD(Pdfium_Annotation, rect);
ZEND_METHOD(Pdfium_Annotation, setRect);
ZEND_METHOD(Pdfium_Annotation, flags);
ZEND_METHOD(Pdfium_Annotation, setFlags);
ZEND_METHOD(Pdfium_Annotation, color);
ZEND_METHOD(Pdfium_Annotation, interiorColor);
ZEND_METHOD(Pdfium_Annotation, setColor);
ZEND_METHOD(Pdfium_Annotation, setInteriorColor);
ZEND_METHOD(Pdfium_Annotation, fontColor);
ZEND_METHOD(Pdfium_Annotation, setFontColor);
ZEND_METHOD(Pdfium_Annotation, border);
ZEND_METHOD(Pdfium_Annotation, setBorder);
ZEND_METHOD(Pdfium_Annotation, quadPoints);
ZEND_METHOD(Pdfium_Annotation, addQuadPoints);
ZEND_METHOD(Pdfium_Annotation, setQuadPoints);
ZEND_METHOD(Pdfium_Annotation, vertices);
ZEND_METHOD(Pdfium_Annotation, line);
ZEND_METHOD(Pdfium_Annotation, inkStrokes);
ZEND_METHOD(Pdfium_Annotation, addInkStroke);
ZEND_METHOD(Pdfium_Annotation, removeInkStrokes);
ZEND_METHOD(Pdfium_Annotation, hasKey);
ZEND_METHOD(Pdfium_Annotation, valueType);
ZEND_METHOD(Pdfium_Annotation, stringValue);
ZEND_METHOD(Pdfium_Annotation, numberValue);
ZEND_METHOD(Pdfium_Annotation, linkedAnnotation);
ZEND_METHOD(Pdfium_Annotation, setStringValue);
ZEND_METHOD(Pdfium_Annotation, appearance);
ZEND_METHOD(Pdfium_Annotation, setAppearance);
ZEND_METHOD(Pdfium_Annotation, clearAppearance);
ZEND_METHOD(Pdfium_Annotation, supportsObjects);
ZEND_METHOD(Pdfium_Annotation, objectCount);
ZEND_METHOD(Pdfium_Annotation, objects);
ZEND_METHOD(Pdfium_Annotation, object);
ZEND_METHOD(Pdfium_Annotation, appendObject);
ZEND_METHOD(Pdfium_Annotation, updateObject);
ZEND_METHOD(Pdfium_Annotation, removeObject);
ZEND_METHOD(Pdfium_Annotation, link);
ZEND_METHOD(Pdfium_Annotation, setUri);
ZEND_METHOD(Pdfium_Annotation, attachment);
ZEND_METHOD(Pdfium_Annotation, setAttachment);
ZEND_METHOD(Pdfium_Annotation, remove);
ZEND_METHOD(Pdfium_Attachment, __construct);
ZEND_METHOD(Pdfium_Attachment, index);
ZEND_METHOD(Pdfium_Attachment, name);
ZEND_METHOD(Pdfium_Attachment, contents);
ZEND_METHOD(Pdfium_Attachment, metadata);
ZEND_METHOD(Pdfium_Attachment, setContents);
ZEND_METHOD(Pdfium_Attachment, setDescription);
ZEND_METHOD(Pdfium_Attachment, hasKey);
ZEND_METHOD(Pdfium_Attachment, valueType);
ZEND_METHOD(Pdfium_Attachment, stringValue);
ZEND_METHOD(Pdfium_Attachment, setStringValue);
ZEND_METHOD(Pdfium_FormField, __construct);
ZEND_METHOD(Pdfium_FormField, name);
ZEND_METHOD(Pdfium_FormField, alternateName);
ZEND_METHOD(Pdfium_FormField, type);
ZEND_METHOD(Pdfium_FormField, value);
ZEND_METHOD(Pdfium_FormField, exportValue);
ZEND_METHOD(Pdfium_FormField, isChecked);
ZEND_METHOD(Pdfium_FormField, rect);
ZEND_METHOD(Pdfium_FormField, controlIndex);
ZEND_METHOD(Pdfium_FormField, controlCount);
ZEND_METHOD(Pdfium_FormField, options);
ZEND_METHOD(Pdfium_FormField, flags);
ZEND_METHOD(Pdfium_FormField, setFlags);
ZEND_METHOD(Pdfium_FormField, fontSize);
ZEND_METHOD(Pdfium_FormField, fontColor);
ZEND_METHOD(Pdfium_FormField, script);
ZEND_METHOD(Pdfium_FormField, setValue);
ZEND_METHOD(Pdfium_FormField, setChecked);
ZEND_METHOD(Pdfium_FormField, select);
ZEND_METHOD(Pdfium_TextPage, __construct);
ZEND_METHOD(Pdfium_TextPage, text);
ZEND_METHOD(Pdfium_TextPage, charCount);
ZEND_METHOD(Pdfium_TextPage, chars);
ZEND_METHOD(Pdfium_TextPage, charIndexAt);
ZEND_METHOD(Pdfium_TextPage, textObject);
ZEND_METHOD(Pdfium_TextPage, textIn);
ZEND_METHOD(Pdfium_TextPage, textInEach);
ZEND_METHOD(Pdfium_TextPage, search);
ZEND_METHOD(Pdfium_TextPage, webLinks);
ZEND_METHOD(Pdfium_PageIterator, __construct);
ZEND_METHOD(Pdfium_PageIterator, current);
ZEND_METHOD(Pdfium_PageIterator, key);
ZEND_METHOD(Pdfium_PageIterator, next);
ZEND_METHOD(Pdfium_PageIterator, rewind);
ZEND_METHOD(Pdfium_PageIterator, valid);
ZEND_METHOD(Pdfium_Bitmap, __construct);
ZEND_METHOD(Pdfium_Bitmap, create);
ZEND_METHOD(Pdfium_Bitmap, fromPixels);
ZEND_METHOD(Pdfium_Bitmap, fromPngString);
ZEND_METHOD(Pdfium_Bitmap, fromPngFile);
ZEND_METHOD(Pdfium_Bitmap, fromJpegString);
ZEND_METHOD(Pdfium_Bitmap, fromJpegFile);
ZEND_METHOD(Pdfium_Bitmap, width);
ZEND_METHOD(Pdfium_Bitmap, height);
ZEND_METHOD(Pdfium_Bitmap, format);
ZEND_METHOD(Pdfium_Bitmap, stride);
ZEND_METHOD(Pdfium_Bitmap, pixels);
ZEND_METHOD(Pdfium_Bitmap, fillRect);
ZEND_METHOD(Pdfium_Bitmap, toPage);
ZEND_METHOD(Pdfium_Bitmap, toPixel);
ZEND_METHOD(Pdfium_Bitmap, toPng);
ZEND_METHOD(Pdfium_Bitmap, toJpeg);
ZEND_METHOD(Pdfium_Bitmap, savePng);
ZEND_METHOD(Pdfium_Bitmap, saveJpeg);
ZEND_METHOD(Pdfium_PathSegment, __construct);
ZEND_METHOD(Pdfium_ImageMetadata, __construct);
ZEND_METHOD(Pdfium_PageObject, __construct);
ZEND_METHOD(Pdfium_PageObject, bounds);
ZEND_METHOD(Pdfium_PageObject, matrix);
ZEND_METHOD(Pdfium_PageObject, setMatrix);
ZEND_METHOD(Pdfium_PageObject, transform);
ZEND_METHOD(Pdfium_PageObject, fillColor);
ZEND_METHOD(Pdfium_PageObject, setFillColor);
ZEND_METHOD(Pdfium_PageObject, strokeColor);
ZEND_METHOD(Pdfium_PageObject, setStrokeColor);
ZEND_METHOD(Pdfium_PageObject, fillPattern);
ZEND_METHOD(Pdfium_PageObject, strokePattern);
ZEND_METHOD(Pdfium_PageObject, strokeWidth);
ZEND_METHOD(Pdfium_PageObject, setStrokeWidth);
ZEND_METHOD(Pdfium_PageObject, lineJoin);
ZEND_METHOD(Pdfium_PageObject, setLineJoin);
ZEND_METHOD(Pdfium_PageObject, lineCap);
ZEND_METHOD(Pdfium_PageObject, setLineCap);
ZEND_METHOD(Pdfium_PageObject, dashPhase);
ZEND_METHOD(Pdfium_PageObject, dashArray);
ZEND_METHOD(Pdfium_PageObject, setDashPattern);
ZEND_METHOD(Pdfium_PageObject, setDashPhase);
ZEND_METHOD(Pdfium_PageObject, hasTransparency);
ZEND_METHOD(Pdfium_PageObject, setBlendMode);
ZEND_METHOD(Pdfium_PageObject, isActive);
ZEND_METHOD(Pdfium_PageObject, setActive);
ZEND_METHOD(Pdfium_PageObject, isDetached);
ZEND_METHOD(Pdfium_PageObject, remove);
ZEND_METHOD(Pdfium_PageObject, marks);
ZEND_METHOD(Pdfium_PageObject, markedContentId);
ZEND_METHOD(Pdfium_PageObject, addMark);
ZEND_METHOD(Pdfium_PageObject, addExistingMark);
ZEND_METHOD(Pdfium_PageObject, removeMark);
ZEND_METHOD(Pdfium_PageObject, clipPaths);
ZEND_METHOD(Pdfium_PageObject, transformClipPath);
ZEND_METHOD(Pdfium_TextObject, create);
ZEND_METHOD(Pdfium_TextObject, rotatedBounds);
ZEND_METHOD(Pdfium_TextObject, text);
ZEND_METHOD(Pdfium_TextObject, fontSize);
ZEND_METHOD(Pdfium_TextObject, renderMode);
ZEND_METHOD(Pdfium_TextObject, renderedBitmap);
ZEND_METHOD(Pdfium_TextObject, font);
ZEND_METHOD(Pdfium_TextObject, setText);
ZEND_METHOD(Pdfium_TextObject, setCharcodes);
ZEND_METHOD(Pdfium_TextObject, setPositions);
ZEND_METHOD(Pdfium_TextObject, setFontSize);
ZEND_METHOD(Pdfium_TextObject, setRenderMode);
ZEND_METHOD(Pdfium_Font, standard);
ZEND_METHOD(Pdfium_Font, load);
ZEND_METHOD(Pdfium_Font, loadCidType2);
ZEND_METHOD(Pdfium_Font, __construct);
ZEND_METHOD(Pdfium_Font, baseName);
ZEND_METHOD(Pdfium_Font, familyName);
ZEND_METHOD(Pdfium_Font, isEmbedded);
ZEND_METHOD(Pdfium_Font, data);
ZEND_METHOD(Pdfium_Font, flags);
ZEND_METHOD(Pdfium_Font, weight);
ZEND_METHOD(Pdfium_Font, italicAngle);
ZEND_METHOD(Pdfium_Font, ascent);
ZEND_METHOD(Pdfium_Font, descent);
ZEND_METHOD(Pdfium_Font, glyphWidth);
ZEND_METHOD(Pdfium_Font, glyphPath);
ZEND_METHOD(Pdfium_PathObject, create);
ZEND_METHOD(Pdfium_PathObject, fromRect);
ZEND_METHOD(Pdfium_PathObject, moveTo);
ZEND_METHOD(Pdfium_PathObject, lineTo);
ZEND_METHOD(Pdfium_PathObject, bezierTo);
ZEND_METHOD(Pdfium_PathObject, close);
ZEND_METHOD(Pdfium_PathObject, setDrawMode);
ZEND_METHOD(Pdfium_PathObject, segments);
ZEND_METHOD(Pdfium_PathObject, fillMode);
ZEND_METHOD(Pdfium_PathObject, isStroked);
ZEND_METHOD(Pdfium_ImageObject, create);
ZEND_METHOD(Pdfium_ImageObject, setBitmap);
ZEND_METHOD(Pdfium_ImageObject, loadJpegString);
ZEND_METHOD(Pdfium_ImageObject, loadJpegFile);
ZEND_METHOD(Pdfium_ImageObject, pixelWidth);
ZEND_METHOD(Pdfium_ImageObject, pixelHeight);
ZEND_METHOD(Pdfium_ImageObject, metadata);
ZEND_METHOD(Pdfium_ImageObject, rawData);
ZEND_METHOD(Pdfium_ImageObject, decodedData);
ZEND_METHOD(Pdfium_ImageObject, filters);
ZEND_METHOD(Pdfium_ImageObject, iccProfile);
ZEND_METHOD(Pdfium_ImageObject, bitmap);
ZEND_METHOD(Pdfium_ImageObject, renderedBitmap);
ZEND_METHOD(Pdfium_FormXObject, objectCount);
ZEND_METHOD(Pdfium_FormXObject, objects);
ZEND_METHOD(Pdfium_FormXObject, object);
ZEND_METHOD(Pdfium_FormXObject, removeObject);
ZEND_METHOD(Pdfium_PageXObject, __construct);
ZEND_METHOD(Pdfium_PageXObject, fromPage);
ZEND_METHOD(Pdfium_PageXObject, toFormObject);

static const zend_function_entry class_Pdfium_Document_methods[] = {
	ZEND_ME(Pdfium_Document, __construct, arginfo_class_Pdfium_Document___construct, ZEND_ACC_PRIVATE)
	ZEND_ME(Pdfium_Document, fromFile, arginfo_class_Pdfium_Document_fromFile, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Document, create, arginfo_class_Pdfium_Document_create, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Document, fromString, arginfo_class_Pdfium_Document_fromString, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Document, pageCount, arginfo_class_Pdfium_Document_pageCount, ZEND_ACC_PUBLIC)
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("count", zim_Pdfium_Document_pageCount, arginfo_class_Pdfium_Document_count, ZEND_ACC_PUBLIC, NULL, NULL)
#else
	ZEND_RAW_FENTRY("count", zim_Pdfium_Document_pageCount, arginfo_class_Pdfium_Document_count, ZEND_ACC_PUBLIC)
#endif
	ZEND_ME(Pdfium_Document, pageLabel, arginfo_class_Pdfium_Document_pageLabel, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, pageSize, arginfo_class_Pdfium_Document_pageSize, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, pageMode, arginfo_class_Pdfium_Document_pageMode, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, metadata, arginfo_class_Pdfium_Document_metadata, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, permissions, arginfo_class_Pdfium_Document_permissions, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, effectivePermissions, arginfo_class_Pdfium_Document_effectivePermissions, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, version, arginfo_class_Pdfium_Document_version, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, hasValidCrossReferenceTable, arginfo_class_Pdfium_Document_hasValidCrossReferenceTable, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, trailerEnds, arginfo_class_Pdfium_Document_trailerEnds, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, isLinearized, arginfo_class_Pdfium_Document_isLinearized, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, isTagged, arginfo_class_Pdfium_Document_isTagged, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, language, arginfo_class_Pdfium_Document_language, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, setLanguage, arginfo_class_Pdfium_Document_setLanguage, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, permanentId, arginfo_class_Pdfium_Document_permanentId, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, changingId, arginfo_class_Pdfium_Document_changingId, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, bookmarks, arginfo_class_Pdfium_Document_bookmarks, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, findBookmark, arginfo_class_Pdfium_Document_findBookmark, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, javaScripts, arginfo_class_Pdfium_Document_javaScripts, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, attachmentCount, arginfo_class_Pdfium_Document_attachmentCount, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, attachments, arginfo_class_Pdfium_Document_attachments, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, attachment, arginfo_class_Pdfium_Document_attachment, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, addAttachment, arginfo_class_Pdfium_Document_addAttachment, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, deleteAttachment, arginfo_class_Pdfium_Document_deleteAttachment, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, signatureCount, arginfo_class_Pdfium_Document_signatureCount, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, signatures, arginfo_class_Pdfium_Document_signatures, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, formType, arginfo_class_Pdfium_Document_formType, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, xfaPackets, arginfo_class_Pdfium_Document_xfaPackets, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, page, arginfo_class_Pdfium_Document_page, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, deletePage, arginfo_class_Pdfium_Document_deletePage, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, addPage, arginfo_class_Pdfium_Document_addPage, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, insertPages, arginfo_class_Pdfium_Document_insertPages, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, movePages, arginfo_class_Pdfium_Document_movePages, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, pages, arginfo_class_Pdfium_Document_pages, ZEND_ACC_PUBLIC)
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("getIterator", zim_Pdfium_Document_pages, arginfo_class_Pdfium_Document_getIterator, ZEND_ACC_PUBLIC, NULL, NULL)
#else
	ZEND_RAW_FENTRY("getIterator", zim_Pdfium_Document_pages, arginfo_class_Pdfium_Document_getIterator, ZEND_ACC_PUBLIC)
#endif
	ZEND_ME(Pdfium_Document, extractPages, arginfo_class_Pdfium_Document_extractPages, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, nUp, arginfo_class_Pdfium_Document_nUp, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, merge, arginfo_class_Pdfium_Document_merge, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Document, fromImages, arginfo_class_Pdfium_Document_fromImages, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Document, save, arginfo_class_Pdfium_Document_save, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, toString, arginfo_class_Pdfium_Document_toString, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Metadata_methods[] = {
	ZEND_ME(Pdfium_Metadata, __construct, arginfo_class_Pdfium_Metadata___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_AttachmentMetadata_methods[] = {
	ZEND_ME(Pdfium_AttachmentMetadata, __construct, arginfo_class_Pdfium_AttachmentMetadata___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Signature_methods[] = {
	ZEND_ME(Pdfium_Signature, __construct, arginfo_class_Pdfium_Signature___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Permissions_methods[] = {
	ZEND_ME(Pdfium_Permissions, __construct, arginfo_class_Pdfium_Permissions___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Size_methods[] = {
	ZEND_ME(Pdfium_Size, __construct, arginfo_class_Pdfium_Size___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_FormFieldOption_methods[] = {
	ZEND_ME(Pdfium_FormFieldOption, __construct, arginfo_class_Pdfium_FormFieldOption___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_FormFieldFlags_methods[] = {
	ZEND_ME(Pdfium_FormFieldFlags, __construct, arginfo_class_Pdfium_FormFieldFlags___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_XfaPacket_methods[] = {
	ZEND_ME(Pdfium_XfaPacket, __construct, arginfo_class_Pdfium_XfaPacket___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Rect_methods[] = {
	ZEND_ME(Pdfium_Rect, __construct, arginfo_class_Pdfium_Rect___construct, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Color_methods[] = {
	ZEND_ME(Pdfium_Color, __construct, arginfo_class_Pdfium_Color___construct, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_ColorScheme_methods[] = {
	ZEND_ME(Pdfium_ColorScheme, __construct, arginfo_class_Pdfium_ColorScheme___construct, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Matrix_methods[] = {
	ZEND_ME(Pdfium_Matrix, __construct, arginfo_class_Pdfium_Matrix___construct, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Matrix, identity, arginfo_class_Pdfium_Matrix_identity, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Matrix, multiply, arginfo_class_Pdfium_Matrix_multiply, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Matrix, translate, arginfo_class_Pdfium_Matrix_translate, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Matrix, scale, arginfo_class_Pdfium_Matrix_scale, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Matrix, rotate, arginfo_class_Pdfium_Matrix_rotate, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Matrix, mirror, arginfo_class_Pdfium_Matrix_mirror, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Matrix, skew, arginfo_class_Pdfium_Matrix_skew, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Matrix, apply, arginfo_class_Pdfium_Matrix_apply, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Matrix, applyToRect, arginfo_class_Pdfium_Matrix_applyToRect, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Matrix, invert, arginfo_class_Pdfium_Matrix_invert, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Char_methods[] = {
	ZEND_ME(Pdfium_Char, __construct, arginfo_class_Pdfium_Char___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_TextMatch_methods[] = {
	ZEND_ME(Pdfium_TextMatch, __construct, arginfo_class_Pdfium_TextMatch___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_WebLink_methods[] = {
	ZEND_ME(Pdfium_WebLink, __construct, arginfo_class_Pdfium_WebLink___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Bookmark_methods[] = {
	ZEND_ME(Pdfium_Bookmark, __construct, arginfo_class_Pdfium_Bookmark___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Link_methods[] = {
	ZEND_ME(Pdfium_Link, __construct, arginfo_class_Pdfium_Link___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Quad_methods[] = {
	ZEND_ME(Pdfium_Quad, __construct, arginfo_class_Pdfium_Quad___construct, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Point_methods[] = {
	ZEND_ME(Pdfium_Point, __construct, arginfo_class_Pdfium_Point___construct, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Border_methods[] = {
	ZEND_ME(Pdfium_Border, __construct, arginfo_class_Pdfium_Border___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Destination_methods[] = {
	ZEND_ME(Pdfium_Destination, __construct, arginfo_class_Pdfium_Destination___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Action_methods[] = {
	ZEND_ME(Pdfium_Action, __construct, arginfo_class_Pdfium_Action___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_JavaScript_methods[] = {
	ZEND_ME(Pdfium_JavaScript, __construct, arginfo_class_Pdfium_JavaScript___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_ContentMark_methods[] = {
	ZEND_ME(Pdfium_ContentMark, __construct, arginfo_class_Pdfium_ContentMark___construct, ZEND_ACC_PRIVATE)
	ZEND_ME(Pdfium_ContentMark, name, arginfo_class_Pdfium_ContentMark_name, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ContentMark, params, arginfo_class_Pdfium_ContentMark_params, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ContentMark, blobParam, arginfo_class_Pdfium_ContentMark_blobParam, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ContentMark, setParam, arginfo_class_Pdfium_ContentMark_setParam, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ContentMark, setBlobParam, arginfo_class_Pdfium_ContentMark_setBlobParam, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ContentMark, removeParam, arginfo_class_Pdfium_ContentMark_removeParam, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Page_methods[] = {
	ZEND_ME(Pdfium_Page, __construct, arginfo_class_Pdfium_Page___construct, ZEND_ACC_PRIVATE)
	ZEND_ME(Pdfium_Page, index, arginfo_class_Pdfium_Page_index, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, width, arginfo_class_Pdfium_Page_width, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, height, arginfo_class_Pdfium_Page_height, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, rotation, arginfo_class_Pdfium_Page_rotation, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, setRotation, arginfo_class_Pdfium_Page_setRotation, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, mediaBox, arginfo_class_Pdfium_Page_mediaBox, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, setMediaBox, arginfo_class_Pdfium_Page_setMediaBox, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, cropBox, arginfo_class_Pdfium_Page_cropBox, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, setCropBox, arginfo_class_Pdfium_Page_setCropBox, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, bleedBox, arginfo_class_Pdfium_Page_bleedBox, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, setBleedBox, arginfo_class_Pdfium_Page_setBleedBox, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, trimBox, arginfo_class_Pdfium_Page_trimBox, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, setTrimBox, arginfo_class_Pdfium_Page_setTrimBox, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, artBox, arginfo_class_Pdfium_Page_artBox, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, setArtBox, arginfo_class_Pdfium_Page_setArtBox, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, boundingBox, arginfo_class_Pdfium_Page_boundingBox, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, hasTransparency, arginfo_class_Pdfium_Page_hasTransparency, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, text, arginfo_class_Pdfium_Page_text, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, render, arginfo_class_Pdfium_Page_render, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, renderWithMatrix, arginfo_class_Pdfium_Page_renderWithMatrix, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, textPage, arginfo_class_Pdfium_Page_textPage, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, openAction, arginfo_class_Pdfium_Page_openAction, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, closeAction, arginfo_class_Pdfium_Page_closeAction, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, links, arginfo_class_Pdfium_Page_links, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, linkAt, arginfo_class_Pdfium_Page_linkAt, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, linkZOrderAt, arginfo_class_Pdfium_Page_linkZOrderAt, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, linkAnnotationAt, arginfo_class_Pdfium_Page_linkAnnotationAt, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, annotationCount, arginfo_class_Pdfium_Page_annotationCount, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, annotations, arginfo_class_Pdfium_Page_annotations, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, annotation, arginfo_class_Pdfium_Page_annotation, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, objectCount, arginfo_class_Pdfium_Page_objectCount, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, objects, arginfo_class_Pdfium_Page_objects, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, object, arginfo_class_Pdfium_Page_object, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, removeObject, arginfo_class_Pdfium_Page_removeObject, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, insertObject, arginfo_class_Pdfium_Page_insertObject, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, addAnnotation, arginfo_class_Pdfium_Page_addAnnotation, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, removeAnnotation, arginfo_class_Pdfium_Page_removeAnnotation, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, formFields, arginfo_class_Pdfium_Page_formFields, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, formFieldAt, arginfo_class_Pdfium_Page_formFieldAt, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, flatten, arginfo_class_Pdfium_Page_flatten, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, clip, arginfo_class_Pdfium_Page_clip, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, stamp, arginfo_class_Pdfium_Page_stamp, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, transform, arginfo_class_Pdfium_Page_transform, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Annotation_methods[] = {
	ZEND_ME(Pdfium_Annotation, __construct, arginfo_class_Pdfium_Annotation___construct, ZEND_ACC_PRIVATE)
	ZEND_ME(Pdfium_Annotation, index, arginfo_class_Pdfium_Annotation_index, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, type, arginfo_class_Pdfium_Annotation_type, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, rect, arginfo_class_Pdfium_Annotation_rect, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, setRect, arginfo_class_Pdfium_Annotation_setRect, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, flags, arginfo_class_Pdfium_Annotation_flags, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, setFlags, arginfo_class_Pdfium_Annotation_setFlags, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, color, arginfo_class_Pdfium_Annotation_color, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, interiorColor, arginfo_class_Pdfium_Annotation_interiorColor, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, setColor, arginfo_class_Pdfium_Annotation_setColor, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, setInteriorColor, arginfo_class_Pdfium_Annotation_setInteriorColor, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, fontColor, arginfo_class_Pdfium_Annotation_fontColor, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, setFontColor, arginfo_class_Pdfium_Annotation_setFontColor, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, border, arginfo_class_Pdfium_Annotation_border, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, setBorder, arginfo_class_Pdfium_Annotation_setBorder, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, quadPoints, arginfo_class_Pdfium_Annotation_quadPoints, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, addQuadPoints, arginfo_class_Pdfium_Annotation_addQuadPoints, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, setQuadPoints, arginfo_class_Pdfium_Annotation_setQuadPoints, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, vertices, arginfo_class_Pdfium_Annotation_vertices, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, line, arginfo_class_Pdfium_Annotation_line, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, inkStrokes, arginfo_class_Pdfium_Annotation_inkStrokes, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, addInkStroke, arginfo_class_Pdfium_Annotation_addInkStroke, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, removeInkStrokes, arginfo_class_Pdfium_Annotation_removeInkStrokes, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, hasKey, arginfo_class_Pdfium_Annotation_hasKey, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, valueType, arginfo_class_Pdfium_Annotation_valueType, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, stringValue, arginfo_class_Pdfium_Annotation_stringValue, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, numberValue, arginfo_class_Pdfium_Annotation_numberValue, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, linkedAnnotation, arginfo_class_Pdfium_Annotation_linkedAnnotation, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, setStringValue, arginfo_class_Pdfium_Annotation_setStringValue, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, appearance, arginfo_class_Pdfium_Annotation_appearance, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, setAppearance, arginfo_class_Pdfium_Annotation_setAppearance, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, clearAppearance, arginfo_class_Pdfium_Annotation_clearAppearance, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, supportsObjects, arginfo_class_Pdfium_Annotation_supportsObjects, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, objectCount, arginfo_class_Pdfium_Annotation_objectCount, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, objects, arginfo_class_Pdfium_Annotation_objects, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, object, arginfo_class_Pdfium_Annotation_object, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, appendObject, arginfo_class_Pdfium_Annotation_appendObject, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, updateObject, arginfo_class_Pdfium_Annotation_updateObject, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, removeObject, arginfo_class_Pdfium_Annotation_removeObject, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, link, arginfo_class_Pdfium_Annotation_link, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, setUri, arginfo_class_Pdfium_Annotation_setUri, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, attachment, arginfo_class_Pdfium_Annotation_attachment, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, setAttachment, arginfo_class_Pdfium_Annotation_setAttachment, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, remove, arginfo_class_Pdfium_Annotation_remove, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Attachment_methods[] = {
	ZEND_ME(Pdfium_Attachment, __construct, arginfo_class_Pdfium_Attachment___construct, ZEND_ACC_PRIVATE)
	ZEND_ME(Pdfium_Attachment, index, arginfo_class_Pdfium_Attachment_index, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Attachment, name, arginfo_class_Pdfium_Attachment_name, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Attachment, contents, arginfo_class_Pdfium_Attachment_contents, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Attachment, metadata, arginfo_class_Pdfium_Attachment_metadata, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Attachment, setContents, arginfo_class_Pdfium_Attachment_setContents, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Attachment, setDescription, arginfo_class_Pdfium_Attachment_setDescription, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Attachment, hasKey, arginfo_class_Pdfium_Attachment_hasKey, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Attachment, valueType, arginfo_class_Pdfium_Attachment_valueType, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Attachment, stringValue, arginfo_class_Pdfium_Attachment_stringValue, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Attachment, setStringValue, arginfo_class_Pdfium_Attachment_setStringValue, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_FormField_methods[] = {
	ZEND_ME(Pdfium_FormField, __construct, arginfo_class_Pdfium_FormField___construct, ZEND_ACC_PRIVATE)
	ZEND_ME(Pdfium_FormField, name, arginfo_class_Pdfium_FormField_name, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, alternateName, arginfo_class_Pdfium_FormField_alternateName, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, type, arginfo_class_Pdfium_FormField_type, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, value, arginfo_class_Pdfium_FormField_value, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, exportValue, arginfo_class_Pdfium_FormField_exportValue, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, isChecked, arginfo_class_Pdfium_FormField_isChecked, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, rect, arginfo_class_Pdfium_FormField_rect, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, controlIndex, arginfo_class_Pdfium_FormField_controlIndex, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, controlCount, arginfo_class_Pdfium_FormField_controlCount, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, options, arginfo_class_Pdfium_FormField_options, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, flags, arginfo_class_Pdfium_FormField_flags, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, setFlags, arginfo_class_Pdfium_FormField_setFlags, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, fontSize, arginfo_class_Pdfium_FormField_fontSize, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, fontColor, arginfo_class_Pdfium_FormField_fontColor, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, script, arginfo_class_Pdfium_FormField_script, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, setValue, arginfo_class_Pdfium_FormField_setValue, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, setChecked, arginfo_class_Pdfium_FormField_setChecked, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormField, select, arginfo_class_Pdfium_FormField_select, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_TextPage_methods[] = {
	ZEND_ME(Pdfium_TextPage, __construct, arginfo_class_Pdfium_TextPage___construct, ZEND_ACC_PRIVATE)
	ZEND_ME(Pdfium_TextPage, text, arginfo_class_Pdfium_TextPage_text, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, charCount, arginfo_class_Pdfium_TextPage_charCount, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, chars, arginfo_class_Pdfium_TextPage_chars, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, charIndexAt, arginfo_class_Pdfium_TextPage_charIndexAt, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, textObject, arginfo_class_Pdfium_TextPage_textObject, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, textIn, arginfo_class_Pdfium_TextPage_textIn, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, textInEach, arginfo_class_Pdfium_TextPage_textInEach, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, search, arginfo_class_Pdfium_TextPage_search, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, webLinks, arginfo_class_Pdfium_TextPage_webLinks, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_PageIterator_methods[] = {
	ZEND_ME(Pdfium_PageIterator, __construct, arginfo_class_Pdfium_PageIterator___construct, ZEND_ACC_PRIVATE)
	ZEND_ME(Pdfium_PageIterator, current, arginfo_class_Pdfium_PageIterator_current, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageIterator, key, arginfo_class_Pdfium_PageIterator_key, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageIterator, next, arginfo_class_Pdfium_PageIterator_next, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageIterator, rewind, arginfo_class_Pdfium_PageIterator_rewind, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageIterator, valid, arginfo_class_Pdfium_PageIterator_valid, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Bitmap_methods[] = {
	ZEND_ME(Pdfium_Bitmap, __construct, arginfo_class_Pdfium_Bitmap___construct, ZEND_ACC_PRIVATE)
	ZEND_ME(Pdfium_Bitmap, create, arginfo_class_Pdfium_Bitmap_create, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Bitmap, fromPixels, arginfo_class_Pdfium_Bitmap_fromPixels, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Bitmap, fromPngString, arginfo_class_Pdfium_Bitmap_fromPngString, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Bitmap, fromPngFile, arginfo_class_Pdfium_Bitmap_fromPngFile, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Bitmap, fromJpegString, arginfo_class_Pdfium_Bitmap_fromJpegString, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Bitmap, fromJpegFile, arginfo_class_Pdfium_Bitmap_fromJpegFile, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Bitmap, width, arginfo_class_Pdfium_Bitmap_width, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, height, arginfo_class_Pdfium_Bitmap_height, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, format, arginfo_class_Pdfium_Bitmap_format, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, stride, arginfo_class_Pdfium_Bitmap_stride, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, pixels, arginfo_class_Pdfium_Bitmap_pixels, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, fillRect, arginfo_class_Pdfium_Bitmap_fillRect, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, toPage, arginfo_class_Pdfium_Bitmap_toPage, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, toPixel, arginfo_class_Pdfium_Bitmap_toPixel, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, toPng, arginfo_class_Pdfium_Bitmap_toPng, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, toJpeg, arginfo_class_Pdfium_Bitmap_toJpeg, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, savePng, arginfo_class_Pdfium_Bitmap_savePng, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, saveJpeg, arginfo_class_Pdfium_Bitmap_saveJpeg, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_PathSegment_methods[] = {
	ZEND_ME(Pdfium_PathSegment, __construct, arginfo_class_Pdfium_PathSegment___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_ImageMetadata_methods[] = {
	ZEND_ME(Pdfium_ImageMetadata, __construct, arginfo_class_Pdfium_ImageMetadata___construct, ZEND_ACC_PRIVATE)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_PageObject_methods[] = {
	ZEND_ME(Pdfium_PageObject, __construct, arginfo_class_Pdfium_PageObject___construct, ZEND_ACC_PRIVATE|ZEND_ACC_FINAL)
	ZEND_ME(Pdfium_PageObject, bounds, arginfo_class_Pdfium_PageObject_bounds, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, matrix, arginfo_class_Pdfium_PageObject_matrix, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, setMatrix, arginfo_class_Pdfium_PageObject_setMatrix, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, transform, arginfo_class_Pdfium_PageObject_transform, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, fillColor, arginfo_class_Pdfium_PageObject_fillColor, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, setFillColor, arginfo_class_Pdfium_PageObject_setFillColor, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, strokeColor, arginfo_class_Pdfium_PageObject_strokeColor, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, setStrokeColor, arginfo_class_Pdfium_PageObject_setStrokeColor, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, fillPattern, arginfo_class_Pdfium_PageObject_fillPattern, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, strokePattern, arginfo_class_Pdfium_PageObject_strokePattern, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, strokeWidth, arginfo_class_Pdfium_PageObject_strokeWidth, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, setStrokeWidth, arginfo_class_Pdfium_PageObject_setStrokeWidth, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, lineJoin, arginfo_class_Pdfium_PageObject_lineJoin, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, setLineJoin, arginfo_class_Pdfium_PageObject_setLineJoin, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, lineCap, arginfo_class_Pdfium_PageObject_lineCap, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, setLineCap, arginfo_class_Pdfium_PageObject_setLineCap, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, dashPhase, arginfo_class_Pdfium_PageObject_dashPhase, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, dashArray, arginfo_class_Pdfium_PageObject_dashArray, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, setDashPattern, arginfo_class_Pdfium_PageObject_setDashPattern, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, setDashPhase, arginfo_class_Pdfium_PageObject_setDashPhase, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, hasTransparency, arginfo_class_Pdfium_PageObject_hasTransparency, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, setBlendMode, arginfo_class_Pdfium_PageObject_setBlendMode, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, isActive, arginfo_class_Pdfium_PageObject_isActive, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, setActive, arginfo_class_Pdfium_PageObject_setActive, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, isDetached, arginfo_class_Pdfium_PageObject_isDetached, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, remove, arginfo_class_Pdfium_PageObject_remove, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, marks, arginfo_class_Pdfium_PageObject_marks, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, markedContentId, arginfo_class_Pdfium_PageObject_markedContentId, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, addMark, arginfo_class_Pdfium_PageObject_addMark, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, addExistingMark, arginfo_class_Pdfium_PageObject_addExistingMark, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, removeMark, arginfo_class_Pdfium_PageObject_removeMark, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, clipPaths, arginfo_class_Pdfium_PageObject_clipPaths, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageObject, transformClipPath, arginfo_class_Pdfium_PageObject_transformClipPath, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_TextObject_methods[] = {
	ZEND_ME(Pdfium_TextObject, create, arginfo_class_Pdfium_TextObject_create, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_TextObject, rotatedBounds, arginfo_class_Pdfium_TextObject_rotatedBounds, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextObject, text, arginfo_class_Pdfium_TextObject_text, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextObject, fontSize, arginfo_class_Pdfium_TextObject_fontSize, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextObject, renderMode, arginfo_class_Pdfium_TextObject_renderMode, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextObject, renderedBitmap, arginfo_class_Pdfium_TextObject_renderedBitmap, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextObject, font, arginfo_class_Pdfium_TextObject_font, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextObject, setText, arginfo_class_Pdfium_TextObject_setText, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextObject, setCharcodes, arginfo_class_Pdfium_TextObject_setCharcodes, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextObject, setPositions, arginfo_class_Pdfium_TextObject_setPositions, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextObject, setFontSize, arginfo_class_Pdfium_TextObject_setFontSize, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextObject, setRenderMode, arginfo_class_Pdfium_TextObject_setRenderMode, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Font_methods[] = {
	ZEND_ME(Pdfium_Font, standard, arginfo_class_Pdfium_Font_standard, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Font, load, arginfo_class_Pdfium_Font_load, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Font, loadCidType2, arginfo_class_Pdfium_Font_loadCidType2, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Font, __construct, arginfo_class_Pdfium_Font___construct, ZEND_ACC_PRIVATE)
	ZEND_ME(Pdfium_Font, baseName, arginfo_class_Pdfium_Font_baseName, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Font, familyName, arginfo_class_Pdfium_Font_familyName, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Font, isEmbedded, arginfo_class_Pdfium_Font_isEmbedded, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Font, data, arginfo_class_Pdfium_Font_data, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Font, flags, arginfo_class_Pdfium_Font_flags, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Font, weight, arginfo_class_Pdfium_Font_weight, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Font, italicAngle, arginfo_class_Pdfium_Font_italicAngle, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Font, ascent, arginfo_class_Pdfium_Font_ascent, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Font, descent, arginfo_class_Pdfium_Font_descent, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Font, glyphWidth, arginfo_class_Pdfium_Font_glyphWidth, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Font, glyphPath, arginfo_class_Pdfium_Font_glyphPath, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_PathObject_methods[] = {
	ZEND_ME(Pdfium_PathObject, create, arginfo_class_Pdfium_PathObject_create, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_PathObject, fromRect, arginfo_class_Pdfium_PathObject_fromRect, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_PathObject, moveTo, arginfo_class_Pdfium_PathObject_moveTo, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PathObject, lineTo, arginfo_class_Pdfium_PathObject_lineTo, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PathObject, bezierTo, arginfo_class_Pdfium_PathObject_bezierTo, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PathObject, close, arginfo_class_Pdfium_PathObject_close, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PathObject, setDrawMode, arginfo_class_Pdfium_PathObject_setDrawMode, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PathObject, segments, arginfo_class_Pdfium_PathObject_segments, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PathObject, fillMode, arginfo_class_Pdfium_PathObject_fillMode, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PathObject, isStroked, arginfo_class_Pdfium_PathObject_isStroked, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_ImageObject_methods[] = {
	ZEND_ME(Pdfium_ImageObject, create, arginfo_class_Pdfium_ImageObject_create, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_ImageObject, setBitmap, arginfo_class_Pdfium_ImageObject_setBitmap, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ImageObject, loadJpegString, arginfo_class_Pdfium_ImageObject_loadJpegString, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ImageObject, loadJpegFile, arginfo_class_Pdfium_ImageObject_loadJpegFile, ZEND_ACC_PUBLIC)
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("rotatedBounds", zim_Pdfium_TextObject_rotatedBounds, arginfo_class_Pdfium_ImageObject_rotatedBounds, ZEND_ACC_PUBLIC, NULL, NULL)
#else
	ZEND_RAW_FENTRY("rotatedBounds", zim_Pdfium_TextObject_rotatedBounds, arginfo_class_Pdfium_ImageObject_rotatedBounds, ZEND_ACC_PUBLIC)
#endif
	ZEND_ME(Pdfium_ImageObject, pixelWidth, arginfo_class_Pdfium_ImageObject_pixelWidth, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ImageObject, pixelHeight, arginfo_class_Pdfium_ImageObject_pixelHeight, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ImageObject, metadata, arginfo_class_Pdfium_ImageObject_metadata, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ImageObject, rawData, arginfo_class_Pdfium_ImageObject_rawData, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ImageObject, decodedData, arginfo_class_Pdfium_ImageObject_decodedData, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ImageObject, filters, arginfo_class_Pdfium_ImageObject_filters, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ImageObject, iccProfile, arginfo_class_Pdfium_ImageObject_iccProfile, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ImageObject, bitmap, arginfo_class_Pdfium_ImageObject_bitmap, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_ImageObject, renderedBitmap, arginfo_class_Pdfium_ImageObject_renderedBitmap, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_FormXObject_methods[] = {
	ZEND_ME(Pdfium_FormXObject, objectCount, arginfo_class_Pdfium_FormXObject_objectCount, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormXObject, objects, arginfo_class_Pdfium_FormXObject_objects, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormXObject, object, arginfo_class_Pdfium_FormXObject_object, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_FormXObject, removeObject, arginfo_class_Pdfium_FormXObject_removeObject, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_PageXObject_methods[] = {
	ZEND_ME(Pdfium_PageXObject, __construct, arginfo_class_Pdfium_PageXObject___construct, ZEND_ACC_PRIVATE)
	ZEND_ME(Pdfium_PageXObject, fromPage, arginfo_class_Pdfium_PageXObject_fromPage, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_PageXObject, toFormObject, arginfo_class_Pdfium_PageXObject_toFormObject, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static void register_pdfium_symbols(int module_number)
{
	REGISTER_LONG_CONSTANT("Pdfium\\PDFIUM_BUILD", PHP_PDFIUM_BUILD, CONST_PERSISTENT);
	REGISTER_STRING_CONSTANT("Pdfium\\VERSION", PHP_PDFIUM_VERSION, CONST_PERSISTENT);
}

static zend_class_entry *register_class_Pdfium_PdfiumException(zend_class_entry *class_entry_RuntimeException)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "PdfiumException", NULL);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, class_entry_RuntimeException, 0);
#else
	class_entry = zend_register_internal_class_ex(&ce, class_entry_RuntimeException);
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_FileException(zend_class_entry *class_entry_Pdfium_PdfiumException)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "FileException", NULL);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, class_entry_Pdfium_PdfiumException, 0);
#else
	class_entry = zend_register_internal_class_ex(&ce, class_entry_Pdfium_PdfiumException);
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_FormatException(zend_class_entry *class_entry_Pdfium_PdfiumException)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "FormatException", NULL);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, class_entry_Pdfium_PdfiumException, 0);
#else
	class_entry = zend_register_internal_class_ex(&ce, class_entry_Pdfium_PdfiumException);
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_PasswordException(zend_class_entry *class_entry_Pdfium_PdfiumException)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "PasswordException", NULL);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, class_entry_Pdfium_PdfiumException, 0);
#else
	class_entry = zend_register_internal_class_ex(&ce, class_entry_Pdfium_PdfiumException);
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_UnsupportedException(zend_class_entry *class_entry_Pdfium_PdfiumException)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "UnsupportedException", NULL);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, class_entry_Pdfium_PdfiumException, 0);
#else
	class_entry = zend_register_internal_class_ex(&ce, class_entry_Pdfium_PdfiumException);
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_MemoryException(zend_class_entry *class_entry_Pdfium_PdfiumException)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "MemoryException", NULL);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, class_entry_Pdfium_PdfiumException, 0);
#else
	class_entry = zend_register_internal_class_ex(&ce, class_entry_Pdfium_PdfiumException);
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_BusyException(zend_class_entry *class_entry_Pdfium_PdfiumException)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "BusyException", NULL);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, class_entry_Pdfium_PdfiumException, 0);
#else
	class_entry = zend_register_internal_class_ex(&ce, class_entry_Pdfium_PdfiumException);
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Document(zend_class_entry *class_entry_Countable, zend_class_entry *class_entry_IteratorAggregate)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Document", class_Pdfium_Document_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif
	zend_class_implements(class_entry, 2, class_entry_Countable, class_entry_IteratorAggregate);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Metadata(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Metadata", class_Pdfium_Metadata_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_title_default_value;
	ZVAL_UNDEF(&property_title_default_value);
	zend_string *property_title_name = zend_string_init("title", sizeof("title") - 1, 1);
	zend_declare_typed_property(class_entry, property_title_name, &property_title_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_title_name);

	zval property_author_default_value;
	ZVAL_UNDEF(&property_author_default_value);
	zend_string *property_author_name = zend_string_init("author", sizeof("author") - 1, 1);
	zend_declare_typed_property(class_entry, property_author_name, &property_author_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_author_name);

	zval property_subject_default_value;
	ZVAL_UNDEF(&property_subject_default_value);
	zend_string *property_subject_name = zend_string_init("subject", sizeof("subject") - 1, 1);
	zend_declare_typed_property(class_entry, property_subject_name, &property_subject_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_subject_name);

	zval property_keywords_default_value;
	ZVAL_UNDEF(&property_keywords_default_value);
	zend_string *property_keywords_name = zend_string_init("keywords", sizeof("keywords") - 1, 1);
	zend_declare_typed_property(class_entry, property_keywords_name, &property_keywords_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_keywords_name);

	zval property_creator_default_value;
	ZVAL_UNDEF(&property_creator_default_value);
	zend_string *property_creator_name = zend_string_init("creator", sizeof("creator") - 1, 1);
	zend_declare_typed_property(class_entry, property_creator_name, &property_creator_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_creator_name);

	zval property_producer_default_value;
	ZVAL_UNDEF(&property_producer_default_value);
	zend_string *property_producer_name = zend_string_init("producer", sizeof("producer") - 1, 1);
	zend_declare_typed_property(class_entry, property_producer_name, &property_producer_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_producer_name);

	zval property_creationDate_default_value;
	ZVAL_UNDEF(&property_creationDate_default_value);
	zend_string *property_creationDate_name = zend_string_init("creationDate", sizeof("creationDate") - 1, 1);
	zend_declare_typed_property(class_entry, property_creationDate_name, &property_creationDate_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_creationDate_name);

	zval property_modDate_default_value;
	ZVAL_UNDEF(&property_modDate_default_value);
	zend_string *property_modDate_name = zend_string_init("modDate", sizeof("modDate") - 1, 1);
	zend_declare_typed_property(class_entry, property_modDate_name, &property_modDate_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_modDate_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_AttachmentMetadata(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "AttachmentMetadata", class_Pdfium_AttachmentMetadata_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_description_default_value;
	ZVAL_UNDEF(&property_description_default_value);
	zend_string *property_description_name = zend_string_init("description", sizeof("description") - 1, 1);
	zend_declare_typed_property(class_entry, property_description_name, &property_description_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_description_name);

	zval property_subtype_default_value;
	ZVAL_UNDEF(&property_subtype_default_value);
	zend_string *property_subtype_name = zend_string_init("subtype", sizeof("subtype") - 1, 1);
	zend_declare_typed_property(class_entry, property_subtype_name, &property_subtype_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_subtype_name);

	zval property_afRelationship_default_value;
	ZVAL_UNDEF(&property_afRelationship_default_value);
	zend_string *property_afRelationship_name = zend_string_init("afRelationship", sizeof("afRelationship") - 1, 1);
	zend_declare_typed_property(class_entry, property_afRelationship_name, &property_afRelationship_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_afRelationship_name);

	zval property_creationDate_default_value;
	ZVAL_UNDEF(&property_creationDate_default_value);
	zend_string *property_creationDate_name = zend_string_init("creationDate", sizeof("creationDate") - 1, 1);
	zend_declare_typed_property(class_entry, property_creationDate_name, &property_creationDate_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_creationDate_name);

	zval property_modDate_default_value;
	ZVAL_UNDEF(&property_modDate_default_value);
	zend_string *property_modDate_name = zend_string_init("modDate", sizeof("modDate") - 1, 1);
	zend_declare_typed_property(class_entry, property_modDate_name, &property_modDate_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_modDate_name);

	zval property_checksum_default_value;
	ZVAL_UNDEF(&property_checksum_default_value);
	zend_string *property_checksum_name = zend_string_init("checksum", sizeof("checksum") - 1, 1);
	zend_declare_typed_property(class_entry, property_checksum_name, &property_checksum_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_checksum_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Signature(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Signature", class_Pdfium_Signature_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_contents_default_value;
	ZVAL_UNDEF(&property_contents_default_value);
	zend_string *property_contents_name = zend_string_init("contents", sizeof("contents") - 1, 1);
	zend_declare_typed_property(class_entry, property_contents_name, &property_contents_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_contents_name);

	zval property_byteRange_default_value;
	ZVAL_UNDEF(&property_byteRange_default_value);
	zend_string *property_byteRange_name = zend_string_init("byteRange", sizeof("byteRange") - 1, 1);
	zend_declare_typed_property(class_entry, property_byteRange_name, &property_byteRange_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_ARRAY));
	zend_string_release(property_byteRange_name);

	zval property_subFilter_default_value;
	ZVAL_UNDEF(&property_subFilter_default_value);
	zend_string *property_subFilter_name = zend_string_init("subFilter", sizeof("subFilter") - 1, 1);
	zend_declare_typed_property(class_entry, property_subFilter_name, &property_subFilter_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_subFilter_name);

	zval property_reason_default_value;
	ZVAL_UNDEF(&property_reason_default_value);
	zend_string *property_reason_name = zend_string_init("reason", sizeof("reason") - 1, 1);
	zend_declare_typed_property(class_entry, property_reason_name, &property_reason_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_reason_name);

	zval property_time_default_value;
	ZVAL_UNDEF(&property_time_default_value);
	zend_string *property_time_name = zend_string_init("time", sizeof("time") - 1, 1);
	zend_declare_typed_property(class_entry, property_time_name, &property_time_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_time_name);

	zval property_docMdpPermission_default_value;
	ZVAL_UNDEF(&property_docMdpPermission_default_value);
	zend_string *property_docMdpPermission_name = zend_string_init("docMdpPermission", sizeof("docMdpPermission") - 1, 1);
	zend_declare_typed_property(class_entry, property_docMdpPermission_name, &property_docMdpPermission_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG|MAY_BE_NULL));
	zend_string_release(property_docMdpPermission_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Permissions(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Permissions", class_Pdfium_Permissions_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_print_default_value;
	ZVAL_UNDEF(&property_print_default_value);
	zend_string *property_print_name = zend_string_init("print", sizeof("print") - 1, 1);
	zend_declare_typed_property(class_entry, property_print_name, &property_print_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_print_name);

	zval property_modify_default_value;
	ZVAL_UNDEF(&property_modify_default_value);
	zend_string *property_modify_name = zend_string_init("modify", sizeof("modify") - 1, 1);
	zend_declare_typed_property(class_entry, property_modify_name, &property_modify_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_modify_name);

	zval property_copy_default_value;
	ZVAL_UNDEF(&property_copy_default_value);
	zend_string *property_copy_name = zend_string_init("copy", sizeof("copy") - 1, 1);
	zend_declare_typed_property(class_entry, property_copy_name, &property_copy_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_copy_name);

	zval property_annotate_default_value;
	ZVAL_UNDEF(&property_annotate_default_value);
	zend_string *property_annotate_name = zend_string_init("annotate", sizeof("annotate") - 1, 1);
	zend_declare_typed_property(class_entry, property_annotate_name, &property_annotate_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_annotate_name);

	zval property_fillForms_default_value;
	ZVAL_UNDEF(&property_fillForms_default_value);
	zend_string *property_fillForms_name = zend_string_init("fillForms", sizeof("fillForms") - 1, 1);
	zend_declare_typed_property(class_entry, property_fillForms_name, &property_fillForms_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_fillForms_name);

	zval property_extractForAccessibility_default_value;
	ZVAL_UNDEF(&property_extractForAccessibility_default_value);
	zend_string *property_extractForAccessibility_name = zend_string_init("extractForAccessibility", sizeof("extractForAccessibility") - 1, 1);
	zend_declare_typed_property(class_entry, property_extractForAccessibility_name, &property_extractForAccessibility_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_extractForAccessibility_name);

	zval property_assemble_default_value;
	ZVAL_UNDEF(&property_assemble_default_value);
	zend_string *property_assemble_name = zend_string_init("assemble", sizeof("assemble") - 1, 1);
	zend_declare_typed_property(class_entry, property_assemble_name, &property_assemble_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_assemble_name);

	zval property_printHighQuality_default_value;
	ZVAL_UNDEF(&property_printHighQuality_default_value);
	zend_string *property_printHighQuality_name = zend_string_init("printHighQuality", sizeof("printHighQuality") - 1, 1);
	zend_declare_typed_property(class_entry, property_printHighQuality_name, &property_printHighQuality_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_printHighQuality_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Size(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Size", class_Pdfium_Size_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_width_default_value;
	ZVAL_UNDEF(&property_width_default_value);
	zend_string *property_width_name = zend_string_init("width", sizeof("width") - 1, 1);
	zend_declare_typed_property(class_entry, property_width_name, &property_width_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_width_name);

	zval property_height_default_value;
	ZVAL_UNDEF(&property_height_default_value);
	zend_string *property_height_name = zend_string_init("height", sizeof("height") - 1, 1);
	zend_declare_typed_property(class_entry, property_height_name, &property_height_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_height_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_FormFieldOption(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "FormFieldOption", class_Pdfium_FormFieldOption_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_label_default_value;
	ZVAL_UNDEF(&property_label_default_value);
	zend_string *property_label_name = zend_string_init("label", sizeof("label") - 1, 1);
	zend_declare_typed_property(class_entry, property_label_name, &property_label_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING));
	zend_string_release(property_label_name);

	zval property_selected_default_value;
	ZVAL_UNDEF(&property_selected_default_value);
	zend_string *property_selected_name = zend_string_init("selected", sizeof("selected") - 1, 1);
	zend_declare_typed_property(class_entry, property_selected_name, &property_selected_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_selected_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_FormFieldFlags(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "FormFieldFlags", class_Pdfium_FormFieldFlags_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_readOnly_default_value;
	ZVAL_UNDEF(&property_readOnly_default_value);
	zend_string *property_readOnly_name = zend_string_init("readOnly", sizeof("readOnly") - 1, 1);
	zend_declare_typed_property(class_entry, property_readOnly_name, &property_readOnly_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_readOnly_name);

	zval property_required_default_value;
	ZVAL_UNDEF(&property_required_default_value);
	zend_string *property_required_name = zend_string_init("required", sizeof("required") - 1, 1);
	zend_declare_typed_property(class_entry, property_required_name, &property_required_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_required_name);

	zval property_noExport_default_value;
	ZVAL_UNDEF(&property_noExport_default_value);
	zend_string *property_noExport_name = zend_string_init("noExport", sizeof("noExport") - 1, 1);
	zend_declare_typed_property(class_entry, property_noExport_name, &property_noExport_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_noExport_name);

	zval property_multiline_default_value;
	ZVAL_UNDEF(&property_multiline_default_value);
	zend_string *property_multiline_name = zend_string_init("multiline", sizeof("multiline") - 1, 1);
	zend_declare_typed_property(class_entry, property_multiline_name, &property_multiline_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_multiline_name);

	zval property_password_default_value;
	ZVAL_UNDEF(&property_password_default_value);
	zend_string *property_password_name = zend_string_init("password", sizeof("password") - 1, 1);
	zend_declare_typed_property(class_entry, property_password_name, &property_password_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_password_name);

	zval property_editable_default_value;
	ZVAL_UNDEF(&property_editable_default_value);
	zend_string *property_editable_name = zend_string_init("editable", sizeof("editable") - 1, 1);
	zend_declare_typed_property(class_entry, property_editable_name, &property_editable_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_editable_name);

	zval property_multiSelect_default_value;
	ZVAL_UNDEF(&property_multiSelect_default_value);
	zend_string *property_multiSelect_name = zend_string_init("multiSelect", sizeof("multiSelect") - 1, 1);
	zend_declare_typed_property(class_entry, property_multiSelect_name, &property_multiSelect_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_multiSelect_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_XfaPacket(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "XfaPacket", class_Pdfium_XfaPacket_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_name_default_value;
	ZVAL_UNDEF(&property_name_default_value);
	zend_string *property_name_name = zend_string_init("name", sizeof("name") - 1, 1);
	zend_declare_typed_property(class_entry, property_name_name, &property_name_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING));
	zend_string_release(property_name_name);

	zval property_content_default_value;
	ZVAL_UNDEF(&property_content_default_value);
	zend_string *property_content_name = zend_string_init("content", sizeof("content") - 1, 1);
	zend_declare_typed_property(class_entry, property_content_name, &property_content_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING));
	zend_string_release(property_content_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Rect(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Rect", class_Pdfium_Rect_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_left_default_value;
	ZVAL_UNDEF(&property_left_default_value);
	zend_string *property_left_name = zend_string_init("left", sizeof("left") - 1, 1);
	zend_declare_typed_property(class_entry, property_left_name, &property_left_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_left_name);

	zval property_bottom_default_value;
	ZVAL_UNDEF(&property_bottom_default_value);
	zend_string *property_bottom_name = zend_string_init("bottom", sizeof("bottom") - 1, 1);
	zend_declare_typed_property(class_entry, property_bottom_name, &property_bottom_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_bottom_name);

	zval property_right_default_value;
	ZVAL_UNDEF(&property_right_default_value);
	zend_string *property_right_name = zend_string_init("right", sizeof("right") - 1, 1);
	zend_declare_typed_property(class_entry, property_right_name, &property_right_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_right_name);

	zval property_top_default_value;
	ZVAL_UNDEF(&property_top_default_value);
	zend_string *property_top_name = zend_string_init("top", sizeof("top") - 1, 1);
	zend_declare_typed_property(class_entry, property_top_name, &property_top_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_top_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Color(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Color", class_Pdfium_Color_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_red_default_value;
	ZVAL_UNDEF(&property_red_default_value);
	zend_string *property_red_name = zend_string_init("red", sizeof("red") - 1, 1);
	zend_declare_typed_property(class_entry, property_red_name, &property_red_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG));
	zend_string_release(property_red_name);

	zval property_green_default_value;
	ZVAL_UNDEF(&property_green_default_value);
	zend_string *property_green_name = zend_string_init("green", sizeof("green") - 1, 1);
	zend_declare_typed_property(class_entry, property_green_name, &property_green_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG));
	zend_string_release(property_green_name);

	zval property_blue_default_value;
	ZVAL_UNDEF(&property_blue_default_value);
	zend_string *property_blue_name = zend_string_init("blue", sizeof("blue") - 1, 1);
	zend_declare_typed_property(class_entry, property_blue_name, &property_blue_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG));
	zend_string_release(property_blue_name);

	zval property_alpha_default_value;
	ZVAL_UNDEF(&property_alpha_default_value);
	zend_string *property_alpha_name = zend_string_init("alpha", sizeof("alpha") - 1, 1);
	zend_declare_typed_property(class_entry, property_alpha_name, &property_alpha_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG));
	zend_string_release(property_alpha_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_ColorScheme(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "ColorScheme", class_Pdfium_ColorScheme_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_pathFill_default_value;
	ZVAL_UNDEF(&property_pathFill_default_value);
	zend_string *property_pathFill_name = zend_string_init("pathFill", sizeof("pathFill") - 1, 1);
	zend_string *property_pathFill_class_Pdfium_Color = zend_string_init("Pdfium\\Color", sizeof("Pdfium\\Color")-1, 1);
	zend_declare_typed_property(class_entry, property_pathFill_name, &property_pathFill_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_pathFill_class_Pdfium_Color, 0, 0));
	zend_string_release(property_pathFill_name);

	zval property_pathStroke_default_value;
	ZVAL_UNDEF(&property_pathStroke_default_value);
	zend_string *property_pathStroke_name = zend_string_init("pathStroke", sizeof("pathStroke") - 1, 1);
	zend_string *property_pathStroke_class_Pdfium_Color = zend_string_init("Pdfium\\Color", sizeof("Pdfium\\Color")-1, 1);
	zend_declare_typed_property(class_entry, property_pathStroke_name, &property_pathStroke_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_pathStroke_class_Pdfium_Color, 0, 0));
	zend_string_release(property_pathStroke_name);

	zval property_textFill_default_value;
	ZVAL_UNDEF(&property_textFill_default_value);
	zend_string *property_textFill_name = zend_string_init("textFill", sizeof("textFill") - 1, 1);
	zend_string *property_textFill_class_Pdfium_Color = zend_string_init("Pdfium\\Color", sizeof("Pdfium\\Color")-1, 1);
	zend_declare_typed_property(class_entry, property_textFill_name, &property_textFill_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_textFill_class_Pdfium_Color, 0, 0));
	zend_string_release(property_textFill_name);

	zval property_textStroke_default_value;
	ZVAL_UNDEF(&property_textStroke_default_value);
	zend_string *property_textStroke_name = zend_string_init("textStroke", sizeof("textStroke") - 1, 1);
	zend_string *property_textStroke_class_Pdfium_Color = zend_string_init("Pdfium\\Color", sizeof("Pdfium\\Color")-1, 1);
	zend_declare_typed_property(class_entry, property_textStroke_name, &property_textStroke_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_textStroke_class_Pdfium_Color, 0, 0));
	zend_string_release(property_textStroke_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Matrix(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Matrix", class_Pdfium_Matrix_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_a_default_value;
	ZVAL_UNDEF(&property_a_default_value);
	zend_string *property_a_name = zend_string_init("a", sizeof("a") - 1, 1);
	zend_declare_typed_property(class_entry, property_a_name, &property_a_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_a_name);

	zval property_b_default_value;
	ZVAL_UNDEF(&property_b_default_value);
	zend_string *property_b_name = zend_string_init("b", sizeof("b") - 1, 1);
	zend_declare_typed_property(class_entry, property_b_name, &property_b_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_b_name);

	zval property_c_default_value;
	ZVAL_UNDEF(&property_c_default_value);
	zend_string *property_c_name = zend_string_init("c", sizeof("c") - 1, 1);
	zend_declare_typed_property(class_entry, property_c_name, &property_c_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_c_name);

	zval property_d_default_value;
	ZVAL_UNDEF(&property_d_default_value);
	zend_string *property_d_name = zend_string_init("d", sizeof("d") - 1, 1);
	zend_declare_typed_property(class_entry, property_d_name, &property_d_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_d_name);

	zval property_e_default_value;
	ZVAL_UNDEF(&property_e_default_value);
	zend_string *property_e_name = zend_string_init("e", sizeof("e") - 1, 1);
	zend_declare_typed_property(class_entry, property_e_name, &property_e_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_e_name);

	zval property_f_default_value;
	ZVAL_UNDEF(&property_f_default_value);
	zend_string *property_f_name = zend_string_init("f", sizeof("f") - 1, 1);
	zend_declare_typed_property(class_entry, property_f_name, &property_f_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_f_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Char(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Char", class_Pdfium_Char_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_text_default_value;
	ZVAL_UNDEF(&property_text_default_value);
	zend_string *property_text_name = zend_string_init("text", sizeof("text") - 1, 1);
	zend_declare_typed_property(class_entry, property_text_name, &property_text_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING));
	zend_string_release(property_text_name);

	zval property_box_default_value;
	ZVAL_UNDEF(&property_box_default_value);
	zend_string *property_box_name = zend_string_init("box", sizeof("box") - 1, 1);
	zend_string *property_box_class_Pdfium_Rect = zend_string_init("Pdfium\\Rect", sizeof("Pdfium\\Rect")-1, 1);
	zend_declare_typed_property(class_entry, property_box_name, &property_box_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_box_class_Pdfium_Rect, 0, 0));
	zend_string_release(property_box_name);

	zval property_looseBox_default_value;
	ZVAL_UNDEF(&property_looseBox_default_value);
	zend_string *property_looseBox_name = zend_string_init("looseBox", sizeof("looseBox") - 1, 1);
	zend_string *property_looseBox_class_Pdfium_Rect = zend_string_init("Pdfium\\Rect", sizeof("Pdfium\\Rect")-1, 1);
	zend_declare_typed_property(class_entry, property_looseBox_name, &property_looseBox_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_looseBox_class_Pdfium_Rect, 0, 0));
	zend_string_release(property_looseBox_name);

	zval property_x_default_value;
	ZVAL_UNDEF(&property_x_default_value);
	zend_string *property_x_name = zend_string_init("x", sizeof("x") - 1, 1);
	zend_declare_typed_property(class_entry, property_x_name, &property_x_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_x_name);

	zval property_y_default_value;
	ZVAL_UNDEF(&property_y_default_value);
	zend_string *property_y_name = zend_string_init("y", sizeof("y") - 1, 1);
	zend_declare_typed_property(class_entry, property_y_name, &property_y_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_y_name);

	zval property_fontSize_default_value;
	ZVAL_UNDEF(&property_fontSize_default_value);
	zend_string *property_fontSize_name = zend_string_init("fontSize", sizeof("fontSize") - 1, 1);
	zend_declare_typed_property(class_entry, property_fontSize_name, &property_fontSize_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_fontSize_name);

	zval property_fontName_default_value;
	ZVAL_UNDEF(&property_fontName_default_value);
	zend_string *property_fontName_name = zend_string_init("fontName", sizeof("fontName") - 1, 1);
	zend_declare_typed_property(class_entry, property_fontName_name, &property_fontName_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_fontName_name);

	zval property_fontWeight_default_value;
	ZVAL_UNDEF(&property_fontWeight_default_value);
	zend_string *property_fontWeight_name = zend_string_init("fontWeight", sizeof("fontWeight") - 1, 1);
	zend_declare_typed_property(class_entry, property_fontWeight_name, &property_fontWeight_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG|MAY_BE_NULL));
	zend_string_release(property_fontWeight_name);

	zval property_fontFlags_default_value;
	ZVAL_UNDEF(&property_fontFlags_default_value);
	zend_string *property_fontFlags_name = zend_string_init("fontFlags", sizeof("fontFlags") - 1, 1);
	zend_declare_typed_property(class_entry, property_fontFlags_name, &property_fontFlags_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG));
	zend_string_release(property_fontFlags_name);

	zval property_fillColor_default_value;
	ZVAL_UNDEF(&property_fillColor_default_value);
	zend_string *property_fillColor_name = zend_string_init("fillColor", sizeof("fillColor") - 1, 1);
	zend_string *property_fillColor_class_Pdfium_Color = zend_string_init("Pdfium\\Color", sizeof("Pdfium\\Color")-1, 1);
	zend_declare_typed_property(class_entry, property_fillColor_name, &property_fillColor_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_fillColor_class_Pdfium_Color, 0, MAY_BE_NULL));
	zend_string_release(property_fillColor_name);

	zval property_strokeColor_default_value;
	ZVAL_UNDEF(&property_strokeColor_default_value);
	zend_string *property_strokeColor_name = zend_string_init("strokeColor", sizeof("strokeColor") - 1, 1);
	zend_string *property_strokeColor_class_Pdfium_Color = zend_string_init("Pdfium\\Color", sizeof("Pdfium\\Color")-1, 1);
	zend_declare_typed_property(class_entry, property_strokeColor_name, &property_strokeColor_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_strokeColor_class_Pdfium_Color, 0, MAY_BE_NULL));
	zend_string_release(property_strokeColor_name);

	zval property_angle_default_value;
	ZVAL_UNDEF(&property_angle_default_value);
	zend_string *property_angle_name = zend_string_init("angle", sizeof("angle") - 1, 1);
	zend_declare_typed_property(class_entry, property_angle_name, &property_angle_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_angle_name);

	zval property_matrix_default_value;
	ZVAL_UNDEF(&property_matrix_default_value);
	zend_string *property_matrix_name = zend_string_init("matrix", sizeof("matrix") - 1, 1);
	zend_string *property_matrix_class_Pdfium_Matrix = zend_string_init("Pdfium\\Matrix", sizeof("Pdfium\\Matrix")-1, 1);
	zend_declare_typed_property(class_entry, property_matrix_name, &property_matrix_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_matrix_class_Pdfium_Matrix, 0, MAY_BE_NULL));
	zend_string_release(property_matrix_name);

	zval property_generated_default_value;
	ZVAL_UNDEF(&property_generated_default_value);
	zend_string *property_generated_name = zend_string_init("generated", sizeof("generated") - 1, 1);
	zend_declare_typed_property(class_entry, property_generated_name, &property_generated_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_generated_name);

	zval property_hyphen_default_value;
	ZVAL_UNDEF(&property_hyphen_default_value);
	zend_string *property_hyphen_name = zend_string_init("hyphen", sizeof("hyphen") - 1, 1);
	zend_declare_typed_property(class_entry, property_hyphen_name, &property_hyphen_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_hyphen_name);

	zval property_unicodeMapError_default_value;
	ZVAL_UNDEF(&property_unicodeMapError_default_value);
	zend_string *property_unicodeMapError_name = zend_string_init("unicodeMapError", sizeof("unicodeMapError") - 1, 1);
	zend_declare_typed_property(class_entry, property_unicodeMapError_name, &property_unicodeMapError_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_unicodeMapError_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_TextMatch(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "TextMatch", class_Pdfium_TextMatch_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_index_default_value;
	ZVAL_UNDEF(&property_index_default_value);
	zend_string *property_index_name = zend_string_init("index", sizeof("index") - 1, 1);
	zend_declare_typed_property(class_entry, property_index_name, &property_index_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG));
	zend_string_release(property_index_name);

	zval property_length_default_value;
	ZVAL_UNDEF(&property_length_default_value);
	zend_string *property_length_name = zend_string_init("length", sizeof("length") - 1, 1);
	zend_declare_typed_property(class_entry, property_length_name, &property_length_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG));
	zend_string_release(property_length_name);

	zval property_text_default_value;
	ZVAL_UNDEF(&property_text_default_value);
	zend_string *property_text_name = zend_string_init("text", sizeof("text") - 1, 1);
	zend_declare_typed_property(class_entry, property_text_name, &property_text_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING));
	zend_string_release(property_text_name);

	zval property_rects_default_value;
	ZVAL_UNDEF(&property_rects_default_value);
	zend_string *property_rects_name = zend_string_init("rects", sizeof("rects") - 1, 1);
	zend_declare_typed_property(class_entry, property_rects_name, &property_rects_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_ARRAY));
	zend_string_release(property_rects_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_WebLink(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "WebLink", class_Pdfium_WebLink_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_url_default_value;
	ZVAL_UNDEF(&property_url_default_value);
	zend_string *property_url_name = zend_string_init("url", sizeof("url") - 1, 1);
	zend_declare_typed_property(class_entry, property_url_name, &property_url_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING));
	zend_string_release(property_url_name);

	zval property_index_default_value;
	ZVAL_UNDEF(&property_index_default_value);
	zend_string *property_index_name = zend_string_init("index", sizeof("index") - 1, 1);
	zend_declare_typed_property(class_entry, property_index_name, &property_index_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG));
	zend_string_release(property_index_name);

	zval property_length_default_value;
	ZVAL_UNDEF(&property_length_default_value);
	zend_string *property_length_name = zend_string_init("length", sizeof("length") - 1, 1);
	zend_declare_typed_property(class_entry, property_length_name, &property_length_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG));
	zend_string_release(property_length_name);

	zval property_rects_default_value;
	ZVAL_UNDEF(&property_rects_default_value);
	zend_string *property_rects_name = zend_string_init("rects", sizeof("rects") - 1, 1);
	zend_declare_typed_property(class_entry, property_rects_name, &property_rects_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_ARRAY));
	zend_string_release(property_rects_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Bookmark(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Bookmark", class_Pdfium_Bookmark_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_title_default_value;
	ZVAL_UNDEF(&property_title_default_value);
	zend_string *property_title_name = zend_string_init("title", sizeof("title") - 1, 1);
	zend_declare_typed_property(class_entry, property_title_name, &property_title_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING));
	zend_string_release(property_title_name);

	zval property_open_default_value;
	ZVAL_UNDEF(&property_open_default_value);
	zend_string *property_open_name = zend_string_init("open", sizeof("open") - 1, 1);
	zend_declare_typed_property(class_entry, property_open_name, &property_open_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_open_name);

	zval property_color_default_value;
	ZVAL_UNDEF(&property_color_default_value);
	zend_string *property_color_name = zend_string_init("color", sizeof("color") - 1, 1);
	zend_string *property_color_class_Pdfium_Color = zend_string_init("Pdfium\\Color", sizeof("Pdfium\\Color")-1, 1);
	zend_declare_typed_property(class_entry, property_color_name, &property_color_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_color_class_Pdfium_Color, 0, MAY_BE_NULL));
	zend_string_release(property_color_name);

	zval property_italic_default_value;
	ZVAL_UNDEF(&property_italic_default_value);
	zend_string *property_italic_name = zend_string_init("italic", sizeof("italic") - 1, 1);
	zend_declare_typed_property(class_entry, property_italic_name, &property_italic_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_italic_name);

	zval property_bold_default_value;
	ZVAL_UNDEF(&property_bold_default_value);
	zend_string *property_bold_name = zend_string_init("bold", sizeof("bold") - 1, 1);
	zend_declare_typed_property(class_entry, property_bold_name, &property_bold_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_bold_name);

	zval property_destination_default_value;
	ZVAL_UNDEF(&property_destination_default_value);
	zend_string *property_destination_name = zend_string_init("destination", sizeof("destination") - 1, 1);
	zend_string *property_destination_class_Pdfium_Destination = zend_string_init("Pdfium\\Destination", sizeof("Pdfium\\Destination")-1, 1);
	zend_declare_typed_property(class_entry, property_destination_name, &property_destination_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_destination_class_Pdfium_Destination, 0, MAY_BE_NULL));
	zend_string_release(property_destination_name);

	zval property_action_default_value;
	ZVAL_UNDEF(&property_action_default_value);
	zend_string *property_action_name = zend_string_init("action", sizeof("action") - 1, 1);
	zend_string *property_action_class_Pdfium_Action = zend_string_init("Pdfium\\Action", sizeof("Pdfium\\Action")-1, 1);
	zend_declare_typed_property(class_entry, property_action_name, &property_action_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_action_class_Pdfium_Action, 0, MAY_BE_NULL));
	zend_string_release(property_action_name);

	zval property_children_default_value;
	ZVAL_UNDEF(&property_children_default_value);
	zend_string *property_children_name = zend_string_init("children", sizeof("children") - 1, 1);
	zend_declare_typed_property(class_entry, property_children_name, &property_children_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_ARRAY));
	zend_string_release(property_children_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Link(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Link", class_Pdfium_Link_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_rect_default_value;
	ZVAL_UNDEF(&property_rect_default_value);
	zend_string *property_rect_name = zend_string_init("rect", sizeof("rect") - 1, 1);
	zend_string *property_rect_class_Pdfium_Rect = zend_string_init("Pdfium\\Rect", sizeof("Pdfium\\Rect")-1, 1);
	zend_declare_typed_property(class_entry, property_rect_name, &property_rect_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_rect_class_Pdfium_Rect, 0, 0));
	zend_string_release(property_rect_name);

	zval property_quadPoints_default_value;
	ZVAL_UNDEF(&property_quadPoints_default_value);
	zend_string *property_quadPoints_name = zend_string_init("quadPoints", sizeof("quadPoints") - 1, 1);
	zend_declare_typed_property(class_entry, property_quadPoints_name, &property_quadPoints_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_ARRAY));
	zend_string_release(property_quadPoints_name);

	zval property_destination_default_value;
	ZVAL_UNDEF(&property_destination_default_value);
	zend_string *property_destination_name = zend_string_init("destination", sizeof("destination") - 1, 1);
	zend_string *property_destination_class_Pdfium_Destination = zend_string_init("Pdfium\\Destination", sizeof("Pdfium\\Destination")-1, 1);
	zend_declare_typed_property(class_entry, property_destination_name, &property_destination_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_destination_class_Pdfium_Destination, 0, MAY_BE_NULL));
	zend_string_release(property_destination_name);

	zval property_action_default_value;
	ZVAL_UNDEF(&property_action_default_value);
	zend_string *property_action_name = zend_string_init("action", sizeof("action") - 1, 1);
	zend_string *property_action_class_Pdfium_Action = zend_string_init("Pdfium\\Action", sizeof("Pdfium\\Action")-1, 1);
	zend_declare_typed_property(class_entry, property_action_name, &property_action_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_action_class_Pdfium_Action, 0, MAY_BE_NULL));
	zend_string_release(property_action_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Quad(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Quad", class_Pdfium_Quad_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_x1_default_value;
	ZVAL_UNDEF(&property_x1_default_value);
	zend_string *property_x1_name = zend_string_init("x1", sizeof("x1") - 1, 1);
	zend_declare_typed_property(class_entry, property_x1_name, &property_x1_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_x1_name);

	zval property_y1_default_value;
	ZVAL_UNDEF(&property_y1_default_value);
	zend_string *property_y1_name = zend_string_init("y1", sizeof("y1") - 1, 1);
	zend_declare_typed_property(class_entry, property_y1_name, &property_y1_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_y1_name);

	zval property_x2_default_value;
	ZVAL_UNDEF(&property_x2_default_value);
	zend_string *property_x2_name = zend_string_init("x2", sizeof("x2") - 1, 1);
	zend_declare_typed_property(class_entry, property_x2_name, &property_x2_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_x2_name);

	zval property_y2_default_value;
	ZVAL_UNDEF(&property_y2_default_value);
	zend_string *property_y2_name = zend_string_init("y2", sizeof("y2") - 1, 1);
	zend_declare_typed_property(class_entry, property_y2_name, &property_y2_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_y2_name);

	zval property_x3_default_value;
	ZVAL_UNDEF(&property_x3_default_value);
	zend_string *property_x3_name = zend_string_init("x3", sizeof("x3") - 1, 1);
	zend_declare_typed_property(class_entry, property_x3_name, &property_x3_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_x3_name);

	zval property_y3_default_value;
	ZVAL_UNDEF(&property_y3_default_value);
	zend_string *property_y3_name = zend_string_init("y3", sizeof("y3") - 1, 1);
	zend_declare_typed_property(class_entry, property_y3_name, &property_y3_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_y3_name);

	zval property_x4_default_value;
	ZVAL_UNDEF(&property_x4_default_value);
	zend_string *property_x4_name = zend_string_init("x4", sizeof("x4") - 1, 1);
	zend_declare_typed_property(class_entry, property_x4_name, &property_x4_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_x4_name);

	zval property_y4_default_value;
	ZVAL_UNDEF(&property_y4_default_value);
	zend_string *property_y4_name = zend_string_init("y4", sizeof("y4") - 1, 1);
	zend_declare_typed_property(class_entry, property_y4_name, &property_y4_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_y4_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Point(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Point", class_Pdfium_Point_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_x_default_value;
	ZVAL_UNDEF(&property_x_default_value);
	zend_string *property_x_name = zend_string_init("x", sizeof("x") - 1, 1);
	zend_declare_typed_property(class_entry, property_x_name, &property_x_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_x_name);

	zval property_y_default_value;
	ZVAL_UNDEF(&property_y_default_value);
	zend_string *property_y_name = zend_string_init("y", sizeof("y") - 1, 1);
	zend_declare_typed_property(class_entry, property_y_name, &property_y_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_y_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Border(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Border", class_Pdfium_Border_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_horizontalRadius_default_value;
	ZVAL_UNDEF(&property_horizontalRadius_default_value);
	zend_string *property_horizontalRadius_name = zend_string_init("horizontalRadius", sizeof("horizontalRadius") - 1, 1);
	zend_declare_typed_property(class_entry, property_horizontalRadius_name, &property_horizontalRadius_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_horizontalRadius_name);

	zval property_verticalRadius_default_value;
	ZVAL_UNDEF(&property_verticalRadius_default_value);
	zend_string *property_verticalRadius_name = zend_string_init("verticalRadius", sizeof("verticalRadius") - 1, 1);
	zend_declare_typed_property(class_entry, property_verticalRadius_name, &property_verticalRadius_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_verticalRadius_name);

	zval property_width_default_value;
	ZVAL_UNDEF(&property_width_default_value);
	zend_string *property_width_name = zend_string_init("width", sizeof("width") - 1, 1);
	zend_declare_typed_property(class_entry, property_width_name, &property_width_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_width_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Destination(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Destination", class_Pdfium_Destination_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_pageIndex_default_value;
	ZVAL_UNDEF(&property_pageIndex_default_value);
	zend_string *property_pageIndex_name = zend_string_init("pageIndex", sizeof("pageIndex") - 1, 1);
	zend_declare_typed_property(class_entry, property_pageIndex_name, &property_pageIndex_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG));
	zend_string_release(property_pageIndex_name);

	zval property_view_default_value;
	ZVAL_UNDEF(&property_view_default_value);
	zend_string *property_view_name = zend_string_init("view", sizeof("view") - 1, 1);
	zend_declare_typed_property(class_entry, property_view_name, &property_view_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_view_name);

	zval property_params_default_value;
	ZVAL_UNDEF(&property_params_default_value);
	zend_string *property_params_name = zend_string_init("params", sizeof("params") - 1, 1);
	zend_declare_typed_property(class_entry, property_params_name, &property_params_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_ARRAY));
	zend_string_release(property_params_name);

	zval property_x_default_value;
	ZVAL_UNDEF(&property_x_default_value);
	zend_string *property_x_name = zend_string_init("x", sizeof("x") - 1, 1);
	zend_declare_typed_property(class_entry, property_x_name, &property_x_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE|MAY_BE_NULL));
	zend_string_release(property_x_name);

	zval property_y_default_value;
	ZVAL_UNDEF(&property_y_default_value);
	zend_string *property_y_name = zend_string_init("y", sizeof("y") - 1, 1);
	zend_declare_typed_property(class_entry, property_y_name, &property_y_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE|MAY_BE_NULL));
	zend_string_release(property_y_name);

	zval property_zoom_default_value;
	ZVAL_UNDEF(&property_zoom_default_value);
	zend_string *property_zoom_name = zend_string_init("zoom", sizeof("zoom") - 1, 1);
	zend_declare_typed_property(class_entry, property_zoom_name, &property_zoom_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE|MAY_BE_NULL));
	zend_string_release(property_zoom_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Action(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Action", class_Pdfium_Action_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_type_default_value;
	ZVAL_UNDEF(&property_type_default_value);
	zend_string *property_type_name = zend_string_init("type", sizeof("type") - 1, 1);
	zend_declare_typed_property(class_entry, property_type_name, &property_type_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING));
	zend_string_release(property_type_name);

	zval property_uri_default_value;
	ZVAL_UNDEF(&property_uri_default_value);
	zend_string *property_uri_name = zend_string_init("uri", sizeof("uri") - 1, 1);
	zend_declare_typed_property(class_entry, property_uri_name, &property_uri_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_uri_name);

	zval property_filePath_default_value;
	ZVAL_UNDEF(&property_filePath_default_value);
	zend_string *property_filePath_name = zend_string_init("filePath", sizeof("filePath") - 1, 1);
	zend_declare_typed_property(class_entry, property_filePath_name, &property_filePath_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING|MAY_BE_NULL));
	zend_string_release(property_filePath_name);

	zval property_destination_default_value;
	ZVAL_UNDEF(&property_destination_default_value);
	zend_string *property_destination_name = zend_string_init("destination", sizeof("destination") - 1, 1);
	zend_string *property_destination_class_Pdfium_Destination = zend_string_init("Pdfium\\Destination", sizeof("Pdfium\\Destination")-1, 1);
	zend_declare_typed_property(class_entry, property_destination_name, &property_destination_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_destination_class_Pdfium_Destination, 0, MAY_BE_NULL));
	zend_string_release(property_destination_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_JavaScript(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "JavaScript", class_Pdfium_JavaScript_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_name_default_value;
	ZVAL_UNDEF(&property_name_default_value);
	zend_string *property_name_name = zend_string_init("name", sizeof("name") - 1, 1);
	zend_declare_typed_property(class_entry, property_name_name, &property_name_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING));
	zend_string_release(property_name_name);

	zval property_script_default_value;
	ZVAL_UNDEF(&property_script_default_value);
	zend_string *property_script_name = zend_string_init("script", sizeof("script") - 1, 1);
	zend_declare_typed_property(class_entry, property_script_name, &property_script_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING));
	zend_string_release(property_script_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_ContentMark(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "ContentMark", class_Pdfium_ContentMark_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Page(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Page", class_Pdfium_Page_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Annotation(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Annotation", class_Pdfium_Annotation_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	zval const_FLAG_INVISIBLE_value;
	ZVAL_LONG(&const_FLAG_INVISIBLE_value, 1);
	zend_string *const_FLAG_INVISIBLE_name = zend_string_init_interned("FLAG_INVISIBLE", sizeof("FLAG_INVISIBLE") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_INVISIBLE_name, &const_FLAG_INVISIBLE_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_INVISIBLE_name);

	zval const_FLAG_HIDDEN_value;
	ZVAL_LONG(&const_FLAG_HIDDEN_value, 2);
	zend_string *const_FLAG_HIDDEN_name = zend_string_init_interned("FLAG_HIDDEN", sizeof("FLAG_HIDDEN") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_HIDDEN_name, &const_FLAG_HIDDEN_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_HIDDEN_name);

	zval const_FLAG_PRINT_value;
	ZVAL_LONG(&const_FLAG_PRINT_value, 4);
	zend_string *const_FLAG_PRINT_name = zend_string_init_interned("FLAG_PRINT", sizeof("FLAG_PRINT") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_PRINT_name, &const_FLAG_PRINT_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_PRINT_name);

	zval const_FLAG_NO_ZOOM_value;
	ZVAL_LONG(&const_FLAG_NO_ZOOM_value, 8);
	zend_string *const_FLAG_NO_ZOOM_name = zend_string_init_interned("FLAG_NO_ZOOM", sizeof("FLAG_NO_ZOOM") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_NO_ZOOM_name, &const_FLAG_NO_ZOOM_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_NO_ZOOM_name);

	zval const_FLAG_NO_ROTATE_value;
	ZVAL_LONG(&const_FLAG_NO_ROTATE_value, 16);
	zend_string *const_FLAG_NO_ROTATE_name = zend_string_init_interned("FLAG_NO_ROTATE", sizeof("FLAG_NO_ROTATE") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_NO_ROTATE_name, &const_FLAG_NO_ROTATE_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_NO_ROTATE_name);

	zval const_FLAG_NO_VIEW_value;
	ZVAL_LONG(&const_FLAG_NO_VIEW_value, 32);
	zend_string *const_FLAG_NO_VIEW_name = zend_string_init_interned("FLAG_NO_VIEW", sizeof("FLAG_NO_VIEW") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_NO_VIEW_name, &const_FLAG_NO_VIEW_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_NO_VIEW_name);

	zval const_FLAG_READ_ONLY_value;
	ZVAL_LONG(&const_FLAG_READ_ONLY_value, 64);
	zend_string *const_FLAG_READ_ONLY_name = zend_string_init_interned("FLAG_READ_ONLY", sizeof("FLAG_READ_ONLY") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_READ_ONLY_name, &const_FLAG_READ_ONLY_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_READ_ONLY_name);

	zval const_FLAG_LOCKED_value;
	ZVAL_LONG(&const_FLAG_LOCKED_value, 128);
	zend_string *const_FLAG_LOCKED_name = zend_string_init_interned("FLAG_LOCKED", sizeof("FLAG_LOCKED") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_LOCKED_name, &const_FLAG_LOCKED_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_LOCKED_name);

	zval const_FLAG_TOGGLE_NO_VIEW_value;
	ZVAL_LONG(&const_FLAG_TOGGLE_NO_VIEW_value, 256);
	zend_string *const_FLAG_TOGGLE_NO_VIEW_name = zend_string_init_interned("FLAG_TOGGLE_NO_VIEW", sizeof("FLAG_TOGGLE_NO_VIEW") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_TOGGLE_NO_VIEW_name, &const_FLAG_TOGGLE_NO_VIEW_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_TOGGLE_NO_VIEW_name);

	zval const_APPEARANCE_NORMAL_value;
	ZVAL_LONG(&const_APPEARANCE_NORMAL_value, 0);
	zend_string *const_APPEARANCE_NORMAL_name = zend_string_init_interned("APPEARANCE_NORMAL", sizeof("APPEARANCE_NORMAL") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_APPEARANCE_NORMAL_name, &const_APPEARANCE_NORMAL_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_APPEARANCE_NORMAL_name);

	zval const_APPEARANCE_ROLLOVER_value;
	ZVAL_LONG(&const_APPEARANCE_ROLLOVER_value, 1);
	zend_string *const_APPEARANCE_ROLLOVER_name = zend_string_init_interned("APPEARANCE_ROLLOVER", sizeof("APPEARANCE_ROLLOVER") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_APPEARANCE_ROLLOVER_name, &const_APPEARANCE_ROLLOVER_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_APPEARANCE_ROLLOVER_name);

	zval const_APPEARANCE_DOWN_value;
	ZVAL_LONG(&const_APPEARANCE_DOWN_value, 2);
	zend_string *const_APPEARANCE_DOWN_name = zend_string_init_interned("APPEARANCE_DOWN", sizeof("APPEARANCE_DOWN") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_APPEARANCE_DOWN_name, &const_APPEARANCE_DOWN_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_APPEARANCE_DOWN_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Attachment(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Attachment", class_Pdfium_Attachment_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_PageMode(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("Pdfium\\PageMode", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "Unknown", NULL);

	zend_enum_add_case_cstr(class_entry, "UseNone", NULL);

	zend_enum_add_case_cstr(class_entry, "UseOutlines", NULL);

	zend_enum_add_case_cstr(class_entry, "UseThumbs", NULL);

	zend_enum_add_case_cstr(class_entry, "FullScreen", NULL);

	zend_enum_add_case_cstr(class_entry, "UseOC", NULL);

	zend_enum_add_case_cstr(class_entry, "UseAttachments", NULL);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_FormType(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("Pdfium\\FormType", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "None", NULL);

	zend_enum_add_case_cstr(class_entry, "AcroForm", NULL);

	zend_enum_add_case_cstr(class_entry, "XfaFull", NULL);

	zend_enum_add_case_cstr(class_entry, "XfaForeground", NULL);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_FormFieldType(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("Pdfium\\FormFieldType", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "Unknown", NULL);

	zend_enum_add_case_cstr(class_entry, "PushButton", NULL);

	zend_enum_add_case_cstr(class_entry, "Checkbox", NULL);

	zend_enum_add_case_cstr(class_entry, "RadioButton", NULL);

	zend_enum_add_case_cstr(class_entry, "ComboBox", NULL);

	zend_enum_add_case_cstr(class_entry, "ListBox", NULL);

	zend_enum_add_case_cstr(class_entry, "Text", NULL);

	zend_enum_add_case_cstr(class_entry, "Signature", NULL);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_FieldEvent(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("Pdfium\\FieldEvent", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "Keystroke", NULL);

	zend_enum_add_case_cstr(class_entry, "Format", NULL);

	zend_enum_add_case_cstr(class_entry, "Validate", NULL);

	zend_enum_add_case_cstr(class_entry, "Calculate", NULL);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_FormField(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "FormField", class_Pdfium_FormField_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_TextPage(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "TextPage", class_Pdfium_TextPage_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_PageIterator(zend_class_entry *class_entry_Iterator)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "PageIterator", class_Pdfium_PageIterator_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif
	zend_class_implements(class_entry, 1, class_entry_Iterator);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_RenderTarget(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("Pdfium\\RenderTarget", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "Screen", NULL);

	zend_enum_add_case_cstr(class_entry, "Print", NULL);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_BitmapFormat(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("Pdfium\\BitmapFormat", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "Gray", NULL);

	zend_enum_add_case_cstr(class_entry, "Bgr", NULL);

	zend_enum_add_case_cstr(class_entry, "Bgrx", NULL);

	zend_enum_add_case_cstr(class_entry, "Bgra", NULL);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Bitmap(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Bitmap", class_Pdfium_Bitmap_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_LineJoin(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("Pdfium\\LineJoin", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "Miter", NULL);

	zend_enum_add_case_cstr(class_entry, "Round", NULL);

	zend_enum_add_case_cstr(class_entry, "Bevel", NULL);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_LineCap(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("Pdfium\\LineCap", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "Butt", NULL);

	zend_enum_add_case_cstr(class_entry, "Round", NULL);

	zend_enum_add_case_cstr(class_entry, "ProjectingSquare", NULL);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_FillMode(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("Pdfium\\FillMode", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "None", NULL);

	zend_enum_add_case_cstr(class_entry, "Alternate", NULL);

	zend_enum_add_case_cstr(class_entry, "Winding", NULL);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_PathSegmentType(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("Pdfium\\PathSegmentType", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "MoveTo", NULL);

	zend_enum_add_case_cstr(class_entry, "LineTo", NULL);

	zend_enum_add_case_cstr(class_entry, "BezierTo", NULL);

	zend_enum_add_case_cstr(class_entry, "Unknown", NULL);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_PathSegment(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "PathSegment", class_Pdfium_PathSegment_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_type_default_value;
	ZVAL_UNDEF(&property_type_default_value);
	zend_string *property_type_name = zend_string_init("type", sizeof("type") - 1, 1);
	zend_string *property_type_class_Pdfium_PathSegmentType = zend_string_init("Pdfium\\PathSegmentType", sizeof("Pdfium\\PathSegmentType")-1, 1);
	zend_declare_typed_property(class_entry, property_type_name, &property_type_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_type_class_Pdfium_PathSegmentType, 0, 0));
	zend_string_release(property_type_name);

	zval property_point_default_value;
	ZVAL_UNDEF(&property_point_default_value);
	zend_string *property_point_name = zend_string_init("point", sizeof("point") - 1, 1);
	zend_string *property_point_class_Pdfium_Point = zend_string_init("Pdfium\\Point", sizeof("Pdfium\\Point")-1, 1);
	zend_declare_typed_property(class_entry, property_point_name, &property_point_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_point_class_Pdfium_Point, 0, 0));
	zend_string_release(property_point_name);

	zval property_control1_default_value;
	ZVAL_UNDEF(&property_control1_default_value);
	zend_string *property_control1_name = zend_string_init("control1", sizeof("control1") - 1, 1);
	zend_string *property_control1_class_Pdfium_Point = zend_string_init("Pdfium\\Point", sizeof("Pdfium\\Point")-1, 1);
	zend_declare_typed_property(class_entry, property_control1_name, &property_control1_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_control1_class_Pdfium_Point, 0, MAY_BE_NULL));
	zend_string_release(property_control1_name);

	zval property_control2_default_value;
	ZVAL_UNDEF(&property_control2_default_value);
	zend_string *property_control2_name = zend_string_init("control2", sizeof("control2") - 1, 1);
	zend_string *property_control2_class_Pdfium_Point = zend_string_init("Pdfium\\Point", sizeof("Pdfium\\Point")-1, 1);
	zend_declare_typed_property(class_entry, property_control2_name, &property_control2_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_control2_class_Pdfium_Point, 0, MAY_BE_NULL));
	zend_string_release(property_control2_name);

	zval property_closes_default_value;
	ZVAL_UNDEF(&property_closes_default_value);
	zend_string *property_closes_name = zend_string_init("closes", sizeof("closes") - 1, 1);
	zend_declare_typed_property(class_entry, property_closes_name, &property_closes_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_closes_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_ColorSpace(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("Pdfium\\ColorSpace", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "Unknown", NULL);

	zend_enum_add_case_cstr(class_entry, "DeviceGray", NULL);

	zend_enum_add_case_cstr(class_entry, "DeviceRgb", NULL);

	zend_enum_add_case_cstr(class_entry, "DeviceCmyk", NULL);

	zend_enum_add_case_cstr(class_entry, "CalGray", NULL);

	zend_enum_add_case_cstr(class_entry, "CalRgb", NULL);

	zend_enum_add_case_cstr(class_entry, "Lab", NULL);

	zend_enum_add_case_cstr(class_entry, "IccBased", NULL);

	zend_enum_add_case_cstr(class_entry, "Separation", NULL);

	zend_enum_add_case_cstr(class_entry, "DeviceN", NULL);

	zend_enum_add_case_cstr(class_entry, "Indexed", NULL);

	zend_enum_add_case_cstr(class_entry, "Pattern", NULL);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_ImageMetadata(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "ImageMetadata", class_Pdfium_ImageMetadata_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_width_default_value;
	ZVAL_UNDEF(&property_width_default_value);
	zend_string *property_width_name = zend_string_init("width", sizeof("width") - 1, 1);
	zend_declare_typed_property(class_entry, property_width_name, &property_width_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG));
	zend_string_release(property_width_name);

	zval property_height_default_value;
	ZVAL_UNDEF(&property_height_default_value);
	zend_string *property_height_name = zend_string_init("height", sizeof("height") - 1, 1);
	zend_declare_typed_property(class_entry, property_height_name, &property_height_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG));
	zend_string_release(property_height_name);

	zval property_horizontalDpi_default_value;
	ZVAL_UNDEF(&property_horizontalDpi_default_value);
	zend_string *property_horizontalDpi_name = zend_string_init("horizontalDpi", sizeof("horizontalDpi") - 1, 1);
	zend_declare_typed_property(class_entry, property_horizontalDpi_name, &property_horizontalDpi_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_horizontalDpi_name);

	zval property_verticalDpi_default_value;
	ZVAL_UNDEF(&property_verticalDpi_default_value);
	zend_string *property_verticalDpi_name = zend_string_init("verticalDpi", sizeof("verticalDpi") - 1, 1);
	zend_declare_typed_property(class_entry, property_verticalDpi_name, &property_verticalDpi_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_verticalDpi_name);

	zval property_bitsPerPixel_default_value;
	ZVAL_UNDEF(&property_bitsPerPixel_default_value);
	zend_string *property_bitsPerPixel_name = zend_string_init("bitsPerPixel", sizeof("bitsPerPixel") - 1, 1);
	zend_declare_typed_property(class_entry, property_bitsPerPixel_name, &property_bitsPerPixel_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG|MAY_BE_NULL));
	zend_string_release(property_bitsPerPixel_name);

	zval property_colorSpace_default_value;
	ZVAL_UNDEF(&property_colorSpace_default_value);
	zend_string *property_colorSpace_name = zend_string_init("colorSpace", sizeof("colorSpace") - 1, 1);
	zend_string *property_colorSpace_class_Pdfium_ColorSpace = zend_string_init("Pdfium\\ColorSpace", sizeof("Pdfium\\ColorSpace")-1, 1);
	zend_declare_typed_property(class_entry, property_colorSpace_name, &property_colorSpace_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_colorSpace_class_Pdfium_ColorSpace, 0, 0));
	zend_string_release(property_colorSpace_name);

	zval property_markedContentId_default_value;
	ZVAL_UNDEF(&property_markedContentId_default_value);
	zend_string *property_markedContentId_name = zend_string_init("markedContentId", sizeof("markedContentId") - 1, 1);
	zend_declare_typed_property(class_entry, property_markedContentId_name, &property_markedContentId_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG|MAY_BE_NULL));
	zend_string_release(property_markedContentId_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_BlendMode(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("Pdfium\\BlendMode", IS_STRING, NULL);

	zval enum_case_Normal_value;
	zend_string *enum_case_Normal_value_str = zend_string_init("Normal", strlen("Normal"), 1);
	ZVAL_STR(&enum_case_Normal_value, enum_case_Normal_value_str);
	zend_enum_add_case_cstr(class_entry, "Normal", &enum_case_Normal_value);

	zval enum_case_Multiply_value;
	zend_string *enum_case_Multiply_value_str = zend_string_init("Multiply", strlen("Multiply"), 1);
	ZVAL_STR(&enum_case_Multiply_value, enum_case_Multiply_value_str);
	zend_enum_add_case_cstr(class_entry, "Multiply", &enum_case_Multiply_value);

	zval enum_case_Screen_value;
	zend_string *enum_case_Screen_value_str = zend_string_init("Screen", strlen("Screen"), 1);
	ZVAL_STR(&enum_case_Screen_value, enum_case_Screen_value_str);
	zend_enum_add_case_cstr(class_entry, "Screen", &enum_case_Screen_value);

	zval enum_case_Overlay_value;
	zend_string *enum_case_Overlay_value_str = zend_string_init("Overlay", strlen("Overlay"), 1);
	ZVAL_STR(&enum_case_Overlay_value, enum_case_Overlay_value_str);
	zend_enum_add_case_cstr(class_entry, "Overlay", &enum_case_Overlay_value);

	zval enum_case_Darken_value;
	zend_string *enum_case_Darken_value_str = zend_string_init("Darken", strlen("Darken"), 1);
	ZVAL_STR(&enum_case_Darken_value, enum_case_Darken_value_str);
	zend_enum_add_case_cstr(class_entry, "Darken", &enum_case_Darken_value);

	zval enum_case_Lighten_value;
	zend_string *enum_case_Lighten_value_str = zend_string_init("Lighten", strlen("Lighten"), 1);
	ZVAL_STR(&enum_case_Lighten_value, enum_case_Lighten_value_str);
	zend_enum_add_case_cstr(class_entry, "Lighten", &enum_case_Lighten_value);

	zval enum_case_ColorDodge_value;
	zend_string *enum_case_ColorDodge_value_str = zend_string_init("ColorDodge", strlen("ColorDodge"), 1);
	ZVAL_STR(&enum_case_ColorDodge_value, enum_case_ColorDodge_value_str);
	zend_enum_add_case_cstr(class_entry, "ColorDodge", &enum_case_ColorDodge_value);

	zval enum_case_ColorBurn_value;
	zend_string *enum_case_ColorBurn_value_str = zend_string_init("ColorBurn", strlen("ColorBurn"), 1);
	ZVAL_STR(&enum_case_ColorBurn_value, enum_case_ColorBurn_value_str);
	zend_enum_add_case_cstr(class_entry, "ColorBurn", &enum_case_ColorBurn_value);

	zval enum_case_HardLight_value;
	zend_string *enum_case_HardLight_value_str = zend_string_init("HardLight", strlen("HardLight"), 1);
	ZVAL_STR(&enum_case_HardLight_value, enum_case_HardLight_value_str);
	zend_enum_add_case_cstr(class_entry, "HardLight", &enum_case_HardLight_value);

	zval enum_case_SoftLight_value;
	zend_string *enum_case_SoftLight_value_str = zend_string_init("SoftLight", strlen("SoftLight"), 1);
	ZVAL_STR(&enum_case_SoftLight_value, enum_case_SoftLight_value_str);
	zend_enum_add_case_cstr(class_entry, "SoftLight", &enum_case_SoftLight_value);

	zval enum_case_Difference_value;
	zend_string *enum_case_Difference_value_str = zend_string_init("Difference", strlen("Difference"), 1);
	ZVAL_STR(&enum_case_Difference_value, enum_case_Difference_value_str);
	zend_enum_add_case_cstr(class_entry, "Difference", &enum_case_Difference_value);

	zval enum_case_Exclusion_value;
	zend_string *enum_case_Exclusion_value_str = zend_string_init("Exclusion", strlen("Exclusion"), 1);
	ZVAL_STR(&enum_case_Exclusion_value, enum_case_Exclusion_value_str);
	zend_enum_add_case_cstr(class_entry, "Exclusion", &enum_case_Exclusion_value);

	zval enum_case_Hue_value;
	zend_string *enum_case_Hue_value_str = zend_string_init("Hue", strlen("Hue"), 1);
	ZVAL_STR(&enum_case_Hue_value, enum_case_Hue_value_str);
	zend_enum_add_case_cstr(class_entry, "Hue", &enum_case_Hue_value);

	zval enum_case_Saturation_value;
	zend_string *enum_case_Saturation_value_str = zend_string_init("Saturation", strlen("Saturation"), 1);
	ZVAL_STR(&enum_case_Saturation_value, enum_case_Saturation_value_str);
	zend_enum_add_case_cstr(class_entry, "Saturation", &enum_case_Saturation_value);

	zval enum_case_Color_value;
	zend_string *enum_case_Color_value_str = zend_string_init("Color", strlen("Color"), 1);
	ZVAL_STR(&enum_case_Color_value, enum_case_Color_value_str);
	zend_enum_add_case_cstr(class_entry, "Color", &enum_case_Color_value);

	zval enum_case_Luminosity_value;
	zend_string *enum_case_Luminosity_value_str = zend_string_init("Luminosity", strlen("Luminosity"), 1);
	ZVAL_STR(&enum_case_Luminosity_value, enum_case_Luminosity_value_str);
	zend_enum_add_case_cstr(class_entry, "Luminosity", &enum_case_Luminosity_value);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_PageObject(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "PageObject", class_Pdfium_PageObject_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_ABSTRACT|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_ABSTRACT|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_TextRenderMode(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("Pdfium\\TextRenderMode", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "Unknown", NULL);

	zend_enum_add_case_cstr(class_entry, "Fill", NULL);

	zend_enum_add_case_cstr(class_entry, "Stroke", NULL);

	zend_enum_add_case_cstr(class_entry, "FillStroke", NULL);

	zend_enum_add_case_cstr(class_entry, "Invisible", NULL);

	zend_enum_add_case_cstr(class_entry, "FillClip", NULL);

	zend_enum_add_case_cstr(class_entry, "StrokeClip", NULL);

	zend_enum_add_case_cstr(class_entry, "FillStrokeClip", NULL);

	zend_enum_add_case_cstr(class_entry, "Clip", NULL);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_TextObject(zend_class_entry *class_entry_Pdfium_PageObject)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "TextObject", class_Pdfium_TextObject_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, class_entry_Pdfium_PageObject, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, class_entry_Pdfium_PageObject);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_FontType(void)
{
	zend_class_entry *class_entry = zend_register_internal_enum("Pdfium\\FontType", IS_UNDEF, NULL);

	zend_enum_add_case_cstr(class_entry, "Type1", NULL);

	zend_enum_add_case_cstr(class_entry, "TrueType", NULL);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Font(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Font", class_Pdfium_Font_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	zval const_FLAG_FIXED_PITCH_value;
	ZVAL_LONG(&const_FLAG_FIXED_PITCH_value, 1);
	zend_string *const_FLAG_FIXED_PITCH_name = zend_string_init_interned("FLAG_FIXED_PITCH", sizeof("FLAG_FIXED_PITCH") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_FIXED_PITCH_name, &const_FLAG_FIXED_PITCH_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_FIXED_PITCH_name);

	zval const_FLAG_SERIF_value;
	ZVAL_LONG(&const_FLAG_SERIF_value, 2);
	zend_string *const_FLAG_SERIF_name = zend_string_init_interned("FLAG_SERIF", sizeof("FLAG_SERIF") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_SERIF_name, &const_FLAG_SERIF_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_SERIF_name);

	zval const_FLAG_SYMBOLIC_value;
	ZVAL_LONG(&const_FLAG_SYMBOLIC_value, 4);
	zend_string *const_FLAG_SYMBOLIC_name = zend_string_init_interned("FLAG_SYMBOLIC", sizeof("FLAG_SYMBOLIC") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_SYMBOLIC_name, &const_FLAG_SYMBOLIC_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_SYMBOLIC_name);

	zval const_FLAG_SCRIPT_value;
	ZVAL_LONG(&const_FLAG_SCRIPT_value, 8);
	zend_string *const_FLAG_SCRIPT_name = zend_string_init_interned("FLAG_SCRIPT", sizeof("FLAG_SCRIPT") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_SCRIPT_name, &const_FLAG_SCRIPT_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_SCRIPT_name);

	zval const_FLAG_NONSYMBOLIC_value;
	ZVAL_LONG(&const_FLAG_NONSYMBOLIC_value, 32);
	zend_string *const_FLAG_NONSYMBOLIC_name = zend_string_init_interned("FLAG_NONSYMBOLIC", sizeof("FLAG_NONSYMBOLIC") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_NONSYMBOLIC_name, &const_FLAG_NONSYMBOLIC_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_NONSYMBOLIC_name);

	zval const_FLAG_ITALIC_value;
	ZVAL_LONG(&const_FLAG_ITALIC_value, 64);
	zend_string *const_FLAG_ITALIC_name = zend_string_init_interned("FLAG_ITALIC", sizeof("FLAG_ITALIC") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_ITALIC_name, &const_FLAG_ITALIC_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_ITALIC_name);

	zval const_FLAG_ALL_CAP_value;
	ZVAL_LONG(&const_FLAG_ALL_CAP_value, 65536);
	zend_string *const_FLAG_ALL_CAP_name = zend_string_init_interned("FLAG_ALL_CAP", sizeof("FLAG_ALL_CAP") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_ALL_CAP_name, &const_FLAG_ALL_CAP_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_ALL_CAP_name);

	zval const_FLAG_SMALL_CAP_value;
	ZVAL_LONG(&const_FLAG_SMALL_CAP_value, 131072);
	zend_string *const_FLAG_SMALL_CAP_name = zend_string_init_interned("FLAG_SMALL_CAP", sizeof("FLAG_SMALL_CAP") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_SMALL_CAP_name, &const_FLAG_SMALL_CAP_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_SMALL_CAP_name);

	zval const_FLAG_FORCE_BOLD_value;
	ZVAL_LONG(&const_FLAG_FORCE_BOLD_value, 262144);
	zend_string *const_FLAG_FORCE_BOLD_name = zend_string_init_interned("FLAG_FORCE_BOLD", sizeof("FLAG_FORCE_BOLD") - 1, 1);
	zend_declare_class_constant_ex(class_entry, const_FLAG_FORCE_BOLD_name, &const_FLAG_FORCE_BOLD_value, ZEND_ACC_PUBLIC, NULL);
	zend_string_release(const_FLAG_FORCE_BOLD_name);

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_PathObject(zend_class_entry *class_entry_Pdfium_PageObject)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "PathObject", class_Pdfium_PathObject_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, class_entry_Pdfium_PageObject, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, class_entry_Pdfium_PageObject);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_ImageObject(zend_class_entry *class_entry_Pdfium_PageObject)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "ImageObject", class_Pdfium_ImageObject_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, class_entry_Pdfium_PageObject, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, class_entry_Pdfium_PageObject);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_ShadingObject(zend_class_entry *class_entry_Pdfium_PageObject)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "ShadingObject", NULL);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, class_entry_Pdfium_PageObject, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, class_entry_Pdfium_PageObject);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_UnknownObject(zend_class_entry *class_entry_Pdfium_PageObject)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "UnknownObject", NULL);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, class_entry_Pdfium_PageObject, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, class_entry_Pdfium_PageObject);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_FormXObject(zend_class_entry *class_entry_Pdfium_PageObject)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "FormXObject", class_Pdfium_FormXObject_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, class_entry_Pdfium_PageObject, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, class_entry_Pdfium_PageObject);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_PageXObject(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "PageXObject", class_Pdfium_PageXObject_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}
