<?php
/**
 * Support log and support package.
 *
 * The plugin writes down what happens to itself: errors from its own files, failed requests in the
 * dashboard, updates, emptied caches and the activity list. Never anything about visitors. The newest
 * 300 lines of the last 30 days are kept.
 *
 * From this log, the system info and the plugin's own settings the operator can make a support
 * package: a ZIP file to download. E-mail addresses and server paths are made unrecognisable
 * first.
 *
 * Emergency brake: when the plugin's own code breaks pages of the site twice within ten minutes,
 * the banner pauses on the site (the dashboard keeps working) until the operator switches it on
 * again. The site stays reachable and the log says what happened.
 */

defined( 'ABSPATH' ) || exit;

class PSCB_Log {
	/** mb_substr() when the mbstring extension is there, otherwise a plain cut. */
	private static function cut( $text, $start, $length ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, $start, $length ) : substr( $text, $start, $length );
	}

	const OPT  = 'pscb_log';
	const SAFE = 'pscb_safe';
	const MAX  = 300;
	const DAYS = 30;

	/** Error types after which PHP stops the page. */
	const FATAL = array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR );

	/** Called from the main file before anything else, so even an error while loading is caught. */
	public static function boot() {
		register_shutdown_function( array( __CLASS__, 'shutdown' ) );
	}

	public static function init() {
		add_filter( 'rest_post_dispatch', array( __CLASS__, 'rest_error' ), 10, 3 );
		add_action( 'admin_post_pscb_support_zip', array( __CLASS__, 'download' ) );
		add_action( 'admin_post_pscb_safe_off', array( __CLASS__, 'safe_off_link' ) );
		add_action( 'admin_notices', array( __CLASS__, 'safe_notice' ) );
	}

	/* ---------- writing ---------- */

	/**
	 * One line in the log.
	 *
	 * @param string $lvl info · warn · error
	 * @param string $src Where it happened: php, js, rest, update, cache, setting, safe and more
	 * @param string $msg What happened, in plain words.
	 */
	public static function add( $lvl, $src, $msg ) {
		$log = self::all();
		array_unshift(
			$log,
			array(
				't'   => time(),
				'lvl' => in_array( $lvl, array( 'info', 'warn', 'error' ), true ) ? $lvl : 'info',
				'src' => substr( sanitize_key( $src ), 0, 12 ),
				'msg' => self::cut( self::redact( (string) $msg ), 0, 600 ),
			)
		);
		$min = time() - self::DAYS * DAY_IN_SECONDS;
		$log = array_values(
			array_filter(
				array_slice( $log, 0, self::MAX ),
				function ( $e ) use ( $min ) {
					return $e['t'] >= $min;
				}
			)
		);
		update_option( self::OPT, $log, false );
	}

	public static function all() {
		$l = get_option( self::OPT );
		return is_array( $l ) ? $l : array();
	}

	/** PHP stopped the page: written down when the error comes from this plugin's own files. */
	public static function shutdown() {
		$e = error_get_last();
		if ( ! $e || ! in_array( (int) $e['type'], self::FATAL, true ) || ! self::ours( (string) $e['file'] ) ) {
			return;
		}
		if ( ! function_exists( 'update_option' ) ) {
			return;
		}
		$where = isset( $_SERVER['REQUEST_URI'] ) ? strtok( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '?' ) : '';
		$msg   = trim( strtok( (string) $e['message'], "\n" ) ) . ' · ' . self::rel( (string) $e['file'] ) . ':' . (int) $e['line'] . ( $where ? ' · ' . $where : '' );
		self::add( 'error', 'php', $msg );
		self::crashed( $msg );
	}

	/** True for a file of this plugin. */
	public static function ours( $file ) {
		return '' !== $file && 0 === strpos( wp_normalize_path( $file ), wp_normalize_path( PSCB_DIR ) );
	}

	/** File name inside the plugin, without the server path. */
	private static function rel( $file ) {
		return self::ours( $file ) ? substr( wp_normalize_path( $file ), strlen( wp_normalize_path( PSCB_DIR ) ) ) : basename( $file );
	}

	/** A request of the dashboard went wrong: the route and the answer, without what was sent. */
	public static function rest_error( $res, $server, $req ) {
		if ( $res instanceof WP_REST_Response && $res->get_status() >= 400 && 0 === strpos( $req->get_route(), '/' . PSCB_Rest::NS . '/admin/' ) ) {
			$d   = $res->get_data();
			$msg = is_array( $d ) && isset( $d['message'] ) ? (string) $d['message'] : '';
			self::add( $res->get_status() >= 500 ? 'error' : 'warn', 'rest', $req->get_method() . ' ' . $req->get_route() . ' → ' . $res->get_status() . ( $msg ? ' · ' . $msg : '' ) );
		}
		return $res;
	}

	/** A script error in the dashboard, sent by admin.js. At most 20 an hour. */
	public static function client( $msg, $where ) {
		$n = (int) get_transient( 'pscb_log_js' );
		if ( $n >= 20 ) {
			return;
		}
		set_transient( 'pscb_log_js', $n + 1, HOUR_IN_SECONDS );
		self::add( 'error', 'js', sanitize_text_field( $msg ) . ( $where ? ' · ' . sanitize_text_field( $where ) : '' ) );
	}

	/** E-mail addresses, keys, server paths and the site address become unrecognisable. */
	public static function redact( $s ) {
		$s = (string) $s;
		if ( defined( 'ABSPATH' ) ) {
			$s = str_replace( array( untrailingslashit( wp_normalize_path( ABSPATH ) ), untrailingslashit( ABSPATH ) ), '[wp]', $s );
		}
		$s = preg_replace_callback(
			'/([a-z0-9._%+\-])[a-z0-9._%+\-]*@([a-z0-9.\-]+\.[a-z]{2,})/i',
			function ( $m ) {
				return $m[1] . '***@' . $m[2];
			},
			$s
		);
		// Passwords and tokens that a host or plugin may have put into an error message.
		return preg_replace( '/((?:pass(?:word)?|pwd|secret|token|apikey|api_key)\s*[=:]\s*)\S+/i', '$1***', $s );
	}

	/* ---------- emergency brake ---------- */

	/** Two crashes from the plugin's code within ten minutes pause the banner on the site. */
	private static function crashed( $msg ) {
		$c   = (array) get_transient( 'pscb_crashes' );
		$c[] = time();
		$c   = array_values(
			array_filter(
				$c,
				function ( $t ) {
					return $t > time() - 10 * MINUTE_IN_SECONDS;
				}
			)
		);
		set_transient( 'pscb_crashes', $c, 10 * MINUTE_IN_SECONDS );
		if ( count( $c ) >= 2 && ! self::safe() ) {
			update_option(
				self::SAFE,
				array(
					't'   => time(),
					'msg' => self::redact( $msg ),
					'ver' => PSCB_VERSION,
				),
				false
			);
			self::add( 'error', 'safe', 'Emergency brake: banner paused on the site after repeated errors' );
		}
	}

	/** The emergency brake, or null while everything runs. */
	public static function safe() {
		$s = get_option( self::SAFE );
		return is_array( $s ) && ! empty( $s['t'] ) ? $s : null;
	}

	/** Banner on again. A new version switches it on by itself, as it may contain the fix. */
	public static function safe_off( $why = 'manual' ) {
		if ( ! self::safe() ) {
			return;
		}
		delete_option( self::SAFE );
		delete_transient( 'pscb_crashes' );
		self::add( 'info', 'safe', 'Emergency brake released (' . $why . ')' );
		if ( class_exists( 'PSCB_Cache' ) ) {
			PSCB_Cache::purge();
		}
	}

	public static function safe_off_link() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'pscb_safe_off' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'prostyle-cookie-banner' ) );
		}
		self::safe_off();
		wp_safe_redirect( admin_url( 'admin.php?page=' . PSCB_Admin::SLUG ) );
		exit;
	}

	/** Red notice on every admin page while the brake is on. */
	public static function safe_notice() {
		$s = self::safe();
		if ( ! $s || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$lang = PSCB_I18n::admin_lang();
		$p    = function ( $de, $en, $fr, $es ) use ( $lang ) {
			return PSCB_I18n::pick( PSCB_I18n::l( $de, $en, $fr, $es ), $lang );
		};
		$msg = $p( 'Seit %s hat der Code des Cookie Banners Seiten deiner Website zweimal abbrechen lassen. Damit deine Website erreichbar bleibt, zeigt sie den Banner nicht mehr und blockiert nichts. Bitte beschreibe das im Support-Forum auf WordPress.org und schalte den Banner danach wieder ein.', 'Since %s the cookie banner\'s code stopped pages of your site twice. To keep your site reachable it no longer shows the banner and blocks nothing. Please describe it in the support forum on WordPress.org, then switch the banner on again.', 'Depuis le %s, le code du bandeau a interrompu deux fois des pages de votre site. Pour que votre site reste accessible, il n\'affiche plus le bandeau et ne bloque rien. Décrivez-le sur le forum d\'assistance de WordPress.org, puis réactivez le bandeau.', 'Desde el %s, el código del banner interrumpió dos veces páginas de tu web. Para que tu web siga accesible, ya no muestra el banner ni bloquea nada. Descríbelo en el foro de soporte de WordPress.org y vuelve a activar el banner.' );
		echo '<div class="notice notice-error"><p><strong>' . esc_html( PSCB_NAME . ': ' . $p( 'Notbremse aktiv, der Banner ist auf der Website pausiert.', 'Emergency brake on, the banner is paused on the site.', 'Frein d\'urgence actif, le bandeau est en pause sur le site.', 'Freno de emergencia activo, el banner está en pausa en la web.' ) ) . '</strong> ' .
			esc_html(
				sprintf(
					$msg,
					wp_date( get_option( 'date_format' ) . ' H:i', (int) $s['t'] )
				)
			) . '</p><p><a class="button button-primary" href="' . esc_url( self::zip_url() ) . '">' . esc_html( $p( 'Support-Paket herunterladen', 'Download support package', 'Télécharger le paquet de support', 'Descargar paquete de soporte' ) ) . '</a> ' .
			'<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=pscb_safe_off' ), 'pscb_safe_off' ) ) . '">' . esc_html( $p( 'Banner wieder einschalten', 'Switch the banner on again', 'Réactiver le bandeau', 'Volver a activar el banner' ) ) . '</a></p></div>';
	}

	/* ---------- support package ---------- */

	public static function zip_url() {
		// Plain URL (not HTML-escaped like wp_nonce_url): the dashboard escapes it itself.
		return add_query_arg(
			array(
				'action'   => 'pscb_support_zip',
				'_wpnonce' => wp_create_nonce( 'pscb_support_zip' ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	/** Lines of the log as text, newest first. */
	public static function text() {
		$out = '';
		foreach ( self::all() as $e ) {
			$out .= gmdate( 'Y-m-d H:i:s', $e['t'] ) . ' UTC  ' . str_pad( strtoupper( $e['lvl'] ), 5 ) . '  ' . str_pad( $e['src'], 7 ) . '  ' . $e['msg'] . "\n";
		}
		return '' === $out ? "(empty)\n" : $out;
	}

	/** Everything support needs, as files: name => text. */
	public static function package() {
		global $wp_version;
		$sys = PSCB_Admin::system_info();

		$plugins = array();
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$active = (array) get_option( 'active_plugins', array() );
		foreach ( get_plugins() as $file => $p ) {
			$plugins[] = ( in_array( $file, $active, true ) ? '[on]  ' : '[off] ' ) . $p['Name'] . ' ' . $p['Version'] . '  (' . $file . ')';
		}
		$mu = function_exists( 'get_mu_plugins' ) ? array_map(
			function ( $p ) {
				return '[mu]  ' . $p['Name'] . ' ' . $p['Version'];
			},
			get_mu_plugins()
		) : array();

		$scan  = get_option( 'pscb_scan' );
		$env   = array(
			'Site'           => wp_parse_url( home_url(), PHP_URL_HOST ),
			'Created'        => gmdate( 'Y-m-d H:i:s' ) . ' UTC',
			'Server'         => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '',
			'PHP memory'     => (string) ini_get( 'memory_limit' ),
			'PHP max time'   => (string) ini_get( 'max_execution_time' ),
			'PHP extensions' => implode( ', ', array_filter( array( 'zip', 'curl', 'mbstring', 'openssl', 'intl' ), 'extension_loaded' ) ),
			'WP_DEBUG'       => defined( 'WP_DEBUG' ) && WP_DEBUG ? 'on' : 'off',
			'WP cron'        => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? 'disabled' : 'on',
			'Cache in front' => $scan && ! empty( $scan['cache'] ) ? implode( ', ', (array) $scan['cache'] ) : '-',
			'Last check'     => $scan ? gmdate( 'Y-m-d H:i', (int) $scan['at'] ) . ' UTC · ' . count( $scan['pages'] ) . ' pages · ' . (int) $scan['errors'] . ' errors' : '-',
			'Next daily'     => wp_next_scheduled( 'pscb_daily' ) ? gmdate( 'Y-m-d H:i', (int) wp_next_scheduled( 'pscb_daily' ) ) . ' UTC' : '-',
			'Emergency brake' => self::safe() ? 'ON since ' . gmdate( 'Y-m-d H:i', (int) self::safe()['t'] ) . ' UTC' : 'off',
			'Updated at'     => get_option( 'pscb_updated_at' ) ? gmdate( 'Y-m-d H:i', (int) get_option( 'pscb_updated_at' ) ) . ' UTC' : '-',
		);
		$sysTx = '';
		foreach ( $sys + $env as $k => $v ) {
			$sysTx .= str_pad( $k . ':', 18 ) . ' ' . $v . "\n";
		}
		$sysTx .= "\nPlugins:\n  " . implode( "\n  ", array_merge( $plugins, $mu ) ) . "\n";
		$sysTx .= "\nTheme: " . wp_get_theme()->get( 'Name' ) . ' ' . wp_get_theme()->get( 'Version' ) . ( is_child_theme() ? ' (child of ' . wp_get_theme()->parent()->get( 'Name' ) . ')' : '' ) . "\n";

		$act = '';
		foreach ( PSCB_Settings::events() as $e ) {
			$act .= gmdate( 'Y-m-d H:i', (int) $e['t'] ) . ' UTC  ' . $e['k'] . ( $e['p'] ? '  ' . wp_json_encode( $e['p'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : '' ) . "\n";
		}

		$s = PSCB_Settings::all();
		$conf = array(
			'settings' => $s,
			'services' => PSCB_Settings::services(),
			'unknown'  => PSCB_Settings::unknown(),
			'issues'   => PSCB_Issues::all(),
			'safe'     => self::safe(),
		);

		$readme = PSCB_NAME . " – support package\n\n" .
			'Site:    ' . $env['Site'] . "\nCreated: " . $env['Created'] . "\nPlugin:  " . PSCB_VERSION . ' · WordPress ' . $wp_version . ' · PHP ' . PHP_VERSION . "\n\n" .
			"system-info.txt  versions, server, plugins, theme, caches\n" .
			"log.txt          what the cookie banner wrote down (last " . self::DAYS . " days)\n" .
			"activity.txt     the activity list of the dashboard\n" .
			"settings.json    the cookie banner's settings and recognised services\n" .
			"debug-log.txt    lines about the cookie banner from WordPress' debug.log, if there is one\n\n" .
			"Not included: visitor data, consent records, passwords, keys, e-mail addresses.\n";

		return array(
			'README.txt'      => $readme,
			'system-info.txt' => self::redact( $sysTx ),
			'log.txt'         => self::text(),
			'activity.txt'    => self::redact( '' === $act ? "(empty)\n" : $act ),
			'settings.json'   => self::redact( wp_json_encode( $conf, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ),
			'debug-log.txt'   => self::debug_lines(),
		);
	}

	/** The last 80 lines of WordPress' debug.log that name this plugin. */
	private static function debug_lines() {
		$f = WP_CONTENT_DIR . '/debug.log';
		if ( defined( 'WP_DEBUG_LOG' ) && is_string( WP_DEBUG_LOG ) ) {
			$f = WP_DEBUG_LOG;
		}
		if ( ! is_readable( $f ) ) {
			return "(no debug.log)\n";
		}
		$size = filesize( $f );
		$h    = fopen( $f, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $h ) {
			return "(debug.log not readable)\n";
		}
		// Only the end of the file: debug logs can be very large.
		fseek( $h, max( 0, $size - 2 * 1024 * 1024 ) );
		$tail = (string) fread( $h, 2 * 1024 * 1024 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
		fclose( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		$hits = array_filter(
			explode( "\n", $tail ),
			function ( $l ) {
				return false !== stripos( $l, 'prostyle-cookie-banner' ) || false !== stripos( $l, 'PSCB_' );
			}
		);
		$hits = array_slice( array_values( $hits ), -80 );
		return $hits ? self::redact( implode( "\n", $hits ) ) . "\n" : "(nothing about the cookie banner)\n";
	}

	/** File name for the download, e.g. prostyle-support-example.com-2026-11-08.zip */
	public static function file_name( $ext ) {
		return 'prostyle-support-' . sanitize_file_name( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) . '-' . gmdate( 'Y-m-d' ) . '.' . $ext;
	}

	/** Builds the ZIP file. Without the zip extension, one text file with all parts. */
	public static function download() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'pscb_support_zip' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'prostyle-cookie-banner' ) );
		}
		$files = self::package();
		self::add( 'info', 'support', 'Support package downloaded' );
		nocache_headers();
		if ( class_exists( 'ZipArchive' ) ) {
			$tmp = wp_tempnam( 'psc-support' );
			$zip = new ZipArchive();
			if ( $tmp && true === $zip->open( $tmp, ZipArchive::OVERWRITE ) ) {
				foreach ( $files as $name => $body ) {
					$zip->addFromString( $name, $body );
				}
				$zip->close();
				header( 'Content-Type: application/zip' );
				header( 'Content-Disposition: attachment; filename=' . self::file_name( 'zip' ) );
				header( 'Content-Length: ' . filesize( $tmp ) );
				readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
				wp_delete_file( $tmp );
				exit;
			}
			if ( $tmp ) {
				wp_delete_file( $tmp );
			}
		}
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . self::file_name( 'txt' ) );
		foreach ( $files as $name => $body ) {
			echo '===== ' . esc_html( $name ) . " =====\n" . $body . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain-text download.
		}
		exit;
	}

	/** For the dashboard: the last lines and the emergency brake. */
	public static function view() {
		return array(
			'lines'  => array_slice( self::all(), 0, 30 ),
			'count'  => count( self::all() ),
			'errors' => count(
				array_filter(
					self::all(),
					function ( $e ) {
						return 'error' === $e['lvl'] && $e['t'] > time() - 7 * DAY_IN_SECONDS;
					}
				)
			),
			'safe'   => self::safe(),
			'zip'    => self::zip_url(),
		);
	}
}
