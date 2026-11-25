<?php
/**
 * Services hub.
 *
 * @package nvhc
 */

get_header();
?>
<main id="main">
	<?php nvhc_page_header( __( 'Services', 'nvhc' ), __( 'Care for the whole family at Nevada Health Centers.', 'nvhc' ) ); ?>
	<div class="nvhc-container nvhc-main">
		<ul class="nvhc-grid nvhc-grid--2">
			<?php foreach ( nvhc_core_filter_options( 'nvhc_service' ) as $s ) : ?>
				<li><article class="nvhc-card">
					<h2 class="nvhc-h3"><a href="<?php echo esc_url( get_permalink( $s ) ); ?>"><?php echo esc_html( $s->post_title ); ?></a></h2>
					<p><?php echo esc_html( get_the_excerpt( $s ) ); ?></p>
					<p class="nvhc-card__actions"><a href="<?php echo esc_url( add_query_arg( 'service', $s->post_name, get_post_type_archive_link( 'nvhc_location' ) ) ); ?>"><?php echo esc_html( sprintf( __( 'Find locations offering %s', 'nvhc' ), $s->post_title ) ); ?></a></p>
				</article></li>
			<?php endforeach; ?>
		</ul>
	</div>
</main>
<?php
get_footer();
