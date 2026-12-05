<?php
/**
 * The product field log: what an AI assistant changed in the Outlet and Expiration Date fields of products.
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the last applied changes of update-product-fields, newest first: who, when, why and each meta line (before and
 * after). One option, autoload off, passed on every write (WordPress 6.6+ would otherwise autoload a new option).
 * It records, it never undoes anything.
 */
class Dicha_Skroutz_Feed_Product_Field_Log {

	const OPTION      = 'dicha_skroutz_feed_product_field_log';
	const MAX_ENTRIES = 50;
	const MAX_REASON  = 200;
	const MAX_CHANGES = 100;

	/**
	 * Adds an entry for the lines of one apply.
	 *
	 * @param string                                                                            $reason  Why, in the person's words (cut to 200 characters).
	 * @param array<int, array{product_id: int, field: string, before: string, after: string}> $changes The lines changed (at most 100 are kept).
	 *
	 * @return string The id of the entry, `''` when there is nothing to record.
	 */
	public static function record( string $reason, array $changes ): string {

		if ( empty( $changes ) ) {
			return '';
		}

		$user  = wp_get_current_user();
		$id    = time() . '-' . bin2hex( random_bytes( 3 ) );
		$entry = [
			'id'         => $id,
			'time'       => time(),
			'user_id'    => (int) $user->ID,
			'user_login' => (string) $user->user_login,
			'via'        => 'ability',
			'reason'     => mb_substr( sanitize_text_field( $reason ), 0, self::MAX_REASON ),
			'changes'    => array_slice( array_values( $changes ), 0, self::MAX_CHANGES ),
		];

		$log = get_option( self::OPTION, [] );
		$log = is_array( $log ) ? $log : [];
		array_unshift( $log, $entry );

		update_option( self::OPTION, array_slice( $log, 0, self::MAX_ENTRIES ), false );

		return $id;
	}

	/**
	 * The entries, newest first. With a product id only the entries that changed it, and only its lines.
	 *
	 * @param int $product_id The product or variation, `0` for all.
	 * @param int $limit      Entries to return, 1 to 50.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function entries( int $product_id = 0, int $limit = 20 ): array {

		$log   = get_option( self::OPTION, [] );
		$log   = is_array( $log ) ? $log : [];
		$limit = max( 1, min( self::MAX_ENTRIES, $limit ) );
		$out   = [];

		foreach ( $log as $entry ) {
			if ( ! is_array( $entry ) || ! isset( $entry['id'], $entry['changes'] ) || ! is_array( $entry['changes'] ) ) {
				continue;
			}

			if ( $product_id > 0 ) {
				$lines = [];
				foreach ( $entry['changes'] as $line ) {
					if ( is_array( $line ) && (int) ( $line['product_id'] ?? 0 ) === $product_id ) {
						$lines[] = $line;
					}
				}
				if ( empty( $lines ) ) {
					continue;
				}
				$entry['changes'] = $lines;
			}

			$out[] = $entry;

			if ( count( $out ) >= $limit ) {
				break;
			}
		}

		return $out;
	}
}
