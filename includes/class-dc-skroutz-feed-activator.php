<?php

/**
 * Fired during plugin activation
 */
class Dicha_Skroutz_Feed_Activator {

	/**
	 * Code to run on activation.
	 */
	public static function activate() {
		// The AI assistant access starts at Off; sites that update have no such option, which reads as Off.
		add_option( 'dicha_skroutz_feed_agent_access', 'off', '', false );
	}
}