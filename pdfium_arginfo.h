/* This is a generated file, edit the .stub.php file instead.
 * Stub hash: 7ea1f9d432ba8da742abd17b006a696af532dbf4 */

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

#define arginfo_class_Pdfium_Document_namedDestinations arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Document_namedDestination, 0, 1, Pdfium\\Destination, 1)
	ZEND_ARG_TYPE_INFO(0, name, IS_STRING, 0)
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

#define arginfo_class_Pdfium_Char___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_TextRun___construct arginfo_class_Pdfium_Document___construct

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

#define arginfo_class_Pdfium_NamedDestination___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_Action___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_JavaScript___construct arginfo_class_Pdfium_Document___construct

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

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_text, 0, 0, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_render, 0, 0, Pdfium\\Bitmap, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, dpi, IS_DOUBLE, 1, "null")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, region, Pdfium\\Rect, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, transparent, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, annotations, _IS_BOOL, 0, "true")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, grayscale, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, rotation, IS_LONG, 0, "0")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, background, Pdfium\\Color, 1, "null")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, target, Pdfium\\RenderTarget, 0, "Pdfium\\RenderTarget::Screen")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, forms, _IS_BOOL, 1, "null")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, format, Pdfium\\BitmapFormat, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, maxWidth, IS_LONG, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, maxHeight, IS_LONG, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_textPage, 0, 0, Pdfium\\TextPage, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Page_links arginfo_class_Pdfium_Document_trailerEnds

#define arginfo_class_Pdfium_Page_annotationCount arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_Page_annotations arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_annotation, 0, 1, Pdfium\\Annotation, 0)
	ZEND_ARG_TYPE_INFO(0, index, IS_LONG, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Page_addAnnotation, 0, 2, Pdfium\\Annotation, 0)
	ZEND_ARG_TYPE_INFO(0, type, IS_STRING, 0)
	ZEND_ARG_OBJ_INFO(0, rect, Pdfium\\Rect, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Page_removeAnnotation arginfo_class_Pdfium_Document_deleteAttachment

#define arginfo_class_Pdfium_Page_formFields arginfo_class_Pdfium_Document_trailerEnds

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_flatten, 0, 0, _IS_BOOL, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, forPrint, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_stamp, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, xObject, Pdfium\\PageXObject, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, x, IS_DOUBLE, 0, "0.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, y, IS_DOUBLE, 0, "0.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, scale, IS_DOUBLE, 0, "1.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, rotation, IS_DOUBLE, 0, "0.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, under, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_drawText, 0, 3, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, text, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, size, IS_DOUBLE, 0, "12.0")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, color, Pdfium\\Color, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, font, IS_STRING, 0, "\'Helvetica\'")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, fontFile, IS_STRING, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, rotation, IS_DOUBLE, 0, "0.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, invisible, _IS_BOOL, 0, "false")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, under, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_measureText, 0, 1, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, text, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, size, IS_DOUBLE, 0, "12.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, font, IS_STRING, 0, "\'Helvetica\'")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, fontFile, IS_STRING, 1, "null")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_drawRect, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, rect, Pdfium\\Rect, 0)
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, fill, Pdfium\\Color, 1, "null")
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, stroke, Pdfium\\Color, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, strokeWidth, IS_DOUBLE, 0, "1.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, under, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_drawImage, 0, 3, IS_VOID, 0)
	ZEND_ARG_OBJ_TYPE_MASK(0, image, Pdfium\\Bitmap, MAY_BE_STRING, NULL)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, width, IS_DOUBLE, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, height, IS_DOUBLE, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, rotation, IS_DOUBLE, 0, "0.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, under, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Page_drawLine, 0, 4, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, x1, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y1, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, x2, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y2, IS_DOUBLE, 0)
	ZEND_ARG_OBJ_INFO_WITH_DEFAULT_VALUE(0, color, Pdfium\\Color, 1, "null")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, width, IS_DOUBLE, 0, "1.0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, under, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Page_images arginfo_class_Pdfium_Document_trailerEnds

#define arginfo_class_Pdfium_Page_fonts arginfo_class_Pdfium_Document_trailerEnds

#define arginfo_class_Pdfium_Annotation___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_Annotation_index arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_Annotation_type arginfo_class_Pdfium_Page_text

#define arginfo_class_Pdfium_Annotation_rect arginfo_class_Pdfium_Page_mediaBox

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_setRect, 0, 1, IS_VOID, 0)
	ZEND_ARG_OBJ_INFO(0, rect, Pdfium\\Rect, 0)
ZEND_END_ARG_INFO()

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

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_hasKey, 0, 1, _IS_BOOL, 0)
	ZEND_ARG_TYPE_INFO(0, key, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_valueType, 0, 1, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO(0, key, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_stringValue, 0, 1, IS_STRING, 1)
	ZEND_ARG_TYPE_INFO(0, key, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_numberValue, 0, 1, IS_DOUBLE, 1)
	ZEND_ARG_TYPE_INFO(0, key, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Annotation_linkedAnnotation, 0, 1, Pdfium\\Annotation, 1)
	ZEND_ARG_TYPE_INFO(0, key, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Annotation_setStringValue, 0, 2, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, key, IS_STRING, 0)
	ZEND_ARG_TYPE_INFO(0, value, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Annotation_clearAppearance arginfo_class_Pdfium_Annotation_removeInkStrokes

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

#define arginfo_class_Pdfium_Attachment_name arginfo_class_Pdfium_Page_text

#define arginfo_class_Pdfium_Attachment_contents arginfo_class_Pdfium_Document_language

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Attachment_metadata, 0, 0, Pdfium\\AttachmentMetadata, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Attachment_setContents, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, contents, IS_STRING, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Attachment_setDescription, 0, 1, IS_VOID, 0)
	ZEND_ARG_TYPE_INFO(0, description, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Attachment_hasKey arginfo_class_Pdfium_Annotation_hasKey

#define arginfo_class_Pdfium_Attachment_valueType arginfo_class_Pdfium_Annotation_valueType

#define arginfo_class_Pdfium_Attachment_stringValue arginfo_class_Pdfium_Annotation_stringValue

#define arginfo_class_Pdfium_Attachment_setStringValue arginfo_class_Pdfium_Annotation_setStringValue

#define arginfo_class_Pdfium_FormField___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_FormField_name arginfo_class_Pdfium_Page_text

#define arginfo_class_Pdfium_FormField_alternateName arginfo_class_Pdfium_Document_language

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_FormField_type, 0, 0, Pdfium\\FormFieldType, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_FormField_value arginfo_class_Pdfium_Page_text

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

#define arginfo_class_Pdfium_TextPage_text arginfo_class_Pdfium_Page_text

#define arginfo_class_Pdfium_TextPage_charCount arginfo_class_Pdfium_Document_pageCount

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_TextPage_chars, 0, 0, IS_ARRAY, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, start, IS_LONG, 0, "0")
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, length, IS_LONG, 1, "null")
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_TextPage_runs arginfo_class_Pdfium_Document_trailerEnds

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

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Bitmap_fromPngString, 0, 1, Pdfium\\Bitmap, 0)
	ZEND_ARG_TYPE_INFO(0, bytes, IS_STRING, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Bitmap_fromJpegString arginfo_class_Pdfium_Bitmap_fromPngString

#define arginfo_class_Pdfium_Bitmap_width arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_Bitmap_height arginfo_class_Pdfium_Document_pageCount

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Bitmap_format, 0, 0, Pdfium\\BitmapFormat, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Bitmap_stride arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_Bitmap_pixels arginfo_class_Pdfium_Page_text

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_Bitmap_toPage, 0, 2, Pdfium\\Point, 1)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_class_Pdfium_Bitmap_toPixel, 0, 2, IS_ARRAY, 1)
	ZEND_ARG_TYPE_INFO(0, x, IS_DOUBLE, 0)
	ZEND_ARG_TYPE_INFO(0, y, IS_DOUBLE, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_Bitmap_toPng arginfo_class_Pdfium_Page_text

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

#define arginfo_class_Pdfium_ImageMetadata___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_Font___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_PageXObject___construct arginfo_class_Pdfium_Document___construct

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_PageXObject_fromPage, 0, 3, Pdfium\\PageXObject, 0)
	ZEND_ARG_OBJ_INFO(0, document, Pdfium\\Document, 0)
	ZEND_ARG_OBJ_INFO(0, source, Pdfium\\Document, 0)
	ZEND_ARG_TYPE_INFO(0, index, IS_LONG, 0)
	ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, removeSecurity, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PageImage___construct arginfo_class_Pdfium_Document___construct

#define arginfo_class_Pdfium_PageImage_bounds arginfo_class_Pdfium_Page_boundingBox

#define arginfo_class_Pdfium_PageImage_pixelWidth arginfo_class_Pdfium_Document_pageCount

#define arginfo_class_Pdfium_PageImage_pixelHeight arginfo_class_Pdfium_Document_pageCount

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_PageImage_metadata, 0, 0, Pdfium\\ImageMetadata, 0)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PageImage_filters arginfo_class_Pdfium_Document_trailerEnds

#define arginfo_class_Pdfium_PageImage_rawData arginfo_class_Pdfium_Document_language

ZEND_BEGIN_ARG_WITH_RETURN_OBJ_INFO_EX(arginfo_class_Pdfium_PageImage_bitmap, 0, 0, Pdfium\\Bitmap, 1)
ZEND_END_ARG_INFO()

#define arginfo_class_Pdfium_PageImage_renderedBitmap arginfo_class_Pdfium_PageImage_bitmap

ZEND_METHOD(Pdfium_Document, __construct);
ZEND_METHOD(Pdfium_Document, fromFile);
ZEND_METHOD(Pdfium_Document, create);
ZEND_METHOD(Pdfium_Document, fromString);
ZEND_METHOD(Pdfium_Document, pageCount);
ZEND_METHOD(Pdfium_Document, pageLabel);
ZEND_METHOD(Pdfium_Document, pageSize);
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
ZEND_METHOD(Pdfium_Document, namedDestinations);
ZEND_METHOD(Pdfium_Document, namedDestination);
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
ZEND_METHOD(Pdfium_Rect, __construct);
ZEND_METHOD(Pdfium_Color, __construct);
ZEND_METHOD(Pdfium_Quad, __construct);
ZEND_METHOD(Pdfium_Point, __construct);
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
ZEND_METHOD(Pdfium_Page, text);
ZEND_METHOD(Pdfium_Page, render);
ZEND_METHOD(Pdfium_Page, textPage);
ZEND_METHOD(Pdfium_Page, links);
ZEND_METHOD(Pdfium_Page, annotationCount);
ZEND_METHOD(Pdfium_Page, annotations);
ZEND_METHOD(Pdfium_Page, annotation);
ZEND_METHOD(Pdfium_Page, addAnnotation);
ZEND_METHOD(Pdfium_Page, removeAnnotation);
ZEND_METHOD(Pdfium_Page, formFields);
ZEND_METHOD(Pdfium_Page, flatten);
ZEND_METHOD(Pdfium_Page, stamp);
ZEND_METHOD(Pdfium_Page, drawText);
ZEND_METHOD(Pdfium_Page, measureText);
ZEND_METHOD(Pdfium_Page, drawRect);
ZEND_METHOD(Pdfium_Page, drawImage);
ZEND_METHOD(Pdfium_Page, drawLine);
ZEND_METHOD(Pdfium_Page, images);
ZEND_METHOD(Pdfium_Page, fonts);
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
ZEND_METHOD(Pdfium_Annotation, clearAppearance);
ZEND_METHOD(Pdfium_Annotation, link);
ZEND_METHOD(Pdfium_Annotation, setUri);
ZEND_METHOD(Pdfium_Annotation, attachment);
ZEND_METHOD(Pdfium_Annotation, setAttachment);
ZEND_METHOD(Pdfium_Annotation, remove);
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
ZEND_METHOD(Pdfium_TextPage, text);
ZEND_METHOD(Pdfium_TextPage, charCount);
ZEND_METHOD(Pdfium_TextPage, chars);
ZEND_METHOD(Pdfium_TextPage, runs);
ZEND_METHOD(Pdfium_TextPage, textIn);
ZEND_METHOD(Pdfium_TextPage, textInEach);
ZEND_METHOD(Pdfium_TextPage, search);
ZEND_METHOD(Pdfium_TextPage, webLinks);
ZEND_METHOD(Pdfium_PageIterator, current);
ZEND_METHOD(Pdfium_PageIterator, key);
ZEND_METHOD(Pdfium_PageIterator, next);
ZEND_METHOD(Pdfium_PageIterator, rewind);
ZEND_METHOD(Pdfium_PageIterator, valid);
ZEND_METHOD(Pdfium_Bitmap, fromPngString);
ZEND_METHOD(Pdfium_Bitmap, fromJpegString);
ZEND_METHOD(Pdfium_Bitmap, width);
ZEND_METHOD(Pdfium_Bitmap, height);
ZEND_METHOD(Pdfium_Bitmap, format);
ZEND_METHOD(Pdfium_Bitmap, stride);
ZEND_METHOD(Pdfium_Bitmap, pixels);
ZEND_METHOD(Pdfium_Bitmap, toPage);
ZEND_METHOD(Pdfium_Bitmap, toPixel);
ZEND_METHOD(Pdfium_Bitmap, toPng);
ZEND_METHOD(Pdfium_Bitmap, toJpeg);
ZEND_METHOD(Pdfium_Bitmap, savePng);
ZEND_METHOD(Pdfium_Bitmap, saveJpeg);
ZEND_METHOD(Pdfium_PageXObject, fromPage);
ZEND_METHOD(Pdfium_PageImage, bounds);
ZEND_METHOD(Pdfium_PageImage, pixelWidth);
ZEND_METHOD(Pdfium_PageImage, pixelHeight);
ZEND_METHOD(Pdfium_PageImage, metadata);
ZEND_METHOD(Pdfium_PageImage, filters);
ZEND_METHOD(Pdfium_PageImage, rawData);
ZEND_METHOD(Pdfium_PageImage, bitmap);
ZEND_METHOD(Pdfium_PageImage, renderedBitmap);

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
	ZEND_ME(Pdfium_Document, namedDestinations, arginfo_class_Pdfium_Document_namedDestinations, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Document, namedDestination, arginfo_class_Pdfium_Document_namedDestination, ZEND_ACC_PUBLIC)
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
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Metadata___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Metadata___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_AttachmentMetadata_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_AttachmentMetadata___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_AttachmentMetadata___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Signature_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Signature___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Signature___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Permissions_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Permissions___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Permissions___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Size_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Size___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Size___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_FormFieldOption_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_FormFieldOption___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_FormFieldOption___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_FormFieldFlags_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_FormFieldFlags___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_FormFieldFlags___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_XfaPacket_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_XfaPacket___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_XfaPacket___construct, ZEND_ACC_PRIVATE)
#endif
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

static const zend_function_entry class_Pdfium_Char_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Char___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Char___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_TextRun_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_TextRun___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_TextRun___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_TextMatch_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_TextMatch___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_TextMatch___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_WebLink_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_WebLink___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_WebLink___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Bookmark_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Bookmark___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Bookmark___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Link_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Link___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Link___construct, ZEND_ACC_PRIVATE)
#endif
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
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Border___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Border___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Destination_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Destination___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Destination___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_NamedDestination_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_NamedDestination___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_NamedDestination___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Action_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Action___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Action___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_JavaScript_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_JavaScript___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_JavaScript___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Page_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Page___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Page___construct, ZEND_ACC_PRIVATE)
#endif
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
	ZEND_ME(Pdfium_Page, text, arginfo_class_Pdfium_Page_text, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, render, arginfo_class_Pdfium_Page_render, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, textPage, arginfo_class_Pdfium_Page_textPage, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, links, arginfo_class_Pdfium_Page_links, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, annotationCount, arginfo_class_Pdfium_Page_annotationCount, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, annotations, arginfo_class_Pdfium_Page_annotations, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, annotation, arginfo_class_Pdfium_Page_annotation, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, addAnnotation, arginfo_class_Pdfium_Page_addAnnotation, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, removeAnnotation, arginfo_class_Pdfium_Page_removeAnnotation, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, formFields, arginfo_class_Pdfium_Page_formFields, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, flatten, arginfo_class_Pdfium_Page_flatten, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, stamp, arginfo_class_Pdfium_Page_stamp, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, drawText, arginfo_class_Pdfium_Page_drawText, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, measureText, arginfo_class_Pdfium_Page_measureText, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, drawRect, arginfo_class_Pdfium_Page_drawRect, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, drawImage, arginfo_class_Pdfium_Page_drawImage, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, drawLine, arginfo_class_Pdfium_Page_drawLine, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, images, arginfo_class_Pdfium_Page_images, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Page, fonts, arginfo_class_Pdfium_Page_fonts, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Annotation_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Annotation___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Annotation___construct, ZEND_ACC_PRIVATE)
#endif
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
	ZEND_ME(Pdfium_Annotation, clearAppearance, arginfo_class_Pdfium_Annotation_clearAppearance, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, link, arginfo_class_Pdfium_Annotation_link, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, setUri, arginfo_class_Pdfium_Annotation_setUri, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, attachment, arginfo_class_Pdfium_Annotation_attachment, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, setAttachment, arginfo_class_Pdfium_Annotation_setAttachment, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Annotation, remove, arginfo_class_Pdfium_Annotation_remove, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Attachment_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Attachment___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Attachment___construct, ZEND_ACC_PRIVATE)
#endif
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
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_FormField___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_FormField___construct, ZEND_ACC_PRIVATE)
#endif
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
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_TextPage___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_TextPage___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_ME(Pdfium_TextPage, text, arginfo_class_Pdfium_TextPage_text, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, charCount, arginfo_class_Pdfium_TextPage_charCount, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, chars, arginfo_class_Pdfium_TextPage_chars, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, runs, arginfo_class_Pdfium_TextPage_runs, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, textIn, arginfo_class_Pdfium_TextPage_textIn, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, textInEach, arginfo_class_Pdfium_TextPage_textInEach, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, search, arginfo_class_Pdfium_TextPage_search, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_TextPage, webLinks, arginfo_class_Pdfium_TextPage_webLinks, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_PageIterator_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_PageIterator___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_PageIterator___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_ME(Pdfium_PageIterator, current, arginfo_class_Pdfium_PageIterator_current, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageIterator, key, arginfo_class_Pdfium_PageIterator_key, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageIterator, next, arginfo_class_Pdfium_PageIterator_next, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageIterator, rewind, arginfo_class_Pdfium_PageIterator_rewind, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageIterator, valid, arginfo_class_Pdfium_PageIterator_valid, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Bitmap_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Bitmap___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Bitmap___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_ME(Pdfium_Bitmap, fromPngString, arginfo_class_Pdfium_Bitmap_fromPngString, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Bitmap, fromJpegString, arginfo_class_Pdfium_Bitmap_fromJpegString, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_ME(Pdfium_Bitmap, width, arginfo_class_Pdfium_Bitmap_width, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, height, arginfo_class_Pdfium_Bitmap_height, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, format, arginfo_class_Pdfium_Bitmap_format, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, stride, arginfo_class_Pdfium_Bitmap_stride, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, pixels, arginfo_class_Pdfium_Bitmap_pixels, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, toPage, arginfo_class_Pdfium_Bitmap_toPage, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, toPixel, arginfo_class_Pdfium_Bitmap_toPixel, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, toPng, arginfo_class_Pdfium_Bitmap_toPng, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, toJpeg, arginfo_class_Pdfium_Bitmap_toJpeg, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, savePng, arginfo_class_Pdfium_Bitmap_savePng, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_Bitmap, saveJpeg, arginfo_class_Pdfium_Bitmap_saveJpeg, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_ImageMetadata_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_ImageMetadata___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_ImageMetadata___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_Font_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Font___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_Font___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_PageXObject_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_PageXObject___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_PageXObject___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_ME(Pdfium_PageXObject, fromPage, arginfo_class_Pdfium_PageXObject_fromPage, ZEND_ACC_PUBLIC|ZEND_ACC_STATIC)
	ZEND_FE_END
};

static const zend_function_entry class_Pdfium_PageImage_methods[] = {
#if (PHP_VERSION_ID >= 80400)
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_PageImage___construct, ZEND_ACC_PRIVATE, NULL, NULL)
#else
	ZEND_RAW_FENTRY("__construct", zim_Pdfium_Document___construct, arginfo_class_Pdfium_PageImage___construct, ZEND_ACC_PRIVATE)
#endif
	ZEND_ME(Pdfium_PageImage, bounds, arginfo_class_Pdfium_PageImage_bounds, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageImage, pixelWidth, arginfo_class_Pdfium_PageImage_pixelWidth, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageImage, pixelHeight, arginfo_class_Pdfium_PageImage_pixelHeight, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageImage, metadata, arginfo_class_Pdfium_PageImage_metadata, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageImage, filters, arginfo_class_Pdfium_PageImage_filters, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageImage, rawData, arginfo_class_Pdfium_PageImage_rawData, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageImage, bitmap, arginfo_class_Pdfium_PageImage_bitmap, ZEND_ACC_PUBLIC)
	ZEND_ME(Pdfium_PageImage, renderedBitmap, arginfo_class_Pdfium_PageImage_renderedBitmap, ZEND_ACC_PUBLIC)
	ZEND_FE_END
};

static void register_pdfium_symbols(int module_number)
{
	REGISTER_LONG_CONSTANT("Pdfium\\PDFIUM_BUILD", PHP_PDFIUM_BUILD, CONST_PERSISTENT);
	REGISTER_STRING_CONSTANT("Pdfium\\VERSION", PHP_PDFIUM_VERSION, CONST_PERSISTENT);
	REGISTER_BOOL_CONSTANT("Pdfium\\PNG_SUPPORT", PHP_PDFIUM_PNG, CONST_PERSISTENT);
	REGISTER_BOOL_CONSTANT("Pdfium\\JPEG_SUPPORT", PHP_PDFIUM_JPEG, CONST_PERSISTENT);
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

static zend_class_entry *register_class_Pdfium_TextRun(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "TextRun", class_Pdfium_TextRun_methods);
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

	zval property_renderedSize_default_value;
	ZVAL_UNDEF(&property_renderedSize_default_value);
	zend_string *property_renderedSize_name = zend_string_init("renderedSize", sizeof("renderedSize") - 1, 1);
	zend_declare_typed_property(class_entry, property_renderedSize_name, &property_renderedSize_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_renderedSize_name);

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

	zval property_angle_default_value;
	ZVAL_UNDEF(&property_angle_default_value);
	zend_string *property_angle_name = zend_string_init("angle", sizeof("angle") - 1, 1);
	zend_declare_typed_property(class_entry, property_angle_name, &property_angle_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_DOUBLE));
	zend_string_release(property_angle_name);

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

static zend_class_entry *register_class_Pdfium_NamedDestination(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "NamedDestination", class_Pdfium_NamedDestination_methods);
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

	zval property_destination_default_value;
	ZVAL_UNDEF(&property_destination_default_value);
	zend_string *property_destination_name = zend_string_init("destination", sizeof("destination") - 1, 1);
	zend_string *property_destination_class_Pdfium_Destination = zend_string_init("Pdfium\\Destination", sizeof("Pdfium\\Destination")-1, 1);
	zend_declare_typed_property(class_entry, property_destination_name, &property_destination_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_CLASS(property_destination_class_Pdfium_Destination, 0, MAY_BE_NULL));
	zend_string_release(property_destination_name);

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

	return class_entry;
}

static zend_class_entry *register_class_Pdfium_Font(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "Font", class_Pdfium_Font_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_READONLY_CLASS;
#endif

	zval property_baseName_default_value;
	ZVAL_UNDEF(&property_baseName_default_value);
	zend_string *property_baseName_name = zend_string_init("baseName", sizeof("baseName") - 1, 1);
	zend_declare_typed_property(class_entry, property_baseName_name, &property_baseName_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING));
	zend_string_release(property_baseName_name);

	zval property_familyName_default_value;
	ZVAL_UNDEF(&property_familyName_default_value);
	zend_string *property_familyName_name = zend_string_init("familyName", sizeof("familyName") - 1, 1);
	zend_declare_typed_property(class_entry, property_familyName_name, &property_familyName_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_STRING));
	zend_string_release(property_familyName_name);

	zval property_embedded_default_value;
	ZVAL_UNDEF(&property_embedded_default_value);
	zend_string *property_embedded_name = zend_string_init("embedded", sizeof("embedded") - 1, 1);
	zend_declare_typed_property(class_entry, property_embedded_name, &property_embedded_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_BOOL));
	zend_string_release(property_embedded_name);

	zval property_weight_default_value;
	ZVAL_UNDEF(&property_weight_default_value);
	zend_string *property_weight_name = zend_string_init("weight", sizeof("weight") - 1, 1);
	zend_declare_typed_property(class_entry, property_weight_name, &property_weight_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG|MAY_BE_NULL));
	zend_string_release(property_weight_name);

	zval property_flags_default_value;
	ZVAL_UNDEF(&property_flags_default_value);
	zend_string *property_flags_name = zend_string_init("flags", sizeof("flags") - 1, 1);
	zend_declare_typed_property(class_entry, property_flags_name, &property_flags_default_value, ZEND_ACC_PUBLIC|ZEND_ACC_READONLY, NULL, (zend_type) ZEND_TYPE_INIT_MASK(MAY_BE_LONG|MAY_BE_NULL));
	zend_string_release(property_flags_name);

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

static zend_class_entry *register_class_Pdfium_PageImage(void)
{
	zend_class_entry ce, *class_entry;

	INIT_NS_CLASS_ENTRY(ce, "Pdfium", "PageImage", class_Pdfium_PageImage_methods);
#if (PHP_VERSION_ID >= 80400)
	class_entry = zend_register_internal_class_with_flags(&ce, NULL, ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE);
#else
	class_entry = zend_register_internal_class_ex(&ce, NULL);
	class_entry->ce_flags |= ZEND_ACC_FINAL|ZEND_ACC_NO_DYNAMIC_PROPERTIES|ZEND_ACC_NOT_SERIALIZABLE;
#endif

	return class_entry;
}
