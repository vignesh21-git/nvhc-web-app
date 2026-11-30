<?php
/**
 * Provider card. Expects $args['post'].
 *
 * @package nvhc
 */

$p         = $args['post'];
$cred      = nvhc_core_get( $p->ID, '_nvhc_credentials' );
$specs     = wp_get_post_terms( $p->ID, 'nvhc_specialty', array( 'fields' => 'names' ) );
$langs     = wp_get_post_terms( $p->ID, 'nvhc_language', array( 'fields' => 'names' ) );
$locations = nvhc_core_related_posts( $p->ID, '_nvhc_location_id' );
$accepting = nvhc_core_get( $p->ID, '_nvhc_accepting_new' );
$tele      = nvhc_core_get( $p->ID, '_nvhc_telehealth' );
$heading   = $args['heading'] ?? 'h3';
?>
<article class="nvhc-card nvhc-card--provider">
	<div class="nvhc-card__head">
		<span class="nvhc-avatar" aria-hidden="true"><?php echo esc_html( nvhc_initials( $p->post_title ) ); ?></span>
		<div>
			<<?php echo esc_html( $heading ); ?>><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( $p->post_title . ( $cred ? ', ' . $cred : '' ) ); ?></a></<?php echo esc_html( $heading ); ?>>
			<?php if ( $specs ) : ?><p class="nvhc-card__meta"><?php echo esc_html( implode( ', ', $specs ) ); ?></p><?php endif; ?>
		</div>
	</div>
	<dl>
		<?php if ( $langs ) : ?><dt><?php esc_html_e( 'Languages:', 'nvhc' ); ?></dt> <dd><?php echo esc_html( implode( ', ', $langs ) ); ?></dd><?php endif; ?>
		<?php if ( $locations ) : ?><dt><?php esc_html_e( 'Locations:', 'nvhc' ); ?></dt> <dd><?php echo esc_html( implode( ', ', wp_list_pluck( $locations, 'post_title' ) ) ); ?></dd><?php endif; ?>
	</dl>
	<ul class="nvhc-badges">
		<?php if ( 'yes' === $accepting ) : ?><li class="nvhc-badge nvhc-badge--yes"><span aria-hidden="true">✓</span> <?php esc_html_e( 'Accepting new patients', 'nvhc' ); ?></li>
		<?php elseif ( 'no' === $accepting ) : ?><li class="nvhc-badge nvhc-badge--neutral"><?php esc_html_e( 'Not accepting new patients', 'nvhc' ); ?></li>
		<?php else : ?><li class="nvhc-badge nvhc-badge--neutral"><?php esc_html_e( 'Call to confirm availability', 'nvhc' ); ?></li><?php endif; ?>
		<?php if ( 'yes' === $tele ) : ?><li class="nvhc-badge nvhc-badge--yes"><?php esc_html_e( 'Telehealth available', 'nvhc' ); ?></li><?php endif; ?>
		<?php echo nvhc_demo_label( $p->ID, 'card' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</ul>
	<div class="nvhc-card__actions">
		<a class="nvhc-btn nvhc-btn--secondary" href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php esc_html_e( 'View profile', 'nvhc' ); ?><span class="screen-reader-text">: <?php echo esc_html( $p->post_title ); ?></span></a>
	</div>
</article>
