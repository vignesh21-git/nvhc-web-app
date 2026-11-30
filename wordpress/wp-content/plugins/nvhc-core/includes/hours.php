<?php
/**
 * Structured opening hours, stored as JSON {"mon":[["08:00","17:00"]],...}. Blank = unknown
 * (templates show "Call for hours"). Never guessed.
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

/** Day keys in display order. */
function nvhc_core_days() {
	return array(
		'mon' => __( 'Monday', 'nvhc-core' ),
		'tue' => __( 'Tuesday', 'nvhc-core' ),
		'wed' => __( 'Wednesday', 'nvhc-core' ),
		'thu' => __( 'Thursday', 'nvhc-core' ),
		'fri' => __( 'Friday', 'nvhc-core' ),
		'sat' => __( 'Saturday', 'nvhc-core' ),
		'sun' => __( 'Sunday', 'nvhc-core' ),
	);
}

/**
 * Parse one day's text: "08:00-17:00;18:00-20:00", "closed", or "" (unknown).
 *
 * @return array|null|false Ranges, [] for closed, null for unknown, false for invalid.
 */
function nvhc_core_parse_day( $text ) {
	$text = strtolower( trim( (string) $text ) );
	if ( '' === $text ) {
		return null;
	}
	if ( 'closed' === $text ) {
		return array();
	}
	$ranges = array();
	foreach ( explode( ';', $text ) as $part ) {
		if ( ! preg_match( '/^([01]\d|2[0-3]):([0-5]\d)-([01]\d|2[0-3]):([0-5]\d)$/', trim( $part ), $m ) ) {
			return false;
		}
		$open  = $m[1] . ':' . $m[2];
		$close = $m[3] . ':' . $m[4];
		if ( $close <= $open ) {
			return false;
		}
		$ranges[] = array( $open, $close );
	}
	return $ranges;
}

/** Sanitize hours JSON (or array) into canonical JSON; '' if nothing valid. */
function nvhc_core_sanitize_hours( $value ) {
	$data = is_array( $value ) ? $value : json_decode( (string) $value, true );
	if ( ! is_array( $data ) ) {
		return '';
	}
	$out = array();
	foreach ( array_keys( nvhc_core_days() ) as $d ) {
		if ( ! array_key_exists( $d, $data ) || null === $data[ $d ] ) {
			continue;
		}
		$ranges = array();
		foreach ( (array) $data[ $d ] as $r ) {
			if ( is_array( $r ) && 2 === count( $r ) && nvhc_core_parse_day( $r[0] . '-' . $r[1] ) ) {
				$ranges[] = array( $r[0], $r[1] );
			}
		}
		$out[ $d ] = $ranges;
	}
	return $out ? wp_json_encode( $out ) : '';
}

/** Decoded hours: day => ranges ([] closed); missing days are unknown. */
function nvhc_core_hours( $post_id ) {
	$data = json_decode( nvhc_core_get( $post_id, '_nvhc_hours' ), true );
	return is_array( $data ) ? $data : array();
}

/** Human text for a day's ranges. */
function nvhc_core_format_ranges( $ranges ) {
	if ( array() === $ranges ) {
		return __( 'Closed', 'nvhc-core' );
	}
	$parts = array();
	foreach ( $ranges as $r ) {
		$utc     = new DateTimeZone( 'UTC' ); // Clock times, not instants: format in UTC so the site timezone can't shift them.
		$parts[] = wp_date( 'g:i a', strtotime( '2000-01-01 ' . $r[0] . ' UTC' ), $utc ) . ' – ' . wp_date( 'g:i a', strtotime( '2000-01-01 ' . $r[1] . ' UTC' ), $utc );
	}
	return implode( ', ', $parts );
}

/** Current time in the site timezone, formatted (not localised: day keys stay 'mon'…'sun' in every language). */
function nvhc_core_now( $format ) {
	return ( new DateTimeImmutable( 'now', wp_timezone() ) )->format( $format );
}

/** Today's hours text, or '' when unknown. Uses the site timezone. */
function nvhc_core_today_hours( $post_id ) {
	$hours = nvhc_core_hours( $post_id );
	$day   = strtolower( nvhc_core_now( 'D' ) );
	return array_key_exists( $day, $hours ) ? nvhc_core_format_ranges( $hours[ $day ] ) : '';
}

/**
 * Open right now? true/false from today's ranges in the site timezone; null when today's hours are unknown.
 *
 * @param int    $post_id Location ID.
 * @param string $now     Optional 'D H:i' override (tests), e.g. 'mon 09:30'.
 */
function nvhc_core_open_now( $post_id, $now = '' ) {
	$hours = nvhc_core_hours( $post_id );
	list( $day, $time ) = $now ? explode( ' ', strtolower( $now ) ) : array( strtolower( nvhc_core_now( 'D' ) ), nvhc_core_now( 'H:i' ) );
	if ( ! array_key_exists( $day, $hours ) ) {
		return null;
	}
	foreach ( $hours[ $day ] as $r ) {
		if ( $time >= $r[0] && $time < $r[1] ) {
			return true;
		}
	}
	return false;
}
