<?php
/**
 * Small render helpers. All output escaped.
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

/** Safe accessor for nvhc-core settings (plugin may be inactive). */
function nvhc_setting( $key ) {
	return function_exists( 'nvhc_core_setting' ) ? nvhc_core_setting( $key ) : '';
}

/** Digits-only tel: href from a display number. */
function nvhc_tel_href( $number ) {
	$digits = preg_replace( '/[^0-9+]/', '', (string) $number );
	return $digits ? 'tel:' . $digits : '';
}

/** Main appointments phone link, or empty string when not configured. */
function nvhc_main_phone_link( $class = '' ) {
	$phone = nvhc_setting( 'main_phone' );
	if ( ! $phone ) {
		return '';
	}
	return sprintf( '<a class="%s" href="%s">%s</a>', esc_attr( $class ), esc_attr( nvhc_tel_href( $phone ) ), esc_html( $phone ) );
}

/** Button/link with design-system variant. */
function nvhc_button( $label, $url, $variant = 'primary', $args = array() ) {
	$external = ! empty( $args['external'] );
	$attrs    = $external ? ' target="_blank" rel="noopener"' : '';
	$sr       = $external ? '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new window)', 'nvhc' ) . '</span>' : '';
	$classes  = 'nvhc-btn nvhc-btn--' . $variant . ( ! empty( $args['class'] ) ? ' ' . $args['class'] : '' );
	return sprintf( '<a class="%s" href="%s"%s>%s%s%s</a>', esc_attr( $classes ), esc_url( $url ), $attrs, ! empty( $args['icon'] ) ? $args['icon'] : '', esc_html( $label ), $sr . ( $external ? '<span aria-hidden="true"> ↗</span>' : '' ) );
}

/**
 * Demonstration-data label for fictional records (always visible text).
 * 'card' context: a compact "Sample" tag for lists, which also carry one full list-level notice.
 */
function nvhc_demo_label( $post_id = null, $context = 'provider' ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	if ( ! function_exists( 'nvhc_core_is_demo' ) || ! nvhc_core_is_demo( $post_id ) ) {
		return '';
	}
	if ( 'nvhc_provider' !== get_post_type( $post_id ) ) {
		return '';
	}
	if ( 'card' === $context ) {
		return '<li class="nvhc-badge nvhc-badge--sample">' . esc_html__( 'Sample', 'nvhc' ) . '<span class="screen-reader-text"> ' . esc_html__( '— fictional provider, demonstration data', 'nvhc' ) . '</span></li>';
	}
	return '<p class="nvhc-demo-label">' . esc_html__( 'Demonstration data — fictional provider', 'nvhc' ) . ' <span lang="es">(' . esc_html( 'Datos de demostración — proveedor ficticio' ) . ')</span></p>';
}

/** "Open now" / "Closed now" status for a location with hours for today, else ''. */
function nvhc_open_status( $post_id ) {
	$open = function_exists( 'nvhc_core_open_now' ) ? nvhc_core_open_now( $post_id ) : null;
	if ( null === $open ) {
		return '';
	}
	return '<span class="nvhc-open nvhc-open--' . ( $open ? 'yes' : 'no' ) . '">' . esc_html( $open ? __( 'Open now', 'nvhc' ) : __( 'Closed now', 'nvhc' ) ) . '</span>';
}

/** Initials for avatar (no photos in the demo). */
function nvhc_initials( $name ) {
	$parts = preg_split( '/\s+/', trim( wp_strip_all_tags( $name ) ) );
	$first = $parts ? mb_substr( $parts[0], 0, 1 ) : '';
	$last  = count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '';
	return mb_strtoupper( $first . $last );
}

/**
 * Page header block with breadcrumbs, H1 and optional intro.
 *
 * @param string $after Optional pre-escaped HTML after the intro (e.g. header actions).
 */
function nvhc_page_header( $title, $intro = '', $eyebrow = '', $lang = '', $after = '' ) {
	echo '<div class="nvhc-page-header"><div class="nvhc-container">';
	nvhc_breadcrumbs();
	if ( $eyebrow ) {
		echo '<span class="nvhc-eyebrow">' . esc_html( $eyebrow ) . '</span>';
	}
	echo '<h1' . ( $lang ? ' lang="' . esc_attr( $lang ) . '"' : '' ) . '>' . esc_html( $title ) . '</h1>';
	if ( $intro ) {
		echo '<p class="nvhc-lead"' . ( $lang ? ' lang="' . esc_attr( $lang ) . '"' : '' ) . '>' . wp_kses_post( $intro ) . '</p>';
	}
	echo $after; // phpcs:ignore WordPress.Security.EscapeOutput -- callers pass escaped HTML.
	echo '</div></div>';
}

/** URL of a page by path, or empty. */
function nvhc_page_url( $path ) {
	$page = get_page_by_path( $path );
	return $page ? get_permalink( $page ) : '';
}
