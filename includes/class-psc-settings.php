<?php
/**
 * Settings, active services, banner versions and the activity feed.
 */

defined( 'ABSPATH' ) || exit;

class PSCB_Settings {
	const OPT = 'pscb_settings';

	/** The banner design: bottom left, orange buttons, with the cookie icon to reopen the settings. */
	const DESIGN = array(
		'color'       => '#e28f00',
		'radius'      => 14,
		'logo_height' => 28,
	);

	public static function defaults() {
		return array(
			'live'            => false,
			'setup_done'      => false,
			'texts'           => array(
				'de' => array( 'title' => '', 'body' => '' ),
				'en' => array( 'title' => '', 'body' => '' ),
				'fr' => array( 'title' => '', 'body' => '' ),
				'es' => array( 'title' => '', 'body' => '' ),
			),
			'youth_note'      => true,
			'banner_lang'     => 'auto',
			'legal'           => array(
				'imprint' => 0,
				'privacy' => 0,
			),
			'consent_mode'    => true,
			'store_ip'        => false,
			'retention_years' => 3,
			'consent_months'  => 12,
			'allow_hosts'     => array(),
			'ess_cookies'     => array(),
			'disable_emoji'   => true,
			// Logo and name of the cookie banner in the banner, only if the owner turns it on.
			'brand'           => false,
		);
	}

	public static function all() {
		$d = self::defaults();
		$s = wp_parse_args( (array) get_option( self::OPT, array() ), $d );
		$s['legal'] = wp_parse_args( (array) $s['legal'], $d['legal'] );
		foreach ( PSCB_I18n::LANGS as $l ) {
			$s['texts'][ $l ] = wp_parse_args( isset( $s['texts'][ $l ] ) ? (array) $s['texts'][ $l ] : array(), $d['texts'][ $l ] );
		}
		return $s;
	}

	/** The design the banner is shown in. */
	public static function look() {
		return self::DESIGN;
	}

	public static function get( $key ) {
		$s = self::all();
		return isset( $s[ $key ] ) ? $s[ $key ] : null;
	}

	/** Merges a sanitised patch into the stored settings. */
	public static function update( array $patch ) {
		$s      = self::all();
		$before = self::visible( $s );
		if ( isset( $patch['texts'] ) && is_array( $patch['texts'] ) ) {
			foreach ( PSCB_I18n::LANGS as $lang ) {
				foreach ( array( 'title', 'body' ) as $f ) {
					if ( isset( $patch['texts'][ $lang ][ $f ] ) ) {
						$s['texts'][ $lang ][ $f ] = sanitize_textarea_field( $patch['texts'][ $lang ][ $f ] );
					}
				}
			}
		}
		if ( isset( $patch['legal'] ) && is_array( $patch['legal'] ) ) {
			foreach ( array( 'imprint', 'privacy' ) as $k ) {
				if ( isset( $patch['legal'][ $k ] ) ) {
					$s['legal'][ $k ] = absint( $patch['legal'][ $k ] );
				}
			}
		}
		$bools = array( 'consent_mode', 'store_ip', 'disable_emoji', 'live', 'setup_done', 'youth_note', 'brand' );
		foreach ( $bools as $b ) {
			if ( isset( $patch[ $b ] ) ) {
				$s[ $b ] = (bool) $patch[ $b ];
			}
		}
		if ( isset( $patch['banner_lang'] ) && in_array( $patch['banner_lang'], array_merge( array( 'auto', 'site' ), PSCB_I18n::LANGS ), true ) ) {
			$s['banner_lang'] = $patch['banner_lang'];
		}
		if ( isset( $patch['retention_years'] ) ) {
			$s['retention_years'] = max( 1, min( 10, (int) $patch['retention_years'] ) );
		}
		if ( isset( $patch['consent_months'] ) ) {
			$s['consent_months'] = max( 1, min( 13, (int) $patch['consent_months'] ) );
		}
		if ( isset( $patch['allow_hosts'] ) && is_array( $patch['allow_hosts'] ) ) {
			$s['allow_hosts'] = array_values( array_unique( array_filter( array_map( array( __CLASS__, 'clean_host' ), $patch['allow_hosts'] ) ) ) );
		}
		if ( isset( $patch['ess_cookies'] ) && is_array( $patch['ess_cookies'] ) ) {
			$s['ess_cookies'] = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $patch['ess_cookies'] ) ) ) );
		}
		update_option( self::OPT, $s );
		if ( $s['live'] && self::visible( $s ) !== $before ) {
			self::purge_later();
		}
		return $s;
	}

	/** The settings visitors see; when they change, cached pages are outdated. */
	private static function visible( array $s ) {
		$keys = array( 'live', 'brand', 'texts', 'youth_note', 'legal', 'banner_lang', 'consent_mode', 'consent_months', 'allow_hosts', 'ess_cookies' );
		return wp_json_encode( array_intersect_key( $s, array_flip( $keys ) ) );
	}

	/** Empties page caches once, at the end of the request. */
	public static function purge_later() {
		if ( ! has_action( 'shutdown', array( 'PSCB_Cache', 'purge' ) ) ) {
			add_action( 'shutdown', array( 'PSCB_Cache', 'purge' ) );
		}
	}

	public static function clean_host( $host ) {
		$host = strtolower( trim( (string) $host ) );
		$host = preg_replace( '#^[a-z]+://#', '', $host );
		$host = preg_replace( '#[/:].*$#', '', $host );
		$host = preg_replace( '/^www\./', '', $host );
		return preg_match( '/^[a-z0-9.-]+\.[a-z]{2,}$/', $host ) ? $host : '';
	}

	/* ---------- services ---------- */

	/** Active services: id => overrides (library) or full definition (custom, id "c_…"). */
	public static function services() {
		return (array) get_option( 'pscb_services', array() );
	}

	/** Every service the blocker knows: library plus custom ones, with category overrides applied. */
	public static function known_services() {
		$lib = PSCB_Library::all();
		foreach ( self::services() as $id => $def ) {
			if ( isset( $lib[ $id ] ) ) {
				if ( isset( $def['cat'] ) ) {
					$lib[ $id ]['cat'] = $def['cat'];
				}
			} elseif ( isset( $def['name'] ) ) {
				$lib[ $id ] = $def;
			}
		}
		return $lib;
	}

	/** Adds library services found on the site. Returns the ids that were new. */
	public static function add_services( array $ids ) {
		$svc = self::services();
		$new = array();
		foreach ( $ids as $id ) {
			if ( ! isset( $svc[ $id ] ) && PSCB_Library::get( $id ) ) {
				$svc[ $id ] = array( 'added' => time() );
				$new[]      = $id;
			}
		}
		if ( $new ) {
			update_option( 'pscb_services', $svc, false );
			self::bump_version( 'services' );
			foreach ( $new as $id ) {
				$lib = PSCB_Library::get( $id );
				self::event( 'svc_added', array( 'name' => $lib['name'] ) );
			}
		}
		return $new;
	}

	public static function save_custom_service( $id, array $def ) {
		$svc        = self::services();
		$svc[ $id ] = $def;
		update_option( 'pscb_services', $svc, false );
		self::bump_version( 'services' );
	}

	public static function set_service_cat( $id, $cat ) {
		$svc = self::services();
		if ( ! isset( $svc[ $id ] ) || ! in_array( $cat, array( 'ess', 'stat', 'mkt', 'med' ), true ) ) {
			return false;
		}
		$svc[ $id ]['cat'] = $cat;
		update_option( 'pscb_services', $svc, false );
		self::bump_version( 'services' );
		return true;
	}

	public static function remove_service( $id ) {
		$svc = self::services();
		unset( $svc[ $id ] );
		update_option( 'pscb_services', $svc, false );
		self::bump_version( 'services' );
	}

	/** Services shown to visitors and in the admin, resolved for $lang. Always includes the essentials. */
	public static function active_services( $lang ) {
		$known = self::known_services();
		$ids   = array_unique( array_merge( array( 'psc', 'wordpress' ), array_keys( self::services() ) ) );
		$out   = array();
		foreach ( $ids as $id ) {
			if ( ! isset( $known[ $id ] ) ) {
				continue;
			}
			$s       = $known[ $id ];
			$cookies = array();
			$longest = '';
			foreach ( (array) ( isset( $s['cookies'] ) ? $s['cookies'] : array() ) as $c ) {
				$cookies[] = array( $c[0], PSCB_I18n::pick( $c[1], $lang ), PSCB_I18n::duration( $c[2], $lang ) );
				if ( '' === $longest || PSCB_I18n::duration_months( $c[2] ) > PSCB_I18n::duration_months( $longest ) ) {
					$longest = $c[2];
				}
			}
			$out[] = array(
				'id'       => $id,
				'name'     => $s['name'],
				'provider' => PSCB_I18n::pick( $s['provider'], $lang ),
				'cat'      => $s['cat'],
				'land'     => isset( $s['land'] ) ? $s['land'] : 'other',
				'landText' => PSCB_I18n::land( isset( $s['land'] ) ? $s['land'] : 'other', $lang ),
				'purpose'  => PSCB_I18n::pick( isset( $s['purpose'] ) ? $s['purpose'] : '', $lang ),
				'cookies'  => $cookies,
				'longest'  => $longest ? PSCB_I18n::duration( $longest, $lang ) : '',
				'hosts'    => array_values( (array) ( isset( $s['hosts'] ) ? $s['hosts'] : array() ) ),
				'privacy'  => isset( $s['privacy'] ) ? $s['privacy'] : '',
				'custom'   => 0 === strpos( $id, 'c_' ),
				'kind'     => isset( $s['kind'] ) ? $s['kind'] : '',
				'added'    => (int) ( self::services()[ $id ]['added'] ?? 0 ),
			);
		}
		return $out;
	}

	/* ---------- unknown hosts ---------- */

	public static function unknown() {
		return (array) get_option( 'pscb_unknown', array() );
	}

	/** Records hosts nobody has classified yet. $hosts: host => [types]. */
	public static function record_unknown( array $hosts, $pages = 1 ) {
		if ( ! $hosts ) {
			return;
		}
		$u       = self::unknown();
		$changed = false;
		foreach ( $hosts as $host => $types ) {
			if ( ! isset( $u[ $host ] ) ) {
				// Keeps the option small; further unknown servers are still blocked, only not listed.
				if ( count( $u ) >= 200 ) {
					break;
				}
				$u[ $host ] = array(
					'first'  => time(),
					'types'  => array_values( array_unique( (array) $types ) ),
					'pages'  => $pages,
					'status' => 'new',
				);
				$changed    = true;
				self::event( 'unknown_found', array( 'host' => $host ) );
			} elseif ( array_diff( (array) $types, $u[ $host ]['types'] ) ) {
				$u[ $host ]['types'] = array_values( array_unique( array_merge( $u[ $host ]['types'], (array) $types ) ) );
				$changed             = true;
			}
		}
		if ( $changed ) {
			update_option( 'pscb_unknown', $u, false );
		}
	}

	public static function set_unknown_status( $host, $status ) {
		$u = self::unknown();
		if ( isset( $u[ $host ] ) ) {
			$u[ $host ]['status'] = $status;
			update_option( 'pscb_unknown', $u, false );
		}
	}

	/* ---------- versions ---------- */

	public static function version() {
		return (int) get_option( 'pscb_version', 0 );
	}

	/** Starts a new banner version and stores a snapshot of what visitors are asked. */
	public static function bump_version( $reason ) {
		if ( ! self::get( 'live' ) && 'live' !== $reason ) {
			// Before going live nobody has consented yet, so there is nothing to re-ask.
			return self::version();
		}
		self::purge_later();
		$v = self::version() + 1;
		update_option( 'pscb_version', $v );
		self::event( 'version', array( 'v' => $v, 'reason' => $reason ) );
		return $v;
	}

	/* ---------- activity feed ---------- */

	public static function event( $key, array $params = array() ) {
		$events = (array) get_option( 'pscb_events', array() );
		array_unshift(
			$events,
			array(
				'k' => $key,
				'p' => $params,
				't' => time(),
			)
		);
		update_option( 'pscb_events', array_slice( $events, 0, 40 ), false );
		PSCB_Log::add( 'info', 'setting', $key . ( $params ? ' ' . wp_json_encode( $params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : '' ) );
	}

	public static function events() {
		return (array) get_option( 'pscb_events', array() );
	}
}
