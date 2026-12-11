/**
 * CKEditor Column Split Plugin (Bootstrap 12-col Grid)
 * Standalone plugin — có thể import vào bất kỳ dự án CKEditor 4 nào.
 * Tham khảo N1ED Bootstrap Columns.
 *
 * === Yêu cầu ===
 * - CKEditor 4
 * - Bootstrap CSS (.row, .col-md-*) trên frontend để hiển thị đúng
 *   Hoặc tự viết CSS tương đương.
 *
 * === Cài đặt ===
 * 1. Copy thư mục `columnSplit/` vào `ckeditor/plugins/`
 * 2. Config CKEditor:
 *    CKEDITOR.config.extraPlugins = 'columnSplit';
 *    toolbar: [..., { name: 'insert', items: ['ColumnSplit'] }]
 *
 * === Frontend CSS cần thêm ===
 * .cs-row { margin: 18px 0; }
 * .cs-row .row { display: flex; flex-wrap: wrap; width: 100%; margin: 0; }
 * .cs-col { padding: 16px; box-sizing: border-box; }
 * .cs-tools { display: none !important; }
 * @media (max-width: 768px) {
 *   .cs-row .row { flex-direction: column; }
 *   .cs-row [class*="col-md-"] { flex: 0 0 100%; max-width: 100%; }
 * }
 */
(function () {
    'use strict';

    // ==================== CSS cho CKEditor iframe ====================
    var COLUMN_CSS = [
        /* ---- Bootstrap Grid (inline) ---- */
        '*,*::before,*::after{box-sizing:border-box}',
        '.row{display:flex;flex-wrap:wrap;margin-right:-15px;margin-left:-15px}',
        '.col-md-1,.col-md-2,.col-md-3,.col-md-4,.col-md-5,.col-md-6,.col-md-7,.col-md-8,.col-md-9,.col-md-10,.col-md-11,.col-md-12{position:relative;width:100%;padding-right:15px;padding-left:15px}',
        '.col-md-1{flex:0 0 8.333333%;max-width:8.333333%}',
        '.col-md-2{flex:0 0 16.666667%;max-width:16.666667%}',
        '.col-md-3{flex:0 0 25%;max-width:25%}',
        '.col-md-4{flex:0 0 33.333333%;max-width:33.333333%}',
        '.col-md-5{flex:0 0 41.666667%;max-width:41.666667%}',
        '.col-md-6{flex:0 0 50%;max-width:50%}',
        '.col-md-7{flex:0 0 58.333333%;max-width:58.333333%}',
        '.col-md-8{flex:0 0 66.666667%;max-width:66.666667%}',
        '.col-md-9{flex:0 0 75%;max-width:75%}',
        '.col-md-10{flex:0 0 83.333333%;max-width:83.333333%}',
        '.col-md-11{flex:0 0 91.666667%;max-width:91.666667%}',
        '.col-md-12{flex:0 0 100%;max-width:100%}',
        /* ---- Row container ---- */
        '.cs-row{position:relative;margin:18px 0;border:2px solid #e5e7eb;border-radius:12px;padding:14px 12px 12px;background:#fafbfc}',
        '.cs-row .row{display:flex;flex-wrap:wrap;width:100%;margin:0}',
        /* ---- Column ---- */
        '.cs-col{border:1px dashed #cbd5e1;border-radius:8px;padding:16px;min-height:80px;background:#fff;box-sizing:border-box}',
        '.cs-col:focus{outline:2px solid #9bbcec;outline-offset:-2px}',
        /* ---- Toolbar overlay ---- */
        '.cs-tools{position:absolute;top:-14px;right:10px;background:#111827;color:#fff;font-size:12px;padding:4px 10px;border-radius:8px;opacity:.92;display:flex !important;align-items:center;gap:8px;z-index:10;user-select:none;pointer-events:auto;cursor:default}',
        '.cs-tools button{background:transparent;border:0;color:#fff;padding:2px 8px;border-radius:6px;cursor:pointer;font-size:11px;white-space:nowrap}',
        '.cs-tools button:hover{background:rgba(255,255,255,.15)}',
        '.cs-tools .cs-btn-delete{color:#f87171}',
        '.cs-tools .cs-btn-delete:hover{background:rgba(239,68,68,.25)}'
    ].join('');

    // CSS cho dialog (main document, KHÔNG phải iframe)
    var CS_GALLERY_CSS =
        '.cs-gallery{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;max-height:400px;overflow:auto;padding:4px}' +
        '.cs-card{border:1px solid #e5e7eb;border-radius:10px;padding:10px;background:#fff;cursor:pointer;transition:box-shadow .2s,transform .15s}' +
        '.cs-card:hover{box-shadow:0 6px 20px rgba(0,0,0,.08);transform:translateY(-2px)}' +
        '.cs-card.active{outline:2px solid #9cbded}' +
        '.cs-card-title{font-size:12px;color:#111827;margin-top:8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-align:center}' +
        '.cs-card-preview{background:#f3f4f6;border-radius:8px;padding:8px;aspect-ratio:5/3;display:flex;gap:4px;align-items:stretch}' +
        '.cs-card-preview .cs-p-col{background:linear-gradient(135deg,#dbeafe,#bfdbfe);border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:10px;color:#64748b;font-weight:600}';

    // ==================== Presets ====================
    var CS_PRESETS = {
        'cs-12': { label: '1 cột (12)', cols: [12] },
        'cs-6-6': { label: '2 cột đều (6+6)', cols: [6, 6] },
        'cs-4-4-4': { label: '3 cột đều (4+4+4)', cols: [4, 4, 4] },
        'cs-3-3-3-3': { label: '4 cột đều (3+3+3+3)', cols: [3, 3, 3, 3] },
        'cs-9-3': { label: 'Nội dung + Sidebar (9+3)', cols: [9, 3] },
        'cs-3-9': { label: 'Sidebar + Nội dung (3+9)', cols: [3, 9] },
        'cs-8-4': { label: 'Trái lớn (8+4)', cols: [8, 4] },
        'cs-4-8': { label: 'Phải lớn (4+8)', cols: [4, 8] },
        'cs-7-5': { label: 'Trái rộng hơn (7+5)', cols: [7, 5] },
        'cs-5-7': { label: 'Phải rộng hơn (5+7)', cols: [5, 7] },
        'cs-6-3-3': { label: 'Trái lớn + 2 nhỏ (6+3+3)', cols: [6, 3, 3] },
        'cs-3-6-3': { label: 'Giữa lớn (3+6+3)', cols: [3, 6, 3] },
        'cs-3-3-6': { label: '2 nhỏ + Phải lớn (3+3+6)', cols: [3, 3, 6] },
        'cs-6-4-2': { label: 'Giảm dần (6+4+2)', cols: [6, 4, 2] },
        'cs-4-6-2': { label: 'Giữa lớn hơn (4+6+2)', cols: [4, 6, 2] },
        'cs-2-6-4': { label: 'Nhỏ + Lớn + Vừa (2+6+4)', cols: [2, 6, 4] }
    };

    // ==================== Helpers ====================
    function buildPreviewHTML(cols) {
        var html = '<div class="cs-card-preview">';
        for (var i = 0; i < cols.length; i++) {
            html += '<div class="cs-p-col" style="flex:' + cols[i] + '">' + cols[i] + '</div>';
        }
        html += '</div>';
        return html;
    }

    function buildGalleryHTML() {
        var cards = '';
        var keys = Object.keys(CS_PRESETS);
        for (var i = 0; i < keys.length; i++) {
            var k = keys[i];
            var p = CS_PRESETS[k];
            cards += '<div class="cs-card" data-key="' + k + '" title="' + p.label + '">' +
                buildPreviewHTML(p.cols) +
                '<div class="cs-card-title">' + p.label + '</div>' +
                '</div>';
        }
        return '<style>' + CS_GALLERY_CSS + '</style><div class="cs-gallery">' + cards + '</div>';
    }

    function buildColumnHTML(cols, label, customClass) {
        var colsKey = cols.join('-');
        var inner = '';
        for (var i = 0; i < cols.length; i++) {
            inner += '<div class="col-md-' + cols[i] + ' cs-col"><p>Nhập nội dung cột ' + (i + 1) + '...</p></div>';
        }
        var extraClass = customClass ? ' ' + customClass.trim() : '';
        return '<div class="cs-row' + extraClass + '" data-layout="' + colsKey + '">' +
            '<div class="cs-tools" contenteditable="false" style="display:none">' +
            '<span>' + CKEDITOR.tools.htmlEncode(label) + '</span>' +
            '<button class="cs-btn-delete" data-cs-action="delete">✖ Xoá khối</button>' +
            '</div>' +
            '<div class="row">' + inner + '</div>' +
            '</div>';
    }

    // ==================== Plugin ====================
    CKEDITOR.plugins.add('columnSplit', {
        requires: 'dialog',
        icons: 'columnsplit',
        init: function (editor) {
            // Inject CSS vào editor iframe
            CKEDITOR.addCss(COLUMN_CSS);
            editor.on('instanceReady', function () {
                if (editor.document && editor.document.appendStyleText) {
                    editor.document.appendStyleText(COLUMN_CSS);
                }
            });

            // Command & Button
            editor.addCommand('insertColumnSplit', new CKEDITOR.dialogCommand('columnSplitDialog'));
            editor.ui.addButton('ColumnSplit', {
                label: 'Chia cột',
                icon: this.path + 'icons/column-split.svg',
                command: 'insertColumnSplit',
                toolbar: 'insert'
            });

            // ==================== Dialog ====================
            CKEDITOR.dialog.add('columnSplitDialog', function () {
                var selectedKey = null;

                function insertSelected(dialog) {
                    var key = selectedKey || Object.keys(CS_PRESETS)[0];
                    var preset = CS_PRESETS[key];
                    var customClass = dialog.getValueOf('gallery', 'csCustomClass') || '';
                    var html = buildColumnHTML(preset.cols, preset.label, customClass);
                    dialog.getParentEditor().insertHtml(html + '<p><br/></p>');
                }

                return {
                    title: 'Chọn layout chia cột',
                    minWidth: 580,
                    minHeight: 380,
                    contents: [{
                        id: 'gallery',
                        label: 'Mẫu layout',
                        elements: [
                            {
                                type: 'html',
                                id: 'galleryHtml',
                                html: buildGalleryHTML()
                            },
                            {
                                type: 'text',
                                id: 'csCustomClass',
                                label: 'CSS class tùy chỉnh (thêm vào box ngoài):',
                                'default': '',
                                style: 'width:100%;'
                            },
                            {
                                type: 'html',
                                html: '<div style="color:#6b7280;font-size:12px;margin-top:4px">💡 Double-click để chèn nhanh. Single click để chọn rồi nhấn OK. Ví dụ class: <code>my-section bg-gray</code></div>'
                            }
                        ]
                    }],
                    onShow: function () {
                        selectedKey = Object.keys(CS_PRESETS)[0];
                        var dlg = this;
                        var dialogEl = this.getElement().$;
                        var cards = dialogEl.querySelectorAll('.cs-card');
                        cards.forEach(function (card) {
                            card.addEventListener('click', function () {
                                cards.forEach(function (c) { c.classList.remove('active'); });
                                card.classList.add('active');
                                selectedKey = card.getAttribute('data-key');
                            });
                            card.addEventListener('dblclick', function () {
                                selectedKey = card.getAttribute('data-key');
                                insertSelected(dlg);
                                dlg.hide();
                            });
                        });
                        if (cards[0]) cards[0].classList.add('active');
                    },
                    onOk: function () {
                        insertSelected(this);
                    }
                };
            });

            // ==================== In-editor click handler ====================
            editor.on('contentDom', function () {
                var editable = editor.editable();
                editable.attachListener(editable, 'click', function (evt) {
                    var el = evt.data.getTarget().$;
                    var btn = el.closest && el.closest('[data-cs-action]');
                    if (!btn) return;
                    evt.data.preventDefault();
                    var action = btn.getAttribute('data-cs-action');
                    if (action === 'delete') {
                        var row = btn.closest('.cs-row');
                        if (row && confirm('Xoá toàn bộ khối chia cột này?')) {
                            row.remove();
                        }
                    }
                });
            });
        }
    });
})();
