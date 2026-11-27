<?php
/**
 * Service page with automatic "where to get it" and "who provides it" lists.
 *
 * @package nvhc
 */

get_header();
while ( have_posts() ) :
	the_post();
	$id    = get_the_ID();
	$locs  = nvhc_core_reverse( 'nvhc_location', '_nvhc_service_id', $id );
	$provs = nvhc_core_reverse( 'nvhc_provider', '_nvhc_service_id', $id );
	?>
	<main id="main">
		<?php nvhc_page_header( get_the_title(), has_excerpt() ? get_the_excerpt() : '' ); ?>
		<div class="nvhc-container nvhc-main nvhc-blocks">
			<?php if ( trim( get_the_content() ) ) : ?><div class="nvhc-prose nvhc-intro-prose"><?php the_content(); ?></div><?php endif; ?>
			<?php foreach ( array( '_nvhc_audience' => __( 'Who it is for', 'nvhc' ), '_nvhc_expect' => __( 'What to expect', 'nvhc' ) ) as $k => $h ) : $t = nvhc_core_get( $id, $k ); if ( $t ) : ?>
				<div class="nvhc-block nvhc-block--split"><h2><?php echo esc_html( $h ); ?></h2><div class="nvhc-prose"><p><?php echo esc_html( $t ); ?></p></div></div>
			<?php endif; endforeach; ?>
			<div class="nvhc-block">
			<h2><?php echo esc_html( sprintf( __( 'Where to get %s', 'nvhc' ), get_the_title() ) ); ?></h2>
			<?php if ( $locs ) : ?>
				<ul class="nvhc-grid nvhc-grid--3"><?php foreach ( $locs as $l ) { echo '<li>'; get_template_part( 'template-parts/cards/card-location', null, array( 'post' => $l ) ); echo '</li>'; } ?></ul>
				<p class="nvhc-more-link"><a href="<?php echo esc_url( add_query_arg( 'service', get_post_field( 'post_name', $id ), get_post_type_archive_link( 'nvhc_location' ) ) ); ?>"><?php esc_html_e( 'Filter locations by this service', 'nvhc' ); ?></a></p>
			<?php else : ?>
				<p><?php esc_html_e( 'Call our main line to find where this service is offered:', 'nvhc' ); ?> <?php echo nvhc_main_phone_link(); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
			<?php endif; ?>
			</div>
			<?php if ( $provs ) : ?>
				<div class="nvhc-block">
				<h2><?php esc_html_e( 'Providers offering this service', 'nvhc' ); ?></h2>
				<p class="nvhc-demo-label"><?php esc_html_e( 'Demonstration data: providers shown are fictional.', 'nvhc' ); ?></p>
				<ul class="nvhc-grid nvhc-grid--3"><?php foreach ( $provs as $p ) { echo '<li>'; get_template_part( 'template-parts/cards/card-provider', null, array( 'post' => $p ) ); echo '</li>'; } ?></ul>
				</div>
			<?php endif; ?>
		</div>
	</main>
	<?php
endwhile;
get_footer();
