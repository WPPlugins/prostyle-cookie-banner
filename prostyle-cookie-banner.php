<?php
/**
 * Plugin Name:       Prostyle Cookie Banner
 * Description:       Cookie consent that holds back third-party services until visitors agree, checks your site and keeps consent records on your server.
 * Version:           0.7.20
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Author:            Prostylemedia
 * Author URI:        https://prostylemedia.de
 * License:           GPL-2.0-or-later
 * Text Domain:       prostyle-cookie-banner
 */

defined( 'ABSPATH' ) || exit;

define( 'PSCB_VERSION', '0.7.20' );
define( 'PSCB_NAME', 'Prostyle Cookie Banner' ); // Display name of the product.
define( 'PSCB_FILE', __FILE__ );
define( 'PSCB_DIR', plugin_dir_path( __FILE__ ) );
define( 'PSCB_URL', plugin_dir_url( __FILE__ ) );
define( 'PSCB_SUPPORT_URL', 'https://wordpress.org/support/plugin/prostyle-cookie-banner/' );
// Link of the optional credit in the banner.
define( 'PSCB_BRAND_URL', 'https://prostylecookiebanner.de/' );
define( 'PSCB_REVIEW_URL', 'https://wordpress.org/support/plugin/prostyle-cookie-banner/reviews/#new-post' );

// The support log comes first, so it also notes an error while the other files load.

require_once PSCB_DIR . 'includes/class-psc-log.php';
PSCB_Log::boot();

foreach ( array( 'i18n', 'library', 'settings', 'install', 'consent-log', 'blocker', 'frontend', 'cache', 'scanner', 'issues', 'rest', 'admin' ) as $pscb_file ) {
	require_once PSCB_DIR . 'includes/class-psc-' . $pscb_file . '.php';
}

register_activation_hook( __FILE__, array( 'PSCB_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'PSCB_Install', 'deactivate' ) );

add_action(
	'plugins_loaded',
	function () {
		PSCB_Install::maybe_upgrade();
		PSCB_Consent_Log::init();
		PSCB_Log::init();
		// Emergency brake: after repeated errors from its own code the banner pauses on the site.
		if ( ! PSCB_Log::safe() || is_admin() ) {
			PSCB_Blocker::init();
			PSCB_Frontend::init();
		}
		PSCB_Rest::init();
		PSCB_Admin::init();
		PSCB_Install::check_version();
	}
);
