<?php
/**
 * Service page: header with actions, at-a-glance cards, how to get care, where (map + cards),
 * who provides it, and other services. Locations and providers are found automatically from the
 * relationships ("enter once"). Only verified facts are stated; per-service policies (e.g.
 * pharmacy refills, D-N6) are left to NVHC-approved content.
 *
 * @package nvhc
 */

get_header();
while ( have_posts() ) :
	the_post();
	$id     = get_the_ID();
	$slug   = get_post_field( 'post_name', $id );
	$name   = get_the_title();
	$lower  = mb_strtolower( wp_strip_all_tags( $name ) );
	$locs   = nvhc_core_reverse( 'nvhc_location', '_nvhc_service_id', $id );
	$provs  = nvhc_core_reverse( 'nvhc_provider', '_nvhc_service_id', $id );
	$finder = add_query_arg( 'service', $slug, get_post_type_archive_link( 'nvhc_location' ) );
	$phone  = nvhc_main_phone_link();

	// Header actions: find where it's offered, or call.
	$counts = array();
	if ( $locs ) {
		/* translators: %d number of locations */
		$counts[] = sprintf( _n( 'Offered at %d location', 'Offered at %d locations', count( $locs ), 'nvhc' ), count( $locs ) );
	}
	if ( $provs ) {
		/* translators: %d number of providers */
		$counts[] = sprintf( _n( '%d provider', '%d providers', count( $provs ), 'nvhc' ), count( $provs ) );
	}
	$actions  = '<div class="nvhc-svc-hero__actions">';
	$actions .= nvhc_button( __( 'Find a location', 'nvhc' ), $locs ? $finder : get_post_type_archive_link( 'nvhc_location' ), 'on-dark' );
	$actions .= $phone ? '<p class="nvhc-svc-hero__call">' . esc_html__( 'Or call', 'nvhc' ) . ' ' . $phone . '</p>' : '';
	$actions .= '</div>';
	$actions .= $counts ? '<p class="nvhc-svc-hero__meta">' . esc_html( implode( ' · ', $counts ) ) . '</p>' : '';
	?>
	<main id="main" class="nvhc-svc">
		<?php nvhc_page_header( $name, has_excerpt() ? get_the_excerpt() : '', __( 'Service', 'nvhc' ), '', $actions ); ?>
		<div class="nvhc-container nvhc-main">
			<?php if ( trim( get_the_content() ) ) : ?><div class="nvhc-prose nvhc-intro-prose"><?php the_content(); ?></div><?php endif; ?>

			<section class="nvhc-svc-section" aria-labelledby="svc-glance">
				<h2 id="svc-glance" class="screen-reader-text"><?php esc_html_e( 'At a glance', 'nvhc' ); ?></h2>
				<ul class="nvhc-glance">
					<?php foreach ( array( '_nvhc_audience' => __( 'Who it is for', 'nvhc' ), '_nvhc_expect' => __( 'What to expect', 'nvhc' ) ) as $k => $h ) : $t = nvhc_core_get( $id, $k ); if ( $t ) : ?>
						<li class="nvhc-glance__item"><h3><?php echo esc_html( $h ); ?></h3><p><?php echo esc_html( $t ); ?></p></li>
					<?php endif; endforeach; ?>
					<li class="nvhc-glance__item">
						<h3><?php esc_html_e( 'Paying for care', 'nvhc' ); ?></h3>
						<p><?php esc_html_e( 'We accept Medicaid, Medicare, Nevada Check Up and most private insurance.', 'nvhc' ); ?></p>
						<?php $sfd = nvhc_page_url( 'insurance-payment/sliding-fee-discount' ); if ( $sfd ) : ?>
							<p><a href="<?php echo esc_url( $sfd ); ?>"><?php esc_html_e( 'No insurance? Ask about the sliding-fee discount', 'nvhc' ); ?></a></p>
						<?php endif; ?>
					</li>
				</ul>
			</section>

			<section class="nvhc-svc-section" aria-labelledby="svc-how">
				<h2 id="svc-how"><?php esc_html_e( 'How to get care', 'nvhc' ); ?></h2>
				<ol class="nvhc-steps">
					<li class="nvhc-steps__item">
						<h3><?php esc_html_e( 'Find a location', 'nvhc' ); ?></h3>
						<?php /* translators: %s service name in lowercase, e.g. "pharmacy" */ ?>
						<p><?php echo esc_html( sprintf( __( 'Choose a health center that offers %s.', 'nvhc' ), $lower ) ); ?></p>
						<p><a href="<?php echo esc_url( $locs ? '#svc-where' : get_post_type_archive_link( 'nvhc_location' ) ); ?>"><?php esc_html_e( 'See locations', 'nvhc' ); ?></a></p>
					</li>
					<li class="nvhc-steps__item">
						<h3><?php esc_html_e( 'Call us', 'nvhc' ); ?></h3>
						<p><?php esc_html_e( 'Make an appointment or ask a question.', 'nvhc' ); ?></p>
						<?php if ( $phone ) : ?><p class="nvhc-steps__phone"><?php echo $phone; // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
					</li>
					<li class="nvhc-steps__item">
						<h3><?php esc_html_e( 'Bring to your visit', 'nvhc' ); ?></h3>
						<p><?php esc_html_e( 'Your insurance card, if you have one, and a photo ID.', 'nvhc' ); ?></p>
					</li>
				</ol>
			</section>

			<section class="nvhc-svc-section" id="svc-where" aria-labelledby="svc-where-title" tabindex="-1">
				<?php /* translators: %s service name in lowercase */ ?>
				<h2 id="svc-where-title"><?php echo esc_html( sprintf( __( 'Locations that offer %s', 'nvhc' ), $lower ) ); ?></h2>
				<?php if ( $locs ) : ?>
					<div class="nvhc-svc-where">
						<?php echo nvhc_location_map( $locs ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts. ?>
						<ul class="nvhc-svc-where__list"><?php foreach ( $locs as $l ) { echo '<li>'; get_template_part( 'template-parts/cards/card-location', null, array( 'post' => $l ) ); echo '</li>'; } ?></ul>
					</div>
					<p class="nvhc-more-link"><a href="<?php echo esc_url( $finder ); ?>"><?php esc_html_e( 'Filter locations by this service', 'nvhc' ); ?></a></p>
				<?php else : ?>
					<p><?php esc_html_e( 'Call our main line to find where this service is offered:', 'nvhc' ); ?> <?php echo $phone; // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<?php endif; ?>
			</section>

			<?php if ( $provs ) : ?>
				<section class="nvhc-svc-section" aria-labelledby="svc-who">
					<h2 id="svc-who"><?php esc_html_e( 'Providers offering this service', 'nvhc' ); ?></h2>
					<p class="nvhc-demo-label"><?php esc_html_e( 'Demonstration data: providers shown are fictional.', 'nvhc' ); ?></p>
					<ul class="nvhc-grid nvhc-grid--2"><?php foreach ( $provs as $p ) { echo '<li>'; get_template_part( 'template-parts/cards/card-provider', null, array( 'post' => $p ) ); echo '</li>'; } ?></ul>
				</section>
			<?php endif; ?>

			<?php
			$others = array_filter( nvhc_core_filter_options( 'nvhc_service' ), fn( $s ) => $s->ID !== $id );
			if ( $others ) :
				?>
				<section class="nvhc-svc-section" aria-labelledby="svc-other">
					<h2 id="svc-other"><?php esc_html_e( 'Other services', 'nvhc' ); ?></h2>
					<ul class="nvhc-svc-others">
						<?php foreach ( $others as $s ) : ?>
							<li><a href="<?php echo esc_url( get_permalink( $s ) ); ?>"><span class="nvhc-svc-icon"><?php echo nvhc_service_icon( $s->post_name ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span><span class="nvhc-svc-others__text"><strong><?php echo esc_html( get_the_title( $s ) ); ?></strong><span><?php echo esc_html( get_the_excerpt( $s ) ); ?></span></span></a></li>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endif; ?>
		</div>
	</main>
	<?php
endwhile;
get_footer();
