<?php
/**
 * Language switcher (English / Español) and the Spanish disclosure banner.
 * Switching keeps the visitor on the same page (?lang=es|en; remembered by nvhc-core).
 * D-T2 (production translation tool) is still open: the demo's Spanish is an automated-quality
 * translation and says so on every page.
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

/** True when the page is shown in Spanish. */
function nvhc_is_es() {
	return function_exists( 'nvhc_core_is_es' ) && nvhc_core_is_es();
}

/** URL of the current page in a language. */
function nvhc_lang_url( $lang ) {
	return function_exists( 'nvhc_core_lang_url' ) ? nvhc_core_lang_url( $lang ) : home_url( '/' );
}

/**
 * Render the switcher.
 *
 * @param string $variant desktop|mobile|footer.
 */
function nvhc_language_switcher( $variant = 'desktop' ) {
	$is_es = nvhc_is_es();
	$label = esc_attr__( 'Language', 'nvhc' );
	$en    = '<a href="' . esc_url( nvhc_lang_url( 'en' ) ) . '" lang="en" hreflang="en">English</a>';
	$es    = '<a href="' . esc_url( nvhc_lang_url( 'es' ) ) . '" lang="es" hreflang="es">Español</a>';
	if ( 'mobile' === $variant ) {
		// Mobile shows only the other language, in that language.
		echo '<ul class="nvhc-lang nvhc-lang--mobile" aria-label="' . $label . '"><li>' . ( $is_es ? $en : $es ) . '</li></ul>'; // phpcs:ignore WordPress.Security.EscapeOutput
		return;
	}
	$class = 'desktop' === $variant ? 'nvhc-lang nvhc-lang--desktop' : 'nvhc-lang';
	echo '<ul class="' . esc_attr( $class ) . '" aria-label="' . $label . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo $is_es ? '<li>' . $en . '</li>' : '<li><span aria-current="true" lang="en">English</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<li class="nvhc-lang__sep" aria-hidden="true"><span>|</span></li>';
	echo $is_es ? '<li><span aria-current="true" lang="es">Español</span></li>' : '<li>' . $es . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</ul>';
}

/** Disclosure shown on every page in Spanish (RFP 16: disclose what is machine-translated or not translated). */
function nvhc_translation_notice() {
	if ( ! nvhc_is_es() ) {
		return;
	}
	$info = nvhc_page_url( 'espanol' );
	echo '<div class="nvhc-translation-notice" lang="es"><div class="nvhc-container nvhc-container--wide"><p>'
		. '<strong>Traducción automática (demostración).</strong> '
		. 'Los nombres de los centros, las direcciones y los nombres de los proveedores aparecen en inglés. '
		. ( $info ? '<a href="' . esc_url( $info ) . '">Qué está traducido</a> · ' : '' )
		. '<a href="' . esc_url( nvhc_lang_url( 'en' ) ) . '" lang="en" hreflang="en">View in English</a>'
		. '</p></div></div>';
}
add_action( 'astra_header_before', 'nvhc_translation_notice', 5 );

// Astra's own front-end strings (Astra ships no es_ES file here and is never modified).
add_filter(
	'gettext_astra',
	function ( $translation, $text ) {
		if ( ! nvhc_is_es() ) {
			return $translation;
		}
		$es = array(
			'Skip to content' => 'Ir al contenido',
			'Scroll to Top'   => 'Volver arriba',
			'Main Menu'       => 'Menú principal',
		);
		return $es[ $text ] ?? $translation;
	},
	10,
	2
);
