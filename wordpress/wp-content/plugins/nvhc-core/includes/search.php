<?php
/**
 * Site search across pages, posts, providers, locations and services, plus a synonym map
 * that promotes "top tasks". Misspelling tolerance is production scope (D-T5).
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() && $q->is_main_query() && $q->is_search() ) {
			$q->set( 'post_type', array( 'page', 'post', 'nvhc_provider', 'nvhc_location', 'nvhc_service' ) );
			$q->set( 'posts_per_page', 20 );
			$s = (string) $q->get( 's' );
			if ( mb_strlen( $s ) > 80 ) {
				$q->set( 's', mb_substr( $s, 0, 80 ) );
			}
		}
	}
);

/** Built-in synonyms (lowercase term => service slug) in addition to each service's own list. */
function nvhc_core_synonyms() {
	return array(
		'dentist' => 'dental', 'teeth' => 'dental', 'tooth' => 'dental', 'dental care' => 'dental',
		'doctor' => 'family-medicine', 'checkup' => 'family-medicine', 'check-up' => 'family-medicine', 'primary care' => 'family-medicine',
		'counseling' => 'behavioral-health', 'counselling' => 'behavioral-health', 'mental health' => 'behavioral-health', 'therapy' => 'behavioral-health', 'therapist' => 'behavioral-health',
		'prescription' => 'pharmacy', 'medication' => 'pharmacy', 'medicine' => 'pharmacy', 'refill' => 'pharmacy',
		// Spanish (accent-free: queries are matched without accents).
		'dentista' => 'dental', 'dientes' => 'dental', 'diente' => 'dental', 'muela' => 'dental', 'odontolog' => 'dental',
		'medico' => 'family-medicine', 'doctora' => 'family-medicine', 'chequeo' => 'family-medicine', 'medicina familiar' => 'family-medicine', 'atencion primaria' => 'family-medicine', 'pediatr' => 'family-medicine',
		'salud mental' => 'behavioral-health', 'consejeria' => 'behavioral-health', 'terapia' => 'behavioral-health', 'psicolog' => 'behavioral-health', 'ansiedad' => 'behavioral-health',
		'farmacia' => 'pharmacy', 'receta' => 'pharmacy', 'medicamento' => 'pharmacy', 'medicina' => 'pharmacy', 'resurtir' => 'pharmacy',
	);
}

/** Services promoted for a search query. */
function nvhc_core_promoted_services( $s ) {
	$s = remove_accents( mb_strtolower( trim( (string) $s ) ) ); // "Médico" matches "medico".
	if ( '' === $s ) {
		return array();
	}
	$found = array();
	foreach ( nvhc_core_synonyms() as $term => $slug ) {
		if ( false !== strpos( $s, $term ) ) {
			$found[ $slug ] = true;
		}
	}
	foreach ( get_posts( array( 'post_type' => 'nvhc_service', 'post_status' => 'publish', 'posts_per_page' => -1 ) ) as $svc ) {
		$words = array_filter( array_map( 'trim', explode( ',', strtolower( nvhc_core_get( $svc->ID, '_nvhc_synonyms' ) . ',' . $svc->post_title ) ) ) );
		foreach ( $words as $w ) {
			if ( false !== strpos( $s, $w ) || false !== strpos( $w, $s ) ) {
				$found[ $svc->post_name ] = true;
			}
		}
	}
	$out = array();
	foreach ( array_keys( $found ) as $slug ) {
		$p = get_page_by_path( $slug, OBJECT, 'nvhc_service' );
		if ( $p && 'publish' === $p->post_status ) {
			$out[] = $p;
		}
	}
	return $out;
}
