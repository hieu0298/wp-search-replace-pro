<?php
/**
 * Plugin Name: WP Search Replace Pro
 * Plugin URI: https://github.com/hieu0298/wp-search-replace-pro
 * Description: Tìm kiếm và thay thế nội dung trong cơ sở dữ liệu WordPress. Hỗ trợ chạy thử, chạy thật, xuất Excel và xử lý dữ liệu serialized an toàn.
 * Version: 1.0.0
 * Author: Nguyễn Trung Hiếu
 * Author URI: https://www.facebook.com/hieunt0298/
 * License: GPL v2 or later
 * Text Domain: wp-search-replace-pro
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SAR_VERSION', '1.0.0' );
define( 'SAR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SAR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once SAR_PLUGIN_DIR . 'includes/class-sar-replacer.php';
require_once SAR_PLUGIN_DIR . 'includes/class-sar-admin.php';
require_once SAR_PLUGIN_DIR . 'includes/class-sar-ajax.php';

function sar_init() {
    if ( is_admin() ) {
        new SAR_Admin();
        new SAR_Ajax();
    }
}
add_action( 'plugins_loaded', 'sar_init' );
