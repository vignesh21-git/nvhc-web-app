<?php
/**
 * Page template. Elementor-built pages render their own H1 inside the content;
 * other pages get the NVHC page header (breadcrumbs + H1).
 *
 * @package nvhc
 */

get_header();
while ( have_posts() ) :
	the_post();
	$is_elementor = 'builder' === get_post_meta( get_the_ID(), '_elementor_edit_mode', true );
	?>
	<main id="main" class="nvhc-page<?php echo $is_elementor ? ' nvhc-page--elementor' : ''; ?>">
		<?php if ( $is_elementor ) : ?>
			<?php if ( ! is_front_page() ) : ?>
				<div class="nvhc-container" style="padding-top:var(--nvhc-space-5)"><?php nvhc_breadcrumbs(); ?></div>
			<?php endif; ?>
			<?php the_content(); ?>
		<?php else : ?>
			<?php nvhc_page_header( get_the_title(), has_excerpt() ? get_the_excerpt() : '', '', is_page( 'espanol' ) ? 'es' : '' ); ?>
			<div class="nvhc-container nvhc-main">
				<div class="nvhc-prose entry-content"><?php the_content(); ?></div>
			</div>
		<?php endif; ?>
	</main>
	<?php
endwhile;
get_footer();
