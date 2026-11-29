<?php
/**
 * Tests for the lock that keeps one feed generation running at a time.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-lock.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-creator.php';

class FeedGenerationLockTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * Stubs get_option: the lock option holds $lock_value, the others return their default.
	 *
	 * @param int $lock_value The timestamp the lock was taken at.
	 */
	private function stub_options( int $lock_value ): void {

		Functions\when( 'get_option' )->alias(
			function ( $name, $default_value = false ) use ( $lock_value ) {
				return Dicha_Skroutz_Feed_Generation_Lock::OPTION_NAME === $name ? $lock_value : $default_value;
			}
		);
	}

	/**
	 * regression: a second run while the lock is held returns false and generates nothing.
	 */
	public function test_second_run_while_locked_does_not_generate(): void {

		Functions\when( 'add_option' )->justReturn( false );
		$this->stub_options( time() - 60 );
		Functions\expect( 'delete_option' )->never();
		Functions\expect( 'apply_filters' )->never();
		$logger = Mockery::mock();
		$logger->shouldReceive( 'warning' )->once();
		Functions\when( 'wc_get_logger' )->justReturn( $logger );

		$creator = new Dicha_Skroutz_Feed_Creator();

		$this->assertFalse( $creator->create_feed() );
		$this->assertTrue( $creator->was_blocked_by_lock() );
	}

	/**
	 * regression: a lock older than 30 minutes (a crashed run) is replaced.
	 */
	public function test_stale_lock_is_replaced(): void {

		$added = [ false, true ];
		Functions\when( 'add_option' )->alias(
			function () use ( &$added ) {
				return array_shift( $added );
			}
		);
		$this->stub_options( time() - Dicha_Skroutz_Feed_Generation_Lock::STALE_AFTER - 10 );
		Functions\expect( 'delete_option' )->once()->with( Dicha_Skroutz_Feed_Generation_Lock::OPTION_NAME );

		$this->assertTrue( ( new Dicha_Skroutz_Feed_Generation_Lock() )->acquire() );
	}

	/**
	 * regression: the lock is released when the generation throws.
	 */
	public function test_lock_is_released_after_an_exception(): void {

		Functions\when( 'add_option' )->justReturn( true );
		$this->stub_options( time() );
		Functions\when( 'apply_filters' )->alias(
			function () {
				throw new RuntimeException( 'generation crashed' );
			}
		);
		Functions\expect( 'delete_option' )->once()->with( Dicha_Skroutz_Feed_Generation_Lock::OPTION_NAME );

		$this->expectExceptionMessage( 'generation crashed' );

		( new Dicha_Skroutz_Feed_Creator() )->create_feed();
	}
}
