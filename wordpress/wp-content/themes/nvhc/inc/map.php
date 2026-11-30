<?php
/**
 * Location map: inline SVG of Nevada with numbered pins (RFP 12 map/directions).
 * No map API, tiles, keys or third-party requests: zero recurring cost, no tracking.
 * Pins use each location's approximate coordinates (_nvhc_lat/_nvhc_lng) and link to the
 * location page; numbers match the result cards. The Las Vegas Valley, where several
 * locations sit close together, gets a zoomed inset. Exact routes: "Get directions".
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

/** Nevada outline (lng, lat): 42°N border, 114.04°W border, Colorado River, diagonal to Lake Tahoe, 120°W border. */
function nvhc_map_outline() {
	return array( array( -120.0, 42.0 ), array( -114.04, 42.0 ), array( -114.04, 36.19 ), array( -114.37, 36.14 ), array( -114.74, 36.01 ), array( -114.7, 35.6 ), array( -114.65, 35.2 ), array( -114.63, 35.0 ), array( -120.0, 39.0 ) );
}

/** Map frames: bounds (lng/lat), scale (px per degree latitude) and the cosine correction for longitude. */
function nvhc_map_frame( $which ) {
	$frames = array(
		'state' => array( 'lng' => array( -120.2, -113.8 ), 'lat' => array( 34.85, 42.15 ), 'scale' => 64, 'k' => 0.7826 ),
		'vegas' => array( 'lng' => array( -115.32, -114.88 ), 'lat' => array( 35.98, 36.3 ), 'scale' => 788, 'k' => 0.8075 ),
	);
	$f      = $frames[ $which ];
	$f['w'] = round( ( $f['lng'][1] - $f['lng'][0] ) * $f['k'] * $f['scale'], 1 );
	$f['h'] = round( ( $f['lat'][1] - $f['lat'][0] ) * $f['scale'], 1 );
	return $f;
}

/** Project lng/lat into a frame's SVG coordinates. */
function nvhc_map_xy( array $f, $lng, $lat ) {
	return array( round( ( $lng - $f['lng'][0] ) * $f['k'] * $f['scale'], 1 ), round( ( $f['lat'][1] - $lat ) * $f['scale'], 1 ) );
}

/** True when a point falls inside a frame. */
function nvhc_map_in( array $f, $lng, $lat ) {
	return $lng >= $f['lng'][0] && $lng <= $f['lng'][1] && $lat >= $f['lat'][0] && $lat <= $f['lat'][1];
}

/**
 * Map number of a location in the map rendered on this page (cards show the same number).
 *
 * @param int        $post_id Location ID.
 * @param array|null $set     Internal: replace the registry.
 */
function nvhc_map_number( $post_id, $set = null ) {
	static $numbers = array();
	if ( null !== $set ) {
		$numbers = $set;
	}
	return $numbers[ $post_id ] ?? 0;
}

/** Locations with coordinates, numbered in display order. */
function nvhc_map_points( array $posts ) {
	$points = array();
	foreach ( $posts as $p ) {
		$lat = nvhc_core_get( $p->ID, '_nvhc_lat' );
		$lng = nvhc_core_get( $p->ID, '_nvhc_lng' );
		if ( '' === $lat || '' === $lng ) {
			continue;
		}
		$points[] = array( 'id' => $p->ID, 'n' => count( $points ) + 1, 'title' => get_the_title( $p ), 'city' => nvhc_core_get( $p->ID, '_nvhc_city' ), 'lat' => (float) $lat, 'lng' => (float) $lng, 'url' => get_permalink( $p ) );
	}
	return $points;
}

/**
 * Pin positions in a frame. A pin that would overlap an earlier one moves to the nearest free
 * spot on rings around its true point (8 directions per ring); a short leader line then shows
 * where it belongs.
 *
 * @return array[] Each: point + x, y (pin) and px, py (true position).
 */
function nvhc_map_place( array $f, array $points, $r ) {
	$placed = array();
	$gap    = 2 * $r + 2;
	foreach ( $points as $pt ) {
		list( $px, $py ) = nvhc_map_xy( $f, $pt['lng'], $pt['lat'] );
		$spot            = array( $px, $py );
		$free            = function ( $x, $y ) use ( &$placed, $gap, $f, $r ) {
			if ( $x < $r || $y < $r || $x > $f['w'] - $r || $y > $f['h'] - $r ) {
				return false; // Keep pins inside the frame.
			}
			foreach ( $placed as $q ) {
				if ( hypot( $q['x'] - $x, $q['y'] - $y ) < $gap ) {
					return false;
				}
			}
			return true;
		};
		if ( ! $free( $px, $py ) ) {
			for ( $ring = 1; $ring <= 6; $ring++ ) {
				foreach ( array( 0, 45, 315, 90, 270, 135, 225, 180 ) as $deg ) {
					$x = round( $px + cos( deg2rad( $deg ) ) * $gap * $ring, 1 );
					$y = round( $py - sin( deg2rad( $deg ) ) * $gap * $ring, 1 );
					if ( $free( $x, $y ) ) {
						$spot = array( $x, $y );
						break 2;
					}
				}
			}
		}
		$placed[] = $pt + array( 'x' => $spot[0], 'y' => $spot[1], 'px' => $px, 'py' => $py );
	}
	return $placed;
}

/** Leader lines for moved pins (drawn beneath all pins). */
function nvhc_map_leads( array $placed ) {
	$out = '';
	foreach ( $placed as $pt ) {
		if ( abs( $pt['x'] - $pt['px'] ) > 0.5 || abs( $pt['y'] - $pt['py'] ) > 0.5 ) {
			$out .= '<line class="nvhc-pin__lead" x1="' . $pt['px'] . '" y1="' . $pt['py'] . '" x2="' . $pt['x'] . '" y2="' . $pt['y'] . '"/><circle class="nvhc-pin__spot" cx="' . $pt['px'] . '" cy="' . $pt['py'] . '" r="2.5"/>';
		}
	}
	return $out ? '<g aria-hidden="true">' . $out . '</g>' : '';
}

/** One numbered pin (a link to the location page). */
function nvhc_map_pin( array $pt, $r ) {
	/* translators: 1: pin number, 2: location name, 3: city */
	$label = sprintf( __( '%1$d: %2$s, %3$s', 'nvhc' ), $pt['n'], $pt['title'], $pt['city'] );
	return sprintf(
		'<a class="nvhc-pin" href="%1$s" data-loc="%2$d" aria-label="%3$s"><circle cx="%4$s" cy="%5$s" r="%6$s"/><text x="%4$s" y="%5$s" dy=".35em" aria-hidden="true">%7$d</text></a>',
		esc_url( $pt['url'] ),
		(int) $pt['id'],
		esc_attr( $label ),
		$pt['x'],
		$pt['y'],
		$r,
		(int) $pt['n']
	);
}

/** Nevada outline path for the state frame. */
function nvhc_map_state_path( array $f ) {
	$d = '';
	foreach ( nvhc_map_outline() as $i => $c ) {
		list( $x, $y ) = nvhc_map_xy( $f, $c[0], $c[1] );
		$d            .= ( $i ? 'L' : 'M' ) . $x . ' ' . $y;
	}
	return $d . 'Z';
}

/**
 * Render the finder map for a list of locations (returns '' when none have coordinates).
 *
 * @param WP_Post[] $posts Locations in display order.
 */
function nvhc_location_map( array $posts ) {
	$points = nvhc_map_points( $posts );
	nvhc_map_number( 0, wp_list_pluck( $points, 'n', 'id' ) );
	if ( ! $points ) {
		return '';
	}
	$st    = nvhc_map_frame( 'state' );
	$lv    = nvhc_map_frame( 'vegas' );
	$in_lv = array_filter( $points, fn( $p ) => nvhc_map_in( $lv, $p['lng'], $p['lat'] ) );
	$out   = array_filter( $points, fn( $p ) => ! nvhc_map_in( $lv, $p['lng'], $p['lat'] ) );

	// State map: outline, orientation label, Las Vegas Valley box (when used), pins outside it.
	$svg  = '<svg class="nvhc-map__svg nvhc-map__svg--state" viewBox="0 0 ' . $st['w'] . ' ' . $st['h'] . '" role="group" aria-label="' . esc_attr__( 'Map of Nevada', 'nvhc' ) . '">';
	$svg .= '<path class="nvhc-map__land" d="' . esc_attr( nvhc_map_state_path( $st ) ) . '" aria-hidden="true"/>';
	// Orientation label for Reno, unless pins already mark the area.
	if ( ! array_filter( $out, fn( $p ) => abs( $p['lat'] - 39.53 ) < 0.5 && abs( $p['lng'] + 119.81 ) < 0.5 ) ) {
		list( $rx, $ry ) = nvhc_map_xy( $st, -119.81, 39.53 );
		$svg            .= '<g class="nvhc-map__ref" aria-hidden="true"><circle cx="' . $rx . '" cy="' . $ry . '" r="2.5"/><text x="' . ( $rx + 6 ) . '" y="' . ( $ry + 4 ) . '">Reno</text></g>';
	}
	if ( $in_lv ) {
		list( $bx, $by ) = nvhc_map_xy( $st, $lv['lng'][0], $lv['lat'][1] );
		list( $ex, $ey ) = nvhc_map_xy( $st, $lv['lng'][1], $lv['lat'][0] );
		$svg            .= '<g class="nvhc-map__inset-box" aria-hidden="true"><rect x="' . $bx . '" y="' . $by . '" width="' . round( $ex - $bx, 1 ) . '" height="' . round( $ey - $by, 1 ) . '"/><text x="' . round( ( $bx + $ex ) / 2, 1 ) . '" y="' . ( $ey + 13 ) . '" text-anchor="middle">Las Vegas</text></g>';
	} else {
		list( $vx, $vy ) = nvhc_map_xy( $st, -115.14, 36.17 );
		$svg            .= '<g class="nvhc-map__ref" aria-hidden="true"><circle cx="' . $vx . '" cy="' . $vy . '" r="2.5"/><text x="' . ( $vx - 6 ) . '" y="' . ( $vy + 4 ) . '" text-anchor="end">Las Vegas</text></g>';
	}
	$placed = nvhc_map_place( $st, array_values( $out ), 12 );
	$svg   .= nvhc_map_leads( $placed );
	foreach ( $placed as $pt ) {
		$svg .= nvhc_map_pin( $pt, 12 );
	}
	$svg .= '</svg>';

	$inset = '';
	if ( $in_lv ) {
		$inset  = '<div class="nvhc-map__panel nvhc-map__panel--inset"><p class="nvhc-map__panel-title" id="nvhc-map-lv">' . esc_html__( 'Las Vegas Valley', 'nvhc' ) . '</p>';
		$inset .= '<svg class="nvhc-map__svg nvhc-map__svg--inset" viewBox="0 0 ' . $lv['w'] . ' ' . $lv['h'] . '" role="group" aria-labelledby="nvhc-map-lv">';
		$inset .= '<rect class="nvhc-map__land" x="0" y="0" width="' . $lv['w'] . '" height="' . $lv['h'] . '" aria-hidden="true"/>';
		$inset .= '<g class="nvhc-map__area" aria-hidden="true">';
		foreach ( array( array( 'North Las Vegas', -115.17, 36.275 ), array( 'Las Vegas', -115.235, 36.06 ), array( 'Henderson', -114.975, 36.0 ) ) as $a ) {
			list( $ax, $ay ) = nvhc_map_xy( $lv, $a[1], $a[2] );
			$inset          .= '<text x="' . $ax . '" y="' . $ay . '">' . esc_html( $a[0] ) . '</text>';
		}
		$inset .= '</g>';
		$placed = nvhc_map_place( $lv, array_values( $in_lv ), 13 );
		$inset .= nvhc_map_leads( $placed );
		foreach ( $placed as $pt ) {
			$inset .= nvhc_map_pin( $pt, 13 );
		}
		$inset .= '</svg></div>';
	}

	$missing = count( $posts ) - count( $points );
	$note    = __( 'Pins show the approximate area, not the exact address. Use “Get directions” for the route.', 'nvhc' );
	if ( $missing ) {
		/* translators: %d number of results without a map pin (e.g. mobile programs) */
		$note .= ' ' . sprintf( _n( '%d result has no fixed location (for example, a mobile program) and is not on the map.', '%d results have no fixed location (for example, mobile programs) and are not on the map.', $missing, 'nvhc' ), $missing );
	}

	return '<figure class="nvhc-map" aria-labelledby="nvhc-map-caption">'
		. '<div class="nvhc-map__panels"><div class="nvhc-map__panel nvhc-map__panel--state"><p class="nvhc-map__panel-title">' . esc_html__( 'Nevada', 'nvhc' ) . '</p>' . $svg . '</div>' . $inset . '</div>'
		. '<figcaption id="nvhc-map-caption" class="nvhc-help">' . esc_html( sprintf( /* translators: 1: pins on the map, 2: results */ __( 'Map: %1$d of %2$d results.', 'nvhc' ), count( $points ), count( $posts ) ) ) . ' ' . esc_html( $note ) . '</figcaption>'
		. '</figure>';
}

/** Small single-location map for a location page sidebar (decorative context, labelled). */
function nvhc_location_minimap( $post_id ) {
	$lat = nvhc_core_get( $post_id, '_nvhc_lat' );
	$lng = nvhc_core_get( $post_id, '_nvhc_lng' );
	if ( '' === $lat || '' === $lng ) {
		return '';
	}
	$st              = nvhc_map_frame( 'state' );
	list( $x, $y )   = nvhc_map_xy( $st, (float) $lng, (float) $lat );
	$city            = nvhc_core_get( $post_id, '_nvhc_city' );
	/* translators: 1: location name, 2: city */
	$label = sprintf( __( 'Map of Nevada showing the approximate location of %1$s in %2$s', 'nvhc' ), get_the_title( $post_id ), $city );
	return '<svg class="nvhc-map__svg nvhc-minimap" viewBox="0 0 ' . $st['w'] . ' ' . $st['h'] . '" role="img" aria-label="' . esc_attr( $label ) . '">'
		. '<path class="nvhc-map__land" d="' . esc_attr( nvhc_map_state_path( $st ) ) . '"/>'
		. '<circle class="nvhc-minimap__halo" cx="' . $x . '" cy="' . $y . '" r="22"/><circle class="nvhc-minimap__dot" cx="' . $x . '" cy="' . $y . '" r="9"/>'
		. '</svg>';
}
