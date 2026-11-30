<?php
/**
 * Combined search results with promoted "top tasks" (synonym map) and no-results guidance.
 *
 * @package nvhc
 */

get_header();
$q        = get_search_query();
$promoted = function_exists( 'nvhc_core_promoted_services' ) ? nvhc_core_promoted_services( $q ) : array();
$labels   = array( 'page' => __( 'Page', 'nvhc' ), 'post' => __( 'News', 'nvhc' ), 'nvhc_provider' => __( 'Provider', 'nvhc' ), 'nvhc_location' => __( 'Location', 'nvhc' ), 'nvhc_service' => __( 'Service', 'nvhc' ) );
global $wp_query;
?>
<main id="main">
	<?php nvhc_page_header( __( 'Search results', 'nvhc' ) ); ?>
	<div class="nvhc-container nvhc-main">
		<div style="max-width:40rem;margin-bottom:var(--nvhc-space-5)"><?php nvhc_search_form( 'nvhc-search-page' ); ?></div>
		<h2 class="nvhc-h3" aria-live="polite"><?php echo esc_html( sprintf( _n( '%1$d result for “%2$s”', '%1$d results for “%2$s”', (int) $wp_query->found_posts, 'nvhc' ), (int) $wp_query->found_posts, $q ) ); ?></h2>
		<?php if ( $promoted ) : ?>
			<section class="nvhc-panel" aria-labelledby="nvhc-top-tasks" style="margin-bottom:var(--nvhc-space-5)">
				<h2 id="nvhc-top-tasks"><?php esc_html_e( 'Top tasks', 'nvhc' ); ?></h2>
				<ul><?php foreach ( $promoted as $s ) : ?>
					<li><a href="<?php echo esc_url( get_permalink( $s ) ); ?>"><?php echo esc_html( get_the_title( $s ) ); ?></a> — <a href="<?php echo esc_url( add_query_arg( 'service', $s->post_name, get_post_type_archive_link( 'nvhc_location' ) ) ); ?>"><?php echo esc_html( sprintf( __( 'Find a location offering %s', 'nvhc' ), get_the_title( $s ) ) ); ?></a></li>
				<?php endforeach; ?></ul>
			</section>
		<?php endif; ?>
		<?php if ( have_posts() ) : ?>
			<ol class="nvhc-list-plain">
				<?php while ( have_posts() ) : the_post(); ?>
					<li style="padding-block:var(--nvhc-space-4);border-bottom:1px solid var(--nvhc-border-subtle)">
						<span class="nvhc-badge nvhc-badge--type"><?php echo esc_html( $labels[ get_post_type() ] ?? '' ); ?></span>
						<h3 style="margin:.5rem 0 .25rem"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
						<?php echo nvhc_demo_label( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<p style="margin:0"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 30 ) ); ?></p>
					</li>
				<?php endwhile; ?>
			</ol>
		<?php elseif ( $promoted ) : ?>
			<p><?php esc_html_e( 'No pages matched those exact words, but the top tasks above match your search.', 'nvhc' ); ?></p>
		<?php else : ?>
			<div class="nvhc-empty">
				<p><strong><?php esc_html_e( 'We could not find anything for that search.', 'nvhc' ); ?></strong></p>
				<ul>
					<li><?php esc_html_e( 'Check the spelling or try a simpler word, such as “dental” or “pharmacy”.', 'nvhc' ); ?></li>
					<li><a href="<?php echo esc_url( get_post_type_archive_link( 'nvhc_location' ) ); ?>"><?php esc_html_e( 'Find a Location', 'nvhc' ); ?></a></li>
					<li><a href="<?php echo esc_url( get_post_type_archive_link( 'nvhc_provider' ) ); ?>"><?php esc_html_e( 'Find a Provider', 'nvhc' ); ?></a></li>
					<?php $ph = nvhc_main_phone_link(); if ( $ph ) : ?><li><?php esc_html_e( 'Call us:', 'nvhc' ); ?> <?php echo $ph; // phpcs:ignore WordPress.Security.EscapeOutput ?></li><?php endif; ?>
				</ul>
			</div>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
