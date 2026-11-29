# Decisions

Decisions taken in chat or in a review, so that nothing stays only in chat. Newest first inside
each section.

## Adoption (dc-dev-team repo-adopt, 2026-11-30)

- **Formatting (Theo, 2026-11-30): now.** The reformat to the house style (DCP-003) and the missing
  docblocks (DCP-015) come in their own PR, two commits, opened right after the adopt PR is merged,
  with nothing else in it. The adopt PR changes no plugin code.
- **Big classes (Theo, 2026-11-30).**
  - `Dicha_Skroutz_Feed_Admin` (`admin/class-dc-skroutz-feed-admin.php`, 2109 lines): **yes, after
    the patterns**, as a refactor spec through `/dc-dev-team:feature`, together with the settings
    page work of DCP-016. Proposed split (no hook, option or behaviour changes):
    `Dicha_Skroutz_Feed_Settings` (menu, tab, register/render/save, possibly
    `Dicha_Skroutz_Feed_Settings_Fields` for the 18 field renderers), `Dicha_Skroutz_Feed_Monitor`
    (generation status check, email alerts, Action Scheduler scheduling),
    `Dicha_Skroutz_Feed_Product_Fields` (product and variation edit fields),
    `Dicha_Skroutz_Feed_Product_List` (availability column, list filter, quick and bulk edit),
    `Dicha_Skroutz_Feed_Paths` (static feed folder, filename and URL helpers). The admin class keeps
    assets, WooCommerce features and the action links. Size L, about 6 to 8 agent hours.
  - `Dicha_Skroutz_Feed_Creator` (1355 lines): **never**. Proposed split was Product_Query,
    Node_Builder and Xml_Writer; the feed output must stay byte for byte the same and the gain does
    not justify the risk.
  - `Dicha_Skroutz_Feed_Data_Helper` (794 lines): **never**. Cohesive `skroutz_get_*` getters, one
    per feed field; only the brands helpers (about 80 lines) would split off.
- **Uninstall (Theo, 2026-11-30).** `uninstall.php` deletes every option of the plugin and the
  scheduled actions, and keeps the product and variation meta (EAN, custom availability, Skroutz
  price) and the `wp-content/uploads/dc-export-feeds/` folder. No "Delete all data" setting.
  **Pending fix** (own spec, size S): today it misses `dicha_skroutz_incl_excl_mode_categories` and
  `dicha_skroutz_incl_excl_mode_tags`, and its `LIKE` query is not built with `$wpdb->prepare()` /
  `$wpdb->esc_like()` (wordpress-plugin.md → Uninstall and deactivation).
- **File names (Theo, 2026-11-30).** New class files follow the repo's scheme
  `class-dc-skroutz-feed-<thing>.php`, not `class-<slug>-<thing>.php` (AGENTS.md → Repo-specific
  notes).
- **Greek outside i18n functions** (17 lines: Skroutz availability values, `WP_Error` messages
  compared in `detect_data_errors()`) is feed output or logic, not part of DCP-017. Changing it is a
  behaviour change that needs its own spec.
- **Release (Theo, 2026-11-30).** The plugin is released to wordpress.org over SVN by hand. The
  shared DC release workflow is not used (DCP-006 skipped). `.github/workflows/release.yml` only
  makes the GitHub side: it checks that the `Version:` header, the version constant, `Stable tag`
  and a `= x.y.z =` changelog entry agree, builds the zip from `.distignore`, creates the tag
  `x.y.z` (no `v`, as the wordpress.org SVN tags) and the GitHub Release with the changelog entry as
  notes and the zip attached. Run by a human only.
- **PHPStan** also scans `woocommerce-packages-stubs.php` (Action Scheduler functions), which the
  dc-dev-team template does not list. Without it every `as_*()` call is a false "function not found".

## DC patterns

Standards and tooling from dc-dev-team 0.10.0, 2026-11-30.
Code patterns detected with dc-dev-team 0.10.0, 2026-11-30.

| ID | Status | Date | PR / branch | Reason |
|---|---|---|---|---|
| DCP-001 | not-applicable | 2026-11-30 | | No license key: free plugin distributed through wordpress.org. |
| DCP-002 | already-present | 2026-11-30 | | `.editorconfig` byte-identical to the canonical one (`cmp` clean). |
| DCP-003 | pending | 2026-11-30 | | Old version: mostly house style already (tabs, `[]`), but `admin/mod_simplexml.php` is space-indented, 9 single-line `if ( ... ) return;`, `else if` at `admin/class-dc-skroutz-feed-admin.php:2076`; 173 errors / 54 warnings of `.phpcs.xml.dist`, 101 fixable by phpcbf. Theo chose "now": own PR with DCP-015 right after the adopt PR. |
| DCP-004 | pending | 2026-11-30 | | Old version: key order right, but `Plugin Name` without "by Digital Challenge" (`xml-feed-for-skroutz-for-woocommerce.php:12`), `Plugin URI` on GitHub, `Author URI` not `/plugins`, README.txt without the DC header lines. `Stable tag` stays (wordpress.org, no `dc-update/`). |
| DCP-005 | pending | 2026-11-30 | | Old version: `declare_compatibility_with_wc_features()` in the admin class (`admin/class-dc-skroutz-feed-admin.php:2043`), hooked at `includes/class-dc-skroutz-feed.php:128`, no explicit true/false per feature, uses `DICHA_SKROUTZ_FEED_FILE`. |
| DCP-006 | skipped | 2026-11-30 | #1 | Theo: releases go to wordpress.org over SVN, by hand; the shared workflow is not needed. `.github/workflows/release.yml` is a GitHub-only release instead (checks the versions, tag, GitHub Release with the changelog and the zip). Re-open only if the plugin moves to the dicha.gr update server. |
| DCP-007 | applied | 2026-11-30 | chore/dc-dev-team-adopt | No `.distignore` before; no plugin-specific lines needed. |
| DCP-008 | applied | 2026-11-30 | chore/dc-dev-team-adopt | |
| DCP-009 | pending | 2026-11-30 | | Old version: `load_plugin_textdomain` on `plugins_loaded` (`includes/class-dc-skroutz-feed.php:101`). |
| DCP-010 | applied | 2026-11-30 | chore/dc-dev-team-adopt | No runtime `vendor/` and no root `composer.json` before; root `composer.json` has only `php`, no root `composer.lock`. |
| DCP-011 | pending | 2026-11-30 | | Old version: WordPress 5.6 and WooCommerce 6.2.0 (main file header, README.txt, WC fallback at `admin/class-dc-skroutz-feed-admin.php:53`); PHP 7.4 already right. Gates use 5.6 until then. |
| DCP-012 | pending | 2026-11-30 | | Old version: all `define()` (`xml-feed-for-skroutz-for-woocommerce.php:38-42`), `_FILE` instead of `_PLUGIN_FILE`, `_PLUGIN_DIR_URL` instead of `_PLUGIN_URL`, no `_PLUGIN_DIR`, `_BASE_FILE` not from `plugin_basename()`, `defined()` checks at `includes/class-dc-skroutz-feed.php:42-43`. `tests/bootstrap.php` and `tools/phpstan-bootstrap.php` use today's names and change with it. |
| DCP-013 | not-applicable | 2026-11-30 | | Updates from wordpress.org, not from dicha.gr. |
| DCP-014 | pending | 2026-11-30 | | Old version: no `get_assets_version()`, the version logic is copied in `enqueue_styles` and `enqueue_scripts` (`admin/class-dc-skroutz-feed-admin.php:2063`, `:2092`); `defer` and selectWoo from WooCommerce already right. |
| DCP-015 | pending | 2026-11-30 | | Old version: every method has a docblock, about 67 without `@return`. With DCP-003 (Theo chose "now"). |
| DCP-016 | pending | 2026-11-30 | | Old version: menu, tab and settings inside the admin class, custom `admin_post_save_settings` handler (`includes/class-dc-skroutz-feed.php:123`), untranslated tab labels, no `settings_errors()`. Together with the admin class split (above). |
| DCP-017 | pending | 2026-11-30 | | Old version: 1 Greek source string, `admin/class-dc-skroutz-feed-admin.php:140`. Greek feed output is out of scope (above). |
| DCP-018 | applied | 2026-11-30 | chore/dc-dev-team-adopt | No `CLAUDE.md` or `.junie/` in the repo before. |
| DCP-019 | pending | 2026-11-30 | | Absent: no change log of settings. |
| DCP-020 | pending | 2026-11-30 | | Absent: no AI access level, no abilities. Needs DCP-019. |
