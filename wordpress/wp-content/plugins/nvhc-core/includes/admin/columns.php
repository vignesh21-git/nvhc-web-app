<?php
/**
 * Admin list columns: demo flag + verification status.
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'nvhc_provider', 'nvhc_location', 'nvhc_service' ) as $nvhc_pt ) {
	add_filter(
		"manage_{$nvhc_pt}_posts_columns",
		function ( $cols ) use ( $nvhc_pt ) {
			$cols['nvhc_demo'] = __( 'Demo data', 'nvhc-core' );
			if ( 'nvhc_location' === $nvhc_pt ) {
				$cols['nvhc_verified'] = __( 'Verified on', 'nvhc-core' );
			}
			return $cols;
		}
	);
	add_action(
		"manage_{$nvhc_pt}_posts_custom_column",
		function ( $col, $post_id ) {
			if ( 'nvhc_demo' === $col ) {
				echo nvhc_core_is_demo( $post_id ) ? esc_html__( 'Yes', 'nvhc-core' ) : '—';
			} elseif ( 'nvhc_verified' === $col ) {
				echo esc_html( nvhc_core_get( $post_id, '_nvhc_verified_on' ) ?: '—' );
			}
		},
		10,
		2
	);
}
