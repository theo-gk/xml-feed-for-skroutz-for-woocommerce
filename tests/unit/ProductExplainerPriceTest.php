<?php
/**
 * Regression test for the price comparison of Dicha_Skroutz_Feed_Product_Explainer.
 */

use Brain\Monkey\Functions;

require_once dirname( __DIR__ ) . '/support/class-fake-wc-products.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-availability.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-product-entry.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-product-checks.php';
require_once dirname( __DIR__, 2 ) . '/includes/class-dc-skroutz-feed-product-explainer.php';

class ProductExplainerPriceTest extends Dicha_Skroutz_Feed_Test_Case {

	/**
	 * Kind: regression. The checks write "10" and the feed "10.00": the same amount is not a change by a filter.
	 */
	public function test_same_amount_in_other_notation_is_not_changed_by_filter(): void {

		Functions\stubTranslationFunctions();
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'get_option' )->justReturn( 0 );
		Functions\when( 'admin_url' )->returnArg();
		Functions\when( 'wc_get_product' )->justReturn( new WC_Product_Simple( [ 'id' => 7 ] ) );

		$entry = Mockery::mock( Dicha_Skroutz_Feed_Product_Entry::class );
		$entry->shouldReceive( 'for_product' )->andReturn(
			[
				'product_id'            => 7,
				'parent_id'             => null,
				'type'                  => 'simple',
				'name'                  => 'Mug',
				'in_query'              => true,
				'in_feed'               => true,
				'entries'               => [ [ 'id' => '7', 'price_with_vat' => '10.00' ] ],
				'skipped'               => [],
				'last_generation'       => null,
				'product_entries_count' => 1,
			]
		);
		$checks = Mockery::mock( Dicha_Skroutz_Feed_Product_Checks::class );
		$checks->shouldReceive( 'product_checks' )->andReturn( [] );
		$checks->shouldReceive( 'availability' )->andReturn( [ 'source' => 'product' ] );
		$checks->shouldReceive( 'price' )->andReturn( [ 'computed' => '10' ] );

		$result = ( new Dicha_Skroutz_Feed_Product_Explainer( $entry, $checks ) )->explain( 7 );

		$this->assertFalse( $result['price']['changed_by_filter'] );
	}
}
