<?php
/**
 * Page caches. The banner settings are part of every page, so after a change cached pages
 * must be rebuilt, otherwise visitors keep seeing the old banner (wrong language, old texts).
 */

defined( 'ABSPATH' ) || exit;

class PSCB_Cache {
	/** Empties the caches of common caching plugins and hosts. Returns the names of those it reached. */
	public static function purge() {
		$done = array();
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
			$done[] = 'WP Rocket';
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
			$done[] = 'W3 Total Cache';
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
			$done[] = 'WP Super Cache';
		}
		if ( isset( $GLOBALS['wp_fastest_cache'] ) && method_exists( $GLOBALS['wp_fastest_cache'], 'deleteCache' ) ) {
			$GLOBALS['wp_fastest_cache']->deleteCache( true );
			$done[] = 'WP Fastest Cache';
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
			$done[] = 'SiteGround';
		}
		if ( class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' ) ) {
			autoptimizeCache::clearall();
			$done[] = 'Autoptimize';
		}
		if ( class_exists( '\seraph_accel\API' ) && method_exists( '\seraph_accel\API', 'OperateCache' ) ) {
			// Deletes the cached pages of every view (desktop, mobile) in the background.
			\seraph_accel\API::OperateCache( 2 );
			$done[] = 'Seraphinite Accelerator';
		}
		if ( class_exists( 'WpeCommon' ) && method_exists( 'WpeCommon', 'purge_varnish_cache' ) ) {
			WpeCommon::purge_varnish_cache();
			$done[] = 'WP Engine';
		}
		if ( class_exists( '\CF\WordPress\Hooks' ) ) {
			try {
				( new \CF\WordPress\Hooks() )->purgeCacheEverything();
				$done[] = 'Cloudflare';
			} catch ( Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement
				// The Cloudflare plugin is not connected; the dashboard tells the owner.
			}
		}
		$hooks = array(
			'litespeed_purge_all'               => 'LiteSpeed Cache',
			'breeze_clear_all_cache'            => 'Breeze',
			'cache_enabler_clear_complete_cache' => 'Cache Enabler',
			'wphb_clear_page_cache'             => 'Hummingbird',
			'rt_nginx_helper_purge_all'         => 'Nginx Helper',
		);
		foreach ( $hooks as $hook => $name ) {
			if ( has_action( $hook ) ) {
				do_action( $hook ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Purge hooks of other cache plugins, listed above.
				$done[] = $name;
			}
		}
		/** Hosts and agencies can hook their own cache here. */
		do_action( 'pscb_purge_cache' );
		PSCB_Log::add( 'info', 'cache', 'Caches emptied: ' . ( $done ? implode( ', ', $done ) : 'none found' ) );
		return $done;
	}

	/** Caches in front of WordPress, recognised by the response headers of the site check. */
	public static function detect( array $headers ) {
		$h     = array_change_key_case( $headers, CASE_LOWER );
		$found = array();
		if ( isset( $h['cf-ray'] ) || isset( $h['cf-cache-status'] ) ) {
			$found[] = 'Cloudflare';
		}
		if ( isset( $h['x-sucuri-id'] ) || isset( $h['x-sucuri-cache'] ) ) {
			$found[] = 'Sucuri';
		}
		if ( isset( $h['x-varnish'] ) ) {
			$found[] = 'Varnish';
		}
		if ( isset( $h['x-gateway-cache-status'] ) || isset( $h['x-proxy-cache'] ) || isset( $h['x-cache'] ) || isset( $h['x-srcache-fetch-status'] ) ) {
			$found[] = 'Server-Cache';
		}
		return $found;
	}
}
