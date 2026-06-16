<?php
/**
 * Lớp xử lý AJAX cho tìm kiếm & thay thế.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SAR_Ajax {

    public function __construct() {
        add_action( 'wp_ajax_sar_run', [ $this, 'handle_run' ] );
    }

    /**
     * Xử lý AJAX request cho cả dry run và live run.
     */
    public function handle_run() {
        check_ajax_referer( 'sar_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => 'Bạn không có quyền thực hiện thao tác này.' ] );
        }

        $search  = isset( $_POST['search'] ) ? wp_unslash( $_POST['search'] ) : '';
        $replace = isset( $_POST['replace'] ) ? wp_unslash( $_POST['replace'] ) : '';
        $tables  = isset( $_POST['tables'] ) ? array_map( 'sanitize_text_field', $_POST['tables'] ) : [];
        $dry_run = isset( $_POST['dry_run'] ) ? filter_var( $_POST['dry_run'], FILTER_VALIDATE_BOOLEAN ) : true;
        $case_insensitive = isset( $_POST['case_insensitive'] ) ? filter_var( $_POST['case_insensitive'], FILTER_VALIDATE_BOOLEAN ) : false;

        if ( empty( $search ) ) {
            wp_send_json_error( [ 'message' => 'Vui lòng nhập cụm từ cần tìm.' ] );
        }

        if ( $search === $replace ) {
            wp_send_json_error( [ 'message' => 'Cụm từ tìm và cụm từ thay thế không được giống nhau.' ] );
        }

        if ( empty( $tables ) ) {
            wp_send_json_error( [ 'message' => 'Vui lòng chọn ít nhất một bảng.' ] );
        }

        @set_time_limit( 300 );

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
