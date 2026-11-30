<?php
/**
 * English / Spanish for the demo (RFP 16; tool choice D-T2 still open).
 *
 * - Language: ?lang=es|en sets a cookie; the cookie keeps it for later pages. Front end only.
 * - Interface strings: the WordPress locale switches to es_ES, so the nvhc and nvhc-core
 *   translation files load (languages/*es_ES*).
 * - Content: Spanish versions live beside the English record and fall back to English when
 *   empty: post meta _nvhc_es_title / _nvhc_es_excerpt / _nvhc_es_content, field meta
 *   <key>_es (read through nvhc_core_get), term meta _nvhc_es_name, menu item meta
 *   _nvhc_es_title, and _nvhc_es_elementor_data for Elementor layouts (same element IDs, so
 *   the generated CSS is shared).
 * Proper names (locations, providers, addresses) stay in English; the theme discloses this.
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

const NVHC_LANG_COOKIE = 'nvhc_lang';

/** Current front-end language: 'es' or 'en'. */
function nvhc_core_lang() {
	static $lang = null;
	if ( null !== $lang ) {
		return $lang;
	}
	if ( ( is_admin() && ! wp_doing_ajax() ) || ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return 'en'; // Not cached: is_admin()/REST may not be known yet on the first call.
	}
	$asked = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- display preference only.
	if ( in_array( $asked, array( 'en', 'es' ), true ) ) {
		$lang = $asked;
		if ( ! headers_sent() ) {
			setcookie( NVHC_LANG_COOKIE, $lang, array( 'expires' => time() + YEAR_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
		}
		return $lang;
	}
	$lang = ( isset( $_COOKIE[ NVHC_LANG_COOKIE ] ) && 'es' === $_COOKIE[ NVHC_LANG_COOKIE ] ) ? 'es' : 'en';
	return $lang;
}

/** True when the front end is being shown in Spanish. */
function nvhc_core_is_es() {
	return 'es' === nvhc_core_lang();
}

/** The current page's URL in the other (or given) language. Relative, so it follows the request host. */
function nvhc_core_lang_url( $lang ) {
	if ( is_404() ) {
		return add_query_arg( 'lang', $lang, home_url( '/' ) ); // A missing page is missing in both languages.
	}
	return add_query_arg( 'lang', $lang, remove_query_arg( array( 'lang' ) ) );
}

// Interface strings: switch the locale (loads es_ES .mo / .l10n.php for both text domains).
add_filter( 'locale', fn( $locale ) => nvhc_core_is_es() ? 'es_ES' : $locale );

// Spanish pages render live: Elementor's element cache would otherwise serve the English output.
add_filter( 'pre_option_elementor_element_cache_ttl', fn( $value ) => nvhc_core_is_es() ? 'disable' : $value );

/** Spanish post field (title/excerpt/content) or ''. */
function nvhc_core_es_field( $post_id, $field ) {
	return $post_id ? (string) get_post_meta( $post_id, '_nvhc_es_' . $field, true ) : '';
}

add_filter(
	'the_title',
	function ( $title, $post_id = 0 ) {
		if ( ! nvhc_core_is_es() || is_admin() ) {
			return $title;
		}
		$es = nvhc_core_es_field( $post_id, 'title' );
		return '' !== $es ? $es : $title; // Saved with sanitize_text_field; templates escape on output.
	},
	10,
	2
);
add_filter(
	'single_post_title',
	function ( $title, $post ) {
		$es = nvhc_core_is_es() && $post ? nvhc_core_es_field( $post->ID, 'title' ) : '';
		return '' !== $es ? $es : $title;
	},
	10,
	2
);
add_filter(
	'get_the_excerpt',
	function ( $excerpt, $post = null ) {
		$es = nvhc_core_is_es() && $post ? nvhc_core_es_field( $post->ID, 'excerpt' ) : '';
		return '' !== $es ? $es : $excerpt;
	},
	10,
	2
);
add_filter(
	'has_excerpt',
	function ( $has, $post ) {
		$post = get_post( $post );
		return $has || ( nvhc_core_is_es() && $post && '' !== nvhc_core_es_field( $post->ID, 'excerpt' ) );
	},
	10,
	2
);
add_filter(
	'the_content',
	function ( $content ) {
		$es = nvhc_core_is_es() && in_the_loop() ? nvhc_core_es_field( get_the_ID(), 'content' ) : '';
		return '' !== $es ? $es : $content;
	},
	0
);
// Elementor layouts: serve the Spanish copy of _elementor_data.
add_filter(
	'get_post_metadata',
	function ( $value, $object_id, $meta_key ) {
		if ( '_elementor_data' !== $meta_key || ! nvhc_core_is_es() ) {
			return $value;
		}
		$es = get_post_meta( $object_id, '_nvhc_es_elementor_data', true );
		return $es ? array( $es ) : $value;
	},
	10,
	3
);

/** English term name => Spanish name, from term meta _nvhc_es_name (one query per request). */
function nvhc_core_es_term_names() {
	static $map = null;
	if ( null === $map ) {
		global $wpdb;
		$rows = $wpdb->get_results( "SELECT t.term_id, t.name, m.meta_value FROM {$wpdb->terms} t JOIN {$wpdb->termmeta} m ON m.term_id = t.term_id AND m.meta_key = '_nvhc_es_name' WHERE m.meta_value <> ''" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$map  = array( 'id' => array(), 'name' => array() );
		foreach ( $rows as $r ) {
			$map['id'][ (int) $r->term_id ] = $r->meta_value;
			$map['name'][ $r->name ]        = $r->meta_value;
		}
	}
	return $map;
}

/** Translate a term object, a term name string, or an array of either. */
function nvhc_core_es_terms( $terms ) {
	if ( ! nvhc_core_is_es() || is_admin() || is_wp_error( $terms ) ) {
		return $terms;
	}
	$map = nvhc_core_es_term_names();
	$one = function ( $t ) use ( $map ) {
		if ( $t instanceof WP_Term ) {
			if ( isset( $map['id'][ $t->term_id ] ) ) {
				$t       = clone $t;
				$t->name = $map['id'][ $t->term_id ];
			}
			return $t;
		}
		return is_string( $t ) && isset( $map['name'][ $t ] ) ? $map['name'][ $t ] : $t;
	};
	return is_array( $terms ) ? array_map( $one, $terms ) : $one( $terms );
}
add_filter( 'get_term', 'nvhc_core_es_terms' );
add_filter( 'get_terms', 'nvhc_core_es_terms' );
add_filter( 'get_object_terms', 'nvhc_core_es_terms' );

// Menu item labels.
add_filter(
	'wp_get_nav_menu_items',
	function ( $items ) {
		if ( ! nvhc_core_is_es() || is_admin() ) {
			return $items;
		}
		foreach ( $items as $item ) {
			$es = get_post_meta( $item->ID, '_nvhc_es_title', true );
			if ( '' !== $es ) {
				$item->title = $es;
			}
		}
		return $items;
	}
);

/* ---------- Editor: "Español" box so staff can edit the Spanish version ---------- */

add_action(
	'add_meta_boxes',
	function () {
		add_meta_box( 'nvhc-es', __( 'Español (Spanish version)', 'nvhc-core' ), 'nvhc_core_es_metabox', array( 'page', 'nvhc_service', 'nvhc_provider', 'nvhc_location' ), 'normal', 'low' );
	}
);

function nvhc_core_es_metabox( $post ) {
	wp_nonce_field( 'nvhc_es_save', '_nvhc_es_nonce' );
	echo '<p class="description">' . esc_html__( 'Shown when visitors choose Español. Leave a field empty to show the English version. Automated translations should be reviewed by a Spanish speaker before launch.', 'nvhc-core' ) . '</p>';
	$fields = array(
		'title'   => __( 'Title (Spanish)', 'nvhc-core' ),
		'excerpt' => __( 'Summary (Spanish)', 'nvhc-core' ),
		'content' => __( 'Content (Spanish, HTML allowed)', 'nvhc-core' ),
	);
	foreach ( $fields as $f => $label ) {
		$v = nvhc_core_es_field( $post->ID, $f );
		printf( '<p><label for="nvhc-es-%1$s"><strong>%2$s</strong></label><br>', esc_attr( $f ), esc_html( $label ) );
		if ( 'title' === $f ) {
			printf( '<input type="text" class="widefat" id="nvhc-es-%1$s" name="nvhc_es[%1$s]" value="%2$s" lang="es"></p>', esc_attr( $f ), esc_attr( $v ) );
		} else {
			printf( '<textarea class="widefat" rows="%3$d" id="nvhc-es-%1$s" name="nvhc_es[%1$s]" lang="es">%2$s</textarea></p>', esc_attr( $f ), esc_textarea( $v ), 'content' === $f ? 8 : 3 );
		}
	}
	if ( get_post_meta( $post->ID, '_nvhc_es_elementor_data', true ) ) {
		echo '<p class="description">' . esc_html__( 'This page is built with Elementor: its Spanish layout text is stored separately and was created by the demo seed script.', 'nvhc-core' ) . '</p>';
	}
}

add_action(
	'save_post',
	function ( $post_id ) {
		if ( ! isset( $_POST['_nvhc_es_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_nvhc_es_nonce'] ), 'nvhc_es_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = isset( $_POST['nvhc_es'] ) && is_array( $_POST['nvhc_es'] ) ? wp_unslash( $_POST['nvhc_es'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised per field below.
		$clean = array(
			'title'   => sanitize_text_field( $in['title'] ?? '' ),
			'excerpt' => sanitize_textarea_field( $in['excerpt'] ?? '' ),
			'content' => wp_kses_post( $in['content'] ?? '' ),
		);
		foreach ( $clean as $f => $v ) {
			'' === $v ? delete_post_meta( $post_id, '_nvhc_es_' . $f ) : update_post_meta( $post_id, '_nvhc_es_' . $f, wp_slash( $v ) );
		}
	}
);
