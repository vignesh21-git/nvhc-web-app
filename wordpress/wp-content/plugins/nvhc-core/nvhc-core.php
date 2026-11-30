<?php
/**
 * Plugin Name: NVHC Core (demo)
 * Description: Content model (Providers, Locations, Services, Site alerts), relationships, finders, settings and data tools for the Nevada Health Centers website demo.
 * Version:     0.1.0
 * Requires PHP: 7.4
 * Text Domain: nvhc-core
 * License:     GPL-2.0-or-later
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

define( 'NVHC_CORE_VERSION', '0.1.0' );
define( 'NVHC_CORE_DIR', __DIR__ );

foreach ( array( 'post-types', 'meta', 'relationships', 'settings', 'alerts', 'hours', 'finder', 'search', 'shortcodes', 'contact-form', 'i18n', 'hardening', 'admin/meta-boxes', 'admin/columns' ) as $nvhc_core_file ) {
	require_once NVHC_CORE_DIR . '/includes/' . $nvhc_core_file . '.php';
}
// M7 prep: translation-ready (languages/nvhc-core.pot). Tool choice is D-T2 (unresolved).
add_action( 'init', fn() => load_plugin_textdomain( 'nvhc-core', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' ), 1 );
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once NVHC_CORE_DIR . '/includes/cli/class-nvhc-cli.php';
}

register_activation_hook(
	__FILE__,
	function () {
		nvhc_core_register_post_types();
		nvhc_core_register_taxonomies();
		nvhc_core_add_caps();
		flush_rewrite_rules();
	}
);
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
