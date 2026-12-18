<?php
/**
 * Tables, defaults and scheduled jobs.
 */

defined( 'ABSPATH' ) || exit;

class PSCB_Install {
	const DB_VERSION = '3';

	public static function activate() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$wpdb->prefix}pscb_consents (
				id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
				uid CHAR(32) NOT NULL,
				created DATETIME NOT NULL,
				version INT UNSIGNED NOT NULL,
				action VARCHAR(16) NOT NULL,
				choices TEXT NOT NULL,
				ip VARCHAR(45) NULL,
				PRIMARY KEY  (id),
				KEY uid (uid),
				KEY created (created)
			) $charset;"
		);
		if ( ! get_option( 'pscb_scan_token' ) ) {
			add_option( 'pscb_scan_token', wp_generate_password( 40, false ), '', false );
		}
		if ( false === get_option( PSCB_Settings::OPT ) ) {
			add_option( PSCB_Settings::OPT, PSCB_Settings::defaults() );
			PSCB_Settings::event( 'installed' );
		}
		self::guess_legal_pages();
		if ( ! PSCB_Settings::get( 'setup_done' ) ) {
			set_transient( 'pscb_activation_redirect', 1, 60 );
		}
		if ( ! wp_next_scheduled( 'pscb_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'pscb_daily' );
		}
		update_option( 'pscb_db', self::DB_VERSION );
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'pscb_daily' );
	}

	/** Runs once after the plugin was updated, in the new code. */
	public static function check_version() {
		$was = get_option( 'pscb_seen_version' );
		if ( PSCB_VERSION === $was ) {
			return;
		}
		// Remembers when this version arrived, for "last updated".
		update_option( 'pscb_seen_version', PSCB_VERSION );
		update_option( 'pscb_updated_at', time(), false );
		if ( ! $was ) {
			return;
		}
		// The purge during the update ran the old code, which may not know every cache yet.
		// Once all plugins are loaded, the new code empties the caches again.
		add_action( 'wp_loaded', array( 'PSCB_Cache', 'purge' ) );
		PSCB_Log::add( 'info', 'update', 'Updated from ' . $was . ' to ' . PSCB_VERSION );
		// A new version may contain the fix, so the emergency brake is released.
		PSCB_Log::safe_off( 'update' );
		// The new version may know servers that were unknown so far.
		add_action( 'wp_loaded', array( 'PSCB_Library', 'resolve_unknown' ) );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'pscb_db' ) !== self::DB_VERSION ) {
			self::activate();
		}
	}

	/** Finds the legal notice and privacy pages by slug or title, so most sites need no setup. */
	public static function guess_legal_pages() {
		$legal = PSCB_Settings::get( 'legal' );
		$patch = array();
		if ( empty( $legal['privacy'] ) ) {
			$id = (int) get_option( 'wp_page_for_privacy_policy' );
			if ( ! $id || 'publish' !== get_post_status( $id ) ) {
				$id = self::find_page( array( 'datenschutz', 'datenschutzerklaerung', 'privacy-policy', 'privacy', 'datenschutzhinweise' ) );
			}
			if ( $id ) {
				$patch['privacy'] = $id;
			}
		}
		if ( empty( $legal['imprint'] ) ) {
			$id = self::find_page( array( 'impressum', 'imprint', 'legal-notice', 'legal' ) );
			if ( $id ) {
				$patch['imprint'] = $id;
			}
		}
		if ( $patch ) {
			PSCB_Settings::update( array( 'legal' => $patch ) );
		}
	}

	private static function find_page( array $slugs ) {
		foreach ( $slugs as $slug ) {
			$p = get_page_by_path( $slug );
			if ( $p && 'publish' === $p->post_status ) {
				return (int) $p->ID;
			}
		}
		return 0;
	}
}
