<?php
/**
 * Native field registration (R-11: no ACF) with sanitising and validation helpers.
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

/** Field definitions: post type => key => [type, sanitize callback]. */
function nvhc_core_fields() {
	return array(
		'nvhc_provider' => array(
			'_nvhc_credentials'    => 'text',
			'_nvhc_accepting_new'  => 'tristate',
			'_nvhc_telehealth'     => 'tristate',
			'_nvhc_scheduling_url' => 'url',
		),
		'nvhc_location' => array(
			'_nvhc_street'           => 'text',
			'_nvhc_city'             => 'text',
			'_nvhc_state'            => 'state',
			'_nvhc_zip'              => 'zip',
			'_nvhc_phone'            => 'phone',
			'_nvhc_hours'            => 'hours',
			'_nvhc_hours_note'       => 'text',
			'_nvhc_appointment_info' => 'textarea',
			'_nvhc_pharmacy_info'    => 'textarea',
			'_nvhc_access_info'      => 'textarea',
			'_nvhc_closure_text'     => 'text',
			'_nvhc_closure_start'    => 'date',
			'_nvhc_closure_end'      => 'date',
			'_nvhc_source_url'       => 'url',
			'_nvhc_verified_on'      => 'date',
			'_nvhc_lat'              => 'lat',
			'_nvhc_lng'              => 'lng',
		),
		'nvhc_service'  => array(
			'_nvhc_audience' => 'textarea',
			'_nvhc_expect'   => 'textarea',
			'_nvhc_synonyms' => 'text',
		),
		'nvhc_alert'    => array(
			'_nvhc_severity'    => 'severity',
			'_nvhc_alert_start' => 'date',
			'_nvhc_alert_end'   => 'date',
			'_nvhc_alert_link'  => 'url',
		),
	);
}

/**
 * Sanitize a value by field type. Returns '' for invalid input.
 *
 * @param string $type  Field type.
 * @param mixed  $value Raw value.
 */
function nvhc_core_sanitize( $type, $value ) {
	$value = is_scalar( $value ) ? trim( (string) $value ) : '';
	switch ( $type ) {
		case 'url':
			$url = esc_url_raw( $value, array( 'https', 'http' ) );
			return ( $url && wp_http_validate_url( $url ) ) ? $url : '';
		case 'date':
			$d = DateTime::createFromFormat( '!Y-m-d', $value );
			return ( $d && $d->format( 'Y-m-d' ) === $value ) ? $value : '';
		case 'zip':
			return preg_match( '/^\d{5}(-\d{4})?$/', $value ) ? $value : '';
		case 'state':
			return preg_match( '/^[A-Z]{2}$/', strtoupper( $value ) ) ? strtoupper( $value ) : '';
		case 'phone':
			return preg_match( '/^[0-9 ().+\-]{7,20}$/', $value ) ? $value : '';
		case 'tristate':
			return in_array( $value, array( 'yes', 'no', 'unknown' ), true ) ? $value : 'unknown';
		case 'severity':
			return in_array( $value, array( 'info', 'warning', 'critical' ), true ) ? $value : 'info';
		case 'hours':
			return nvhc_core_sanitize_hours( $value );
		case 'lat':
		case 'lng':
			$max = 'lat' === $type ? 90 : 180;
			return ( is_numeric( $value ) && abs( (float) $value ) <= $max ) ? (string) round( (float) $value, 5 ) : '';
		case 'textarea':
			return sanitize_textarea_field( $value );
		default:
			return sanitize_text_field( $value );
	}
}

/** Register all fields for REST/meta API with sanitize + auth callbacks. */
add_action(
	'init',
	function () {
		foreach ( nvhc_core_fields() as $post_type => $fields ) {
			foreach ( $fields as $key => $type ) {
				register_post_meta(
					$post_type,
					$key,
					array(
						'type'              => 'string',
						'single'            => true,
						'show_in_rest'      => true,
						'sanitize_callback' => function ( $value ) use ( $type ) {
							return nvhc_core_sanitize( $type, $value );
						},
						'auth_callback'     => function ( $allowed, $meta_key, $post_id ) {
							return current_user_can( 'edit_post', $post_id );
						},
					)
				);
			}
			register_post_meta(
				$post_type,
				'_nvhc_external_id',
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => fn( $v ) => preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $v ) ),
					'auth_callback'     => fn( $a, $k, $id ) => current_user_can( 'edit_post', $id ),
				)
			);
			register_post_meta(
				$post_type,
				'_nvhc_demo_data',
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => fn( $v ) => $v ? '1' : '',
					'auth_callback'     => fn( $a, $k, $id ) => current_user_can( 'edit_post', $id ),
				)
			);
		}
		foreach ( array( 'nvhc_provider' => array( '_nvhc_location_id', '_nvhc_service_id' ), 'nvhc_location' => array( '_nvhc_service_id' ) ) as $post_type => $keys ) {
			foreach ( $keys as $key ) {
				register_post_meta(
					$post_type,
					$key,
					array(
						'type'              => 'integer',
						'single'            => false,
						'show_in_rest'      => true,
						'sanitize_callback' => 'absint',
						'auth_callback'     => fn( $a, $k, $id ) => current_user_can( 'edit_post', $id ),
					)
				);
			}
		}
	}
);

/** Get a single field value. */
function nvhc_core_get( $post_id, $key ) {
	if ( function_exists( 'nvhc_core_is_es' ) && nvhc_core_is_es() ) {
		$es = (string) get_post_meta( $post_id, $key . '_es', true ); // Spanish version of a text field (falls back to English).
		if ( '' !== $es ) {
			return $es;
		}
	}
	return (string) get_post_meta( $post_id, $key, true );
}

/** True when the record is flagged as demonstration data. */
function nvhc_core_is_demo( $post_id ) {
	return '1' === get_post_meta( $post_id, '_nvhc_demo_data', true );
}

/** Find a post ID by external ID within a post type (0 if none). */
function nvhc_core_find_by_external_id( $post_type, $external_id ) {
	$ids = get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array( array( 'key' => '_nvhc_external_id', 'value' => $external_id ) ),
		)
	);
	return $ids ? (int) $ids[0] : 0;
}
