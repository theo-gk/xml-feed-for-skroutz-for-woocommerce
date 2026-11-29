<?php

/**
 * A lock so that only one feed generation runs at a time, from any trigger.
 */
class Dicha_Skroutz_Feed_Generation_Lock {

	/**
	 * The option that holds the lock (the timestamp it was taken at).
	 */
	public const OPTION_NAME = 'dicha_skroutz_feed_generation_lock';

	/**
	 * Seconds after which a lock counts as stale (a crashed run).
	 */
	public const STALE_AFTER = 1800;


	/**
	 * Tries to take the lock.
	 *
	 * add_option() fails if the option exists, which makes taking the lock atomic.
	 *
	 * @return bool True if the lock was taken, false if another run holds it.
	 */
	public function acquire(): bool {

		if ( add_option( self::OPTION_NAME, time(), '', false ) ) {
			return true;
		}

		$taken_at = (int) get_option( self::OPTION_NAME, 0 );

		if ( $taken_at > 0 && ( time() - $taken_at ) < self::STALE_AFTER ) {
			return false;
		}

		// Stale lock of a crashed run: replace it.
		delete_option( self::OPTION_NAME );

		return (bool) add_option( self::OPTION_NAME, time(), '', false );
	}


	/**
	 * Releases the lock.
	 *
	 * @return void
	 */
	public function release(): void {

		delete_option( self::OPTION_NAME );
	}
}
