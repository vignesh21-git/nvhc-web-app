<?php
/**
 * Shortcodes used inside Elementor (classic Shortcode widget) on editorial pages.
 * Markup uses theme classes; all output escaped.
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

/** Helper: permalink of a page path or ''. */
function nvhc_core_page_url( $path ) {
	$p = get_page_by_path( $path );
	return $p ? get_permalink( $p ) : '';
}

/** [nvhc_task_tiles] Hero task tiles. Patient Portal tile only when a verified MyChart URL is configured. */
add_shortcode(
	'nvhc_task_tiles',
	function () {
		$tiles = array(
			array( __( 'Find a Location', 'nvhc-core' ), __( 'Search by city or ZIP code', 'nvhc-core' ), get_post_type_archive_link( 'nvhc_location' ), '' ),
			array( __( 'Find a Provider', 'nvhc-core' ), __( 'Filter by specialty and language', 'nvhc-core' ), get_post_type_archive_link( 'nvhc_provider' ), '' ),
			array( __( 'Request an Appointment', 'nvhc-core' ), __( 'Call your health center', 'nvhc-core' ), nvhc_core_page_url( 'request-an-appointment' ), 'primary' ),
		);
		$mychart = nvhc_core_setting( 'mychart_url' );
		if ( $mychart ) {
			$tiles[] = array( __( 'Patient Portal', 'nvhc-core' ), __( 'MyChart for existing patients', 'nvhc-core' ), $mychart, 'external' );
		} else {
			$tiles[] = array( __( 'Our Services', 'nvhc-core' ), __( 'Family medicine, dental, behavioral health, pharmacy', 'nvhc-core' ), get_post_type_archive_link( 'nvhc_service' ), '' );
		}
		$out = '<ul class="nvhc-tiles">';
		foreach ( $tiles as $t ) {
			if ( ! $t[2] ) { continue; }
			$ext  = 'external' === $t[3];
			$out .= sprintf(
				'<li><a class="nvhc-tile%s" href="%s"%s><span class="nvhc-tile__label">%s</span><span class="nvhc-tile__hint">%s</span>%s</a></li>',
				'primary' === $t[3] ? ' nvhc-tile--primary' : '',
				esc_url( $t[2] ),
				$ext ? ' target="_blank" rel="noopener"' : '',
				esc_html( $t[0] ),
				esc_html( $t[1] ),
				$ext ? '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new window)', 'nvhc-core' ) . '</span>' : ''
			);
		}
		$links = array(
			array( __( 'Insurance & Payment', 'nvhc-core' ), nvhc_core_page_url( 'insurance-payment' ) ),
			array( __( 'Sliding-Fee Discount', 'nvhc-core' ), nvhc_core_page_url( 'insurance-payment/sliding-fee-discount' ) ),
			array( __( 'Pharmacy', 'nvhc-core' ), ( $p = get_page_by_path( 'pharmacy', OBJECT, 'nvhc_service' ) ) ? get_permalink( $p ) : '' ),
		);
		$out .= '</ul><ul class="nvhc-hero-links">';
		foreach ( $links as $l ) {
			if ( $l[1] ) { $out .= '<li><a href="' . esc_url( $l[1] ) . '">' . esc_html( $l[0] ) . '</a></li>'; }
		}
		return $out . '</ul>';
	}
);

/** [nvhc_quick_find] Two compact finder forms (GET, no JS). */
add_shortcode(
	'nvhc_quick_find',
	function () {
		ob_start();
		$types = nvhc_core_filter_options( 'nvhc_location_type' );
		$specs = nvhc_core_filter_options( 'nvhc_service' );
		$langs = nvhc_core_filter_options( 'nvhc_language' );
		?>
		<div class="nvhc-quickfind">
			<div class="nvhc-card">
				<h3><?php esc_html_e( 'Find a location', 'nvhc-core' ); ?></h3>
				<form method="get" action="<?php echo esc_url( get_post_type_archive_link( 'nvhc_location' ) ); ?>">
					<div class="nvhc-field"><label for="qf-where"><?php esc_html_e( 'City or ZIP code', 'nvhc-core' ); ?></label><input class="nvhc-input" id="qf-where" name="where" type="text" maxlength="60" autocomplete="postal-code"></div>
					<div class="nvhc-field"><label for="qf-type"><?php esc_html_e( 'Location type', 'nvhc-core' ); ?></label><select class="nvhc-select" id="qf-type" name="type[]"><option value=""><?php esc_html_e( 'All types', 'nvhc-core' ); ?></option>
					<?php foreach ( $types as $t ) { echo '<option value="' . esc_attr( $t->slug ) . '">' . esc_html( $t->name ) . '</option>'; } ?></select></div>
					<button class="nvhc-btn nvhc-btn--primary" type="submit"><?php esc_html_e( 'Find locations', 'nvhc-core' ); ?></button>
				</form>
				<p><a href="<?php echo esc_url( get_post_type_archive_link( 'nvhc_location' ) ); ?>"><?php esc_html_e( 'See all locations', 'nvhc-core' ); ?></a></p>
			</div>
			<div class="nvhc-card">
				<h3><?php esc_html_e( 'Find a provider', 'nvhc-core' ); ?></h3>
				<form method="get" action="<?php echo esc_url( get_post_type_archive_link( 'nvhc_provider' ) ); ?>">
					<div class="nvhc-field"><label for="qf-service"><?php esc_html_e( 'Service', 'nvhc-core' ); ?></label><select class="nvhc-select" id="qf-service" name="service"><option value=""><?php esc_html_e( 'Any service', 'nvhc-core' ); ?></option>
					<?php foreach ( $specs as $s ) { echo '<option value="' . esc_attr( $s->post_name ) . '">' . esc_html( get_the_title( $s ) ) . '</option>'; } ?></select></div>
					<div class="nvhc-field"><label for="qf-lang"><?php esc_html_e( 'Language spoken', 'nvhc-core' ); ?></label><select class="nvhc-select" id="qf-lang" name="language[]"><option value=""><?php esc_html_e( 'Any language', 'nvhc-core' ); ?></option>
					<?php foreach ( $langs as $l ) { echo '<option value="' . esc_attr( $l->slug ) . '">' . esc_html( $l->name ) . '</option>'; } ?></select></div>
					<button class="nvhc-btn nvhc-btn--primary" type="submit"><?php esc_html_e( 'Find providers', 'nvhc-core' ); ?></button>
				</form>
				<p><a href="<?php echo esc_url( get_post_type_archive_link( 'nvhc_provider' ) ); ?>"><?php esc_html_e( 'See all providers', 'nvhc-core' ); ?></a></p>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
);

/** [nvhc_services] Service cards. */
add_shortcode(
	'nvhc_services',
	function () {
		$out = '<ul class="nvhc-grid nvhc-grid--4">';
		foreach ( nvhc_core_filter_options( 'nvhc_service' ) as $s ) {
			$icon = function_exists( 'nvhc_service_icon' ) ? nvhc_service_icon( $s->post_name ) : ''; // Theme presentation helper (decorative SVG).
			$out .= '<li><div class="nvhc-card nvhc-card--service nvhc-svc--' . esc_attr( $s->post_name ) . '">' . ( $icon ? '<span class="nvhc-svc-icon">' . $icon . '</span>' : '' ) . '<h3><a href="' . esc_url( get_permalink( $s ) ) . '">' . esc_html( get_the_title( $s ) ) . '</a></h3><p>' . esc_html( get_the_excerpt( $s ) ) . '</p>'
				. '<p class="nvhc-card__actions"><a href="' . esc_url( add_query_arg( 'service', $s->post_name, get_post_type_archive_link( 'nvhc_location' ) ) ) . '">' . esc_html( sprintf( __( 'Find locations offering %s', 'nvhc-core' ), get_the_title( $s ) ) ) . '</a></p></div></li>';
		}
		return $out . '</ul><p><a href="' . esc_url( get_post_type_archive_link( 'nvhc_service' ) ) . '">' . esc_html__( 'All services', 'nvhc-core' ) . '</a></p>';
	}
);

/** [nvhc_appointment_options] Phone + MyChart only (no form; R-5). */
add_shortcode(
	'nvhc_appointment_options',
	function () {
		$phone   = nvhc_core_setting( 'main_phone' );
		$mychart = nvhc_core_setting( 'mychart_url' );
		// The Patient Portal option is rendered ONLY when an official MyChart URL is configured (D-N8);
		// no placeholder wording is shown while it is unconfirmed.
		$out     = '<ul class="nvhc-options' . ( $mychart ? '' : ' nvhc-options--single' ) . '">';
		$out    .= '<li class="nvhc-option"><h3>' . esc_html__( 'Call to make an appointment', 'nvhc-core' ) . '</h3>';
		if ( $phone ) {
			$out .= '<p class="nvhc-phone-big"><a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a></p>';
		}
		$out .= '<p><a href="' . esc_url( get_post_type_archive_link( 'nvhc_location' ) ) . '">' . esc_html__( 'Find your health center', 'nvhc-core' ) . '</a></p></li>';
		if ( $mychart ) {
			$out .= '<li class="nvhc-option"><h3>' . esc_html__( 'Existing patients', 'nvhc-core' ) . '</h3>';
			$out .= '<p><a class="nvhc-btn nvhc-btn--secondary" href="' . esc_url( $mychart ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open the Patient Portal (MyChart)', 'nvhc-core' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new window)', 'nvhc-core' ) . '</span></a></p></li>';
		}
		$out .= '</ul><p class="nvhc-help">' . esc_html__( 'Please do not send medical information through this website.', 'nvhc-core' ) . '</p>';
		return $out;
	}
);

/** [nvhc_main_phone] Main phone as a link. */
add_shortcode(
	'nvhc_main_phone',
	function () {
		$phone = nvhc_core_setting( 'main_phone' );
		return $phone ? '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>' : '';
	}
);

/** [nvhc_latest_news count="3"] Outputs nothing when there are no posts. */
add_shortcode(
	'nvhc_latest_news',
	function ( $atts ) {
		$atts  = shortcode_atts( array( 'count' => 3 ), $atts );
		$posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => min( 6, absint( $atts['count'] ) ) ) );
		if ( ! $posts ) {
			return '';
		}
		$out = '<h2>' . esc_html__( 'News', 'nvhc-core' ) . '</h2><ul class="nvhc-grid nvhc-grid--3">';
		foreach ( $posts as $p ) {
			$out .= '<li><article class="nvhc-card"><p class="nvhc-card__meta">' . esc_html( get_the_date( '', $p ) ) . '</p><h3><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3><p>' . esc_html( get_the_excerpt( $p ) ) . '</p></article></li>';
		}
		return $out . '</ul>';
	}
);

/** [nvhc_donate_link] Configured external donation link (Raiser's Edge) or a pending note. */
add_shortcode(
	'nvhc_donate_link',
	function () {
		$url = nvhc_core_setting( 'donate_url' );
		if ( $url ) {
			return '<p><a class="nvhc-btn nvhc-btn--donate-solid" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Give online', 'nvhc-core' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new window)', 'nvhc-core' ) . '</span></a></p>';
		}
		return '<div class="nvhc-notice"><strong>' . esc_html__( 'Demonstration note:', 'nvhc-core' ) . '</strong> ' . esc_html__( 'the online donation form (Raiser\'s Edge) will be connected once NVHC confirms the link or embed approach.', 'nvhc-core' ) . '</div>';
	}
);
