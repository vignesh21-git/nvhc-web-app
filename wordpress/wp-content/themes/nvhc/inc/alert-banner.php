<?php
/**
 * Site alert banner (data from nvhc-core). role=region, not role=alert.
 * Info/warning dismissible for the session; critical is never dismissible.
 *
 * @package nvhc
 */

defined( 'ABSPATH' ) || exit;

/** Render the highest-severity active alert. */
function nvhc_render_alert_banner() {
	if ( ! function_exists( 'nvhc_core_active_alert' ) ) {
		return;
	}
	$alert = nvhc_core_active_alert();
	if ( ! $alert ) {
		return;
	}
	$labels = array(
		'info'     => __( 'Notice:', 'nvhc' ),
		'warning'  => __( 'Important:', 'nvhc' ),
		'critical' => __( 'Alert:', 'nvhc' ),
	);
	$sev    = $alert['severity'];
	?>
	<div class="nvhc-alert nvhc-alert--<?php echo esc_attr( $sev ); ?>" role="region" aria-label="<?php esc_attr_e( 'Site alert', 'nvhc' ); ?>" data-alert-id="<?php echo esc_attr( $alert['id'] . '-' . $alert['modified'] ); ?>"<?php echo 'critical' === $sev ? '' : ' data-dismissible="1"'; ?>>
		<div class="nvhc-container nvhc-container--wide nvhc-alert__inner">
			<p style="margin:0"><span class="nvhc-alert__label"><?php echo esc_html( $labels[ $sev ] ); ?></span> <?php echo esc_html( $alert['message'] ); ?>
			<?php if ( $alert['link'] ) : ?> <a href="<?php echo esc_url( $alert['link'] ); ?>"><?php esc_html_e( 'Details', 'nvhc' ); ?></a><?php endif; ?></p>
			<?php if ( 'critical' !== $sev ) : ?>
				<button type="button" class="nvhc-alert__dismiss" hidden><?php esc_html_e( 'Dismiss alert', 'nvhc' ); ?></button>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
add_action( 'astra_header_before', 'nvhc_render_alert_banner', 5 ); // After Astra's skip link, so the skip link stays the first focusable element.
