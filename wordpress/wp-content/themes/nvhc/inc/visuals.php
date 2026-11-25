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
	return '<div class="nvhc-hero-art__frame">'
		. '<svg class="nvhc-hero-art__svg" viewBox="0 0 520 440" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">'
		. '<defs>'
		. '<radialGradient id="nvhcSun" cx="40%" cy="35%" r="70%"><stop offset="0" stop-color="#FBE6B0"/><stop offset=".55" stop-color="#F0C25E"/><stop offset="1" stop-color="#E7AE3A"/></radialGradient>'
		. '<radialGradient id="nvhcGlow" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#F6D488" stop-opacity=".45"/><stop offset="1" stop-color="#F6D488" stop-opacity="0"/></radialGradient>'
		. '<linearGradient id="nvhcSky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FFFFFF" stop-opacity=".10"/><stop offset="1" stop-color="#FFFFFF" stop-opacity=".02"/></linearGradient>'
		. '<linearGradient id="nvhcRidgeA" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#9FD8C2" stop-opacity=".38"/><stop offset="1" stop-color="#9FD8C2" stop-opacity=".08"/></linearGradient>'
		. '<linearGradient id="nvhcRidgeB" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#3FAE8E" stop-opacity=".70"/><stop offset="1" stop-color="#1C8A6E" stop-opacity=".35"/></linearGradient>'
		. '<linearGradient id="nvhcRidgeC" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0B6B57"/><stop offset="1" stop-color="#08513F"/></linearGradient>'
		. '<clipPath id="nvhcFrame"><rect x="8" y="8" width="504" height="424" rx="40"/></clipPath>'
		. '</defs>'
		. '<rect x="8" y="8" width="504" height="424" rx="40" fill="url(#nvhcSky)" stroke="#FFFFFF" stroke-opacity=".18"/>'
		. '<g clip-path="url(#nvhcFrame)">'
		// Care rings around the sun.
		. '<g fill="none" stroke="#FFFFFF" stroke-opacity=".10"><circle cx="352" cy="168" r="84"/><circle cx="352" cy="168" r="122"/><circle cx="352" cy="168" r="162"/><circle cx="352" cy="168" r="204"/></g>'
		. '<circle cx="352" cy="168" r="150" fill="url(#nvhcGlow)"/>'
		. '<circle cx="352" cy="168" r="58" fill="url(#nvhcSun)"/>'
		// Constellation: connected communities.
		. '<g stroke="#FFFFFF" stroke-opacity=".28" stroke-width="1.5" fill="none"><path d="M70 132 L132 92 L196 128 L168 186 L98 196 Z M196 128 L246 86"/></g>'
		. '<g fill="#FFFFFF" fill-opacity=".75"><circle cx="70" cy="132" r="3.5"/><circle cx="132" cy="92" r="3.5"/><circle cx="168" cy="186" r="3.5"/><circle cx="98" cy="196" r="3.5"/><circle cx="246" cy="86" r="3"/></g>'
		. '<circle cx="196" cy="128" r="5" fill="#F6D488"/>'
		// Layered high-desert ridges.
		. '<path d="M0 292 C70 248 128 262 188 236 C248 210 300 194 360 222 C420 250 470 236 520 214 V440 H0 Z" fill="url(#nvhcRidgeA)"/>'
		. '<path d="M0 336 C64 300 140 318 214 290 C288 262 356 258 428 296 C470 318 498 312 520 302 V440 H0 Z" fill="url(#nvhcRidgeB)"/>'
		. '<path d="M0 380 C96 350 178 372 262 350 C346 328 430 334 520 366 V440 H0 Z" fill="url(#nvhcRidgeC)"/>'
		// A winding path up the foreground ridge.
		. '<path d="M300 440 C292 418 318 404 306 388 C296 374 322 366 336 352" fill="none" stroke="#F6D488" stroke-opacity=".55" stroke-width="2.5" stroke-linecap="round" stroke-dasharray="2 9"/>'
		. '</g></svg></div>';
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
