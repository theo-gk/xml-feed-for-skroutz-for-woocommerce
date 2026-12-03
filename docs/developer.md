# Developer notes: XML Feed for Skroutz & BestPrice for WooCommerce

Slug / text domain: `xml-feed-for-skroutz-for-woocommerce`. Version 1.2.4. Minimums: PHP 7.4, WordPress 6.0, WooCommerce 6.5.0. Public plugin on wordpress.org (updates from there, no `dc-update/`). Rules for contributors: `AGENTS.md` and `docs/standards/`. Decisions and the reasons behind them: `docs/decisions.md` (see "Overnight run" for the security and generation changes of PR #1).

## Map

| File | Class / content |
|---|---|
| `xml-feed-for-skroutz-for-woocommerce.php` | Header, constants (see "Constants" below), boots `Dicha_Skroutz_Feed` on `woocommerce_loaded` (only if WooCommerce is active) |
| `includes/class-dc-skroutz-feed.php` | `Dicha_Skroutz_Feed`: wires all hooks through the loader (`define_core_hooks()`, `define_settings_hooks()`, `define_admin_hooks()`, `define_product_hooks()`, `define_monitor_hooks()`, `define_feed_generation_hooks()`); `declare_woocommerce_features_compatibility()` declares the WooCommerce features |
| `includes/class-dc-skroutz-feed-loader.php` | Hook collector |
| `includes/class-dc-skroutz-feed-i18n.php` | Loads the text domain on `init` |
| `includes/class-dc-skroutz-feed-activator.php` | Activation: creates `dicha_skroutz_feed_agent_access` with `off` |
| `includes/class-dc-skroutz-feed-generation-lock.php` | `Dicha_Skroutz_Feed_Generation_Lock`: one lock per feed type |
| `includes/class-dc-skroutz-feed-cli.php` | `Dicha_Skroutz_Feed_WP_Cli`: `wp dicha-skroutz-xml generate [--type=<type>]` |
| `includes/dicha-skroutz-feed-create-cron.php` | Server-cron entry point, called by path: never move or rename it |
| `admin/class-dc-skroutz-feed-admin.php` | `Dicha_Skroutz_Feed_Admin`: only `enqueue_styles()` and `enqueue_scripts()`. Hooks: `define_admin_hooks()`. `save_settings()` and the `admin_post_save_settings` hook are removed |
| `admin/class-dc-skroutz-feed-settings.php` | `Dicha_Skroutz_Feed_Settings` (DCP-016 template): menu and tabs, `render_plugin_settings()`, `register_plugin_settings()` (20 options, sections, fields), the sanitizers, `registry()`, `option_names()` (from the registry), `default_autoload_off()`, `print_feed_result_notice()`, `add_removable_query_args()`, `is_truncated_save()`, `add_plugin_action_links()`. Hooks: `define_settings_hooks()` |
| `admin/class-dc-skroutz-feed-settings-registry.php` | `Dicha_Skroutz_Feed_Settings_Registry::entries()`: the 21 settings (DCP-016 shape) as one array literal with no function call in it |
| `includes/class-dc-skroutz-feed-change-log.php` | `Dicha_Skroutz_Feed_Change_Log` (DCP-019 template, copied with only the prefixes replaced): records every change of a watched option. Hooks: `define_change_log_hooks()` |
| `admin/class-dc-skroutz-feed-settings-fields.php` | `Dicha_Skroutz_Feed_Settings_Fields`: callbacks of the feed data fields, `prepare_attributes_list()`, `get_taxonomy_list_tree()` |
| `admin/class-dc-skroutz-feed-schedule-fields.php` | `Dicha_Skroutz_Feed_Schedule_Fields`: cron, log level and monitor field callbacks, the section descriptions |
| `admin/class-dc-skroutz-feed-product-fields.php` | `Dicha_Skroutz_Feed_Product_Fields`: "Export Feeds" product tab and panel, EAN and Skroutz price fields, availability field, save of product and variation fields. Hooks: `define_product_hooks()` (`woocommerce_product_data_tabs`, `woocommerce_product_data_panels`, `woocommerce_product_options_sku`, `woocommerce_product_options_pricing`, `woocommerce_process_product_meta`, `woocommerce_product_after_variable_attributes`, `woocommerce_save_product_variation`) |
| `admin/class-dc-skroutz-feed-product-list.php` | `Dicha_Skroutz_Feed_Product_List`: availability column, list filter, quick edit and bulk edit save. Hooks: `define_product_hooks()` (`manage_product_posts_columns`, `manage_product_posts_custom_column`, `restrict_manage_posts`, `parse_query`, `woocommerce_product_quick_edit_end`, `woocommerce_product_bulk_edit_end`, `save_post`) |
| `includes/class-dc-skroutz-feed-paths.php` | `Dicha_Skroutz_Feed_Paths` (static): `get_default_feed_upload_folder_name()`, `get_feed_filename()`, `get_default_feed_filepath()`, `get_default_xml_file_url()` |
| `includes/class-dc-skroutz-feed-availability.php` | `Dicha_Skroutz_Feed_Availability` (static): `get_options()` (the Skroutz availability values), `is_valid()` |
| `includes/class-dc-skroutz-feed-monitor.php` | `Dicha_Skroutz_Feed_Monitor`: generation and monitor scheduling (`maybe_set_generation_cron()`, `maybe_set_monitor_cron()`, and the option hooks `on_cron_option_update()`, `on_monitor_option_update()`, `on_cron_option_add()`, `on_monitor_option_add()`), `check_feed_generation_status()`, email alert, `get_last_run_display_time()`. Constants `GROUP` (`dicha_feeds_generation`), `GENERATION_HOOK` (`dicha_skroutz_feed_generation`), `MONITOR_HOOK` (`dicha_skroutz_feed_monitor`). Hooks: `define_monitor_hooks()` (action `MONITOR_HOOK`, `pre_update_option_` / `add_option_` of the cron and monitor options) |
| `admin/class-dc-skroutz-feed-creator.php` | `Dicha_Skroutz_Feed_Creator`: `create_feed()` (lock, then `run_generation()`), `create_feed_manual_mode()`, product query, node building, `saveXML()`, `write_logs()` |
| `includes/class-dc-skroutz-feed-product-entry.php` | `Dicha_Skroutz_Feed_Product_Entry` (spec 006): `for_product()` calls `Creator::preview_product()` for one product and returns entries, skipped items and caps; `format_node()`, `feed_code_reason()`, `MAX_VARIATIONS` (1000) |
| `includes/class-dc-skroutz-feed-product-checks.php` | `Dicha_Skroutz_Feed_Product_Checks`: `product_checks()`, `variation_checks()`, `price()`, `availability()`. They read stored settings and explain; the creator decides |
| `includes/class-dc-skroutz-feed-product-explainer.php` | `Dicha_Skroutz_Feed_Product_Explainer::explain()`: checks first, entry after, then the `reasons` |
| `includes/class-dc-skroutz-feed-product-abilities.php` | `Dicha_Skroutz_Feed_Product_Abilities`: `definitions()` of `explain-product` and `preview-product-entry`, `can_read()` |
| `includes/class-dc-skroutz-feed-node-warnings.php` | `Dicha_Skroutz_Feed_Node_Warnings` (spec 007): `check_node()`, `for_nodes()`, `image_sizes()`, `rule_ids()` |
| `includes/class-dc-skroutz-feed-rules-file.php` | `Dicha_Skroutz_Feed_Rules_File`: `parse()` and `sections()` of the shipped rules file |
| `includes/class-dc-skroutz-feed-rules-abilities.php` | `Dicha_Skroutz_Feed_Rules_Abilities`: `definitions()` and `rules()` of `get-skroutz-feed-rules` |
| `includes/class-dc-skroutz-feed-scan-window.php` | `Dicha_Skroutz_Feed_Scan_Window` (spec 009): `candidates()`, `child_counts()`, `children()`, static `select()`, `prime()`; constants `MAX_LIMIT` 100, `DEFAULT_LIMIT` 50, `MAX_ITEMS` 500, `MAX_VARIATIONS` 500, `PRIME_CHUNK` 200 |
| `includes/class-dc-skroutz-feed-missing-data.php` | `Dicha_Skroutz_Feed_Missing_Data` (spec 009): `scan()`, `problems()`, `FIELDS` |
| `includes/class-dc-skroutz-feed-missing-data-abilities.php` | `Dicha_Skroutz_Feed_Missing_Data_Abilities`: `definitions()` and `find()` of `find-products-missing-data` |
| `includes/reference/skroutz-feed-rules.md` | The shipped Skroutz rules file, the single source (`includes/reference/index.php` is silence) |
| `admin/class-dc-skroutz-feed-data-helper.php` | `Dicha_Skroutz_Feed_Data_Helper`: one `skroutz_get_*` getter per feed field, most custom filters |
| `admin/mod_simplexml.php` | SimpleXMLElement extension (CDATA) |
| `uninstall.php` | Removes the change log, both AI access options, the transients of the abilities, the other options and the scheduled actions |
| `tests/unit/` | `AvailabilityValidationTest`, `CreateFeedManualModeTest`, `FeedGenerationLockTest`, `FeedScheduleTest` (option hooks schedule and unschedule), `SettingsSanitizeTest` (sanitizers incl. the money ones, idempotence, truncated POST; it `require_once`s the registry because `option_names()` reads it), `AgentSettingChangesTest` (spec 005), and the six classes of spec 006 (see "Product explain and preview"; fake WooCommerce products in `tests/support/class-fake-wc-products.php`) |
| `tests/manual/` | WP-CLI `eval-file` scripts for the local QA site only, not unit tests |

## Constants

Defined in the main file (pattern DCP-012), canonical names. Use these, never `plugin_dir_path()` or a `defined()` check for them.

| Constant | Value |
|---|---|
| `DICHA_SKROUTZ_FEED_VERSION` | plugin version (the release workflow reads the `_VERSION =` line) |
| `DICHA_SKROUTZ_FEED_SLUG` | `xml-feed-for-skroutz-for-woocommerce` |
| `DICHA_SKROUTZ_FEED_PLUGIN_FILE` | absolute path of the main file |
| `DICHA_SKROUTZ_FEED_PLUGIN_DIR` | plugin folder with trailing slash |
| `DICHA_SKROUTZ_FEED_PLUGIN_URL` | plugin folder URL (`plugin_dir_url()`) |
| `DICHA_SKROUTZ_FEED_BASE_FILE` | `plugin_basename( __FILE__ )` |

The old names `DICHA_SKROUTZ_FEED_FILE` and `DICHA_SKROUTZ_FEED_PLUGIN_DIR_URL` were removed in 1.3.0 without aliases (DCP-012): custom code that read them must use `_PLUGIN_FILE` and `_PLUGIN_URL`. The optional `DICHA_SKROUTZ_FEED_UPLOADS_DIR` is not defined (the plugin does not need it).

## WooCommerce features

`Dicha_Skroutz_Feed::declare_woocommerce_features_compatibility()` (hooked on `before_woocommerce_init` by `define_core_hooks()`) calls `FeaturesUtil::declare_compatibility()` with `DICHA_SKROUTZ_FEED_PLUGIN_FILE` for `custom_order_tables` (HPOS) and `cart_checkout_blocks`, guarded by `class_exists()`. The plugin reads and writes no orders and does nothing in cart or checkout. It replaces `Dicha_Skroutz_Feed_Admin::declare_compatibility_with_wc_features()`, which is removed. Spec: `docs/specs/001-plugin-constants-and-wc-features.md`.

## Flow of a generation

1. Trigger: Action Scheduler `dicha_skroutz_feed_generation` (group `dicha_feeds_generation`, scheduled by `Dicha_Skroutz_Feed_Monitor::maybe_set_generation_cron()`), the button (`admin-post.php?action=dicha_skroutz_feed_create_feed`), WP-CLI or the server-cron script.
2. Manual mode (`create_feed_manual_mode()`): `current_user_can( 'manage_options' )` else `wp_die` 403, `check_admin_referer( 'dicha_skroutz_feed_create_feed' )`, then `create_feed()`, then `wp_safe_redirect` to the settings page with `feed_success` = 1 (ok), 0 (failed), 2 (blocked by the lock).
3. `create_feed()` takes `Dicha_Skroutz_Feed_Generation_Lock` for the feed type. If refused: `blocked_by_lock` is set (read with `was_blocked_by_lock()`), a warning is logged, it returns false. The lock is released in `finally`.
4. `run_generation()`: `init_options()` (filter `dicha_skroutz_feed_custom_options`), `init_data_helper()`, `collect_products_for_export()` (`wc_get_products`, filter `dicha_skroutz_feed_product_query_args`), node data per product and variation group, `saveXML()`, `write_logs()`. Returns true when `xml_creation_errors` is empty.
5. `saveXML()` writes `<name>.xml` and `<name>.xml.zip` to unique temp files (`.<random>.tmp`) in `wp-content/uploads/dc-export-feeds/` and renames them over the final ones. On success it stores `dicha_skroutz_feed_last_run`.

The product query excludes virtual, downloadable and password-protected products (`has_password => false`) and filters stock status. Bring password-protected products back with `dicha_skroutz_feed_product_query_args` (remove or change `has_password`).

## Generation lock

- Option `dicha_skroutz_feed_generation_lock_<sanitize_key(feed_type)>`, autoload `no`, value `<time>:<random>` (the token).
- `acquire()`: `INSERT IGNORE` (atomic). If the row exists and is older than `STALE_AFTER` (1800 s), a compare-and-swap `UPDATE ... WHERE option_value = <old>` takes it over. Otherwise false.
- `release()`: `DELETE` only where the value equals this run's token, so a run never frees a lock it lost.
- One lock per feed type: `skroutz` and `bestprice` run in parallel.
- Callers when blocked: manual mode (`feed_success=2` and the warning notice), server-cron script (prints the message, `exit( 1 )`), WP-CLI (`WP_CLI::error`), scheduled action (returns false, logs a warning unless the log level is `disabled`).

## Options, meta, tables

No custom tables. Options (autoload off, see "Settings page"): `dicha_skroutz_feed_cron`, `_manufacturer`, `_color`, `_size`, `_size_default_one_size`, `_availability`, `_include_backorders`, `_title_attributes`, `_description`, `_global_markup`, `_enable_ean_field`, `_filter_categories`, `_filter_tags`, `_shipping_cost`, `_free_shipping`, `_log_level`, `_monitor_enabled`, `_monitor_email`, `_last_run`, `_last_alert_time`, `_generation_lock_<type>`, `dicha_skroutz_feed_change_log` (autoload off, see "Settings registry and change log"), plus the legacy names `dicha_skroutz_incl_excl_mode_categories` and `dicha_skroutz_incl_excl_mode_tags`. Product and variation meta: `dicha_skroutz_feed_custom_availability`, `dicha_skroutz_feed_ean_barcode`, `dicha_skroutz_feed_price`. The 22 options (20 settings and the 2 access options) are listed by `Dicha_Skroutz_Feed_Settings::option_names()`.

Availability is validated on every save path (product, variation, quick edit, bulk edit) with `Dicha_Skroutz_Feed_Availability::is_valid()` against the keys of `Dicha_Skroutz_Feed_Availability::get_options()`. Empty means default (meta deleted), an unknown value is not saved. The global option `dicha_skroutz_feed_availability` is not validated on save.

Uninstall (`uninstall.php`): `delete_option( 'dicha_skroutz_feed_change_log' )` first (so its object cache entry is cleared), then deletes `dicha_skroutz_feed_%` and `dicha_skroutz_incl_excl_mode_%` options with a prepared query, unschedules both hooks. It keeps product/variation meta and the `uploads/dc-export-feeds/` folder (decision, no "Delete all data" setting).

## Settings page (spec 003)

Spec: `docs/specs/003-settings-page-settings-api.md`. Page URL, option names, option group `dicha_skroutz_feed_option_group` and stored formats are unchanged.

- Save: the form posts to `wp-admin/options.php`, which checks the group nonce and the capability from the filter `option_page_capability_dicha_skroutz_feed_option_group` (`manage_options`). "Settings saved." and sanitizer errors come from `settings_errors()` in `render_plugin_settings()`. The old `updated=1` notice and `print_notices()` are gone.
- `Dicha_Skroutz_Feed::define_settings_hooks()` registers `register_plugin_settings` (`admin_init`) and `render_plugin_settings` (`digital_challenge_plugin_settings`) only when `$_GET['page']` is the plugin page or the POSTed `option_page` is the group (`options.php` accepts only groups registered in the same request). Menu, tab, action link, `removable_query_args` and `wp_default_autoload_value` are added on every request. The sections page id is `Dicha_Skroutz_Feed_Settings::SECTIONS_PAGE` (`dicha_skroutz_feed_settings`), not `PAGE_SLUG`.
- Sanitizers (public): `sanitize_attribute_list`, `sanitize_yes_or_empty`, `sanitize_availability`, `sanitize_description`, `sanitize_incl_excl_mode`, `sanitize_log_level`, `sanitize_decimal` (with `sanitize_global_markup`, `sanitize_shipping_cost`, `sanitize_free_shipping`), `sanitize_monitor_email`, `sanitize_cron`. Which option uses which: spec requirement 5. A choice outside the allowlist returns the stored value. An option missing from the POST reaches the sanitizer as `null`. They run only where `register_setting()` ran (the page and the `options.php` POST): `update_option()` from WP-CLI, cron or REST stores the value unsanitized, so any other writer must call the sanitizer first.
- Truncated POST: the form ends with hidden `dicha_skroutz_feed_form_complete` (`FORM_COMPLETE_FIELD`). `is_truncated_save()` is true on the `options.php` POST of the group without it. Then every sanitizer returns the stored value and one settings error `dicha_skroutz_feed_form_truncated` is added.
- Autoload: `default_autoload_off()` on `wp_default_autoload_value` (WordPress 6.6+) returns `false` for `option_names()`. It must stay on every request, otherwise a later `update_option()` without an autoload argument turns `auto-off` into `auto`. On WordPress 6.0 to 6.5 the filter does not exist and new options may autoload (accepted in the spec).
- Scheduling is on option hooks (`define_monitor_hooks()`): `pre_update_option_dicha_skroutz_feed_cron` to `Monitor::on_cron_option_update()` (runs on every save, also unchanged; a value that is not an array with key `h` leaves the schedule as is), `pre_update_option_dicha_skroutz_feed_monitor_enabled` to `on_monitor_option_update()`, and `add_option_*` of both to `on_cron_option_add()` / `on_monitor_option_add()`. The filters return the value unchanged.
- The cron field posts `dicha_skroutz_feed_cron[h]` and `[m]`. Ids `dicha_skroutz_feed_cron_hour` / `_minute` are kept for `admin/js/dc-skroutz-feed-admin.js`.
- Feed result flag: `Creator::create_feed_manual_mode()` adds `dicha_skroutz_feed_notice` (nonce of action `dicha_skroutz_feed_feed_result`) to the redirect. `print_feed_result_notice()` prints a notice only when it verifies. Both `feed_success` and `dicha_skroutz_feed_notice` are in `removable_query_args`.
- Taxonomy selects: `Settings_Fields::get_taxonomy_list_tree()` runs one `get_terms()` per taxonomy (cap 20000, term meta cache off) and builds the tree in memory. Stored ids missing from a capped list are loaded by one extra `get_terms( include )` and printed as selected. Known deviation: the selects still print every term (AJAX search is a Follow-up of the spec).

## Settings registry and change log (spec 004)

Spec: `docs/specs/004-settings-change-log.md`. Pattern DCP-019. Nothing changes on screen or in the feed.

- `Dicha_Skroutz_Feed_Settings_Registry::entries()` holds 21 entries keyed by id (`cron_hours`, `cron_minute`, `manufacturer` ... `monitor_email`): `option`, `key` (array key inside the option, `null` = the whole option; only the two schedule entries use `h` and `m` of `dicha_skroutz_feed_cron`), `label`, `description`, `type`, `choices`, `secret` (false for all), `sanitize` (a method of `Dicha_Skroutz_Feed_Settings`), `agent` (true for the 21 settings, false for the two access entries, spec 005). Keep it a literal with no function call. Read it only through `Dicha_Skroutz_Feed_Settings::registry()`.
- `Dicha_Skroutz_Feed_Settings::option_names()`: the distinct `option` values of the registry, in order (20 options in spec 004, 22 since spec 005). Read by `default_autoload_off()`, `wp_prime_option_caches()`, `stored_value()` and `Change_Log::watched_options()`. `register_plugin_settings()` keeps its own `$fields` and `$sanitizers` lists, because spec 005 adds registry options the form must not register.
- Every `sanitize` of the registry must work with one argument (the `update-setting` ability calls it so). For the two mode options these are `sanitize_categories_mode( $input )` and `sanitize_tags_mode( $input )`, which call `sanitize_incl_excl_mode( $input, <option> )`; that method stays public with its signature. `register_plugin_settings()` registers the two options with them. Stored values are unchanged.
- Hooks: `Dicha_Skroutz_Feed::define_change_log_hooks()` (after `define_settings_hooks()`, every request) adds `update_option_<option>` (`on_update`, 3 args) and `add_option_<option>` (`on_add`, 2 args) for each `watched_options()` entry. WordPress fires them only for a real change.
- `Dicha_Skroutz_Feed_Change_Log::record()` puts one entry per changed option first in option `dicha_skroutz_feed_change_log` (autoload off), cut to `MAX_ENTRIES` (100). Entry: `id`, `time` (Unix seconds in storage), `user_id`, `user_login`, `via` (`admin`, `ability`, `cli`, `rest`, `ajax`, `cron`, `code`, from `via()`), `option`, `changes[]`, `reason` (only for `ability`). A change item is `setting` (registry id) with `before` and `after`, or `setting` with `hidden`: `secret`, `unregistered` (a key the registry does not know), `too_large` (a value over `MAX_VALUE`, 1000 bytes of JSON; an entry over `MAX_ENTRY`, 16384, turns all its items hidden). The schedule option gives one entry with two items (`cron_hours`, `cron_minute`).
- Readers: `Change_Log::entries( $setting, $via, $limit )` (newest first, `time` as ISO 8601 UTC, `kept` = stored count) is for `list-setting-changes` in spec 005. `as_ability( $reason, $write )` marks a write as `ability`; nothing calls it before spec 005.
- No new filter or action for developers. `uninstall.php` deletes the log.
- `includes/class-dc-skroutz-feed-change-log.php` is catalogue code: do not edit it here; the spec's acceptance criteria give the diff against the pattern.

## AI abilities and access (spec 005)

Spec: `docs/specs/005-ai-access-and-abilities.md`, refreshed to DCP-020 1.2.0 by `docs/specs/008-dcp-020-refresh.md`. Decisions: `docs/decisions.md` → "Spec 005". For people and agents using the abilities: `docs/support-agent.md`.

- **Copied, never edited here** (compare with `cmp` against the catalogue `dc-plugin-dev-kit` → `plugins/dc-dev-team/patterns/DCP-020-ai-abilities/`): `includes/shared/` (`DC_AI_Assistant`, the shared page Digital Challenge → AI assistant, with its `languages/` of the `dc-ai-assistant` domain) and `includes/dc-common-abilities.json` (contract of the five common abilities).
- `includes/class-dc-skroutz-feed-agent-access.php` → `Dicha_Skroutz_Feed_Agent_Access` (template, only prefixes filled): `level()` (stored level, `read_changes` lowered to `read` after its time, filter `dicha_skroutz_feed/agent_access/level` that can only lower), the section on the shared page (`register_on_page()` via the filter `dc_register_ai_assistant`, `register_setting()` on `admin_init`, option group `dicha_skroutz_feed_agent_access_group`), and the guards that let only a person at wp-admin raise it: `guard_level()` and `guard_until()` (`pre_update_option_`), `on_level_added()` and `on_until_added()` (`add_option_`). Refusals go to the WooCommerce log, source `xml-feed-for-skroutz-for-woocommerce`.
- `includes/class-dc-skroutz-feed-abilities.php` → `Dicha_Skroutz_Feed_Abilities`: registers the category and the abilities on `wp_abilities_api_categories_init` / `wp_abilities_api_init` (nothing at `off`), rate limit (transients `dicha_skroutz_feed_ab_rate_*`: 60 reads, 20 writes a minute per user), preview tokens (transients `dicha_skroutz_feed_ab_tok_*`, 600 s, single use, bound to user, ability, input and stored value), `update_setting( array $input, bool $apply )`, `list_settings()`. It is the filled DCP-020 1.2.0 template (spec 008) and differs only in the private `$agent_status` property (reset to `null` in `get_status()` and `get_last_errors()`), `checks()`, `details()` and `error_sources()` (areas `jobs`, `feed`), which call `Dicha_Skroutz_Feed_Agent_Status`; no `failed_jobs()` and no license check. `sorted()` sorts object keys before `binding()` hashes the input, so a preview applies whatever key order the apply sends. `args()` passes `required_capabilities` to `wp_register_ability()` from the definition's `capabilities` key, only when `WP_Ability::get_required_capabilities` exists (WordPress 7.2+). `custom_definitions()` returns the union of `Dicha_Skroutz_Feed_Product_Abilities::definitions()` (spec 006) and `Dicha_Skroutz_Feed_Rules_Abilities::definitions()` (spec 007).
- **Custom definitions** (`Product_Abilities::definitions()`, `Rules_Abilities::definitions()`) carry a `capabilities` key, `[ Dicha_Skroutz_Feed_Settings::CAPABILITY ]` (`manage_options`): what every call needs, declared to WordPress 7.2+ as `required_capabilities`. `permission` stays and checks it again. Tested in `ProductAbilitiesTest` and `RulesAbilitiesTest`.
- `includes/class-dc-skroutz-feed-agent-status.php` → `Dicha_Skroutz_Feed_Agent_Status` (plugin code): `checks()` (`feed_file`, `feed_fresh`, `schedule`, `jobs_overdue`, `generation_running`, `monitor`, `log_level`), `details()`, `failed_jobs( $since )` (area `jobs`: per hook of group `dicha_feeds_generation`, codes `timed_out_by_scheduler` and `job_failed`; it reads the lock option of `Dicha_Skroutz_Feed_Generation_Lock` with one prepared `SELECT`), `feed_errors( $since )` (area `feed`: `feed_missing`, `feed_stale`).
- One `Dicha_Skroutz_Feed_Agent_Status` per request: `Dicha_Skroutz_Feed_Abilities` keeps it in a private property behind `agent_status()`, so `checks()`, `details()` and `error_sources()` share it (queue and lock are read once). The `where` of the `schedule` and `jobs_overdue` checks and of `job_failed` is the WooCommerce Scheduled Actions screen (`admin.php?page=wc-status&tab=action-scheduler`, filtered by status and hook).
- `Dicha_Skroutz_Feed_Settings::sanitize_attribute_list()` keeps only scalar items (`array_filter( ..., 'is_scalar' )`) before cleaning, so nested arrays in a list setting are dropped.
- Every ability is registered with `show_in_rest` true and `meta.mcp.public` true (`Dicha_Skroutz_Feed_Abilities`, registration meta), so the MCP Adapter plugin's default server lists them (only above `off`). The plugin itself does not talk MCP; how a client connects is in `docs/support-agent.md` → "Σύνδεση βοηθού AI".
- `Dicha_Skroutz_Feed::define_agent_access_hooks()` (private, called from the constructor) wires all of it; `load_dependencies()` `require_once`s the shared page and the three classes.
- Registry: `Dicha_Skroutz_Feed_Settings_Registry::entries()` now has 23 entries: `agent` true for the 21 settings, and `agent_access` / `agent_access_until` with `agent` false and `sanitize` `''` (their `option` written as literals). `Dicha_Skroutz_Feed_Settings::option_names()` therefore returns 22 options, and the autoload filter and the change log cover the two access options. `register_plugin_settings()` keeps its own lists and never registers them. The registry `description`s tell an assistant how to give each value (they are the preview's `effect`). `update-setting` never changes the two access options (`changeable()`), whatever the registry says.
- Money check: `Dicha_Skroutz_Feed_Settings::sanitize_decimal( $input, string $option = '' )` replaces `sanitize_text()` (removed). Empty gives `''`, `/^\d+([.,]\d+)?$/` gives the value with `.`, anything else keeps the stored value. One-argument wrappers for the registry and the form: `sanitize_global_markup()`, `sanitize_shipping_cost()`, `sanitize_free_shipping()`. This also checks the form on the server.
- Scheduling is unchanged and follows the options for every writer (see "Settings page"), so `update-setting` on `cron_hours`, `cron_minute` or `monitor_enabled` reschedules as a form save does. The value is sanitized once by the registry's `sanitize` method; the write runs inside `Dicha_Skroutz_Feed_Change_Log::as_ability()`.
- Options: `dicha_skroutz_feed_agent_access` (created by `Dicha_Skroutz_Feed_Activator::activate()` with `off`, autoload off; updated sites have none, read as `off`) and `dicha_skroutz_feed_agent_access_until`. Transients: `dicha_skroutz_feed_ab_tok_*`, `dicha_skroutz_feed_ab_rate_*`. No new Action Scheduler hook. There is deliberately no ability that starts a generation (the generation stays one Action Scheduler action, an accepted deviation in `docs/decisions.md`).
- Uninstall: `uninstall.php` deletes both access options by name and the transients `_transient_dicha_skroutz_feed_ab_%` and `_transient_timeout_dicha_skroutz_feed_ab_%` (`dicha_skroutz_feed_remove_ability_transients()`, prepared `LIKE`).
- Filter for developers: `dicha_skroutz_feed/agent_access/level( string $level )` (only lowers).
- Tests: `tests/unit/SettingsSanitizeTest.php` (money sanitizers) and `tests/unit/AgentSettingChangesTest.php` (the registry through the template's `update_setting()`: the access options give `dc_not_changeable`, the schedule keys merge, a rejected value saves nothing). The kit tests the copied rails.
- i18n: only `languages/xml-feed-for-skroutz-for-woocommerce.pot` is updated (`make-pot` with `--exclude=dc-update,tests,vendor,includes/shared`). Greek of the shared page ships in `includes/shared/languages/`. `.distignore` ships `includes/shared/`.
- Local check on the QA site: `php wp-cli --user=<admin> eval 'var_dump( wp_get_ability( "xml-feed-for-skroutz-for-woocommerce/get-status" ) );'` prints `NULL` at `off` (restore any option you change).

## Product explain and preview (spec 006)

Spec: `docs/specs/006-explain-preview-product.md`. Two read abilities (`explain-product`, `preview-product-entry`, level `read`, `manage_options`). For support: `docs/support-agent.md` → "Custom abilities".

- Flow of `explain-product`: `Product_Abilities::explain()` (`absint`) calls `Product_Explainer::explain()`, which reads `Product_Checks` first, then `Product_Entry::for_product()`, which calls `Dicha_Skroutz_Feed_Creator::preview_product()`. The checks come first because the preview ends with `flush_runtime_cache()`, which empties what was loaded. `preview-product-entry` calls `for_product()` only.
- `Dicha_Skroutz_Feed_Creator::preview_product( int $product_id )` is the only new public method of the creator (no existing line changed). It returns `[ 'in_query', 'nodes', 'errors' ]`, or `WP_Error` `dicha_skroutz_feed_preview_unavailable` (503) when `wp_using_ext_object_cache()` is true and `wp_cache_supports( 'flush_runtime' )` is not, so it never calls `wp_cache_flush()` on a persistent cache. It empties `products_for_export` and `products_with_errors`, calls `init_options()`, `init_data_helper()` and `setup_wc_attributes_list()`, adds a closure on `dicha_skroutz_feed_product_query_args` (priority `PHP_INT_MAX`; `include` limited to the product, or `[ 0 ]`), runs `collect_products_for_export()` and `build_product_export_data()`, and removes its filters in `finally`. It takes no lock, calls no `saveXML()` or `write_logs()`, and writes no option, file or log.
- `Dicha_Skroutz_Feed_Creator::preview_unavailable(): ?WP_Error` (static, public) holds the persistent-object-cache check (the 503 above); `preview_product()` calls it, and `Product_Entry::for_product()` calls it right after the `MAX_VARIATIONS` check, before any query of the build. It returns null when the preview can run.
- **The `dicha_skroutz_feed_*` filters also run during a preview** (creator and data helper, and the WPML switch to `el`), once per call, in an ability request outside a generation. A filter with side effects (a counter, a remote call, a write) runs on every call: keep feed filters free of side effects. The RightPress filter `rp_wcdpd_request_is_product_feed` is turned on during the build, as in a generation.
- `Product_Entry::for_product()`: a variation is resolved to its parent; a type other than simple or variable skips the creator; more than `MAX_VARIATIONS` (1000) children returns `dicha_skroutz_feed_product_too_large` (422) before any query of the build; children and image attachments are primed in chunks of 200 (`_prime_post_caches`); caps are 50 entries, 200 variations per entry and 50 skipped (`truncated`). Not a product: `dicha_skroutz_feed_product_not_found` (404).
- Reason codes and `where` URLs: `Product_Entry::feed_code_reason()` (feed code to code) and `Product_Explainer` (`reasons()`, `reason()`, `CHECK_CODES`, `FILTERS`, `MAX_REASONS` 30). Order: failing product checks, else `excluded_by_query_filter`; then `excluded_by_product_filter`; then the skipped items; then failing variation checks, else `variation_not_located`. `code`, `feed_code`, `where` and `count` are a contract (tested); `message` and `fix` are free text.
- No new option, table, hook, filter or Action Scheduler action. Nothing is written.
- Tests (`composer test`): `CreatorPreviewTest`, `ProductEntryTest`, `ProductChecksTest`, `ProductExplainerTest`, `ProductAbilitiesTest`.
- Manual scripts, local QA site only, run as `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/<file>`: `preview-matches-feed.php` (right after a generation: runs `for_product()` on up to 500 published products, prints `OK <n>` or each difference from the generated feed), `large-variable-product.php create [n]` / `delete` (fixture "DC perf fixture", 1000 variations by default, everything it creates is marked with the meta `_dc_perf_fixture`; the attribute ids it created are kept in the local-only option `dc_perf_fixture_attributes`, which `delete` removes together with the fixture; delete it after use), `measure-explain.php <id>` (queries, seconds and peak MB of one `explain()`; run each in a fresh process). Limits in the spec: simple product 60 queries and 0.5 s; 1000 variations 2,500 queries, 5 s and 64 MB.

## Skroutz feed rules and warnings (spec 007)

Spec: `docs/specs/007-skroutz-feed-rules.md`. Decisions: `docs/decisions.md` → "Spec 007". For support: `docs/support-agent.md` → "Προειδοποιήσεις κανόνων Skroutz". Nothing in `admin/` changed and the feed is unchanged. No new option, table, hook, filter or Action Scheduler action.

- **Rules file** [`includes/reference/skroutz-feed-rules.md`](../includes/reference/skroutz-feed-rules.md) (shipped; no `.distignore` line matches it). Header: sources, reading date, how to update. One `## <Skroutz field name> {#<section id>}` section per row of the spec's facts table, each ending with `Plugin checks: <rule ids>`. `Dicha_Skroutz_Feed_Rules_File::parse()` splits on those headings; `sections( array $ids )` reads the file once per request (static cache) and returns `header`, `sections`, `available_sections`, `unknown_sections`, or `WP_Error` `dicha_skroutz_feed_rules_unavailable` (500). **To update the file:** keep the section ids, change the text and the reading date in the header, and when a limit the plugin checks changes, change `Dicha_Skroutz_Feed_Node_Warnings` and the `Plugin checks:` line together. `NodeWarningsTest` compares `rule_ids()` with the shipped file; `RulesFileTest` checks the 29 ids and the header.
- **Warnings** `Dicha_Skroutz_Feed_Node_Warnings`: `check_node( array $node, array $image_sizes = [], int $only_variation_id = 0 )` returns hits `{ rule, section, field, id, value }` for one product node and its `variations[]` items; `for_nodes()` groups hits of many nodes by rule and field (`count`, first 10 `ids`, `value` cut to 100). Rule ids (`<section>.<check>`) are a contract. It only reads node arrays and never changes whether a product is in the feed.
- **`image_sizes( array $attachment_ids )`** (static) returns `url => { width, height, mime }`. It primes its own caches first: the unique ids above 0 in chunks of `PRIME_CHUNK` (200) with `_prime_post_caches( $chunk, false, true )`, so a caller need not prime. After spec 006's `prime_caches()` it adds no query (WordPress queries only ids not yet cached). Called alone it costs `ceil( I / 200 ) x 2` queries for I images, not two per image.
- **Entry and explainer:** `Product_Entry::for_product()` takes the image ids from the private `prime_caches()` and calls `image_sizes()` on them right after the priming and before `Creator::preview_product()`, whose `flush_runtime_cache()` empties the caches. `warnings` come from `for_nodes()` on the nodes after the variation filter and before the 50-entry cap; `[]` where no node is built. `Product_Explainer::explain()` returns them unchanged after `reasons`.
- **Abilities:** both 006 output schemas gain `warnings`; `Dicha_Skroutz_Feed_Rules_Abilities` registers `get-skroutz-feed-rules` (level `read`, `readonly`, `manage_options` through `Product_Abilities::can_read`).
- Spec 009 reuses `check_node()` and `image_sizes()`, see "Missing-data scan (spec 009)". F-UP-007-5 is done there: the `array_merge` in loops of `check_node()` and `check_fields()` became `array_push( $hits, ...$x )`.
- Tests: `RulesFileTest`, `NodeWarningsTest`, `RulesAbilitiesTest`, plus new methods in `ProductEntryTest` and `ProductExplainerTest`. The manual fixture `tests/manual/large-variable-product.php` gives each attachment its own URL and real metadata, so `image_sizes()` is measured on 1000 distinct images; compare `tests/manual/measure-explain.php` with `main` (at most +5 MB and +100 ms at 1000 variations).

## Missing-data scan (spec 009)

Spec: `docs/specs/009-find-products-missing-data.md`. Measurements: `docs/qa/009-measurements.md`. For support: `docs/support-agent.md` → "Εύρεση προϊόντων με ελλιπή δεδομένα". One read ability, `find-products-missing-data` (level `read`, `manage_options` through `Product_Abilities::can_read`). No option, table, hook, filter or Action Scheduler action; nothing is written. Manufacturer is not a gap (the plugin's fallback `OEM` is accepted).

- **Creator** (only added lines; `git diff <base> -- admin/class-dc-skroutz-feed-creator.php` shows no removed line):
  - `Dicha_Skroutz_Feed_Creator::preview_products( array $product_ids )` works as `preview_product()`: ids cast to int, above 0, unique (none: empty result, no query); the `dicha_skroutz_feed_product_query_args` closure (priority `PHP_INT_MAX`) sets `include` to the ids, or to the ids also in an existing non-empty `include` (`[ 0 ]` when none); returns `[ 'in_query' (int[] ascending), 'nodes', 'errors' ]` or `WP_Error`.
  - **Widened-query guard**, in `preview_products()` and `preview_product()`, between the query and `build_product_export_data()`: if `collect_products_for_export()` returns an id that was not asked (a `pre_get_posts` or other filter ignored `include`), it returns `dicha_skroutz_feed_preview_query_widened` (500, `preview_query_widened_error()`) and builds nothing; the `finally` still removes the filters. So `explain-product`, `preview-product-entry` and the scan can no longer build the whole catalogue. This closes F-UP-006-11.
- **Window** `Dicha_Skroutz_Feed_Scan_Window`: `candidates( $after_id, $limit )` is one prepared query on `wp_posts` (`post_type = 'product'`, `publish`, `ID > %d`, `ORDER BY ID ASC LIMIT %d`; local `EXPLAIN`: key `type_status_date`). `child_counts()` and `children()` count and list `product_variation` rows with status `publish` and `private` (WooCommerce loads both). `select()` (static, pure) walks the candidates: more than `MAX_VARIATIONS` (500) children → `too_large` and passed; else, if `build` is not empty and items + 1 + children would pass `MAX_ITEMS` (500), the window ends before it (the first product that is not too large is always built); `next_cursor` is the last candidate read when the window ended early or the query returned `limit` rows, else null. `prime()` primes products and children with `_prime_post_caches` in chunks of 200 and returns the image ids (thumbnails and galleries) from the primed meta.
- **Scan** `Dicha_Skroutz_Feed_Missing_Data::scan( $after_id, $limit, $include_invalid, $include_image_size )`: clamps the input, returns `preview_unavailable()` unchanged, runs window, `image_sizes()`, then reads names, types and the no-price children from the primed caches before `preview_products()` (whose build flushes the runtime cache), and returns the creator's `WP_Error` unchanged. `problems()` is pure: nodes go through `Node_Warnings::check_node()` and only hits of the four fields are kept (`HIT_FIELDS`); a `*.required` rule is `missing` always, `image_link.min_size` is `image_too_small` only with `include_image_size`, any other rule is `invalid` only with `include_invalid`; creator error items with codes `30`, `40`, `50` are `missing` with `in_feed` false and `feed_code`; published variations with `_price` `''` are `missing` price, `in_feed` false, only for parents with a node or error item. Keys map to products by the part before the first `-`. Groups: field, code, rule, feed code, `in_feed`; `count`, 10 ids, `value`. Codes `missing`, `invalid`, `image_too_small` are a contract (tested).
- **The `dicha_skroutz_feed_*` filters run during a scan**, once per page, as in a preview (see 006): keep feed filters free of side effects.
- **Ability** `Dicha_Skroutz_Feed_Missing_Data_Abilities::definitions()` is merged by `Dicha_Skroutz_Feed_Abilities::custom_definitions()` with the product and rules definitions. Input: `after_id`, `limit` (1 to 100, default 50), `include_invalid`, `include_image_size`. The description is exact text in the spec (requirement 13).
- Tests (`composer test`): `CreatorPreviewTest` (new methods for both guards), `ScanWindowTest`, `MissingDataTest`, `MissingDataAbilitiesTest`; `NodeWarningsTest` unchanged.
- Manual scripts, local QA site only (`php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/<file>`): `many-products.php create [n] [variable <v>]` / `delete` (fixture marked `_dc_perf_fixture`), `large-variable-product.php create <n> [nosize] [private <k>]` / `delete`, `measure-missing-data.php <after_id> <limit> [invalid] [size] [limit=<MB>]` (queries, seconds, memory growth of one `scan()`; `limit=<MB>` sets the PHP limit just before the scan, because WP-CLI lifts it after boot), `missing-data-matches-feed.php` (right after a generation: every `<product>` without `<ean>` is in an `ean`/`missing` group, prints `OK <n>`). Budget per call: 2,500 queries, 6 s, 64 MB growth; no fallback of the window constants was needed.

## Action Scheduler

Group `dicha_feeds_generation` (shared with the other DC feed plugins, never rename).

| Hook | Handler | Schedule |
|---|---|---|
| `dicha_skroutz_feed_generation` | `Dicha_Skroutz_Feed_Creator::create_feed` | cron action from the "WP Cron Schedule" setting, priority 9 |
| `dicha_skroutz_feed_monitor` | `Dicha_Skroutz_Feed_Monitor::check_feed_generation_status` | recurring, `HOUR_IN_SECONDS`, while the monitor is enabled |

## WP-CLI and server cron

- `wp dicha-skroutz-xml generate --type=skroutz` (default type `skroutz`). Success message `XML file generated successfully for '<type>'.`, errors `A feed generation is already running. Please try again in a few minutes.` or `Failed to generate XML file.`
- Server cron: `php /path/to/wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/includes/dicha-skroutz-feed-create-cron.php --type=skroutz`. Finds `wp-load.php` by walking up the directories, runs only in CLI. Exit code 1 means a generation of the same type was already running. Set the WP Cron schedule to "No WP Cron" when using it.

## Public filters and actions

Names and arguments are public API, keep them. Every feed filter below also receives `$feed_type` as the last argument unless noted.

Actions:

- `dicha_skroutz_feed_alert_triggered( bool $generation_error, string $last_run_display_time )`: after an alert email (monitor).
- `dicha_export_feeds_settings_tab_fields_inside`, `dicha_export_feeds_settings_tab_fields_after`: product data tab "Export Feeds", shared with the other DC feed plugins.
- `digital_challenge_plugin_settings_tabs`, `digital_challenge_plugin_settings`: shared DC settings page.

Filters, general:

- `dicha_skroutz_feed_upload_folder` (default `dc-export-feeds`; no `$feed_type`), `dicha_skroutz_feed_custom_xml_filename` (default is the feed type; no extra args)
- `dicha_skroutz_feed_max_hours_before_alert` (default 4)
- `dicha_skroutz_feed_custom_options( $options, $feed_type )`, `dicha_skroutz_feed_product_query_args( $query_args, $options, $feed_type )`
- `dicha_skroutz_feed_exclude_product_from_xml( false, $product, $feed_type )`, `dicha_skroutz_feed_exclude_variation_from_xml( false, $variation, $parent, $feed_type )`
- `dicha_skroutz_feed_zip_xml` (true), `dicha_skroutz_feed_format_output` (true), `dicha_skroutz_feed_fields_in_cdata`
- `dicha_skroutz_feed_switch_language_enabled` (true, WPML)
- `dicha_skroutz_feed_cats_with_no_variations_support`, `dicha_skroutz_feed_size_vars_atts_for_product`, `dicha_skroutz_feed_excluded_cats_from_category_tree`

Filters, defaults and data:

- `dicha_skroutz_feed_default_qty_for_products_instock` (10), `dicha_skroutz_feed_default_qty_for_products_on_backorder` (5), `dicha_skroutz_feed_default_vat` ('24'), `dicha_skroutz_feed_availability_meta_key`, `dicha_skroutz_feed_weight_unit_for_export` ('g')
- `dicha_skroutz_feed_custom_node_data`, `dicha_skroutz_feed_custom_product_id`, `dicha_skroutz_feed_custom_variation_id`, `dicha_skroutz_feed_custom_variation_additional_images`, `dicha_skroutz_feed_custom_variation_quantity`
- Per field: `dicha_skroutz_feed_custom_product_name_pre`, `_custom_product_name`, `_custom_link`, `_custom_image`, `_custom_additional_images`, `_custom_category_pre`, `_custom_category`, `_custom_description`, `_custom_ean`, `_custom_mpn`, `_custom_price`, `_custom_vat`, `_custom_manufacturer`, `_custom_weight`, `_custom_shipping`, `_custom_quantity`, `_custom_color`, `_custom_size`, `_custom_availability` (all with the `dicha_skroutz_feed` prefix). Exact arguments: `Dicha_Skroutz_Feed_Data_Helper` (the matching `skroutz_get_*` method) and `Dicha_Skroutz_Feed_Creator`.

## Logs

Via `wc_get_logger()`, sources `xml-feed-for-skroutz-for-woocommerce` (lock refusal), `xml-feed-for-skroutz-for-woocommerce-<HHMM>` (each run), `xml-feed-for-skroutz-for-woocommerce-generation-alert` (monitor). Level from `dicha_skroutz_feed_log_level` (`disabled`, `minimal`, `full`). Full message list: `docs/support-agent.md`.

## Tests and checks

- Dev tools in `tools/` (`composer --working-dir=tools install`). From the repo root: `composer lint`, `composer lint:security`, `composer analyse` (PHPStan, baseline in `phpstan-baseline.neon`), `composer test` (PHPUnit with Brain Monkey, config `phpunit.xml.dist`, `tests/bootstrap.php`), `composer check` (security sniffs, analyse, test).
- Tests cover the lock, the manual-mode security (capability and nonce), the availability validation, the scheduling option hooks and the settings sanitizers. Policy: `docs/standards/testing.md`.

## Not there yet

DCP-005 and DCP-012: pending specs, see `docs/decisions.md`. Next spec: 010 (`get-generation-stats`, needs Theo's yes on the write path), then 011 (`list-setting-values`, moved to the end by Theo, 2026-12-03), see `docs/decisions.md` → "Specs 006 to 009". Translations: only `languages/xml-feed-for-skroutz-for-woocommerce.pot` (edited by hand, regenerate with `wp i18n make-pot` before a release).
