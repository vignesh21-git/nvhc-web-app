<?php
/**
 * Provider and Location finders: allow-listed GET parameters -> validated args -> WP_Query.
 * Works without JavaScript; every filter state is a shareable URL.
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

const NVHC_PER_PAGE = 12;

/** Allowed params per finder: name => kind. */
function nvhc_core_finder_params( $type ) {
	return 'provider' === $type
		? array( 'q' => 'text', 'specialty' => 'term:nvhc_specialty', 'service' => 'post:nvhc_service', 'location' => 'post:nvhc_location', 'language' => 'terms:nvhc_language', 'population' => 'term:nvhc_population', 'accepting' => 'flag', 'telehealth' => 'flag', 'pg' => 'page' )
		: array( 'where' => 'text', 'type' => 'terms:nvhc_location_type', 'service' => 'post:nvhc_service', 'open' => 'day', 'pg' => 'page' );
}

/**
 * Validate raw request params. Unknown params ignored; invalid values dropped and reported.
 *
 * @return array{values: array, invalid: bool}
 */
function nvhc_core_finder_validate( $type, array $raw ) {
	$values  = array();
	$invalid = false;
	foreach ( nvhc_core_finder_params( $type ) as $name => $kind ) {
		if ( ! isset( $raw[ $name ] ) || '' === $raw[ $name ] || array() === $raw[ $name ] ) {
			continue;
		}
		$v = $raw[ $name ];
		list( $k, $arg ) = array_pad( explode( ':', $kind, 2 ), 2, '' );
		switch ( $k ) {
			case 'text':
				if ( ! is_string( $v ) ) { $invalid = true; break; }
				$t = trim( sanitize_text_field( wp_unslash( $v ) ) );
				$t = mb_substr( $t, 0, 'where' === $name ? 60 : 80 );
				if ( '' !== $t ) { $values[ $name ] = $t; }
				break;
			case 'term':
			case 'terms':
				$list = is_array( $v ) ? $v : array( $v );
				$ok   = array();
				foreach ( $list as $slug ) {
					if ( ! is_string( $slug ) ) { $invalid = true; continue; }
					$slug = sanitize_title( $slug );
					if ( $slug && term_exists( $slug, $arg ) ) { $ok[] = $slug; } else { $invalid = true; }
				}
				$ok = array_values( array_unique( $ok ) );
				if ( $ok ) { $values[ $name ] = 'term' === $k ? $ok[0] : $ok; }
				break;
			case 'post':
				if ( ! is_string( $v ) ) { $invalid = true; break; }
				$p = get_page_by_path( sanitize_title( $v ), OBJECT, $arg );
				if ( $p && 'publish' === $p->post_status ) { $values[ $name ] = $p->post_name; } else { $invalid = true; }
				break;
			case 'flag':
				if ( '1' === $v ) { $values[ $name ] = '1'; } else { $invalid = true; }
				break;
			case 'day':
				if ( is_string( $v ) && array_key_exists( $v, nvhc_core_days() ) ) { $values[ $name ] = $v; } else { $invalid = true; }
				break;
			case 'page':
				$n = is_string( $v ) && ctype_digit( $v ) ? (int) $v : 0;
				if ( $n >= 1 && $n <= 1000 ) { if ( $n > 1 ) { $values[ $name ] = (string) $n; } } else { $invalid = true; }
				break;
		}
	}
	return array( 'values' => $values, 'invalid' => $invalid );
}

/** Build finder URL from values (pagination dropped unless given). */
function nvhc_core_finder_url( $type, array $values ) {
	$base = get_post_type_archive_link( 'provider' === $type ? 'nvhc_provider' : 'nvhc_location' );
	return $values ? add_query_arg( array_map( fn( $v ) => is_array( $v ) ? array_values( $v ) : $v, $values ), $base ) : $base;
}

/** Expand location city variants so "North Las Vegas" also matches "N. Las Vegas" and vice versa. */
function nvhc_core_city_variants( $text ) {
	$t        = strtolower( $text );
	$variants = array( $t );
	$swaps    = array( 'north ' => 'n. ', 'n. ' => 'north ', 'west ' => 'w. ', 'w. ' => 'west ' );
	foreach ( $swaps as $a => $b ) {
		if ( 0 === strpos( $t, $a ) ) {
			$variants[] = $b . substr( $t, strlen( $a ) );
		}
	}
	return array_unique( $variants );
}

/**
 * Run a finder.
 *
 * @return array posts, total, page, pages, values, invalid, chips
 */
function nvhc_core_finder( $type, array $raw ) {
	$v      = nvhc_core_finder_validate( $type, $raw );
	$values = $v['values'];
	$page   = isset( $values['pg'] ) ? (int) $values['pg'] : 1;
	$args   = array(
		'post_type'      => 'provider' === $type ? 'nvhc_provider' : 'nvhc_location',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'tax_query'      => array(),
		'meta_query'     => array(),
	);
	if ( 'provider' === $type ) {
		if ( isset( $values['q'] ) ) { $args['s'] = $values['q']; }
		foreach ( array( 'specialty' => 'nvhc_specialty', 'language' => 'nvhc_language', 'population' => 'nvhc_population' ) as $p => $tax ) {
			if ( isset( $values[ $p ] ) ) {
				$args['tax_query'][] = array( 'taxonomy' => $tax, 'field' => 'slug', 'terms' => (array) $values[ $p ], 'operator' => 'IN' );
			}
		}
		foreach ( array( 'service' => array( 'nvhc_service', '_nvhc_service_id' ), 'location' => array( 'nvhc_location', '_nvhc_location_id' ) ) as $p => $def ) {
			if ( isset( $values[ $p ] ) ) {
				$target                = get_page_by_path( $values[ $p ], OBJECT, $def[0] );
				$args['meta_query'][] = array( 'key' => $def[1], 'value' => $target ? $target->ID : 0, 'compare' => '=', 'type' => 'NUMERIC' );
			}
		}
		if ( isset( $values['accepting'] ) ) { $args['meta_query'][] = array( 'key' => '_nvhc_accepting_new', 'value' => 'yes' ); }
		if ( isset( $values['telehealth'] ) ) { $args['meta_query'][] = array( 'key' => '_nvhc_telehealth', 'value' => 'yes' ); }
	} else {
		if ( isset( $values['type'] ) ) {
			$args['tax_query'][] = array( 'taxonomy' => 'nvhc_location_type', 'field' => 'slug', 'terms' => $values['type'], 'operator' => 'IN' );
		}
		if ( isset( $values['service'] ) ) {
			$target                = get_page_by_path( $values['service'], OBJECT, 'nvhc_service' );
			$args['meta_query'][] = array( 'key' => '_nvhc_service_id', 'value' => $target ? $target->ID : 0, 'compare' => '=', 'type' => 'NUMERIC' );
		}
		if ( isset( $values['where'] ) ) {
			if ( preg_match( '/^\d{5}$/', $values['where'] ) ) {
				$args['meta_query'][] = array( 'key' => '_nvhc_zip', 'value' => $values['where'] );
			} else {
				$or = array( 'relation' => 'OR' );
				foreach ( nvhc_core_city_variants( $values['where'] ) as $c ) {
					$or[] = array( 'key' => '_nvhc_city', 'value' => $c, 'compare' => 'LIKE' );
				}
				$args['meta_query'][] = $or;
			}
		}
	}
	$posts = get_posts( $args );
	if ( 'location' === $type ) {
		// Order: Health Center -> Mobile Program -> WIC Office, then name (small set; sorted in PHP for DB portability).
		$order = array( 'health-center' => 1, 'mobile-program' => 2, 'wic-office' => 3 );
		usort(
			$posts,
			function ( $a, $b ) use ( $order ) {
				$ta = wp_get_post_terms( $a->ID, 'nvhc_location_type', array( 'fields' => 'slugs' ) );
				$tb = wp_get_post_terms( $b->ID, 'nvhc_location_type', array( 'fields' => 'slugs' ) );
				$ra = $order[ $ta[0] ?? '' ] ?? 9;
				$rb = $order[ $tb[0] ?? '' ] ?? 9;
				return $ra === $rb ? strcasecmp( $a->post_title, $b->post_title ) : $ra - $rb;
			}
		);
		if ( isset( $values['open'] ) ) {
			$posts = array_values( array_filter( $posts, fn( $p ) => ! empty( nvhc_core_hours( $p->ID )[ $values['open'] ] ) ) );
		}
	}
	$total = count( $posts );
	$pages = max( 1, (int) ceil( $total / NVHC_PER_PAGE ) );
	$page  = min( $page, $pages );
	return array(
		'type'    => $type,
		'posts'   => array_slice( $posts, ( $page - 1 ) * NVHC_PER_PAGE, NVHC_PER_PAGE ),
		'all'     => $posts, // Every match in order (the location map pins all of them, across pages).
		'total'   => $total,
		'page'    => $page,
		'pages'   => $pages,
		'values'  => $values,
		'invalid' => $v['invalid'],
		'chips'   => nvhc_core_finder_chips( $type, $values ),
	);
}

/** Active filter chips: label + URL without that value. */
function nvhc_core_finder_chips( $type, array $values ) {
	unset( $values['pg'] );
	$chips = array();
	foreach ( $values as $name => $val ) {
		foreach ( (array) $val as $single ) {
			$rest = $values;
			if ( is_array( $val ) ) {
				$rest[ $name ] = array_values( array_diff( $val, array( $single ) ) );
				if ( ! $rest[ $name ] ) { unset( $rest[ $name ] ); }
			} else {
				unset( $rest[ $name ] );
			}
			$chips[] = array( 'label' => nvhc_core_finder_label( $name, $single ), 'url' => nvhc_core_finder_url( $type, $rest ) );
		}
	}
	return $chips;
}

/** Human label for a filter value. */
function nvhc_core_finder_label( $name, $value ) {
	$tax = array( 'specialty' => 'nvhc_specialty', 'language' => 'nvhc_language', 'population' => 'nvhc_population', 'type' => 'nvhc_location_type' );
	if ( isset( $tax[ $name ] ) ) {
		$t = get_term_by( 'slug', $value, $tax[ $name ] );
		return $t ? $t->name : $value;
	}
	if ( in_array( $name, array( 'service', 'location' ), true ) ) {
		$p = get_page_by_path( $value, OBJECT, 'service' === $name ? 'nvhc_service' : 'nvhc_location' );
		return $p ? get_the_title( $p ) : $value;
	}
	$fixed = array(
		'accepting' => __( 'Accepting new patients', 'nvhc-core' ),
		'telehealth' => __( 'Telehealth', 'nvhc-core' ),
	);
	if ( isset( $fixed[ $name ] ) ) { return $fixed[ $name ]; }
	if ( 'open' === $name ) { return sprintf( __( 'Open on %s', 'nvhc-core' ), nvhc_core_days()[ $value ] ); }
	return sprintf( '“%s”', $value );
}

/** Options for selects/checkboxes: terms and posts that are in use. */
function nvhc_core_filter_options( $kind ) {
	if ( taxonomy_exists( $kind ) ) {
		return get_terms( array( 'taxonomy' => $kind, 'hide_empty' => true, 'orderby' => 'name' ) );
	}
	return get_posts( array( 'post_type' => $kind, 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
}

/** Directions link (maps search; no API) from a verified address, or ''. */
function nvhc_core_directions_url( $post_id ) {
	$parts = array_filter( array( nvhc_core_get( $post_id, '_nvhc_street' ), nvhc_core_get( $post_id, '_nvhc_city' ), nvhc_core_get( $post_id, '_nvhc_state' ), nvhc_core_get( $post_id, '_nvhc_zip' ) ) );
	if ( count( $parts ) < 3 ) {
		return '';
	}
	return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( implode( ', ', $parts ) );
}

/** Active closure notice text, or ''. */
function nvhc_core_closure( $post_id ) {
	$text = nvhc_core_get( $post_id, '_nvhc_closure_text' );
	if ( ! $text ) { return ''; }
	$today = wp_date( 'Y-m-d' );
	$start = nvhc_core_get( $post_id, '_nvhc_closure_start' );
	$end   = nvhc_core_get( $post_id, '_nvhc_closure_end' );
	return ( ( ! $start || $today >= $start ) && ( ! $end || $today <= $end ) ) ? $text : '';
}

/** The main archive query should not page (finders paginate their own results with ?pg). */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() && $q->is_main_query() && $q->is_post_type_archive( array( 'nvhc_provider', 'nvhc_location', 'nvhc_service' ) ) ) {
			$q->set( 'posts_per_page', 1 );
			$q->set( 'no_found_rows', true );
			if ( $q->is_post_type_archive( 'nvhc_service' ) ) {
				$q->set( 'posts_per_page', -1 );
				$q->set( 'orderby', 'title' );
				$q->set( 'order', 'ASC' );
			}
		}
	}
);
