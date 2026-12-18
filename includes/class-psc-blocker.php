<?php
/**
 * Default-deny blocker. Rewrites the finished HTML so that nothing from a third-party host
 * loads before consent: scripts become text/plain, iframes become placeholders, stylesheets
 * and tracking images are parked in data attributes. Unknown hosts stay blocked until the
 * site owner classifies them. The browser script (assets/banner.js) restores what is allowed.
 */

defined( 'ABSPATH' ) || exit;

class PSCB_Blocker {
	private static $site_host = '';
	private static $known     = array();
	private static $allow     = array();
	private static $lang      = 'en';
	private static $privacy   = '';
	private static $scan      = false;
	private static $found     = array();
	private static $unknown   = array();
	private static $blocked   = 0;

	const JS_TYPES = array( 'text/javascript', 'application/javascript', 'module', 'text/ecmascript', 'application/ecmascript' );

	public static function init() {
		// Start as late as possible: the innermost output buffer sees the HTML first, before
		// optimisation plugins (Autoptimize, WP Rocket …) combine scripts into files the blocker
		// could no longer inspect. Page caches start earlier and store the blocked result.
		add_action( 'template_redirect', array( __CLASS__, 'start' ), PHP_INT_MAX );
		if ( PSCB_Settings::get( 'disable_emoji' ) && PSCB_Settings::get( 'live' ) ) {
			// The emoji script fetches images from s.w.org, a third-party host.
			remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
			remove_action( 'wp_print_styles', 'print_emoji_styles' );
			remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
			add_filter( 'emoji_svg_url', '__return_false' );
		}
	}

	public static function is_scan() {
		$token = isset( $_SERVER['HTTP_X_PSC_SCAN'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_PSC_SCAN'] ) ) : '';
		return '' !== $token && hash_equals( (string) get_option( 'pscb_scan_token', '' ), $token );
	}

	public static function is_preview() {
		return isset( $_GET['pscb_preview'] ) && current_user_can( 'manage_options' ); // phpcs:ignore WordPress.Security.NonceVerification
	}

	/** Blocking and banner run once the site owner went live, during scans and in admin preview. */
	public static function active() {
		return self::is_scan() || PSCB_Settings::get( 'live' ) || self::is_preview();
	}

	public static function skip() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_feed() || is_robots() || is_trackback() || is_customize_preview() ) {
			return true;
		}
		// Page builder editors need their scripts unmodified.
		foreach ( array( 'elementor-preview', 'et_fb', 'fl_builder', 'fb-edit', 'builder_id', 'vc_editable', 'ct_builder', 'bricks', 'brizy-edit-iframe' ) as $q ) {
			if ( isset( $_GET[ $q ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				return true;
			}
		}
		return (bool) apply_filters( 'pscb_skip_blocking', false );
	}

	public static function start() {
		if ( self::skip() || ! self::active() ) {
			return;
		}
		self::$scan = self::is_scan();
		// The page passes through WordPress' own output buffer for templates (WordPress 6.9 and newer).
		add_filter( 'wp_template_enhancement_output_buffer', array( __CLASS__, 'process' ) );
	}

	public static function prepare() {
		self::$site_host = PSCB_Library::host( home_url() );
		self::$known     = PSCB_Settings::known_services();
		self::$allow     = (array) PSCB_Settings::get( 'allow_hosts' );
		self::$lang      = PSCB_I18n::page_lang();
		$legal           = PSCB_Settings::get( 'legal' );
		self::$privacy   = ! empty( $legal['privacy'] ) ? (string) get_permalink( $legal['privacy'] ) : '';
	}

	public static function process( $html ) {
		if ( '' === $html || false === stripos( $html, '<head' ) ) {
			return $html;
		}
		foreach ( headers_list() as $h ) {
			if ( 0 === stripos( $h, 'content-type:' ) && false === stripos( $h, 'html' ) ) {
				return $html;
			}
		}
		self::prepare();
		$re  = '#<!--.*?-->|<(script)\b([^>]*)>(.*?)</script\s*>|<(iframe)\b([^>]*)>(.*?)</iframe\s*>|<(link)\b([^>]*)>|<(img)\b([^>]*)>|<(noscript|template|textarea)\b[^>]*>.*?</\11\s*>#is';
		$out = preg_replace_callback( $re, array( __CLASS__, 'dispatch' ), $html );
		if ( null === $out && PREG_BACKTRACK_LIMIT_ERROR === preg_last_error() ) {
			// Only for unusually large pages: retry this one call with a higher limit
			// and restore the host's value right afterwards.
			$limit = ini_get( 'pcre.backtrack_limit' );
			if ( false !== $limit && (int) $limit < 10000000 && false !== ini_set( 'pcre.backtrack_limit', '10000000' ) ) { // phpcs:ignore WordPress.PHP.IniSet.Risky, Squiz.PHP.DiscouragedFunctions.Discouraged -- scoped to this call, restored below.
				$out = preg_replace_callback( $re, array( __CLASS__, 'dispatch' ), $html );
				ini_set( 'pcre.backtrack_limit', $limit ); // phpcs:ignore WordPress.PHP.IniSet.Risky, Squiz.PHP.DiscouragedFunctions.Discouraged -- restores the original value.
			}
		}
		if ( null === $out ) {
			// Only the path: a query string may hold visitor data.
			PSCB_Settings::event( 'blocker_error', array( 'url' => isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( (string) strtok( wp_unslash( $_SERVER['REQUEST_URI'] ), '?' ) ) : '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Escaped as URL.
			return $html;
		}
		return self::finish( $out );
	}

	public static function dispatch( $m ) {
		if ( ! empty( $m[1] ) ) {
			return self::script( $m[0], $m[2], $m[3] );
		}
		if ( ! empty( $m[4] ) ) {
			return self::iframe( $m[0], $m[5] );
		}
		if ( ! empty( $m[7] ) ) {
			return self::link( $m[0], $m[8] );
		}
		if ( ! empty( $m[9] ) ) {
			return self::img( $m[0], $m[10] );
		}
		return $m[0];
	}

	private static function finish( $html ) {
		if ( self::$scan ) {
			$data = array(
				'found'   => array_keys( self::$found ),
				'unknown' => self::$unknown,
				'blocked' => self::$blocked,
			);
			// A meta tag inside <head> survives HTML optimisers, which drop comments and anything after </html>.
			$meta = '<meta name="psc-scan" content="' . esc_attr( (string) wp_json_encode( $data ) ) . '">';
			$out  = preg_replace( '#<head\b[^>]*>#i', '$0' . $meta, $html, 1, $count );
			return $count ? $out : $html . $meta;
		}
		if ( self::$found ) {
			PSCB_Settings::add_services( array_keys( self::$found ) );
		}
		if ( self::$unknown ) {
			$u = array();
			foreach ( self::$unknown as $host => $types ) {
				$u[ $host ] = array_keys( $types );
			}
			PSCB_Settings::record_unknown( $u );
		}
		return $html;
	}

	/* ---------- attribute helpers ---------- */

	private static function attrs( $s ) {
		$out = array();
		preg_match_all( '/([^\s=\/>"\']+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?/', $s, $m, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL );
		foreach ( $m as $a ) {
			$name = strtolower( $a[1] );
			if ( array_key_exists( $name, $out ) ) {
				continue;
			}
			$val          = null !== $a[2] ? $a[2] : ( null !== $a[3] ? $a[3] : ( isset( $a[4] ) ? $a[4] : null ) );
			$out[ $name ] = null === $val ? null : str_replace( '"', '&quot;', $val );
		}
		return $out;
	}

	private static function build( $tag, array $a ) {
		$s = '<' . $tag;
		foreach ( $a as $k => $v ) {
			$s .= null === $v ? ' ' . $k : ' ' . $k . '="' . $v . '"';
		}
		return $s . '>';
	}

	/** null = may load, otherwise [service id | 'unknown', category, host]. */
	private static function classify( $raw ) {
		$url = trim( html_entity_decode( (string) $raw, ENT_QUOTES ) );
		if ( '' === $url || preg_match( '#^(data:|blob:|about:|javascript:|\#)#i', $url ) ) {
			return null;
		}
		$host = PSCB_Library::host( $url );
		if ( '' === $host || PSCB_Library::host_matches( $host, self::$site_host ) ) {
			return null;
		}
		foreach ( (array) apply_filters( 'pscb_first_party_hosts', array() ) as $fp ) {
			if ( PSCB_Library::host_matches( $host, $fp ) ) {
				return null;
			}
		}
		$id = PSCB_Library::match_url( $url, self::$known );
		if ( $id ) {
			$cat = self::$known[ $id ]['cat'];
			if ( 'ess' === $cat ) {
				// Loads freely, but is listed so visitors and the cookie list see it.
				self::$found[ $id ] = true;
				return null;
			}
			return array( $id, $cat, $host );
		}
		foreach ( self::$allow as $a ) {
			if ( PSCB_Library::host_matches( $host, $a ) ) {
				return null;
			}
		}
		return array( 'unknown', 'unknown', $host );
	}

	private static function note( $r, $type ) {
		if ( 'unknown' === $r[0] ) {
			self::$unknown[ $r[2] ][ $type ] = true;
		} else {
			self::$found[ $r[0] ] = true;
		}
		++self::$blocked;
	}

	private static function mark( array &$a, $r ) {
		$a['data-psc-service'] = esc_attr( 'unknown' === $r[0] ? 'u:' . $r[2] : $r[0] );
		$a['data-psc-cat']     = esc_attr( $r[1] );
	}

	/* ---------- element handlers ---------- */

	private static function script( $full, $attr_s, $body ) {
		$a = self::attrs( $attr_s );
		if ( array_key_exists( 'data-psc-ignore', $a ) || array_key_exists( 'data-psc-cat', $a ) ) {
			return $full;
		}
		$type = isset( $a['type'] ) ? strtolower( trim( (string) $a['type'] ) ) : '';
		if ( '' !== $type && ! in_array( $type, self::JS_TYPES, true ) ) {
			return $full;
		}
		if ( isset( $a['src'] ) && '' !== trim( (string) $a['src'] ) ) {
			$r = self::classify( $a['src'] );
			if ( ! $r ) {
				return $full;
			}
			$a['data-psc-src'] = $a['src'];
			unset( $a['src'] );
		} else {
			$id = PSCB_Library::match_inline( $body, self::$known );
			if ( ! $id || 'ess' === self::$known[ $id ]['cat'] ) {
				return $full;
			}
			$r = array( $id, self::$known[ $id ]['cat'], '' );
		}
		self::note( $r, 'script' );
		if ( '' !== $type ) {
			$a['data-psc-type'] = $a['type'];
		}
		$a['type'] = 'text/plain';
		self::mark( $a, $r );
		return self::build( 'script', $a ) . $body . '</script>';
	}

	private static function iframe( $full, $attr_s ) {
		$a   = self::attrs( $attr_s );
		$src = null;
		// Lazy loaders keep the real address in a data attribute and put a placeholder in src
		// (Avada: data-orig-src, WP Rocket: data-lazy-src or data-rocket-src, lazysizes: data-src).
		foreach ( array( 'data-orig-src', 'data-lazy-src', 'data-rocket-src', 'data-src', 'data-ll-src', 'src' ) as $k ) {
			if ( ! empty( $a[ $k ] ) && ! preg_match( '#^(about:|data:|javascript:)#i', (string) $a[ $k ] ) ) {
				$src = $a[ $k ];
				break;
			}
		}
		if ( null === $src ) {
			return $full;
		}
		$r = self::classify( $src );
		if ( ! $r ) {
			return $full;
		}
		self::note( $r, 'iframe' );
		return self::placeholder( $r, $full, $a );
	}

	private static function link( $full, $attr_s ) {
		$a = self::attrs( $attr_s );
		if ( empty( $a['rel'] ) || empty( $a['href'] ) ) {
			return $full;
		}
		$rels  = preg_split( '/\s+/', strtolower( (string) $a['rel'] ) );
		$sheet = in_array( 'stylesheet', $rels, true );
		$hint  = (bool) array_intersect( $rels, array( 'preconnect', 'dns-prefetch', 'preload', 'prefetch', 'modulepreload', 'prerender' ) );
		if ( ! $sheet && ! $hint ) {
			return $full;
		}
		$r = self::classify( $a['href'] );
		if ( ! $r ) {
			return $full;
		}
		if ( ! $sheet ) {
			// A preconnect alone already opens a connection to the third party.
			if ( 'gfonts' !== $r[0] ) {
				self::note( $r, 'hint' );
			}
			return '<!-- psc: resource hint removed -->';
		}
		self::note( $r, 'style' );
		$a['data-psc-href'] = $a['href'];
		$a['data-psc-rel']  = $a['rel'];
		unset( $a['href'], $a['rel'] );
		self::mark( $a, $r );
		return self::build( 'link', $a );
	}

	private static function img( $full, $attr_s ) {
		$a = self::attrs( $attr_s );
		if ( empty( $a['src'] ) ) {
			return $full;
		}
		$r = self::classify( $a['src'] );
		if ( ! $r ) {
			return $full;
		}
		if ( 'unknown' === $r[0] ) {
			// Images from unknown hosts are reported, not blocked, so image CDNs keep working.
			self::$unknown[ $r[2] ]['img'] = true;
			return $full;
		}
		self::note( $r, 'img' );
		$a['data-psc-src'] = $a['src'];
		$a['src']          = 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==';
		if ( isset( $a['srcset'] ) ) {
			$a['data-psc-srcset'] = $a['srcset'];
			unset( $a['srcset'] );
		}
		self::mark( $a, $r );
		return self::build( 'img', $a );
	}

	/** Content placeholder for a blocked iframe. The original markup waits in a <template>. */
	private static function placeholder( $r, $original, $a ) {
		$t    = PSCB_I18n::blocker( self::$lang );
		$svc  = 'unknown' === $r[0] ? null : self::$known[ $r[0] ];
		$kind = $svc && isset( $svc['kind'] ) ? $svc['kind'] : '';
		if ( $svc ) {
			$provider = PSCB_I18n::pick( $svc['provider'], self::$lang );
			$land     = isset( $svc['land'] ) ? $svc['land'] : '';
			$text     = sprintf( in_array( $land, array( 'us', 'us_dpf' ), true ) ? $t['textUs'] : $t['text'], $provider );
			$name     = $svc['name'];
		} else {
			$text = sprintf( $t['unknown'], $r[2] );
			$name = $r[2];
		}
		$btn   = 'video' === $kind ? $t['video'] : ( 'map' === $kind ? $t['map'] : $t['load'] );
		$w     = isset( $a['width'] ) ? (int) $a['width'] : 0;
		$h     = isset( $a['height'] ) ? (int) $a['height'] : 0;
		$pct   = isset( $a['width'] ) && false !== strpos( (string) $a['width'], '%' );
		$style = 'aspect-ratio:' . ( $w > 0 && $h > 0 && ! $pct ? $w . ' / ' . $h : '16 / 9' ) . ';' . ( $w > 0 && ! $pct ? 'max-width:min(' . $w . 'px,100%);' : '' );
		$cats  = PSCB_I18n::categories( self::$lang );
		$html  = '<div class="psc-cb" data-psc-service="' . esc_attr( 'unknown' === $r[0] ? 'u:' . $r[2] : $r[0] ) . '" data-psc-cat="' . esc_attr( $r[1] ) . '" data-psc-kind="' . esc_attr( $kind ) . '" style="' . esc_attr( $style ) . '">';
		$html .= '<div class="psc-cb-in"><span class="psc-cb-ic" aria-hidden="true">' . self::icon( $kind ) . '</span>';
		$html .= '<strong class="psc-cb-name">' . esc_html( $name ) . '</strong>';
		$html .= '<p>' . esc_html( $text ) . ( self::$privacy ? ' <a href="' . esc_url( self::$privacy ) . '">' . esc_html( $t['more'] ) . '</a>' : '' ) . '</p>';
		$html .= '<button type="button" class="psc-cb-load">' . esc_html( $btn ) . '</button>';
		if ( isset( $cats[ $r[1] ] ) ) {
			$html .= '<label class="psc-cb-always"><input type="checkbox"> ' . esc_html( sprintf( $t['always'], $cats[ $r[1] ]['name'] ) ) . '</label>';
		}
		$html .= '</div><template class="psc-cb-tpl">' . $original . '</template></div>';
		return $html;
	}

	private static function icon( $kind ) {
		$paths = array(
			'video' => '<circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/>',
			'map'   => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
			''      => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
		);
		$p = isset( $paths[ $kind ] ) ? $paths[ $kind ] : $paths[''];
		return '<svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . $p . '</svg>';
	}
}
