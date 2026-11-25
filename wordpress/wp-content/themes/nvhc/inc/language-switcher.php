<?php
/**
 * Language entry point. D-T2 (translation tool) is UNRESOLVED: no translation is installed.
 * "Español" leads to an honest Spanish information page (/espanol/) that says full translation
 * is not yet available. Do not present the site as translated.
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

/**
 * Render the switcher.
 *
 * @param string $variant desktop|mobile|footer.
 */
function nvhc_language_switcher( $variant = 'desktop' ) {
	$es_url = nvhc_page_url( 'espanol' );
	if ( ! $es_url ) {
		return;
	}
	$is_es = is_page( 'espanol' );
	$label = esc_attr__( 'Language', 'nvhc' );
	if ( 'mobile' === $variant ) {
		// Mobile shows only the other language, in that language.
		echo '<ul class="nvhc-lang nvhc-lang--mobile" aria-label="' . $label . '"><li>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $is_es ) {
			echo '<a href="' . esc_url( home_url( '/' ) ) . '" lang="en" hreflang="en">English</a>';
		} else {
			echo '<a href="' . esc_url( $es_url ) . '" lang="es" hreflang="es">Español</a>';
		}
		echo '</li></ul>';
		return;
	}
	$class = 'desktop' === $variant ? 'nvhc-lang nvhc-lang--desktop' : 'nvhc-lang';
	echo '<ul class="' . esc_attr( $class ) . '" aria-label="' . $label . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo $is_es
		? '<li><a href="' . esc_url( home_url( '/' ) ) . '" lang="en" hreflang="en">English</a></li>'
		: '<li><span aria-current="true" lang="en">English</span></li>';
	echo '<li class="nvhc-lang__sep" aria-hidden="true"><span>|</span></li>';
	echo $is_es
		? '<li><span aria-current="true" lang="es">Español</span></li>'
		: '<li><a href="' . esc_url( $es_url ) . '" lang="es" hreflang="es">Español</a></li>';
	echo '</ul>';
}
