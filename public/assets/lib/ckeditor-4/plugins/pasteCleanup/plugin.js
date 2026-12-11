/**
 * CKEditor Paste Cleanup Plugin
 * Tự động loại bỏ TẤT CẢ inline style thừa từ Word/Google Docs khi paste.
 * Xoá: font-size, font-family, color, font-weight, font-style, font-variant,
 *       text-decoration, white-space, line-height, background, mso-*, v.v.
 * Có nút toolbar để cleanup nội dung đã có sẵn trong editor.
 *
 * === Cài đặt ===
 * 1. Copy thư mục `pasteCleanup/` vào `ckeditor/plugins/`
 * 2. Config:
 *    CKEDITOR.config.extraPlugins = 'pasteCleanup';
 *    toolbar: [..., { name: 'cleanup', items: ['PasteCleanup'] }]
 */
(function () {
    'use strict';

    // ==================== Danh sách CSS properties cần xoá ====================
    // Bao gồm tất cả style thừa mà Word/Google Docs thường chèn
    var REMOVE_PROPERTIES = [
        'font-size',
        'font-family',
        'color',
        'font-weight',
        'font-style',
        'font-variant',
        'text-decoration',
        'text-decoration-line',
        'text-decoration-color',
        'text-decoration-style',
        'white-space',
        'line-height',
        'background',
        'background-color',
        'letter-spacing',
        'orphans',
        'widows',
        'font-variant-ligatures',
        'font-variant-caps',
        'font-variant-east-asian',
        'font-variant-numeric'
    ];

    // ==================== Cleanup Logic ====================

    /**
     * Build regex patterns từ danh sách property names.
     * Mỗi pattern match: property-name : value ;
     */
    function buildPatterns(properties) {
        var patterns = [];
        for (var i = 0; i < properties.length; i++) {
            // Escape dấu - trong tên property
            var escaped = properties[i].replace(/-/g, '\\-');
            patterns.push(new RegExp(escaped + '\\s*:\\s*[^;]*;?\\s*', 'gi'));
        }
        // Luôn xoá mso-* styles
        patterns.push(/mso-[\w-]+\s*:\s*[^;]*;?\s*/gi);
        return patterns;
    }

    /**
     * Xoá các CSS property khỏi chuỗi style inline.
     */
    function cleanStyleString(styleStr, patterns) {
        if (!styleStr) return '';

        var result = styleStr;
        for (var i = 0; i < patterns.length; i++) {
            result = result.replace(patterns[i], '');
        }

        // Dọn dẹp dấu chấm phẩy thừa và khoảng trắng
        result = result
            .replace(/;\s*;/g, ';')
            .replace(/^\s*;\s*/, '')
            .replace(/\s*;\s*$/, '')
            .replace(/\s+/g, ' ')
            .trim();

        return result;
    }

    /**
     * Cleanup HTML string: loại bỏ tất cả style thừa từ Word.
     */
    function cleanupHTML(html) {
        if (!html) return html;

        // ---- Bước 1: Strip Word namespace tags (<o:p>, <w:sdt>, v.v.) ----
        // Xoá XML namespace tags (o:p, w:*, v:*, m:*)
        html = html.replace(/<\/?[ovwm]:\w+[^>]*>/gi, '');

        // Xoá comments <!--[if ...]> ... <![endif]-->
        html = html.replace(/<!--\[if[\s\S]*?<!\[endif\]-->/gi, '');
        html = html.replace(/<!--[\s\S]*?-->/g, '');

        // Xoá <style> blocks từ Word
        html = html.replace(/<style[^>]*>[\s\S]*?<\/style>/gi, '');

        // Xoá class có prefix Mso
        html = html.replace(/\s*class\s*=\s*"[^"]*Mso[^"]*"/gi, '');
        html = html.replace(/\s*class\s*=\s*'[^']*Mso[^']*'/gi, '');

        // ---- Bước 2: Xoá inline styles ----
        var patterns = buildPatterns(REMOVE_PROPERTIES);

        // Xử lý style="..."
        html = html.replace(/style\s*=\s*"([^"]*)"/gi, function (match, styleContent) {
            var cleaned = cleanStyleString(styleContent, patterns);
            if (!cleaned) return '';
            return 'style="' + cleaned + '"';
        });

        // Xử lý style='...'
        html = html.replace(/style\s*=\s*'([^']*)'/gi, function (match, styleContent) {
            var cleaned = cleanStyleString(styleContent, patterns);
            if (!cleaned) return '';
            return "style='" + cleaned + "'";
        });

        // ---- Bước 3: Xoá <span> rỗng & <font> tags ----
        // Nhiều lần lặp để xoá nested spans
        var prev;
        do {
            prev = html;
            html = html.replace(/<span\s*>([\s\S]*?)<\/span>/gi, '$1');
        } while (html !== prev);

        // Xoá <font> tags
        html = html.replace(/<\/?font[^>]*>/gi, '');

        return html;
    }

    /**
     * Cleanup nội dung đã có trong editor bằng DOM manipulation.
     */
    function cleanupEditorContent(editor) {
        var body = editor.document.getBody().$;

        // ---- Xoá tất cả inline style properties thừa ----
        var allElements = body.querySelectorAll('[style]');
        var domProperties = [
            'fontSize', 'fontFamily', 'color', 'fontWeight', 'fontStyle',
            'fontVariant', 'textDecoration', 'textDecorationLine',
            'textDecorationColor', 'textDecorationStyle', 'whiteSpace',
            'lineHeight', 'background', 'backgroundColor', 'letterSpacing',
            'orphans', 'widows', 'fontVariantLigatures', 'fontVariantCaps',
            'fontVariantEastAsian', 'fontVariantNumeric'
        ];

        for (var i = 0; i < allElements.length; i++) {
            var el = allElements[i];

            // Xoá từng property
            for (var p = 0; p < domProperties.length; p++) {
                el.style[domProperties[p]] = '';
            }

            // Xoá mso-* properties bằng regex
            var styleText = el.getAttribute('style') || '';
            var cleaned = styleText.replace(/mso-[\w-]+\s*:\s*[^;]*;?\s*/gi, '').trim();
            if (cleaned) {
                el.setAttribute('style', cleaned);
            } else {
                el.removeAttribute('style');
            }

            // Xoá attr style nếu rỗng
            var remaining = (el.getAttribute('style') || '').trim();
            if (!remaining || remaining === ';') {
                el.removeAttribute('style');
            }
        }

        // ---- Xoá Mso classes ----
        var msoElements = body.querySelectorAll('[class*="Mso"]');
        for (var j = 0; j < msoElements.length; j++) {
            var classes = msoElements[j].className.split(/\s+/).filter(function (c) {
                return !/^Mso/i.test(c);
            });
            if (classes.length) {
                msoElements[j].className = classes.join(' ');
            } else {
                msoElements[j].removeAttribute('class');
            }
        }

        // ---- Unwrap <font> tags ----
        var fontTags = body.querySelectorAll('font');
        for (var k = fontTags.length - 1; k >= 0; k--) {
            var font = fontTags[k];
            while (font.firstChild) {
                font.parentNode.insertBefore(font.firstChild, font);
            }
            font.parentNode.removeChild(font);
        }

        // ---- Unwrap <span> không còn attribute (lặp nhiều lần cho nested) ----
        var maxPasses = 10;
        for (var pass = 0; pass < maxPasses; pass++) {
            var spans = body.querySelectorAll('span');
            var removed = false;
            for (var s = spans.length - 1; s >= 0; s--) {
                var span = spans[s];
                if (!span.attributes.length) {
                    while (span.firstChild) {
                        span.parentNode.insertBefore(span.firstChild, span);
                    }
                    span.parentNode.removeChild(span);
                    removed = true;
                }
            }
            if (!removed) break;
        }

        editor.fire('change');
    }

    // ==================== Plugin Registration ====================
    CKEDITOR.plugins.add('pasteCleanup', {
        icons: 'pastecleanup',
        init: function (editor) {
            // ---- Paste event: tự động cleanup khi paste ----
            editor.on('paste', function (evt) {
                var data = evt.data;
                if (!data || !data.dataValue) return;

                data.dataValue = cleanupHTML(data.dataValue);
            }, null, null, 3); // priority 3 — chạy sớm, trước pastefromword (priority 6)

            // ---- Command: cleanup nội dung đã có ----
            editor.addCommand('pasteCleanup', {
                exec: function (ed) {
                    ed.fire('saveSnapshot');
                    cleanupEditorContent(ed);
                    ed.fire('saveSnapshot');

                    if (typeof ed.showNotification === 'function') {
                        ed.showNotification('Đã xoá tất cả font styles thừa!', 'success');
                    }
                }
            });

            // ---- Toolbar button ----
            editor.ui.addButton('PasteCleanup', {
                label: 'Xoá format thừa (Word cleanup)',
                command: 'pasteCleanup',
                toolbar: 'cleanup',
                icon: this.path + 'icons/pastecleanup.png'
            });
        }
    });
})();
