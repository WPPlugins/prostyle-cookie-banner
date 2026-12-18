<?php
/**
 * Visitor side: banner assets, configuration, Google Consent Mode defaults and shortcodes.
 * The banner is rendered by JavaScript so the plugin works behind any page cache.
 */

defined( 'ABSPATH' ) || exit;

class PSCB_Frontend {
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'head' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 1 );
		add_filter( 'script_loader_tag', array( __CLASS__, 'tag' ), 10, 2 );
		add_shortcode( 'pscb_cookies', array( __CLASS__, 'sc_cookies' ) );
		add_shortcode( 'pscb_settings_link', array( __CLASS__, 'sc_link' ) );
	}

	public static function on() {
		return PSCB_Blocker::active() && ! PSCB_Blocker::skip();
	}

	public static function texts( $lang ) {
		$t      = PSCB_I18n::banner( $lang );
		$custom = PSCB_Settings::get( 'texts' );
		foreach ( array( 'title', 'body' ) as $f ) {
			if ( ! empty( $custom[ $lang ][ $f ] ) ) {
				$t[ $f ] = $custom[ $lang ][ $f ];
			}
		}
		return $t;
	}

	/** Dark or light text, whichever reads better on $hex (WCAG contrast). */
	public static function ink( $hex ) {
		$lum = function ( $h ) {
			$h = ltrim( $h, '#' );
			$c = array();
			foreach ( array( 0, 2, 4 ) as $i ) {
				$v   = hexdec( substr( $h, $i, 2 ) ) / 255;
				$c[] = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
			}
			return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
		};
		$l    = $lum( $hex );
		$cw   = 1.05 / ( $l + 0.05 );
		$cd   = ( $l + 0.05 ) / ( $lum( '#1d1d1f' ) + 0.05 );
		return $cw >= $cd ? '#ffffff' : '#1d1d1f';
	}

	public static function legal_urls() {
		$legal = PSCB_Settings::get( 'legal' );
		return array(
			'imprint' => ! empty( $legal['imprint'] ) ? (string) get_permalink( $legal['imprint'] ) : '',
			'privacy' => ! empty( $legal['privacy'] ) ? (string) get_permalink( $legal['privacy'] ) : '',
		);
	}

	public static function config() {
		$langs    = PSCB_I18n::banner_langs();
		$lang     = $langs[0];
		$s        = PSCB_Settings::all();
		$look     = PSCB_Settings::look();
		$services = PSCB_Settings::active_services( $lang );
		// Everything the visitor reads, per language. The script picks one (see banner.js), so the
		// page stays the same for every visitor and works behind any page cache.
		$texts = array();
		foreach ( $langs as $l ) {
			$texts[ $l ] = array(
				'cats'    => PSCB_I18n::categories( $l ),
				'svc'     => array_map(
					function ( $x ) {
						unset( $x['hosts'] );
						return $x;
					},
					PSCB_Settings::active_services( $l )
				),
				't'       => self::texts( $l ),
				'ownBody' => ! empty( $s['texts'][ $l ]['body'] ),
				'ph'      => PSCB_I18n::blocker( $l ),
			);
		}
		$allow    = array_merge( array( PSCB_Library::host( home_url() ) ), (array) $s['allow_hosts'] );
		$svc_pat  = array();
		foreach ( PSCB_Settings::known_services() as $id => $def ) {
			$doms = array();
			foreach ( (array) ( isset( $def['hosts'] ) ? $def['hosts'] : array() ) as $p ) {
				$doms[] = preg_replace( '#/.*$#', '', strtolower( $p ) );
				if ( 'ess' !== $def['cat'] ) {
					// With path, so the guard tells google.com/maps from google.com/pagead like the blocker.
					$svc_pat[] = array( preg_replace( '#^www\.#', '', strtolower( $p ) ), $def['cat'], $id );
				}
			}
			if ( 'ess' === $def['cat'] ) {
				$allow = array_merge( $allow, $doms );
			}
		}
		$has_us   = false;
		$has_risk = false;
		foreach ( $services as $x ) {
			if ( 'ess' !== $x['cat'] ) {
				$has_us   = $has_us || in_array( $x['land'], array( 'us', 'us_dpf' ), true );
				$has_risk = $has_risk || in_array( $x['land'], array( 'us', 'other' ), true );
			}
		}
		// The credit (logo and name of the cookie banner, linked to its website) only appears when the
		// site owner switches it on (setting "brand", off by default).
		$brand   = ! empty( $s['brand'] );
		$badge   = PSCB_URL . 'assets/credit-badge.png';
		$logo    = $brand ? $badge : '';
		$powered = $brand;
		$radius = $look['radius'] . 'px';
		$cfg = array(
			'v'       => PSCB_Settings::version(),
			'lang'    => $lang,
			'L'       => $texts,
			'months'  => (int) $s['consent_months'],
			'rest'    => esc_url_raw( rest_url( 'pscb/v1/' ) ),
			'svcPat'  => $svc_pat,
			'allow'   => array_values( array_unique( $allow ) ),
			'hasUs'   => $has_us,
			'hasRisk' => $has_risk,
			'youth'   => (bool) $s['youth_note'],
			'look'    => array(
				'color'   => $look['color'],
				'ink'     => self::ink( $look['color'] ),
				'radius'  => $radius,
				'logo'    => $logo ? $logo : '',
				'logoH'   => (int) $look['logo_height'],
				'powered' => $powered,
				'pwUrl'   => PSCB_BRAND_URL,
				'badge'   => $badge,
			),
			'legal'   => self::legal_urls(),
			'cm'      => (bool) $s['consent_mode'],
		);
		return $cfg;
	}

	public static function head() {
		if ( ! self::on() ) {
			return;
		}
		if ( PSCB_Settings::get( 'consent_mode' ) ) {
			wp_print_inline_script_tag( "window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',functionality_storage:'granted',security_storage:'granted',wait_for_update:500});window.uetq=window.uetq||[];window.uetq.push('consent','default',{ad_storage:'denied'});", array( 'data-psc-ignore' => true ) );
		}
		wp_print_inline_script_tag(
			(string) wp_json_encode( self::config(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
			array(
				'id'              => 'psc-config',
				'type'            => 'application/json',
				'data-psc-ignore' => true,
			)
		);
		// Inline and first, so it is in place before any theme or plugin script runs.
		$guard = (string) file_get_contents( PSCB_DIR . 'assets/guard.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		wp_print_inline_script_tag(
			$guard,
			array(
				'id'              => 'psc-guard',
				'data-psc-ignore' => true,
			)
		);
	}

	public static function assets() {
		if ( ! self::on() ) {
			return;
		}
		wp_enqueue_style( 'pscb-banner', PSCB_URL . 'assets/banner.css', array(), PSCB_VERSION );
		wp_enqueue_script(
			'pscb-banner',
			PSCB_URL . 'assets/banner.js',
			array(),
			PSCB_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => false,
			)
		);
	}

	public static function tag( $tag, $handle ) {
		return 'pscb-banner' === $handle ? str_replace( '<script ', '<script data-psc-ignore ', $tag ) : $tag;
	}

	/** [pscb_cookies] lists every service with its cookies, for the privacy policy. */
	public static function sc_cookies() {
		$lang = PSCB_I18n::page_lang();
		$cats = PSCB_I18n::categories( $lang );
		$t    = PSCB_I18n::banner( $lang );
		$h    = PSCB_I18n::list_headings( $lang );
		$out  = '<div class="psc-cookie-list">';
		foreach ( $cats as $key => $cat ) {
			$list = array_filter(
				PSCB_Settings::active_services( $lang ),
				function ( $s ) use ( $key ) {
					return $s['cat'] === $key;
				}
			);
			if ( ! $list ) {
				continue;
			}
			$out .= '<h3>' . esc_html( $cat['name'] ) . '</h3><p>' . esc_html( $cat['desc'] ) . '</p>';
			$out .= '<table><thead><tr><th>' . implode( '</th><th>', array_map( 'esc_html', $h ) ) . '</th></tr></thead><tbody>';
			foreach ( $list as $s ) {
				$cookies = array();
				foreach ( $s['cookies'] as $c ) {
					$cookies[] = '<code>' . esc_html( $c[0] ) . '</code> (' . esc_html( $c[2] ) . ')';
				}
				$out .= '<tr><td><strong>' . esc_html( $s['name'] ) . '</strong><br>' . esc_html( $s['provider'] ) . '</td><td>' . esc_html( $s['purpose'] ) . ( $s['privacy'] ? ' <a href="' . esc_url( $s['privacy'] ) . '" rel="noopener">' . esc_html( $t['privacyLink'] ) . '</a>' : '' ) . '</td><td>' . ( $cookies ? implode( '<br>', $cookies ) : '–' ) . '</td><td>' . esc_html( $s['landText'] ) . '</td></tr>';
			}
			$out .= '</tbody></table>';
		}
		$out .= '<p>' . self::sc_link( array() ) . '</p></div>';
		return $out;
	}

	/** [pscb_settings_link text="…"] opens the cookie settings. */
	public static function sc_link( $atts ) {
		$atts = shortcode_atts( array( 'text' => '' ), (array) $atts );
		$text = $atts['text'] ? $atts['text'] : PSCB_I18n::banner( PSCB_I18n::page_lang() )['panelTitle'];
		return '<a href="#psc-open" class="psc-open-link" data-psc-open>' . esc_html( $text ) . '</a>';
	}
}
