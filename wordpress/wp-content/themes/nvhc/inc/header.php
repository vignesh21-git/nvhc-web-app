<?php
/**
 * Site header (desktop + mobile). Hooked into Astra's astra_header.
 * Temporary text wordmark until official logo assets are supplied (safeguard S-2).
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

/** Text wordmark (not the NVHC logo artwork). */
function nvhc_wordmark() {
	printf(
		'<a class="nvhc-wordmark" href="%1$s"><span class="screen-reader-text">%2$s</span><span class="nvhc-wordmark__top" aria-hidden="true">%3$s</span><span class="nvhc-wordmark__bottom" aria-hidden="true">%4$s</span></a>',
		esc_url( home_url( '/' ) ),
		esc_html__( 'Nevada Health Centers — home', 'nvhc' ),
		esc_html__( 'Nevada Health Centers', 'nvhc' ),
		esc_html__( 'Community health · since 1977', 'nvhc' )
	);
}

/** Header search form. */
function nvhc_search_form( $id = 'nvhc-search' ) {
	?>
	<form role="search" method="get" class="nvhc-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Search this site', 'nvhc' ); ?></label>
		<input type="search" id="<?php echo esc_attr( $id ); ?>" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search', 'nvhc' ); ?>" maxlength="80">
		<button type="submit" class="nvhc-icon-btn"><?php esc_html_e( 'Search', 'nvhc' ); ?></button>
	</form>
	<?php
}

/** Link to an outbound setting (configured URL in a new window, or the demo placeholder page), or ''. */
function nvhc_setting_link( $key, $label, $sr_external ) {
	$link = function_exists( 'nvhc_core_link' ) ? nvhc_core_link( $key ) : null;
	if ( ! $link ) {
		return '';
	}
	if ( ! $link['external'] ) {
		return '<a href="' . esc_url( $link['url'] ) . '">' . esc_html( $label ) . '</a>';
	}
	return '<a href="' . esc_url( $link['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '<span class="screen-reader-text"> ' . esc_html( $sr_external ) . '</span><span aria-hidden="true"> ↗</span></a>';
}

/** Utility row items. External links use the configured URL, else a demo placeholder page. */
function nvhc_utility_items() {
	$items  = array();
	$portal = nvhc_setting_link( 'mychart_url', __( 'Patient Portal', 'nvhc' ), __( '(MyChart, opens in a new window)', 'nvhc' ) );
	if ( $portal ) {
		$items[] = $portal;
	}
	$service = get_page_by_path( 'pharmacy', OBJECT, 'nvhc_service' );
	if ( $service ) {
		$items[] = '<a href="' . esc_url( get_permalink( $service ) ) . '">' . esc_html__( 'Pharmacy', 'nvhc' ) . '</a>';
	}
	$careers = nvhc_setting_link( 'careers_url', __( 'Careers', 'nvhc' ), __( '(opens in a new window)', 'nvhc' ) );
	if ( $careers ) {
		$items[] = $careers;
	}
	$phone = nvhc_main_phone_link();
	if ( $phone ) {
		$items[] = '<span>' . esc_html__( 'Appointments:', 'nvhc' ) . ' ' . $phone . '</span>';
	}
	return $items;
}

/** Render the header. */
function nvhc_render_header() {
	$appointment = nvhc_page_url( 'request-an-appointment' );
	$donate      = nvhc_page_url( 'donate' );
	$items       = nvhc_utility_items();
	?>
	<header class="nvhc-header" id="masthead">
		<?php if ( $items ) : ?>
		<div class="nvhc-utility"><div class="nvhc-container nvhc-container--wide">
			<nav aria-label="<?php esc_attr_e( 'Utility', 'nvhc' ); ?>"><ul><?php foreach ( $items as $item ) { echo '<li>' . $item . '</li>'; } // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts. ?></ul></nav>
		</div></div>
		<?php endif; ?>
		<div class="nvhc-container nvhc-container--wide">
			<div class="nvhc-masthead">
				<?php nvhc_wordmark(); ?>
				<?php nvhc_language_switcher( 'desktop' ); ?>
				<?php nvhc_language_switcher( 'mobile' ); ?>
				<div class="nvhc-header__actions">
					<button type="button" class="nvhc-icon-btn nvhc-search-toggle" aria-expanded="false" aria-controls="nvhc-header-search"><?php esc_html_e( 'Search', 'nvhc' ); ?></button>
					<div class="nvhc-header__search" id="nvhc-header-search"><?php nvhc_search_form( 'nvhc-search-header' ); ?></div>
					<?php
					if ( $donate ) {
						echo nvhc_button( __( 'Donate', 'nvhc' ), $donate, 'donate' ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					if ( $appointment ) {
						echo nvhc_button( __( 'Request an Appointment', 'nvhc' ), $appointment, 'primary' ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					?>
					<button type="button" class="nvhc-icon-btn nvhc-menu-toggle" aria-expanded="false" aria-controls="nvhc-site-nav"><span aria-hidden="true">☰</span> <span class="nvhc-menu-toggle__label"><?php esc_html_e( 'Menu', 'nvhc' ); ?></span></button>
				</div>
			</div>
			<?php if ( $appointment ) : ?>
			<div class="nvhc-header__appointment-mobile"><?php echo nvhc_button( __( 'Request an Appointment', 'nvhc' ), $appointment, 'primary', array( 'class' => 'nvhc-btn--block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<?php endif; ?>
		</div>
		<nav class="nvhc-nav" id="nvhc-site-nav" aria-label="<?php esc_attr_e( 'Main', 'nvhc' ); ?>">
			<div class="nvhc-container nvhc-container--wide">
				<div class="nvhc-nav__close-row"><button type="button" class="nvhc-icon-btn nvhc-nav__close"><?php esc_html_e( 'Close menu', 'nvhc' ); ?></button></div>
				<?php if ( $donate ) : ?>
				<div class="nvhc-nav__donate"><?php echo nvhc_button( __( 'Donate', 'nvhc' ), $donate, 'donate', array( 'class' => 'nvhc-btn--block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				<?php endif; ?>
				<?php nvhc_primary_menu(); ?>
				<?php if ( $items ) : ?>
				<div class="nvhc-nav__mobile-extra"><ul><?php foreach ( $items as $item ) { echo '<li>' . $item . '</li>'; } // phpcs:ignore WordPress.Security.EscapeOutput ?></ul></div>
				<?php endif; ?>
			</div>
		</nav>
	</header>
	<?php
}
add_action( 'astra_header', 'nvhc_render_header' );
