<?php
/**
 * Styles and scripts. Self-hosted OFL webfonts (S-3 verified; assets/fonts/README.md); no third-party scripts or CDNs.
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

/** Preload the two above-the-fold webfonts (self-hosted, OFL; see assets/fonts/README.md). */
add_action(
	'wp_head',
	function () {
		$fonts = array( 'newsreader-latin-wght-opsz.woff2', 'public-sans-regular.woff2' );
		if ( is_front_page() ) {
			$fonts[] = 'newsreader-latin-italic-wght-opsz.woff2'; // Hero headline emphasis only.
		}
		foreach ( $fonts as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( NVHC_THEME_URI . '/assets/fonts/' . $font ) );
		}
	},
	2
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$ver = NVHC_THEME_VERSION . '-' . filemtime( NVHC_THEME_DIR . '/assets/css/components.css' );
		wp_enqueue_style( 'nvhc-tokens', NVHC_THEME_URI . '/assets/css/tokens.css', array( 'astra-theme-css' ), $ver );
		wp_enqueue_style( 'nvhc-base', NVHC_THEME_URI . '/assets/css/base.css', array( 'nvhc-tokens' ), $ver );
		wp_enqueue_style( 'nvhc-components', NVHC_THEME_URI . '/assets/css/components.css', array( 'nvhc-base' ), $ver );
		wp_enqueue_style( 'nvhc-v3', NVHC_THEME_URI . '/assets/css/v3.css', array( 'nvhc-components' ), NVHC_THEME_VERSION . '-' . filemtime( NVHC_THEME_DIR . '/assets/css/v3.css' ) );
		if ( is_post_type_archive( 'nvhc_location' ) ) {
			wp_enqueue_script( 'nvhc-map', NVHC_THEME_URI . '/assets/js/map.js', array(), NVHC_THEME_VERSION . '-' . filemtime( NVHC_THEME_DIR . '/assets/js/map.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
		wp_enqueue_script( 'nvhc-motion', NVHC_THEME_URI . '/assets/js/motion.js', array(), NVHC_THEME_VERSION . '-' . filemtime( NVHC_THEME_DIR . '/assets/js/motion.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_enqueue_script( 'nvhc-navigation', NVHC_THEME_URI . '/assets/js/navigation.js', array(), $ver, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_localize_script(
			'nvhc-navigation',
			'nvhcNav',
			array(
				'open'  => __( 'Menu', 'nvhc' ),
				'close' => __( 'Close', 'nvhc' ),
			)
		);
	},
	20
);
