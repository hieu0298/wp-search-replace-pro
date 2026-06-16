<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="wrap sar-wrap">
    <h1 class="sar-title">
        <span class="dashicons dashicons-search"></span>
        WP Search Replace Pro
    </h1>

    <div class="sar-container">
        <!-- Cột trái: Form nhập liệu -->
        <div class="sar-main">
            <div class="sar-card">
                <div class="sar-card-header">
                    <h2>Tìm kiếm & Thay thế</h2>
                </div>
                <div class="sar-card-body">
                    <div class="sar-field">
                        <label for="sar-search">Tìm kiếm</label>
                        <input type="text" id="sar-search" class="sar-input" placeholder="Nhập cụm từ cần tìm..." autocomplete="off">
                    </div>

                    <div class="sar-field">
                        <label for="sar-replace">Thay thế bằng</label>
                        <input type="text" id="sar-replace" class="sar-input" placeholder="Nhập cụm từ thay thế... (để trống nếu muốn xóa)" autocomplete="off">
                    </div>

                    <div class="sar-field">
                        <label class="sar-checkbox-label">
                            <input type="checkbox" id="sar-case-insensitive">
                            <span>Không phân biệt chữ hoa / chữ thường</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="sar-card">
                <div class="sar-card-header">
                    <h2>Chọn bảng database</h2>
                    <div class="sar-table-actions">
                        <button type="button" id="sar-select-all" class="button button-small">Chọn tất cả</button>
                        <button type="button" id="sar-deselect-all" class="button button-small">Bỏ chọn tất cả</button>
                    </div>
                </div>
                <div class="sar-card-body">
                    <div class="sar-tables-grid">
                        <?php foreach ( $tables as $table ) :
                            $row_count = SAR_Replacer::get_table_row_count( $table );
                            $is_wp     = strpos( $table, $wp_prefix ) === 0;
                        ?>
                            <label class="sar-table-item <?php echo $is_wp ? 'sar-wp-table' : ''; ?>">
                                <input type="checkbox" name="sar_tables[]" value="<?php echo esc_attr( $table ); ?>"
                                    <?php echo $is_wp ? 'checked' : ''; ?>>
                                <span class="sar-table-name"><?php echo esc_html( $table ); ?></span>
                                <span class="sar-table-count"><?php echo number_format( $row_count ); ?> hàng</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="sar-actions">
                <button type="button" id="sar-dry-run" class="button button-primary button-hero sar-btn-dry">
                    <span class="sar-btn-inner">
                        <span class="dashicons dashicons-visibility sar-btn-icon" aria-hidden="true"></span>
                        <span class="sar-btn-text">Chạy thử (Dry Run)</span>
                    </span>
                </button>
                <button type="button" id="sar-live-run" class="button button-hero sar-btn-live">
                    <span class="sar-btn-inner">
                        <span class="dashicons dashicons-database-export sar-btn-icon" aria-hidden="true"></span>
                        <span class="sar-btn-text">Thay thế thật</span>
                    </span>
                </button>
            </div>

            <div class="sar-warning-box" style="display:none;" id="sar-backup-warning">
                <span class="dashicons dashicons-warning"></span>
                <strong>Cảnh báo:</strong> Hãy sao lưu database trước khi chạy thay thế thật. Thao tác này không thể hoàn tác!
            </div>
        </div>

        <!-- Cột phải: Kết quả -->
        <div class="sar-sidebar">
            <div class="sar-card" id="sar-results-card" style="display:none;">
                <div class="sar-card-header">
                    <h2 id="sar-results-title">Kết quả</h2>
                    <span class="sar-badge" id="sar-results-badge"></span>
                </div>
                <div class="sar-card-body">
                    <div id="sar-progress" style="display:none;">
                        <div class="sar-progress-bar">
                            <div class="sar-progress-fill"></div>
                        </div>
                        <p class="sar-progress-text">Đang xử lý...</p>
                    </div>
                    <div id="sar-results-content"></div>
                </div>
            </div>

            <div class="sar-card sar-info-card">
                <div class="sar-card-header">
                    <h2>Hướng dẫn</h2>
                </div>
                <div class="sar-card-body">
                    <ul class="sar-help-list">
                        <li><strong>Chạy thử (Dry Run):</strong> Xem trước kết quả mà KHÔNG thay đổi dữ liệu trong database.</li>
                        <li><strong>Thay thế thật:</strong> Áp dụng thay thế vào database. Không thể hoàn tác!</li>
                        <li>Plugin xử lý an toàn dữ liệu <strong>serialized</strong> và <strong>JSON</strong> trong database.</li>
                        <li>Nên <strong>sao lưu database</strong> trước khi chạy thay thế thật.</li>
                        <li>Các bảng WordPress (có prefix <code><?php echo esc_html( $wp_prefix ); ?></code>) được chọn sẵn.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal xem toàn bộ kết quả -->
<div id="sar-modal" class="sar-modal" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="sar-modal-title">
    <div class="sar-modal-overlay"></div>
    <div class="sar-modal-dialog">
        <div class="sar-modal-header">
            <h2 id="sar-modal-title">Chi tiết thay đổi</h2>
            <button type="button" class="sar-modal-close" aria-label="Đóng">&times;</button>
        </div>
        <div class="sar-modal-toolbar">
            <span id="sar-modal-count" class="sar-modal-count"></span>
            <button type="button" id="sar-export-excel" class="button button-secondary">
                <span class="sar-btn-inner">
                    <span class="dashicons dashicons-download sar-btn-icon" aria-hidden="true"></span>
                    <span class="sar-btn-text">Xuất Excel</span>
                </span>
            </button>
        </div>
        <div class="sar-modal-body" id="sar-modal-body"></div>
        <div class="sar-modal-footer">
            <button type="button" class="button sar-modal-close-btn">Đóng</button>
        </div>
    </div>
</div>
