<?php
/**
 * Tests for the product field log: order, caps, the reason and the lookups by product.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__, 2 ) . '/includes/fields/class-dc-skroutz-feed-product-field-log.php';

class ProductFieldLogTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * The stored log, and the autoload flags update_option() received.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $log = [];

	/**
	 * @var array<int, mixed>
	 */
	private array $autoload = [];

	protected function set_up(): void {
		parent::set_up();

		$this->log      = [];
		$this->autoload = [];

		Functions\when( 'sanitize_text_field' )->alias(
			static function ( $value ) {
				return trim( strip_tags( (string) $value ) );
			}
		);
		Functions\when( 'wp_get_current_user' )->justReturn( (object) [ 'ID' => 3, 'user_login' => 'editor' ] );
		Functions\when( 'get_option' )->alias(
			function ( $option, $default_value = false ) {
				return [] === $this->log ? $default_value : $this->log;
			}
		);
		Functions\when( 'update_option' )->alias(
			function ( $option, $value, $autoload = null ) {
				$this->log        = $value;
				$this->autoload[] = $autoload;
				return true;
			}
		);
	}

	/**
	 * @param int $product_id The product.
	 *
	 * @return array<int, array{product_id: int, field: string, before: string, after: string}>
	 */
	private function lines( int $product_id ): array {
		return [
			[
				'product_id' => $product_id,
				'field'      => 'outlet',
				'before'     => '',
				'after'      => 'yes',
			],
		];
	}

	/**
	 * Kind: logic. the newest entry is first, the user and reason are kept, every write passes autoload false.
	 */
	public function test_record_puts_the_newest_first_and_never_autoloads(): void {
		$first  = Dicha_Skroutz_Feed_Product_Field_Log::record( 'one', $this->lines( 1 ) );
		$second = Dicha_Skroutz_Feed_Product_Field_Log::record( 'two', $this->lines( 2 ) );

		$this->assertNotSame( $first, $second );
		$this->assertSame( [ $second, $first ], array_column( $this->log, 'id' ) );
		$this->assertSame( 'editor', $this->log[0]['user_login'] );
		$this->assertSame( 'ability', $this->log[0]['via'] );
		$this->assertSame( [ false, false ], $this->autoload );
	}

	/**
	 * Kind: logic. at most 50 entries are kept, the oldest go.
	 */
	public function test_record_keeps_at_most_fifty_entries(): void {
		for ( $i = 1; $i <= 52; $i++ ) {
			Dicha_Skroutz_Feed_Product_Field_Log::record( "r$i", $this->lines( $i ) );
		}

		$this->assertCount( 50, $this->log );
		$this->assertSame( 'r52', $this->log[0]['reason'] );
		$this->assertSame( 'r3', $this->log[49]['reason'] );
	}

	/**
	 * Kind: logic. a long reason is cut to 200 characters and at most 100 lines are kept.
	 */
	public function test_record_cuts_the_reason_and_the_lines(): void {
		$lines = [];
		for ( $i = 1; $i <= 120; $i++ ) {
			$lines = array_merge( $lines, $this->lines( $i ) );
		}

		Dicha_Skroutz_Feed_Product_Field_Log::record( str_repeat( 'α', 300 ), $lines );

		$this->assertSame( 200, mb_strlen( $this->log[0]['reason'] ) );
		$this->assertCount( 100, $this->log[0]['changes'] );
	}

	/**
	 * Kind: logic. nothing changed records nothing and returns an empty id.
	 */
	public function test_record_without_changes_returns_an_empty_id(): void {
		Functions\expect( 'update_option' )->never();

		$this->assertSame( '', Dicha_Skroutz_Feed_Product_Field_Log::record( 'x', [] ) );
	}

	/**
	 * Kind: logic. entries() of a product gives only the entries and the lines of that product, and honours the limit.
	 */
	public function test_entries_by_product_and_limit(): void {
		Dicha_Skroutz_Feed_Product_Field_Log::record( 'a', array_merge( $this->lines( 1 ), $this->lines( 2 ) ) );
		Dicha_Skroutz_Feed_Product_Field_Log::record( 'b', $this->lines( 3 ) );
		Dicha_Skroutz_Feed_Product_Field_Log::record( 'c', $this->lines( 2 ) );

		$of_two = Dicha_Skroutz_Feed_Product_Field_Log::entries( 2 );

		$this->assertSame( [ 'c', 'a' ], array_column( $of_two, 'reason' ) );
		$this->assertSame( [ 2 ], array_column( $of_two[1]['changes'], 'product_id' ) );
		$this->assertCount( 1, Dicha_Skroutz_Feed_Product_Field_Log::entries( 0, 1 ) );
		$this->assertCount( 3, Dicha_Skroutz_Feed_Product_Field_Log::entries() );
	}
}
