<?php
/**
 * Tests for the manual feed generation entry point (admin-post action).
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-lock.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-creator.php';

class CreateFeedManualModeTest extends Dicha_Skroutz_Feed_Test_Case {

	protected function set_up(): void {
		parent::set_up();

		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
		Functions\when( 'admin_url' )->returnArg();
		// Another generation is running, so a request that gets past the checks ends in the "already running" redirect.
		Functions\when( 'add_option' )->justReturn( false );
		Functions\when( 'get_option' )->alias(
			function ( $name, $default_value = false ) {
				return Dicha_Skroutz_Feed_Generation_Lock::OPTION_NAME === $name ? time() : 'disabled';
			}
		);
	}

	/**
	 * security: a user without manage_options is refused with 403 and nothing runs.
	 */
	public function test_refuses_without_capability(): void {

		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'check_admin_referer' )->never();
		Functions\expect( 'add_option' )->never();
		Functions\when( 'wp_die' )->alias(
			function ( $message, $title = '', $args = [] ) {
				throw new RuntimeException( 'die:' . $args['response'] );
			}
		);

		$this->expectExceptionMessage( 'die:403' );

		( new Dicha_Skroutz_Feed_Creator() )->create_feed_manual_mode();
	}

	/**
	 * security: a request without a valid nonce is refused and nothing runs.
	 */
	public function test_refuses_without_valid_nonce(): void {

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'check_admin_referer' )->alias(
			function () {
				throw new RuntimeException( 'bad-nonce' );
			}
		);
		Functions\expect( 'add_option' )->never();

		$this->expectExceptionMessage( 'bad-nonce' );

		( new Dicha_Skroutz_Feed_Creator() )->create_feed_manual_mode();
	}

	/**
	 * security: with the capability and a valid nonce the generation is attempted and the user is redirected.
	 */
	public function test_runs_with_capability_and_nonce(): void {

		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\expect( 'check_admin_referer' )->once()->with( 'dicha_skroutz_feed_create_feed' )->andReturn( 1 );
		Functions\when( 'wp_safe_redirect' )->alias(
			function ( $url ) {
				throw new RuntimeException( 'redirect:' . $url );
			}
		);

		$this->expectExceptionMessage( 'feed_success=2' );

		( new Dicha_Skroutz_Feed_Creator() )->create_feed_manual_mode();
	}
}
