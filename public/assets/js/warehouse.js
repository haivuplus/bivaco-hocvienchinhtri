/* Warehouse Management System - jQuery Module (.js-* hooks only) */
(function ($) {
    'use strict';

    window.trans = function (key) {
        if (window.i18n && Object.prototype.hasOwnProperty.call(window.i18n, key)) {
            return window.i18n[key];
        }
        return key;
    };

    function formatNumber(num, decimals) {
        var dec = typeof decimals === 'number' ? decimals : 0;
        var val = Number(num || 0);
        return val.toLocaleString('vi-VN', {
            minimumFractionDigits: 0,
            maximumFractionDigits: dec
        });
    }

    function escapeHtml(text) {
        return $('<div>').text(text === null || text === undefined ? '' : String(text)).html();
    }

    function initToastrNotifications() {
        var $flash = $('.js-flash-messages');
        if (!$flash.length || typeof window.toastr === 'undefined') {
            return;
        }

        var success = $flash.data('success');
        var error = $flash.data('error');
        var errors = $flash.data('errors');

        if (success) {
            window.toastr.success(success);
        }
        if (error) {
            window.toastr.error(error);
        }
        if (Array.isArray(errors)) {
            errors.forEach(function (msg) {
                window.toastr.error(msg);
            });
        }
    }

    function initCsrfAjax() {
        var token = $('meta[name="csrf-token"]').attr('content');
        if (token) {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': token
                }
            });
        }
    }

    // Print Page
    $(document).on('click', '.js-print-page', function () {
        window.print();
    });

    // Confirmation prompts
    $(document).on('submit', '.js-confirm-submit', function (e) {
        var message = $(this).data('confirm') || window.trans('Are you sure you want to perform this action?');
        if (!window.confirm(message)) {
            e.preventDefault();
        }
    });

    // Modal Open / Close & Keyboard Focus Trap
    var lastModalTrigger = null;

    function getModalFocusable($modal) {
        return $modal.find('a[href], button:not(:disabled), input:not([type="hidden"]):not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])')
            .filter(':visible');
    }

    function openModal($modal, triggerEl) {
        if (!$modal || !$modal.length) {
            return;
        }
        lastModalTrigger = triggerEl || document.activeElement || null;
        $modal.addClass('wh-modal--open');
        var $focusable = getModalFocusable($modal);
        if ($focusable.length) {
            window.setTimeout(function () {
                $focusable.first().trigger('focus');
            }, 0);
        }
    }

    function closeModal($modal) {
        if (!$modal || !$modal.length) {
            return;
        }
        $modal.removeClass('wh-modal--open');
        if (lastModalTrigger && typeof lastModalTrigger.focus === 'function') {
            lastModalTrigger.focus();
            lastModalTrigger = null;
        }
    }

    $(document).on('click', '.js-open-modal', function () {
        var target = $(this).data('modal-target');
        if (target) {
            openModal($(target), this);
        }
    });

    $(document).on('click', '.js-close-modal', function () {
        closeModal($(this).closest('.wh-modal'));
    });

    $(document).on('click', '.wh-modal', function (e) {
        if ($(e.target).hasClass('wh-modal')) {
            closeModal($(this));
        }
    });

    $(document).on('keydown', function (e) {
        var $openModals = $('.wh-modal--open');
        if (!$openModals.length) {
            return;
        }
        var $activeModal = $openModals.last();

        if (e.key === 'Escape') {
            e.preventDefault();
            closeModal($activeModal);
            return;
        }

        if (e.key === 'Tab') {
            var $focusable = getModalFocusable($activeModal);
            if (!$focusable.length) {
                e.preventDefault();
                return;
            }
            var firstEl = $focusable.get(0);
            var lastEl = $focusable.get($focusable.length - 1);

            if (e.shiftKey) {
                if (document.activeElement === firstEl || !$activeModal.has(document.activeElement).length) {
                    e.preventDefault();
                    lastEl.focus();
                }
            } else if (document.activeElement === lastEl || !$activeModal.has(document.activeElement).length) {
                e.preventDefault();
                firstEl.focus();
            }
        }
    });

    // Cancel Receipt / Issue Modal population
    $(document).on('click', '.js-open-cancel-modal', function () {
        var actionUrl = $(this).data('action');
        var code = $(this).data('code');
        var $modal = $('#js-cancel-voucher-modal');
        $modal.find('.js-cancel-form').attr('action', actionUrl);
        $modal.find('.js-cancel-code').text(code || '');
        $modal.find('textarea[name="cancel_reason"]').val('');
        openModal($modal, this);
    });

    // Receipt Form: Line calculations, UOM sync, add/remove lines
    function recalculateReceiptForm($form) {
        var grandSub = 0;
        var grandVat = 0;
        var grandTotal = 0;

        $form.find('.js-receipt-line').each(function (idx) {
            var $row = $(this);
            var $itemSelect = $row.find('.js-receipt-item-select');
            var uom = $itemSelect.find('option:selected').data('uom') || '';
            $row.find('.js-line-uom').val(uom);

            // Re-index inputs cleanly
            $row.find('[data-field]').each(function () {
                var field = $(this).data('field');
                $(this).attr('name', 'items[' + idx + '][' + field + ']');
            });

            var qty = parseFloat($row.find('.js-line-qty').val() || 0);
            var price = parseFloat($row.find('.js-line-price').val() || 0);
            var vat = parseFloat($row.find('.js-line-vat').val() || 0);

            var sub = Math.round(qty * price * 100) / 100;
            var vatAmt = Math.round(sub * (vat / 100) * 100) / 100;
            var total = Math.round((sub + vatAmt) * 100) / 100;

            $row.find('.js-line-subtotal').text(formatNumber(sub, 0));
            $row.find('.js-line-total').text(formatNumber(total, 0));

            grandSub += sub;
            grandVat += vatAmt;
            grandTotal += total;
        });

        $form.find('.js-receipt-grand-subtotal').text(formatNumber(grandSub, 0));
        $form.find('.js-receipt-grand-vat').text(formatNumber(grandVat, 0));
        $form.find('.js-receipt-grand-total').text(formatNumber(grandTotal, 0));
    }

    function toggleSourceIssueLookup($form) {
        var sourceType = $form.find('.js-receipt-source-type').val();
        var $wrap = $form.find('.js-source-issue-wrap');
        if (sourceType === 'internal_issue') {
            $wrap.removeClass('wh-field--hidden');
        } else {
            $wrap.addClass('wh-field--hidden');
        }
    }

    $(document).on('change input', '.js-receipt-form .js-receipt-item-select, .js-receipt-form .js-line-qty, .js-receipt-form .js-line-price, .js-receipt-form .js-line-vat', function () {
        recalculateReceiptForm($(this).closest('.js-receipt-form'));
    });

    $(document).on('change', '.js-receipt-form .js-receipt-source-type', function () {
        toggleSourceIssueLookup($(this).closest('.js-receipt-form'));
    });

    $(document).on('click', '.js-add-receipt-line', function () {
        var $form = $(this).closest('.js-receipt-form');
        var $tbody = $form.find('.js-receipt-lines-body');
        var $clone = $tbody.find('.js-receipt-line').first().clone();
        $clone.find('input[type="number"]').each(function () {
            var field = $(this).data('field');
            $(this).val(field === 'qty' ? '1' : '0');
        });
        $clone.find('select').prop('selectedIndex', 0);
        $tbody.append($clone);
        recalculateReceiptForm($form);
    });

    $(document).on('click', '.js-remove-receipt-line', function () {
        var $form = $(this).closest('.js-receipt-form');
        if ($form.find('.js-receipt-line').length <= 1) {
            if (window.toastr) {
                window.toastr.warning(window.trans('A voucher must have at least one item line.'));
            }
            return;
        }
        $(this).closest('.js-receipt-line').remove();
        recalculateReceiptForm($form);
    });

    // Receipt Attachment File Preview
    $(document).on('change', '.js-attachment-input', function () {
        var $preview = $(this).closest('.wh-upload-box').find('.js-attachment-preview');
        $preview.empty();
        var files = this.files || [];
        for (var i = 0; i < files.length; i++) {
            $preview.append('<span class="wh-tag wh-tag--blue">' + escapeHtml(files[i].name) + '</span> ');
        }
    });

    // Internal Transfer Issue Lookup for Receipt auto-fill
    $(document).on('change', '.js-source-issue-select', function () {
        var issueId = $(this).val();
        var $form = $(this).closest('.js-receipt-form');
        if (!issueId) {
            return;
        }
        var urlTemplate = $(this).data('lookup-url');
        var url = urlTemplate.replace('__ID__', issueId);

        $.getJSON(url).done(function (res) {
            if (res.error || !res.data || !Array.isArray(res.data.items)) {
                return;
            }
            $form.find('.js-receipt-source-doc-no').val(res.data.code);
            var $tbody = $form.find('.js-receipt-lines-body');
            var $template = $tbody.find('.js-receipt-line').first().clone();
            $tbody.empty();

            res.data.items.forEach(function (line) {
                var $row = $template.clone();
                $row.find('.js-receipt-item-select').val(line.item_id);
                $row.find('.js-line-qty').val(line.qty);
                $row.find('.js-line-price').val(line.unit_price);
                $row.find('.js-line-vat').val(line.vat_rate || 0);
                $tbody.append($row);
            });

            recalculateReceiptForm($form);
            if (window.toastr) {
                window.toastr.info(window.trans('Loaded item details from issuing unit voucher.'));
            }
        });
    });

    // Issue Form: Unit costing default, Destination unit visibility, Live lot availability & FIFO Preview
    function syncIssueFormCostingAndTransfer($form) {
        var reason = $form.find('.js-issue-reason').val();
        var $destWrap = $form.find('.js-destination-unit-wrap');
        if (reason === 'transfer_to_unit') {
            $destWrap.removeClass('wh-field--hidden');
        } else {
            $destWrap.addClass('wh-field--hidden');
        }

        var unitCosting = $form.find('.js-issue-unit option:selected').data('costing') || 'fifo';
        var selectedMethod = $form.find('.js-issue-costing-method').val();
        var isSpecific = selectedMethod === 'specific_lot';

        $form.find('.js-specific-lot-col').toggle(isSpecific);
        $form.closest('.wh-card').find('.js-issue-policy-badge').text(
            unitCosting === 'weighted_average'
                ? window.trans('Weighted Average')
                : window.trans('First-In, First-Out (FIFO)')
        );
    }

    function reindexIssueLines($form) {
        $form.find('.js-issue-line').each(function (idx) {
            $(this).find('[data-field]').each(function () {
                var field = $(this).data('field');
                $(this).attr('name', 'items[' + idx + '][' + field + ']');
            });
        });
    }

    function refreshIssueLineStock($row) {
        var $form = $row.closest('.js-issue-form');
        var unitId = $form.find('.js-issue-unit').val();
        var itemId = $row.find('.js-issue-item-select').val();
        var lotsUrl = $form.data('lots-url');

        if (!unitId || !itemId || !lotsUrl) {
            return;
        }

        $.getJSON(lotsUrl, { unit_id: unitId, item_id: itemId }).done(function (res) {
            if (res.error || !res.data) {
                return;
            }
            $row.find('.js-issue-on-hand').val(formatNumber(res.data.on_hand_qty, 3));

            var $lotSelect = $row.find('.js-issue-lot-select');
            var prevVal = $lotSelect.val();
            $lotSelect.empty().append('<option value="">' + escapeHtml(window.trans('Select lot')) + '</option>');

            (res.data.lots || []).forEach(function (lot) {
                var label = lot.receipt_code + ' (' + lot.receipt_date + ') — ' + window.trans('Remaining') + ': ' + formatNumber(lot.remaining_qty, 3) + ' @ ' + formatNumber(lot.effective_unit_price, 0);
                $lotSelect.append('<option value="' + lot.id + '">' + escapeHtml(label) + '</option>');
            });

            if (prevVal) {
                $lotSelect.val(prevVal);
            }
        });
    }

    function triggerIssuePreview($form) {
        var previewUrl = $form.data('preview-url');
        var unitId = $form.find('.js-issue-unit').val();
        var method = $form.find('.js-issue-costing-method').val();
        if (!previewUrl || !unitId) {
            return;
        }

        reindexIssueLines($form);

        var items = [];
        $form.find('.js-issue-line').each(function () {
            var itemId = $(this).find('.js-issue-item-select').val();
            var qty = parseFloat($(this).find('.js-issue-qty').val() || 0);
            var lotId = $(this).find('.js-issue-lot-select').val();
            if (itemId && qty > 0) {
                items.push({
                    item_id: itemId,
                    qty: qty,
                    requested_receipt_item_id: lotId || null
                });
            }
        });

        var $previewCard = $form.find('.js-issue-preview-box');
        if (!items.length) {
            $previewCard.hide();
            return;
        }

        $.ajax({
            url: previewUrl,
            method: 'POST',
            data: {
                unit_id: unitId,
                costing_method: method || null,
                items: items
            }
        }).done(function (res) {
            if (res.error || !res.data) {
                return;
            }

            var $tbody = $previewCard.find('.js-issue-preview-body');
            $tbody.empty();

            (res.data.allocations || []).forEach(function (alloc) {
                var rowHtml = '<tr>' +
                    '<td>' + escapeHtml(alloc.item_name) + '</td>' +
                    '<td><span class="wh-tag wh-tag--blue">' + escapeHtml(alloc.receipt_code || '-') + '</span> <small class="wh-muted">' + escapeHtml(alloc.receipt_date || '') + '</small></td>' +
                    '<td class="wh-table__num">' + formatNumber(alloc.qty, 3) + ' ' + escapeHtml(alloc.unit_of_measure) + '</td>' +
                    '<td class="wh-table__num">' + formatNumber(alloc.unit_price, 3) + '</td>' +
                    '<td class="wh-table__num"><strong>' + formatNumber(alloc.amount, 0) + '</strong></td>' +
                    '</tr>';
                $tbody.append(rowHtml);
            });

            $previewCard.find('.js-issue-preview-total').text(formatNumber(res.data.total_amount, 0));
            $previewCard.find('.js-issue-preview-shortage').toggle(Boolean(res.data.has_shortage));
            $previewCard.show();
        });
    }

    $(document).on('change', '.js-issue-form .js-issue-unit', function () {
        var $form = $(this).closest('.js-issue-form');
        var unitCosting = $(this).find('option:selected').data('costing') || 'fifo';
        var $methodSelect = $form.find('.js-issue-costing-method');
        if ($methodSelect.val() !== 'specific_lot') {
            $methodSelect.val(unitCosting);
        }
        syncIssueFormCostingAndTransfer($form);
        $form.find('.js-issue-line').each(function () {
            refreshIssueLineStock($(this));
        });
        triggerIssuePreview($form);
    });

    $(document).on('change', '.js-issue-form .js-issue-reason, .js-issue-form .js-issue-costing-method', function () {
        var $form = $(this).closest('.js-issue-form');
        syncIssueFormCostingAndTransfer($form);
        triggerIssuePreview($form);
    });

    $(document).on('change', '.js-issue-form .js-issue-item-select', function () {
        var $row = $(this).closest('.js-issue-line');
        refreshIssueLineStock($row);
        triggerIssuePreview($row.closest('.js-issue-form'));
    });

    $(document).on('change input', '.js-issue-form .js-issue-qty, .js-issue-form .js-issue-lot-select', function () {
        triggerIssuePreview($(this).closest('.js-issue-form'));
    });

    $(document).on('click', '.js-add-issue-line', function () {
        var $form = $(this).closest('.js-issue-form');
        var $tbody = $form.find('.js-issue-lines-body');
        var $clone = $tbody.find('.js-issue-line').first().clone();
        $clone.find('.js-issue-qty').val('1');
        $clone.find('.js-issue-on-hand').val('0');
        $clone.find('.js-issue-item-select').prop('selectedIndex', 0);
        $tbody.append($clone);
        reindexIssueLines($form);
        refreshIssueLineStock($clone);
        triggerIssuePreview($form);
    });

    $(document).on('click', '.js-remove-issue-line', function () {
        var $form = $(this).closest('.js-issue-form');
        if ($form.find('.js-issue-line').length <= 1) {
            if (window.toastr) {
                window.toastr.warning(window.trans('A voucher must have at least one item line.'));
            }
            return;
        }
        $(this).closest('.js-issue-line').remove();
        reindexIssueLines($form);
        triggerIssuePreview($form);
    });

    // Receipt Adjustment Live Simulation
    $(document).on('click', '.js-preview-adjustment', function () {
        var $form = $(this).closest('.js-adjustment-form');
        var url = $(this).data('preview-url');
        var items = [];

        $form.find('.js-adj-line').each(function () {
            items.push({
                stock_receipt_item_id: $(this).find('.js-adj-receipt-item-id').val(),
                new_qty: $(this).find('.js-adj-new-qty').val(),
                new_unit_price: $(this).find('.js-adj-new-price').val()
            });
        });

        $.ajax({
            url: url,
            method: 'POST',
            data: { items: items }
        }).done(function (res) {
            if (res.error || !res.data) {
                return;
            }

            var data = res.data;
            var $box = $('.js-adjustment-preview-box');
            $box.find('.js-adj-method-label').text(data.costing_method_label);
            $box.find('.js-adj-inv-delta').text(formatNumber(data.total_inventory_value_delta, 0));
            $box.find('.js-adj-cogs-delta').text(formatNumber(data.total_cogs_delta, 0));
            $box.find('.js-adj-issue-count').text(data.affected_issue_count);
            $box.find('.js-adj-discrepancy-alert').toggle(Boolean(data.has_discrepancy));

            var $linesBody = $box.find('.js-adj-lines-body');
            $linesBody.empty();
            (data.lines || []).forEach(function (line) {
                var discBadge = line.shortage_discrepancy_qty > 0
                    ? '<span class="wh-tag wh-tag--bad">' + formatNumber(line.shortage_discrepancy_qty, 3) + '</span>'
                    : '<span class="wh-tag wh-tag--ok">0</span>';

                $linesBody.append(
                    '<tr>' +
                    '<td>' + escapeHtml(line.item_name) + '</td>' +
                    '<td class="wh-table__num">' + formatNumber(line.old_qty, 3) + ' -> ' + formatNumber(line.new_qty, 3) + '</td>' +
                    '<td class="wh-table__num">' + formatNumber(line.applied_stock_qty_delta, 3) + '</td>' +
                    '<td class="wh-table__num">' + discBadge + '</td>' +
                    '<td class="wh-table__num">' + formatNumber(line.old_unit_price, 0) + ' -> ' + formatNumber(line.new_unit_price, 0) + '</td>' +
                    '<td class="wh-table__num">' + formatNumber(line.inventory_value_delta, 0) + '</td>' +
                    '<td class="wh-table__num">' + formatNumber(line.cogs_value_delta, 0) + '</td>' +
                    '</tr>'
                );
            });

            var $impactsBody = $box.find('.js-adj-impacts-body');
            $impactsBody.empty();
            (data.impacts_preview || []).forEach(function (imp) {
                $impactsBody.append(
                    '<tr>' +
                    '<td>' + escapeHtml(imp.issue_code) + '</td>' +
                    '<td>' + escapeHtml(imp.issue_date) + '</td>' +
                    '<td class="wh-table__num">' + formatNumber(imp.affected_qty, 3) + '</td>' +
                    '<td class="wh-table__num">' + formatNumber(imp.old_unit_cost, 3) + '</td>' +
                    '<td class="wh-table__num">' + formatNumber(imp.new_unit_cost, 3) + '</td>' +
                    '<td class="wh-table__num"><strong>' + formatNumber(imp.cogs_delta, 0) + '</strong></td>' +
                    '</tr>'
                );
            });

            $box.find('.js-adj-impacts-wrap').toggle((data.impacts_preview || []).length > 0);
            $box.show();
        }).fail(function (xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) || window.trans('Unable to simulate adjustment.');
            if (window.toastr) {
                window.toastr.error(msg);
            }
        });
    });

    // Inventory Lot Breakdown Modal
    $(document).on('click', '.js-view-inventory-lots', function () {
        var triggerEl = this;
        var url = $(this).data('lots-url');
        var $modal = $('#js-inventory-lots-modal');

        $.getJSON(url).done(function (res) {
            if (res.error || !res.data) {
                return;
            }
            $modal.find('.js-lots-title').text(res.data.unit_name + ' — ' + res.data.item_name);

            var $lotsBody = $modal.find('.js-lots-body');
            $lotsBody.empty();
            (res.data.lots || []).forEach(function (lot) {
                $lotsBody.append(
                    '<tr>' +
                    '<td><span class="wh-tag wh-tag--blue"><span class="wh-code">' + escapeHtml(lot.receipt_code) + '</span></span></td>' +
                    '<td>' + escapeHtml(lot.receipt_date) + '</td>' +
                    '<td class="wh-table__num">' + escapeHtml(lot.effective_qty) + '</td>' +
                    '<td class="wh-table__num">' + escapeHtml(lot.issued_qty) + '</td>' +
                    '<td class="wh-table__num"><strong>' + escapeHtml(lot.remaining_qty) + '</strong></td>' +
                    '<td class="wh-table__num">' + escapeHtml(lot.effective_unit_price) + '</td>' +
                    '<td class="wh-table__num">' + escapeHtml(lot.remaining_value) + '</td>' +
                    '</tr>'
                );
            });

            var $movBody = $modal.find('.js-movements-body');
            $movBody.empty();
            (res.data.movements || []).forEach(function (m) {
                $movBody.append(
                    '<tr>' +
                    '<td>' + escapeHtml(m.date) + '</td>' +
                    '<td>' + escapeHtml(m.type) + '</td>' +
                    '<td><span class="wh-code">' + escapeHtml(m.reference_code) + '</span></td>' +
                    '<td class="wh-table__num">' + escapeHtml(m.qty_change) + '</td>' +
                    '<td class="wh-table__num">' + escapeHtml(m.unit_cost) + '</td>' +
                    '<td class="wh-table__num"><strong>' + escapeHtml(m.balance_qty_after) + '</strong></td>' +
                    '</tr>'
                );
            });

            openModal($modal, triggerEl);
        });
    });

    // Edit Unit / Item / User Modals
    $(document).on('click', '.js-edit-unit', function () {
        var $btn = $(this);
        var $modal = $('#js-edit-unit-modal');
        $modal.find('form').attr('action', $btn.data('action'));
        $modal.find('input[name="code"]').val($btn.data('code'));
        $modal.find('input[name="name"]').val($btn.data('name'));
        $modal.find('select[name="type"]').val($btn.data('type'));
        $modal.find('input[name="manager_name"]').val($btn.data('manager'));
        $modal.find('select[name="costing_method"]').val($btn.data('costing'));
        $modal.find('input[name="is_active"]').prop('checked', Boolean(Number($btn.data('active'))));
        openModal($modal, this);
    });

    $(document).on('click', '.js-edit-item', function () {
        var $btn = $(this);
        var $modal = $('#js-edit-item-modal');
        $modal.find('form').attr('action', $btn.data('action'));
        $modal.find('input[name="code"]').val($btn.data('code'));
        $modal.find('input[name="name"]').val($btn.data('name'));
        $modal.find('select[name="item_category_id"]').val($btn.data('category'));
        $modal.find('input[name="unit_of_measure"]').val($btn.data('uom'));
        $modal.find('input[name="min_stock"]').val($btn.data('min-stock'));
        $modal.find('input[name="is_active"]').prop('checked', Boolean(Number($btn.data('active'))));
        openModal($modal, this);
    });

    $(document).on('click', '.js-edit-user', function () {
        var $btn = $(this);
        var $modal = $('#js-edit-user-modal');
        $modal.find('form').attr('action', $btn.data('action'));
        $modal.find('input[name="name"]').val($btn.data('name'));
        $modal.find('input[name="username"]').val($btn.data('username'));
        $modal.find('input[name="email"]').val($btn.data('email'));
        $modal.find('select[name="role_id"]').val($btn.data('role'));
        $modal.find('select[name="unit_id"]').val($btn.data('unit') || '');
        $modal.find('input[name="expires_at"]').val($btn.data('expires') || '');
        $modal.find('input[name="is_active"]').prop('checked', Boolean(Number($btn.data('active'))));
        $modal.find('input[name="password"]').val('');
        openModal($modal, this);
    });

    // Role Matrix Column Toggle
    $(document).on('click', '.js-toggle-role-column', function () {
        var roleId = $(this).data('role-id');
        var $boxes = $('.js-perm-checkbox[data-role-id="' + roleId + '"]');
        var allChecked = $boxes.length === $boxes.filter(':checked').length;
        $boxes.prop('checked', !allChecked);
    });

    // Report Section Tabs Active Indicator
    $(document).on('click', '.wh-tabs__item', function () {
        $(this).closest('.wh-tabs').find('.wh-tabs__item').removeClass('wh-tabs__item--active');
        $(this).addClass('wh-tabs__item--active');
    });

    // Double-Submit Guard for POST Forms
    $(document).on('submit', 'form[method="POST"], form[method="post"]', function (e) {
        if (e.isDefaultPrevented()) {
            return;
        }
        var $form = $(this);
        if ($form.data('whSubmitting')) {
            e.preventDefault();
            return;
        }
        $form.data('whSubmitting', true);

        var submitter = (e.originalEvent && e.originalEvent.submitter) || null;
        var $btn = submitter ? $(submitter) : $form.find('button[type="submit"]').first();
        if ($btn.length) {
            $btn.addClass('is-loading');
            window.setTimeout(function () {
                $btn.prop('disabled', true);
            }, 0);
        }
    });

    $(window).on('pageshow', function () {
        $('form').removeData('whSubmitting');
        $('.wh-btn.is-loading').removeClass('is-loading').prop('disabled', false);
    });

    $(function () {
        initCsrfAjax();

        $('.js-receipt-form').each(function () {
            toggleSourceIssueLookup($(this));
            recalculateReceiptForm($(this));
        });

        $('.js-issue-form').each(function () {
            syncIssueFormCostingAndTransfer($(this));
            $(this).find('.js-issue-line').each(function () {
                refreshIssueLineStock($(this));
            });
            triggerIssuePreview($(this));
        });

        if (typeof window.Fancybox !== 'undefined') {
            window.Fancybox.bind('[data-fancybox="receipt-docs"]', {});
        }
    });
})(jQuery);
