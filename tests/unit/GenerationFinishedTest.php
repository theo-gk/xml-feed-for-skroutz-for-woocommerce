<?php
/**
 * Tests for the action the creator fires at the end of a generation.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-stats.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-generation-lock.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-value-source.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-field-formats.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-optional-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-entry-fields.php';
require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-specifications.php';
require_once dirname( __DIR__, 2 ) . '/admin/class-dc-skroutz-feed-creator.php';

class GenerationFinishedTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * Payloads of the action, one per do_action() call.
	 *
	 * @var array<int, mixed>
	 */
	private array $fired = [];

	protected function set_up(): void {
		parent::set_up();

		$this->fired = [];

		Functions\when( 'doing_action' )->justReturn( false );
		Functions\when( 'do_action' )->alias(
			function ( $hook, ...$args ) {
				if ( 'dicha_skroutz_feed/generation/finished' === $hook ) {
					$this->fired[] = $args;
				}
			}
		);
	}

	/**
	 * Fires generation_finished() on a creator holding the given state.
	 *
	 * @param string               $result Result passed to the method.
	 * @param array<string, mixed> $state  Private properties to set.
	 */
	private function finish( string $result, array $state ): void {
		$creator = new Dicha_Skroutz_Feed_Creator( 'skroutz' );

		$state += [
			'start_full_time' => microtime( true ) - 2.0,
			'memory_limit'    => '536870912',
		];

		foreach ( $state as $name => $value ) {
			$property = new ReflectionProperty( $creator, $name );
			$property->setAccessible( true );
			$property->setValue( $creator, $value );
		}

		$method = new ReflectionMethod( $creator, 'generation_finished' );
		$method->setAccessible( true );
		$method->invoke( $creator, $result );
	}

	/**
	 * Kind: data. a successful run fires the action once with the 13 keys and the values of the creator.
	 */
	public function test_success_fires_once_with_the_run_numbers(): void {

		$this->finish(
			'success',
			[
				'start_memory'       => 100,
				'peak_memory_before' => 150,
				'products_queried'   => 5,
				'products_for_export'  => [ 'a' => [], 'b' => [], 'c' => [] ],
				'products_with_errors' => [ 'd' => [] ],
			]
		);

		$this->assertCount( 1, $this->fired );
		$run = $this->fired[0][0];

		$this->assertSame(
			[ 'feed_type', 'started_at', 'duration', 'memory_start', 'memory_peak_before', 'memory_peak', 'memory_limit', 'products_queried', 'products_exported', 'products_skipped', 'result', 'errors', 'trigger' ],
			array_keys( $run )
		);
		$this->assertSame( 'skroutz', $run['feed_type'] );
		$this->assertSame( 'success', $run['result'] );
		$this->assertSame( [], $run['errors'] );
		$this->assertSame( 100, $run['memory_start'] );
		$this->assertSame( 150, $run['memory_peak_before'] );
		$this->assertSame( 536870912, $run['memory_limit'] );
		$this->assertSame( 5, $run['products_queried'] );
		$this->assertSame( 3, $run['products_exported'] );
		$this->assertSame( 1, $run['products_skipped'] );
		$this->assertGreaterThanOrEqual( 2.0, $run['duration'] );
		$this->assertGreaterThan( 0, $run['memory_peak'] );
	}

	/**
	 * Kind: data. a failed run sends the error messages, a lock-lost run its own result.
	 */
	public function test_failed_and_lock_lost_results_are_sent(): void {

		$this->finish( 'failed', [ 'xml_creation_errors' => [ 'Could not create the file: /x/skroutz.xml' ] ] );
		$this->finish( 'lock_lost', [] );

		$this->assertCount( 2, $this->fired );
		$this->assertSame( 'failed', $this->fired[0][0]['result'] );
		$this->assertSame( [ 'Could not create the file: /x/skroutz.xml' ], $this->fired[0][0]['errors'] );
		$this->assertSame( 'lock_lost', $this->fired[1][0]['result'] );
	}
}
