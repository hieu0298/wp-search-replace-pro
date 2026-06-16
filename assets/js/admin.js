(function ($) {
    'use strict';

    var SAR = {
        PREVIEW_LIMIT: 10,
        lastResults: null,

        init: function () {
            this.bindEvents();
        },

        bindEvents: function () {
            $('#sar-dry-run').on('click', function () { SAR.run(true); });
            $('#sar-live-run').on('click', function () { SAR.run(false); });
            $('#sar-select-all').on('click', function () { SAR.toggleAll(true); });
            $('#sar-deselect-all').on('click', function () { SAR.toggleAll(false); });
            $('#sar-live-run').on('mouseenter', function () { $('#sar-backup-warning').slideDown(200); });

            $(document).on('click', '.sar-load-more-btn', function () {
                SAR.loadMorePreviews($(this).data('table'));
            });

            $(document).on('click', '.sar-view-all-btn', function () {
                SAR.openModal($(this).data('table') || null);
            });

            $(document).on('click', '#sar-export-all-excel', function () {
                SAR.exportToExcel(null);
            });

            $('#sar-export-excel').on('click', function () {
                SAR.exportToExcel(SAR.modalTable || null);
            });

            $(document).on('click', '.sar-modal-close, .sar-modal-close-btn, .sar-modal-overlay', function () {
                SAR.closeModal();
            });

            $(document).on('keydown', function (e) {
                if (e.key === 'Escape' && $('#sar-modal').is(':visible')) {
                    SAR.closeModal();
                }
            });
        },

        toggleAll: function (checked) {
            $('input[name="sar_tables[]"]').prop('checked', checked);
        },

        validate: function () {
            var search = $('#sar-search').val().trim();
            var replace = $('#sar-replace').val().trim();
            var tables = $('input[name="sar_tables[]"]:checked');

            if (!search) {
                alert(sarData.i18n.noSearch);
                $('#sar-search').focus();
                return false;
            }
            if (search === replace) {
                alert(sarData.i18n.sameSearchReplace);
                return false;
            }
            if (tables.length === 0) {
                alert(sarData.i18n.noTables);
                return false;
            }
            return true;
        },

        run: function (dryRun) {
            if (!this.validate()) return;

            if (!dryRun && !confirm(sarData.i18n.confirmRun)) return;

            var tables = [];
            $('input[name="sar_tables[]"]:checked').each(function () {
                tables.push($(this).val());
            });

            this.showProgress();
            this.setButtonsState(true);

            $.ajax({
                url: sarData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'sar_run',
                    nonce: sarData.nonce,
                    search: $('#sar-search').val(),
                    replace: $('#sar-replace').val(),
                    tables: tables,
                    dry_run: dryRun,
                    case_insensitive: $('#sar-case-insensitive').is(':checked')
                },
                success: function (response) {
                    SAR.setButtonsState(false);
                    if (response.success) {
                        SAR.lastResults = response.data;
                        SAR.renderResults(response.data);
                    } else {
                        SAR.showError(response.data.message || sarData.i18n.error);
                    }
                },
                error: function () {
                    SAR.setButtonsState(false);
                    SAR.showError(sarData.i18n.error);
                }
            });
        },

        showProgress: function () {
            var card = $('#sar-results-card');
            card.show();
            $('#sar-progress').show();
            $('#sar-results-content').empty();
            $('#sar-results-badge').empty();
            $('#sar-results-title').text('Đang xử lý...');

            var fill = card.find('.sar-progress-fill');
            fill.css('width', '0%');
            var w = 0;
            SAR._progressTimer = setInterval(function () {
                w += Math.random() * 15;
                if (w > 90) w = 90;
                fill.css('width', w + '%');
            }, 300);
        },

        setButtonsState: function (disabled) {
            $('#sar-dry-run, #sar-live-run').prop('disabled', disabled);
            if (disabled) {
                $('#sar-dry-run .sar-btn-text').text(sarData.i18n.processing);
                $('#sar-live-run .sar-btn-text').text(sarData.i18n.processing);
            } else {
                $('#sar-dry-run .sar-btn-text').text(sarData.i18n.dryRunBtn);
                $('#sar-live-run .sar-btn-text').text(sarData.i18n.liveRunBtn);
            }
        },

        showError: function (message) {
            clearInterval(SAR._progressTimer);
            $('#sar-progress').hide();
            var card = $('#sar-results-card');
            card.show();
            $('#sar-results-title').text('Lỗi');
            $('#sar-results-badge').text('!').addClass('sar-badge-error');
            $('#sar-results-content').html(
                '<div class="sar-error-message"><span class="dashicons dashicons-dismiss"></span> ' +
                SAR.escHtml(message) + '</div>'
            );
        },

        renderResults: function (data) {
            clearInterval(SAR._progressTimer);
            var fill = $('#sar-results-card .sar-progress-fill');
            fill.css('width', '100%');

            setTimeout(function () {
                $('#sar-progress').hide();
                SAR._renderResultsContent(data);
            }, 400);
        },

        getAllChanges: function (tableName) {
            if (!this.lastResults) return [];

            var items = [];
            $.each(this.lastResults.results, function (name, tableData) {
                if (tableName && name !== tableName) return;
                if (!tableData.previews) return;

                $.each(tableData.previews, function (i, preview) {
                    items.push({
                        table: name,
                        row_id: preview.row_id,
                        column: preview.column,
                        old: preview.old,
                        new: preview.new
                    });
                });
            });

            return items;
        },

        getVisibleCount: function (tableName) {
            var el = $('#previews-' + SAR.escAttr(tableName));
            return el.find('.sar-preview-item').length;
        },

        renderPreviewItem: function (preview, data) {
            var html = '<div class="sar-preview-item">';
            html += '<div class="sar-preview-meta">ID: ' + SAR.escHtml(String(preview.row_id)) + ' | Cột: ' + SAR.escHtml(preview.column) + '</div>';
            html += '<div class="sar-preview-diff">';
            html += '<div class="sar-diff-old"><span class="sar-diff-label">Cũ:</span> ' + SAR.highlightSearch(SAR.truncate(preview.old), data.search) + '</div>';
            html += '<div class="sar-diff-new"><span class="sar-diff-label">Mới:</span> ' + SAR.highlightReplace(SAR.truncate(preview.new), data.replace) + '</div>';
            html += '</div>';
            html += '</div>';
            return html;
        },

        loadMorePreviews: function (tableName) {
            if (!this.lastResults) return;

            var tableData = this.lastResults.results[tableName];
            if (!tableData || !tableData.previews) return;

            var container = $('#previews-' + SAR.escAttr(tableName));
            var currentCount = container.find('.sar-preview-item').length;
            var nextBatch = tableData.previews.slice(currentCount, currentCount + SAR.PREVIEW_LIMIT);
            var data = this.lastResults;

            $.each(nextBatch, function (i, preview) {
                container.find('.sar-load-more-wrap').before(SAR.renderPreviewItem(preview, data));
            });

            var newCount = container.find('.sar-preview-item').length;
            if (newCount >= tableData.previews.length) {
                container.find('.sar-load-more-wrap').remove();
            } else {
                container.find('.sar-load-more-btn').text(
                    sarData.i18n.loadMore + ' (' + (tableData.previews.length - newCount) + ' còn lại)'
                );
            }
        },

        openModal: function (tableName) {
            this.modalTable = tableName;
            var items = this.getAllChanges(tableName);
            var title = tableName ? ('Chi tiết: ' + tableName) : 'Toàn bộ kết quả thay đổi';

            $('#sar-modal-title').text(title);
            $('#sar-modal-count').text(items.length.toLocaleString() + ' thay đổi');
            $('#sar-modal-body').html(this.renderModalTable(items, this.lastResults));
            $('#sar-modal').fadeIn(200);
            $('body').addClass('sar-modal-open');
        },

        closeModal: function () {
            $('#sar-modal').fadeOut(200);
            $('body').removeClass('sar-modal-open');
            this.modalTable = null;
        },

        renderModalTable: function (items, data) {
            if (!items.length) {
                return '<p style="padding:20px;text-align:center;color:#787c82;">Không có kết quả.</p>';
            }

            var html = '<table class="sar-modal-table">';
            html += '<thead><tr><th>Giá trị cũ</th><th>Giá trị mới</th></tr></thead><tbody>';

            $.each(items, function (i, item) {
                html += '<tr>';
                html += '<td class="sar-col-old">';
                html += '<span class="sar-cell-meta">' + SAR.escHtml(item.table) + ' | ID: ' + SAR.escHtml(String(item.row_id)) + ' | ' + SAR.escHtml(item.column) + '</span>';
                html += '<span class="sar-cell-value">' + SAR.highlightSearch(item.old, data.search) + '</span>';
                html += '</td>';
                html += '<td class="sar-col-new">';
                html += '<span class="sar-cell-value">' + SAR.highlightReplace(item.new, data.replace) + '</span>';
                html += '</td>';
                html += '</tr>';
            });

            html += '</tbody></table>';
            return html;
        },

        exportToExcel: function (tableName) {
            var items = this.getAllChanges(tableName);
            if (!items.length) {
                alert(sarData.i18n.noExportData);
                return;
            }

            var rows = [
                ['Giá trị cũ', 'Giá trị mới']
            ];

            $.each(items, function (i, item) {
                rows.push([item.old || '', item.new || '']);
            });

            var html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
            html += '<head><meta charset="UTF-8">';
            html += '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>';
            html += '<x:Name>Ket qua</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions>';
            html += '</x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
            html += '<style>td,th{border:1px solid #ccc;padding:6px;vertical-align:top;word-wrap:break-word;}th{background:#f0f0f0;font-weight:bold;}</style>';
            html += '</head><body><table>';

            $.each(rows, function (i, row) {
                html += '<tr>';
                $.each(row, function (j, cell) {
                    var tag = i === 0 ? 'th' : 'td';
                    html += '<' + tag + '>' + SAR.escHtml(String(cell)) + '</' + tag + '>';
                });
                html += '</tr>';
            });

            html += '</table></body></html>';

            var blob = new Blob(['\uFEFF' + html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
            var url = URL.createObjectURL(blob);
            var link = document.createElement('a');
            var prefix = tableName ? tableName.replace(/[^a-zA-Z0-9_-]/g, '_') : 'all';
            var mode = this.lastResults && this.lastResults.dry_run ? 'dry-run' : 'live';
            var date = new Date().toISOString().slice(0, 10);

            link.href = url;
            link.download = 'search-replace-' + prefix + '-' + mode + '-' + date + '.xls';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        },

        truncate: function (str, len) {
            len = len || 500;
            if (!str || str.length <= len) return str;
            return str.substring(0, len) + '...';
        },

        _renderResultsContent: function (data) {
            var badge = $('#sar-results-badge');
            badge.removeClass('sar-badge-error sar-badge-dry sar-badge-live');

            if (data.dry_run) {
                $('#sar-results-title').text('Kết quả chạy thử');
                badge.text('DRY RUN').addClass('sar-badge-dry');
            } else {
                $('#sar-results-title').text('Kết quả thay thế');
                badge.text('ĐÃ ÁP DỤNG').addClass('sar-badge-live');
            }

            var html = '';
            var totalPreviewItems = 0;

            $.each(data.results, function (name, td) {
                if (td.previews) totalPreviewItems += td.previews.length;
            });

            // Tổng kết
            html += '<div class="sar-summary">';
            html += '<div class="sar-summary-item">';
            html += '<span class="sar-summary-number">' + data.total_changes.toLocaleString() + '</span>';
            html += '<span class="sar-summary-label">thay đổi</span>';
            html += '</div>';
            html += '<div class="sar-summary-item">';
            html += '<span class="sar-summary-number">' + data.total_updates.toLocaleString() + '</span>';
            html += '<span class="sar-summary-label">hàng cần cập nhật</span>';
            html += '</div>';
            html += '<div class="sar-summary-item">';
            html += '<span class="sar-summary-number">' + data.total_rows.toLocaleString() + '</span>';
            html += '<span class="sar-summary-label">hàng đã quét</span>';
            html += '</div>';
            html += '</div>';

            // Thông tin tìm kiếm
            html += '<div class="sar-search-info">';
            html += '<span class="sar-search-term"><strong>Tìm:</strong> ' + SAR.escHtml(data.search) + '</span>';
            html += '<span class="sar-arrow">→</span>';
            html += '<span class="sar-replace-term"><strong>Thay:</strong> ' + (data.replace ? SAR.escHtml(data.replace) : '<em>(xóa)</em>') + '</span>';
            html += '</div>';

            if (totalPreviewItems > 0) {
                html += '<div class="sar-results-actions">';
                html += '<button type="button" id="sar-export-all-excel" class="button button-secondary">';
                html += '<span class="sar-btn-inner"><span class="dashicons dashicons-download sar-btn-icon" aria-hidden="true"></span>';
                html += '<span class="sar-btn-text">' + sarData.i18n.exportExcel + '</span></span>';
                html += '</button>';
                html += '<button type="button" class="button button-secondary sar-view-all-btn" data-table="">';
                html += sarData.i18n.viewAll + ' (' + totalPreviewItems.toLocaleString() + ')';
                html += '</button>';
                html += '</div>';

                if (data.total_changes > totalPreviewItems) {
                    html += '<div class="sar-info-message sar-truncate-notice"><span class="dashicons dashicons-info"></span> ';
                    html += 'Hiển thị tối đa ' + totalPreviewItems.toLocaleString() + ' / ' + data.total_changes.toLocaleString() + ' thay đổi. Dùng <strong>Xuất Excel</strong> để lấy toàn bộ dữ liệu đã thu thập.';
                    html += '</div>';
                }
            }

            // Chi tiết từng bảng
            html += '<div class="sar-table-results">';
            $.each(data.results, function (tableName, tableData) {
                if (tableData.error) {
                    html += '<div class="sar-table-result sar-table-error">';
                    html += '<div class="sar-table-header">';
                    html += '<span class="sar-table-label">' + SAR.escHtml(tableName) + '</span>';
                    html += '<span class="sar-table-status sar-status-error">Lỗi</span>';
                    html += '</div>';
                    html += '<p class="sar-error-text">' + SAR.escHtml(tableData.error) + '</p>';
                    html += '</div>';
                    return;
                }

                var hasChanges = tableData.changes > 0;
                html += '<div class="sar-table-result ' + (hasChanges ? 'sar-has-changes' : '') + '">';
                html += '<div class="sar-table-header" ' + (hasChanges ? 'data-toggle="previews-' + SAR.escAttr(tableName) + '"' : '') + '>';
                html += '<span class="sar-table-label">';
                if (hasChanges) html += '<span class="dashicons dashicons-arrow-right-alt2 sar-toggle-icon"></span> ';
                html += SAR.escHtml(tableName);
                html += '</span>';
                html += '<span class="sar-table-stats">';
                html += tableData.changes + ' thay đổi / ' + tableData.updates + ' hàng';
                if (tableData.truncated) html += ' <em>(giới hạn hiển thị)</em>';
                html += '</span>';
                html += '</div>';

                if (hasChanges && tableData.previews && tableData.previews.length > 0) {
                    html += '<div class="sar-previews" id="previews-' + SAR.escAttr(tableName) + '" style="display:none;">';

                    var initialPreviews = tableData.previews.slice(0, SAR.PREVIEW_LIMIT);
                    $.each(initialPreviews, function (i, preview) {
                        html += SAR.renderPreviewItem(preview, data);
                    });

                    if (tableData.previews.length > SAR.PREVIEW_LIMIT) {
                        html += '<div class="sar-load-more-wrap">';
                        html += '<button type="button" class="button button-small sar-load-more-btn" data-table="' + SAR.escAttr(tableName) + '">';
                        html += sarData.i18n.loadMore + ' (' + (tableData.previews.length - SAR.PREVIEW_LIMIT) + ' còn lại)';
                        html += '</button>';
                        html += '<button type="button" class="button button-small sar-view-all-btn" data-table="' + SAR.escAttr(tableName) + '">';
                        html += sarData.i18n.viewAll;
                        html += '</button>';
                        html += '</div>';
                    } else if (tableData.previews.length > 0) {
                        html += '<div class="sar-load-more-wrap">';
                        html += '<button type="button" class="button button-small sar-view-all-btn" data-table="' + SAR.escAttr(tableName) + '">';
                        html += sarData.i18n.viewAll;
                        html += '</button>';
                        html += '</div>';
                    }

                    html += '</div>';
                }

                html += '</div>';
            });
            html += '</div>';

            if (!data.dry_run) {
                html += '<div class="sar-success-message"><span class="dashicons dashicons-yes-alt"></span> Đã thay thế thành công ' + data.total_changes.toLocaleString() + ' vị trí trong ' + data.total_updates.toLocaleString() + ' hàng.</div>';
            } else if (data.total_changes > 0) {
                html += '<div class="sar-info-message"><span class="dashicons dashicons-info"></span> Đây chỉ là kết quả chạy thử. Nhấn <strong>"Thay thế thật"</strong> để áp dụng thay đổi.</div>';
            } else {
                html += '<div class="sar-info-message"><span class="dashicons dashicons-info"></span> Không tìm thấy kết quả nào phù hợp.</div>';
            }

            $('#sar-results-content').html(html);

            // Toggle xem trước
            $(document).off('click.sar-toggle').on('click.sar-toggle', '[data-toggle]', function (e) {
                if ($(e.target).closest('.sar-load-more-btn, .sar-view-all-btn').length) return;
                var target = '#' + $(this).data('toggle');
                var icon = $(this).find('.sar-toggle-icon');
                $(target).slideToggle(200);
                icon.toggleClass('dashicons-arrow-right-alt2 dashicons-arrow-down-alt2');
            });
        },

        highlightSearch: function (text, search) {
            var escaped = SAR.escHtml(text || '');
            if (!search) return escaped;
            var searchEsc = SAR.escHtml(search);
            var regex = new RegExp('(' + SAR.escRegex(searchEsc) + ')', 'gi');
            return escaped.replace(regex, '<mark class="sar-highlight-old">$1</mark>');
        },

        highlightReplace: function (text, replace) {
            var escaped = SAR.escHtml(text || '');
            if (!replace) return escaped;
            var replaceEsc = SAR.escHtml(replace);
            var regex = new RegExp('(' + SAR.escRegex(replaceEsc) + ')', 'gi');
            return escaped.replace(regex, '<mark class="sar-highlight-new">$1</mark>');
        },

        escHtml: function (str) {
            if (!str) return '';
            var div = document.createElement('div');
            div.appendChild(document.createTextNode(str));
            return div.innerHTML;
        },

        escAttr: function (str) {
            return String(str).replace(/[^a-zA-Z0-9_-]/g, '_');
        },

        escRegex: function (str) {
            return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }
    };

    $(document).ready(function () {
        SAR.init();
    });

})(jQuery);
