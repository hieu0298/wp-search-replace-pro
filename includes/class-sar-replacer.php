<?php
/**
 * Lớp xử lý tìm kiếm và thay thế trong database.
 * Hỗ trợ dữ liệu serialized của WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SAR_Replacer {

    private $search;
    private $replace;
    private $tables;
    private $dry_run;
    private $case_insensitive;
    private $results = [];

    public function __construct( string $search, string $replace, array $tables, bool $dry_run = true, bool $case_insensitive = false ) {
        $this->search           = $search;
        $this->replace          = $replace;
        $this->tables           = $tables;
        $this->dry_run          = $dry_run;
        $this->case_insensitive = $case_insensitive;
    }

    /**
     * Chạy tìm kiếm & thay thế trên các bảng được chọn.
     * Trả về mảng kết quả cho từng bảng.
     */
    public function run(): array {
        foreach ( $this->tables as $table ) {
            $table = sanitize_text_field( $table );

            if ( ! $this->table_exists( $table ) ) {
                continue;
            }

            $this->results[ $table ] = $this->process_table( $table );
        }

        return $this->results;
    }

    /**
     * Kiểm tra bảng có tồn tại trong database không.
     * Dùng SHOW TABLES LIKE với prepare() để tránh SQL injection.
     */
    private function table_exists( string $table ): bool {
        global $wpdb;
        $result = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
        return $result === $table;
    }

    /**
     * Xử lý tìm & thay thế cho một bảng cụ thể.
     *
     * [SECURITY] Table name được escape backtick trước khi nhúng vào SQL.
     * Đây là lớp bảo vệ thứ hai sau khi whitelist ở class-sar-ajax.php.
     */
    private function process_table( string $table ): array {
        global $wpdb;

        $table_report = [
            'changes'   => 0,
            'rows'      => 0,
            'updates'   => 0,
            'previews'  => [],
            'truncated' => false,
        ];

        $primary_key = $this->get_primary_key( $table );
        if ( empty( $primary_key ) ) {
            $table_report['error'] = 'Không tìm thấy khóa chính cho bảng này.';
            return $table_report;
        }

        $columns = $this->get_columns( $table );
        if ( empty( $columns ) ) {
            $table_report['error'] = 'Không tìm thấy cột nào trong bảng.';
            return $table_report;
        }

        // Escape backtick trong tên bảng (bảo vệ khỏi backtick injection)
        $safe_table = $this->escape_table_name( $table );

        $rows_count  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$safe_table}`" );
        $page_size   = 1000;
        $pages       = (int) ceil( $rows_count / $page_size );
        $max_changes = 5000;

        for ( $page = 0; $page < $pages; $page++ ) {
            $offset = $page * $page_size;

            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tên bảng đã được whitelist và escape backtick
            $rows = $wpdb->get_results(
                "SELECT * FROM `{$safe_table}` LIMIT {$page_size} OFFSET {$offset}",
                ARRAY_A
            );

            if ( empty( $rows ) ) {
                break;
            }

            foreach ( $rows as $row ) {
                $table_report['rows']++;
                $update_data = [];
                $row_changes = 0;

                foreach ( $columns as $column ) {
                    if ( ! isset( $row[ $column ] ) || $row[ $column ] === null ) {
                        continue;
                    }

                    $old_value = (string) $row[ $column ];

                    if ( ! $this->contains_search( $old_value ) ) {
                        continue;
                    }

                    $new_value = $this->apply_replace( $old_value );

                    if ( $old_value !== $new_value ) {
                        $update_data[ $column ] = $new_value;
                        $row_changes++;

                        if ( count( $table_report['previews'] ) < $max_changes ) {
                            $table_report['previews'][] = [
                                'row_id' => $row[ $primary_key ] ?? '?',
                                'column' => $column,
                                'old'    => $old_value,
                                'new'    => $new_value,
                            ];
                        } else {
                            $table_report['truncated'] = true;
                        }
                    }
                }

                if ( ! empty( $update_data ) ) {
                    $table_report['changes'] += $row_changes;
                    $table_report['updates']++;

                    if ( ! $this->dry_run ) {
                        $wpdb->update(
                            $table,
                            $update_data,
                            [ $primary_key => $row[ $primary_key ] ]
                        );
                    }
                }
            }
        }

        return $table_report;
    }

    /**
     * Kiểm tra nội dung có chứa chuỗi tìm kiếm không.
     */
    private function contains_search( string $value ): bool {
        if ( $this->case_insensitive ) {
            return mb_stripos( $value, $this->search ) !== false;
        }
        return mb_strpos( $value, $this->search ) !== false;
    }

    /**
     * Thay thế chuỗi, xử lý an toàn dữ liệu serialized và JSON.
     */
    private function apply_replace( string $value ): string {
        if ( $this->is_serialized( $value ) ) {
            return $this->replace_serialized( $value );
        }

        if ( $this->is_json( $value ) ) {
            return $this->replace_json( $value );
        }

        return $this->str_replace( $value );
    }

    /**
     * Thay thế chuỗi đơn giản (có hoặc không phân biệt hoa/thường).
     */
    private function str_replace( string $value ): string {
        if ( $this->case_insensitive ) {
            return str_ireplace( $this->search, $this->replace, $value );
        }
        return str_replace( $this->search, $this->replace, $value );
    }

    /**
     * Xử lý dữ liệu serialized của PHP.
     * Unserialize → thay thế đệ quy → serialize lại.
     *
     * [SECURITY] Dùng allowed_classes => false để ngăn PHP Object Injection (POI).
     * Khi allowed_classes = false, mọi object đều thành __PHP_Incomplete_Class;
     * sau khi serialize lại tên class gốc vẫn được giữ nguyên → round-trip an toàn.
     */
    private function replace_serialized( string $value ): string {
        $unserialized = unserialize( $value, [ 'allowed_classes' => false ] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize

        if ( $unserialized === false && $value !== serialize( false ) ) {
            // Không thể unserialize hợp lệ, fallback về thay thế thô
            return $this->str_replace( $value );
        }

        $replaced = $this->replace_recursive( $unserialized );
        return serialize( $replaced ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
    }

    /**
     * Xử lý dữ liệu JSON.
     */
    private function replace_json( string $value ): string {
        $decoded = json_decode( $value, true );

        if ( json_last_error() !== JSON_ERROR_NONE ) {
            return $this->str_replace( $value );
        }

        $replaced = $this->replace_recursive( $decoded );
        $result   = wp_json_encode( $replaced, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

        return $result !== false ? $result : $this->str_replace( $value );
    }

    /**
     * Thay thế đệ quy trong mảng/đối tượng.
     */
    private function replace_recursive( $data ) {
        if ( is_string( $data ) ) {
            return $this->str_replace( $data );
        }

        if ( is_array( $data ) ) {
            foreach ( $data as $key => $value ) {
                $data[ $key ] = $this->replace_recursive( $value );
            }
            return $data;
        }

        if ( is_object( $data ) ) {
            // Xử lý __PHP_Incomplete_Class (khi allowed_classes = false)
            // và các object thông thường — duyệt qua tất cả properties.
            foreach ( $data as $key => $value ) {
                $data->$key = $this->replace_recursive( $value );
            }
            return $data;
        }

        return $data;
    }

    /**
     * Kiểm tra chuỗi có phải dữ liệu serialized không.
     * Dùng hàm is_serialized() của WordPress.
     */
    private function is_serialized( string $value ): bool {
        return is_serialized( $value );
    }

    /**
     * Kiểm tra chuỗi có phải JSON không.
     * Chỉ thử decode nếu bắt đầu bằng { hoặc [.
     */
    private function is_json( string $value ): bool {
        if ( empty( $value ) ) {
            return false;
        }
        $first = $value[0];
        if ( '{' !== $first && '[' !== $first ) {
            return false;
        }
        json_decode( $value );
        return json_last_error() === JSON_ERROR_NONE;
    }

    /**
     * Escape backtick trong tên bảng để tránh backtick injection trong SQL.
     * Tên bảng đã được whitelist trước, đây là lớp bảo vệ bổ sung.
     */
    private function escape_table_name( string $table ): string {
        return str_replace( '`', '``', $table );
    }

    /**
     * Lấy khóa chính của bảng.
     *
     * [SECURITY] Dùng escape_table_name() trước khi nhúng vào SQL.
     */
    private function get_primary_key( string $table ): string {
        global $wpdb;

        $safe_table = $this->escape_table_name( $table );

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tên bảng đã whitelist + escape
        $row = $wpdb->get_row( "SHOW KEYS FROM `{$safe_table}` WHERE Key_name = 'PRIMARY'" );
        if ( $row ) {
            return $row->Column_name;
        }

        $columns = $this->get_columns( $table );
        return ! empty( $columns ) ? $columns[0] : '';
    }

    /**
     * Lấy danh sách tất cả cột của bảng.
     *
     * [SECURITY] Dùng escape_table_name() trước khi nhúng vào SQL.
     */
    private function get_columns( string $table ): array {
        global $wpdb;

        $safe_table = $this->escape_table_name( $table );

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tên bảng đã whitelist + escape
        $fields = $wpdb->get_results( "DESCRIBE `{$safe_table}`" );

        $columns = [];
        if ( ! empty( $fields ) ) {
            foreach ( $fields as $field ) {
                $columns[] = $field->Field;
            }
        }

        return $columns;
    }

    /**
     * Lấy danh sách tất cả bảng trong database hiện tại.
     */
    public static function get_all_tables(): array {
        global $wpdb;

        $tables  = [];
        $results = $wpdb->get_results( 'SHOW TABLES', ARRAY_N );

        if ( ! empty( $results ) ) {
            foreach ( $results as $row ) {
                $tables[] = $row[0];
            }
        }

        return $tables;
    }

    /**
     * Lấy số hàng của một bảng.
     *
     * [SECURITY] Chỉ gọi từ render_page() với tên bảng đến từ get_all_tables().
     * Vẫn escape backtick để an toàn theo chiều sâu.
     */
    public static function get_table_row_count( string $table ): int {
        global $wpdb;

        $safe_table = str_replace( '`', '``', $table );

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tên bảng từ SHOW TABLES + escape
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$safe_table}`" );
    }
}
