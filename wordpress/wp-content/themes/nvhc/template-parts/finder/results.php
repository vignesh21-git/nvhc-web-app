<?php
/**
 * Finder results: live count, active-filter chips, demo notice, cards, empty state, pagination.
 * Expects $args['result'] from nvhc_core_finder().
 *
 * @package nvhc
 */

$r      = $args['result'];
$type   = $r['type'];
$noun   = 'provider' === $type ? _n( 'provider', 'providers', $r['total'], 'nvhc' ) : _n( 'location', 'locations', $r['total'], 'nvhc' );
$base   = nvhc_core_finder_url( $type, array() );
?>
<section aria-labelledby="nvhc-results-title" id="results">
	<?php if ( $r['invalid'] ) : ?>
		<p class="nvhc-notice" role="status"><?php esc_html_e( "We couldn't use one of your filters, so it was ignored.", 'nvhc' ); ?></p>
	<?php endif; ?>
	<div class="nvhc-results-header">
		<h2 id="nvhc-results-title" aria-live="polite" aria-atomic="true"><?php echo esc_html( sprintf( '%d %s', $r['total'], $noun ) ); ?><?php echo $r['pages'] > 1 ? '<span class="screen-reader-text">, ' . esc_html( sprintf( __( 'page %1$d of %2$d', 'nvhc' ), $r['page'], $r['pages'] ) ) . '</span>' : ''; ?></h2>
		<?php if ( $r['chips'] ) : ?><a href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Clear all filters', 'nvhc' ); ?></a><?php endif; ?>
	</div>
	<?php if ( $r['chips'] ) : ?>
		<ul class="nvhc-active-filters" aria-label="<?php esc_attr_e( 'Active filters', 'nvhc' ); ?>">
			<?php foreach ( $r['chips'] as $chip ) : ?>
				<li class="nvhc-chip"><?php echo esc_html( $chip['label'] ); ?> <a href="<?php echo esc_url( $chip['url'] ); ?>"><span aria-hidden="true">×</span><span class="screen-reader-text"><?php echo esc_html( sprintf( __( 'Remove filter: %s', 'nvhc' ), $chip['label'] ) ); ?></span></a></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php if ( 'provider' === $type ) : ?>
		<p class="nvhc-demo-label"><?php esc_html_e( 'Demonstration data: every provider listed here is fictional and does not represent real NVHC staff.', 'nvhc' ); ?></p>
	<?php endif; ?>

	<?php if ( $r['posts'] ) : ?>
		<?php if ( 'location' === $type ) { echo nvhc_location_map( $r['all'] ?? $r['posts'] ); } // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts. ?>
		<ul class="nvhc-grid nvhc-grid--2">
			<?php foreach ( $r['posts'] as $p ) : ?>
				<li><?php get_template_part( 'template-parts/cards/card-' . $type, null, array( 'post' => $p ) ); ?></li>
			<?php endforeach; ?>
		</ul>
		<?php if ( $r['pages'] > 1 ) : ?>
			<nav class="nvhc-pagination" aria-label="<?php esc_attr_e( 'Results pages', 'nvhc' ); ?>"><ul>
				<?php
				for ( $i = 1; $i <= $r['pages']; $i++ ) {
					$url = nvhc_core_finder_url( $type, array_merge( $r['values'], array( 'pg' => (string) $i ) ) );
					if ( 1 === $i ) {
						$vals = $r['values'];
						unset( $vals['pg'] );
						$url = nvhc_core_finder_url( $type, $vals );
					}
					echo '<li>' . ( $i === $r['page'] ? '<span aria-current="page"><span class="screen-reader-text">' . esc_html__( 'Page', 'nvhc' ) . ' </span>' . (int) $i . '</span>' : '<a href="' . esc_url( $url . '#results' ) . '"><span class="screen-reader-text">' . esc_html__( 'Page', 'nvhc' ) . ' </span>' . (int) $i . '</a>' ) . '</li>';
				}
				?>
			</ul></nav>
		<?php endif; ?>
	<?php else : ?>
		<div class="nvhc-empty">
			<p><strong><?php echo esc_html( 'provider' === $type ? __( 'No providers match all your filters.', 'nvhc' ) : __( 'No locations match all your filters.', 'nvhc' ) ); ?></strong></p>
			<p><?php esc_html_e( 'Try one of these:', 'nvhc' ); ?></p>
			<ul>
				<?php foreach ( $r['chips'] as $chip ) : ?>
					<li><a href="<?php echo esc_url( $chip['url'] ); ?>"><?php echo esc_html( sprintf( __( 'Remove “%s”', 'nvhc' ), wp_strip_all_tags( $chip['label'] ) ) ); ?></a></li>
				<?php endforeach; ?>
				<li><a href="<?php echo esc_url( $base ); ?>"><?php echo esc_html( 'provider' === $type ? __( 'See all providers', 'nvhc' ) : __( 'See all locations', 'nvhc' ) ); ?></a></li>
				<?php $ph = nvhc_main_phone_link(); if ( $ph ) : ?><li><?php esc_html_e( 'Call our main line:', 'nvhc' ); ?> <?php echo $ph; // phpcs:ignore WordPress.Security.EscapeOutput ?></li><?php endif; ?>
			</ul>
		</div>
	<?php endif; ?>
</section>
