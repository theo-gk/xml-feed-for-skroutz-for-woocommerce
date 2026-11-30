<?php
/**
 * Tests for the failed-jobs area of get-last-errors.
 */

use Brain\Monkey\Functions;

if ( ! class_exists( 'ActionScheduler_Store' ) ) {
	// Minimal stand-in for Action Scheduler, which unit tests do not load.
	class ActionScheduler_Store {

		const STATUS_FAILED = 'failed';
	}
}

if ( ! class_exists( 'ActionScheduler' ) ) {
	class ActionScheduler {

		public static $store;

		public static function store() {
			return self::$store;
		}
	}
}

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-monitor.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-agent-status.php';

class AgentStatusFailedJobsTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * regression: the store applies "date" only as a DateTime, so a string made get-last-errors ignore "since".
	 */
	public function test_failed_jobs_passes_since_as_a_datetime(): void {
		$since = 1700000000;

		Functions\when( 'as_get_datetime_object' )->alias(
			static function ( $time ) {
				return ( new DateTime( '@' . $time ) );
			}
		);

		$store = new class() {

			public $calls = [];

			public function query_actions( $args, $return_format = 'ids' ) {
				$this->calls[] = $args;

				return 0;
			}
		};

		ActionScheduler::$store = $store;

		( new Dicha_Skroutz_Feed_Agent_Status() )->failed_jobs( $since );

		$this->assertNotEmpty( $store->calls );

		foreach ( $store->calls as $args ) {
			$this->assertInstanceOf( DateTime::class, $args['date'] );
			$this->assertSame( $since, $args['date']->getTimestamp() );
		}
	}
}
