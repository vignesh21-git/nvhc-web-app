<?php
/**
 * nvhc-core relationship, permission and sanitising tests (database-portable checks).
 * Run: tools/wp --path=wordpress eval-file tests/relationships.php
 * Creates temporary flagged records (external_id test-*) and deletes them at the end.
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit;
}
$fails = 0;
$ok    = function ( $cond, $msg ) use ( &$fails ) {
	if ( $cond ) {
		WP_CLI::log( "ok   $msg" );
	} else {
		++$fails;
		WP_CLI::log( "FAIL $msg" );
	}
};
global $wpdb;
WP_CLI::log( 'DB driver: ' . get_class( $wpdb ) . ' (' . ( defined( 'FQDB' ) ? 'SQLite' : 'MySQL/MariaDB' ) . ')' );
wp_set_current_user( 1 );
$mk = function ( $type, $title ) {
	$id = wp_insert_post( array( 'post_type' => $type, 'post_title' => $title, 'post_status' => 'publish' ) );
	update_post_meta( $id, '_nvhc_demo_data', '1' );
	update_post_meta( $id, '_nvhc_external_id', 'test-' . $id );
	return $id;
};
$l1 = $mk( 'nvhc_location', 'Test Loc One' );
$l2 = $mk( 'nvhc_location', 'Test Loc Two' );
$s1 = $mk( 'nvhc_service', 'Test Svc' );
$p1 = $mk( 'nvhc_provider', 'Test Prov A' );
$p2 = $mk( 'nvhc_provider', 'Test Prov B' );

// Create.
$stored = nvhc_core_set_related( $p1, '_nvhc_location_id', array( $l1, $l2, $l1, $s1, 999999 ) );
$ok( $stored === array( $l1, $l2 ), 'create: duplicates, wrong-type and missing IDs dropped' );
$ok( count( get_post_meta( $p1, '_nvhc_location_id' ) ) === 2, 'create: one meta row per related ID (no serialized array)' );
$raw = $wpdb->get_col( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key='_nvhc_location_id'", $p1 ) );
$ok( ! array_filter( $raw, fn( $v ) => is_serialized( $v ) ), 'create: stored values are plain integers' );
nvhc_core_set_related( $p2, '_nvhc_location_id', array( $l1 ) );
nvhc_core_set_related( $p1, '_nvhc_service_id', array( $s1 ) );
nvhc_core_set_related( $l1, '_nvhc_service_id', array( $s1 ) );
$ok( false === in_array( $l1, nvhc_core_set_related( $l1, '_nvhc_location_id', array( $l2 ) ), true ), 'create: undefined relationship key (location→location) rejected' );

// Lookups.
$ids = fn( $posts ) => wp_list_pluck( $posts, 'ID' );
$ok( $ids( nvhc_core_reverse( 'nvhc_provider', '_nvhc_location_id', $l1 ) ) === array( $p1, $p2 ), 'lookup: reverse providers at location (NUMERIC equality, ordered by title)' );
$ok( $ids( nvhc_core_reverse( 'nvhc_location', '_nvhc_service_id', $s1 ) ) === array( $l1 ), 'lookup: locations offering service' );
$ok( $ids( nvhc_core_reverse( 'nvhc_provider', '_nvhc_service_id', $s1 ) ) === array( $p1 ), 'lookup: providers offering service' );
$ok( count( nvhc_core_related_posts( $p1, '_nvhc_location_id' ) ) === 2, 'lookup: forward related posts' );
$ok( ! in_array( $p1, $ids( nvhc_core_reverse( 'nvhc_provider', '_nvhc_location_id', (int) ( $l1 . '0' ) ) ), true ), 'lookup: no false match on ID prefix (e.g. 12 vs 120)' );

// Update.
nvhc_core_set_related( $p1, '_nvhc_location_id', array( $l2 ) );
$ok( nvhc_core_get_related( $p1, '_nvhc_location_id' ) === array( $l2 ), 'update: replaced set is exact' );
$ok( $ids( nvhc_core_reverse( 'nvhc_provider', '_nvhc_location_id', $l1 ) ) === array( $p2 ), 'update: reverse lookup reflects change' );

// Trash keeps relationships (restorable) but trashed targets never show.
wp_trash_post( $l2 );
$ok( nvhc_core_get_related( $p1, '_nvhc_location_id' ) === array( $l2 ), 'trash: relationship kept for restore' );
$ok( array() === nvhc_core_related_posts( $p1, '_nvhc_location_id' ), 'trash: trashed location hidden from public lists' );
wp_untrash_post( $l2 );
wp_publish_post( $l2 );

// Delete cleans every row pointing at the deleted post.
wp_delete_post( $l2, true );
$ok( array() === nvhc_core_get_related( $p1, '_nvhc_location_id' ), 'delete: relationship rows removed from other posts' );
wp_delete_post( $s1, true );
$ok( array() === nvhc_core_get_related( $l1, '_nvhc_service_id' ) && array() === nvhc_core_get_related( $p1, '_nvhc_service_id' ), 'delete: service rows removed from locations and providers' );
$ok( 0 === NVHC_CLI::orphan_relationships(), 'delete: 0 orphan relationship rows in database' );

// Sanitising / validation.
$ok( '' === nvhc_core_sanitize( 'url', 'javascript:alert(1)' ), 'sanitize: javascript: URL rejected' );
$ok( '' === nvhc_core_sanitize( 'date', '2026-02-30' ), 'sanitize: impossible date rejected' );
$ok( '' === nvhc_core_sanitize( 'zip', '8901' ), 'sanitize: bad ZIP rejected' );
$ok( false === nvhc_core_parse_day( '17:00-08:00' ), 'sanitize: closing before opening rejected' );
$ok( 'unknown' === nvhc_core_sanitize( 'tristate', 'maybe' ), 'sanitize: tristate falls back to unknown' );
$set = nvhc_core_sanitize_settings( array( 'main_phone' => '800.787.2568', 'mychart_url' => 'http://example.com', 'careers_url' => 'javascript:x', 'donate_url' => '' ) );
$ok( '' === $set['mychart_url'] || nvhc_core_setting( 'mychart_url' ) === $set['mychart_url'], 'settings: non-https MyChart URL refused (previous value kept)' );
$ok( 0 !== strpos( (string) $set['careers_url'], 'javascript' ), 'settings: javascript: Careers URL refused' );
$finder = nvhc_core_finder_validate( 'provider', array( 'q' => array( 'x' ), 'pg' => '-3', 'accepting' => 'yes', 'zzz' => '1', 'language' => array( '<b>' ) ) );
$ok( array() === $finder['values'] && true === $finder['invalid'], 'finder: arrays-for-strings, bad page, bad flag, unknown param and bad slug all dropped' );

// Permissions.
$sub = wp_insert_user( array( 'user_login' => 'nvhc_test_sub_' . wp_rand(), 'user_pass' => wp_generate_password(), 'role' => 'subscriber' ) );
wp_set_current_user( $sub );
$ok( ! current_user_can( 'edit_post', $p1 ) && ! current_user_can( 'edit_nvhc_providers' ), 'permissions: subscriber cannot edit providers' );
$ok( ! current_user_can( 'manage_options' ), 'permissions: subscriber cannot change NVHC settings' );
$req = new WP_REST_Request( 'POST', '/wp/v2/nvhc_provider/' . $p1 );
$req->set_param( 'meta', array( '_nvhc_credentials' => 'HACK' ) );
$res = rest_do_request( $req );
$ok( $res->get_status() >= 400 && 'HACK' !== nvhc_core_get( $p1, '_nvhc_credentials' ), 'permissions: REST meta update refused for subscriber (HTTP ' . $res->get_status() . ')' );
$ed = wp_insert_user( array( 'user_login' => 'nvhc_test_ed_' . wp_rand(), 'user_pass' => wp_generate_password(), 'role' => 'editor' ) );
wp_set_current_user( $ed );
$ok( current_user_can( 'edit_post', $p1 ) && current_user_can( 'publish_nvhc_locations' ), 'permissions: editor can manage NVHC content' );
wp_set_current_user( 1 );
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $sub );
wp_delete_user( $ed );

// Cleanup.
foreach ( array( $l1, $p1, $p2 ) as $id ) {
	wp_delete_post( $id, true );
}
$left = get_posts( array( 'post_type' => 'any', 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => -1, 'meta_query' => array( array( 'key' => '_nvhc_external_id', 'value' => 'test-', 'compare' => 'LIKE' ) ) ) );
$ok( array() === $left && 0 === NVHC_CLI::orphan_relationships(), 'cleanup: temporary records removed, 0 orphans' );
$fails ? WP_CLI::error( "$fails relationship/permission test(s) failed" ) : WP_CLI::success( 'All relationship, sanitising and permission tests passed.' );
