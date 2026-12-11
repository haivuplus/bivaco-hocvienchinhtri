# CKEditor Paste Cleanup Plugin

Plugin tự động loại bỏ **tất cả inline style thừa** từ Word / Google Docs khi paste vào CKEditor.  
Kèm nút toolbar để cleanup nội dung đã có sẵn trong editor.

## Tính năng

- **Tự động cleanup khi paste** — xoá font-size, font-family, color, font-weight, font-style, line-height, background, mso-*, …
- **Xoá Word namespace tags** — `<o:p>`, `<w:*>`, `<v:*>`, conditional comments
- **Xoá `<style>` blocks** và class `Mso*` do Word chèn
- **Unwrap `<span>` rỗng** và `<font>` tags thừa
- **Nút toolbar "Paste Cleanup"** — cleanup nội dung đã có trong editor chỉ với 1 click

## Cài đặt

### Bước 1 — Copy plugin

Copy toàn bộ thư mục `pasteCleanup/` vào thư mục plugins của CKEditor:

```
ckeditor/
└── plugins/
    └── pasteCleanup/
        ├── icons/
        │   └── pastecleanup.png
        ├── plugin.js
        └── README.md          ← file này
```

### Bước 2 — Khai báo plugin

Thêm `pasteCleanup` vào `extraPlugins` trong config CKEditor:

```js
CKEDITOR.replace('editor', {
    extraPlugins: 'pasteCleanup',
    // ... các config khác
});
```

### Bước 3 — Thêm nút vào toolbar

Thêm item `PasteCleanup` vào toolbar config:

```js
CKEDITOR.replace('editor', {
    extraPlugins: 'pasteCleanup',
    toolbar: [
        { name: 'clipboard', items: ['Cut', 'Copy', 'Paste', 'PasteText', 'PasteFromWord', '-', 'Undo', 'Redo'] },
        { name: 'cleanup',   items: ['PasteCleanup'] },
        // ... các group khác
    ]
});
```

## Sử dụng

| Hành động | Mô tả |
|-----------|-------|
| **Paste nội dung** | Plugin tự động xoá style thừa — không cần thao tác gì thêm |
| **Click nút 🧹 trên toolbar** | Cleanup toàn bộ nội dung hiện có trong editor |

## Danh sách CSS properties bị xoá

`font-size` · `font-family` · `color` · `font-weight` · `font-style` · `font-variant` · `text-decoration` · `white-space` · `line-height` · `background` · `background-color` · `letter-spacing` · `orphans` · `widows` · `font-variant-*` · `mso-*`

## Yêu cầu

- CKEditor **4.x**
- Không phụ thuộc plugin bên ngoài nào khác
