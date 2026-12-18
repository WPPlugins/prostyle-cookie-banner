<?php
/**
 * Languages. The banner speaks German, English, French or Spanish: by default in the visitor's
 * browser language, on WPML/Polylang sites in the language of the page, or one fixed language
 * (setting banner_lang). The dashboard follows the user's profile language.
 */

defined( 'ABSPATH' ) || exit;

class PSCB_I18n {
	const LANGS = array( 'de', 'en', 'fr', 'es' );

	/** Language code for a locale: de, fr, es, otherwise en. */
	public static function lang( $locale = null ) {
		$locale = substr( (string) ( $locale ? $locale : determine_locale() ), 0, 2 );
		return in_array( $locale, self::LANGS, true ) ? $locale : 'en';
	}

	public static function site_lang() {
		return self::lang( get_locale() );
	}

	/** Language rendered on the server (placeholders, shortcodes): the fixed banner language, else the site's. */
	public static function page_lang() {
		$fixed = PSCB_Settings::get( 'banner_lang' );
		return in_array( $fixed, self::LANGS, true ) ? $fixed : self::site_lang();
	}

	/** WPML or Polylang: every page already has its own language, so the banner follows the page. */
	public static function multilingual() {
		return defined( 'ICL_SITEPRESS_VERSION' ) || function_exists( 'pll_current_language' );
	}

	/** Languages the visitor script may choose from; the first one is the fallback. */
	public static function banner_langs() {
		$page = self::page_lang();
		$one = 'auto' !== PSCB_Settings::get( 'banner_lang' ) || self::multilingual();
		if ( $one ) {
			return array( $page );
		}
		return array_values( array_unique( array_merge( array( $page ), self::LANGS ) ) );
	}

	/** Dashboard language, from the user's profile. */
	public static function admin_lang() {
		return self::lang();
	}

	/** Builds a ['de' => …, 'en' => …, 'fr' => …, 'es' => …] array. */
	public static function l( $de, $en, $fr, $es ) {
		return array( 'de' => $de, 'en' => $en, 'fr' => $fr, 'es' => $es );
	}

	/** Picks the entry for $lang, falling back to English. */
	public static function pick( $value, $lang ) {
		if ( ! is_array( $value ) ) {
			return (string) $value;
		}
		if ( isset( $value[ $lang ] ) ) {
			return $value[ $lang ];
		}
		return isset( $value['en'] ) ? $value['en'] : (string) reset( $value );
	}

	public static function categories( $lang ) {
		$c = array(
			'ess'  => self::l(
				array( 'Essenziell', 'Für den Betrieb der Website nötig. Immer aktiv.' ),
				array( 'Essential', 'Required for the website to work. Always active.' ),
				array( 'Essentiels', 'Nécessaires au fonctionnement du site. Toujours actifs.' ),
				array( 'Esenciales', 'Necesarios para el funcionamiento del sitio web. Siempre activos.' )
			),
			'stat' => self::l(
				array( 'Statistik', 'Zeigt, wie Besucher die Website nutzen.' ),
				array( 'Statistics', 'Shows how visitors use the website.' ),
				array( 'Statistiques', 'Montrent comment les visiteurs utilisent le site.' ),
				array( 'Estadísticas', 'Muestran cómo los visitantes utilizan el sitio web.' )
			),
			'mkt'  => self::l(
				array( 'Marketing', 'Misst den Erfolg von Werbung und ermöglicht passende Anzeigen.' ),
				array( 'Marketing', 'Measures advertising success and enables relevant ads.' ),
				array( 'Marketing', 'Mesurent l\'efficacité de la publicité et permettent des annonces pertinentes.' ),
				array( 'Marketing', 'Miden el éxito de la publicidad y permiten anuncios relevantes.' )
			),
			'med'  => self::l(
				array( 'Externe Medien', 'Lädt Videos, Karten und andere Inhalte fremder Anbieter.' ),
				array( 'External media', 'Loads videos, maps and other content from third parties.' ),
				array( 'Médias externes', 'Chargent des vidéos, des cartes et d\'autres contenus de tiers.' ),
				array( 'Medios externos', 'Cargan vídeos, mapas y otros contenidos de terceros.' )
			),
		);
		$out = array();
		foreach ( $c as $key => $t ) {
			$p           = self::pick( $t, $lang );
			$out[ $key ] = array(
				'name' => $p[0],
				'desc' => $p[1],
			);
		}
		return $out;
	}

	public static function duration( $code, $lang ) {
		$map = array(
			'session' => self::l( 'Sitzung', 'Session', 'Session', 'Sesión' ),
			'30m'     => self::l( '30 Minuten', '30 minutes', '30 minutes', '30 minutos' ),
			'1d'      => self::l( '1 Tag', '1 day', '1 jour', '1 día' ),
			'3mo'     => self::l( '3 Monate', '3 months', '3 mois', '3 meses' ),
			'6mo'     => self::l( '6 Monate', '6 months', '6 mois', '6 meses' ),
			'12mo'    => self::l( '12 Monate', '12 months', '12 mois', '12 meses' ),
			'13mo'    => self::l( '13 Monate', '13 months', '13 mois', '13 meses' ),
			'1y'      => self::l( '1 Jahr', '1 year', '1 an', '1 año' ),
			'2y'      => self::l( '2 Jahre', '2 years', '2 ans', '2 años' ),
		);
		if ( isset( $map[ $code ] ) ) {
			return self::pick( $map[ $code ], $lang );
		}
		// Other lifetimes, such as 90d or 400d.
		if ( preg_match( '/^(\d+)(m|h|d|w|mo|y)$/', (string) $code, $m ) ) {
			$units = array(
				'm'  => self::l( 'Minuten', 'minutes', 'minutes', 'minutos' ),
				'h'  => self::l( 'Stunden', 'hours', 'heures', 'horas' ),
				'd'  => self::l( 'Tage', 'days', 'jours', 'días' ),
				'w'  => self::l( 'Wochen', 'weeks', 'semaines', 'semanas' ),
				'mo' => self::l( 'Monate', 'months', 'mois', 'meses' ),
				'y'  => self::l( 'Jahre', 'years', 'ans', 'años' ),
			);
			return $m[1] . ' ' . self::pick( $units[ $m[2] ], $lang );
		}
		return (string) $code;
	}

	/** Months a duration code stands for, used to find the longest cookie lifetime. */
	public static function duration_months( $code ) {
		if ( preg_match( '/^(\d+)(m|h|d|w|mo|y)$/', (string) $code, $p ) ) {
			$per = array( 'm' => 0, 'h' => 0, 'd' => 1 / 30, 'w' => 7 / 30, 'mo' => 1, 'y' => 12 );
			return $p[1] * $per[ $p[2] ];
		}
		return 0;
	}

	public static function land( $code, $lang ) {
		$map  = array(
			'eu'     => self::l( 'EU', 'EU', 'UE', 'UE' ),
			'us_dpf' => self::l( 'USA (Data Privacy Framework)', 'USA (Data Privacy Framework)', 'États-Unis (Data Privacy Framework)', 'EE. UU. (Data Privacy Framework)' ),
			'us'     => self::l( 'USA', 'USA', 'États-Unis', 'EE. UU.' ),
			'other'  => self::l( 'Drittland', 'Third country', 'Pays tiers', 'Tercer país' ),
		);
		$code = isset( $map[ $code ] ) ? $code : 'other';
		return self::pick( $map[ $code ], $lang );
	}

	/** Texts of the visitor banner. "us" and "youth" are separate sentences the banner adds when they apply. */
	public static function banner( $lang ) {
		$name = PSCB_NAME;
		$all  = array(
			'de' => array(
				'title'       => 'Ihre Privatsphäre ist uns wichtig',
				'body'        => 'Wir nutzen Cookies und Dienste anderer Anbieter für Statistik, Werbung und um Videos und Karten anzuzeigen. Dabei können personenbezogene Daten wie Ihre IP-Adresse verarbeitet werden. Das passiert nur, wenn Sie zustimmen. Sie können die Website auch ohne Zustimmung nutzen, dann sind einzelne Inhalte wie Videos eventuell nicht verfügbar.',
				'revokeFab'   => 'Ihre Auswahl können Sie jederzeit über das Symbol unten links ändern oder widerrufen.',
				'us'          => 'Einige Dienste verarbeiten Daten auch in den USA.',
				'risk'        => 'Einige Dienste sitzen in Ländern ohne ein mit der EU vergleichbares Datenschutzniveau; Behörden dort könnten auf Daten zugreifen.',
				'youth'       => 'Wenn Sie unter 16 Jahre alt sind, fragen Sie bitte vorher Ihre Erziehungsberechtigten.',
				'reject'      => 'Alle ablehnen',
				'accept'      => 'Alle akzeptieren',
				'settings'    => 'Einstellungen anpassen',
				'save'        => 'Auswahl speichern',
				'panelTitle'  => 'Cookie-Einstellungen',
				'panelBody'   => 'Wählen Sie, welche Dienste wir nutzen dürfen. Essenzielle Dienste sind für den Betrieb nötig und immer aktiv.',
				'showOne'     => '1 Dienst anzeigen',
				'showMany'    => '%d Dienste anzeigen',
				'imprint'     => 'Impressum',
				'privacy'     => 'Datenschutz',
				'powered'     => 'Cookie-Einwilligung mit ' . $name,
				'open'        => 'Cookie-Einstellungen öffnen',
				'close'       => 'Schließen',
				'provider'    => 'Anbieter',
				'storage'     => 'Speicherdauer bis %s.',
				'transfer'    => 'Übermittlung: %s.',
				'privacyLink' => 'Datenschutzerklärung des Anbieters',
				'alwaysOn'    => 'Immer aktiv',
				'proofTitle'  => 'Ihr Nachweis',
				'proofLine'   => 'Gespeichert am %1$s, Banner-Fassung %2$s. Mit dieser Nachweis-ID können wir Ihre Einwilligung zuordnen:',
				'copy'        => 'Kopieren',
				'copied'      => 'Kopiert',
			),
			'en' => array(
				'title'       => 'We respect your privacy',
				'body'        => 'We use cookies and third-party services for statistics, advertising and to show videos and maps. Personal data such as your IP address may be processed. This only happens if you agree. You can use the website without agreeing, although some content such as videos may then not be available.',
				'revokeFab'   => 'You can change or withdraw your choice at any time using the icon in the bottom left corner.',
				'us'          => 'Some services also process data in the USA.',
				'risk'        => 'Some services are based in countries without a level of data protection comparable to the EU, and authorities there may access data.',
				'youth'       => 'If you are not old enough to consent yourself, please ask a parent or guardian first.',
				'reject'      => 'Reject all',
				'accept'      => 'Accept all',
				'settings'    => 'Customise settings',
				'save'        => 'Save selection',
				'panelTitle'  => 'Cookie settings',
				'panelBody'   => 'Choose which services we may use. Essential services are required for the website to work and are always active.',
				'showOne'     => 'Show 1 service',
				'showMany'    => 'Show %d services',
				'imprint'     => 'Legal notice',
				'privacy'     => 'Privacy policy',
				'powered'     => 'Cookie consent by ' . $name,
				'open'        => 'Open cookie settings',
				'close'       => 'Close',
				'provider'    => 'Provider',
				'storage'     => 'Stored for up to %s.',
				'transfer'    => 'Transfer: %s.',
				'privacyLink' => 'Provider privacy policy',
				'alwaysOn'    => 'Always active',
				'proofTitle'  => 'Your record',
				'proofLine'   => 'Saved on %1$s, banner revision %2$s. With this record ID we can match your consent:',
				'copy'        => 'Copy',
				'copied'      => 'Copied',
			),
			'fr' => array(
				'title'       => 'Nous respectons votre vie privée',
				'body'        => 'Nous utilisons des cookies et des services de tiers pour les statistiques, la publicité et l\'affichage de vidéos et de cartes. Des données personnelles, comme votre adresse IP, peuvent alors être traitées. Cela n\'a lieu qu\'avec votre consentement. Vous pouvez utiliser le site sans donner votre consentement ; certains contenus, comme les vidéos, peuvent alors ne pas être disponibles.',
				'revokeFab'   => 'Vous pouvez modifier ou retirer votre choix à tout moment via l\'icône en bas à gauche.',
				'us'          => 'Certains services traitent également des données aux États-Unis.',
				'risk'        => 'Certains services sont situés dans des pays dont le niveau de protection des données n\'est pas comparable à celui de l\'UE ; les autorités locales pourraient accéder aux données.',
				'youth'       => 'Si vous n\'avez pas l\'âge requis pour consentir vous-même, demandez d\'abord l\'autorisation à vos parents ou à votre tuteur légal.',
				'reject'      => 'Tout refuser',
				'accept'      => 'Tout accepter',
				'settings'    => 'Personnaliser',
				'save'        => 'Enregistrer la sélection',
				'panelTitle'  => 'Paramètres des cookies',
				'panelBody'   => 'Choisissez les services que nous pouvons utiliser. Les services essentiels sont nécessaires au fonctionnement du site et sont toujours actifs.',
				'showOne'     => 'Afficher 1 service',
				'showMany'    => 'Afficher %d services',
				'imprint'     => 'Mentions légales',
				'privacy'     => 'Politique de confidentialité',
				'powered'     => 'Consentement avec ' . $name,
				'open'        => 'Ouvrir les paramètres des cookies',
				'close'       => 'Fermer',
				'provider'    => 'Fournisseur',
				'storage'     => 'Durée de conservation : jusqu\'à %s.',
				'transfer'    => 'Transfert : %s.',
				'privacyLink' => 'Politique de confidentialité du fournisseur',
				'alwaysOn'    => 'Toujours actif',
				'proofTitle'  => 'Votre preuve',
				'proofLine'   => 'Enregistré le %1$s, révision %2$s du bandeau. Cet identifiant nous permet de retrouver votre consentement :',
				'copy'        => 'Copier',
				'copied'      => 'Copié',
			),
			'es' => array(
				'title'       => 'Respetamos su privacidad',
				'body'        => 'Utilizamos cookies y servicios de terceros para estadísticas, publicidad y para mostrar vídeos y mapas. Para ello pueden tratarse datos personales, como su dirección IP. Esto solo ocurre si usted lo acepta. Puede usar el sitio web sin dar su consentimiento, aunque entonces algunos contenidos, como vídeos, podrían no estar disponibles.',
				'revokeFab'   => 'Puede cambiar o retirar su elección en cualquier momento mediante el icono de la esquina inferior izquierda.',
				'us'          => 'Algunos servicios también tratan datos en EE. UU.',
				'risk'        => 'Algunos servicios están en países sin un nivel de protección de datos comparable al de la UE; las autoridades de allí podrían acceder a los datos.',
				'youth'       => 'Si no tiene la edad necesaria para dar su consentimiento, pida primero permiso a sus padres o tutores.',
				'reject'      => 'Rechazar todo',
				'accept'      => 'Aceptar todo',
				'settings'    => 'Personalizar',
				'save'        => 'Guardar selección',
				'panelTitle'  => 'Configuración de cookies',
				'panelBody'   => 'Elija qué servicios podemos utilizar. Los servicios esenciales son necesarios para el funcionamiento del sitio web y están siempre activos.',
				'showOne'     => 'Mostrar 1 servicio',
				'showMany'    => 'Mostrar %d servicios',
				'imprint'     => 'Aviso legal',
				'privacy'     => 'Política de privacidad',
				'powered'     => 'Consentimiento con ' . $name,
				'open'        => 'Abrir la configuración de cookies',
				'close'       => 'Cerrar',
				'provider'    => 'Proveedor',
				'storage'     => 'Plazo de conservación: hasta %s.',
				'transfer'    => 'Transferencia: %s.',
				'privacyLink' => 'Política de privacidad del proveedor',
				'alwaysOn'    => 'Siempre activo',
				'proofTitle'  => 'Su registro',
				'proofLine'   => 'Guardado el %1$s, revisión %2$s del banner. Con este ID podemos identificar su consentimiento:',
				'copy'        => 'Copiar',
				'copied'      => 'Copiado',
			),
		);
		return isset( $all[ $lang ] ) ? $all[ $lang ] : $all['en'];
	}

	/** Texts of the content placeholders, rendered server-side so they work with page caches. */
	public static function blocker( $lang ) {
		$all = array(
			'de' => array(
				'text'    => 'Beim Laden werden Daten an %s übertragen.',
				'textUs'  => 'Beim Laden werden Daten an %s übertragen, auch in die USA.',
				'unknown' => 'Dieser Inhalt stammt von %s. Beim Laden werden Daten an diesen Anbieter übertragen.',
				'more'    => 'Mehr dazu in der Datenschutzerklärung.',
				'load'    => 'Inhalt laden',
				'video'   => 'Video laden',
				'map'     => 'Karte laden',
				'always'  => '%s immer erlauben',
			),
			'en' => array(
				'text'    => 'Loading this sends data to %s.',
				'textUs'  => 'Loading this sends data to %s, including to the USA.',
				'unknown' => 'This content comes from %s. Loading it sends data to this provider.',
				'more'    => 'Read more in the privacy policy.',
				'load'    => 'Load content',
				'video'   => 'Load video',
				'map'     => 'Load map',
				'always'  => 'Always allow %s',
			),
			'fr' => array(
				'text'    => 'Le chargement transmet des données à %s.',
				'textUs'  => 'Le chargement transmet des données à %s, y compris aux États-Unis.',
				'unknown' => 'Ce contenu provient de %s. Le chargement transmet des données à ce fournisseur.',
				'more'    => 'En savoir plus dans la politique de confidentialité.',
				'load'    => 'Charger le contenu',
				'video'   => 'Charger la vidéo',
				'map'     => 'Charger la carte',
				'always'  => 'Toujours autoriser : %s',
			),
			'es' => array(
				'text'    => 'Al cargar se transmiten datos a %s.',
				'textUs'  => 'Al cargar se transmiten datos a %s, también a EE. UU.',
				'unknown' => 'Este contenido procede de %s. Al cargarlo se transmiten datos a este proveedor.',
				'more'    => 'Más información en la política de privacidad.',
				'load'    => 'Cargar contenido',
				'video'   => 'Cargar vídeo',
				'map'     => 'Cargar mapa',
				'always'  => 'Permitir siempre: %s',
			),
		);
		return isset( $all[ $lang ] ) ? $all[ $lang ] : $all['en'];
	}

	/** Column headings of the [pscb_cookies] table. */
	public static function list_headings( $lang ) {
		$all = array(
			'de' => array( 'Dienst', 'Zweck', 'Cookies', 'Datenübermittlung' ),
			'en' => array( 'Service', 'Purpose', 'Cookies', 'Data transfer' ),
			'fr' => array( 'Service', 'Finalité', 'Cookies', 'Transfert de données' ),
			'es' => array( 'Servicio', 'Finalidad', 'Cookies', 'Transferencia de datos' ),
		);
		return isset( $all[ $lang ] ) ? $all[ $lang ] : $all['en'];
	}
}
