<?php
/**
 * Proof of consent: a random id per visitor, the time, the banner version and the choice.
 * No IP address unless the operator explicitly enables a shortened one.
 */

defined( 'ABSPATH' ) || exit;

// The plugin's own tables have no WordPress API, so $wpdb is used directly. Table names are built
// from $wpdb->prefix and fixed names; every value goes through prepare() or insert/update/delete.
// The data changes with every request it serves, so it is not cached.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

class PSCB_Consent_Log {
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'pscb_consents';
	}

	public static function init() {
		add_action( 'pscb_daily', array( __CLASS__, 'purge' ) );
		add_action( 'admin_post_pscb_export', array( __CLASS__, 'export' ) );
	}

	/** "stat:1,mkt:0,med:1" plus ";off:meta,gads" for services switched off one by one. */
	public static function encode_choices( array $c, array $off = array() ) {
		$parts = array();
		foreach ( array( 'stat', 'mkt', 'med' ) as $k ) {
			$parts[] = $k . ':' . ( empty( $c[ $k ] ) ? 0 : 1 );
		}
		return implode( ',', $parts ) . ( $off ? ';off:' . implode( ',', $off ) : '' );
	}

	public static function decode_off( $s ) {
		$pos = strpos( (string) $s, ';off:' );
		return false === $pos ? array() : array_values( array_filter( explode( ',', substr( $s, $pos + 5 ) ) ) );
	}

	public static function decode_choices( $s ) {
		$out = array( 'stat' => false, 'mkt' => false, 'med' => false );
		$s   = explode( ';', (string) $s )[0];
		foreach ( explode( ',', $s ) as $p ) {
			$kv = explode( ':', $p );
			if ( 2 === count( $kv ) && isset( $out[ $kv[0] ] ) ) {
				$out[ $kv[0] ] = '1' === $kv[1];
			}
		}
		return $out;
	}

	public static function add( $uid, $version, $action, array $choices, array $off = array() ) {
		global $wpdb;
		$ip = null;
		if ( PSCB_Settings::get( 'store_ip' ) && ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = self::shorten_ip( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) );
		}
		return (bool) $wpdb->insert(
			self::table(),
			array(
				'uid'     => $uid,
				'created' => current_time( 'mysql', true ),
				'version' => (int) $version,
				'action'  => $action,
				'choices' => self::encode_choices( $choices, $off ),
				'ip'      => $ip,
			)
		);
	}

	/** 192.168.1.23 → 192.168.1.0, IPv6 keeps the first three groups. */
	public static function shorten_ip( $ip ) {
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			return preg_replace( '/\.\d+$/', '.0', $ip );
		}
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$g = explode( ':', $ip );
			return implode( ':', array_slice( $g, 0, 3 ) ) . '::';
		}
		return null;
	}

	public static function purge() {
		global $wpdb;
		$years = (int) PSCB_Settings::get( 'retention_years' );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created < %s', self::table(), gmdate( 'Y-m-d H:i:s', strtotime( "-{$years} years" ) ) ) );
	}

	/** How many consents are stored. */
	public static function count() {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', self::table() ) );
	}

	/** Every stored consent as a CSV file, for the site owner's own records. */
	public static function export() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'pscb_export' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'prostyle-cookie-banner' ) );
		}
		global $wpdb;
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=consent-log-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'uid', 'created_utc', 'version', 'action', 'statistics', 'marketing', 'external_media', 'services_off', 'ip_shortened' ), ',', '"', '\\' );
		$offset = 0;
		do {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT uid, created, version, action, choices, ip FROM %i ORDER BY id ASC LIMIT 1000 OFFSET %d', self::table(), $offset ), ARRAY_A );
			foreach ( $rows as $r ) {
				$c = self::decode_choices( $r['choices'] );
				fputcsv( $out, array( $r['uid'], $r['created'], $r['version'], $r['action'], (int) $c['stat'], (int) $c['mkt'], (int) $c['med'], implode( ' ', self::decode_off( $r['choices'] ) ), (string) $r['ip'] ), ',', '"', '\\' );
			}
			$offset += 1000;
		} while ( count( $rows ) === 1000 );
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Streams the CSV to the browser; WP_Filesystem only writes files.
		exit;
	}
}
