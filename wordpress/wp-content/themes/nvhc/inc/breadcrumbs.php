<?php
/**
 * Breadcrumbs: nav > ol with aria-current on the current page.
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

/** Build trail as [ [label, url|null], ... ]. */
function nvhc_breadcrumb_trail() {
	$trail = array( array( __( 'Home', 'nvhc' ), home_url( '/' ) ) );
	$cpt   = array(
		'nvhc_provider' => __( 'Find a Provider', 'nvhc' ),
		'nvhc_location' => __( 'Find a Location', 'nvhc' ),
		'nvhc_service'  => __( 'Services', 'nvhc' ),
	);
	if ( is_post_type_archive( array_keys( $cpt ) ) ) {
		$trail[] = array( $cpt[ get_query_var( 'post_type' ) ] ?? post_type_archive_title( '', false ), null );
	} elseif ( is_singular( array_keys( $cpt ) ) ) {
		$type    = get_post_type();
		$trail[] = array( $cpt[ $type ], get_post_type_archive_link( $type ) );
		$trail[] = array( get_the_title(), null );
	} elseif ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $ancestor ) {
			$trail[] = array( get_the_title( $ancestor ), get_permalink( $ancestor ) );
		}
		$trail[] = array( get_the_title(), null );
	} elseif ( is_search() ) {
		$trail[] = array( __( 'Search results', 'nvhc' ), null );
	} elseif ( is_404() ) {
		$trail[] = array( __( 'Page not found', 'nvhc' ), null );
	} elseif ( is_singular( 'post' ) ) {
		$trail[] = array( get_the_title(), null );
	}
	return $trail;
}

/** Render breadcrumbs (not on the front page). */
function nvhc_breadcrumbs() {
	if ( is_front_page() ) {
		return;
	}
	$trail = nvhc_breadcrumb_trail();
	echo '<nav class="nvhc-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'nvhc' ) . '"><ol>';
	foreach ( $trail as $crumb ) {
		if ( $crumb[1] ) {
			echo '<li><a href="' . esc_url( $crumb[1] ) . '">' . esc_html( $crumb[0] ) . '</a></li>';
		} else {
			echo '<li><span aria-current="page"' . ( is_page( 'espanol' ) ? ' lang="es"' : '' ) . '>' . esc_html( $crumb[0] ) . '</span></li>';
		}
	}
	echo '</ol></nav>';
}
