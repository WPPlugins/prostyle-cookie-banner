<?php
/**
 * REST API. Public: consent records. Admin: everything the dashboard does.
 */

defined( 'ABSPATH' ) || exit;

class PSCB_Rest {
	const NS = 'pscb/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		// Public on purpose: every visitor stores their own choice here. consent() checks every value:
		// a valid visitor id, banner version and action, and limits how often one address may write.
		register_rest_route( self::NS, '/consent', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'consent' ), 'permission_callback' => '__return_true' ) );

		$admin = function () {
			return current_user_can( 'manage_options' );
		};
		$map   = array(
			'state'        => array( 'GET', 'state' ),
			'settings'     => array( 'POST', 'settings' ),
			'scan'         => array( 'POST', 'scan' ),
			'live'         => array( 'POST', 'live' ),
			'reask'        => array( 'POST', 'reask' ),
			'service'      => array( 'POST', 'service' ),
			'client-error' => array( 'POST', 'client_error' ),
			'safe-off'     => array( 'POST', 'safe_off' ),
			'host'         => array( 'POST', 'host' ),
			'cookie'       => array( 'POST', 'cookie' ),
			'classify'     => array( 'POST', 'classify' ),
			'purge'        => array( 'POST', 'purge' ),
		);
		foreach ( $map as $route => $def ) {
			register_rest_route(
				self::NS,
				'/admin/' . $route,
				array(
					'methods'             => $def[0],
					'callback'            => array( __CLASS__, $def[1] ),
					'permission_callback' => $admin,
				)
			);
		}
	}

	/** Simple per-visitor limit; the IP is only hashed with an hourly salt, never stored. */
	private static function rate_ok( $key, $max ) {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$k  = 'pscb_rl_' . $key . '_' . substr( md5( $ip . wp_salt( 'nonce' ) . gmdate( 'YmdH' ) ), 0, 16 );
		$n  = (int) get_transient( $k );
		if ( $n >= $max ) {
			return false;
		}
		set_transient( $k, $n + 1, HOUR_IN_SECONDS );
		return true;
	}

	public static function consent( WP_REST_Request $r ) {
		// Many visitors can share one address (proxy, company network), so the limit per address is high.
		if ( ! self::rate_ok( 'c', 600 ) ) {
			return new WP_Error( 'pscb_rate', 'Too many requests', array( 'status' => 429 ) );
		}
		$uid = $r->get_param( 'uid' );
		$a   = $r->get_param( 'a' );
		$uid = is_string( $uid ) ? $uid : '';
		$a   = is_string( $a ) ? $a : '';
		$v   = absint( $r->get_param( 'v' ) );
		$c   = $r->get_param( 'c' );
		$c   = is_array( $c ) ? $c : array();
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $uid ) || $v < 1 || $v > PSCB_Settings::version() || ! in_array( $a, array( 'accept_all', 'reject_all', 'custom' ), true ) ) {
			return new WP_Error( 'pscb_invalid', 'Invalid consent', array( 'status' => 400 ) );
		}
		$choices = array();
		foreach ( array( 'stat', 'mkt', 'med' ) as $k ) {
			$choices[ $k ] = ! empty( $c[ $k ] );
		}
		// Services switched off one by one; only ids the site actually uses are kept.
		$known = PSCB_Settings::known_services();
		$off   = array();
		$list = $r->get_param( 'off' );
		foreach ( array_slice( is_array( $list ) ? $list : array(), 0, 60 ) as $id ) {
			$id = is_string( $id ) ? sanitize_key( $id ) : '';
			if ( isset( $known[ $id ] ) && ! empty( $choices[ $known[ $id ]['cat'] ] ) ) {
				$off[] = $id;
			}
		}
		PSCB_Consent_Log::add( $uid, $v, $a, $choices, array_values( array_unique( $off ) ) );
		return array( 'ok' => true );
	}

	/* ---------- admin ---------- */

	public static function state() {
		return PSCB_Admin::state();
	}

	/** A cookie set before consent is marked as technically required. */
	public static function cookie( WP_REST_Request $r ) {
		$name = sanitize_text_field( (string) $r->get_param( 'name' ) );
		if ( $name ) {
			$ess   = (array) PSCB_Settings::get( 'ess_cookies' );
			$ess[] = $name;
			PSCB_Settings::update( array( 'ess_cookies' => $ess ) );
			PSCB_Settings::event( 'cookie_ess', array( 'name' => $name ) );
		}
		return PSCB_Admin::state();
	}

	/**
	 * Decide about an unknown server: allow it (the site needs it, it loads without
	 * consent), keep it blocked, or take an allowed server back.
	 */
	public static function host( WP_REST_Request $r ) {
		$host = PSCB_Settings::clean_host( $r->get_param( 'host' ) );
		$mode = (string) $r->get_param( 'mode' );
		if ( ! $host ) {
			return new WP_Error( 'pscb_invalid', 'Invalid host', array( 'status' => 400 ) );
		}
		if ( 'allow' === $mode ) {
			$allow = (array) PSCB_Settings::get( 'allow_hosts' );
			if ( ! in_array( $host, $allow, true ) ) {
				$allow[] = $host;
			}
			PSCB_Settings::update( array( 'allow_hosts' => $allow ) );
			PSCB_Settings::set_unknown_status( $host, 'allowed' );
			PSCB_Settings::event( 'allowed', array( 'host' => $host ) );
		} elseif ( 'block' === $mode ) {
			PSCB_Settings::set_unknown_status( $host, 'blocked' );
			PSCB_Settings::event( 'kept_blocked', array( 'host' => $host ) );
		} elseif ( 'unallow' === $mode ) {
			// Taken back: the server is blocked again and waits for a new decision.
			PSCB_Settings::update( array( 'allow_hosts' => array_values( array_diff( (array) PSCB_Settings::get( 'allow_hosts' ), array( $host ) ) ) ) );
			PSCB_Settings::set_unknown_status( $host, 'new' );
		} else {
			return new WP_Error( 'pscb_invalid', 'Invalid mode', array( 'status' => 400 ) );
		}
		return PSCB_Admin::state();
	}

	/** Decide about an unknown host: make it a service, allow it as essential, or keep it blocked. */
	public static function classify( WP_REST_Request $r ) {
		if ( 'service' !== (string) $r->get_param( 'mode' ) ) {
			return self::host( $r );
		}
		$host = PSCB_Settings::clean_host( $r->get_param( 'host' ) );
		if ( ! $host ) {
			return new WP_Error( 'pscb_invalid', 'Invalid host', array( 'status' => 400 ) );
		}
		$cat = (string) $r->get_param( 'cat' );
		if ( ! in_array( $cat, array( 'stat', 'mkt', 'med' ), true ) ) {
			return new WP_Error( 'pscb_invalid', 'Invalid category', array( 'status' => 400 ) );
		}
		$name     = sanitize_text_field( (string) $r->get_param( 'name' ) );
		$provider = sanitize_text_field( (string) $r->get_param( 'provider' ) );
		$purpose  = sanitize_text_field( (string) $r->get_param( 'purpose' ) );
		$land     = (string) $r->get_param( 'land' );
		PSCB_Settings::save_custom_service(
			'c_' . substr( sanitize_key( str_replace( '.', '_', $host ) ), 0, 40 ),
			array(
				'name'     => $name ? $name : $host,
				'provider' => $provider ? $provider : $host,
				'cat'      => $cat,
				'land'     => in_array( $land, array( 'eu', 'us_dpf', 'us', 'other' ), true ) ? $land : 'other',
				'purpose'  => $purpose,
				'cookies'  => array(),
				'hosts'    => array( $host ),
			)
		);
		PSCB_Settings::set_unknown_status( $host, 'service' );
		PSCB_Settings::event( 'classified', array( 'host' => $host, 'cat' => $cat ) );
		return PSCB_Admin::state();
	}

	/** "Empty cache": every page cache the plugin knows, right now. */
	public static function purge( WP_REST_Request $r ) {
		$done = PSCB_Cache::purge();
		return array( 'purged' => $done ) + PSCB_Admin::state();
	}

	public static function settings( WP_REST_Request $r ) {
		$patch = (array) $r->get_json_params();
		unset( $patch['live'] );
		PSCB_Settings::update( $patch );
		return PSCB_Admin::state();
	}

	public static function scan() {
		PSCB_Scanner::run();
		return PSCB_Admin::state();
	}

	public static function live( WP_REST_Request $r ) {
		$on = (bool) $r->get_param( 'on' );
		PSCB_Settings::update( array( 'live' => $on, 'setup_done' => true ) );
		if ( $on && 0 === PSCB_Settings::version() ) {
			PSCB_Settings::bump_version( 'live' );
		}
		PSCB_Settings::event( $on ? 'live_on' : 'live_off' );
		return PSCB_Admin::state();
	}

	public static function reask() {
		PSCB_Settings::bump_version( 'live' );
		return PSCB_Admin::state();
	}

	public static function service( WP_REST_Request $r ) {
		$id = sanitize_key( (string) $r->get_param( 'id' ) );
		if ( $r->get_param( 'remove' ) ) {
			PSCB_Settings::remove_service( $id );
		} elseif ( $r->get_param( 'cat' ) ) {
			PSCB_Settings::set_service_cat( $id, (string) $r->get_param( 'cat' ) );
		}
		return PSCB_Admin::state();
	}

	/** A script error in the dashboard, for the support log. */
	public static function client_error( WP_REST_Request $r ) {
		PSCB_Log::client( (string) $r->get_param( 'msg' ), (string) $r->get_param( 'where' ) );
		return array( 'ok' => true );
	}

	/** Emergency brake off: the banner shows on the site again. */
	public static function safe_off( WP_REST_Request $r ) {
		PSCB_Log::safe_off();
		return PSCB_Admin::state();
	}
}
