# Spec 005: AI assistant access and abilities (DCP-020)

Status: draft · Size: M · Depends on: 004 merged, and the lock heartbeat (commit `b2be05a`, `STALE_AFTER` 600 s) merged · Branch: feature/005-ai-access-abilities

Part 5 of 5 (series order in spec 001 → Series). Risk high (DCP-020): it decides what an AI
assistant may read and change on a client's site.

## Goal
A person can let an AI assistant (our support agent, the client's own) work with the plugin over
MCP, from Digital Challenge → AI assistant: Off (default), Read only, or Read and change for 24
hours or permanently. At Read only the assistant can answer "is the feed up to date, where is it,
is it scheduled, what failed, who changed what"; at Read and change it can, after the person's
explicit yes, change the log level or the monitor and start a feed generation. Credentials do not
exist here; prices, product selection, the schedule and the access level stay human-only.

## Out of scope
- A "why is product X not in the feed" ability (open question 5: its own spec).
- Entries of the WooCommerce logs in `get-last-errors` (the creator writes per-run sources
  `xml-feed-for-skroutz-for-woocommerce-<HHMM>` to file logs; follow-up).
- Anything about AI on the plugin's own settings page (DCP-020: only the shared page).

## External API facts
- `wp_register_ability( string $name, array $args ): ?WP_Ability`, since WordPress 6.9.0, only on
  `wp_abilities_api_init`; args `label`, `description`, `category`, `execute_callback`,
  `permission_callback` (required), `input_schema`, `output_schema`, `meta` (`annotations`
  `readonly` / `destructive` / `idempotent`, `show_in_rest`). Source:
  https://developer.wordpress.org/reference/functions/wp_register_ability/ (checked 2026-11-30).
- `wp_abilities_api_init` fires once, when the abilities registry is first used (lazy), not on
  every request. Source: `wp-includes/abilities-api/class-wp-abilities-registry.php` lines 315-333
  of the local core (WordPress 7.2-RC3), read 2026-11-30.
- REST: `wp-abilities/v1/abilities` (list) and `wp-abilities/v1/abilities/<name>/run`. Source:
  `wp-includes/rest-api/endpoints/class-wp-rest-abilities-v1-*-controller.php` of the local core,
  read 2026-11-30.
- `as_enqueue_async_action( $hook, $args, $group, $unique, $priority )`: with `$unique` the action
  is scheduled only if no pending or in-progress action has the same hook, args and group, else
  it returns `0`. `as_get_scheduled_actions( $args, $return_format )` with `hook`, `group`,
  `status`, `date`, `date_compare`, `per_page`. Source: https://actionscheduler.org/api/ (checked
  2026-11-30). Because the recurring `dicha_skroutz_feed_generation` action is always pending when
  a schedule is set, an on-demand run needs its own hook (requirement 8).
- Action Scheduler (bundled with WooCommerce 11.3.1 on the local site): a queue batch runs for at
  most 30 s (`get_time_limit()`, filter `action_scheduler_queue_runner_time_limit`), and the queue
  cleaner marks an action that is in progress for 300 s as failed (`mark_failures()`, filter
  `action_scheduler_failure_period`) with the log message "action was in-progress for at least %s
  seconds without completing and has been marked as failed". Source:
  `wp-content/plugins/woocommerce/packages/action-scheduler/classes/abstracts/ActionScheduler_Abstract_QueueRunner.php`
  lines 315-326, `classes/ActionScheduler_QueueCleaner.php` lines 354-375 and
  `classes/abstracts/ActionScheduler_Logger.php` line 171 of the local copy, read 2026-11-30.
  The message is translated (`woocommerce` domain), so requirement 7 does not match on it.
- `wc_set_time_limit( $limit = 0 )` calls `set_time_limit()` when it is not disabled. Source:
  `woocommerce/includes/wc-core-functions.php` line 1742 of the local copy, read 2026-11-30.
- wordpress.org acceptance of a second text domain (`dc-ai-assistant`) with its own `.mo` inside
  the plugin: UNVERIFIED (open question 4).

## Requirements
1. Copied byte for byte from DCP-020 (`cmp` clean): `includes/dc-common-abilities.json`,
   `includes/shared/class-dc-ai-assistant.php`, `includes/shared/index.php`,
   `includes/shared/languages/` (`index.php`, `dc-ai-assistant-el.l10n.php`, `.mo`, `.po`, `.pot`).
2. From the templates, placeholders filled (`Dicha_Skroutz_Feed`, `dicha_skroutz_feed`,
   `DICHA_SKROUTZ_FEED`, `xml-feed-for-skroutz-for-woocommerce`, plugin name `Skroutz/BestPrice XML`),
   file names per AGENTS.md: `includes/class-dc-skroutz-feed-agent-access.php` (no other change)
   and `includes/class-dc-skroutz-feed-abilities.php` (changes only in `checks()`, `details()`,
   `error_sources()`, `custom_definitions()`, each a call into the classes of requirements 5 to 8).
3. `Dicha_Skroutz_Feed::define_agent_access_hooks()` is the one of DCP-020, called from the
   constructor; the shared page and both classes are `require_once`d in `load_dependencies()`.
4. Registry (spec 004) gains the template's `agent_access` and `agent_access_until` entries
   (`agent` false), and `agent` becomes true for `log_level` and `monitor_enabled` only (open
   question 1). `register_plugin_settings()` does not register the access options.
5. `includes/class-dc-skroutz-feed-agent-status.php` → `Dicha_Skroutz_Feed_Agent_Status::checks()`
   returns, in this order, each with `id`, `label`, `state` (`ok`, `attention`, `error`, `off`),
   `message` (English, no personal data) and `where` (wp-admin URL):
   - `feed_file`: the feed file (`Paths::get_default_feed_filepath() . Paths::get_feed_filename() . '.xml'`)
     exists → `ok`; `dicha_skroutz_feed_last_run` set but no file → `error`; never generated → `attention`.
   - `feed_fresh`: age of `dicha_skroutz_feed_last_run` not over the hours of the filter
     `dicha_skroutz_feed_max_hours_before_alert` (default 4) → `ok`, over → `attention` (the
     message gives the age and, when `dicha_skroutz_feed_last_alert_time` is set, that an alert
     was sent); never generated → `attention`.
   - `schedule`: `dicha_skroutz_feed_cron['h']` set and a pending `dicha_skroutz_feed_generation`
     in group `dicha_feeds_generation` (pending or in progress) → `ok` ("every N hours at minute M");
     set but none → `error`; not set → `off` ("No WP Cron: a server cron job or WP-CLI must generate the feed").
   - `jobs_overdue`: a pending action of `dicha_skroutz_feed_generation`, `dicha_skroutz_feed_monitor`
     or `dicha_skroutz_feed_generation_on_demand` in that group more than an hour late → `attention`, else `ok`.
   - `generation_running`: the lock option of feed type `skroutz` (`Dicha_Skroutz_Feed_Generation_Lock`,
     with the heartbeat of commit `b2be05a`: the owner refreshes the lock time every ~20 products,
     `STALE_AFTER` 600 s) refreshed less than `STALE_AFTER` ago → `ok` "running, last heartbeat at";
     older → `attention` "stale lock, the next run takes it over"; none → `ok` "not running".
   - `monitor`: `dicha_skroutz_feed_monitor_enabled` `yes` with a valid email → `ok`; `yes`
     without one → `attention`; else `off`.
   - `log_level`: `disabled` → `attention` ("problems are not logged"), else `ok`.
6. `Dicha_Skroutz_Feed_Agent_Status::details()` returns `feed_url`, `feed_file_bytes` (int or
   null), `feed_modified` and `last_run` (ISO 8601 UTC or null), `schedule` (`hours` int or null,
   `minute` int), `next_generation` (ISO 8601 or null), `generation_running` (bool),
   `monitor_enabled` (bool), `max_hours_before_alert` (number), `last_alert` (ISO 8601 or null),
   `log_level`. Never the monitor email.
7. `error_sources()` returns two areas, both from `Dicha_Skroutz_Feed_Agent_Status`:
   - `jobs` → `failed_jobs( int $since )`: failed actions of the three hooks of requirement 5 in
     group `dicha_feeds_generation` (not the template's `{{SLUG}}` group, which this plugin does not
     use; other feed plugins' actions in the shared group are never read). Per hook: the count
     with `ActionScheduler::store()->query_actions( $args, 'count' )` (one query, no cap), and the
     newest 20 failed actions (`per_page` 20) for the time and last message; one item per hook in
     the contract's shape (count, last message cut to 200 characters, `where` the Scheduled
     Actions screen filtered by hook). `code`:
     - `timed_out_by_scheduler` for a failed generation action (`dicha_skroutz_feed_generation` or
       `_on_demand`) whose failure time is older than `dicha_skroutz_feed_last_run`, or while the
       lock is held (not stale). Action Scheduler marks an action that is in progress for 300 s as
       failed while its PHP process may still be running and finish the feed; the message says so
       ("Action Scheduler marked the job failed after 300 s, but the feed was generated at ..." or
       "... the generation is still running").
     - `job_failed` for every other failure.
     `docs/support-agent.md` explains the difference (docs-writer, same PR).
   - `feed` → `feed_errors( int $since )`: `feed_missing` (last run set, no file) and `feed_stale`
     (older than the alert hours), each at most once, `entity` `{ type: feed, id: skroutz }`.
8. Custom write ability `xml-feed-for-skroutz-for-woocommerce/generate-feed`, defined by
   `Dicha_Skroutz_Feed_Generate_Ability::definition()` and listed by `custom_definitions()`:
   - Level `read_changes`, permission `current_user_can( 'manage_options' )` (the capability of
     the "Update XML feed" button), `readonly` false, `destructive` false.
   - Input `{ reason: string 1..200 (required), preview_token?: string }`, no other property.
   - Without `preview_token`: preview `{ feed_url, last_run, generation_running, schedule, effect }`
     with `effect` "Regenerates the XML feed in the background with the current settings; Skroutz
     and BestPrice read the new file on their next visit." Nothing is scheduled.
   - With a valid token: `as_enqueue_async_action( 'dicha_skroutz_feed_generation_on_demand', [], 'dicha_feeds_generation', true )`;
     result `{ action_id: int, feed_url }`; one line to the WooCommerce logs (source
     `xml-feed-for-skroutz-for-woocommerce`, level `info`, whatever the log level setting, as the
     access class does for its warnings) with the user login and the reason.
   - Refused, with nothing scheduled, in this order: `dicha_skroutz_feed_generation_server_cron`
     (409) when the shop generates the feed with a server cron job (`dicha_skroutz_feed_cron` not an
     array, or its `h` is `''` or missing: "No WP Cron"), with a message that the feed is built by
     the server cron job or WP-CLI (`wp dicha-skroutz-xml generate`) and that a person can use
     "Update XML feed" on the plugin's page; such shops chose server cron because the whole
     catalogue does not fit in one background job (open question 6).
     `dicha_skroutz_feed_generation_running` (409) when the lock is held and not stale; `dicha_skroutz_feed_generation_pending` (409) when an on-demand action
     is already pending; `dicha_skroutz_feed_generation_not_queued` (500) when Action Scheduler returns 0.
   - The preview token is bound (template `state`) to `last_run` and the lock state, so a token
     from before another generation is refused.
   - The template's apply message ("Applied and kept in the change log.") is fixed text; for this
     ability nothing is in the change log (no setting changes), the trace is the log line above
     and the Action Scheduler action. The wording is a catalogue matter, not changed here.
9. New Action Scheduler hook `dicha_skroutz_feed_generation_on_demand` (group
   `dicha_feeds_generation`, no args) → `Dicha_Skroutz_Feed_Generate_Ability::run_on_demand()`, a
   thin wrapper that calls `wc_set_time_limit( 0 )` (Action Scheduler allows 30 s per batch) and
   then `( new Dicha_Skroutz_Feed_Creator() )->create_feed()`; registered in
   `define_feed_generation_hooks()`. The feed and its lock are the same as for the scheduled run.
10. `Dicha_Skroutz_Feed_Activator::activate()` creates `dicha_skroutz_feed_agent_access` with
    `off`, autoload off (`add_option( ..., 'off', '', false )`). Sites that update have no such
    option, which `level()` reads as `off`.
11. `uninstall.php`, outside any condition: `delete_option()` of `dicha_skroutz_feed_agent_access`
    and `dicha_skroutz_feed_agent_access_until` (named, although the `LIKE` already covers them),
    `as_unschedule_all_actions( 'dicha_skroutz_feed_generation_on_demand', [], 'dicha_feeds_generation' )`,
    and the transients of the abilities (`_transient_dicha_skroutz_feed_ab_%` and
    `_transient_timeout_dicha_skroutz_feed_ab_%`, prepared `LIKE` with `esc_like()`).
12. i18n: the strings of the access field go to `languages/xml-feed-for-skroutz-for-woocommerce.pot`
    (`make-pot` with `--exclude=includes/shared`); the repo has no `-el.po` (translations come from
    translate.wordpress.org), so `agent-access-strings-el.po` is not merged here (open question 3).
13. `.distignore` ships `includes/shared/` (check the `git archive` file list); `.phpcs.xml.dist`
    already excludes it and lists `dc_ai_assistant`, `dc_register_ai_assistant` and the
    `dc-ai-assistant` text domain (nothing to change; verify).
14. `README.txt` changelog: "Feature: AI assistants can read the feed status, errors, settings and
    their change log, and with your permission change the log level or the monitor and start a
    feed generation. Off until you allow it in Digital Challenge → AI assistant."
    `AGENTS.md` → "This repo": the AI abilities line no longer says "not there yet".

## Interfaces
- Copied: `DC_AI_Assistant` 1.0.0 (`includes/shared/`), `includes/dc-common-abilities.json`.
- `includes/class-dc-skroutz-feed-agent-access.php` → `Dicha_Skroutz_Feed_Agent_Access` (template;
  `OPTION_GROUP = 'dicha_skroutz_feed_agent_access_group'`, `OPTION_LEVEL = 'dicha_skroutz_feed_agent_access'`,
  `OPTION_UNTIL = 'dicha_skroutz_feed_agent_access_until'`, filter `dicha_skroutz_feed/agent_access/level`).
- `includes/class-dc-skroutz-feed-abilities.php` → `Dicha_Skroutz_Feed_Abilities` (template;
  `CATEGORY = 'xml-feed-for-skroutz-for-woocommerce'`).
- `includes/class-dc-skroutz-feed-agent-status.php` → `Dicha_Skroutz_Feed_Agent_Status`:
  `checks(): array`, `details(): array`, `failed_jobs( int $since ): array`, `feed_errors( int $since ): array`.
- `includes/class-dc-skroutz-feed-generate-ability.php` → `Dicha_Skroutz_Feed_Generate_Ability`:
  `const HOOK = 'dicha_skroutz_feed_generation_on_demand'`, `definition(): array` (the
  `custom_definitions()` shape of the template), `execute( array $input, bool $apply )` (returns
  `[ 'preview' => array ]`, `[ 'result' => array ]` or `WP_Error`), `state( array $input ): array`,
  `can_generate(): bool`, `run_on_demand(): void` (the callback of the on-demand hook).
- `includes/class-dc-skroutz-feed.php` → private `define_agent_access_hooks(): void`.
- Abilities (names `xml-feed-for-skroutz-for-woocommerce/<name>`): `get-status`, `get-last-errors`,
  `list-settings`, `list-setting-changes` (read), `update-setting`, `generate-feed` (read_changes).
- Options `dicha_skroutz_feed_agent_access`, `dicha_skroutz_feed_agent_access_until`; Action
  Scheduler hook `dicha_skroutz_feed_generation_on_demand`; error codes
  `dicha_skroutz_feed_generation_running`, `_pending`, `_not_queued` plus the contract's `dc_*`.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | none (catalogue files and templates, tested in dc-plugin-dev-kit; `cmp` and the template diff check them; no older access setting to migrate) | |
| 2 | none (`checks()`, `details()` and the error areas are status output, never tested: DCP-020 Verify) | |
| 3 | security: `generate-feed` refused without `manage_options` and at level `read` (`dc_agent_access_denied`), nothing enqueued; logic: the preview enqueues nothing; apply enqueues exactly one `dicha_skroutz_feed_generation_on_demand` in `dicha_feeds_generation` with unique true and returns its id; refused with `_server_cron` when `dicha_skroutz_feed_cron['h']` is `''`, missing or the option is not an array (checked before the other refusals, also in the preview), `_running` when the lock is held and not stale, `_pending` when one is pending, `_not_queued` on 0 | `GenerateFeedAbilityTest` |

test-engineer: no (the one custom ability starts an existing job; no money, stock, orders or
external API sync; the implementer writes `GenerateFeedAbilityTest` after the code).

## Acceptance criteria
- [ ] DCP-020 Detect "Present" loop prints nothing; `cmp` of the access class against its
      filled template is clean; the abilities class differs from its filled template only inside
      the four methods.
- [ ] `GenerateFeedAbilityTest` green; `composer check` green; `msgfmt --check` on
      `includes/shared/languages/dc-ai-assistant-el.po`.
- [ ] At level Off nothing of the plugin is registered: `wp --user=<admin> eval 'var_dump( wp_get_ability( "xml-feed-for-skroutz-for-woocommerce/get-status" ) );'` prints `NULL`.
- [ ] At Read only: `get-status`, `get-last-errors`, `list-settings`, `list-setting-changes`
      registered, `update-setting` and `generate-feed` not; `list-settings` shows 23 settings,
      `can_change` false everywhere.
- [ ] At Read and change: `update-setting` on `log_level` returns a preview and a token; with the
      token the option changes and `list-setting-changes` shows the entry with `via` `ability` and
      the reason; on `global_markup` it returns `dc_not_changeable`.
- [ ] With "No WP Cron" saved, `generate-feed` (preview and apply) returns
      `dicha_skroutz_feed_generation_server_cron` and schedules nothing.
- [ ] Measured at scale on the local site (seeded with any product generator, e.g. WooCommerce
      Smooth Generator; deleted afterwards): 10,000 products of which variable products with
      50,000 variations in total, log level "Basic logging". (1) `wp dicha-skroutz-xml generate`:
      record the "Full script execution duration" and "Peak memory usage" lines the creator writes
      to WooCommerce → Status → Logs. (2) With `memory_limit=256M` and `max_execution_time=30` for
      the site, a WP-Cron schedule saved, `generate-feed` apply and let the queue run it: record
      whether it completed, its duration and peak memory from the same log lines, and the
      Action Scheduler status of the action (complete, or failed after 300 s while the feed was
      still written). The numbers go to the PR body and to the human's decision of open question 6.
- [ ] `generate-feed` preview schedules nothing; apply creates one pending
      `dicha_skroutz_feed_generation_on_demand`; after it runs, `get-status` → `details.last_run` is newer.
- [ ] With the level at Read, `wp option update dicha_skroutz_feed_agent_access read_changes`
      leaves it at `read` and writes a warning to WooCommerce → Status → Logs.
- [ ] Compatibility for sites that update (DCP-020): new installs and updated sites start at Off;
      no existing access setting or ability is replaced (none existed); deleting the plugin removes
      both access options always; no setting changes value.
- [ ] Plugin Check run on the local site (`wp plugin check xml-feed-for-skroutz-for-woocommerce`):
      its findings on `includes/shared/` and the `dc-ai-assistant` text domain are reported to the
      human before release (open question 4).

## Tasks
1. Access level, shared page and the abilities template (requirements 1 to 4, 10 to 14). Files:
   `includes/shared/**`, `includes/dc-common-abilities.json`, `includes/class-dc-skroutz-feed-agent-access.php`,
   `includes/class-dc-skroutz-feed-abilities.php` (template defaults in the four methods for now),
   `includes/class-dc-skroutz-feed.php`, `admin/class-dc-skroutz-feed-settings-registry.php`,
   `includes/class-dc-skroutz-feed-activator.php`, `uninstall.php`, `languages/*.pot`, `.distignore`
   (if needed), `README.txt`, `AGENTS.md`. No tests.
2. Status and errors (requirements 5 to 7). Files: `includes/class-dc-skroutz-feed-agent-status.php`,
   `includes/class-dc-skroutz-feed-abilities.php` (`checks()`, `details()`, `error_sources()`),
   `includes/class-dc-skroutz-feed.php`. No tests.
3. `generate-feed` (requirements 8, 9, 11 for the hook). Files:
   `includes/class-dc-skroutz-feed-generate-ability.php`, `includes/class-dc-skroutz-feed-abilities.php`
   (`custom_definitions()`), `includes/class-dc-skroutz-feed.php`, `uninstall.php`,
   `tests/unit/GenerateFeedAbilityTest.php`. Tests: `GenerateFeedAbilityTest`.

## WooCommerce compatibility
- HPOS: not affected (no order data in any ability). Block checkout: not affected.

## Performance budget
Target: 50,000 products, 250,000 variations, shared hosting without object cache.
- Storefront and normal admin requests: the guards and hooks are `add_filter()`/`add_action()`
  calls; the abilities registry, and with it `level()` (one non-autoloaded `get_option()`), runs
  only on requests that use abilities (lazy `wp_abilities_api_init`).
- `get-status`: about 10 `get_option()`, one `file_exists()`/`filesize()`/`filemtime()`, four
  `as_get_scheduled_actions()` with `per_page` 1 and one `as_next_scheduled_action()`, all on the
  indexed `hook`/`status`/`group_id` columns of `actionscheduler_actions`. Under 50 ms.
- `get-last-errors`: `jobs` per hook one `count` query plus the newest 20 failed actions, each
  `fetch_action()` + `get_logs()`: at most 3 × (1 + 1 + 40) = 126 queries, bounded whatever the
  size of the queue; `feed`: two `get_option()`.
- `list-settings`: 21 settings, 20 non-autoloaded `get_option()` (one query each). `list-setting-changes`:
  one option of at most about 1.6 MB, at most 50 entries returned.
- `generate-feed`: one async action, at most one pending (unique) and never two generations at
  once (the lock with its heartbeat, `STALE_AFTER` 600 s). The generation itself is the existing
  job, unchanged: the whole catalogue in one Action Scheduler action (the plugin's README asks for
  256 MB minimum and 512 MB to 1 GB+ recommended; the performance review estimates about 1.7 GB
  at 50,000 products). This breaks performance.md → Jobs (bounded work per action, 128 MB and
  20 s); the scheduled WP-Cron generation has the same deviation today. Bounds of this spec: the
  ability refuses shops on server cron (the large ones, as the README advises), the wrapper lifts
  the PHP time limit, and the acceptance criteria measure duration and memory at 10,000 products /
  50,000 variations. The deviation itself needs a human decision (open question 6).
- Rate limit per user: 60 read and 20 write calls a minute (template), one transient each.
- No external API: Skroutz and BestPrice fetch the file themselves, so no rate-limit arithmetic.

## Security notes
- New surface: the Abilities API (REST `wp-abilities/v1`, the MCP adapter), only at a level above
  Off; every ability's permission is `manage_options`, the same as the plugin's page and the
  "Update XML feed" button; the execute callback checks the level again; rate limits per user.
- New form: the plugin's section on Digital Challenge → AI assistant (`options.php`, group
  `dicha_skroutz_feed_agent_access_group`, nonce and capability by WordPress). Only a person in
  wp-admin with `manage_options` can raise the level (`guard_level()`); abilities, REST, AJAX, cron
  and WP-CLI can only lower it; `read_changes` ends after 24 hours unless confirmed permanent.
- Writes: preview, the person's yes, token bound to user, ability, input and state, single use,
  10 minutes; `update-setting` through the form's sanitizer and the change log; `generate-feed`
  only enqueues the existing job (no file path or feed type from input).
- Human-only, never an ability: the access level, every setting with `agent` false (prices,
  shipping, product selection, availability, schedule, email), deleting data.
- No secrets exist in the plugin; no ability returns the monitor email except `list-settings`,
  which shows what the settings page shows to the same capability.

## AI abilities (MCP)
- Common five (contract DCP-020): `get-status` checks of requirement 5 and details of requirement
  6; `get-last-errors` areas `jobs` and `feed`; `list-settings` with the 21 registry settings and
  the two access entries (`secret` false for all; `agent` true only for `log_level` and
  `monitor_enabled`); `update-setting` for those two; `list-setting-changes` from spec 004's log.
- Custom: `generate-feed` (requirement 8). A support agent's first questions ("is the feed up to
  date, where is it, is it scheduled, did a job fail") are answered by `get-status` and
  `get-last-errors`, so no custom read ability is needed now.
- `docs/support-agent.md` lists all six; `docs/user-guide.md` says where the access is set.

## Browser check
On http://demo-wordpress.test/wp-admin/ as an administrator:
- Digital Challenge → AI assistant: a section "Skroutz/BestPrice XML" with Off selected; the
  choices Off, Read only, Read and change settings (with "For 24 hours" / "Permanently" and the
  confirmation box). Saving it leaves other DC plugins' sections as they were.
- Save "Read only": the field says "Now: read only."; run the read abilities with
  `wp --user=<admin> eval` (acceptance criteria) and see real values (feed URL, last run, schedule).
- Save "Read and change settings" for 24 hours: the field shows until when. `update-setting`
  preview and apply on `log_level`; the plugin's page shows the new log level after a reload.
- `generate-feed` apply: Tools → Scheduled Actions shows the pending on-demand action; after it
  runs, the plugin's page shows a newer "Last XML feed generated at".
- Save "Off": the abilities are gone for the next call.
- The plugin's own settings page shows nothing about AI.

## Open questions
1. **Which settings an assistant may change.** **Recommended: only `log_level` and
   `monitor_enabled`** (useful for diagnosis, no effect on prices or on what Skroutz shows).
   Everything else stays human-only: markup and shipping touch prices, the filters, backorders,
   availability and attributes change which products and values Skroutz shows, the schedule can
   overload a server, and the email decides who gets alerts.
2. **`generate-feed` as a write ability.** It starts a heavy job on the client's server, but the
   same job the "Update XML feed" button runs, in the background, never twice at once.
   **Recommended: yes**, at Read and change only, with preview and the person's yes, and refused
   for shops on server cron (requirement 8), subject to open question 6.
3. **Greek of the access field.** The repo has no `-el.po` (translations from translate.wordpress.org).
   **Recommended:** strings in the `.pot`; after the release a person submits the Greek of
   DCP-020's `agent-access-strings-el.po` on translate.wordpress.org; until then the field text is
   English for Greek admins (the shared page's own texts are Greek from its bundled `.mo`).
4. **wordpress.org and `includes/shared/`.** The shared page has its own text domain
   `dc-ai-assistant` and loads its own `.mo`; whether the wordpress.org review or Plugin Check
   objects is UNVERIFIED. **Recommended:** build it, run Plugin Check locally (acceptance
   criteria) and decide before the release; if wordpress.org objects, the fix belongs in the
   catalogue (the shared file is never edited in a plugin), not here.
5. **"Why is product X not in the feed?"** The most useful custom read for support, but it needs a
   read-only explanation from `Dicha_Skroutz_Feed_Creator`, which is never split.
   **Recommended:** a separate spec after this one, with a small public read-only method in the
   creator and its own `logic` tests.

6. **The feed is built in one background job (deviation from performance.md → Jobs).** Both the
   scheduled WP-Cron generation and `generate-feed` run the whole catalogue in one Action
   Scheduler action; chunking it would mean splitting `Dicha_Skroutz_Feed_Creator`, which was
   decided "never" (decisions.md). **Recommended:** accept the deviation for now and record it in
   `docs/decisions.md` (a human decision; the supervisor writes the entry, this spec only touches
   `docs/specs/`), with the bounds above and the measured numbers of the acceptance criteria;
   revisit if the measurement at 10,000 products fails at 256 MB / 30 s. Alternative: no
   `generate-feed` at all until the generation is chunked.

## Follow-ups
- (performance review of the spec, 2026-11-30, minor) The preview of `generate-feed` could show
  the duration and peak memory of the last generation, which the creator only writes to the
  WooCommerce logs today. Needs two non-autoloaded options written by the creator
  (e.g. `dicha_skroutz_feed_last_run_duration`, `_last_run_peak_memory`); its own small spec.
