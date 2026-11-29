# Spec 004: Settings registry and change log of every settings change (DCP-019)

Status: draft · Size: M · Depends on: 003 merged · Branch: feature/004-settings-change-log

Part 4 of 5 (series order in spec 001 → Series).

## Goal
Every change of one of the plugin's settings, from the settings page, WP-CLI, another plugin or
(after spec 005) an AI assistant, is recorded in one option: who, when, from where, before and
after. Support can answer "who changed the schedule, and when?" with
`wp option get dicha_skroutz_feed_change_log` today and with the `list-setting-changes` ability
after spec 005. Nothing a shop owner sees or the feed contains changes.

## Out of scope
- A screen for the log (the pattern has none; the ability of spec 005 reads it).
- Undoing a change from the log (decided 2026-11-28: no revert).
- The AI access options in the registry (spec 005 adds them with its access class).
- Internal state: `dicha_skroutz_feed_last_run`, `_last_alert_time`, `_generation_lock_*` are not
  settings and stay out of the registry.

## External API facts
- `update_option_{$option}` fires `( $old_value, $value, $option )` only after a real change;
  `add_option_{$option}` fires `( $option, $value )` after an option is created. Source:
  `wp-includes/option.php` lines 1019 and 1178 of the local core (WordPress 7.2-RC3), read
  2026-11-30, and https://developer.wordpress.org/reference/hooks/pre_update_option_option/
  (the same function, checked 2026-11-30).

## Requirements
1. `includes/class-dc-skroutz-feed-change-log.php` is the DCP-019 template with the placeholders
   filled (`Dicha_Skroutz_Feed`, `dicha_skroutz_feed`, `xml-feed-for-skroutz-for-woocommerce`) and
   no other change; file name per AGENTS.md (the template's `class-{{SLUG}}-change-log.php` becomes
   `class-dc-skroutz-feed-change-log.php`). `require_once` in `load_dependencies()`.
2. `Dicha_Skroutz_Feed::define_change_log_hooks()` is the one of DCP-019, called from the
   constructor (outside the `$page` condition of `define_settings_hooks()`).
3. `Dicha_Skroutz_Feed_Settings::registry()` (template docblock) returns
   `Dicha_Skroutz_Feed_Settings_Registry::entries()`. The registry lives in its own class so that
   the settings class stays under 600 lines.
4. `admin/class-dc-skroutz-feed-settings-registry.php` → `Dicha_Skroutz_Feed_Settings_Registry::entries()`
   returns exactly these 21 entries, in the DCP-016 shape (`option`, `key`, `label`, `description`,
   `type`, `choices` for enums, `secret`, `sanitize`, `agent`). Labels and descriptions in English,
   as on the screen. `secret` false for all (the plugin has no credential). `agent` false for all
   here; spec 005 decides which become true.

   | Id | Option | Key | Type | Choices | Sanitize |
   |---|---|---|---|---|---|
   | `cron_hours` | `dicha_skroutz_feed_cron` | `h` | enum | `''` No WP Cron (server cron), `1`, `2`, `3`, `4`, `6`, `8`, `12`, `24` (Every N hours) | `sanitize_cron` |
   | `cron_minute` | `dicha_skroutz_feed_cron` | `m` | integer | | `sanitize_cron` |
   | `manufacturer` | `dicha_skroutz_feed_manufacturer` | null | list | | `sanitize_attribute_list` |
   | `color` | `dicha_skroutz_feed_color` | null | list | | `sanitize_attribute_list` |
   | `size` | `dicha_skroutz_feed_size` | null | list | | `sanitize_attribute_list` |
   | `size_default_one_size` | `dicha_skroutz_feed_size_default_one_size` | null | enum | `yes` Enabled, `''` Disabled | `sanitize_yes_or_empty` |
   | `availability` | `dicha_skroutz_feed_availability` | null | enum | `1` Available, `2` Available from 1 to 3 days, `2.5` Available from 4 to 6 days, `3` Available from 4 to 10 days (deprecated), `3.5` Available up to 12 days, `4` Available up to 30 days (deprecated), `5` Hide from XML (the keys of `Dicha_Skroutz_Feed_Availability::get_options()`, labels written as plain English strings, not through `__()`) | `sanitize_availability` |
   | `include_backorders` | `dicha_skroutz_feed_include_backorders` | null | enum | `yes`, `''` | `sanitize_yes_or_empty` |
   | `title_attributes` | `dicha_skroutz_feed_title_attributes` | null | list | | `sanitize_attribute_list` |
   | `description` | `dicha_skroutz_feed_description` | null | enum | `short` Short description, `long` Description | `sanitize_description` |
   | `global_markup` | `dicha_skroutz_feed_global_markup` | null | string | | `sanitize_text` |
   | `enable_ean_field` | `dicha_skroutz_feed_enable_ean_field` | null | enum | `yes`, `''` | `sanitize_yes_or_empty` |
   | `categories_mode` | `dicha_skroutz_incl_excl_mode_categories` | null | enum | `0` Exclude, `1` Include | `sanitize_incl_excl_mode` |
   | `tags_mode` | `dicha_skroutz_incl_excl_mode_tags` | null | enum | `0` Exclude, `1` Include | `sanitize_incl_excl_mode` |
   | `filter_categories` | `dicha_skroutz_feed_filter_categories` | null | list | | `sanitize_attribute_list` |
   | `filter_tags` | `dicha_skroutz_feed_filter_tags` | null | list | | `sanitize_attribute_list` |
   | `shipping_cost` | `dicha_skroutz_feed_shipping_cost` | null | string | | `sanitize_text` |
   | `free_shipping` | `dicha_skroutz_feed_free_shipping` | null | string | | `sanitize_text` |
   | `log_level` | `dicha_skroutz_feed_log_level` | null | enum | `disabled` No logging, `minimal` Basic logging, `full` Full logging | `sanitize_log_level` |
   | `monitor_enabled` | `dicha_skroutz_feed_monitor_enabled` | null | enum | `yes`, `''` | `sanitize_yes_or_empty` |
   | `monitor_email` | `dicha_skroutz_feed_monitor_email` | null | string | | `sanitize_monitor_email` |

   No `license_key` entry (the plugin has no license, DCP-001 not applicable).
5. `Dicha_Skroutz_Feed_Settings::option_names()` (spec 003) returns the distinct options of the
   registry, so the autoload filter and the change log read one list. `register_plugin_settings()`
   keeps its own list of the 20 form options (spec 005 adds options to the registry that the form
   must not register).
6. `uninstall.php` keeps deleting every option (`dicha_skroutz_feed_%` already includes the log)
   and names the log explicitly with `delete_option( 'dicha_skroutz_feed_change_log' );`, so the
   rule is visible and DCP-019 Detect finds it. The log is plugin data and follows the plugin's
   rule (decisions.md → Uninstall: every option is removed).
7. `README.txt` changelog: "Feature: Every change of the plugin's settings is recorded (who, when,
   from where), starting with this version."

## Interfaces
- `includes/class-dc-skroutz-feed-change-log.php` → `Dicha_Skroutz_Feed_Change_Log` (template):
  `const OPTION = 'dicha_skroutz_feed_change_log'`, `watched_options(): array`,
  `on_update( $old_value, $value, $option ): void`, `on_add( $option, $value ): void`,
  `as_ability( string $reason, callable $write )`, `via(): string`, `record( string $option, $before, $after ): void`,
  `entries( string $setting = '', string $via = '', int $limit = 20 ): array`.
- `admin/class-dc-skroutz-feed-settings-registry.php` → `Dicha_Skroutz_Feed_Settings_Registry::entries(): array`.
- `admin/class-dc-skroutz-feed-settings.php` → `public static registry(): array`; `option_names()`
  now derived from it.
- `includes/class-dc-skroutz-feed.php` → private `define_change_log_hooks(): void`.
- Option `dicha_skroutz_feed_change_log` (autoload off, at most 100 entries of 16 KB). Hooks
  `update_option_<option>` and `add_option_<option>` for the 20 watched options.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | none (the registry is data the template reads; that each option has an entry is checked by the Verify grep below) | |
| 2 | none (template code, tested in dc-plugin-dev-kit `tests/patterns/cases/02-change-log.php` and `11-registry-rails.php`; no older log to migrate, so no `data` test) | |

test-engineer: no (no test to write).

## Acceptance criteria
- [ ] `diff` of the change log class against the template with the placeholders filled shows
      nothing.
- [ ] Every option registered by `register_plugin_settings()` has a registry entry, and every
      registry option is registered: `wp eval 'echo implode( "\n", Dicha_Skroutz_Feed_Settings::option_names() );'`
      prints the 20 options of spec 003 requirement 5, each once.
- [ ] Local site: change the log level on the page, then
      `wp option update dicha_skroutz_feed_include_backorders yes`;
      `wp option get dicha_skroutz_feed_change_log --format=json` shows both, newest first, with
      `via` `admin` (and the user's login) and `cli`; a change of the schedule shows two items
      (`cron_hours`, `cron_minute`) when both changed.
- [ ] Saving the form without changes adds no entry.
- [ ] `wp option list --search=dicha_skroutz_feed_change_log --fields=option_name,autoload` shows
      autoload off.
- [ ] Compatibility for sites that update (DCP-019): none; a new option with autoload off; the
      settings, their values and their screens do not change; deleting the plugin removes the log
      with the other options.

## Tasks
1. Registry (requirements 3 to 5). Files: `admin/class-dc-skroutz-feed-settings-registry.php`,
   `admin/class-dc-skroutz-feed-settings.php`, `includes/class-dc-skroutz-feed.php`
   (`require_once`). No tests.
2. Change log (requirements 1, 2, 6, 7). Files: `includes/class-dc-skroutz-feed-change-log.php`,
   `includes/class-dc-skroutz-feed.php`, `uninstall.php`, `README.txt`. No tests.

## WooCommerce compatibility
- HPOS: not affected. Block checkout: not affected.

## Performance budget
- Every request: 40 `add_action()` calls (20 options × 2 hooks) and one `registry()` build
  (21 small arrays, about 30 microseconds); no query. `watched_options()` must not call
  `get_option()` or translate: the registry is plain English strings.
- A settings save: one extra `get_option()` and `update_option()` of the log per changed option
  (WordPress fires the hooks only for changed values), at most 20 per save.
- Growth: 100 entries of at most 16 KB, about 1.6 MB worst case, never autoloaded; read only on
  request (ability, WP-CLI).

## Security notes
No new entry point. The log never holds a secret (the registry has none; values longer than 1,000
bytes and unregistered keys are hidden by the template). The monitor email is stored in the log as
it is on the settings page, readable only by administrators (WP-CLI, `list-setting-changes` with
`manage_options`).

## AI abilities (MCP)
The registry defined here is what `list-settings` and `update-setting` of spec 005 read, and the
log is what `list-setting-changes` returns. No ability in this spec.

## Browser check
On http://demo-wordpress.test/wp-admin/: Digital Challenge → Skroutz/BestPrice XML still saves
every field and shows "Settings saved." once (the hooks of the log must not break the save). The
log itself has no screen: checked with WP-CLI (acceptance criteria).

## Open questions
None. The registry labels are plain English for agents, close to the screen labels; tell us
if the support assistant should see other wording.

## Follow-ups
