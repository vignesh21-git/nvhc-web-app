<?php
/**
 * NVHC child theme bootstrap. Presentation only: data and logic live in nvhc-core.
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

define( 'NVHC_THEME_VERSION', '0.1.0' );
define( 'NVHC_THEME_DIR', get_stylesheet_directory() );
define( 'NVHC_THEME_URI', get_stylesheet_directory_uri() );

foreach ( array( 'setup', 'enqueue', 'astra-integration', 'template-tags', 'navigation', 'header', 'footer', 'breadcrumbs', 'alert-banner', 'language-switcher', 'visuals', 'map' ) as $nvhc_file ) {
	require_once NVHC_THEME_DIR . '/inc/' . $nvhc_file . '.php';
}
