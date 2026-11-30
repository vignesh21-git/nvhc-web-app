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
				<li><article class="nvhc-card nvhc-card--service nvhc-svc--<?php echo esc_attr( $s->post_name ); ?>"><?php $nvhc_icon = nvhc_service_icon( $s->post_name ); if ( $nvhc_icon ) : ?><span class="nvhc-svc-icon"><?php echo $nvhc_icon; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span><?php endif; ?>
					<h2 class="nvhc-h3"><a href="<?php echo esc_url( get_permalink( $s ) ); ?>"><?php echo esc_html( get_the_title( $s ) ); ?></a></h2>
					<p><?php echo esc_html( get_the_excerpt( $s ) ); ?></p>
					<p class="nvhc-card__actions"><a href="<?php echo esc_url( add_query_arg( 'service', $s->post_name, get_post_type_archive_link( 'nvhc_location' ) ) ); ?>"><?php echo esc_html( sprintf( __( 'Find locations offering %s', 'nvhc' ), get_the_title( $s ) ) ); ?></a></p>
				</article></li>
			<?php endforeach; ?>
		</ul>
	</div>
</main>
<?php
get_footer();
