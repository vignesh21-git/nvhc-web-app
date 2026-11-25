<?php
/**
 * Astra integration using Astra's own filters (verified against Astra 4.14.3).
 * Never edit the parent theme.
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

// Replace Astra's header, footer and mobile popup with NVHC components.
add_filter( 'astra_header_display', fn() => 'disabled' );
add_filter( 'astra_footer_bar_display', fn() => 'disabled' );
add_filter( 'astra_disable_mobile_popup_markup', '__return_true' );

/** Post types whose templates are fully controlled by this theme. */
function nvhc_theme_post_types() {
	return array( 'nvhc_provider', 'nvhc_location', 'nvhc_service', 'nvhc_alert' );
}

// Keep Astra's dynamic title banners / post structures off NVHC post types.
add_filter(
	'astra_dynamic_post_structure_posttypes',
	function ( $types ) {
		return array_values( array_diff( (array) $types, nvhc_theme_post_types() ) );
	}
);

// Our templates print their own H1, so Astra's title is disabled everywhere except blog posts.
add_filter(
	'astra_the_title_enabled',
	function ( $enabled ) {
		if ( is_singular( 'post' ) ) {
			return $enabled;
		}
		return false;
	}
);

// No sidebars anywhere in the demo.
add_filter( 'astra_page_layout', fn() => 'no-sidebar' );

// Full-width "page builder" container: NVHC templates and Elementor sections manage their own containers.
add_filter( 'astra_get_content_layout', fn() => 'page-builder' );

/** Astra global palette mirrors the provisional tokens (DS §8). Filtered, not saved. */
add_filter(
	'astra_global_color_palette',
	function ( $palette ) {
		if ( is_array( $palette ) && isset( $palette['palette'] ) ) {
			$palette['palette'] = array( '#6B462E', '#3F6B21', '#2B2118', '#5C4D40', '#FFFFFF', '#FAF7F2', '#F2ECE3', '#3A2718', '#B78D25' );
		}
		return $palette;
	}
);
