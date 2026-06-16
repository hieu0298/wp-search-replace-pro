<?php
/**
 * Lớp quản lý giao diện admin của plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SAR_Admin {

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_menu_page' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
    }

    public function add_menu_page() {
        add_management_page(
            'WP Search Replace Pro',
            'Search Replace Pro',
            'manage_options',
            'wp-search-replace-pro',
            [ $this, 'render_page' ]
        );
    }

    public function enqueue_assets( string $hook ) {
        if ( $hook !== 'tools_page_wp-search-replace-pro' ) {
            return;
        }

        wp_enqueue_style(
            'sar-admin-css',
            SAR_PLUGIN_URL . 'assets/css/admin.css',
            [],
            SAR_VERSION
        );

        wp_enqueue_script(
            'sar-admin-js',
            SAR_PLUGIN_URL . 'assets/js/admin.js',
            [ 'jquery' ],
            SAR_VERSION,
            true
        );

        wp_localize_script( 'sar-admin-js', 'sarData', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'sar_nonce' ),
            'i18n'    => [
                'confirmRun'      => 'BẠN CÓ CHẮC CHẮN muốn thay thế thật?\n\nThao tác này SẼ THAY ĐỔI dữ liệu trong database và KHÔNG THỂ hoàn tác.\n\nHãy chắc chắn bạn đã sao lưu database trước khi tiếp tục.',
                'noSearch'        => 'Vui lòng nhập cụm từ cần tìm.',
                'noTables'        => 'Vui lòng chọn ít nhất một bảng.',
                'processing'      => 'Đang xử lý...',
                'dryRunBtn'       => 'Chạy thử (Dry Run)',
                'liveRunBtn'      => 'Thay thế thật',
                'error'           => 'Đã xảy ra lỗi. Vui lòng thử lại.',
                'sameSearchReplace' => 'Cụm từ tìm và cụm từ thay thế không được giống nhau.',
                'loadMore'        => 'Xem thêm',
                'viewAll'         => 'Xem toàn bộ',
                'exportExcel'     => 'Xuất Excel',
                'noExportData'    => 'Không có dữ liệu để xuất.',
            ],
        ] );
    }

    public function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Bạn không có quyền truy cập trang này.' );
        }

        $tables = SAR_Replacer::get_all_tables();
        global $wpdb;
        $wp_prefix = $wpdb->prefix;

        include SAR_PLUGIN_DIR . 'includes/views/admin-page.php';
    }
}
