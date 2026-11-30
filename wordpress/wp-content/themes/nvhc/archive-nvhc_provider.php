<?php
/**
 * Provider finder (/providers/). Plain GET form; works without JavaScript.
 *
 * @package nvhc
 */

$result = nvhc_core_finder( 'provider', $_GET ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only, allow-listed + validated in nvhc_core_finder().
$v      = $result['values'];
$sel    = fn( $name, $val ) => ( isset( $v[ $name ] ) && in_array( $val, (array) $v[ $name ], true ) );
get_header();
?>
<main id="main" class="nvhc-finder-page">
	<?php nvhc_page_header( __( 'Find a Provider', 'nvhc' ), __( 'Search our providers by name, service, location and language.', 'nvhc' ) ); ?>
	<div class="nvhc-container nvhc-main">
		<a class="nvhc-skip" href="#results"><?php esc_html_e( 'Skip to results', 'nvhc' ); ?></a>
		<div class="nvhc-finder">
			<details class="nvhc-filters" open data-applied="<?php echo (int) count( $result['chips'] ); ?>">
				<summary><?php echo esc_html( sprintf( __( 'Filters (%d applied)', 'nvhc' ), count( $result['chips'] ) ) ); ?></summary>
				<form method="get" action="<?php echo esc_url( nvhc_core_finder_url( 'provider', array() ) ); ?>">
					<div class="nvhc-field"><label for="f-q"><?php esc_html_e( 'Provider name', 'nvhc' ); ?></label><input class="nvhc-input" id="f-q" name="q" type="text" maxlength="80" value="<?php echo esc_attr( $v['q'] ?? '' ); ?>"></div>
					<div class="nvhc-field"><label for="f-service"><?php esc_html_e( 'Service', 'nvhc' ); ?></label>
						<select class="nvhc-select" id="f-service" name="service"><option value=""><?php esc_html_e( 'Any service', 'nvhc' ); ?></option>
						<?php foreach ( nvhc_core_filter_options( 'nvhc_service' ) as $o ) { echo '<option value="' . esc_attr( $o->post_name ) . '"' . selected( $sel( 'service', $o->post_name ), true, false ) . '>' . esc_html( get_the_title( $o ) ) . '</option>'; } ?></select></div>
					<div class="nvhc-field"><label for="f-specialty"><?php esc_html_e( 'Specialty', 'nvhc' ); ?></label>
						<select class="nvhc-select" id="f-specialty" name="specialty"><option value=""><?php esc_html_e( 'Any specialty', 'nvhc' ); ?></option>
						<?php foreach ( nvhc_core_filter_options( 'nvhc_specialty' ) as $o ) { echo '<option value="' . esc_attr( $o->slug ) . '"' . selected( $sel( 'specialty', $o->slug ), true, false ) . '>' . esc_html( $o->name ) . '</option>'; } ?></select></div>
					<div class="nvhc-field"><label for="f-location"><?php esc_html_e( 'Location', 'nvhc' ); ?></label>
						<select class="nvhc-select" id="f-location" name="location"><option value=""><?php esc_html_e( 'Any location', 'nvhc' ); ?></option>
						<?php foreach ( nvhc_core_filter_options( 'nvhc_location' ) as $o ) { echo '<option value="' . esc_attr( $o->post_name ) . '"' . selected( $sel( 'location', $o->post_name ), true, false ) . '>' . esc_html( $o->post_title ) . '</option>'; } ?></select></div>
					<fieldset class="nvhc-fieldset"><legend><?php esc_html_e( 'Languages spoken', 'nvhc' ); ?></legend>
						<?php foreach ( nvhc_core_filter_options( 'nvhc_language' ) as $o ) { echo '<label class="nvhc-check"><input type="checkbox" name="language[]" value="' . esc_attr( $o->slug ) . '"' . checked( $sel( 'language', $o->slug ), true, false ) . '> ' . esc_html( $o->name ) . '</label>'; } ?>
					</fieldset>
					<div class="nvhc-field"><label for="f-population"><?php esc_html_e( 'Patients seen', 'nvhc' ); ?></label>
						<select class="nvhc-select" id="f-population" name="population"><option value=""><?php esc_html_e( 'Any age group', 'nvhc' ); ?></option>
						<?php foreach ( nvhc_core_filter_options( 'nvhc_population' ) as $o ) { echo '<option value="' . esc_attr( $o->slug ) . '"' . selected( $sel( 'population', $o->slug ), true, false ) . '>' . esc_html( $o->name ) . '</option>'; } ?></select></div>
					<fieldset class="nvhc-fieldset"><legend><?php esc_html_e( 'Availability', 'nvhc' ); ?></legend>
						<label class="nvhc-check"><input type="checkbox" name="accepting" value="1"<?php checked( isset( $v['accepting'] ) ); ?>> <?php esc_html_e( 'Accepting new patients', 'nvhc' ); ?></label>
						<label class="nvhc-check"><input type="checkbox" name="telehealth" value="1"<?php checked( isset( $v['telehealth'] ) ); ?>> <?php esc_html_e( 'Offers telehealth', 'nvhc' ); ?></label>
					</fieldset>
					<div class="nvhc-filters__actions">
						<button type="submit" class="nvhc-btn nvhc-btn--primary"><?php esc_html_e( 'Show results', 'nvhc' ); ?></button>
						<a href="<?php echo esc_url( nvhc_core_finder_url( 'provider', array() ) ); ?>"><?php esc_html_e( 'Clear all filters', 'nvhc' ); ?></a>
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
