<?php
/**
 * Plugin Name:       Modern Gas Refill Tracker
 * Description:       Custom CRUD module for Modern Gas. Manages customers, cylinder types and refill/delivery orders in custom MySQL tables using JOINs and prepared statements. Shortcodes: [mg_order_form] and [mg_track_order].
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            [Your Name] - BIT 2103
 * License:           GPL-2.0-or-later
 * Text Domain:       mg-refill
 *
 * @package MGRT
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MGRT_VERSION', '1.0.0' );
define( 'MGRT_DB_VERSION', '1.0' );
define( 'MGRT_FILE', __FILE__ );
define( 'MGRT_DIR', plugin_dir_path( __FILE__ ) );
define( 'MGRT_URL', plugin_dir_url( __FILE__ ) );

/**
 * Capability needed to manage orders. Editors, Administrators and
 * WooCommerce "Shop Manager" all have it – so staff don't need admin rights.
 */
define( 'MGRT_CAP', 'edit_others_posts' );

require_once MGRT_DIR . 'includes/class-mgrt-db.php';
require_once MGRT_DIR . 'includes/class-mgrt-admin.php';
require_once MGRT_DIR . 'includes/class-mgrt-public.php';

register_activation_hook( __FILE__, array( 'MGRT_DB', 'install' ) );

add_action(
	'plugins_loaded',
	function () {
		MGRT_DB::maybe_upgrade();
		if ( is_admin() ) {
			new MGRT_Admin();
		}
		new MGRT_Public();
	}
);
