<?php
/**
 * Dashboard page. The UI itself is assets/admin.js, which talks to the REST API.
 */

defined( 'ABSPATH' ) || exit;

class PSCB_Admin {
	const SLUG = 'prostyle-cookie-banner';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PSCB_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_init', array( __CLASS__, 'activation_redirect' ) );
		add_action( 'admin_notices', array( __CLASS__, 'setup_notice' ) );
		add_action( 'admin_post_pscb_hide_setup', array( __CLASS__, 'hide_setup' ) );
		// "Empty cache" by hand; caches are also emptied automatically after changes.
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar_cache' ), 101 );
		add_action( 'admin_post_pscb_purge', array( __CLASS__, 'purge_link' ) );
		add_action( 'admin_notices', array( __CLASS__, 'purge_notice' ) );
	}

	/**
	 * "Empty cache" in the admin bar, in the menu of the site name. Empties every page cache the
	 * plugin knows and comes back to the same page.
	 */
	public static function admin_bar_cache( $bar ) {
		if ( ! current_user_can( 'manage_options' ) || ! is_admin_bar_showing() ) {
			return;
		}
		$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$back = $host && isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( ( is_ssl() ? 'https://' : 'http://' ) . $host . wp_unslash( $_SERVER['REQUEST_URI'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Escaped as URL.
		$bar->add_node(
			array(
				'id'     => 'pscb-cache',
				'parent' => 'site-name',
				'title'  => esc_html( PSCB_I18n::pick( PSCB_I18n::l( 'Cache leeren (Cookie Banner)', 'Empty cache (cookie banner)', 'Vider le cache (bandeau cookies)', 'Vaciar caché (banner de cookies)' ), PSCB_I18n::admin_lang() ) ),
				'href'   => wp_nonce_url( add_query_arg( array( 'action' => 'pscb_purge', 'back' => rawurlencode( $back ) ), admin_url( 'admin-post.php' ) ), 'pscb_purge' ),
			)
		);
	}

	public static function purge_link() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'pscb_purge' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'prostyle-cookie-banner' ) );
		}
		$done = PSCB_Cache::purge();
		set_transient( 'pscb_purged_' . get_current_user_id(), $done ? $done : array( '-' ), 120 );
		$back = isset( $_GET['back'] ) ? esc_url_raw( rawurldecode( wp_unslash( $_GET['back'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Checked above; escaped as URL.
		$url  = $back ? wp_validate_redirect( $back, admin_url() ) : admin_url();
		// Back on the site: a fresh copy of the page, not the one the browser still holds.
		wp_safe_redirect( false === strpos( $url, '/wp-admin/' ) ? add_query_arg( 'pscb_fresh', time(), $url ) : $url );
		exit;
	}

	/** What the button emptied, once, on the next admin page. */
	public static function purge_notice() {
		$k    = 'pscb_purged_' . get_current_user_id();
		$done = get_transient( $k );
		if ( ! is_array( $done ) ) {
			return;
		}
		delete_transient( $k );
		$lang = PSCB_I18n::admin_lang();
		$list = array_values( array_diff( $done, array( '-' ) ) );
		$msg  = $list
			? sprintf( PSCB_I18n::pick( PSCB_I18n::l( 'Cache geleert: %s.', 'Cache emptied: %s.', 'Cache vidé : %s.', 'Caché vaciada: %s.' ), $lang ), implode( ', ', $list ) )
			: PSCB_I18n::pick( PSCB_I18n::l( 'Kein Cache-Plugin gefunden, das geleert werden musste.', 'No caching plugin found that needed emptying.', 'Aucune extension de cache à vider.', 'No se encontró ningún plugin de caché que vaciar.' ), $lang );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( PSCB_NAME . ': ' . $msg ) . '</p></div>';
	}

	public static function menu() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/><path d="M8.5 8.5v.01"/><path d="M16 15.5v.01"/><path d="M12 12v.01"/><path d="M11 17v.01"/><path d="M7 14v.01"/></svg>' );
		// Short name, so it fits on one line.
		$title = 'Cookie Banner';
		add_menu_page( PSCB_NAME, $title, 'manage_options', self::SLUG, array( __CLASS__, 'render' ), $icon, 81 );
	}

	/** Right after activating, open the dashboard so the setup assistant starts. */
	public static function activation_redirect() {
		if ( ! get_transient( 'pscb_activation_redirect' ) ) {
			return;
		}
		delete_transient( 'pscb_activation_redirect' );
		if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG ) );
		exit;
	}

	/** Until the banner is live, every admin page says that the site is not protected yet. */
	public static function setup_notice() {
		if ( PSCB_Settings::get( 'live' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// Only on the dashboard and the plugin list, and only until the admin hides it.
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || get_user_meta( get_current_user_id(), 'pscb_setup_hidden', true ) ) {
			return;
		}
		$lang = PSCB_I18n::admin_lang();
		$text = PSCB_I18n::pick( PSCB_I18n::l( '%s ist installiert, schützt die Website aber noch nicht. Die Einrichtung dauert etwa zwei Minuten.', '%s is installed but does not protect the site yet. Setup takes about two minutes.', '%s est installé mais ne protège pas encore le site. La configuration prend environ deux minutes.', '%s está instalado pero aún no protege el sitio. La configuración tarda unos dos minutos.' ), $lang );
		$btn  = PSCB_I18n::pick( PSCB_I18n::l( 'Jetzt einrichten', 'Set up now', 'Configurer maintenant', 'Configurar ahora' ), $lang );
		echo '<div class="notice notice-warning"><p><strong>' . esc_html( sprintf( $text, PSCB_NAME ) ) . '</strong> <a class="button button-primary" style="margin-left:8px" href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html( $btn ) . '</a> <a style="margin-left:8px" href="' . esc_url( add_query_arg( array( 'action' => 'pscb_hide_setup', '_wpnonce' => wp_create_nonce( 'pscb_hide_setup' ) ), admin_url( 'admin-post.php' ) ) ) . '">' . esc_html( PSCB_I18n::pick( PSCB_I18n::l( 'Ausblenden', 'Hide', 'Masquer', 'Ocultar' ), $lang ) ) . '</a></p></div>';
	}

	/** "Hide" on the setup notice: for this admin, until the plugin is set up (then it is gone anyway). */
	public static function hide_setup() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'pscb_hide_setup' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'prostyle-cookie-banner' ) );
		}
		update_user_meta( get_current_user_id(), 'pscb_setup_hidden', 1 );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html( PSCB_I18n::pick( PSCB_I18n::l( 'Einstellungen', 'Settings', 'Réglages', 'Ajustes' ), PSCB_I18n::admin_lang() ) ) . '</a>' );
		// Also works when the dashboard itself does not open: one click, one ZIP file for support.
		$links[] = '<a href="' . esc_url( PSCB_Log::zip_url() ) . '" class="psc-support-zip">' . esc_html( PSCB_I18n::pick( PSCB_I18n::l( 'Support-Paket', 'Support package', 'Paquet de support', 'Paquete de soporte' ), PSCB_I18n::admin_lang() ) ) . '</a>';
		return $links;
	}

	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		// Version plus file time: a changed file is never served from the browser cache.
		$v = function ( $f ) {
			return PSCB_VERSION . '.' . (int) @filemtime( PSCB_DIR . 'assets/' . $f ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		};
		wp_enqueue_style( 'pscb-banner', PSCB_URL . 'assets/banner.css', array(), $v( 'banner.css' ) );
		wp_enqueue_style( 'pscb-admin', PSCB_URL . 'assets/admin.css', array( 'pscb-banner' ), $v( 'admin.css' ) );
		wp_enqueue_script( 'pscb-admin-i18n', PSCB_URL . 'assets/admin-i18n.js', array(), $v( 'admin-i18n.js' ), true );
		wp_enqueue_script( 'pscb-admin-i18n-fr', PSCB_URL . 'assets/admin-i18n-fr.js', array( 'pscb-admin-i18n' ), $v( 'admin-i18n-fr.js' ), true );
		wp_enqueue_script( 'pscb-admin-i18n-es', PSCB_URL . 'assets/admin-i18n-es.js', array( 'pscb-admin-i18n' ), $v( 'admin-i18n-es.js' ), true );
		wp_enqueue_script( 'pscb-admin', PSCB_URL . 'assets/admin.js', array( 'pscb-admin-i18n-fr', 'pscb-admin-i18n-es' ), $v( 'admin.js' ), true );
		wp_localize_script(
			'pscb-admin',
			'PSCB_BOOT',
			array(
				'rest'      => esc_url_raw( rest_url( 'pscb/v1/admin/' ) ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'lang'      => PSCB_I18n::admin_lang(),
				'name'      => PSCB_NAME,
				'version'   => PSCB_VERSION,
				'logo'      => PSCB_URL . 'assets/prostyle-logo.svg',
				'icon'      => PSCB_URL . 'assets/menu-icon.svg',
				'support'   => PSCB_SUPPORT_URL,
				'reviewUrl' => PSCB_REVIEW_URL,
				'badge'     => PSCB_URL . 'assets/credit-badge.png',
				'exportUrl' => add_query_arg( array( 'action' => 'pscb_export', '_wpnonce' => wp_create_nonce( 'pscb_export' ) ), admin_url( 'admin-post.php' ) ),
				'state'     => self::state(),
			)
		);
	}

	public static function render() {
		echo '<div class="wrap psc-wrap"><div id="psc-app" class="psc-app" aria-live="polite"></div></div>';
	}

	public static function state() {
		$lang  = PSCB_I18n::admin_lang();
		$s     = PSCB_Settings::all();
		$look  = PSCB_Settings::look();
		// The preview in the dashboard uses the same colours and corners as the banner.
		$s['look'] = $look;
		$scan  = get_option( 'pscb_scan' );
		$pages = array();
		foreach ( get_pages( array( 'post_status' => 'publish', 'number' => 300 ) ) as $p ) {
			$pages[] = array( 'id' => $p->ID, 'title' => $p->post_title ? $p->post_title : '#' . $p->ID );
		}
		$unknown = array();
		foreach ( PSCB_Settings::unknown() as $host => $u ) {
			$unknown[] = array_merge( array( 'host' => $host ), $u );
		}
		$state = array(
			'settings' => $s,
			'version'  => PSCB_Settings::version(),
			'services' => PSCB_Settings::active_services( $lang ),
			'cats'     => PSCB_I18n::categories( $lang ),
			'issues'   => PSCB_Issues::all(),
			'unknown'  => $unknown,
			'scan'     => $scan ? array(
				'at'      => (int) $scan['at'],
				'pages'   => count( $scan['pages'] ),
				'checked' => count( array_filter( wp_list_pluck( $scan['pages'], 'checked' ) ) ),
				'blocked' => (int) $scan['blocked'],
				'errors'  => (int) $scan['errors'],
				'cache'   => isset( $scan['cache'] ) ? (array) $scan['cache'] : array(),
			) : null,
			'events'   => array_slice( PSCB_Settings::events(), 0, 8 ),
			'pages'    => $pages,
			'legal'    => PSCB_Frontend::legal_urls(),
			'preview'  => add_query_arg( 'pscb_preview', '1', home_url( '/' ) ),
			'siteLang' => PSCB_I18n::site_lang(),
			'multilingual' => PSCB_I18n::multilingual(),
			'banner'   => array_combine( PSCB_I18n::LANGS, array_map( array( 'PSCB_Frontend', 'texts' ), PSCB_I18n::LANGS ) ),
			'defaults' => array_combine(
				PSCB_I18n::LANGS,
				array_map(
					function ( $l ) {
						return array_intersect_key( PSCB_I18n::banner( $l ), array( 'title' => 1, 'body' => 1 ) );
					},
					PSCB_I18n::LANGS
				)
			),
			'site'     => get_bloginfo( 'name' ),
			'system'   => self::system_info(),
			'records'  => PSCB_Consent_Log::count(),
			'support'  => PSCB_Log::view(),
		);
		return $state;
	}

	public static function system_info() {
		global $wp_version;
		$theme = wp_get_theme();
		$info  = array(
			'Plugin'      => PSCB_NAME . ' ' . PSCB_VERSION,
			'WordPress'   => $wp_version,
			'PHP'         => PHP_VERSION,
			'Theme'       => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
			'Plugins'     => (string) count( (array) get_option( 'active_plugins', array() ) ),
			'Multisite'   => is_multisite() ? 'yes' : 'no',
			'Locale'      => get_locale(),
			'Banner live' => PSCB_Settings::get( 'live' ) ? 'yes' : 'no',
			'Banner revision' => (string) PSCB_Settings::version(),
		);
		return $info;
	}
}
