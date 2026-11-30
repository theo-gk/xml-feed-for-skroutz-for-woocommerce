# QA: feature/004-settings-change-log (spec 004)

Browser QA did not run for this branch (Theo's decision), so nothing is marked as passed on the
local site. Items 1 to 2 are the browser check of the spec; items 3 to 10 need WP-CLI
(`wp-cli.phar` on the local site, run from `C:/laragon/www/demo-wordpress`) or the DB.

Gates: green on 76c5c63 (quality gate), only docs since. Reviews at 043c1f8: code PASS, security PASS, performance PASS.
Translations: only the `.pot` exists, no `.po` to check with `msgfmt`.

## Browser check (spec)
1. [ ] Digital Challenge -> Skroutz/BestPrice XML: change every field in turn (schedule, manufacturer, checkboxes, selects, email, log level), Save: "Settings saved." shows once; reload: every value kept.
2. [ ] Change the categories and tags include/exclude mode, Save: the chosen mode is kept after the save.

## Acceptance criteria needing WP-CLI
3. [ ] Template diff prints nothing (the `gh api ... | diff` command of the spec's acceptance criteria).
4. [ ] Registry, form and sanitizers agree: the `wp eval` of the spec prints `21 entries, 20 options, form same, mismatches: none`.
5. [ ] With `dicha_skroutz_incl_excl_mode_categories` stored as `1`, `sanitize_categories_mode( "x" )` prints `string(1) "1"`; same for tags.
6. [ ] Change the log level on the page and save; then `wp option update dicha_skroutz_feed_include_backorders yes` (`''` if already `yes`); `wp option get dicha_skroutz_feed_change_log --format=json` shows both, newest first: the CLI one with `via` `cli`, `user_id` 0; the page one with `via` `admin`, the admin's `user_login`, setting `log_level` with `before` and `after`.
7. [ ] Change hour and minute of the schedule and save: one new entry, option `dicha_skroutz_feed_cron`, two items `cron_hours` and `cron_minute`.
8. [ ] Save the page twice without changing anything: the entry count of the log is the same after the second save.
9. [ ] `wp option list --search=dicha_skroutz_feed_change_log --fields=option_name,autoload` shows `off`.
10. [ ] `uninstall.php` calls `delete_option( 'dicha_skroutz_feed_change_log' )` before `dicha_skroutz_feed_remove_plugin_options()` (read it; never delete the plugin on the local site).

## DC regression basics
11. [ ] Admin screens load (Digital Challenge pages, product edit "Skroutz" tab, product list, Scheduled Actions) without PHP notices.
12. [ ] Add to cart and checkout work on the storefront.
13. [ ] No new JS console errors on the settings page.
14. [ ] WP-CLI commands of the plugin (`wp skroutz-feed ...`, see docs/developer.md) run.
