<?php
/**
 * Location page. Only verified fields display; source + verification date shown for transparency.
 *
 * @package nvhc
 */

get_header();
while ( have_posts() ) :
	the_post();
	$id      = get_the_ID();
	$types   = wp_get_post_terms( $id, 'nvhc_location_type', array( 'fields' => 'names' ) );
	$street  = nvhc_core_get( $id, '_nvhc_street' );
	$phone   = nvhc_core_get( $id, '_nvhc_phone' );
	$hours   = nvhc_core_hours( $id );
	$closure = nvhc_core_closure( $id );
	$dir     = nvhc_core_directions_url( $id );
	$svcs    = nvhc_core_related_posts( $id, '_nvhc_service_id' );
	$provs   = nvhc_core_reverse( 'nvhc_provider', '_nvhc_location_id', $id );
	?>
	<main id="main">
		<?php nvhc_page_header( get_the_title(), '', implode( ' · ', $types ) ); ?>
		<div class="nvhc-container nvhc-main nvhc-detail">
			<div>
				<?php if ( $closure ) : ?>
					<div class="nvhc-alert nvhc-alert--critical" role="region" aria-label="<?php esc_attr_e( 'Closure notice', 'nvhc' ); ?>" style="border-radius:var(--nvhc-radius-md);margin-bottom:var(--nvhc-space-5)"><p class="nvhc-alert__inner" style="padding-inline:1rem;margin:0"><strong><?php esc_html_e( 'Temporarily closed:', 'nvhc' ); ?></strong> <?php echo esc_html( $closure ); ?></p></div>
				<?php endif; ?>
				<div class="nvhc-prose"><?php the_content(); ?></div>
				<?php if ( $svcs ) : ?>
					<div class="nvhc-block">
					<h2><?php esc_html_e( 'Services at this location', 'nvhc' ); ?></h2>
					<ul class="nvhc-linklist"><?php foreach ( $svcs as $s ) { echo '<li><a href="' . esc_url( get_permalink( $s ) ) . '">' . esc_html( get_the_title( $s ) ) . '</a></li>'; } ?></ul>
					</div>
				<?php endif; ?>
				<?php foreach ( array( '_nvhc_appointment_info' => __( 'Appointments', 'nvhc' ), '_nvhc_pharmacy_info' => __( 'Pharmacy', 'nvhc' ), '_nvhc_access_info' => __( 'Accessibility and transportation', 'nvhc' ) ) as $k => $h ) : $txt = nvhc_core_get( $id, $k ); if ( $txt ) : ?>
					<div class="nvhc-block"><h2><?php echo esc_html( $h ); ?></h2><p><?php echo esc_html( $txt ); ?></p></div>
				<?php endif; endforeach; ?>
				<?php if ( $provs ) : ?>
					<div class="nvhc-block">
					<h2><?php esc_html_e( 'Providers at this location', 'nvhc' ); ?></h2>
					<p class="nvhc-demo-label"><?php esc_html_e( 'Demonstration data: providers shown are fictional.', 'nvhc' ); ?></p>
					<ul class="nvhc-grid nvhc-grid--2"><?php foreach ( $provs as $p ) { echo '<li>'; get_template_part( 'template-parts/cards/card-provider', null, array( 'post' => $p ) ); echo '</li>'; } ?></ul>
					</div>
				<?php endif; ?>
				<p class="nvhc-source"><?php
				$src = nvhc_core_get( $id, '_nvhc_source_url' );
				if ( $src ) {
					printf( esc_html__( 'Details from %1$s, checked %2$s. Information not yet verified is left blank.', 'nvhc' ), '<a href="' . esc_url( $src ) . '">' . esc_html__( 'NVHC public website', 'nvhc' ) . '</a>', esc_html( nvhc_core_get( $id, '_nvhc_verified_on' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				}
				?></p>
			</div>
			<aside class="nvhc-panel" aria-labelledby="nvhc-visit">
				<h2 id="nvhc-visit"><?php esc_html_e( 'Visit and contact', 'nvhc' ); ?></h2>
				<p><strong><?php esc_html_e( 'Address', 'nvhc' ); ?></strong><br>
				<?php echo $street ? esc_html( $street ) . '<br>' . esc_html( trim( nvhc_core_get( $id, '_nvhc_city' ) . ', ' . nvhc_core_get( $id, '_nvhc_state' ) . ' ' . nvhc_core_get( $id, '_nvhc_zip' ), ', ' ) ) : esc_html__( 'Mobile program — call for the current schedule.', 'nvhc' ); ?></p>
				<p><strong><?php esc_html_e( 'Phone', 'nvhc' ); ?></strong><br><?php echo $phone ? '<a href="' . esc_attr( nvhc_tel_href( $phone ) ) . '">' . esc_html( $phone ) . '</a>' : esc_html__( 'Call our main line:', 'nvhc' ) . ' ' . nvhc_main_phone_link(); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<h3 style="font-size:1.125rem"><?php esc_html_e( 'Hours', 'nvhc' ); ?></h3>
				<?php if ( $hours ) : ?>
					<?php $status = nvhc_open_status( $id ); echo $status ? '<p class="nvhc-open-line">' . $status . '</p>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<table class="nvhc-hours"><caption class="screen-reader-text"><?php esc_html_e( 'Opening hours', 'nvhc' ); ?></caption><tbody>
					<?php $today_key = strtolower( nvhc_core_now( 'D' ) ); foreach ( nvhc_core_days() as $k => $label ) { $is_today = $k === $today_key; echo '<tr' . ( $is_today ? ' class="is-today"' : '' ) . '><th scope="row">' . esc_html( $label ) . ( $is_today ? ' <span class="screen-reader-text">' . esc_html__( '(today)', 'nvhc' ) . '</span>' : '' ) . '</th><td>' . esc_html( array_key_exists( $k, $hours ) ? nvhc_core_format_ranges( $hours[ $k ] ) : __( 'Call for hours', 'nvhc' ) ) . '</td></tr>'; } ?>
					</tbody></table>
					<?php $note = nvhc_core_get( $id, '_nvhc_hours_note' ); if ( $note ) : ?><p class="nvhc-hours-note"><?php echo esc_html( $note ); ?></p><?php endif; ?>
				<?php else : ?>
					<p><?php esc_html_e( 'Call for hours.', 'nvhc' ); ?></p>
				<?php endif; ?>
				<?php echo nvhc_location_minimap( $id ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts. ?>
				<?php if ( $dir ) : ?>
					<p><a class="nvhc-btn nvhc-btn--secondary nvhc-btn--block" href="<?php echo esc_url( $dir ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get directions', 'nvhc' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new window)', 'nvhc' ); ?></span><span aria-hidden="true"> ↗</span></a></p>
				<?php endif; ?>
				<?php $appt = nvhc_page_url( 'request-an-appointment' ); if ( $appt ) { echo nvhc_button( __( 'Request an Appointment', 'nvhc' ), $appt, 'primary', array( 'class' => 'nvhc-btn--block' ) ); } // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</aside>
		</div>
	</main>
	<?php
endwhile;
get_footer();
