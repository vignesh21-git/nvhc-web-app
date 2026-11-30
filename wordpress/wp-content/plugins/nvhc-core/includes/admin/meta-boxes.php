<?php
/**
 * Admin field UIs. Every save checks nonce, autosave and capability; values go through
 * nvhc_core_sanitize(); relationships through nvhc_core_set_related().
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

/** Labels for fields shown in meta boxes. */
function nvhc_core_field_labels() {
	return array(
		'_nvhc_credentials' => __( 'Credentials (e.g. MD, DDS)', 'nvhc-core' ),
		'_nvhc_accepting_new' => __( 'Accepting new patients', 'nvhc-core' ),
		'_nvhc_telehealth' => __( 'Telehealth available', 'nvhc-core' ),
		'_nvhc_scheduling_url' => __( 'Scheduling link (future; leave empty)', 'nvhc-core' ),
		'_nvhc_street' => __( 'Street address', 'nvhc-core' ),
		'_nvhc_city' => __( 'City', 'nvhc-core' ),
		'_nvhc_state' => __( 'State (2 letters)', 'nvhc-core' ),
		'_nvhc_zip' => __( 'ZIP code', 'nvhc-core' ),
		'_nvhc_phone' => __( 'Phone', 'nvhc-core' ),
		'_nvhc_hours' => __( 'Hours (JSON, e.g. {"mon":[["08:00","17:00"]]}; leave empty if unverified)', 'nvhc-core' ),
		'_nvhc_hours_note' => __( 'Hours note', 'nvhc-core' ),
		'_nvhc_appointment_info' => __( 'Appointment information', 'nvhc-core' ),
		'_nvhc_pharmacy_info' => __( 'Pharmacy information', 'nvhc-core' ),
		'_nvhc_access_info' => __( 'Accessibility and transportation', 'nvhc-core' ),
		'_nvhc_closure_text' => __( 'Temporary closure notice', 'nvhc-core' ),
		'_nvhc_closure_start' => __( 'Closure start (YYYY-MM-DD)', 'nvhc-core' ),
		'_nvhc_closure_end' => __( 'Closure end (YYYY-MM-DD)', 'nvhc-core' ),
		'_nvhc_source_url' => __( 'Public source URL (required for real location data)', 'nvhc-core' ),
		'_nvhc_verified_on' => __( 'Verified on (YYYY-MM-DD)', 'nvhc-core' ),
		'_nvhc_lat'         => __( 'Map latitude (e.g. 40.83; approximate is fine)', 'nvhc-core' ),
		'_nvhc_lng'         => __( 'Map longitude (e.g. -115.76; leave both empty for no map pin)', 'nvhc-core' ),
		'_nvhc_audience' => __( 'Who it is for', 'nvhc-core' ),
		'_nvhc_expect' => __( 'What to expect', 'nvhc-core' ),
		'_nvhc_synonyms' => __( 'Search synonyms (comma separated)', 'nvhc-core' ),
		'_nvhc_severity' => __( 'Severity', 'nvhc-core' ),
		'_nvhc_alert_start' => __( 'Show from (YYYY-MM-DD, optional)', 'nvhc-core' ),
		'_nvhc_alert_end' => __( 'Show until (YYYY-MM-DD, optional)', 'nvhc-core' ),
		'_nvhc_alert_link' => __( 'Details link (optional)', 'nvhc-core' ),
	);
}

add_action(
	'add_meta_boxes',
	function () {
		foreach ( nvhc_core_fields() as $post_type => $fields ) {
			add_meta_box( 'nvhc-details', __( 'Details', 'nvhc-core' ), 'nvhc_core_render_details_box', $post_type, 'normal', 'high' );
		}
		add_meta_box( 'nvhc-relations', __( 'Locations and services', 'nvhc-core' ), 'nvhc_core_render_relations_box', 'nvhc_provider', 'normal', 'high' );
		add_meta_box( 'nvhc-relations', __( 'Services offered here', 'nvhc-core' ), 'nvhc_core_render_relations_box', 'nvhc_location', 'normal', 'high' );
		add_meta_box( 'nvhc-reverse', __( 'Providers at this location (edit on the provider)', 'nvhc-core' ), 'nvhc_core_render_reverse_box', 'nvhc_location', 'side' );
	}
);

/** Details meta box. */
function nvhc_core_render_details_box( $post ) {
	wp_nonce_field( 'nvhc_core_save_' . $post->ID, 'nvhc_core_nonce' );
	$labels = nvhc_core_field_labels();
	echo '<table class="form-table" role="presentation">';
	foreach ( nvhc_core_fields()[ $post->post_type ] as $key => $type ) {
		$id  = 'nvhc' . $key;
		$val = nvhc_core_get( $post->ID, $key );
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $labels[ $key ] ?? $key ) . '</label></th><td>';
		if ( 'tristate' === $type || 'severity' === $type ) {
			$opts = 'tristate' === $type ? array( 'unknown' => __( 'Unknown', 'nvhc-core' ), 'yes' => __( 'Yes', 'nvhc-core' ), 'no' => __( 'No', 'nvhc-core' ) ) : array( 'info' => __( 'Info', 'nvhc-core' ), 'warning' => __( 'Warning', 'nvhc-core' ), 'critical' => __( 'Critical', 'nvhc-core' ) );
			echo '<select id="' . esc_attr( $id ) . '" name="nvhc[' . esc_attr( $key ) . ']">';
			foreach ( $opts as $k => $l ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $val, $k, false ) . '>' . esc_html( $l ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'textarea' === $type || 'hours' === $type ) {
			echo '<textarea class="large-text" rows="3" id="' . esc_attr( $id ) . '" name="nvhc[' . esc_attr( $key ) . ']">' . esc_textarea( $val ) . '</textarea>';
		} else {
			echo '<input class="regular-text" type="text" id="' . esc_attr( $id ) . '" name="nvhc[' . esc_attr( $key ) . ']" value="' . esc_attr( $val ) . '">';
		}
		echo '</td></tr>';
	}
	if ( current_user_can( 'manage_options' ) ) {
		echo '<tr><th scope="row">' . esc_html__( 'Demonstration data', 'nvhc-core' ) . '</th><td><label><input type="checkbox" name="nvhc_demo" value="1"' . checked( nvhc_core_is_demo( $post->ID ), true, false ) . '> ' . esc_html__( 'This record is demonstration data (fictional providers must be flagged)', 'nvhc-core' ) . '</label></td></tr>';
	}
	echo '</table>';
}

/** Relationship checkboxes. */
function nvhc_core_render_relations_box( $post ) {
	$map = nvhc_core_relationship_map()[ $post->post_type ];
	foreach ( $map as $key => $target ) {
		$current = nvhc_core_get_related( $post->ID, $key );
		$obj     = get_post_type_object( $target );
		echo '<fieldset style="margin-bottom:1em"><legend><strong>' . esc_html( $obj->labels->name ) . '</strong></legend>';
		foreach ( get_posts( array( 'post_type' => $target, 'post_status' => array( 'publish', 'draft' ), 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
			echo '<label style="display:block;padding:2px 0"><input type="checkbox" name="nvhc_rel[' . esc_attr( $key ) . '][]" value="' . esc_attr( $p->ID ) . '"' . checked( in_array( $p->ID, $current, true ), true, false ) . '> ' . esc_html( get_the_title( $p ) ) . '</label>';
		}
		echo '<input type="hidden" name="nvhc_rel_present[' . esc_attr( $key ) . ']" value="1"></fieldset>';
	}
}

/** Read-only reverse list on locations. */
function nvhc_core_render_reverse_box( $post ) {
	$providers = nvhc_core_reverse( 'nvhc_provider', '_nvhc_location_id', $post->ID );
	if ( ! $providers ) {
		echo '<p>' . esc_html__( 'None yet.', 'nvhc-core' ) . '</p>';
		return;
	}
	echo '<ul>';
	foreach ( $providers as $p ) {
		echo '<li><a href="' . esc_url( get_edit_post_link( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>';
	}
	echo '</ul>';
}

add_action(
	'save_post',
	function ( $post_id, $post ) {
		if ( ! isset( $post->post_type ) || ! array_key_exists( $post->post_type, nvhc_core_fields() ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || ! isset( $_POST['nvhc_core_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nvhc_core_nonce'] ) ), 'nvhc_core_save_' . $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$input = isset( $_POST['nvhc'] ) && is_array( $_POST['nvhc'] ) ? wp_unslash( $_POST['nvhc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field below.
		foreach ( nvhc_core_fields()[ $post->post_type ] as $key => $type ) {
			if ( ! array_key_exists( $key, $input ) ) {
				continue;
			}
			$clean = nvhc_core_sanitize( $type, $input[ $key ] );
			if ( '' === $clean ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $clean );
			}
		}
		if ( current_user_can( 'manage_options' ) ) {
			if ( ! empty( $_POST['nvhc_demo'] ) ) {
				update_post_meta( $post_id, '_nvhc_demo_data', '1' );
			} else {
				delete_post_meta( $post_id, '_nvhc_demo_data' );
			}
		}
		$present = isset( $_POST['nvhc_rel_present'] ) && is_array( $_POST['nvhc_rel_present'] ) ? array_keys( wp_unslash( $_POST['nvhc_rel_present'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$rel     = isset( $_POST['nvhc_rel'] ) && is_array( $_POST['nvhc_rel'] ) ? wp_unslash( $_POST['nvhc_rel'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( $present as $key ) {
			$key = sanitize_key( $key );
			nvhc_core_set_related( $post_id, $key, isset( $rel[ $key ] ) ? array_map( 'absint', (array) $rel[ $key ] ) : array() );
		}
	},
	10,
	2
);
