<?php
/**
 * Turns scan results and unknown hosts into a to-do list.
 * Texts are rendered by the admin app from the key "k" and the params "p".
 */

defined( 'ABSPATH' ) || exit;

class PSCB_Issues {
	public static function all() {
		$s      = PSCB_Settings::all();
		$scan   = get_option( 'pscb_scan' );
		$issues = array();

		$missing = array();
		foreach ( array( 'imprint', 'privacy' ) as $k ) {
			if ( empty( $s['legal'][ $k ] ) || 'publish' !== get_post_status( $s['legal'][ $k ] ) ) {
				$missing[] = $k;
			}
		}
		if ( $missing ) {
			$issues[] = self::make( 'legal', 'bad', 'legal', array( 'missing' => $missing ), 'legal' );
		}
		if ( ! $scan ) {
			return self::finish( $issues );
		}

		$pages = count( $scan['pages'] );
		if ( $scan['errors'] && $scan['errors'] >= $pages && ! empty( $scan['nobanner'] ) && $scan['nobanner'] >= $pages ) {
			$issues[] = self::make( 'scan_nobanner', 'bad', 'scan_nobanner', array(), 'help:scan' );
		} elseif ( $scan['errors'] && $scan['errors'] >= $pages ) {
			$issues[] = self::make( 'scan_failed', 'bad', 'scan_failed', array(), 'help:scan' );
		} elseif ( $scan['errors'] ) {
			$issues[] = self::make( 'scan_partial', 'warn', 'scan_partial', array( 'n' => $scan['errors'] ), 'help:scan' );
		}

		foreach ( PSCB_Settings::unknown() as $host => $u ) {
			if ( 'new' === $u['status'] ) {
				// Unknown images are only reported, not blocked, so they count as a violation.
				$types    = isset( $u['types'] ) ? (array) $u['types'] : array();
				$img_only = array( 'img' ) === array_values( $types );
				$issues[] = self::make( 'u:' . $host, $img_only ? 'bad' : 'warn', $img_only ? 'unknown_img' : 'unknown', array( 'host' => $host, 'types' => $types, 'pages' => isset( $u['pages'] ) ? (int) $u['pages'] : 1 ), 'classify' );
			}
		}

		$ess_extra = (array) $s['ess_cookies'];
		foreach ( (array) $scan['cookies'] as $name => $c ) {
			if ( 'ess' === $c['kind'] || in_array( $name, $ess_extra, true ) ) {
				continue;
			}
			$issues[] = self::make( 'c:' . $name, 'bad', 'unknown' === $c['kind'] ? 'cookie' : 'cookie_svc', array( 'name' => $name, 'pages' => $c['pages'], 'svc' => 'unknown' === $c['kind'] ? '' : substr( $c['kind'], 4 ) ), 'cookie' );
		}

		return self::finish( $issues );
	}

	/** Sorts the items by severity and fills in the texts. */
	private static function finish( array $issues ) {
		$lang = PSCB_I18n::admin_lang();
		$order = array( 'bad' => 0, 'warn' => 1, 'info' => 2 );
		usort(
			$issues,
			function ( $a, $b ) use ( $order ) {
				return $order[ $a['sev'] ] - $order[ $b['sev'] ];
			}
		);
		foreach ( $issues as &$i ) {
			list( $i['t'], $i['d'] ) = self::text( $i, $lang );
		}
		return $issues;
	}

	/** Title and explanation of an issue in plain language. Arguments are filled in with vsprintf. */
	public static function text( array $i, $lang ) {
		$p    = $i['p'];
		$lang = in_array( $lang, PSCB_I18n::LANGS, true ) ? $lang : 'en';
		$w    = array(
			'imprint' => PSCB_I18n::l( 'Impressum', 'legal notice', 'mentions légales', 'aviso legal' ),
			'privacy' => PSCB_I18n::l( 'Datenschutzerklärung', 'privacy policy', 'politique de confidentialité', 'política de privacidad' ),
			'and'     => PSCB_I18n::l( ' und ', ' and ', ' et ', ' y ' ),
		);
		$args = array();
		switch ( $i['k'] ) {
			case 'legal':
				$names = array();
				foreach ( $p['missing'] as $k ) {
					$names[] = PSCB_I18n::pick( $w[ $k ], $lang );
				}
				$args = array( implode( PSCB_I18n::pick( $w['and'], $lang ), $names ) );
				break;
			case 'scan_partial':
				$args = array( $p['n'] );
				break;
			case 'unknown':
			case 'unknown_img':
				$args = array( $p['host'] );
				break;
			case 'cookie':
				$args = array( $p['name'], $p['pages'] );
				break;
			case 'cookie_svc':
				$args = array( $p['name'] );
				break;
		}
		$texts = self::all_texts();
		if ( ! isset( $texts[ $i['k'] ] ) ) {
			return array( $i['k'], '' );
		}
		$pair = PSCB_I18n::pick( $texts[ $i['k'] ], $lang );
		$desc = vsprintf( $pair[1], $args );
		return array( vsprintf( $pair[0], $args ), $desc );
	}

	private static function all_texts() {
		return array(
			'legal'         => PSCB_I18n::l(
				array( 'Es fehlt: %1$s', 'Besucher sollen Impressum und Datenschutzerklärung direkt aus dem Banner erreichen. Wähle die Seiten aus, dann werden sie im Banner automatisch verlinkt.' ),
				array( 'Missing: %1$s', 'Visitors should reach the legal notice and privacy policy right from the banner. Choose the pages and they are linked in the banner automatically.' ),
				array( 'Il manque : %1$s', 'Les visiteurs doivent pouvoir ouvrir les mentions légales et la politique de confidentialité depuis le bandeau. Choisissez les pages et elles seront liées automatiquement dans le bandeau.' ),
				array( 'Falta: %1$s', 'Los visitantes deben poder abrir el aviso legal y la política de privacidad desde el banner. Elige las páginas y se enlazarán automáticamente en el banner.' )
			),
			'scan_failed'   => PSCB_I18n::l(
				array( 'Die Prüfung konnte deine Seiten nicht abrufen', 'Der Server erreicht sich selbst nicht. Häufige Ursachen sind ein Passwortschutz, eine Firewall oder ein Wartungsmodus.' ),
				array( 'The check could not load your pages', 'The server cannot reach itself. Common causes are password protection, a firewall or maintenance mode.' ),
				array( 'La vérification n\'a pas pu charger vos pages', 'Le serveur ne parvient pas à s\'appeler lui-même. Causes fréquentes : protection par mot de passe, pare-feu ou mode maintenance.' ),
				array( 'La comprobación no pudo cargar tus páginas', 'El servidor no puede llamarse a sí mismo. Causas habituales: protección con contraseña, cortafuegos o modo de mantenimiento.' )
			),
			'scan_nobanner' => PSCB_I18n::l(
				array( 'Der Banner erscheint auf deinen Seiten nicht', 'Deine Seiten sind erreichbar, aber der Cookie Banner wird dort nicht angezeigt. Meist ersetzt ein anderes Plugin die Seiten, zum Beispiel eine Wartungs- oder Baustellenseite, oder ein Cache liefert eine alte Fassung aus. Ist das Absicht, kannst du den Hinweis ignorieren.' ),
				array( 'The banner does not appear on your pages', 'Your pages can be reached, but the cookie banner is not shown there. Usually another plugin replaces the pages, for example a maintenance or coming-soon page, or a cache serves an old version. If that is intended, you can ignore this.' ),
				array( 'Le bandeau n\'apparaît pas sur vos pages', 'Vos pages sont accessibles, mais le bandeau n\'y est pas affiché. Le plus souvent, une autre extension remplace les pages (page de maintenance ou « bientôt en ligne ») ou un cache sert une ancienne version. Si c\'est voulu, vous pouvez ignorer ce point.' ),
				array( 'El banner no aparece en tus páginas', 'Tus páginas responden, pero el banner no se muestra en ellas. Normalmente otro plugin sustituye las páginas, por ejemplo una página de mantenimiento o «próximamente», o una caché entrega una versión antigua. Si es intencionado, puedes ignorarlo.' )
			),
			'scan_partial'  => PSCB_I18n::l(
				array( '%1$d Seiten konnten nicht geprüft werden', 'Diese Seiten haben nicht geantwortet oder sind von der Prüfung ausgenommen. Die übrigen Ergebnisse sind gültig.' ),
				array( '%1$d pages could not be checked', 'These pages did not respond or are excluded from checks. The other results are valid.' ),
				array( '%1$d pages n\'ont pas pu être vérifiées', 'Ces pages n\'ont pas répondu ou sont exclues de la vérification. Les autres résultats restent valables.' ),
				array( 'No se pudieron comprobar %1$d páginas', 'Estas páginas no respondieron o están excluidas de la comprobación. El resto de resultados es válido.' )
			),
			'unknown'       => PSCB_I18n::l(
				array( 'Unbekannter Dienst: %1$s', 'Ist bereits blockiert und richtet keinen Schaden an. Ordne ihn ein, damit Besucher zustimmen können.' ),
				array( 'Unknown service: %1$s', 'Already blocked and harmless. Classify it so visitors can consent to it.' ),
				array( 'Service inconnu : %1$s', 'Déjà bloqué et sans danger. Classez-le pour que les visiteurs puissent y consentir.' ),
				array( 'Servicio desconocido: %1$s', 'Ya está bloqueado y no causa daños. Clasifícalo para que los visitantes puedan dar su consentimiento.' )
			),
			'unknown_img'   => PSCB_I18n::l(
				array( 'Bilder von %1$s laden ohne Zustimmung', 'Bilder unbekannter Server werden nicht blockiert, damit Bild-CDNs funktionieren. Ordne den Server ein: als Dienst wird er blockiert, als erlaubt bleibt er.' ),
				array( 'Images from %1$s load without consent', 'Images from unknown servers are not blocked so image CDNs keep working. Classify the server: as a service it gets blocked, as allowed it stays.' ),
				array( 'Des images de %1$s se chargent sans consentement', 'Les images de serveurs inconnus ne sont pas bloquées afin que les CDN d\'images fonctionnent. Classez le serveur : comme service il sera bloqué, comme autorisé il restera.' ),
				array( 'Imágenes de %1$s se cargan sin consentimiento', 'Las imágenes de servidores desconocidos no se bloquean para que los CDN de imágenes sigan funcionando. Clasifica el servidor: como servicio se bloquea, como permitido se mantiene.' )
			),
			'cookie'        => PSCB_I18n::l(
				array( 'Cookie ohne Zustimmung: %1$s', 'Dein Server setzt dieses Cookie auf %2$d Seite(n), bevor Besucher zustimmen. Ist es technisch nötig (z. B. Warenkorb, Login, Sprache), ist das in Ordnung: Markiere es als notwendig, dann ist der Punkt erledigt. Sonst muss das Plugin, das es setzt, angepasst werden.' ),
				array( 'Cookie without consent: %1$s', 'Your server sets this cookie on %2$d page(s) before visitors consent. If it is technically required (cart, login, language), that is fine: mark it essential and the item is done. Otherwise the plugin that sets it must be changed.' ),
				array( 'Cookie sans consentement : %1$s', 'Votre serveur dépose ce cookie sur %2$d page(s) avant le consentement des visiteurs. S\'il est techniquement nécessaire (panier, connexion, langue), c\'est correct : marquez-le comme essentiel et le point est réglé. Sinon, l\'extension qui le dépose doit être modifiée.' ),
				array( 'Cookie sin consentimiento: %1$s', 'Tu servidor instala esta cookie en %2$d página(s) antes de que los visitantes den su consentimiento. Si es técnicamente necesaria (carrito, inicio de sesión, idioma), está bien: márcala como esencial y el punto queda resuelto. Si no, hay que modificar el plugin que la instala.' )
			),
			'cookie_svc'    => PSCB_I18n::l(
				array( 'Tracking-Cookie ohne Zustimmung: %1$s', 'Dieses Cookie gehört zu einem Tracking-Dienst und wird vom Server gesetzt. Das ist ohne Zustimmung nicht erlaubt. Prüfe serverseitiges Tracking.' ),
				array( 'Tracking cookie without consent: %1$s', 'This cookie belongs to a tracking service and is set by the server, which is not allowed without consent. Check server-side tracking.' ),
				array( 'Cookie de suivi sans consentement : %1$s', 'Ce cookie appartient à un service de suivi et est déposé par le serveur, ce qui n\'est pas autorisé sans consentement. Vérifiez le suivi côté serveur.' ),
				array( 'Cookie de seguimiento sin consentimiento: %1$s', 'Esta cookie pertenece a un servicio de seguimiento y la instala el servidor, lo que no está permitido sin consentimiento. Revisa el seguimiento del lado del servidor.' )
			),
		);
	}

	private static function make( $id, $sev, $k, array $p, $a ) {
		return array(
			'id'  => $id,
			'sev' => $sev,
			'k'   => $k,
			'p'   => $p,
			'a'   => $a,
		);
	}
}
