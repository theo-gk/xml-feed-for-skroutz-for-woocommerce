# XML Feed for Skroutz & BestPrice for WooCommerce (xml-feed-for-skroutz-for-woocommerce)

Rules for every human and every agent working in this repo (Claude Code, Junie, any other).
Read this file and `docs/standards/` before touching code. Claude Code reads it through
`CLAUDE.md`, which only adds what is specific to Claude Code; the rules of the repo live here.

## Sources of truth, in order

1. This file and `docs/standards/*.md` (`wordpress-plugin.md`, `security.md`, `performance.md`,
   `testing.md`, `coding-style.md`, `git-workflow.md`)
2. The approved spec of the current task in `docs/specs/` (`Status: approved`)
3. Reference DC plugins (see `docs/standards/wordpress-plugin.md` → Reference code)
4. General WordPress/WooCommerce practice, only where 1 to 3 are silent

If two sources disagree, stop and ask the supervisor (the main Claude session) or a human.

Agents without the dc-dev-team plugin (Junie and others) have no supervisor, hooks or gates. The
rules below hold for you all the same; CI and the review on the PR check them. Before you change
code, read the standards the task touches:

| Task touches | Read |
|---|---|
| any code (always) | `docs/standards/coding-style.md` |
| a form, AJAX, REST route, webhook, SQL, file, capability, anything a request reaches | `docs/standards/security.md` |
| hooks, settings page, options, assets, i18n, emails, scheduling, uninstall | `docs/standards/wordpress-plugin.md` |
| loops over products/orders/terms, bulk or scheduled jobs, external API calls | `docs/standards/performance.md` |
| tests | `docs/standards/testing.md` |
| branch, commit, PR, release | `docs/standards/git-workflow.md` |

Then: a branch from an up-to-date default branch, `composer check` green before every commit,
and stop at the Pull Request. A change bigger than a small fix or feature goes through Claude
Code and its spec flow.

## This repo

- Purpose: creates the product XML feed that Skroutz and BestPrice read from a WooCommerce shop (scheduled with Action Scheduler, also by WP-CLI or server cron), with per-product feed fields (EAN, availability, Skroutz price). Public plugin on wordpress.org.
- Slug / text domain / base file: `xml-feed-for-skroutz-for-woocommerce` / `xml-feed-for-skroutz-for-woocommerce` / `xml-feed-for-skroutz-for-woocommerce.php`
- Prefixes: classes `Dicha_Skroutz_Feed_*`, functions, options, hooks, meta, AJAX actions
  `dicha_skroutz_feed_*` (new hooks `dicha_skroutz_feed/<area>/<what>`), constants
  `DICHA_SKROUTZ_FEED_*`. Class files `class-dc-skroutz-feed-<thing>.php` (Repo-specific notes)
- No license. Updates come from wordpress.org (`Stable tag` in README.txt is kept), not from
  dicha.gr: no `dc-update/` (DCP-013 not applicable), and the release workflow runs with
  `upload_to_update_server: false`.
- AI abilities `xml-feed-for-skroutz-for-woocommerce/*` (pattern DCP-020): not there yet
  (pending in `docs/decisions.md`). When added: access level option
  `dicha_skroutz_feed_agent_access` on the shared "AI assistant" page
  (`includes/shared/class-dc-ai-assistant.php`, filter `dc_register_ai_assistant`, copied from
  the catalogue and never edited here), and every settings change in
  `dicha_skroutz_feed_change_log` (DCP-019, pending too).
- Source strings in English (one Greek source string left, DCP-017 pending), translations in
  `languages/`; the repo has only the `.pot` today
- Minimum versions: PHP 7.4, WordPress 6.0, WooCommerce 6.5.0 (the DC minimums, DCP-011)
- Default branch: `main`. Humans merge, except small fixes that pass the dc-dev-team
  merge gate. Releases only via the GitHub Action "Release plugin", run by a human.

## How we work (summary, details in docs/standards/git-workflow.md)

- No code without a spec approved by a human: a spec file in `docs/specs/` for size M and L, the
  5-line spec in the PR body for a small feature of size S (a fix of size S needs no approval).
- One branch per task from an up-to-date `main`: `feature/`, `fix/`, `chore/`, `docs/` +
  ClickUp task id when there is one + short slug, e.g. `feature/CU-86c1x2y-order-pull`.
- Small commits, Conventional Commits messages (`feat:`, `fix:`, `chore:`, `docs:`, `test:`).
  Release commits: `chore(release): x.y.z` (see docs/standards/git-workflow.md → Releases).
- Every change reaches `main` through a Pull Request with the template filled in, gates green,
  code-reviewer PASS and security-reviewer PASS (performance-reviewer PASS too when it ran). Agents merge only through the merge gate (small `fix:`/`docs:`/`chore:`, see
  docs/standards/git-workflow.md → Agent merge), never push to `main`,
  never force push, never run release workflows.
- Reviews: at most 2 rounds per PR. A new round starts only on a BLOCK; findings that do not
  block go to the spec's "Follow-ups" for a human to decide (docs/standards/git-workflow.md → Reviews).
- Tests (docs/standards/testing.md): only for four kinds of code: `logic` (money, stock, orders,
  what goes to or comes from a third party), `security` (each entry point refuses a request
  without its capability, nonce, signature or access level), `data` (migrations and stored
  formats of live sites) and `regression` (a bug found). Never for code copied from the patterns
  catalogue (it is tested once in dc-plugin-dev-kit; `dc-update/` is a third-party library),
  wiring, HTML output, texts or translations.
  The spec's "Tests" section names them per task; the test-engineer writes the `logic` tests only
  when the spec says so, the implementer the rest with the code.
- Specs that depend on each other are built and merged one after the other, never in parallel
  on top of an unmerged base.
- Every feature offers AI abilities (WordPress Abilities API, usable over MCP): the five common
  ones of every DC plugin (pattern DCP-020) plus the feature's own; the spec lists them,
  `docs/standards/wordpress-plugin.md` → AI agents says how. Every change of a setting is in the
  change log (DCP-019).
- Documentation is part of done: `docs/user-guide.md` (client, Greek), `docs/support-agent.md`
  (support team and AI support agents) and `docs/developer.md` are updated by the docs-writer
  agent in the same PR.
- Every spec leaves a run report in `docs/runs/` (cost, time, review rounds, what slowed us
  down), so the flow itself can be improved from evidence (`/dc-dev-team:retro`).
- Decisions taken in chat go into the spec or `docs/decisions.md`. Nothing stays only in chat.
- `docs/decisions.md` → "DC patterns" records which DC patterns this repo has, and why it
  skips the ones it skips. `/dc-dev-team:repo-update` reads it; edit a row only with a reason.

## Quality gates (must pass before a PR)

- Security sniffs (`.phpcs-security.xml`) on every PHP file the branch changed: blocking.
  Old findings in untouched files live in the baseline and are fixed when a file is touched.
- House standard (`.phpcs.xml.dist`, `composer lint`) on changed files: fix what you touched.
- Formatting of our own files (not `vendor/`, `dc-update/`, `lib/`, `includes/shared/`,
  translations) follows `.editorconfig` and `docs/standards/coding-style.md` → Formatting: write
  it that way, then one `composer lint -- <changed PHP files>` at the end. `[]` never
  `array()`. Formatting is never a repo-specific deviation.
- `composer analyse`: PHPStan (with `phpstan-baseline.neon` in adopted repos): blocking.
- `composer test`: PHPUnit + Brain Monkey: blocking.
- Dev tools live in `tools/` (install: `composer --working-dir=tools install`, binaries in
  `tools/vendor/bin/`); the `composer <script>` commands above work from the root. `vendor/` is the
  plugin's runtime code, committed and shipped: at the root only `composer install --no-dev` or
  `composer require <pkg> --update-no-dev`, never a dev install (pattern DCP-010).

## Never

- Touch a live client site, production credentials or a production third-party API.
- Commit secrets, client data, real customer records or unredacted API responses.
- Weaken a hook, a sniff, a PHPStan level or a test to get a green run. Report instead.

## Repo-specific notes

Deviations from the DC standards kept on purpose are only names that live sites depend on
(hooks, options, meta, classes, constants, JS objects, tables), each with its reason.

- Local QA site (browser checks by the browser-qa agent): http://demo-wordpress.test/ (admin at
  http://demo-wordpress.test/wp-admin/). Only a local address (`localhost`, `127.0.0.1`,
  `*.test`, `*.local`), never a client or staging site.
- **WP-CLI on the local QA site (Theo, 2026-11-30):** the phar is `C:/laragon/www/demo-wordpress/wp-cli`
  (renamed, not on the PATH). Run it from the WordPress root as `php wp-cli <command>`, e.g.
  `cd /c/laragon/www/demo-wordpress && php wp-cli option get dicha_skroutz_feed_change_log --format=json`.
  Wherever a spec, QA list or guide writes `wp <command>`, use `php wp-cli <command>` on this site.
  Restore any setting you change for a check.

- **File names (decided by Theo, 2026-11-30).** Class files are `class-dc-skroutz-feed-<thing>.php`
  holding `Dicha_Skroutz_Feed_<Thing>` (the standard says `class-xml-feed-for-skroutz-for-woocommerce-<thing>.php`).
  Existing files are never renamed and NEW files use the same scheme, so the plugin keeps one.
  `includes/dicha-skroutz-feed-create-cron.php` is the server-cron entry point that a server cron job
  may call by path: never move or rename it.
- **Names shared with the other DC feed plugins** (they work together; the commit "minor changes
  for compatibility with other DC feed plugins"): Action Scheduler group `dicha_feeds_generation`
  (hooks `dicha_skroutz_feed_generation`, `dicha_skroutz_feed_monitor`), the product-data tab
  `dicha_export_feeds_settings` and its actions `dicha_export_feeds_settings_tab_fields_inside` /
  `_after`, the upload folder `wp-content/uploads/dc-export-feeds/`, the shared menu hooks
  `digital_challenge_plugin_settings_tabs` / `digital_challenge_plugin_settings`. Never rename them.
- **Legacy names live sites store:** options `dicha_skroutz_incl_excl_mode_categories` and
  `dicha_skroutz_incl_excl_mode_tags` (no `_feed_`), product/variation meta
  `dicha_skroutz_feed_ean_barcode`, `dicha_skroutz_feed_custom_availability`,
  `dicha_skroutz_feed_price`.
  Every existing `dicha_skroutz_feed_*` filter and action is public API for developers: keep the
  names and arguments.
- **Feed output in Greek is data, not a translatable string:** the Skroutz availability values
  (`Άμεσα διαθέσιμο` and the others, `includes/class-dc-skroutz-feed-availability.php` →
  `Dicha_Skroutz_Feed_Availability::get_options()`) must stay exactly as Skroutz expects them. The Greek
  `WP_Error` messages of the data helper and creator are compared in `detect_data_errors()`:
  changing them changes behaviour, so they are not part of DCP-017.
- **Uninstall (decided by Theo, 2026-11-30):** `uninstall.php` deletes every plugin option
  (`dicha_skroutz_feed_%` and the two `dicha_skroutz_incl_excl_mode_*`) and the scheduled actions,
  and keeps the product meta and the `uploads/dc-export-feeds/` folder. No "Delete all data"
  setting.
