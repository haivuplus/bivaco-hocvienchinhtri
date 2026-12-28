/* Warehouse Management System - jQuery Module (.js-* hooks only) */
(function ($) {
    'use strict';


    function formatNumber(num, decimals) {
        var dec = typeof decimals === 'number' ? decimals : 0;
        var val = Number(num || 0);
        return val.toLocaleString('vi-VN', {
            minimumFractionDigits: 0,
            maximumFractionDigits: dec
        });
    }

    function formatMoney(amount, withSymbol) {
        var rounded = Math.round(Number(amount || 0));
        if (Object.is(rounded, -0) || rounded === 0) {
            rounded = 0;
        }
        var formatted = rounded.toLocaleString('en-US', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });

        return withSymbol === false ? formatted : formatted + ' ₫';
    }

    function parseFormattedNumber(value) {
        if (value === null || value === undefined || value === '') {
            return 0;
        }
        var cleaned = String(value).replace(/,/g, '').trim();
        var parsed = parseFloat(cleaned);

        return Number.isNaN(parsed) ? 0 : parsed;
    }

    function formatNumericString(raw, maxDecimals, finalize) {
        var str = String(raw === null || raw === undefined ? '' : raw);
        if (str.trim() === '') {
            return '';
        }

        var dec = typeof maxDecimals === 'number' && !Number.isNaN(maxDecimals) ? maxDecimals : 2;
        var cleaned = str.replace(/[^\d.]/g, '');
        if (!cleaned) {
            return '';
        }

        var firstDot = cleaned.indexOf('.');
        var intPart = firstDot >= 0 ? cleaned.slice(0, firstDot) : cleaned;
        var decPart = '';
        var hasDot = firstDot >= 0 && dec > 0;

        if (hasDot) {
            decPart = cleaned.slice(firstDot + 1).replace(/\./g, '').slice(0, dec);
        }

        intPart = intPart.replace(/^0+(?=\d)/, '');
        if (intPart === '' && hasDot) {
            intPart = '0';
        }

        var groupedInt = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

        if (!hasDot) {
            return groupedInt;
        }

        if (finalize) {
            decPart = decPart.replace(/0+$/, '');
            return decPart ? groupedInt + '.' + decPart : groupedInt;
        }

        return groupedInt + '.' + decPart;
    }

    function syncNumericValidity(el) {
        var $el = $(el);
        var raw = $el.val();
        el.setCustomValidity('');

        if (!raw || String(raw).trim() === '') {
            return;
        }

        var num = parseFormattedNumber(raw);
        var minAttr = $el.attr('data-min');
        var maxAttr = $el.attr('data-max');

        if (minAttr !== undefined && minAttr !== '' && num < parseFloat(minAttr)) {
            el.setCustomValidity(window.trans('Value must be at least :min.').replace(':min', minAttr));
            return;
        }

        if (maxAttr !== undefined && maxAttr !== '' && num > parseFloat(maxAttr)) {
            el.setCustomValidity(window.trans('Value must be less than or equal to :max.').replace(':max', maxAttr));
        }
    }

    function formatNumericElement($el, preserveCursor, finalize) {
        if (!$el || !$el.length) {
            return;
        }
        var el = $el.get(0);
        var raw = $el.val();
        var maxDec = parseInt($el.attr('data-decimals') || '2', 10);

        var tokensBefore = 0;
        var hadCursor = preserveCursor && document.activeElement === el && typeof el.selectionStart === 'number';
        if (hadCursor) {
            tokensBefore = raw.slice(0, el.selectionStart).replace(/[^\d.]/g, '').length;
        }

        var formatted = formatNumericString(raw, maxDec, Boolean(finalize));
        if (formatted !== raw) {
            $el.val(formatted);
            if (hadCursor) {
                var pos = formatted.length;
                if (tokensBefore === 0) {
                    pos = 0;
                } else {
                    var seen = 0;
                    for (var i = 0; i < formatted.length; i++) {
                        if (/[\d.]/.test(formatted.charAt(i))) {
                            seen++;
                            if (seen === tokensBefore) {
                                pos = i + 1;
                                break;
                            }
                        }
                    }
                }
                el.setSelectionRange(pos, pos);
            }
        }

        syncNumericValidity(el);
    }

    // Live comma thousands separator on all numeric & money inputs
    $(document).on('input', '.js-numeric-input', function () {
        formatNumericElement($(this), true, false);
    });

    $(document).on('blur', '.js-numeric-input', function () {
        formatNumericElement($(this), false, true);
    });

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

    function initSelect2Ajax($scope) {
        if (typeof $.fn.select2 !== 'function') {
            return;
        }

        var $targets = ($scope && $scope.length ? $scope.find('select.js-select2-ajax') : $('select.js-select2-ajax'))
            .filter(function () {
                return !$(this).hasClass('select2-hidden-accessible');
            });

        $targets.each(function () {
            var $select = $(this);
            var url = $select.data('ajax-url');
            if (!url) {
                return;
            }

            var isLotSelect = Boolean(Number($select.data('lot-select')));
            var isIssueItemSelect = $select.hasClass('js-issue-item-select');
            var allowClear = Boolean($select.data('allow-clear')) && !$select.prop('required');
            var placeholder = $select.data('placeholder') || window.trans('Select an option');
            var $modalDialog = $select.closest('.wh-modal__dialog');

            var options = {
                width: '100%',
                placeholder: placeholder,
                allowClear: allowClear,
                minimumInputLength: 0,
                language: {
                    noResults: function () {
                        return window.trans('No matches found');
                    },
                    searching: function () {
                        return window.trans('Searching...');
                    },
                    loadingMore: function () {
                        return window.trans('Loading more results...');
                    },
                    errorLoading: function () {
                        return window.trans('Unable to load results.');
                    }
                },
                ajax: {
                    url: url,
                    dataType: 'json',
                    delay: 250,
                    cache: !isIssueItemSelect,
                    data: function (params) {
                        var query = {
                            q: params.term || '',
                            page: params.page || 1
                        };

                        if (isLotSelect) {
                            query.unit_id = $select.closest('.js-issue-form').find('.js-issue-unit').val() || '';
                            query.item_id = $select.closest('.js-issue-line').find('.js-issue-item-select').val() || '';
                            return query;
                        }

                        if (isIssueItemSelect) {
                            var excludeIds = [];
                            $select.closest('.js-issue-form').find('.js-issue-item-select').not($select).each(function () {
                                var selectedVal = $(this).val();
                                if (selectedVal) {
                                    excludeIds.push(selectedVal);
                                }
                            });
                            if (excludeIds.length) {
                                query.exclude_ids = excludeIds;
                            }
                        }

                        if ($select.data('scope')) {
                            query.scope = $select.data('scope');
                        }
                        if ($select.data('active-only')) {
                            query.active_only = 1;
                        }
                        if ($select.data('with-costing')) {
                            query.with_costing = 1;
                        }
                        if ($select.data('with-uom')) {
                            query.with_uom = 1;
                        }
                        if ($select.data('include-all-units')) {
                            query.include_all_units = 1;
                        }

                        return query;
                    },
                    processResults: function (res) {
                        if (isLotSelect) {
                            var lotData = (res && res.data) || {};
                            return {
                                results: lotData.lots || [],
                                pagination: lotData.pagination || { more: false }
                            };
                        }

                        return {
                            results: (res && res.results) || [],
                            pagination: (res && res.pagination) || { more: false }
                        };
                    }
                }
            };

            if ($modalDialog.length) {
                options.dropdownParent = $modalDialog;
            }

            $select.select2(options);
        });
    }

    function setSelect2Option($select, value, label, attrs) {
        if (!$select || !$select.length) {
            return;
        }

        var strVal = value === null || value === undefined ? '' : String(value);
        if (!strVal) {
            $select.val('').trigger('change');
            return;
        }

        var $existing = $select.find('option').filter(function () {
            return String($(this).val()) === strVal;
        }).first();

        if ($existing.length) {
            if (label) {
                $existing.text(label);
            }
        } else {
            var opt = new Option(label || strVal, strVal, true, true);
            $select.append(opt);
            $existing = $(opt);
        }

        if (attrs && attrs.uom !== undefined) {
            $existing.attr('data-uom', attrs.uom).data('uom', attrs.uom);
        }
        if (attrs && attrs.costing !== undefined) {
            $existing.attr('data-costing', attrs.costing).data('costing', attrs.costing);
        }

        $select.val(strVal).trigger('change');
    }

    function cloneRowWithSelect2($templateRow) {
        var $selects = $templateRow.find('select.js-select2-ajax.select2-hidden-accessible');
        $selects.each(function () {
            $(this).select2('destroy');
        });

        var $clone = $templateRow.clone();

        initSelect2Ajax($templateRow);

        return $clone;
    }

    var suppressNextModalEsc = false;

    $(document).on('select2:closing', 'select.js-select2-ajax', function () {
        suppressNextModalEsc = true;
        window.setTimeout(function () {
            suppressNextModalEsc = false;
        }, 60);
    });

    $(document).on('select2:select', 'select.js-select2-ajax', function (e) {
        var data = e.params && e.params.data ? e.params.data : null;
        if (!data) {
            return;
        }

        var $select = $(this);
        var $opt = $select.find('option').filter(function () {
            return String($(this).val()) === String(data.id);
        }).first();

        if (data.unit_of_measure !== undefined) {
            $opt.attr('data-uom', data.unit_of_measure).data('uom', data.unit_of_measure);
        }
        if (data.costing_method !== undefined) {
            $opt.attr('data-costing', data.costing_method).data('costing', data.costing_method);
        }

        if ($select.hasClass('js-receipt-item-select')) {
            recalculateReceiptForm($select.closest('.js-receipt-form'));
        }
        if ($select.hasClass('js-issue-unit')) {
            syncIssueCostingFromUnit($select.closest('.js-issue-form'), data.costing_method);
        }
    });

    $(document).on('select2:open', function () {
        var searchField = document.querySelector('.select2-container--open .select2-search__field');
        if (searchField && !searchField.getAttribute('aria-label')) {
            searchField.setAttribute('aria-label', window.trans('Search...'));
            searchField.setAttribute('placeholder', window.trans('Search...'));
        }
    });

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
            if (suppressNextModalEsc || $('.select2-container--open').length) {
                suppressNextModalEsc = false;
                $activeModal.find('select.js-select2-ajax').select2('close');
                return;
            }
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

            var qty = parseFormattedNumber($row.find('.js-line-qty').val());
            var price = parseFormattedNumber($row.find('.js-line-price').val());
            var vat = parseFormattedNumber($row.find('.js-line-vat').val());

            var sub = Math.round(qty * price * 100) / 100;
            var vatAmt = Math.round(sub * (vat / 100) * 100) / 100;
            var total = Math.round((sub + vatAmt) * 100) / 100;

            $row.find('.js-line-subtotal').text(formatMoney(sub));
            $row.find('.js-line-total').text(formatMoney(total));

            grandSub += sub;
            grandVat += vatAmt;
            grandTotal += total;
        });

        $form.find('.js-receipt-grand-subtotal').text(formatMoney(grandSub));
        $form.find('.js-receipt-grand-vat').text(formatMoney(grandVat));
        $form.find('.js-receipt-grand-total').text(formatMoney(grandTotal));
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
        var $firstRow = $tbody.find('.js-receipt-line').first();
        var $clone = cloneRowWithSelect2($firstRow);
        $clone.find('.js-numeric-input').each(function () {
            var field = $(this).data('field');
            $(this).val(field === 'qty' ? '1' : '0');
            formatNumericElement($(this), false, true);
        });
        $clone.find('select').prop('selectedIndex', 0);
        $tbody.append($clone);
        initSelect2Ajax($clone);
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
            var $firstRow = $tbody.find('.js-receipt-line').first();
            var $template = cloneRowWithSelect2($firstRow);
            $tbody.empty();

            res.data.items.forEach(function (line) {
                var $row = $template.clone();
                var $itemSelect = $row.find('.js-receipt-item-select');
                setSelect2Option($itemSelect, line.item_id, line.item_text, { uom: line.unit_of_measure || '' });
                $row.find('.js-line-qty').val(line.qty);
                $row.find('.js-line-price').val(line.unit_price);
                $row.find('.js-line-vat').val(line.vat_rate || 0);
                $row.find('.js-numeric-input').each(function () {
                    formatNumericElement($(this), false, true);
                });
                $tbody.append($row);
                initSelect2Ajax($row);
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

        if (!itemId) {
            $row.find('.js-issue-on-hand').val('0');
            return;
        }

        if (!unitId || !lotsUrl) {
            return;
        }

        $.getJSON(lotsUrl, { unit_id: unitId, item_id: itemId, per_page: 1 }).done(function (res) {
            if (res.error || !res.data) {
                return;
            }
            $row.find('.js-issue-on-hand').val(formatNumericString(res.data.on_hand_qty, 3, true));
        });
    }

    var issuePreviewSeq = 0;
    var issuePreviewTimer = null;

    function triggerIssuePreview($form) {
        if (issuePreviewTimer) {
            window.clearTimeout(issuePreviewTimer);
            issuePreviewTimer = null;
        }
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
            var qty = parseFormattedNumber($(this).find('.js-issue-qty').val());
            var lotId = $(this).find('.js-issue-lot-select').val();
            if (method === 'specific_lot' && !lotId) {
                return;
            }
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
            issuePreviewSeq++;
            $previewCard.hide();
            return;
        }

        var seq = ++issuePreviewSeq;

        $.ajax({
            url: previewUrl,
            method: 'POST',
            data: {
                unit_id: unitId,
                costing_method: method || null,
                items: items
            }
        }).done(function (res) {
            if (seq !== issuePreviewSeq || res.error || !res.data) {
                return;
            }

            var $tbody = $previewCard.find('.js-issue-preview-body');
            $tbody.empty();

            (res.data.allocations || []).forEach(function (alloc) {
                var rowHtml = '<tr>' +
                    '<td>' + escapeHtml(alloc.item_name) + '</td>' +
                    '<td><span class="wh-tag wh-tag--blue">' + escapeHtml(alloc.receipt_code || '-') + '</span> <small class="wh-muted">' + escapeHtml(alloc.receipt_date || '') + '</small></td>' +
                    '<td class="wh-table__num">' + formatNumber(alloc.qty, 3) + ' ' + escapeHtml(alloc.unit_of_measure) + '</td>' +
                    '<td class="wh-table__num">' + formatMoney(alloc.unit_price) + '</td>' +
                    '<td class="wh-table__num"><strong>' + formatMoney(alloc.amount) + '</strong></td>' +
                    '</tr>';
                $tbody.append(rowHtml);
            });

            $previewCard.find('.js-issue-preview-total').text(formatMoney(res.data.total_amount));
            $previewCard.find('.js-issue-preview-shortage').toggle(Boolean(res.data.has_shortage));
            $previewCard.show();
        });
    }

    function syncIssueCostingFromUnit($form, explicitCosting) {
        var $unitSelect = $form.find('.js-issue-unit');
        var $selectedOpt = $unitSelect.find('option:selected');
        var select2Costing = ($unitSelect.hasClass('select2-hidden-accessible') && typeof $unitSelect.select2 === 'function')
            ? (($unitSelect.select2('data')[0] || {}).costing_method || '')
            : '';
        var unitCosting = explicitCosting || $selectedOpt.data('costing') || select2Costing || 'fifo';

        if ($selectedOpt.length) {
            $selectedOpt.attr('data-costing', unitCosting).data('costing', unitCosting);
        }

        $form.find('.js-issue-costing-method').val(unitCosting);
        syncIssueFormCostingAndTransfer($form);
    }

    $(document).on('change', '.js-issue-form .js-issue-unit', function () {
        var $form = $(this).closest('.js-issue-form');
        syncIssueCostingFromUnit($form);
        $form.find('.js-issue-line').each(function () {
            $(this).find('.js-issue-lot-select').val('').trigger('change');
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
        var $select = $(this);
        var $row = $select.closest('.js-issue-line');
        var $form = $row.closest('.js-issue-form');
        var itemId = $select.val();

        if (itemId) {
            var hasDuplicate = false;
            $form.find('.js-issue-item-select').not($select).each(function () {
                if (String($(this).val()) === String(itemId)) {
                    hasDuplicate = true;
                    return false;
                }
            });

            if (hasDuplicate) {
                $select.empty().append('<option value=""></option>').val('').trigger('change.select2');
                $row.find('.js-issue-on-hand').val('0');
                $row.find('.js-issue-lot-select').val('').trigger('change');
                if (window.toastr) {
                    window.toastr.warning(window.trans('Duplicate items are not allowed in the same issue voucher.'));
                }
                triggerIssuePreview($form);
                return;
            }
        }

        $row.find('.js-issue-lot-select').val('').trigger('change');
        refreshIssueLineStock($row);
        triggerIssuePreview($form);
    });

    $(document).on('input', '.js-issue-form .js-issue-qty', function () {
        var $form = $(this).closest('.js-issue-form');
        if (issuePreviewTimer) {
            window.clearTimeout(issuePreviewTimer);
        }
        issuePreviewTimer = window.setTimeout(function () {
            triggerIssuePreview($form);
        }, 120);
    });

    $(document).on('change', '.js-issue-form .js-issue-qty, .js-issue-form .js-issue-lot-select', function () {
        triggerIssuePreview($(this).closest('.js-issue-form'));
    });

    $(document).on('click', '.js-add-issue-line', function () {
        var $form = $(this).closest('.js-issue-form');
        var $tbody = $form.find('.js-issue-lines-body');
        var $firstRow = $tbody.find('.js-issue-line').first();
        var $clone = cloneRowWithSelect2($firstRow);
        $clone.find('.js-issue-qty').val('1');
        $clone.find('.js-issue-on-hand').val('0');
        $clone.find('.js-issue-item-select').empty().append('<option value=""></option>').val('');
        $clone.find('.js-issue-lot-select').val('');
        $tbody.append($clone);
        initSelect2Ajax($clone);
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
                new_qty: parseFormattedNumber($(this).find('.js-adj-new-qty').val()),
                new_unit_price: parseFormattedNumber($(this).find('.js-adj-new-price').val())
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
            $box.find('.js-adj-inv-delta').text(formatMoney(data.total_inventory_value_delta));
            $box.find('.js-adj-cogs-delta').text(formatMoney(data.total_cogs_delta));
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
                    '<td class="wh-table__num">' + formatMoney(line.old_unit_price) + ' -> ' + formatMoney(line.new_unit_price) + '</td>' +
                    '<td class="wh-table__num">' + formatMoney(line.inventory_value_delta) + '</td>' +
                    '<td class="wh-table__num">' + formatMoney(line.cogs_value_delta) + '</td>' +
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
                    '<td class="wh-table__num">' + formatMoney(imp.old_unit_cost) + '</td>' +
                    '<td class="wh-table__num">' + formatMoney(imp.new_unit_cost) + '</td>' +
                    '<td class="wh-table__num"><strong>' + formatMoney(imp.cogs_delta) + '</strong></td>' +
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
        var $typeSelect = $modal.find('select[name="type"]');
        $typeSelect.val($btn.data('type'));
        if (!$typeSelect.val()) {
            $typeSelect.val('warehouse');
        }
        setSelect2Option($modal.find('select[name="unit_group_id"]'), $btn.data('group'), $btn.data('group-name'));
        setSelect2Option($modal.find('select[name="department_id"]'), $btn.data('department'), $btn.data('department-name'));
        $modal.find('input[name="manager_name"]').val($btn.data('manager'));
        $modal.find('input[name="storekeeper_name"]').val($btn.data('storekeeper'));
        $modal.find('input[name="department_head_name"]').val($btn.data('department-head'));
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
        setSelect2Option($modal.find('select[name="item_category_id"]'), $btn.data('category'), $btn.data('category-name'));
        $modal.find('input[name="unit_of_measure"]').val($btn.data('uom'));
        var $minStock = $modal.find('input[name="min_stock"]');
        $minStock.val($btn.data('min-stock'));
        formatNumericElement($minStock, false, true);
        $modal.find('input[name="is_active"]').prop('checked', Boolean(Number($btn.data('active'))));
        openModal($modal, this);
    });

    $(document).on('click', '.js-edit-category', function () {
        var $btn = $(this);
        var $modal = $('#js-edit-category-modal');
        $modal.find('form').attr('action', $btn.data('action'));
        $modal.find('input[name="name"]').val($btn.data('name'));
        openModal($modal, this);
    });

    $(document).on('click', '.js-edit-role', function () {
        var $btn = $(this);
        var $modal = $('#js-edit-role-modal');
        $modal.find('form').attr('action', $btn.data('action'));
        $modal.find('input[name="label"]').val($btn.data('label'));
        $modal.find('input[name="description"]').val($btn.data('description') || '');
        openModal($modal, this);
    });

    $(document).on('submit', '.js-quick-category-form', function (e) {
        e.preventDefault();
        var $form = $(this);
        if ($form.data('whSubmitting')) {
            return;
        }
        $form.data('whSubmitting', true);

        var $btn = $form.find('button[type="submit"]').first();
        $btn.addClass('is-loading').prop('disabled', true);

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            headers: {
                Accept: 'application/json'
            },
            data: $form.serialize()
        }).done(function (res) {
            if (res && res.data && res.data.id) {
                setSelect2Option($('#create_item_category'), res.data.id, res.data.name);
            }
            $form[0].reset();
            closeModal($form.closest('.wh-modal'));
            if (window.toastr) {
                window.toastr.success((res && res.message) || window.trans('Item category created successfully.'));
            }
        }).fail(function (xhr) {
            var errors = xhr.responseJSON && xhr.responseJSON.errors;
            var firstFieldError = errors && errors.name && errors.name[0];
            var msg = firstFieldError || (xhr.responseJSON && xhr.responseJSON.message) || window.trans('Unable to create item category.');
            if (window.toastr) {
                window.toastr.error(msg);
            }
        }).always(function () {
            $form.removeData('whSubmitting');
            $btn.removeClass('is-loading').prop('disabled', false);
        });
    });

    $(document).on('click', '.js-edit-user', function () {
        var $btn = $(this);
        var $modal = $('#js-edit-user-modal');
        $modal.find('form').attr('action', $btn.data('action'));
        $modal.find('input[name="name"]').val($btn.data('name'));
        $modal.find('input[name="username"]').val($btn.data('username'));
        $modal.find('input[name="email"]').val($btn.data('email'));
        $modal.find('select[name="role_id"]').val($btn.data('role'));
        setSelect2Option($modal.find('select[name="position_id"]'), $btn.data('position'), $btn.data('position-name'));
        setSelect2Option($modal.find('select[name="rank_id"]'), $btn.data('rank'), $btn.data('rank-name'));
        setSelect2Option($modal.find('select[name="unit_id"]'), $btn.data('unit'), $btn.data('unit-name'));
        $modal.find('input[name="expires_at"]').val($btn.data('expires') || '');
        $modal.find('input[name="is_active"]').prop('checked', Boolean(Number($btn.data('active'))));
        $modal.find('input[name="password"]').val('');
        openModal($modal, this);
    });

    $(document).on('click', '.js-edit-position', function () {
        var $btn = $(this);
        var $modal = $('#js-edit-position-modal');
        $modal.find('form').attr('action', $btn.data('action'));
        $modal.find('input[name="name"]').val($btn.data('name'));
        openModal($modal, this);
    });

    $(document).on('click', '.js-edit-rank', function () {
        var $btn = $(this);
        var $modal = $('#js-edit-rank-modal');
        $modal.find('form').attr('action', $btn.data('action'));
        $modal.find('input[name="name"]').val($btn.data('name'));
        openModal($modal, this);
    });

    $(document).on('submit', '.js-quick-rank-form', function (e) {
        e.preventDefault();
        var $form = $(this);
        if ($form.data('whSubmitting')) {
            return;
        }
        $form.data('whSubmitting', true);

        var $btn = $form.find('button[type="submit"]').first();
        $btn.addClass('is-loading').prop('disabled', true);

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            headers: {
                Accept: 'application/json'
            },
            data: $form.serialize()
        }).done(function (res) {
            if (res && res.data && res.data.id) {
                setSelect2Option($('#create_user_rank'), res.data.id, res.data.name);
            }
            $form[0].reset();
            closeModal($form.closest('.wh-modal'));
            if (window.toastr) {
                window.toastr.success((res && res.message) || window.trans('Rank created successfully.'));
            }
        }).fail(function (xhr) {
            var errors = xhr.responseJSON && xhr.responseJSON.errors;
            var firstFieldError = errors && errors.name && errors.name[0];
            var msg = firstFieldError || (xhr.responseJSON && xhr.responseJSON.message) || window.trans('Unable to create rank.');
            if (window.toastr) {
                window.toastr.error(msg);
            }
        }).always(function () {
            $form.removeData('whSubmitting');
            $btn.removeClass('is-loading').prop('disabled', false);
        });
    });

    $(document).on('click', '.js-edit-unit-group', function () {
        var $btn = $(this);
        var $modal = $('#js-edit-unit-group-modal');
        $modal.find('form').attr('action', $btn.data('action'));
        $modal.find('input[name="name"]').val($btn.data('name'));
        openModal($modal, this);
    });

    $(document).on('click', '.js-edit-department', function () {
        var $btn = $(this);
        var $modal = $('#js-edit-department-modal');
        $modal.find('form').attr('action', $btn.data('action'));
        $modal.find('input[name="code"]').val($btn.data('code'));
        $modal.find('input[name="name"]').val($btn.data('name'));
        $modal.find('input[name="is_active"]').prop('checked', Boolean(Number($btn.data('active'))));
        openModal($modal, this);
    });

    $(document).on('submit', '.js-quick-department-form', function (e) {
        e.preventDefault();
        var $form = $(this);
        if ($form.data('whSubmitting')) {
            return;
        }
        $form.data('whSubmitting', true);

        var $btn = $form.find('button[type="submit"]').first();
        $btn.addClass('is-loading').prop('disabled', true);

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            headers: {
                Accept: 'application/json'
            },
            data: $form.serialize()
        }).done(function (res) {
            if (res && res.data && res.data.id) {
                setSelect2Option($('#create_unit_department_id'), res.data.id, res.data.name);
            }
            $form[0].reset();
            closeModal($form.closest('.wh-modal'));
            if (window.toastr) {
                window.toastr.success((res && res.message) || window.trans('Department created successfully.'));
            }
        }).fail(function (xhr) {
            var errors = xhr.responseJSON && xhr.responseJSON.errors;
            var firstFieldError = errors && ((errors.name && errors.name[0]) || (errors.code && errors.code[0]));
            var msg = firstFieldError || (xhr.responseJSON && xhr.responseJSON.message) || window.trans('Unable to create department.');
            if (window.toastr) {
                window.toastr.error(msg);
            }
        }).always(function () {
            $form.removeData('whSubmitting');
            $btn.removeClass('is-loading').prop('disabled', false);
        });
    });

    $(document).on('submit', '.js-quick-unit-group-form', function (e) {
        e.preventDefault();
        var $form = $(this);
        if ($form.data('whSubmitting')) {
            return;
        }
        $form.data('whSubmitting', true);

        var $btn = $form.find('button[type="submit"]').first();
        $btn.addClass('is-loading').prop('disabled', true);

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            headers: {
                Accept: 'application/json'
            },
            data: $form.serialize()
        }).done(function (res) {
            if (res && res.data && res.data.id) {
                setSelect2Option($('#create_unit_group_id'), res.data.id, res.data.name);
            }
            $form[0].reset();
            closeModal($form.closest('.wh-modal'));
            if (window.toastr) {
                window.toastr.success((res && res.message) || window.trans('Unit group created successfully.'));
            }
        }).fail(function (xhr) {
            var errors = xhr.responseJSON && xhr.responseJSON.errors;
            var firstFieldError = errors && errors.name && errors.name[0];
            var msg = firstFieldError || (xhr.responseJSON && xhr.responseJSON.message) || window.trans('Unable to create unit group.');
            if (window.toastr) {
                window.toastr.error(msg);
            }
        }).always(function () {
            $form.removeData('whSubmitting');
            $btn.removeClass('is-loading').prop('disabled', false);
        });
    });

    $(document).on('submit', '.js-quick-position-form', function (e) {
        e.preventDefault();
        var $form = $(this);
        if ($form.data('whSubmitting')) {
            return;
        }
        $form.data('whSubmitting', true);

        var $btn = $form.find('button[type="submit"]').first();
        $btn.addClass('is-loading').prop('disabled', true);

        $.ajax({
            url: $form.attr('action'),
            method: 'POST',
            headers: {
                Accept: 'application/json'
            },
            data: $form.serialize()
        }).done(function (res) {
            if (res && res.data && res.data.id) {
                setSelect2Option($('#create_user_position'), res.data.id, res.data.name);
            }
            $form[0].reset();
            closeModal($form.closest('.wh-modal'));
            if (window.toastr) {
                window.toastr.success((res && res.message) || window.trans('Position created successfully.'));
            }
        }).fail(function (xhr) {
            var errors = xhr.responseJSON && xhr.responseJSON.errors;
            var firstFieldError = errors && errors.name && errors.name[0];
            var msg = firstFieldError || (xhr.responseJSON && xhr.responseJSON.message) || window.trans('Unable to create position.');
            if (window.toastr) {
                window.toastr.error(msg);
            }
        }).always(function () {
            $form.removeData('whSubmitting');
            $btn.removeClass('is-loading').prop('disabled', false);
        });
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

    // Statutory Reports Auto-Submit on Period / Scope Filter Change
    $(document).on('change', '.js-report-auto-submit', function () {
        var $form = $(this).closest('.js-report-filter-form');
        if ($form.length) {
            $form.trigger('submit');
        }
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

    function formatCompactVnd(value) {
        var num = Number(value || 0);
        if (Math.abs(num) < 1) {
            return '';
        }
        if (Math.abs(num) >= 1000000) {
            var millions = Math.round(num / 100000) / 10;
            return millions + 'tr';
        }
        if (Math.abs(num) >= 1000) {
            return Math.round(num / 1000) + 'k';
        }
        return Math.round(num) + 'đ';
    }

    function initDashboardCharts() {
        if (typeof window.Chart !== 'function') {
            return;
        }

        $('.js-dashboard-monthly-chart').each(function () {
            var canvas = this;
            if (canvas._whChart) {
                return;
            }
            var payload = $(canvas).data('chart');
            if (!payload || !payload.labels) {
                return;
            }

            var maxVal = Math.max(
                1000000,
                Math.max.apply(null, payload.receipts || [0]),
                Math.max.apply(null, payload.issues || [0])
            );

            var barValueLabelsPlugin = {
                id: 'whBarValueLabels',
                afterDatasetsDraw: function (chart) {
                    var ctx = chart.ctx;
                    ctx.save();
                    ctx.font = '600 11.5px Inter, system-ui, sans-serif';
                    ctx.fillStyle = '#0f172a';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';

                    chart.data.datasets.forEach(function (dataset, dsIdx) {
                        var meta = chart.getDatasetMeta(dsIdx);
                        if (!meta || meta.hidden) {
                            return;
                        }
                        meta.data.forEach(function (bar, i) {
                            var rawVal = Number(dataset.data[i] || 0);
                            var label = formatCompactVnd(rawVal);
                            if (label) {
                                ctx.fillText(label, bar.x, bar.y - 4);
                            }
                        });
                    });
                    ctx.restore();
                }
            };

            canvas._whChart = new window.Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: payload.labels,
                    datasets: [
                        {
                            label: window.trans('Receipt'),
                            data: payload.receipts || [],
                            backgroundColor: '#1d5bd6',
                            borderRadius: { topLeft: 6, topRight: 6 },
                            borderSkipped: 'bottom',
                            barPercentage: 0.72,
                            categoryPercentage: 0.56
                        },
                        {
                            label: window.trans('Issue'),
                            data: payload.issues || [],
                            backgroundColor: '#d97706',
                            borderRadius: { topLeft: 6, topRight: 6 },
                            borderSkipped: 'bottom',
                            barPercentage: 0.72,
                            categoryPercentage: 0.56
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 22 }
                    },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            align: 'start',
                            labels: {
                                boxWidth: 10,
                                boxHeight: 10,
                                padding: 14,
                                font: { size: 12 }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    var formatted = formatNumericString(String(Math.round(context.parsed.y || 0)), 0, false);
                                    return context.dataset.label + ': ' + formatted + ' ₫';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { color: '#cbd5e1' },
                            ticks: {
                                color: '#334155',
                                font: { size: 12 }
                            }
                        },
                        y: {
                            display: false,
                            beginAtZero: true,
                            suggestedMax: maxVal * 1.18
                        }
                    }
                },
                plugins: [barValueLabelsPlugin]
            });
        });

        $('.js-dashboard-reason-chart').each(function () {
            var canvas = this;
            if (canvas._whChart) {
                return;
            }
            var payload = $(canvas).data('chart');
            if (!payload || !payload.amounts) {
                return;
            }

            canvas._whChart = new window.Chart(canvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: payload.labels || [],
                    datasets: [{
                        data: payload.amounts || [],
                        backgroundColor: payload.colors || [],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '56%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    var val = Number(context.parsed || 0);
                                    var pct = payload.percents ? payload.percents[context.dataIndex] : 0;
                                    var formatted = formatNumericString(String(Math.round(val)), 0, false);
                                    return context.label + ': ' + formatted + ' ₫ (' + pct + '%)';
                                }
                            }
                        }
                    }
                }
            });
        });
    }

    $(function () {
        initCsrfAjax();
        initSelect2Ajax();
        initDashboardCharts();

        $('.js-numeric-input').each(function () {
            formatNumericElement($(this), false, true);
        });

        $('.js-receipt-form').each(function () {
            toggleSourceIssueLookup($(this));
            recalculateReceiptForm($(this));
        });

        $('.js-issue-form').each(function () {
            var $form = $(this);
            if (!$form.find('.js-issue-costing-method').val()) {
                syncIssueCostingFromUnit($form);
            } else {
                syncIssueFormCostingAndTransfer($form);
            }
            $form.find('.js-issue-line').each(function () {
                refreshIssueLineStock($(this));
            });
            triggerIssuePreview($form);
        });

        if (typeof window.Fancybox !== 'undefined') {
            window.Fancybox.bind('[data-fancybox="receipt-docs"]', {});
        }

        if ($('.js-auto-print').length) {
            window.print();
        }
    });
})(jQuery);
