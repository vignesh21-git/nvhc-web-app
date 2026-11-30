<?php
/**
 * WP-CLI: wp nvhc import|export|demo
 *
 * Import order: services -> locations -> providers (references by external_id).
 * Idempotent (matches external_id), never deletes. Rows are validated before ANY write:
 * if any row fails, nothing is written.
 *
 * @package nvhc-core
 */

defined( 'ABSPATH' ) || exit;

/** NVHC data tools. */
class NVHC_CLI {

	/** CSV columns per type (exact header required). */
	public static function columns( $type ) {
		$c = array(
			'services'  => array( 'external_id', 'title', 'summary', 'audience', 'expect', 'synonyms', 'demo' ),
			'locations' => array( 'external_id', 'name', 'type', 'street', 'city', 'state', 'zip', 'phone', 'hours_mon', 'hours_tue', 'hours_wed', 'hours_thu', 'hours_fri', 'hours_sat', 'hours_sun', 'hours_note', 'services', 'appointment_info', 'pharmacy_info', 'access_info', 'closure_text', 'closure_start', 'closure_end', 'source_url', 'verified_on', 'lat', 'lng', 'demo' ),
			'providers' => array( 'external_id', 'name', 'credentials', 'specialties', 'languages', 'populations', 'services', 'locations', 'accepting_new', 'telehealth', 'bio', 'demo' ),
		);
		return $c[ $type ] ?? null;
	}

	/** Post type per CSV type. */
	private static function post_type( $type ) {
		return array( 'services' => 'nvhc_service', 'locations' => 'nvhc_location', 'providers' => 'nvhc_provider' )[ $type ];
	}

	/**
	 * Import a CSV.
	 *
	 * ## OPTIONS
	 * <type>
	 * : services|locations|providers
	 * <file>
	 * : CSV path (UTF-8, header row)
	 * [--dry-run]
	 * : Validate and report only.
	 * [--demo]
	 * : Demo import: every row must have demo=1 (fictional providers are rejected otherwise).
	 *
	 * @when after_wp_load
	 */
	public function import( $args, $assoc ) {
		list( $type, $file ) = $args;
		$cols = self::columns( $type );
		if ( ! $cols ) {
			WP_CLI::error( 'Type must be services, locations or providers.' );
		}
		$rows   = self::read_csv( $file, $cols );
		$demo   = ! empty( $assoc['demo'] );
		$errors = array();
		$plan   = array();
		foreach ( $rows as $i => $row ) {
			$line = $i + 2;
			$res  = self::validate_row( $type, $row, $demo );
			if ( $res['errors'] ) {
				foreach ( $res['errors'] as $e ) {
					$errors[] = "line {$line} ({$row['external_id']}): {$e}";
				}
				continue;
			}
			$plan[] = $res['data'];
		}
		$existing = 0;
		foreach ( $plan as $p ) {
			if ( nvhc_core_find_by_external_id( self::post_type( $type ), $p['external_id'] ) ) {
				++$existing;
			}
		}
		WP_CLI::log( sprintf( '%s: %d rows, %d valid, %d invalid; %d would update, %d would create.', $type, count( $rows ), count( $plan ), count( $rows ) - count( $plan ), $existing, count( $plan ) - $existing ) );
		foreach ( $errors as $e ) {
			WP_CLI::warning( $e );
		}
		if ( $errors ) {
			WP_CLI::error( 'Validation failed. Nothing was written.' );
		}
		if ( ! empty( $assoc['dry-run'] ) ) {
			WP_CLI::success( 'Dry run: no changes made.' );
			return;
		}
		wp_defer_term_counting( true );
		foreach ( $plan as $p ) {
			self::write( $type, $p );
		}
		wp_defer_term_counting( false );
		WP_CLI::success( sprintf( 'Imported %d %s.', count( $plan ), $type ) );
	}

	/** Read CSV and require exact header. */
	private static function read_csv( $file, $cols ) {
		if ( ! is_readable( $file ) ) {
			WP_CLI::error( "Cannot read {$file}" );
		}
		$fh     = fopen( $file, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$header = fgetcsv( $fh, 0, ',', '"', '\\' );
		if ( $header && isset( $header[0] ) ) {
			$header[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $header[0] );
		}
		if ( $header !== $cols ) {
			WP_CLI::error( "Header mismatch.\nExpected: " . implode( ',', $cols ) . "\nFound:    " . implode( ',', (array) $header ) );
		}
		$rows = array();
		while ( ( $r = fgetcsv( $fh, 0, ',', '"', '\\' ) ) !== false ) {
			if ( array( null ) === $r || ( 1 === count( $r ) && '' === trim( (string) $r[0] ) ) ) {
				continue;
			}
			if ( count( $r ) !== count( $cols ) ) {
				WP_CLI::error( 'Row ' . ( count( $rows ) + 2 ) . ' has ' . count( $r ) . ' columns; expected ' . count( $cols ) . '.' );
			}
			$rows[] = array_combine( $cols, array_map( 'trim', $r ) );
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return $rows;
	}

	/** Split a | list. */
	private static function multi( $v ) {
		return array_values( array_filter( array_map( 'trim', explode( '|', (string) $v ) ), 'strlen' ) );
	}

	/** Validate one row; returns errors + normalized data. */
	private static function validate_row( $type, $row, $demo ) {
		$e = array();
		$d = array( 'external_id' => preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $row['external_id'] ) ) );
		if ( '' === $d['external_id'] || $d['external_id'] !== strtolower( $row['external_id'] ) ) {
			$e[] = 'external_id must be lowercase letters, digits, - or _';
		}
		$is_demo = '1' === $row['demo'];
		if ( ! in_array( $row['demo'], array( '0', '1' ), true ) ) {
			$e[] = 'demo must be 0 or 1';
		}
		if ( $demo && ! $is_demo ) {
			$e[] = '--demo import requires demo=1 on every row';
		}
		$d['demo'] = $is_demo;
		$ref       = function ( $ids, $pt, $label ) use ( &$e ) {
			$out = array();
			foreach ( self::multi( $ids ) as $x ) {
				$id = nvhc_core_find_by_external_id( $pt, $x );
				if ( ! $id ) {
					$e[] = "unknown {$label} external_id '{$x}' (import {$label}s first)";
				} else {
					$out[] = $id;
				}
			}
			return $out;
		};
		if ( 'services' === $type ) {
			foreach ( array( 'title', 'summary' ) as $req ) {
				if ( '' === $row[ $req ] ) {
					$e[] = "{$req} is required";
				}
			}
			$d += array( 'title' => sanitize_text_field( $row['title'] ), 'summary' => sanitize_text_field( $row['summary'] ), '_nvhc_audience' => sanitize_textarea_field( $row['audience'] ), '_nvhc_expect' => sanitize_textarea_field( $row['expect'] ), '_nvhc_synonyms' => sanitize_text_field( $row['synonyms'] ) );
		} elseif ( 'locations' === $type ) {
			if ( '' === $row['name'] ) {
				$e[] = 'name is required';
			}
			if ( ! in_array( $row['type'], array( 'health-center', 'mobile-program', 'wic-office' ), true ) ) {
				$e[] = 'type must be health-center, mobile-program or wic-office';
			}
			// Real-location rule: a public source and verification date are mandatory.
			if ( '' === nvhc_core_sanitize( 'url', $row['source_url'] ) ) {
				$e[] = 'source_url is required (public, verifiable https URL)';
			}
			if ( ( '' === trim( $row['lat'] ) ) !== ( '' === trim( $row['lng'] ) ) ) {
				$e[] = 'lat and lng must both be set or both be empty';
			} elseif ( '' !== trim( $row['lat'] ) && ( '' === nvhc_core_sanitize( 'lat', $row['lat'] ) || '' === nvhc_core_sanitize( 'lng', $row['lng'] ) ) ) {
				$e[] = 'lat/lng must be decimal degrees (lat -90..90, lng -180..180)';
			}
			if ( '' === nvhc_core_sanitize( 'date', $row['verified_on'] ) ) {
				$e[] = 'verified_on is required (YYYY-MM-DD)';
			}
			foreach ( array( 'zip' => 'zip', 'state' => 'state', 'phone' => 'phone', 'closure_start' => 'date', 'closure_end' => 'date' ) as $f => $t ) {
				if ( '' !== $row[ $f ] && '' === nvhc_core_sanitize( $t, $row[ $f ] ) ) {
					$e[] = "{$f} is not a valid {$t}";
				}
			}
			$hours = array();
			foreach ( array_keys( nvhc_core_days() ) as $day ) {
				$parsed = nvhc_core_parse_day( $row[ 'hours_' . $day ] );
				if ( false === $parsed ) {
					$e[] = "hours_{$day} must be HH:MM-HH:MM[;HH:MM-HH:MM], 'closed' or empty";
				} elseif ( null !== $parsed ) {
					$hours[ $day ] = $parsed;
				}
			}
			$d += array(
				'title'                  => sanitize_text_field( $row['name'] ),
				'type'                   => $row['type'],
				'_nvhc_street'           => sanitize_text_field( $row['street'] ),
				'_nvhc_city'             => sanitize_text_field( $row['city'] ),
				'_nvhc_state'            => nvhc_core_sanitize( 'state', $row['state'] ),
				'_nvhc_zip'              => nvhc_core_sanitize( 'zip', $row['zip'] ),
				'_nvhc_phone'            => nvhc_core_sanitize( 'phone', $row['phone'] ),
				'_nvhc_hours'            => $hours ? wp_json_encode( $hours ) : '',
				'_nvhc_hours_note'       => sanitize_text_field( $row['hours_note'] ),
				'_nvhc_appointment_info' => sanitize_textarea_field( $row['appointment_info'] ),
				'_nvhc_pharmacy_info'    => sanitize_textarea_field( $row['pharmacy_info'] ),
				'_nvhc_access_info'      => sanitize_textarea_field( $row['access_info'] ),
				'_nvhc_closure_text'     => sanitize_text_field( $row['closure_text'] ),
				'_nvhc_closure_start'    => nvhc_core_sanitize( 'date', $row['closure_start'] ),
				'_nvhc_closure_end'      => nvhc_core_sanitize( 'date', $row['closure_end'] ),
				'_nvhc_source_url'       => nvhc_core_sanitize( 'url', $row['source_url'] ),
				'_nvhc_verified_on'      => nvhc_core_sanitize( 'date', $row['verified_on'] ),
				'_nvhc_lat'              => nvhc_core_sanitize( 'lat', $row['lat'] ),
				'_nvhc_lng'              => nvhc_core_sanitize( 'lng', $row['lng'] ),
				'rel'                    => array( '_nvhc_service_id' => $ref( $row['services'], 'nvhc_service', 'service' ) ),
			);
		} else {
			if ( '' === $row['name'] ) {
				$e[] = 'name is required';
			}
			// Providers in this demo are fictional: they MUST be flagged as demonstration data.
			if ( ! $is_demo ) {
				$e[] = 'providers must have demo=1 (fictional providers must be explicitly marked as demonstration data; real provider data is out of demo scope)';
			}
			foreach ( array( 'accepting_new', 'telehealth' ) as $f ) {
				if ( ! in_array( $row[ $f ], array( 'yes', 'no', 'unknown' ), true ) ) {
					$e[] = "{$f} must be yes, no or unknown";
				}
			}
			$d += array(
				'title'               => sanitize_text_field( $row['name'] ),
				'content'             => wp_kses_post( $row['bio'] ),
				'_nvhc_credentials'   => sanitize_text_field( $row['credentials'] ),
				'_nvhc_accepting_new' => nvhc_core_sanitize( 'tristate', $row['accepting_new'] ),
				'_nvhc_telehealth'    => nvhc_core_sanitize( 'tristate', $row['telehealth'] ),
				'terms'               => array( 'nvhc_specialty' => self::multi( $row['specialties'] ), 'nvhc_language' => self::multi( $row['languages'] ), 'nvhc_population' => self::multi( $row['populations'] ) ),
				'rel'                 => array(
					'_nvhc_service_id'  => $ref( $row['services'], 'nvhc_service', 'service' ),
					'_nvhc_location_id' => $ref( $row['locations'], 'nvhc_location', 'location' ),
				),
			);
		}
		return array( 'errors' => $e, 'data' => $d );
	}

	/** Create/update one record. */
	private static function write( $type, $d ) {
		$pt   = self::post_type( $type );
		$id   = nvhc_core_find_by_external_id( $pt, $d['external_id'] );
		$post = array( 'post_type' => $pt, 'post_title' => $d['title'], 'post_status' => 'publish' );
		if ( isset( $d['summary'] ) ) {
			$post['post_excerpt'] = $d['summary'];
		}
		if ( isset( $d['content'] ) ) {
			$post['post_content'] = $d['content'];
		}
		if ( $id ) {
			$post['ID'] = $id;
			wp_update_post( wp_slash( $post ), true );
		} else {
			$id = wp_insert_post( wp_slash( $post ), true );
			if ( is_wp_error( $id ) ) {
				WP_CLI::error( $id->get_error_message() );
			}
		}
		update_post_meta( $id, '_nvhc_external_id', $d['external_id'] );
		if ( $d['demo'] ) {
			update_post_meta( $id, '_nvhc_demo_data', '1' );
		} else {
			delete_post_meta( $id, '_nvhc_demo_data' );
		}
		foreach ( $d as $k => $v ) {
			if ( 0 === strpos( $k, '_nvhc_' ) ) {
				if ( '' === $v ) {
					delete_post_meta( $id, $k );
				} else {
					update_post_meta( $id, $k, $v );
				}
			}
		}
		if ( isset( $d['type'] ) ) {
			$labels = array( 'health-center' => 'Health Center', 'mobile-program' => 'Mobile Program', 'wic-office' => 'WIC Office' );
			$term   = self::ensure_term( $labels[ $d['type'] ], 'nvhc_location_type', $d['type'], false );
			wp_set_object_terms( $id, array( $term ), 'nvhc_location_type' );
		}
		foreach ( $d['terms'] ?? array() as $tax => $names ) {
			$ids = array();
			foreach ( $names as $n ) {
				$ids[] = self::ensure_term( $n, $tax, sanitize_title( $n ), $d['demo'] );
			}
			wp_set_object_terms( $id, $ids, $tax );
		}
		foreach ( $d['rel'] ?? array() as $key => $ids ) {
			nvhc_core_set_related( $id, $key, $ids );
		}
		return $id;
	}

	/** Get or create a term; mark demo-created terms. */
	private static function ensure_term( $name, $tax, $slug, $demo ) {
		$t = get_term_by( 'slug', $slug, $tax );
		if ( $t ) {
			return (int) $t->term_id;
		}
		$r = wp_insert_term( $name, $tax, array( 'slug' => $slug ) );
		if ( is_wp_error( $r ) ) {
			WP_CLI::error( $r->get_error_message() );
		}
		if ( $demo ) {
			update_term_meta( $r['term_id'], '_nvhc_demo_data', '1' );
		}
		return (int) $r['term_id'];
	}

	/**
	 * Export to the same CSV format (external IDs, never database IDs).
	 *
	 * ## OPTIONS
	 * <type>
	 * : services|locations|providers
	 * [--file=<file>]
	 * : Output path (default STDOUT).
	 * [--demo-only]
	 * : Only records flagged as demo data.
	 *
	 * @when after_wp_load
	 */
	public function export( $args, $assoc ) {
		$type = $args[0];
		$cols = self::columns( $type );
		if ( ! $cols ) {
			WP_CLI::error( 'Type must be services, locations or providers.' );
		}
		$out = isset( $assoc['file'] ) ? fopen( $assoc['file'], 'w' ) : fopen( 'php://stdout', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		self::export_to( $out, $type, ! empty( $assoc['demo-only'] ) );
		if ( isset( $assoc['file'] ) ) {
			fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			WP_CLI::success( "Wrote {$assoc['file']}" );
		}
	}

	/** Write CSV rows for a type to a handle. */
	public static function export_to( $out, $type, $demo_only = false ) {
		$cols = self::columns( $type );
		fputcsv( $out, $cols, ',', '"', '\\' );
		$q = array( 'post_type' => self::post_type( $type ), 'post_status' => 'any', 'posts_per_page' => -1, 'orderby' => 'ID', 'order' => 'ASC' );
		if ( $demo_only ) {
			$q['meta_query'] = array( array( 'key' => '_nvhc_demo_data', 'value' => '1' ) );
		}
		$ext   = fn( $ids ) => implode( '|', array_filter( array_map( fn( $i ) => nvhc_core_get( $i, '_nvhc_external_id' ), $ids ) ) );
		$names = fn( $id, $tax ) => implode( '|', wp_get_post_terms( $id, $tax, array( 'fields' => 'names' ) ) );
		$count = 0;
		foreach ( get_posts( $q ) as $p ) {
			$g   = fn( $k ) => nvhc_core_get( $p->ID, $k );
			$row = array( 'external_id' => $g( '_nvhc_external_id' ), 'demo' => nvhc_core_is_demo( $p->ID ) ? '1' : '0' );
			if ( 'services' === $type ) {
				$row += array( 'title' => $p->post_title, 'summary' => $p->post_excerpt, 'audience' => $g( '_nvhc_audience' ), 'expect' => $g( '_nvhc_expect' ), 'synonyms' => $g( '_nvhc_synonyms' ) );
			} elseif ( 'locations' === $type ) {
				$types = wp_get_post_terms( $p->ID, 'nvhc_location_type', array( 'fields' => 'slugs' ) );
				$hours = nvhc_core_hours( $p->ID );
				$row  += array( 'name' => $p->post_title, 'type' => $types[0] ?? '', 'street' => $g( '_nvhc_street' ), 'city' => $g( '_nvhc_city' ), 'state' => $g( '_nvhc_state' ), 'zip' => $g( '_nvhc_zip' ), 'phone' => $g( '_nvhc_phone' ), 'hours_note' => $g( '_nvhc_hours_note' ), 'services' => $ext( nvhc_core_get_related( $p->ID, '_nvhc_service_id' ) ), 'appointment_info' => $g( '_nvhc_appointment_info' ), 'pharmacy_info' => $g( '_nvhc_pharmacy_info' ), 'access_info' => $g( '_nvhc_access_info' ), 'closure_text' => $g( '_nvhc_closure_text' ), 'closure_start' => $g( '_nvhc_closure_start' ), 'closure_end' => $g( '_nvhc_closure_end' ), 'source_url' => $g( '_nvhc_source_url' ), 'verified_on' => $g( '_nvhc_verified_on' ), 'lat' => $g( '_nvhc_lat' ), 'lng' => $g( '_nvhc_lng' ) );
				foreach ( array_keys( nvhc_core_days() ) as $day ) {
					$row[ 'hours_' . $day ] = array_key_exists( $day, $hours ) ? ( $hours[ $day ] ? implode( ';', array_map( fn( $r ) => $r[0] . '-' . $r[1], $hours[ $day ] ) ) : 'closed' ) : '';
				}
			} else {
				$row += array( 'name' => $p->post_title, 'credentials' => $g( '_nvhc_credentials' ), 'specialties' => $names( $p->ID, 'nvhc_specialty' ), 'languages' => $names( $p->ID, 'nvhc_language' ), 'populations' => $names( $p->ID, 'nvhc_population' ), 'services' => $ext( nvhc_core_get_related( $p->ID, '_nvhc_service_id' ) ), 'locations' => $ext( nvhc_core_get_related( $p->ID, '_nvhc_location_id' ) ), 'accepting_new' => $g( '_nvhc_accepting_new' ) ?: 'unknown', 'telehealth' => $g( '_nvhc_telehealth' ) ?: 'unknown', 'bio' => $p->post_content );
			}
			fputcsv( $out, array_map( fn( $c ) => $row[ $c ] ?? '', $cols ), ',', '"', '\\' );
			++$count;
		}
		return $count;
	}

	/**
	 * Demo data: status | remove.
	 *
	 * ## OPTIONS
	 * <action>
	 * : status|remove
	 * [--yes]
	 * : Required for remove.
	 * [--backup-dir=<dir>]
	 * : Where to write the pre-removal backup (default: <ABSPATH>/../backups).
	 * [--skip-db-backup]
	 * : Required on MySQL/MariaDB, where this command cannot dump the database itself.
	 *   Pass it only after taking a database dump (e.g. mysqldump or host backup).
	 *
	 * @when after_wp_load
	 */
	public function demo( $args, $assoc ) {
		$action = $args[0] ?? 'status';
		$counts = self::demo_counts();
		if ( 'status' === $action ) {
			foreach ( $counts as $k => $v ) {
				WP_CLI::log( sprintf( '%-20s %d', $k, $v ) );
			}
			return;
		}
		if ( 'remove' !== $action ) {
			WP_CLI::error( 'Action must be status or remove.' );
		}
		if ( empty( $assoc['yes'] ) ) {
			WP_CLI::error( 'Refusing to remove demo data without --yes.' );
		}
		$on_sqlite = defined( 'FQDB' ) && class_exists( 'SQLite3' );
		if ( ! $on_sqlite && empty( $assoc['skip-db-backup'] ) ) {
			// Production databases: this command cannot take a full database backup itself, so it refuses
			// to delete anything until the operator confirms a dump exists. Nothing has been changed.
			WP_CLI::error( 'Not on SQLite: take a database dump first, then re-run with --skip-db-backup. Nothing was removed.' );
		}
		// 1. Backup first: CSV export of flagged records + WAL-safe SQLite copy when on SQLite.
		$dir = rtrim( $assoc['backup-dir'] ?? dirname( untrailingslashit( ABSPATH ) ) . '/backups', '/' ) . '/demo-export-' . gmdate( 'Ymd-His' );
		if ( ! wp_mkdir_p( $dir ) ) {
			WP_CLI::error( "Cannot create backup dir {$dir}" );
		}
		foreach ( array( 'services', 'locations', 'providers' ) as $t ) {
			$fh = fopen( "{$dir}/{$t}.csv", 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			self::export_to( $fh, $t, true );
			fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		if ( $on_sqlite ) {
			$src = new SQLite3( FQDB, SQLITE3_OPEN_READONLY );
			$dst = new SQLite3( "{$dir}/database.sqlite" );
			if ( ! $src->backup( $dst ) || 'ok' !== $dst->querySingle( 'PRAGMA integrity_check' ) ) {
				WP_CLI::error( 'Database backup failed or did not verify. Nothing was removed.' );
			}
			$dst->close();
		} else {
			WP_CLI::warning( 'Not on SQLite: CSV backups written; the operator confirmed a database dump (--skip-db-backup).' );
		}
		WP_CLI::log( "Backup written to {$dir}" );
		// 2. Remove flagged posts, their revisions and meta. Explicit types: 'any' skips types excluded from search (nvhc_alert).
		$ids = get_posts( array( 'post_type' => array( 'nvhc_provider', 'nvhc_location', 'nvhc_service', 'nvhc_alert', 'page', 'post', 'attachment' ), 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_nvhc_demo_data', 'value' => '1' ) ) ) );
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
		// 3. Remove demo-created terms that are now unused.
		$terms_removed = 0;
		foreach ( array( 'nvhc_specialty', 'nvhc_language', 'nvhc_population', 'nvhc_location_type' ) as $tax ) {
			foreach ( get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'meta_key' => '_nvhc_demo_data', 'meta_value' => '1' ) ) as $t ) {
				$objects = get_objects_in_term( $t->term_id, $tax );
				if ( ! $objects ) {
					wp_delete_term( $t->term_id, $tax );
					++$terms_removed;
				}
			}
		}
		flush_rewrite_rules( false );
		// 4. Verify.
		$after   = self::demo_counts();
		$orphans = self::orphan_relationships();
		WP_CLI::log( sprintf( 'Removed %d posts and %d terms.', count( $ids ), $terms_removed ) );
		if ( array_sum( $after ) || $orphans ) {
			WP_CLI::error( sprintf( 'Verification failed: %d flagged items and %d orphan relationship rows remain.', array_sum( $after ), $orphans ) );
		}
		WP_CLI::success( 'All demo data removed and verified (0 flagged records, 0 orphan relationship rows).' );
	}

	/** Counts of flagged records. */
	private static function demo_counts() {
		$out = array();
		foreach ( array( 'nvhc_provider', 'nvhc_location', 'nvhc_service', 'nvhc_alert', 'page', 'post', 'attachment' ) as $pt ) {
			$out[ $pt ] = count( get_posts( array( 'post_type' => $pt, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_nvhc_demo_data', 'value' => '1' ) ) ) ) );
		}
		return $out;
	}

	/** Relationship rows pointing at posts that no longer exist. */
	public static function orphan_relationships() {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} pm LEFT JOIN {$wpdb->posts} p ON p.ID = CAST(pm.meta_value AS UNSIGNED) WHERE pm.meta_key IN ('_nvhc_location_id','_nvhc_service_id') AND p.ID IS NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}

WP_CLI::add_command( 'nvhc', 'NVHC_CLI' );
