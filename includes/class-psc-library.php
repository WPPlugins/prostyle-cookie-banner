<?php
/**
 * Built-in service library: who a third-party host belongs to, which category it needs,
 * and what to tell visitors about it. Hosts are "domain[/path-prefix]" patterns.
 */

defined( 'ABSPATH' ) || exit;

class PSCB_Library {
	private static $cache = null;

	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$g = 'Google Ireland Ltd.';
		$lib = array(
			'psc'        => array(
				'name'     => PSCB_NAME,
				'provider' => PSCB_I18n::l( 'Betreiber dieser Website', 'Operator of this website', 'Exploitant de ce site', 'Titular de este sitio web' ),
				'cat'      => 'ess',
				'land'     => 'eu',
				'purpose'  => PSCB_I18n::l( 'Speichert Ihre Cookie-Auswahl, damit der Hinweis nicht bei jedem Besuch erscheint.', 'Stores your cookie choice so the notice does not appear on every visit.', 'Enregistre votre choix afin que l\'avis ne s\'affiche pas à chaque visite.', 'Guarda su elección para que el aviso no aparezca en cada visita.' ),
				'cookies'  => array( array( 'pscb_consent', PSCB_I18n::l( 'Auswahl und Version', 'Choice and version', 'Choix et version', 'Elección y versión' ), max( 1, (int) PSCB_Settings::get( 'consent_months' ) ) . 'mo' ) ),
				'hosts'    => array(),
			),
			'wordpress'  => array(
				'name'     => 'WordPress',
				'provider' => PSCB_I18n::l( 'Betreiber dieser Website', 'Operator of this website', 'Exploitant de ce site', 'Titular de este sitio web' ),
				'cat'      => 'ess',
				'land'     => 'eu',
				'purpose'  => PSCB_I18n::l( 'Hält angemeldete Nutzer eingeloggt und schützt Formulare.', 'Keeps signed-in users logged in and protects forms.', 'Maintient la connexion des utilisateurs et protège les formulaires.', 'Mantiene la sesión de los usuarios registrados y protege los formularios.' ),
				'cookies'  => array( array( 'wordpress_logged_in_*', PSCB_I18n::l( 'Anmeldung', 'Login', 'Connexion', 'Inicio de sesión' ), 'session' ), array( 'wp-settings-*', PSCB_I18n::l( 'Ansichtseinstellungen', 'View settings', 'Paramètres d\'affichage', 'Ajustes de visualización' ), '1y' ) ),
				'hosts'    => array(),
			),
			'ga4'        => array(
				'name'     => 'Google Analytics',
				'provider' => $g,
				'cat'      => 'stat',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Erfasst Statistiken über Seitenaufrufe und Nutzung.', 'Collects statistics on page views and usage.', 'Collecte des statistiques sur les pages vues et l\'utilisation.', 'Recopila estadísticas sobre visitas a páginas y uso.' ),
				'cookies'  => array( array( '_ga', PSCB_I18n::l( 'Unterscheidet Besucher', 'Distinguishes visitors', 'Distingue les visiteurs', 'Distingue a los visitantes' ), '2y' ), array( '_ga_*', PSCB_I18n::l( 'Sitzungsstatus', 'Session state', 'État de la session', 'Estado de la sesión' ), '2y' ) ),
				'hosts'    => array( 'googletagmanager.com/gtag/js', 'google-analytics.com', 'analytics.google.com' ),
				'inline'   => array( "gtag('config'", 'gtag("config"', 'google-analytics.com/analytics.js', 'GoogleAnalyticsObject' ),
				'privacy'  => 'https://policies.google.com/privacy',
			),
			'gtm'        => array(
				'name'     => 'Google Tag Manager',
				'provider' => $g,
				'cat'      => 'stat',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Lädt Statistik- und Marketing-Dienste. Deren Cookies richten sich nach Ihrer Auswahl.', 'Loads statistics and marketing services. Their cookies follow your choice.', 'Charge des services de statistiques et de marketing. Leurs cookies suivent votre choix.', 'Carga servicios de estadísticas y marketing. Sus cookies siguen su elección.' ),
				'cookies'  => array(),
				'hosts'    => array( 'googletagmanager.com' ),
				'inline'   => array( 'googletagmanager.com/gtm.js', "'gtm.start'", '"gtm.start"' ),
				'privacy'  => 'https://policies.google.com/privacy',
			),
			'gads'       => array(
				'name'     => 'Google Ads',
				'provider' => $g,
				'cat'      => 'mkt',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Misst, ob Besucher nach einem Anzeigenklick Kontakt aufnehmen oder kaufen.', 'Measures whether visitors contact or buy after an ad click.', 'Mesure si les visiteurs prennent contact ou achètent après un clic sur une annonce.', 'Mide si los visitantes contactan o compran tras hacer clic en un anuncio.' ),
				'cookies'  => array( array( '_gcl_au', PSCB_I18n::l( 'Conversion-Messung', 'Conversion tracking', 'Suivi des conversions', 'Seguimiento de conversiones' ), '3mo' ) ),
				// Google answers on the visitor's country domain too (www.google.de/ads/ga-audiences).
				'hosts'    => array( 'googleadservices.com', 'googleads.g.doubleclick.net', 'doubleclick.net', 'google.com/pagead', 'googlesyndication.com', 'google.com/ads/ga-audiences', 'google.de/pagead', 'google.de/ads/ga-audiences', 'google.at/pagead', 'google.at/ads/ga-audiences', 'google.ch/pagead', 'google.ch/ads/ga-audiences' ),
				'inline'   => array( 'googleadservices.com', "'AW-", '"AW-' ),
				'privacy'  => 'https://policies.google.com/privacy',
			),
			'meta'       => array(
				'name'     => 'Meta Pixel',
				'provider' => 'Meta Platforms Ireland Ltd.',
				'cat'      => 'mkt',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Misst den Erfolg von Anzeigen auf Facebook und Instagram.', 'Measures the success of ads on Facebook and Instagram.', 'Mesure l\'efficacité des annonces sur Facebook et Instagram.', 'Mide el éxito de los anuncios en Facebook e Instagram.' ),
				'cookies'  => array( array( '_fbp', PSCB_I18n::l( 'Ordnet Besuche Werbekampagnen zu', 'Links visits to ad campaigns', 'Associe les visites aux campagnes publicitaires', 'Asocia las visitas a campañas publicitarias' ), '3mo' ) ),
				'hosts'    => array( 'connect.facebook.net', 'facebook.com/tr', 'facebook.net' ),
				'inline'   => array( 'fbq(', 'connect.facebook.net' ),
				'privacy'  => 'https://www.facebook.com/privacy/policy/',
			),
			'linkedin'   => array(
				'name'     => 'LinkedIn Insight Tag',
				'provider' => 'LinkedIn Ireland Unlimited Company',
				'cat'      => 'mkt',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Misst den Erfolg von Anzeigen auf LinkedIn.', 'Measures the success of ads on LinkedIn.', 'Mesure l\'efficacité des annonces sur LinkedIn.', 'Mide el éxito de los anuncios en LinkedIn.' ),
				'cookies'  => array( array( 'li_sugr', PSCB_I18n::l( 'Wiedererkennung', 'Recognition', 'Reconnaissance', 'Reconocimiento' ), '3mo' ) ),
				'hosts'    => array( 'snap.licdn.com', 'px.ads.linkedin.com' ),
				'inline'   => array( '_linkedin_partner_id', 'snap.licdn.com' ),
				'privacy'  => 'https://www.linkedin.com/legal/privacy-policy',
			),
			'tiktok'     => array(
				'name'     => 'TikTok Pixel',
				'provider' => 'TikTok Technology Ltd.',
				'cat'      => 'mkt',
				'land'     => 'other',
				'purpose'  => PSCB_I18n::l( 'Misst den Erfolg von Anzeigen auf TikTok.', 'Measures the success of ads on TikTok.', 'Mesure l\'efficacité des annonces sur TikTok.', 'Mide el éxito de los anuncios en TikTok.' ),
				'cookies'  => array( array( '_ttp', PSCB_I18n::l( 'Wiedererkennung', 'Recognition', 'Reconnaissance', 'Reconocimiento' ), '13mo' ) ),
				'hosts'    => array( 'analytics.tiktok.com' ),
				'inline'   => array( 'analytics.tiktok.com', 'ttq.load' ),
				'privacy'  => 'https://www.tiktok.com/legal/privacy-policy-eea',
			),
			'pinterest'  => array(
				'name'     => 'Pinterest Tag',
				'provider' => 'Pinterest Europe Ltd.',
				'cat'      => 'mkt',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Misst den Erfolg von Anzeigen auf Pinterest.', 'Measures the success of ads on Pinterest.', 'Mesure l\'efficacité des annonces sur Pinterest.', 'Mide el éxito de los anuncios en Pinterest.' ),
				'cookies'  => array( array( '_pin_unauth', PSCB_I18n::l( 'Wiedererkennung', 'Recognition', 'Reconnaissance', 'Reconocimiento' ), '1y' ) ),
				'hosts'    => array( 's.pinimg.com/ct', 'ct.pinterest.com' ),
				'inline'   => array( 'pintrk(' ),
				'privacy'  => 'https://policy.pinterest.com/privacy-policy',
			),
			'hotjar'     => array(
				'name'     => 'Hotjar',
				'provider' => 'Hotjar Ltd., Malta',
				'cat'      => 'stat',
				'land'     => 'eu',
				'purpose'  => PSCB_I18n::l( 'Erstellt Heatmaps und zeigt, wo Besucher klicken und scrollen.', 'Creates heatmaps showing where visitors click and scroll.', 'Crée des cartes de chaleur indiquant où les visiteurs cliquent et défilent.', 'Crea mapas de calor que muestran dónde hacen clic y se desplazan los visitantes.' ),
				'cookies'  => array( array( '_hjSessionUser_*', PSCB_I18n::l( 'Wiedererkennung', 'Recognition', 'Reconnaissance', 'Reconocimiento' ), '1y' ), array( '_hjSession_*', PSCB_I18n::l( 'Aktuelle Sitzung', 'Current session', 'Session en cours', 'Sesión actual' ), '30m' ) ),
				'hosts'    => array( 'static.hotjar.com', 'script.hotjar.com', 'hotjar.com', 'hotjar.io' ),
				'inline'   => array( 'static.hotjar.com', '_hjSettings' ),
				'privacy'  => 'https://www.hotjar.com/legal/policies/privacy/',
			),
			'clarity'    => array(
				'name'     => 'Microsoft Clarity',
				'provider' => 'Microsoft Ireland Operations Ltd.',
				'cat'      => 'stat',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Zeichnet Klicks und Scrollbewegungen auf, um die Nutzung zu verstehen.', 'Records clicks and scrolling to understand usage.', 'Enregistre les clics et le défilement pour comprendre l\'utilisation.', 'Registra los clics y el desplazamiento para entender el uso.' ),
				'cookies'  => array( array( '_clck', PSCB_I18n::l( 'Wiedererkennung', 'Recognition', 'Reconnaissance', 'Reconocimiento' ), '1y' ), array( '_clsk', PSCB_I18n::l( 'Sitzung', 'Session', 'Session', 'Sesión' ), '1d' ) ),
				'hosts'    => array( 'clarity.ms' ),
				'inline'   => array( 'clarity.ms' ),
				'privacy'  => 'https://privacy.microsoft.com/privacystatement',
			),
			'matomo'     => array(
				'name'     => 'Matomo Cloud',
				'provider' => 'InnoCraft Ltd.',
				'cat'      => 'stat',
				'land'     => 'eu',
				'purpose'  => PSCB_I18n::l( 'Erfasst Statistiken über Seitenaufrufe und Nutzung.', 'Collects statistics on page views and usage.', 'Collecte des statistiques sur les pages vues et l\'utilisation.', 'Recopila estadísticas sobre visitas a páginas y uso.' ),
				'cookies'  => array( array( '_pk_id.*', PSCB_I18n::l( 'Unterscheidet Besucher', 'Distinguishes visitors', 'Distingue les visiteurs', 'Distingue a los visitantes' ), '13mo' ) ),
				'hosts'    => array( 'matomo.cloud', 'innocraft.cloud' ),
				'inline'   => array( 'matomo.cloud' ),
				'privacy'  => 'https://matomo.org/privacy-policy/',
			),
			'youtube'    => array(
				'name'     => 'YouTube',
				'provider' => $g,
				'cat'      => 'med',
				'kind'     => 'video',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Zeigt eingebettete Videos.', 'Shows embedded videos.', 'Affiche des vidéos intégrées.', 'Muestra vídeos incrustados.' ),
				'cookies'  => array( array( 'YSC', PSCB_I18n::l( 'Wiedergabestatistik', 'Playback statistics', 'Statistiques de lecture', 'Estadísticas de reproducción' ), 'session' ), array( 'VISITOR_INFO1_LIVE', PSCB_I18n::l( 'Bandbreitenschätzung', 'Bandwidth estimate', 'Estimation de la bande passante', 'Estimación del ancho de banda' ), '6mo' ) ),
				'hosts'    => array( 'youtube.com', 'youtube-nocookie.com', 'youtu.be', 'ytimg.com' ),
				'inline'   => array( 'youtube.com/iframe_api' ),
				'privacy'  => 'https://policies.google.com/privacy',
			),
			'vimeo'      => array(
				'name'     => 'Vimeo',
				'provider' => 'Vimeo.com, Inc.',
				'cat'      => 'med',
				'kind'     => 'video',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Zeigt eingebettete Videos.', 'Shows embedded videos.', 'Affiche des vidéos intégrées.', 'Muestra vídeos incrustados.' ),
				'cookies'  => array( array( 'vuid', PSCB_I18n::l( 'Wiedergabestatistik', 'Playback statistics', 'Statistiques de lecture', 'Estadísticas de reproducción' ), '2y' ) ),
				'hosts'    => array( 'player.vimeo.com', 'vimeo.com', 'vimeocdn.com' ),
				'privacy'  => 'https://vimeo.com/privacy',
			),
			'gmaps'      => array(
				'name'     => 'Google Maps',
				'provider' => $g,
				'cat'      => 'med',
				'kind'     => 'map',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Zeigt interaktive Karten.', 'Shows interactive maps.', 'Affiche des cartes interactives.', 'Muestra mapas interactivos.' ),
				'cookies'  => array( array( 'NID', PSCB_I18n::l( 'Karteneinstellungen', 'Map settings', 'Paramètres de la carte', 'Ajustes del mapa' ), '6mo' ) ),
				'hosts'    => array( 'google.com/maps', 'maps.google.com', 'maps.googleapis.com', 'maps.gstatic.com' ), // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Host to block or link to show, nothing is loaded from it.
				'inline'   => array( 'maps.googleapis.com' ),
				'privacy'  => 'https://policies.google.com/privacy',
			),
			'osm'        => array(
				'name'     => 'OpenStreetMap',
				'provider' => 'OpenStreetMap Foundation, UK',
				'cat'      => 'med',
				'kind'     => 'map',
				'land'     => 'other',
				'purpose'  => PSCB_I18n::l( 'Zeigt interaktive Karten.', 'Shows interactive maps.', 'Affiche des cartes interactives.', 'Muestra mapas interactivos.' ),
				'cookies'  => array(),
				'hosts'    => array( 'openstreetmap.org', 'tile.openstreetmap.org' ),
				'privacy'  => 'https://wiki.osmfoundation.org/wiki/Privacy_Policy',
			),
			'gfonts'     => array(
				'name'     => 'Google Fonts',
				'provider' => $g,
				'cat'      => 'med',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Lädt Schriftarten von Servern von Google.', 'Loads fonts from Google servers.', 'Charge des polices d\'écriture depuis les serveurs de Google.', 'Carga fuentes tipográficas desde servidores de Google.' ),
				'cookies'  => array(),
				'hosts'    => array( 'fonts.googleapis.com', 'fonts.gstatic.com' ),
				'privacy'  => 'https://policies.google.com/privacy',
			),
			'calendly'   => array(
				'name'     => 'Calendly',
				'provider' => 'Calendly LLC',
				'cat'      => 'med',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Zeigt einen Kalender zur Terminbuchung.', 'Shows a calendar for booking appointments.', 'Affiche un calendrier de prise de rendez-vous.', 'Muestra un calendario para reservar citas.' ),
				'cookies'  => array(),
				'hosts'    => array( 'calendly.com', 'assets.calendly.com' ),
				'privacy'  => 'https://calendly.com/privacy',
			),
			'spotify'    => array(
				'name'     => 'Spotify',
				'provider' => 'Spotify AB',
				'cat'      => 'med',
				'land'     => 'eu',
				'purpose'  => PSCB_I18n::l( 'Spielt eingebettete Musik und Podcasts ab.', 'Plays embedded music and podcasts.', 'Lit de la musique et des podcasts intégrés.', 'Reproduce música y pódcasts incrustados.' ),
				'cookies'  => array(),
				'hosts'    => array( 'open.spotify.com' ),
				'privacy'  => 'https://www.spotify.com/legal/privacy-policy/',
			),
			'instagram'  => array(
				'name'     => 'Instagram',
				'provider' => 'Meta Platforms Ireland Ltd.',
				'cat'      => 'med',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Zeigt eingebettete Beiträge.', 'Shows embedded posts.', 'Affiche des publications intégrées.', 'Muestra publicaciones incrustadas.' ),
				'cookies'  => array(),
				'hosts'    => array( 'instagram.com', 'cdninstagram.com' ),
				'privacy'  => 'https://privacycenter.instagram.com/policy',
			),
			'x'          => array(
				'name'     => 'X (Twitter)',
				'provider' => 'Twitter International Unlimited Company',
				'cat'      => 'med',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Zeigt eingebettete Beiträge.', 'Shows embedded posts.', 'Affiche des publications intégrées.', 'Muestra publicaciones incrustadas.' ),
				'cookies'  => array(),
				'hosts'    => array( 'platform.twitter.com', 'syndication.twitter.com' ),
				'privacy'  => 'https://x.com/privacy',
			),
			'gravatar'   => array(
				'name'     => 'Gravatar',
				'provider' => 'Automattic Inc.',
				'cat'      => 'med',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Zeigt Profilbilder in Kommentaren.', 'Shows profile pictures in comments.', 'Affiche les photos de profil dans les commentaires.', 'Muestra las fotos de perfil en los comentarios.' ),
				'cookies'  => array(),
				'hosts'    => array( 'gravatar.com', 'secure.gravatar.com' ),
				'privacy'  => 'https://automattic.com/privacy/',
			),
			'stripe'     => array(
				'name'     => 'Stripe',
				'provider' => 'Stripe Payments Europe Ltd.',
				'cat'      => 'ess',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Wickelt Zahlungen ab und schützt vor Betrug. Für den Kauf erforderlich.', 'Processes payments and prevents fraud. Required for purchases.', 'Traite les paiements et protège contre la fraude. Nécessaire pour les achats.', 'Procesa los pagos y protege contra el fraude. Necesario para las compras.' ),
				'cookies'  => array( array( '__stripe_mid', PSCB_I18n::l( 'Betrugsschutz', 'Fraud prevention', 'Prévention de la fraude', 'Prevención del fraude' ), '1y' ) ),
				'hosts'    => array( 'js.stripe.com', 'm.stripe.network', 'api.stripe.com' ),
				'privacy'  => 'https://stripe.com/de/privacy',
			),
			'paypal'     => array(
				'name'     => 'PayPal',
				'provider' => 'PayPal (Europe) S.à r.l. et Cie, S.C.A.',
				'cat'      => 'ess',
				'land'     => 'eu',
				'purpose'  => PSCB_I18n::l( 'Wickelt Zahlungen ab. Für den Kauf erforderlich.', 'Processes payments. Required for purchases.', 'Traite les paiements. Nécessaire pour les achats.', 'Procesa los pagos. Necesario para las compras.' ),
				'cookies'  => array(),
				'hosts'    => array( 'paypal.com/sdk', 'paypalobjects.com' ),
				'privacy'  => 'https://www.paypal.com/de/legalhub/privacy-full',
			),
			'onoffice'   => array(
				'name'     => 'onOffice',
				'provider' => 'onOffice GmbH, Aachen',
				'cat'      => 'ess',
				'land'     => 'eu',
				'purpose'  => PSCB_I18n::l( 'Zeigt die Immobilienangebote, Exposés und Anfrageformulare aus dem Makler-CRM onOffice an.', 'Shows property listings, exposés and enquiry forms from the onOffice real estate CRM.', 'Affiche les annonces immobilières, exposés et formulaires de contact du CRM immobilier onOffice.', 'Muestra los anuncios inmobiliarios, exposés y formularios de contacto del CRM inmobiliario onOffice.' ),
				'cookies'  => array(),
				'hosts'    => array( 'onoffice.de', 'myonoffice.de', 'onoffice.com' ),
			),
			'prostyle_newsletter' => array(
				'name'     => 'Prostyle Newsletter',
				'provider' => 'Prostyle Media',
				'cat'      => 'ess',
				'land'     => 'eu',
				'purpose'  => PSCB_I18n::l( 'Zeigt das Anmeldeformular für den Newsletter und begrüßt Newsletter-Leser nach einem Klick auf einen persönlichen Link mit Namen. Die Begrüßung setzt keine Cookies und speichert nichts im Browser. Das Formular merkt sich nur, ob Sie es geschlossen haben oder schon angemeldet sind.', 'Shows the newsletter sign-up form and greets newsletter readers by name after they click a personal link. The greeting sets no cookies and stores nothing in the browser. The form only remembers whether you closed it or have already signed up.', 'Affiche le formulaire d\'inscription à la newsletter et accueille les lecteurs par leur nom après un clic sur un lien personnel. L\'accueil ne dépose aucun cookie et n\'enregistre rien dans le navigateur. Le formulaire retient seulement si vous l\'avez fermé ou si vous êtes déjà inscrit.', 'Muestra el formulario de suscripción al boletín y saluda por su nombre a los lectores tras hacer clic en un enlace personal. El saludo no usa cookies ni guarda nada en el navegador. El formulario solo recuerda si lo ha cerrado o si ya está suscrito.' ),
				'cookies'  => array(
					array( 'ptn_nl_hide', PSCB_I18n::l( 'Browser-Speicher: Anmelde-Fenster geschlossen, nicht erneut zeigen', 'Browser storage: sign-up pop-up closed, do not show again', 'Stockage du navigateur : fenêtre d\'inscription fermée, ne plus afficher', 'Almacenamiento del navegador: ventana de suscripción cerrada, no volver a mostrar' ), '14d' ),
					array( 'ptn_nlc_hide', PSCB_I18n::l( 'Browser-Speicher: Hinweis-Karte geschlossen, nicht erneut zeigen', 'Browser storage: notice card closed, do not show again', 'Stockage du navigateur : carte d\'information fermée, ne plus afficher', 'Almacenamiento del navegador: tarjeta de aviso cerrada, no volver a mostrar' ), '14d' ),
					array( 'ptn_nl_in', PSCB_I18n::l( 'Browser-Speicher: bereits angemeldet, Formular nicht mehr anbieten', 'Browser storage: already signed up, form no longer offered', 'Stockage du navigateur : déjà inscrit, formulaire plus proposé', 'Almacenamiento del navegador: ya suscrito, el formulario ya no se ofrece' ), '1y' ),
				),
				'hosts'    => array( 'app.prostyle-newsletter.de' ),
				'privacy'  => 'https://prostyle-newsletter.de/datenschutz/',
			),
			'cloudflare' => array(
				'name'     => 'Cloudflare',
				'provider' => 'Cloudflare, Inc.',
				'cat'      => 'ess',
				'land'     => 'us_dpf',
				'purpose'  => PSCB_I18n::l( 'Schützt die Website vor Angriffen und automatisierten Zugriffen.', 'Protects the website against attacks and bots.', 'Protège le site contre les attaques et les robots.', 'Protege el sitio web contra ataques y bots.' ),
				'cookies'  => array( array( '__cf_bm', PSCB_I18n::l( 'Bot-Erkennung', 'Bot detection', 'Détection des robots', 'Detección de bots' ), '30m' ) ),
				'hosts'    => array( 'challenges.cloudflare.com' ), // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Host to block or link to show, nothing is loaded from it.
				'privacy'  => 'https://www.cloudflare.com/privacypolicy/', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Host to block or link to show, nothing is loaded from it.
			),
		);
		self::$cache = apply_filters( 'pscb_library', $lib );
		return self::$cache;
	}

	/** Unknown servers the library now knows become regular services right away. */
	public static function resolve_unknown() {
		$ids = array();
		foreach ( PSCB_Settings::unknown() as $host => $u ) {
			if ( 'new' !== $u['status'] ) {
				continue;
			}
			$id = self::match_url( 'https://' . $host . '/' );
			if ( $id ) {
				$ids[] = $id;
				PSCB_Settings::set_unknown_status( $host, 'library' );
			}
		}
		if ( $ids ) {
			PSCB_Settings::add_services( array_unique( $ids ) );
		}
	}

	public static function get( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/** Lower-case host of a URL, without "www.". Returns '' for relative URLs. */
	public static function host( $url ) {
		$url = trim( (string) $url );
		if ( 0 === strpos( $url, '//' ) ) {
			$url = 'https:' . $url;
		}
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! $host ) {
			return '';
		}
		$host = strtolower( $host );
		return 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : $host;
	}

	public static function host_matches( $host, $domain ) {
		return $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain;
	}

	/** Service id whose host pattern matches $url, considering custom services too. */
	public static function match_url( $url, $services = null ) {
		$host = self::host( $url );
		if ( '' === $host ) {
			return null;
		}
		$path = (string) wp_parse_url( 0 === strpos( $url, '//' ) ? 'https:' . $url : $url, PHP_URL_PATH );
		$services = null === $services ? PSCB_Settings::known_services() : $services;
		foreach ( $services as $id => $svc ) {
			foreach ( (array) ( isset( $svc['hosts'] ) ? $svc['hosts'] : array() ) as $pattern ) {
				$parts  = explode( '/', strtolower( $pattern ), 2 );
				$domain = 0 === strpos( $parts[0], 'www.' ) ? substr( $parts[0], 4 ) : $parts[0];
				if ( ! self::host_matches( $host, $domain ) ) {
					continue;
				}
				if ( isset( $parts[1] ) && 0 !== strpos( ltrim( $path, '/' ), $parts[1] ) ) {
					continue;
				}
				// gtag.js is shared by Analytics and Ads; the tag id tells them apart.
				if ( 'ga4' === $id && preg_match( '/[?&]id=(AW|DC)-/i', $url ) ) {
					return 'gads';
				}
				return $id;
			}
		}
		return null;
	}

	public static function match_inline( $code, $services = null ) {
		$services = null === $services ? PSCB_Settings::known_services() : $services;
		foreach ( $services as $id => $svc ) {
			foreach ( (array) ( isset( $svc['inline'] ) ? $svc['inline'] : array() ) as $needle ) {
				if ( '' !== $needle && false !== strpos( $code, $needle ) ) {
					if ( 'ga4' === $id && preg_match( '/[\'"]AW-/', $code ) && ! preg_match( '/[\'"]G-/', $code ) ) {
						return 'gads';
					}
					return $id;
				}
			}
		}
		return null;
	}

	/** Known essential cookie names (prefix match with *). */
	public static function essential_cookies() {
		$names = array( 'pscb_consent', 'wordpress_*', 'wp-settings-*', 'wordpress_test_cookie', 'comment_author_*', 'woocommerce_*', 'wp_woocommerce_session_*', 'PHPSESSID', '__cf_bm', 'cf_clearance', 'pll_language', 'wp-wpml_current_language', '_wpml_*', 'wpml_browser_redirect_test' );
		return $names;
	}

	public static function cookie_matches( $name, $pattern ) {
		if ( '*' === substr( $pattern, -1 ) ) {
			return 0 === strpos( $name, substr( $pattern, 0, -1 ) );
		}
		return $name === $pattern;
	}
}
