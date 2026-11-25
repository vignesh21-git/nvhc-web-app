<?php
/**
 * Site alerts: active window + severity ordering. One alert shown site-wide (highest severity).
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

/** Return the highest-severity active alert as an array, or null. */
function nvhc_core_active_alert() {
	$today  = wp_date( 'Y-m-d' );
	$rank   = array( 'critical' => 3, 'warning' => 2, 'info' => 1 );
	$best   = null;
	$alerts = get_posts( array( 'post_type' => 'nvhc_alert', 'post_status' => 'publish', 'posts_per_page' => 20, 'no_found_rows' => true ) );
	foreach ( $alerts as $a ) {
		$start = nvhc_core_get( $a->ID, '_nvhc_alert_start' );
		$end   = nvhc_core_get( $a->ID, '_nvhc_alert_end' );
		if ( ( $start && $today < $start ) || ( $end && $today > $end ) ) {
			continue;
		}
		$sev = nvhc_core_sanitize( 'severity', nvhc_core_get( $a->ID, '_nvhc_severity' ) );
		if ( ! $best || $rank[ $sev ] > $rank[ $best['severity'] ] ) {
			$best = array(
				'id'       => $a->ID,
				'modified' => strtotime( $a->post_modified_gmt ),
				'severity' => $sev,
				'message'  => get_the_title( $a ),
				'link'     => nvhc_core_get( $a->ID, '_nvhc_alert_link' ),
			);
		}
	}
	return $best;
}
