<?php
/**
 * Site settings via the WordPress Settings API (R-14): main phone, MyChart, Careers, Donate URLs.
 * Empty values hide the related links. No invented URLs.
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

/** Settings definitions. */
function nvhc_core_setting_fields() {
	return array(
		'main_phone'  => array( 'label' => __( 'Main appointments phone', 'nvhc-core' ), 'type' => 'phone', 'help' => __( 'Shown in the header, footer and appointment page. Use a verified public number.', 'nvhc-core' ) ),
		'mychart_url' => array( 'label' => __( 'Patient Portal (MyChart) URL', 'nvhc-core' ), 'type' => 'url', 'help' => __( 'HTTPS only. Leave empty to hide all Patient Portal links (D-N8).', 'nvhc-core' ) ),
		'careers_url' => array( 'label' => __( 'Careers URL', 'nvhc-core' ), 'type' => 'url', 'help' => __( 'HTTPS only. Leave empty to hide the Careers link (D-N16).', 'nvhc-core' ) ),
		'donate_url'  => array( 'label' => __( 'Online donation URL (Raiser\'s Edge)', 'nvhc-core' ), 'type' => 'url', 'help' => __( 'HTTPS only. Donate buttons always go to the internal Donate page; this link is shown there when set (D-N14).', 'nvhc-core' ) ),
	);
}

/** Read a setting (escaped on output by callers). */
function nvhc_core_setting( $key ) {
	$opts = get_option( 'nvhc_core_settings', array() );
	return isset( $opts[ $key ] ) ? (string) $opts[ $key ] : '';
}

/** Sanitize the whole settings array; reject non-HTTPS URLs with an admin error. */
function nvhc_core_sanitize_settings( $input ) {
	$out = array();
	foreach ( nvhc_core_setting_fields() as $key => $def ) {
		$raw = isset( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '';
		if ( '' === $raw ) {
			$out[ $key ] = '';
			continue;
		}
		if ( 'url' === $def['type'] ) {
			$url = esc_url_raw( $raw, array( 'https' ) );
			if ( ! $url || ! wp_http_validate_url( $url ) ) {
				add_settings_error( 'nvhc_core_settings', $key, sprintf( /* translators: %s field label */ __( '%s must be a valid https:// address. The previous value was kept.', 'nvhc-core' ), $def['label'] ) );
				$out[ $key ] = nvhc_core_setting( $key );
				continue;
			}
			$out[ $key ] = $url;
		} else {
			$clean = nvhc_core_sanitize( 'phone', $raw );
			if ( '' === $clean ) {
				add_settings_error( 'nvhc_core_settings', $key, sprintf( __( '%s may only contain digits, spaces and . ( ) + -', 'nvhc-core' ), $def['label'] ) );
				$out[ $key ] = nvhc_core_setting( $key );
				continue;
			}
			$out[ $key ] = $clean;
		}
	}
	return $out;
}

add_action(
	'admin_init',
	function () {
		register_setting( 'nvhc_core', 'nvhc_core_settings', array( 'type' => 'array', 'sanitize_callback' => 'nvhc_core_sanitize_settings', 'default' => array() ) );
		add_settings_section( 'nvhc_core_links', __( 'Contact and external links', 'nvhc-core' ), '__return_false', 'nvhc-core' );
		foreach ( nvhc_core_setting_fields() as $key => $def ) {
			add_settings_field(
				$key,
				$def['label'],
				function () use ( $key, $def ) {
					printf(
						'<input type="%1$s" class="regular-text" id="nvhc-%2$s" name="nvhc_core_settings[%2$s]" value="%3$s" aria-describedby="nvhc-%2$s-help"><p class="description" id="nvhc-%2$s-help">%4$s</p>',
						'url' === $def['type'] ? 'url' : 'text',
						esc_attr( $key ),
						esc_attr( nvhc_core_setting( $key ) ),
						esc_html( $def['help'] )
					);
				},
				'nvhc-core',
				'nvhc_core_links',
				array( 'label_for' => 'nvhc-' . $key )
			);
		}
	}
);

add_action(
	'admin_menu',
	function () {
		add_options_page(
			__( 'NVHC settings', 'nvhc-core' ),
			__( 'NVHC settings', 'nvhc-core' ),
			'manage_options',
			'nvhc-core',
			function () {
				if ( ! current_user_can( 'manage_options' ) ) {
					return;
				}
				echo '<div class="wrap"><h1>' . esc_html__( 'NVHC settings', 'nvhc-core' ) . '</h1><form method="post" action="options.php">';
				settings_fields( 'nvhc_core' );
				do_settings_sections( 'nvhc-core' );
				submit_button();
				echo '</form></div>';
			}
		);
	}
);
