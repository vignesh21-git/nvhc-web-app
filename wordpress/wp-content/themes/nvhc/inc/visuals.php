<?php
/**
 * Original decorative visuals (Design System V2): hand-coded inline SVG, no third-party assets,
 * no text, no logos, no NVHC branding. All decorative => aria-hidden, not focusable.
 *
 * - [nvhc_hero_art]: abstract Nevada high-desert scene (layered pine ridges, gold sun with care
 *   rings, a faint constellation suggesting connected communities). Placeholder for approved
 *   NVHC photography (DS-4).
 * - nvhc_service_icon( $slug ): simple line icons for the four demo services (DS-5: icon set
 *   approval still open; these are original drawings, no licence dependency).
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

/** Hero illustration markup. */
function nvhc_hero_art() {
	// V3: full-bleed tonal panel with original topographic contour lines (Nevada ranges, abstracted).
	// Art-directed slot for licensed photography once a source is approved (DS-4). Decorative only.
	$lines = '';
	for ( $i = 0; $i < 14; $i++ ) {
		$y     = 120 + $i * 46;
		$amp   = 26 + ( $i % 4 ) * 9;
		$lines .= sprintf( '<path d="M0 %1$d C120 %2$d 220 %3$d 360 %4$d S560 %5$d 700 %6$d" />', $y, $y - $amp, $y + $amp * .6, $y - $amp * .4, $y + $amp, $y - $amp * .2 );
	}
	return '<div class="nvhc-hero-art__frame">'
		. '<svg class="nvhc-hero-art__svg" viewBox="0 0 700 760" preserveAspectRatio="xMaxYMid slice" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">'
		. '<defs><linearGradient id="nvhcV3Bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1F4F40"/><stop offset=".55" stop-color="#173E33"/><stop offset="1" stop-color="#0E1F1A"/></linearGradient>'
		. '<radialGradient id="nvhcV3Glow" cx="68%" cy="30%" r="45%"><stop offset="0" stop-color="#E3CFA0" stop-opacity=".30"/><stop offset="1" stop-color="#E3CFA0" stop-opacity="0"/></radialGradient></defs>'
		. '<rect width="700" height="760" fill="url(#nvhcV3Bg)"/><rect width="700" height="760" fill="url(#nvhcV3Glow)"/>'
		// Layers carry data-depth for the scroll-depth effect (motion.js); static without JS or with reduced motion.
		. '<g class="nvhc-depth" data-depth="-0.07"><circle cx="470" cy="230" r="64" fill="#E3CFA0" fill-opacity=".16"/><circle cx="470" cy="230" r="64" fill="none" stroke="#E3CFA0" stroke-opacity=".45"/></g>'
		. '<g class="nvhc-depth" data-depth="-0.025" fill="none" stroke="#E3CFA0" stroke-opacity=".20" stroke-width="1">' . $lines . '</g>'
		. '<g class="nvhc-depth" data-depth="0.035"><path d="M0 640 L140 520 L230 590 L360 440 L470 560 L560 500 L700 610 V800 H0 Z" fill="#0E1F1A" fill-opacity=".55"/>'
		. '<path d="M0 640 L140 520 L230 590 L360 440 L470 560 L560 500 L700 610" fill="none" stroke="#E3CFA0" stroke-opacity=".55" stroke-width="1.2"/></g>'
		. '</svg></div>';
}
add_shortcode( 'nvhc_hero_art', 'nvhc_hero_art' );

/**
 * Line icon for a service (24x24, currentColor stroke). Empty string for unknown slugs.
 *
 * @param string $slug Service slug.
 */
function nvhc_service_icon( $slug ) {
	$paths = array(
		// House with heart: family care.
		'family-medicine'   => '<path d="M3.5 10.5 12 3.5l8.5 7V19.5a1 1 0 0 1-1 1h-15a1 1 0 0 1-1-1z"/><path d="M12 17.2s-3.4-2-3.4-4.2a1.85 1.85 0 0 1 3.4-1 1.85 1.85 0 0 1 3.4 1c0 2.2-3.4 4.2-3.4 4.2z"/>',
		// Tooth.
		'dental'            => '<path d="M7.6 3.5C5.2 3.5 3.8 5.4 3.8 7.7c0 1.9.8 3.1 1.3 4.8.5 1.9.7 5.2 2.1 6.8.8.9 1.8-.2 2.1-1.4.4-1.6.7-3.5 2.7-3.5s2.3 1.9 2.7 3.5c.3 1.2 1.3 2.3 2.1 1.4 1.4-1.6 1.6-4.9 2.1-6.8.5-1.7 1.3-2.9 1.3-4.8 0-2.3-1.4-4.2-3.8-4.2-1.8 0-2.7.9-4.4.9S9.4 3.5 7.6 3.5z"/>',
		// Speech bubble with heart: behavioral health.
		'behavioral-health' => '<path d="M4.5 4.5h15a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1h-8.5l-4.5 3.5v-3.5h-2a1 1 0 0 1-1-1v-10a1 1 0 0 1 1-1z"/><path d="M12 13.6s-2.5-1.5-2.5-3.1a1.35 1.35 0 0 1 2.5-.7 1.35 1.35 0 0 1 2.5.7c0 1.6-2.5 3.1-2.5 3.1z"/>',
		// Capsule: pharmacy.
		'pharmacy'          => '<path d="M10.2 3.9a5.06 5.06 0 0 1 7.15 7.15l-6.3 6.3a5.06 5.06 0 0 1-7.15-7.15z"/><path d="M7 7.1l7.05 7.05"/>',
	);
	if ( ! isset( $paths[ $slug ] ) ) {
		return '';
	}
	return '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $slug ] . '</svg>';
}
