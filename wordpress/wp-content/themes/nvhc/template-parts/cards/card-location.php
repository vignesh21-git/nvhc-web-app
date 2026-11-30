<?php
/**
 * Location card. Only verified data is shown; blanks use approved fallback wording.
 *
 * @package nvhc
 */

$p       = $args['post'];
$types   = wp_get_post_terms( $p->ID, 'nvhc_location_type', array( 'fields' => 'names' ) );
$street  = nvhc_core_get( $p->ID, '_nvhc_street' );
$city    = nvhc_core_get( $p->ID, '_nvhc_city' );
$zip     = nvhc_core_get( $p->ID, '_nvhc_zip' );
$state   = nvhc_core_get( $p->ID, '_nvhc_state' );
$phone   = nvhc_core_get( $p->ID, '_nvhc_phone' );
$today   = nvhc_core_today_hours( $p->ID );
$note    = nvhc_core_get( $p->ID, '_nvhc_hours_note' );
$closure = nvhc_core_closure( $p->ID );
$dir     = nvhc_core_directions_url( $p->ID );
$svcs    = nvhc_core_related_posts( $p->ID, '_nvhc_service_id' );
$is_mob  = has_term( 'mobile-program', 'nvhc_location_type', $p );
$heading = $args['heading'] ?? 'h3';
$pin     = function_exists( 'nvhc_map_number' ) ? nvhc_map_number( $p->ID ) : 0;
?>
<article class="nvhc-card nvhc-card--location" data-loc="<?php echo (int) $p->ID; ?>">
	<ul class="nvhc-badges" style="margin-top:0">
		<?php foreach ( $types as $t ) : ?><li class="nvhc-badge nvhc-badge--type"><?php echo esc_html( $t ); ?></li><?php endforeach; ?>
		<?php if ( $closure ) : ?><li class="nvhc-badge nvhc-badge--closed"><span aria-hidden="true">⚠</span> <?php esc_html_e( 'Temporarily closed', 'nvhc' ); ?></li><?php endif; ?>
	</ul>
	<<?php echo esc_html( $heading ); ?>><?php if ( $pin ) : ?><span class="nvhc-map-num" aria-hidden="true"><?php echo (int) $pin; ?></span><?php endif; ?><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( $p->post_title ); ?></a></<?php echo esc_html( $heading ); ?>>
	<?php if ( $street ) : ?>
		<p class="nvhc-card__meta"><?php echo esc_html( $street ); ?><br><?php echo esc_html( trim( $city . ', ' . $state . ' ' . $zip, ', ' ) ); ?></p>
	<?php elseif ( $is_mob ) : ?>
		<p class="nvhc-card__meta"><?php esc_html_e( 'Mobile program — call for the current schedule.', 'nvhc' ); ?></p>
	<?php endif; ?>
	<dl>
		<dt><?php esc_html_e( 'Phone:', 'nvhc' ); ?></dt>
		<dd><?php echo $phone ? '<a href="' . esc_attr( nvhc_tel_href( $phone ) ) . '">' . esc_html( $phone ) . '</a>' : esc_html__( 'Call our main line', 'nvhc' ) . ' ' . nvhc_main_phone_link(); // phpcs:ignore WordPress.Security.EscapeOutput ?></dd>
		<dt><?php esc_html_e( 'Today:', 'nvhc' ); ?></dt>
		<dd><?php
		if ( $today ) {
			$status = nvhc_open_status( $p->ID );
			echo ( $status ? $status . ' · ' : '' ) . esc_html( $today ); // phpcs:ignore WordPress.Security.EscapeOutput -- status is escaped.
			echo $note ? '<br><span class="nvhc-hours-note">' . esc_html( $note ) . '</span>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			esc_html_e( 'Call for hours', 'nvhc' );
		}
		?></dd>
		<?php if ( $svcs ) : ?><dt><?php esc_html_e( 'Services:', 'nvhc' ); ?></dt> <dd><?php echo esc_html( implode( ' · ', array_map( 'get_the_title', $svcs ) ) ); ?></dd><?php endif; ?>
	</dl>
	<div class="nvhc-card__actions">
		<?php if ( $dir ) : ?>
			<a class="nvhc-btn nvhc-btn--secondary" href="<?php echo esc_url( $dir ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get directions', 'nvhc' ); ?><span class="screen-reader-text"> <?php echo esc_html( sprintf( __( 'to %s (opens in a new window)', 'nvhc' ), $p->post_title ) ); ?></span><span aria-hidden="true"> ↗</span></a>
		<?php endif; ?>
		<a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php esc_html_e( 'Details', 'nvhc' ); ?><span class="screen-reader-text">: <?php echo esc_html( $p->post_title ); ?></span></a>
	</div>
</article>
