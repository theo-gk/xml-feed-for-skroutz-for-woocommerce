<?php

/**
 * A lock so that only one generation of a feed type runs at a time, from any trigger.
 *
 * Atomic like WP_Upgrader::create_lock(): INSERT IGNORE on the options table, a compare-and-swap
 * to take over a stale lock, and a release that only deletes the lock of this run.
 */
class Dicha_Skroutz_Feed_Generation_Lock {

	/**
	 * Prefix of the option that holds the lock, the sanitized feed type follows.
	 */
	public const OPTION_PREFIX = 'dicha_skroutz_feed_generation_lock_';

	/**
	 * Seconds after which a lock counts as stale (a crashed run).
	 */
	public const STALE_AFTER = 1800;

	/**
	 * The name of the lock option of this feed type.
	 *
	 * @var string
	 */
	private string $option_name;

	/**
	 * The token of the lock this run holds, empty if none.
	 *
	 * @var string
	 */
	private string $token = '';


	/**
	 * Constructor.
	 *
	 * @param string $feed_type The feed type, each one has its own lock.
	 */
	public function __construct( string $feed_type ) {

		$this->option_name = self::OPTION_PREFIX . sanitize_key( $feed_type );
	}


	/**
	 * Returns the name of the lock option.
	 *
	 * @return string
	 */
	public function get_option_name(): string {

		return $this->option_name;
	}


	/**
	 * Tries to take the lock.
	 *
	 * @return bool True if the lock was taken, false if another run holds it.
	 */
	public function acquire(): bool {

		global $wpdb;

		$token = time() . ':' . wp_generate_password( 12, false );

		$inserted = $wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
				$this->option_name,
				$token
			)
		);

		if ( 1 === $inserted ) {
			return $this->took( $token );
		}

		$current = $wpdb->get_var(
			$wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $this->option_name )
		);

		if ( ! is_string( $current ) || ( time() - (int) $current ) < self::STALE_AFTER ) {
			return false;
		}

		// Stale lock of a crashed run: take it over only if nobody else did meanwhile.
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
				$token,
				$this->option_name,
				$current
			)
		);

		return 1 === $updated && $this->took( $token );
	}


	/**
	 * Releases the lock, only if this run holds it.
	 *
	 * @return void
	 */
	public function release(): void {

		global $wpdb;

		if ( '' === $this->token ) return;

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s",
				$this->option_name,
				$this->token
			)
		);

		$this->token = '';
		$this->flush_cache();
	}


	/**
	 * Remembers the token of the lock this run took.
	 *
	 * @param string $token The token.
	 *
	 * @return bool Always true.
	 */
	private function took( string $token ): bool {

		$this->token = $token;
		$this->flush_cache();

		return true;
	}


	/**
	 * Clears the object cache entries of the lock option, as it is written with direct queries.
	 *
	 * @return void
	 */
	private function flush_cache(): void {

		wp_cache_delete( $this->option_name, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		wp_cache_delete( 'alloptions', 'options' );
	}
}
