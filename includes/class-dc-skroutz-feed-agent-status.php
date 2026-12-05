<?php
/**
 * Status and errors of the feed for AI assistants (pattern DCP-020): the plugin's own part of
 * get-status and get-last-errors. Read only, never the monitor's email or any secret.
 *
 * @package Dicha_Skroutz_Feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the checks and details of get-status and the two areas of get-last-errors.
 */
class Dicha_Skroutz_Feed_Agent_Status {

	/**
	 * Result of as_next_scheduled_action(), read once per instance (null: not read yet).
	 *
	 * @var int|bool|null
	 */
	private $next_generation = null;

	/**
	 * Whether the lock was read, and its time.
	 *
	 * @var bool
	 */
	private $lock_read = false;

	/**
	 * Time of the lock's last heartbeat.
	 *
	 * @var int|null
	 */
	private $lock_time = null;

	/**
	 * The checks of get-status, in order: id, label, state (ok, attention, error, off), message, where.
	 *
	 * @return array<int, array<string, string>>
	 */
	public function checks(): array {
		return [
			$this->check_feed_file(),
			$this->check_feed_fresh(),
			$this->check_schedule(),
			$this->check_jobs_overdue(),
			$this->check_generation_running(),
			$this->check_monitor(),
			$this->check_log_level(),
			$this->check_optional_fields(),
		];
	}


	/**
	 * Numbers and states for get-status. Never the monitor's email.
	 *
	 * @return array<string, mixed>
	 */
	public function details(): array {
		$file     = $this->feed_file();
		$cron     = $this->cron();
		$last_run = $this->last_run();
		$next     = $this->next_generation();
		$alert    = get_option( 'dicha_skroutz_feed_last_alert_time' );
		$modified = is_file( $file ) ? filemtime( $file ) : false;
		$size     = is_file( $file ) ? filesize( $file ) : false;
		$lock     = $this->lock_time();

		return [
			'feed_url'               => Dicha_Skroutz_Feed_Paths::get_default_xml_file_url(),
			'feed_file_bytes'        => false === $size ? null : $size,
			'feed_modified'          => false === $modified ? null : $this->iso( $modified ),
			'last_run'               => null === $last_run ? null : $this->iso( $last_run ),
			'schedule'               => [
				'hours'  => is_array( $cron ) && isset( $cron['h'] ) && '' !== $cron['h'] ? (int) $cron['h'] : null,
				'minute' => is_array( $cron ) && isset( $cron['m'] ) && is_numeric( $cron['m'] ) ? (int) $cron['m'] : 50,
			],
			'next_generation'        => $next ? $this->iso( $next ) : null,
			'generation_running'     => null !== $lock && ! $this->lock_is_stale( $lock ),
			'monitor_enabled'        => wc_string_to_bool( (string) get_option( 'dicha_skroutz_feed_monitor_enabled', '' ) ),
			'max_hours_before_alert' => $this->max_hours(),
			'last_alert'             => is_numeric( $alert ) ? $this->iso( (int) $alert ) : null,
			'log_level'              => (string) get_option( 'dicha_skroutz_feed_log_level', 'minimal' ),
		];
	}


	/**
	 * Area "jobs": failed generation and monitor actions scheduled since a time, one item per hook.
	 *
	 * @param int $since Unix time.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function failed_jobs( int $since ): array {
		if ( ! class_exists( 'ActionScheduler' ) ) {
			return [];
		}

		$items = [];

		try {
			foreach ( [ Dicha_Skroutz_Feed_Monitor::GENERATION_HOOK, Dicha_Skroutz_Feed_Monitor::MONITOR_HOOK ] as $hook ) {
				$args  = [
					'hook'         => $hook,
					'group'        => Dicha_Skroutz_Feed_Monitor::GROUP,
					'status'       => ActionScheduler_Store::STATUS_FAILED,
					'date'         => as_get_datetime_object( $since ),
					'date_compare' => '>=',
				];
				$count = (int) ActionScheduler::store()->query_actions( $args, 'count' );

				if ( $count < 1 ) {
					continue;
				}

				$newest = ActionScheduler::store()->query_actions(
					$args + [
						'per_page' => 1,
						'orderby'  => 'date',
						'order'    => 'DESC',
					]
				);
				$id     = empty( $newest ) ? 0 : (int) reset( $newest );

				$items[] = $this->failed_job_item( $hook, $id, $count );
			}
		}
		catch ( Throwable $e ) {
			return [];
		}

		return $items;
	}


	/**
	 * Area "feed": the feed file missing or older than the alert hours, each at most once.
	 *
	 * The current condition of the feed, independent of $since (kept for the shared interface).
	 *
	 * @param int $since Unix time, not used.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function feed_errors( int $since ): array {
		unset( $since );

		$errors   = [];
		$last_run = $this->last_run();
		$where    = admin_url( 'admin.php?page=' . DICHA_SKROUTZ_FEED_SLUG );
		$entity   = [
			'type' => 'feed',
			'id'   => 'skroutz',
		];

		if ( null === $last_run ) {
			return $errors;
		}

		if ( ! is_file( $this->feed_file() ) ) {
			$errors[] = [
				'time'    => null,
				'code'    => 'feed_missing',
				'message' => 'The feed has been generated before (' . $this->iso( $last_run ) . ') but its file is missing.',
				'count'   => 1,
				'entity'  => $entity,
				'where'   => $where,
			];
		}

		$stale_from = $last_run + (int) floor( $this->max_hours() * HOUR_IN_SECONDS );

		if ( time() > $stale_from ) {
			$errors[] = [
				'time'    => $this->iso( $last_run ),
				'code'    => 'feed_stale',
				'message' => 'The feed was last generated ' . $this->age( $last_run ) . ' ago, more than the ' . $this->max_hours() . ' hours before an alert.',
				'count'   => 1,
				'entity'  => $entity,
				'where'   => $where,
			];
		}

		return $errors;
	}


	/**
	 * One failed-jobs item: the count, the newest failure, and whether Action Scheduler timed it out.
	 *
	 * @param string $hook  The hook.
	 * @param int    $id    Id of the newest failed action.
	 * @param int    $count Failed actions since the time.
	 *
	 * @return array<string, mixed>
	 */
	private function failed_job_item( string $hook, int $id, int $count ): array {
		$scheduled = ActionScheduler::store()->get_date( $id );
		$time      = $scheduled->getTimestamp();
		$logs      = ActionScheduler::logger()->get_logs( $id );
		$last      = empty( $logs ) ? null : end( $logs );
		$code      = 'job_failed';
		$message   = 'Job ' . $hook . ' failed' . ( $last ? ': ' . mb_substr( wp_strip_all_tags( $last->get_message() ), 0, 200 ) : '.' );

		if ( Dicha_Skroutz_Feed_Monitor::GENERATION_HOOK === $hook ) {
			$cron      = $this->cron();
			$hours     = is_array( $cron ) && isset( $cron['h'] ) && is_numeric( $cron['h'] ) && (int) $cron['h'] > 0 ? (int) $cron['h'] : 24;
			$last_run  = $this->last_run();
			$lock_time = $this->lock_time();

			if ( null !== $last_run && $last_run >= $time && $last_run <= $time + $hours * HOUR_IN_SECONDS ) {
				$code    = 'timed_out_by_scheduler';
				$message = 'Action Scheduler marked the job failed after 300 s, but the feed was generated at ' . $this->iso( $last_run ) . '.';
			}
			elseif ( null !== $lock_time && ! $this->lock_is_stale( $lock_time ) && $lock_time > $time ) {
				$code    = 'timed_out_by_scheduler';
				$message = 'Action Scheduler marked the job failed after 300 s, but the generation is still running.';
			}
		}

		return [
			'time'    => $this->iso( $time ),
			'code'    => $code,
			'message' => $message,
			'count'   => $count,
			'entity'  => [
				'type' => 'job',
				'id'   => (string) $id,
			],
			'where'   => admin_url( 'admin.php?page=wc-status&tab=action-scheduler&status=failed&s=' . rawurlencode( $hook ) ),
		];
	}


	/**
	 * Check feed_file.
	 *
	 * @return array<string, string>
	 */
	private function check_feed_file(): array {
		$exists = is_file( $this->feed_file() );

		if ( $exists ) {
			return $this->check( 'feed_file', 'Feed file', 'ok', 'The feed file exists.' );
		}

		if ( null !== $this->last_run() ) {
			return $this->check( 'feed_file', 'Feed file', 'error', 'The feed was generated before, but its file is missing.' );
		}

		return $this->check( 'feed_file', 'Feed file', 'attention', 'The feed has never been generated.' );
	}


	/**
	 * Check feed_fresh.
	 *
	 * @return array<string, string>
	 */
	private function check_feed_fresh(): array {
		$last_run = $this->last_run();

		if ( null === $last_run ) {
			return $this->check( 'feed_fresh', 'Feed freshness', 'attention', 'The feed has never been generated.' );
		}

		$age = $this->age( $last_run );

		if ( ( time() - $last_run ) <= $this->max_hours() * HOUR_IN_SECONDS ) {
			return $this->check( 'feed_fresh', 'Feed freshness', 'ok', 'The feed was generated ' . $age . ' ago.' );
		}

		$message = 'The feed was generated ' . $age . ' ago, more than the ' . $this->max_hours() . ' hours before an alert.';
		if ( get_option( 'dicha_skroutz_feed_last_alert_time' ) ) {
			$message .= ' An alert was sent.';
		}

		return $this->check( 'feed_fresh', 'Feed freshness', 'attention', $message );
	}


	/**
	 * Check schedule.
	 *
	 * @return array<string, string>
	 */
	private function check_schedule(): array {
		$label = 'Generation schedule';
		$cron  = $this->cron();

		if ( is_string( $cron ) ) {
			return $this->check( 'schedule', $label, 'attention', 'Old format: a person saves the plugin\'s page once before an assistant changes the schedule.' );
		}

		if ( ! is_array( $cron ) || ! isset( $cron['h'] ) || '' === $cron['h'] ) {
			return $this->check( 'schedule', $label, 'off', 'No WP Cron: a server cron job or WP-CLI must generate the feed.' );
		}

		if ( ! $this->generation_scheduled() ) {
			return $this->check( 'schedule', $label, 'error', 'A schedule is saved but no generation is pending or running.', $this->scheduler_url( Dicha_Skroutz_Feed_Monitor::GENERATION_HOOK, false ) );
		}

		$minute = isset( $cron['m'] ) && is_numeric( $cron['m'] ) ? (int) $cron['m'] : 50;

		return $this->check( 'schedule', $label, 'ok', 'Every ' . (int) $cron['h'] . ' hours at minute ' . $minute . '.' );
	}


	/**
	 * Check jobs_overdue.
	 *
	 * @return array<string, string>
	 */
	private function check_jobs_overdue(): array {
		$label = 'Scheduled jobs';

		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			return $this->check( 'jobs_overdue', $label, 'attention', 'Action Scheduler is not loaded.' );
		}

		foreach ( [ Dicha_Skroutz_Feed_Monitor::GENERATION_HOOK, Dicha_Skroutz_Feed_Monitor::MONITOR_HOOK ] as $hook ) {
			$late = as_get_scheduled_actions(
				[
					'hook'         => $hook,
					'group'        => Dicha_Skroutz_Feed_Monitor::GROUP,
					'status'       => 'pending',
					'date'         => gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS ),
					'date_compare' => '<=',
					'per_page'     => 1,
				],
				'ids'
			);

			if ( ! empty( $late ) ) {
				return $this->check( 'jobs_overdue', $label, 'attention', 'A job of the plugin is more than an hour late: WP-Cron or the Action Scheduler queue may not be running.', $this->scheduler_url( $hook ) );
			}
		}

		return $this->check( 'jobs_overdue', $label, 'ok', 'No job of the plugin is more than an hour late.' );
	}


	/**
	 * Check generation_running.
	 *
	 * @return array<string, string>
	 */
	private function check_generation_running(): array {
		$label = 'Generation lock';
		$lock  = $this->lock_time();

		if ( null === $lock ) {
			return $this->check( 'generation_running', $label, 'ok', 'Not running.' );
		}

		if ( $this->lock_is_stale( $lock ) ) {
			return $this->check( 'generation_running', $label, 'attention', 'Stale lock, the next run takes it over.' );
		}

		return $this->check( 'generation_running', $label, 'ok', 'Running, last heartbeat at ' . $this->iso( $lock ) . '.' );
	}


	/**
	 * Check monitor.
	 *
	 * @return array<string, string>
	 */
	private function check_monitor(): array {
		$label = 'Feed monitor';

		if ( ! wc_string_to_bool( (string) get_option( 'dicha_skroutz_feed_monitor_enabled', '' ) ) ) {
			return $this->check( 'monitor', $label, 'off', 'The monitor is off.' );
		}

		if ( ! is_email( get_option( 'dicha_skroutz_feed_monitor_email' ) ) ) {
			return $this->check( 'monitor', $label, 'attention', 'The monitor is on but has no valid email address to alert.' );
		}

		return $this->check( 'monitor', $label, 'ok', 'The monitor is on and has an email address.' );
	}


	/**
	 * Check log_level.
	 *
	 * @return array<string, string>
	 */
	private function check_log_level(): array {
		if ( 'disabled' === get_option( 'dicha_skroutz_feed_log_level', 'minimal' ) ) {
			return $this->check( 'log_level', 'Log level', 'attention', 'Problems are not logged.' );
		}

		return $this->check( 'log_level', 'Log level', 'ok', 'Problems are logged to WooCommerce → Status → Logs.' );
	}


	/**
	 * Check optional_fields.
	 *
	 * @return array<string, string>
	 */
	private function check_optional_fields(): array {
		$label   = 'Optional Skroutz fields';
		$used    = [];
		$problem = [];

		foreach ( Dicha_Skroutz_Feed_Optional_Fields::stored_configs() as $field => $config ) {
			$name = Dicha_Skroutz_Feed_Optional_Fields::label( $field );
			if ( '' === $config['source'] ) {
				continue;
			}

			if ( 'attribute' === $config['source'] ) {
				$detail = 'the attribute ' . $config['attribute'];
				$wrong  = '' === $config['attribute'] || ! taxonomy_exists( 'pa_' . $config['attribute'] );
				$issue  = 'the attribute ' . $config['attribute'] . ' does not exist.';
				if ( '' === $config['attribute'] ) {
					$issue = 'no attribute is chosen.';
				}
			} elseif ( 'meta' === $config['source'] ) {
				$detail = 'the custom field ' . $config['meta_key'];
				$wrong  = '' === $config['meta_key'];
				$issue  = 'no custom field is named.';
			} else {
				$detail = 'a fixed text';
				$wrong  = '' === $config['text'];
				$issue  = 'the fixed text is empty.';
			}

			$used[] = $name . ' (' . $detail . ')';
			if ( $wrong ) {
				$problem[] = $name . ': ' . $issue;
			}
		}

		if ( [] === $used ) {
			return $this->check( 'optional_fields', $label, 'off', 'No optional field is used.' );
		}
		if ( [] !== $problem ) {
			return $this->check( 'optional_fields', $label, 'attention', implode( ' ', $problem ) );
		}

		return $this->check( 'optional_fields', $label, 'ok', 'In use: ' . implode( ', ', $used ) . '.' );
	}


	/**
	 * One check row, with the plugin's page as where unless another is given.
	 *
	 * @param string $id      Id.
	 * @param string $label   Label.
	 * @param string $state   State.
	 * @param string $message Message.
	 * @param string $where   Admin URL, empty for the plugin's page.
	 *
	 * @return array<string, string>
	 */
	private function check( string $id, string $label, string $state, string $message, string $where = '' ): array {
		return [
			'id'      => $id,
			'label'   => $label,
			'state'   => $state,
			'message' => $message,
			'where'   => '' !== $where ? $where : admin_url( 'admin.php?page=' . DICHA_SKROUTZ_FEED_SLUG ),
		];
	}


	/**
	 * The Scheduled Actions screen filtered by hook, optionally showing only the pending actions.
	 *
	 * @param string $hook    The hook.
	 * @param bool   $pending Whether to filter by status pending.
	 *
	 * @return string
	 */
	private function scheduler_url( string $hook, bool $pending = true ): string {
		return admin_url( 'admin.php?page=wc-status&tab=action-scheduler' . ( $pending ? '&status=pending' : '' ) . '&s=' . rawurlencode( $hook ) );
	}


	/**
	 * Whether a generation action is pending or in progress.
	 *
	 * @return bool
	 */
	private function generation_scheduled(): bool {
		return (bool) $this->next_generation_raw();
	}


	/**
	 * Unix time of the next generation, or 0 when none is pending or one is running.
	 *
	 * @return int
	 */
	private function next_generation(): int {
		$next = $this->next_generation_raw();

		return is_int( $next ) ? $next : 0;
	}


	/**
	 * The result of as_next_scheduled_action() for the generation hook: a time, true (running) or false.
	 *
	 * @return int|bool
	 */
	private function next_generation_raw() {
		if ( null !== $this->next_generation ) {
			return $this->next_generation;
		}

		$this->next_generation = function_exists( 'as_next_scheduled_action' )
			? as_next_scheduled_action( Dicha_Skroutz_Feed_Monitor::GENERATION_HOOK, [], Dicha_Skroutz_Feed_Monitor::GROUP )
			: false;

		return $this->next_generation;
	}


	/**
	 * The cron option: an array with h and m, or an old string.
	 *
	 * @return mixed
	 */
	private function cron() {
		return get_option( 'dicha_skroutz_feed_cron', [] );
	}


	/**
	 * Time of the lock's last heartbeat, null when no generation holds it.
	 *
	 * @return int|null
	 */
	private function lock_time(): ?int {
		global $wpdb;

		if ( $this->lock_read ) {
			return $this->lock_time;
		}

		$value = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
				Dicha_Skroutz_Feed_Generation_Lock::OPTION_PREFIX . 'skroutz'
			)
		);

		$this->lock_read = true;
		$this->lock_time = is_string( $value ) && '' !== $value ? (int) $value : null;

		return $this->lock_time;
	}


	/**
	 * Whether a lock time is older than the time after which a run is taken over.
	 *
	 * @param int $lock_time Unix time of the lock.
	 *
	 * @return bool
	 */
	private function lock_is_stale( int $lock_time ): bool {
		return ( time() - $lock_time ) >= Dicha_Skroutz_Feed_Generation_Lock::STALE_AFTER;
	}


	/**
	 * Unix time of the last successful generation, null when never.
	 *
	 * @return int|null
	 */
	private function last_run(): ?int {
		$last_run = get_option( 'dicha_skroutz_feed_last_run' );

		return is_numeric( $last_run ) ? (int) $last_run : null;
	}


	/**
	 * Path of the feed file.
	 *
	 * @return string
	 */
	private function feed_file(): string {
		return Dicha_Skroutz_Feed_Paths::get_default_feed_filepath() . Dicha_Skroutz_Feed_Paths::get_feed_filename() . '.xml';
	}


	/**
	 * Hours without a generation before the monitor alerts (the plugin's filter).
	 *
	 * @return float
	 */
	private function max_hours(): float {
		return (float) apply_filters( 'dicha_skroutz_feed_max_hours_before_alert', 4 );
	}


	/**
	 * Age of a time in English (the messages are not translated).
	 *
	 * @param int $time Unix time.
	 *
	 * @return string
	 */
	private function age( int $time ): string {
		$minutes = (int) floor( max( 0, time() - $time ) / MINUTE_IN_SECONDS );

		return $minutes < 120 ? $minutes . ' minutes' : (int) floor( $minutes / 60 ) . ' hours';
	}


	/**
	 * ISO 8601 UTC.
	 *
	 * @param int $time Unix time.
	 *
	 * @return string
	 */
	private function iso( int $time ): string {
		return gmdate( 'Y-m-d\TH:i:s\Z', $time );
	}
}
