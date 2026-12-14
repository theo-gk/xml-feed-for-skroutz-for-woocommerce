<?php
/**
 * Feed scenario suite (spec 018): hook isolation.
 *
 * Test code, never shipped (.distignore). Run only through WP-CLI on a local QA site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes, for the whole run, the callbacks of other plugins and themes from the hooks that change what
 * the feed holds (R8): the suite tests this plugin, not the site's mix. Nothing is written anywhere.
 */
class Dicha_Skroutz_Feed_Suite_Hooks {

	/**
	 * Hook names that start with one of these are covered.
	 */
	private const PREFIXES = [
		'dicha_skroutz_feed',
		'woocommerce_product_get_',
		'woocommerce_product_variation_get_',
		'woocommerce_variation_prices_',
	];

	/**
	 * Hooks covered by their exact name.
	 */
	private const NAMES = [
		'sanitize_title',
		'woocommerce_get_price_including_tax',
		'woocommerce_available_variation',
		'woocommerce_hide_invisible_variations',
	];

	/**
	 * Removes the third-party callbacks of the covered hooks.
	 *
	 * @return array<int,array{0:string,1:int,2:string}> The removed ones: hook, priority, "file:line".
	 */
	public function isolate(): array {
		global $wp_filter;

		$removed = [];

		foreach ( array_keys( $wp_filter ) as $hook ) {
			$hook = (string) $hook;

			if ( ! self::covered( $hook ) || ! $wp_filter[ $hook ] instanceof WP_Hook ) {
				continue;
			}

			$object = $wp_filter[ $hook ];

			foreach ( $object->callbacks as $priority => $items ) {
				foreach ( $items as $item ) {
					$where = self::locate( $item['function'] );

					if ( null !== $where && self::third_party( $where[0] ) ) {
						$object->remove_filter( $hook, $item['function'], (int) $priority );
						$removed[] = [ $hook, (int) $priority, $where[0] . ':' . $where[1] ];
					}
				}
			}
		}

		return $removed;
	}

	/**
	 * If a hook is one of the covered ones.
	 *
	 * @param string $hook The hook name.
	 *
	 * @return bool
	 */
	public static function covered( string $hook ): bool {
		if ( in_array( $hook, self::NAMES, true ) ) {
			return true;
		}

		foreach ( self::PREFIXES as $prefix ) {
			if ( 0 === strpos( $hook, $prefix ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The file and line of a callback. null for a PHP built-in (it stays); "?" when it cannot be read (it goes).
	 *
	 * @param mixed $callback The callback of a hook.
	 *
	 * @return array{0:string,1:string}|null
	 */
	private static function locate( $callback ): ?array {
		try {
			if ( $callback instanceof Closure ) {
				$reflection = new ReflectionFunction( $callback );
			} elseif ( is_string( $callback ) && false !== strpos( $callback, '::' ) ) {
				$reflection = new ReflectionMethod( $callback );
			} elseif ( is_string( $callback ) ) {
				$reflection = new ReflectionFunction( $callback );
			} elseif ( is_array( $callback ) && 2 === count( $callback ) ) {
				$reflection = new ReflectionMethod( $callback[0], (string) $callback[1] );
			} elseif ( is_object( $callback ) ) {
				$reflection = new ReflectionMethod( $callback, '__invoke' );
			} else {
				return [ '?', '0' ];
			}
		} catch ( ReflectionException $e ) {
			return [ '?', '0' ];
		}

		if ( $reflection->isInternal() ) {
			return null;
		}

		return [ wp_normalize_path( (string) $reflection->getFileName() ), (string) $reflection->getStartLine() ];
	}

	/**
	 * If a file is outside WordPress core, WooCommerce and this plugin.
	 *
	 * @param string $file The file, normalised.
	 *
	 * @return bool
	 */
	private static function third_party( string $file ): bool {
		$own = [
			ABSPATH . WPINC . '/',
			ABSPATH . 'wp-admin/',
			WC_ABSPATH,
			DICHA_SKROUTZ_FEED_PLUGIN_DIR,
		];

		foreach ( $own as $folder ) {
			if ( 0 === strpos( $file, wp_normalize_path( $folder ) ) ) {
				return false;
			}
		}

		return true;
	}
}
