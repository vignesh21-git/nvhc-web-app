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
		'mychart_url' => array( 'label' => __( 'Patient Portal (MyChart) URL', 'nvhc-core' ), 'type' => 'url', 'help' => __( 'HTTPS only. While empty, Patient Portal links go to the demo placeholder page /patient-portal/ (D-N8).', 'nvhc-core' ) ),
		'careers_url' => array( 'label' => __( 'Careers URL', 'nvhc-core' ), 'type' => 'url', 'help' => __( 'HTTPS only. While empty, the Careers link goes to the demo placeholder page /careers/ (D-N16).', 'nvhc-core' ) ),
		'donate_url'  => array( 'label' => __( 'Online donation URL (Raiser\'s Edge)', 'nvhc-core' ), 'type' => 'url', 'help' => __( 'HTTPS only. Donate buttons always go to the internal Donate page; this link is shown there when set (D-N14).', 'nvhc-core' ) ),
	);
}

/** Read a setting (escaped on output by callers). */
function nvhc_core_setting( $key ) {
	$opts = get_option( 'nvhc_core_settings', array() );
	return isset( $opts[ $key ] ) ? (string) $opts[ $key ] : '';
}

/** Demo placeholder pages shown while an external URL is not configured (setting key => page path). */
function nvhc_core_placeholder_pages() {
	return array(
		'mychart_url' => 'patient-portal',
		'careers_url' => 'careers',
	);
}

/**
 * Target for an outbound link setting: the configured URL (external), else the published
 * demo placeholder page explaining what will go there (internal), else nothing.
 *
 * @return array{url: string, external: bool}|null
 */
function nvhc_core_link( $key ) {
	$url = nvhc_core_setting( $key );
	if ( $url ) {
		return array( 'url' => $url, 'external' => true );
	}
	$pages = nvhc_core_placeholder_pages();
	$page  = isset( $pages[ $key ] ) ? get_page_by_path( $pages[ $key ] ) : null;
	if ( $page && 'publish' === $page->post_status ) {
		return array( 'url' => get_permalink( $page ), 'external' => false );
	}
	return null;
}

// Once the real URL is configured, a placeholder page forwards to it (menus and bookmarks keep working).
add_action(
	'template_redirect',
	function () {
		foreach ( nvhc_core_placeholder_pages() as $key => $path ) {
			$url = nvhc_core_setting( $key );
			if ( $url && is_page( $path ) ) {
				wp_redirect( $url, 302, 'NVHC' ); // phpcs:ignore WordPress.Security.SafeRedirect -- admin-configured https URL.
				exit;
			}
		}
	}
);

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
