<?php
/**
 * Theme supports and menu locations.
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_child_theme_textdomain( 'nvhc', NVHC_THEME_DIR . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'html5', array( 'search-form', 'navigation-widgets', 'style', 'script' ) );
		register_nav_menus(
			array(
				'nvhc-primary'  => __( 'Primary navigation', 'nvhc' ),
				'nvhc-footer-1' => __( 'Footer: Find Care', 'nvhc' ),
				'nvhc-footer-2' => __( 'Footer: Patients', 'nvhc' ),
				'nvhc-footer-3' => __( 'Footer: About', 'nvhc' ),
				'nvhc-footer-4' => __( 'Footer: Get Involved', 'nvhc' ),
				'nvhc-legal'    => __( 'Footer: Legal', 'nvhc' ),
			)
		);
	},
	20
);

/** Mark that JS is available as early as possible (progressive enhancement hook for CSS). */
add_action(
	'wp_head',
	function () {
		echo "<script>document.documentElement.className=document.documentElement.className.replace(/\\bno-js\\b/,'')+' js';</script>\n";
	},
	1
);
add_filter(
	'language_attributes',
	function ( $output ) {
		return $output . ' class="no-js"';
	}
);

/** Filtered finder/search result pages should not be indexed (unfiltered archives stay indexable). */
add_filter(
	'wp_robots',
	function ( $robots ) {
		$filtered = ( is_post_type_archive( array( 'nvhc_provider', 'nvhc_location' ) ) && ! empty( array_diff( array_keys( $_GET ), array() ) ) ) || is_search(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $filtered ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
);
