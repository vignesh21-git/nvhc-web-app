<?php
/**
 * Relationships: entered once, stored as ONE META ROW PER RELATED ID (no serialized arrays),
 * so equality lookups behave identically on SQLite (dev) and MySQL/MariaDB (production).
 *
 *   Provider --_nvhc_location_id--> Location
 *   Provider --_nvhc_service_id-->  Service
 *   Location --_nvhc_service_id-->  Service
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

/** Allowed relationship definitions: owner post type => meta key => target post type. */
function nvhc_core_relationship_map() {
	return array(
		'nvhc_provider' => array(
			'_nvhc_location_id' => 'nvhc_location',
			'_nvhc_service_id'  => 'nvhc_service',
		),
		'nvhc_location' => array(
			'_nvhc_service_id' => 'nvhc_service',
		),
	);
}

/**
 * Replace a post's related IDs for one key. Invalid IDs (wrong type / missing) are dropped.
 *
 * @return int[] The IDs actually stored.
 */
function nvhc_core_set_related( $post_id, $key, array $ids ) {
	$map   = nvhc_core_relationship_map();
	$owner = get_post_type( $post_id );
	if ( ! isset( $map[ $owner ][ $key ] ) ) {
		return array();
	}
	$target = $map[ $owner ][ $key ];
	$clean  = array();
	foreach ( array_unique( array_map( 'absint', $ids ) ) as $id ) {
		if ( $id && get_post_type( $id ) === $target ) {
			$clean[] = $id;
		}
	}
	delete_post_meta( $post_id, $key );
	foreach ( $clean as $id ) {
		add_post_meta( $post_id, $key, $id, false );
	}
	return $clean;
}

/** Related IDs stored on a post. */
function nvhc_core_get_related( $post_id, $key ) {
	return array_values( array_filter( array_map( 'absint', (array) get_post_meta( $post_id, $key, false ) ) ) );
}

/** Published related posts (forward). */
function nvhc_core_related_posts( $post_id, $key ) {
	$ids = nvhc_core_get_related( $post_id, $key );
	if ( ! $ids ) {
		return array();
	}
	return get_posts(
		array(
			'post_type'      => 'any',
			'post__in'       => $ids,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
}

/** Reverse lookup: published posts of $post_type that point at $target_id via $key. */
function nvhc_core_reverse( $post_type, $key, $target_id ) {
	return get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'meta_query'     => array(
				array(
					'key'     => $key,
					'value'   => (int) $target_id,
					'compare' => '=',
					'type'    => 'NUMERIC',
				),
			),
		)
	);
}

/**
 * Integrity: when a location/service is permanently deleted, remove every relationship row
 * that points at it (on any post). Trashing keeps relationships (restorable); lookups only
 * return published posts, so trashed targets never appear on the site.
 */
add_action(
	'before_delete_post',
	function ( $post_id ) {
		$type = get_post_type( $post_id );
		$keys = array(
			'nvhc_location' => array( '_nvhc_location_id' ),
			'nvhc_service'  => array( '_nvhc_service_id' ),
		);
		if ( empty( $keys[ $type ] ) ) {
			return;
		}
		foreach ( $keys[ $type ] as $key ) {
			delete_metadata( 'post', 0, $key, (string) (int) $post_id, true );
		}
	}
);
