<?php
/**
 * Donate band + footer. Hooked into Astra's astra_footer.
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

/** Render donate band (suppressed on Home, which has its own Donate section) and footer. */
function nvhc_render_footer() {
	$donate = nvhc_page_url( 'donate' );
	if ( $donate && ! is_front_page() && ! is_page( 'donate' ) ) : // Home and Donate have their own donate content.
		?>
		<section class="nvhc-donate-band" aria-labelledby="nvhc-donate-band-title">
			<div class="nvhc-container nvhc-donate-band__inner">
				<div>
					<h2 id="nvhc-donate-band-title"><?php esc_html_e( 'Support care for every Nevadan', 'nvhc' ); ?></h2>
					<p><?php esc_html_e( 'Nevada Health Centers is a nonprofit community health center.', 'nvhc' ); ?></p>
				</div>
				<?php echo nvhc_button( __( 'Donate', 'nvhc' ), $donate, 'donate-solid' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		</section>
	<?php endif; ?>
	<footer class="nvhc-footer nvhc-on-dark" id="colophon">
		<div class="nvhc-container nvhc-container--wide">
			<div class="nvhc-footer__cols">
				<div class="nvhc-footer__brand">
					<?php nvhc_logo( 'footer' ); ?>
					<p class="nvhc-footer__note"><?php esc_html_e( 'Nonprofit Federally Qualified Health Center serving Nevada since 1977.', 'nvhc' ); ?></p>
					<?php
					$phone = nvhc_main_phone_link();
					if ( $phone ) {
						echo '<p>' . esc_html__( 'Appointments:', 'nvhc' ) . ' ' . $phone . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
					}
					?>
				</div>
				<?php
				$cols = array(
					'nvhc-footer-1' => __( 'Find Care', 'nvhc' ),
					'nvhc-footer-2' => __( 'Patients', 'nvhc' ),
					'nvhc-footer-3' => __( 'About', 'nvhc' ),
					'nvhc-footer-4' => __( 'Get Involved', 'nvhc' ),
				);
				foreach ( $cols as $location => $heading ) {
					if ( ! has_nav_menu( $location ) ) {
						continue;
					}
					echo '<nav aria-labelledby="' . esc_attr( $location ) . '-h"><h2 id="' . esc_attr( $location ) . '-h">' . esc_html( $heading ) . '</h2>';
					nvhc_list_menu( $location );
					echo '</nav>';
				}
				?>
			</div>
			<div class="nvhc-footer__bottom">
				<nav aria-label="<?php esc_attr_e( 'Legal', 'nvhc' ); ?>"><?php nvhc_list_menu( 'nvhc-legal' ); ?></nav>
				<?php nvhc_language_switcher( 'footer' ); ?>
				<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php esc_html_e( 'Nevada Health Centers. Demonstration site — provisional design pending NVHC approval.', 'nvhc' ); ?></p>
			</div>
		</div>
	</footer>
	<?php
}
add_action( 'astra_footer', 'nvhc_render_footer' );
