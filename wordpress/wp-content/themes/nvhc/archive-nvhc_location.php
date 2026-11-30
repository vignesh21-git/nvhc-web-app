<?php
/**
 * Location finder (/locations/). List-first: city/ZIP text match, type, service, day. The results map is
 * inline SVG (inc/map.php): no map API, tiles or keys (R-4).
 *
 * @package nvhc
 */

$result = nvhc_core_finder( 'location', $_GET ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only, allow-listed + validated.
$v      = $result['values'];
get_header();
?>
<main id="main" class="nvhc-finder-page">
	<?php nvhc_page_header( __( 'Find a Location', 'nvhc' ), __( 'Health centers, mobile programs and WIC offices. Search by city or ZIP code.', 'nvhc' ) ); ?>
	<div class="nvhc-container nvhc-main">
		<a class="nvhc-skip" href="#results"><?php esc_html_e( 'Skip to results', 'nvhc' ); ?></a>
		<div class="nvhc-finder">
			<details class="nvhc-filters" open data-applied="<?php echo (int) count( $result['chips'] ); ?>">
				<summary><?php echo esc_html( sprintf( __( 'Filters (%d applied)', 'nvhc' ), count( $result['chips'] ) ) ); ?></summary>
				<form method="get" action="<?php echo esc_url( nvhc_core_finder_url( 'location', array() ) ); ?>">
					<div class="nvhc-field"><label for="f-where"><?php esc_html_e( 'City or ZIP code', 'nvhc' ); ?></label><input class="nvhc-input" id="f-where" name="where" type="text" maxlength="60" aria-describedby="f-where-help" value="<?php echo esc_attr( $v['where'] ?? '' ); ?>"><span class="nvhc-help" id="f-where-help"><?php esc_html_e( 'For example: Elko or 89015', 'nvhc' ); ?></span></div>
					<fieldset class="nvhc-fieldset"><legend><?php esc_html_e( 'Location type', 'nvhc' ); ?></legend>
						<?php foreach ( nvhc_core_filter_options( 'nvhc_location_type' ) as $o ) { echo '<label class="nvhc-check"><input type="checkbox" name="type[]" value="' . esc_attr( $o->slug ) . '"' . checked( in_array( $o->slug, (array) ( $v['type'] ?? array() ), true ), true, false ) . '> ' . esc_html( $o->name ) . '</label>'; } ?>
					</fieldset>
					<div class="nvhc-field"><label for="f-service"><?php esc_html_e( 'Service', 'nvhc' ); ?></label>
						<select class="nvhc-select" id="f-service" name="service"><option value=""><?php esc_html_e( 'Any service', 'nvhc' ); ?></option>
						<?php foreach ( nvhc_core_filter_options( 'nvhc_service' ) as $o ) { echo '<option value="' . esc_attr( $o->post_name ) . '"' . selected( ( $v['service'] ?? '' ) === $o->post_name, true, false ) . '>' . esc_html( get_the_title( $o ) ) . '</option>'; } ?></select></div>
					<div class="nvhc-field"><label for="f-open"><?php esc_html_e( 'Open on', 'nvhc' ); ?></label>
						<select class="nvhc-select" id="f-open" name="open" aria-describedby="f-open-help"><option value=""><?php esc_html_e( 'Any day', 'nvhc' ); ?></option>
						<?php foreach ( nvhc_core_days() as $k => $label ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( ( $v['open'] ?? '' ) === $k, true, false ) . '>' . esc_html( $label ) . '</option>'; } ?></select>
						<span class="nvhc-help" id="f-open-help"><?php esc_html_e( 'Only locations with confirmed hours can match.', 'nvhc' ); ?></span></div>
					<div class="nvhc-filters__actions">
						<button type="submit" class="nvhc-btn nvhc-btn--primary"><?php esc_html_e( 'Show results', 'nvhc' ); ?></button>
						<a href="<?php echo esc_url( nvhc_core_finder_url( 'location', array() ) ); ?>"><?php esc_html_e( 'Clear all filters', 'nvhc' ); ?></a>
					</div>
				</form>
			</details>
			<?php // Collapse the filter panel on phones before first paint (results first, no layout shift). ?>
			<script>(function(d){if(d&&!window.matchMedia('(min-width: 64em)').matches){d.open=false;}}(document.currentScript.previousElementSibling));</script>
			<?php get_template_part( 'template-parts/finder/results', null, array( 'result' => $result ) ); ?>
		</div>
	</div>
</main>
<?php
get_footer();
