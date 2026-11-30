<?php
/**
 * Provider profile. Fictional demo providers always show the demonstration-data label.
 *
 * @package nvhc
 */

get_header();
while ( have_posts() ) :
	the_post();
	$id        = get_the_ID();
	$cred      = nvhc_core_get( $id, '_nvhc_credentials' );
	$locations = nvhc_core_related_posts( $id, '_nvhc_location_id' );
	$services  = nvhc_core_related_posts( $id, '_nvhc_service_id' );
	$accepting = nvhc_core_get( $id, '_nvhc_accepting_new' );
	?>
	<main id="main">
		<div class="nvhc-page-header"><div class="nvhc-container">
			<?php nvhc_breadcrumbs(); ?>
			<?php echo nvhc_demo_label( $id ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div class="nvhc-card__head">
				<span class="nvhc-avatar nvhc-avatar--lg" aria-hidden="true"><?php echo esc_html( nvhc_initials( get_the_title() ) ); ?></span>
				<div>
					<h1><?php echo esc_html( get_the_title() . ( $cred ? ', ' . $cred : '' ) ); ?></h1>
					<?php $specs = wp_get_post_terms( $id, 'nvhc_specialty', array( 'fields' => 'names' ) ); if ( $specs ) : ?><p class="nvhc-lead"><?php echo esc_html( implode( ', ', $specs ) ); ?></p><?php endif; ?>
				</div>
			</div>
		</div></div>
		<div class="nvhc-container nvhc-main nvhc-detail">
			<div>
				<div class="nvhc-block">
				<h2><?php esc_html_e( 'About', 'nvhc' ); ?></h2>
				<div class="nvhc-prose"><?php the_content(); ?></div>
				</div>
				<?php if ( $services ) : ?>
					<div class="nvhc-block">
					<h2><?php esc_html_e( 'Services', 'nvhc' ); ?></h2>
					<ul class="nvhc-linklist"><?php foreach ( $services as $s ) { echo '<li><a href="' . esc_url( get_permalink( $s ) ) . '">' . esc_html( get_the_title( $s ) ) . '</a></li>'; } ?></ul>
					</div>
				<?php endif; ?>
				<?php if ( $locations ) : ?>
					<div class="nvhc-block">
					<h2><?php esc_html_e( 'Where to see this provider', 'nvhc' ); ?></h2>
					<ul class="nvhc-grid nvhc-grid--2"><?php foreach ( $locations as $l ) { echo '<li>'; get_template_part( 'template-parts/cards/card-location', null, array( 'post' => $l ) ); echo '</li>'; } ?></ul>
					</div>
				<?php endif; ?>
			</div>
			<aside class="nvhc-panel" aria-labelledby="nvhc-at-a-glance">
				<h2 id="nvhc-at-a-glance"><?php esc_html_e( 'At a glance', 'nvhc' ); ?></h2>
				<dl>
					<dt><strong><?php esc_html_e( 'Languages', 'nvhc' ); ?></strong></dt><dd><?php echo esc_html( implode( ', ', wp_get_post_terms( $id, 'nvhc_language', array( 'fields' => 'names' ) ) ) ?: '—' ); ?></dd>
					<dt><strong><?php esc_html_e( 'Patients seen', 'nvhc' ); ?></strong></dt><dd><?php echo esc_html( implode( ', ', wp_get_post_terms( $id, 'nvhc_population', array( 'fields' => 'names' ) ) ) ?: '—' ); ?></dd>
					<dt><strong><?php esc_html_e( 'New patients', 'nvhc' ); ?></strong></dt><dd><?php echo esc_html( 'yes' === $accepting ? __( 'Accepting new patients', 'nvhc' ) : ( 'no' === $accepting ? __( 'Not accepting new patients', 'nvhc' ) : __( 'Call to confirm availability', 'nvhc' ) ) ); ?></dd>
					<dt><strong><?php esc_html_e( 'Telehealth', 'nvhc' ); ?></strong></dt><dd><?php echo esc_html( 'yes' === nvhc_core_get( $id, '_nvhc_telehealth' ) ? __( 'Available', 'nvhc' ) : __( 'Ask when you call', 'nvhc' ) ); ?></dd>
				</dl>
				<?php $appt = nvhc_page_url( 'request-an-appointment' ); if ( $appt ) { echo nvhc_button( __( 'Request an Appointment', 'nvhc' ), $appt, 'primary', array( 'class' => 'nvhc-btn--block' ) ); } // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</aside>
		</div>
	</main>
	<?php
endwhile;
get_footer();
