<?php
/**
 * Post types, taxonomies and capabilities.
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

/** Post type => [capability singular, plural]. */
function nvhc_core_cap_types() {
	return array(
		'nvhc_provider' => array( 'nvhc_provider', 'nvhc_providers' ),
		'nvhc_location' => array( 'nvhc_location', 'nvhc_locations' ),
		'nvhc_service'  => array( 'nvhc_service', 'nvhc_services' ),
		'nvhc_alert'    => array( 'nvhc_alert', 'nvhc_alerts' ),
	);
}

/** Register post types. */
function nvhc_core_register_post_types() {
	$common = array(
		'public'          => true,
		'show_in_rest'    => true,
		'map_meta_cap'    => true,
		'supports'        => array( 'title', 'editor', 'excerpt', 'revisions', 'thumbnail', 'custom-fields' ),
		'has_archive'     => true,
		'menu_position'   => 25,
	);
	$caps   = nvhc_core_cap_types();
	register_post_type(
		'nvhc_provider',
		$common + array(
			'labels'          => array( 'name' => __( 'Providers', 'nvhc-core' ), 'singular_name' => __( 'Provider', 'nvhc-core' ), 'add_new_item' => __( 'Add provider', 'nvhc-core' ), 'edit_item' => __( 'Edit provider', 'nvhc-core' ) ),
			'rewrite'         => array( 'slug' => 'providers', 'with_front' => false ),
			'menu_icon'       => 'dashicons-id',
			'capability_type' => $caps['nvhc_provider'],
		)
	);
	register_post_type(
		'nvhc_location',
		$common + array(
			'labels'          => array( 'name' => __( 'Locations', 'nvhc-core' ), 'singular_name' => __( 'Location', 'nvhc-core' ), 'add_new_item' => __( 'Add location', 'nvhc-core' ), 'edit_item' => __( 'Edit location', 'nvhc-core' ) ),
			'rewrite'         => array( 'slug' => 'locations', 'with_front' => false ),
			'menu_icon'       => 'dashicons-location',
			'capability_type' => $caps['nvhc_location'],
		)
	);
	register_post_type(
		'nvhc_service',
		$common + array(
			'labels'          => array( 'name' => __( 'Services', 'nvhc-core' ), 'singular_name' => __( 'Service', 'nvhc-core' ), 'add_new_item' => __( 'Add service', 'nvhc-core' ), 'edit_item' => __( 'Edit service', 'nvhc-core' ) ),
			'rewrite'         => array( 'slug' => 'services', 'with_front' => false ),
			'menu_icon'       => 'dashicons-heart',
			'capability_type' => $caps['nvhc_service'],
		)
	);
	register_post_type(
		'nvhc_alert',
		array(
			'labels'              => array( 'name' => __( 'Site alerts', 'nvhc-core' ), 'singular_name' => __( 'Site alert', 'nvhc-core' ), 'add_new_item' => __( 'Add site alert', 'nvhc-core' ) ),
			'public'              => false,
			'show_ui'             => true,
			'show_in_rest'        => true,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'map_meta_cap'        => true,
			'supports'            => array( 'title', 'revisions', 'custom-fields' ),
			'menu_icon'           => 'dashicons-megaphone',
			'capability_type'     => $caps['nvhc_alert'],
		)
	);
}
add_action( 'init', 'nvhc_core_register_post_types', 5 );

/** Register taxonomies (finder filters; no public archives). */
function nvhc_core_register_taxonomies() {
	$common = array(
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'hierarchical'      => false,
		'rewrite'           => false,
		'capabilities'      => array( 'manage_terms' => 'manage_categories', 'edit_terms' => 'manage_categories', 'delete_terms' => 'manage_categories', 'assign_terms' => 'edit_posts' ),
	);
	register_taxonomy( 'nvhc_location_type', 'nvhc_location', $common + array( 'labels' => array( 'name' => __( 'Location types', 'nvhc-core' ), 'singular_name' => __( 'Location type', 'nvhc-core' ) ) ) );
	register_taxonomy( 'nvhc_language', 'nvhc_provider', $common + array( 'labels' => array( 'name' => __( 'Languages', 'nvhc-core' ), 'singular_name' => __( 'Language', 'nvhc-core' ) ) ) );
	register_taxonomy( 'nvhc_population', 'nvhc_provider', $common + array( 'labels' => array( 'name' => __( 'Patient populations', 'nvhc-core' ), 'singular_name' => __( 'Patient population', 'nvhc-core' ) ) ) );
	register_taxonomy( 'nvhc_specialty', 'nvhc_provider', $common + array( 'labels' => array( 'name' => __( 'Specialties', 'nvhc-core' ), 'singular_name' => __( 'Specialty', 'nvhc-core' ) ) ) );
}
add_action( 'init', 'nvhc_core_register_taxonomies', 5 );

/** Grant post-type capabilities to administrators and editors (idempotent). */
function nvhc_core_add_caps() {
	foreach ( array( 'administrator', 'editor' ) as $role_name ) {
		$role = get_role( $role_name );
		if ( ! $role ) {
			continue;
		}
		foreach ( nvhc_core_cap_types() as $pair ) {
			list( $s, $p ) = $pair;
			foreach ( array( "edit_{$s}", "read_{$s}", "delete_{$s}", "edit_{$p}", "edit_others_{$p}", "publish_{$p}", "read_private_{$p}", "delete_{$p}", "delete_private_{$p}", "delete_published_{$p}", "delete_others_{$p}", "edit_private_{$p}", "edit_published_{$p}" ) as $cap ) {
				$role->add_cap( $cap );
			}
		}
	}
	update_option( 'nvhc_core_caps_version', NVHC_CORE_VERSION );
}
add_action(
	'admin_init',
	function () {
		if ( get_option( 'nvhc_core_caps_version' ) !== NVHC_CORE_VERSION ) {
			nvhc_core_add_caps();
		}
	}
);
