<?php
/**
 * Self-check: fetches the site's own pages without consent and records what would load and
 * which cookies the server sets.
 */

defined( 'ABSPATH' ) || exit;

class PSCB_Scanner {
	/** Pages per check, and how many of them are the most recently edited ones. */
	const PER_RUN = 25; // Technical batch size per request; the next check continues with the following pages.
	const RECENT  = 5;

	/** Where the round through all pages stands after the check that is running. */
	private static $next = null;

	/**
	 * Pages of one check: always the start page and the legal pages, the most recently edited
	 * pages, and then the next pages of a round through every page, post and product. So after a
	 * few checks every page has been checked once, and the round starts again.
	 */
	public static function urls() {
		$urls  = array( home_url( '/' ) );
		$legal = PSCB_Settings::get( 'legal' );
		foreach ( $legal as $id ) {
			if ( $id && 'publish' === get_post_status( $id ) ) {
				$urls[] = get_permalink( $id );
			}
		}
		// Every public content type: pages, posts, products and those of themes and plugins
		// (Avada documentation, portfolio …).
		$types = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
		$recent = get_posts(
			array(
				'post_type'   => $types,
				'post_status' => 'publish',
				'numberposts' => self::RECENT,
				'orderby'     => 'modified',
				'fields'      => 'ids',
			)
		);
		foreach ( $recent as $id ) {
			$urls[] = get_permalink( $id );
		}
		$all   = self::all_ids( $types );
		$round = self::round( count( $all ) );
		$pos   = min( $round['pos'], count( $all ) );
		$urls  = array_values( array_unique( array_filter( $urls ) ) );
		while ( count( $urls ) < self::PER_RUN && $pos < count( $all ) ) {
			$u = get_permalink( $all[ $pos ] );
			++$pos;
			if ( $u && ! in_array( $u, $urls, true ) ) {
				$urls[] = $u;
			}
		}
		if ( $pos >= count( $all ) ) {
			// Round complete: remember when it ran, the next check starts from the beginning.
			$round['full']  = array( $round['start'], time() );
			$round['start'] = time();
			$pos            = 0;
		}
		$round['pos']   = $pos;
		$round['seen']  = $round['full'] && 0 === $pos ? count( $all ) : $pos;
		$round['total'] = count( $all );
		self::$next     = $round;
		return array_slice( $urls, 0, self::PER_RUN );
	}

	/** Every published page, post and product, in a fixed order for the round. */
	private static function all_ids( array $types ) {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'        => $types,
					'post_status'      => 'publish',
					'numberposts'      => -1,
					'orderby'          => 'ID',
					'order'            => 'ASC',
					'fields'           => 'ids',
				)
			)
		);
	}

	private static function round( $total ) {
		$r = get_option( 'pscb_scan_round' );
		if ( ! is_array( $r ) ) {
			$r = array(
				'pos'   => 0,
				'start' => time(),
				'full'  => null,
			);
		}
		$r['total'] = $total;
		return $r;
	}

	public static function run() {
		$token     = (string) get_option( 'pscb_scan_token' );
		$site_host = PSCB_Library::host( home_url() );
		$pages     = array();
		$found     = array();
		$unknown   = array();
		$cookies   = array();
		$blocked   = 0;
		$errors    = 0;
		$nobanner  = 0;
		$cache     = array();

		foreach ( self::urls() as $url ) {
			$r = wp_remote_get(
				add_query_arg( 'pscb_scan', time(), $url ),
				array(
					'timeout'     => 20,
					'redirection' => 3,
					// A request to the own site, like WordPress' own loopback checks.
					'sslverify'   => (bool) apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core filter for requests to the own site (as in Site Health).
					'user-agent'  => 'ProstyleCookieBanner-Scanner/' . PSCB_VERSION,
					'headers'     => array(
						'X-PSC-Scan'    => $token,
						'Cache-Control' => 'no-cache',
					),
				)
			);
			if ( is_wp_error( $r ) ) {
				$pages[] = array( 'url' => $url, 'status' => 0, 'error' => $r->get_error_message() );
				++$errors;
				continue;
			}
			$body  = wp_remote_retrieve_body( $r );
			$hdr   = wp_remote_retrieve_headers( $r );
			$cache = array_merge( $cache, PSCB_Cache::detect( is_object( $hdr ) && method_exists( $hdr, 'getAll' ) ? $hdr->getAll() : (array) $hdr ) );
			$data  = null;
			if ( preg_match( '/<meta name="psc-scan" content="([^"]*)"/', $body, $m ) ) {
				$data = json_decode( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ), true );
				$data = is_array( $data ) ? $data : null;
			}
			$pages[] = array(
				'url'     => $url,
				'status'  => wp_remote_retrieve_response_code( $r ),
				'blocked' => $data ? (int) $data['blocked'] : 0,
				'checked' => (bool) $data,
			);
			if ( ! $data ) {
				++$errors;
				// The page answered, but without the banner (replaced by a maintenance page, another plugin, a cache).
				$code = (int) wp_remote_retrieve_response_code( $r );
				if ( $code >= 200 && $code < 400 ) {
					++$nobanner;
				}
			} else {
				foreach ( (array) $data['found'] as $id ) {
					$found[ $id ][ $url ] = true;
				}
				foreach ( (array) $data['unknown'] as $host => $types ) {
					foreach ( array_keys( (array) $types ) as $t ) {
						$unknown[ $host ]['types'][ $t ] = true;
					}
					$unknown[ $host ]['pages'][ $url ] = true;
				}
				$blocked += (int) $data['blocked'];
			}
			foreach ( wp_remote_retrieve_cookies( $r ) as $c ) {
				$cookies[ $c->name ][ $url ] = true;
			}
		}

		$cookie_res = self::classify_cookies( $cookies );

		$ids = array_keys( $found );
		if ( isset( $cookies['__cf_bm'] ) ) {
			$ids[] = 'cloudflare';
		}
		PSCB_Settings::add_services( $ids );
		$types = array();
		foreach ( $unknown as $host => $d ) {
			$types[ $host ] = array_keys( $d['types'] );
		}
		PSCB_Settings::record_unknown( $types );
		$u = PSCB_Settings::unknown();
		foreach ( $unknown as $host => $d ) {
			if ( isset( $u[ $host ] ) ) {
				$u[ $host ]['pages'] = count( $d['pages'] );
			}
		}
		update_option( 'pscb_unknown', $u, false );

		$res = array(
			'at'       => time(),
			'pages'    => $pages,
			'found'    => array_map( 'count', $found ),
			'cache'    => array_values( array_unique( $cache ) ),
			'cookies'  => $cookie_res,
			'blocked'  => $blocked,
			'errors'   => $errors,
			'nobanner' => $nobanner,
		);
		update_option( 'pscb_scan', $res, false );
		if ( self::$next ) {
			update_option( 'pscb_scan_round', self::$next, false );
			self::$next = null;
		}
		PSCB_Settings::event( 'scan', array( 'n' => count( PSCB_Issues::all() ), 'pages' => count( $pages ) ) );
		return $res;
	}

	/** Splits server-set cookies into essential, belonging to a known service, or unknown. */
	public static function classify_cookies( array $cookies ) {
		$ess = array_merge( PSCB_Library::essential_cookies(), (array) PSCB_Settings::get( 'ess_cookies' ) );
		$svc = array();
		foreach ( PSCB_Settings::known_services() as $id => $def ) {
			foreach ( (array) ( isset( $def['cookies'] ) ? $def['cookies'] : array() ) as $c ) {
				if ( 'ess' === $def['cat'] ) {
					$ess[] = $c[0];
				} else {
					$svc[ $c[0] ] = $id;
				}
			}
		}
		$out = array();
		foreach ( $cookies as $name => $urls ) {
			$kind = 'unknown';
			foreach ( $ess as $p ) {
				if ( PSCB_Library::cookie_matches( $name, $p ) ) {
					$kind = 'ess';
					break;
				}
			}
			if ( 'unknown' === $kind ) {
				foreach ( $svc as $p => $id ) {
					if ( PSCB_Library::cookie_matches( $name, $p ) ) {
						$kind = 'svc:' . $id;
						break;
					}
				}
			}
			$out[ $name ] = array(
				'kind'  => $kind,
				'pages' => count( $urls ),
			);
		}
		return $out;
	}
}
