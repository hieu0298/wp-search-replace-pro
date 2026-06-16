<?php
/**
 * Lớp xử lý AJAX cho tìm kiếm & thay thế.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SAR_Ajax {

    /**
     * Độ dài tối đa cho chuỗi tìm/thay thế (ký tự).
     * Giới hạn để tránh memory exhaustion.
     */
    const MAX_INPUT_LENGTH = 1000;

    public function __construct() {
        add_action( 'wp_ajax_sar_run', [ $this, 'handle_run' ] );
    }

    /**
     * Xử lý AJAX request cho cả dry run và live run.
     */
    public function handle_run() {
        // Xác thực nonce — bảo vệ CSRF
        check_ajax_referer( 'sar_nonce', 'nonce' );

        // Kiểm tra quyền — chỉ Administrator mới được chạy
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'Bạn không có quyền thực hiện thao tác này.' ], 403 );
            wp_die();
        }

        // Lấy và làm sạch input
        $search           = isset( $_POST['search'] )  ? wp_unslash( $_POST['search'] )  : '';
        $replace          = isset( $_POST['replace'] ) ? wp_unslash( $_POST['replace'] ) : '';
        $tables_input     = isset( $_POST['tables'] )  ? (array) $_POST['tables']        : [];
        $dry_run          = isset( $_POST['dry_run'] )
                            ? filter_var( wp_unslash( $_POST['dry_run'] ), FILTER_VALIDATE_BOOLEAN )
                            : true;
        $case_insensitive = isset( $_POST['case_insensitive'] )
                            ? filter_var( wp_unslash( $_POST['case_insensitive'] ), FILTER_VALIDATE_BOOLEAN )
                            : false;

        // --- Validation ---

        if ( empty( $search ) ) {
            wp_send_json_error( [ 'message' => 'Vui lòng nhập cụm từ cần tìm.' ], 400 );
        }

        // Giới hạn độ dài để tránh memory exhaustion
        if ( mb_strlen( $search ) > self::MAX_INPUT_LENGTH ) {
            wp_send_json_error( [
                'message' => sprintf( 'Cụm từ tìm kiếm quá dài (tối đa %d ký tự).', self::MAX_INPUT_LENGTH ),
            ], 400 );
        }

        if ( mb_strlen( $replace ) > self::MAX_INPUT_LENGTH ) {
            wp_send_json_error( [
                'message' => sprintf( 'Cụm từ thay thế quá dài (tối đa %d ký tự).', self::MAX_INPUT_LENGTH ),
            ], 400 );
        }

        if ( $search === $replace ) {
            wp_send_json_error( [ 'message' => 'Cụm từ tìm và cụm từ thay thế không được giống nhau.' ], 400 );
        }

        if ( empty( $tables_input ) ) {
            wp_send_json_error( [ 'message' => 'Vui lòng chọn ít nhất một bảng.' ], 400 );
        }

        // [CRITICAL] Whitelist table names server-side — không tin vào dữ liệu client gửi lên
        // So sánh với danh sách bảng thực sự tồn tại trong database.
        $allowed_tables = SAR_Replacer::get_all_tables();
        $tables = [];
        foreach ( $tables_input as $t ) {
            $t = sanitize_text_field( wp_unslash( $t ) );
            if ( in_array( $t, $allowed_tables, true ) ) {
                $tables[] = $t;
            }
        }

        if ( empty( $tables ) ) {
            wp_send_json_error( [ 'message' => 'Không có bảng hợp lệ nào được chọn.' ], 400 );
        }

        // Tăng thời gian thực thi cho database lớn
        if ( function_exists( 'set_time_limit' ) ) {
            set_time_limit( 300 );
        }

        $replacer = new SAR_Replacer( $search, $replace, $tables, $dry_run, $case_insensitive );
        $results  = $replacer->run();

        $total_changes = 0;
        $total_updates = 0;
        $total_rows    = 0;

        foreach ( $results as $table_data ) {
            if ( isset( $table_data['error'] ) ) {
                continue;
            }
            $total_changes += $table_data['changes'];
            $total_updates += $table_data['updates'];
            $total_rows    += $table_data['rows'];
        }

        wp_send_json_success( [
            'dry_run'       => $dry_run,
            'search'        => $search,
            'replace'       => $replace,
            'results'       => $results,
            'total_changes' => $total_changes,
            'total_updates' => $total_updates,
            'total_rows'    => $total_rows,
        ] );
    }
}
