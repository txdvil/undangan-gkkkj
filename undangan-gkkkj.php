<?php
/**
 * Plugin Name:       Undangan Digital HUT ke-50 GKKKJ
 * Description:       Halaman undangan Elementor (sampul + isi) dengan fitur RSVP, Ucapan & Doa, hitung mundur, musik, dan generator link nama tamu untuk Perayaan Yubelium Emas ke-50 Gereja Kristen Kalam Kudus Jayapura.
 * Version:           1.3.0
 * Plugin URI:        https://github.com/txdvil/undangan-gkkkj
 * Update URI:        https://github.com/txdvil/undangan-gkkkj
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Panitia HUT ke-50 GKKKJ
 * License:           GPL-2.0-or-later
 * Text Domain:       undangan-gkkkj
 */

defined( 'ABSPATH' ) || exit;

define( 'GKU_VERSION', '1.3.0' );
define( 'GKU_DB_VERSION', '2' );
define( 'GKU_FILE', __FILE__ );
define( 'GKU_DIR', plugin_dir_path( __FILE__ ) );
define( 'GKU_URL', plugin_dir_url( __FILE__ ) );

require_once GKU_DIR . 'includes/settings.php';
require_once GKU_DIR . 'includes/db.php';
require_once GKU_DIR . 'includes/rest.php';
require_once GKU_DIR . 'includes/shortcodes.php';
require_once GKU_DIR . 'includes/template.php';
require_once GKU_DIR . 'includes/layar.php';
require_once GKU_DIR . 'includes/halaman-ucapan.php';

if ( is_admin() ) {
	require_once GKU_DIR . 'includes/admin.php';
}

// Pembaruan dari GitHub juga harus jalan saat WordPress mengecek update lewat cron.
require_once GKU_DIR . 'includes/updater.php';

register_activation_hook( __FILE__, 'gku_install' );
add_action( 'plugins_loaded', 'gku_maybe_upgrade' );
