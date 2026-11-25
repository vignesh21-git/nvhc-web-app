<?php
/**
 * Styles and scripts. No web fonts (system stack until safeguard S-3), no third-party scripts.
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	function () {
		$ver = NVHC_THEME_VERSION . '-' . filemtime( NVHC_THEME_DIR . '/assets/css/components.css' );
		wp_enqueue_style( 'nvhc-tokens', NVHC_THEME_URI . '/assets/css/tokens.css', array( 'astra-theme-css' ), $ver );
		wp_enqueue_style( 'nvhc-base', NVHC_THEME_URI . '/assets/css/base.css', array( 'nvhc-tokens' ), $ver );
		wp_enqueue_style( 'nvhc-components', NVHC_THEME_URI . '/assets/css/components.css', array( 'nvhc-base' ), $ver );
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
