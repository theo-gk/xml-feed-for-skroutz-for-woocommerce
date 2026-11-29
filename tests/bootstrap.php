<?php
/**
 * PHPUnit bootstrap: Brain Monkey unit tests, no WordPress loaded.
 *
 * Each test case extends Dicha_Skroutz_Feed_Test_Case, which sets up and tears down Brain Monkey.
 */

// Dev tools: vendor/, or tools/vendor/ when the plugin commits a runtime vendor/ (pattern DCP-010).
// In that case both load; the root vendor/ goes last so its runtime packages win.
foreach ( [ '/tools/vendor/autoload.php', '/vendor/autoload.php' ] as $dc_autoload ) {
	if ( file_exists( dirname( __DIR__ ) . $dc_autoload ) ) {
		require_once dirname( __DIR__ ) . $dc_autoload;
	}
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! defined( 'WPINC' ) ) {
	define( 'WPINC', 'wp-includes' );
}

// The plugin constants as the main file defines them today (the main file is not loaded in unit
// tests). The names follow the plugin, not yet pattern DCP-012 (pending in docs/decisions.md):
// when DCP-012 renames them, this list changes with it.
$dc_plugin_root = dirname( __DIR__ );
$dc_constants   = [
	'DICHA_SKROUTZ_FEED_VERSION'        => '0.0.0-test',
	'DICHA_SKROUTZ_FEED_SLUG'           => 'xml-feed-for-skroutz-for-woocommerce',
	'DICHA_SKROUTZ_FEED_FILE'           => $dc_plugin_root . '/xml-feed-for-skroutz-for-woocommerce.php',
	'DICHA_SKROUTZ_FEED_BASE_FILE'      => 'xml-feed-for-skroutz-for-woocommerce/xml-feed-for-skroutz-for-woocommerce.php',
	'DICHA_SKROUTZ_FEED_PLUGIN_DIR_URL' => 'https://example.test/wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/',
];
foreach ( $dc_constants as $dc_name => $dc_value ) {
	if ( ! defined( $dc_name ) ) {
		define( $dc_name, $dc_value );
	}
}

require_once __DIR__ . '/class-test-case.php';
