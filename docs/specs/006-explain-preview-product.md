# Spec 006: Explain and preview a product's feed entry (AI read abilities)

Status: draft · Size: M · Depends on: 005 (merged) · Branch: feature/006-explain-preview-product

Part 1 of 4 of the read-abilities series (plan and order in `docs/decisions.md` → "Specs 006 to 009").

## Goal
A support person or the client's AI assistant, at access level Read only, can ask about any product
or variation. "Why is it not in the Skroutz feed?" and "Why does it show this price or availability?"
come back with the reasons and where to fix each. "What will it look like in the XML?" comes back with
the entry exactly as the next generation will write it, without running a generation. The answers come
from the feed creator's own code, run for that one product. A hand-written copy of its rules could drift
from them; this cannot.

## Out of scope
- `list-setting-values`, `find-products-missing-data`, `get-generation-stats` (specs 007 to 009).
- Any write: product fields, settings (that is `update-setting`), starting a generation (Theo, spec 005).
- Feed types other than `skroutz`. The creator gets the feed type only to pass it to filters.
- Refactoring the creator (decided: never). WPML sites whose default language is not Greek work as in a
  generation (requirement 3), but they are not checked here: the local site has no WPML.
- WooCommerce log entries in `get-last-errors` (a follow-up of 005, still open).

## External API facts
- `WP_Ability::execute( $input = null )` checks the input and the permission, then runs the callback.
  Source: `wp-includes/abilities-api/class-wp-ability.php` line 1005 of the local core (WordPress
  7.2-RC3), read 2026-11-30. Registration as in spec 005 → External API facts.
- WooCommerce 11.3.1 (local), read 2026-11-30. `includes/data-stores/class-wc-product-data-store-cpt.php`:
  `include` becomes `post__in` (line 2308); `product_category_id` / `product_tag_id` become a `tax_query`
  by `term_id` with no `include_children` (lines 2389-2411), so the `true` default of
  `WP_Tax_Query` applies (`wp-includes/class-wp-tax-query.php` line 144); `visibility` `catalog` is
  `NOT IN exclude-from-catalog` (lines 2482-2500). `includes/class-wc-product-variable.php` lines 347-373:
  `get_available_variations()` skips a variation that does not exist, one that is out of stock while
  `woocommerce_hide_out_of_stock_items` is `yes`, and one that is not visible (disabled or no price;
  `class-wc-product-variation.php` line 669).
- `_prime_post_caches( $ids, $update_term_cache, $update_meta_cache )`, `get_ancestors()`: local core
  `wp-includes/post.php` line 8736 and `wp-includes/taxonomy.php` line 5163, read 2026-11-30.
- WPML `wpml_switch_language` opens a language scope, and only `null` closes it:
  https://wpml.org/wpml-hook/wpml_switch_language/ (checked 2026-11-30). The creator switches with
  `SitePress::switch_lang( 'el', false )` instead. How to undo that switch is UNVERIFIED.
- RightPress `rp_wcdpd_request_is_product_feed`: UNVERIFIED (third party). The creator already uses it,
  and the preview uses it the same way.

## Requirements
Creator (`admin/class-dc-skroutz-feed-creator.php`)
1. The creator gains exactly one public method, `preview_product()`, with its docblock. No existing line
   changes: `git diff main -- admin/class-dc-skroutz-feed-creator.php` shows only added lines. The method:
   a. empties `products_for_export` and `products_with_errors`, then calls `init_options()`,
      `init_data_helper()` and `setup_wc_attributes_list()`;
   b. adds a closure to `dicha_skroutz_feed_product_query_args` at priority `PHP_INT_MAX`. The closure
      sets `include` to `[ $product_id ]` when the args have no non-empty `include`, or when the id is
      in that list (compared as ints). Otherwise it sets `include` to `[ 0 ]`;
   c. sets `in_query` to whether `collect_products_for_export()` returns the id (compared as ints);
   d. only when `in_query` is true: adds `rp_wcdpd_request_is_product_feed` → `__return_true` as
      `run_generation()` does, then calls `build_product_export_data()`;
   e. removes both filters in a `finally`, so they are also removed when the build throws;
   f. returns `[ 'in_query' => bool, 'nodes' => products_for_export, 'errors' => products_with_errors ]`.
      The node arrays are exactly what `saveXML()` would receive, and the `WP_Error` values are left as
      they are;
   g. never takes the generation lock, never calls `saveXML()` or `write_logs()`, writes no option,
      file or log, and prints nothing.
2. The generation does not change. The feed generated on the local site equals
   `.git/dc-feed-baseline-skroutz.xml` except for the `<created_at>` line, both before and after preview
   calls (acceptance criteria).
3. A preview runs the same filters as a generation (all `dicha_skroutz_feed_*` of the creator and the
   data helper, and the WPML switch to `el`), for one product. On a WPML site whose default language is
   not Greek, the request stays switched to `el` after the call, as a generation does. For that reason,
   requirement 12 reads the product checks before it calls the preview.

Entry (`Dicha_Skroutz_Feed_Product_Entry`)
4. `for_product( int $product_id )` works as follows:
   - The id is not a `WC_Product`, or it is a variation without a parent: `WP_Error`
     `dicha_skroutz_feed_product_not_found`, status 404.
   - A variation is resolved to its parent: `product_id` is the id asked for, `parent_id` the parent.
   - The product (or the parent) is neither simple nor variable: `in_query` and `in_feed` false, no
     entries, and the creator is not called.
   - A variable product with more than `MAX_VARIATIONS` (1000) children (`get_children()`): `WP_Error`
     `dicha_skroutz_feed_product_too_large`, status 422, and the creator is not called.
   - Otherwise the children are primed with `_prime_post_caches( $chunk, false, true )` in chunks of 200.
     Then `preview_product()` runs for the simple or parent id, on `new Dicha_Skroutz_Feed_Creator( 'skroutz' )`
     or on the creator given to the constructor.
5. The result has `product_id`, `parent_id` (int or null), `type`, `name`, `in_query`, `in_feed`,
   `entries`, `skipped`, `truncated`, `feed_type` (`skroutz`), `computed_at` (ISO 8601 UTC) and
   `last_generation` (`dicha_skroutz_feed_last_run` as ISO 8601 UTC, or null).
   - Simple or variable product asked: `entries` is every node of the product.
   - Variation asked: `entries` is only the node whose `id` equals the variation id, or the node one of
     whose `variations[].variationid` does. `in_feed` is true when there is such a node.
   - `skipped` is every error item of the product: `{ id, name, errors: [ { feed_code, code, message } ] }`.
     `code` and the English `message` come from the table in requirement 7. An unknown `feed_code` gets
     the code `node_error` and the `WP_Error`'s own message.
   - At most 50 entries, 200 variations per entry and 50 skipped items. `truncated` is true when any of
     these was cut.
6. `format_node( array $node )` (public static) writes a node as `xmlProcess()` writes it. Scalars become
   strings; the characters `\x00-\x08\x0B\x0C\x0E-\x1F\x7F` become spaces; values are trimmed; `''` is
   left out. `additional_imageurl` is a list of strings, treated the same way. `variations` is a list of
   variation arrays, treated the same way. The key order stays. `description` is cut to 1000 characters
   and then gets `description_truncated` true.
7. The reason codes, a contract (tested). `where` is `product` (the edit screen of the simple or parent
   product), `settings` (the plugin's page) or `developer` (null; the message names the filter).

   | Code | When | Where |
   |---|---|---|
   | `type_not_supported` | neither simple nor variable | product |
   | `not_published` · `hidden_from_catalog` · `password_protected` · `virtual` · `downloadable` | product checks of requirement 8 | product |
   | `out_of_stock` | stock status `outofstock` | product |
   | `backorder_excluded` | `onbackorder` while "include backorders" is off; feed code `10-2` | settings |
   | `category_filter` · `tag_filter` | requirement 8 | settings |
   | `excluded_by_query_filter` | the query left it out, and every check of requirement 8 passes | developer (`dicha_skroutz_feed_product_query_args`) |
   | `excluded_by_product_filter` | in the query, but no node and no error item | developer (`dicha_skroutz_feed_exclude_product_from_xml`) |
   | `variation_out_of_stock` | feed code `10-1`, or variation check `variation_stock` | product |
   | `variation_excluded_by_filter` | feed code `10-4`, or check `variation_filter` | developer (`dicha_skroutz_feed_exclude_variation_from_xml`) |
   | `invalid_availability` · `availability_hidden` | feed codes `20` · `60` (value "hide from XML") | product, or settings when the value comes from the default setting |
   | `price_not_positive` · `no_image` · `no_category` | feed codes `30` · `40` · `50` | product |
   | `no_exportable_variations` · `all_size_variations_skipped` · `variation_data_error` | feed codes `80-1` · `80-2` · `80-3` | product |
   | `variation_disabled` · `variation_no_price` · `variation_any_size_or_color` | checks of requirement 9 | product |
   | `variation_not_located` | variation asked, parent in the feed, and none of the above | product |

Checks (`Dicha_Skroutz_Feed_Product_Checks`). These read the stored settings with `get_option()` and
the creator's defaults. The creator's verdict decides in or out; the checks only explain it.
8. `product_checks( WC_Product $product )` returns, in this order, `{ id, pass, detail }`. The `detail`
   names the value that decided (terms with name and id):
   - `type`: simple or variable.
   - `status`: publish.
   - `catalog_visibility`: `visible` or `catalog`.
   - `password`: none.
   - `virtual`: false.
   - `downloadable`: false.
   - `stock_status`: `instock`, or `onbackorder` too when `wc_string_to_bool( dicha_skroutz_feed_include_backorders )`.
   - `category_filter`: `dicha_skroutz_feed_filter_categories` is empty → pass. In include mode
     (`wc_string_to_bool( dicha_skroutz_incl_excl_mode_categories )`) it passes when one of the
     product's categories, or one of their ancestors (`get_ancestors()`), is selected. In exclude mode it
     fails in that case.
   - `tag_filter`: the same for tags, direct tags only.

   A failing check maps to the code of requirement 7 that has the same name (`status` → `not_published`,
   `catalog_visibility` → `hidden_from_catalog`, `password` → `password_protected`, `type` →
   `type_not_supported`, `stock_status` → `out_of_stock` or `backorder_excluded`).
9. `variation_checks( WC_Product_Variation $variation, WC_Product_Variable $parent )` returns:
   - `variation_status`: publish.
   - `variation_price`: not `''`.
   - `variation_stock`: in stock, or on backorder when backorders are included.
   - `variation_any_value`: no empty value for an attribute of the size or colour settings (`pa_`-prefixed).
   - `variation_filter`: `apply_filters( 'dicha_skroutz_feed_exclude_variation_from_xml', false, $variation, $parent, 'skroutz' )` is false.

   They map to `variation_disabled`, `variation_no_price`, `variation_out_of_stock`,
   `variation_any_size_or_color` and `variation_excluded_by_filter`.
10. `price( WC_Product $product )` returns `{ source, skroutz_price, global_markup, shop_price, computed }`.
    It follows the if-chain of `skroutz_get_price()` without its filter: `skroutz_price` (meta
    `dicha_skroutz_feed_price` > 0), then `global_markup`, then `shop_price`
    (`wc_get_price_including_tax()`). All amounts are strings from `wc_format_decimal( $x, 2, true )`, or
    null when not used.
11. `availability( WC_Product $product )` returns `{ source, value, text, hidden, valid }`. The source is
    `product`, then `parent`, then `default_setting`, as in `skroutz_get_availability()`. `text` comes
    from `Dicha_Skroutz_Feed_Availability::get_options()`, or is null. `hidden` is true for value `5`.

Explainer (`Dicha_Skroutz_Feed_Product_Explainer`)
12. `explain( int $product_id )` runs the checks (requirements 8 to 11) first and the entry
    (requirement 4) after them. It returns:
    - the entry's ids, `type`, `name`, `in_feed`, `last_generation`, and `edit_url`;
    - `verdict`: `in_feed`, `not_in_feed`, or `partly_in_feed` (a variable product asked, with entries and
      skipped items both);
    - `reasons` (at most 30) and `checks` (product checks, plus variation checks for a variation);
    - `price`: requirement 10, plus `feed_price` and `changed_by_filter`;
    - `availability`: requirement 11, plus `feed_availability`;
    - `feed_quantity`;
    - `changed_since_last_generation`: the `date_modified` of the product asked is after the last run.

    `feed_*` are the values of the node asked for (for a variation in a size group, its `variations[]`
    item), or null. `changed_by_filter` is true when `feed_price` and `computed` both exist and differ:
    a filter or a pricing plugin changed the price.
13. `reasons` are `{ code, feed_code, message, fix, where }`, in this order:
    1. Not in the query: the failing product checks. If none fails: `excluded_by_query_filter`.
    2. In the query, with no node and no error item: `excluded_by_product_filter`.
    3. The skipped items. For a variation, only the items keyed by its id. For a product, every distinct
       code once, with `count`.
    4. A variation not in the feed: its failing checks. If there are none and no item: `variation_not_located`.

    A product in the feed with nothing skipped has `reasons` `[]`.

Abilities
14. `Dicha_Skroutz_Feed_Product_Abilities::definitions()` returns `explain-product` and
    `preview-product-entry` in the template's custom shape:
    - level `read`, `readonly` true;
    - plain English `label` and `description` (the description says the values are computed now, and the
      file changes only at the next generation);
    - `input_schema` `{ product_id: integer, minimum 1 }`, required, `additionalProperties` false;
    - `output_schema` with the top-level fields of requirements 5 and 12;
    - `permission` `[ __CLASS__, 'can_read' ]`, which is `current_user_can( Dicha_Skroutz_Feed_Settings::CAPABILITY )`
      (`manage_options`);
    - `execute`: `explain()` / `preview()`, which call `absint()` on `product_id` and then the explainer
      or the entry.

    It reads no access level (DCP-020).
15. `Dicha_Skroutz_Feed_Abilities::custom_definitions()` returns `( new Dicha_Skroutz_Feed_Product_Abilities() )->definitions();`.
    It is the only change to the template file. Registration by level, the level check at call time and
    the 60-a-minute read limit stay the template's.
16. `load_dependencies()` `require_once`s the four new files after the abilities class.
17. `README.txt` changelog: "Feature: AI assistants with Read only access can explain why a product or
    variation is or is not in the feed (with its price and availability), and show its XML entry without
    generating the feed."
18. Docs (docs-writer, same PR):
    - `docs/support-agent.md`: the two abilities, the codes of requirement 7, "computed now", and the
      cap of 1000 variations;
    - `docs/developer.md`: `preview_product()`, and that the filters also run during a preview;
    - `docs/user-guide.md`: one short Greek paragraph.

## Interfaces
- `admin/class-dc-skroutz-feed-creator.php` → `Dicha_Skroutz_Feed_Creator::preview_product( int $product_id ): array`
  (requirement 1).
- `includes/class-dc-skroutz-feed-product-entry.php` → `Dicha_Skroutz_Feed_Product_Entry`:
  `const MAX_VARIATIONS = 1000`, `__construct( ?Dicha_Skroutz_Feed_Creator $creator = null )`,
  `for_product( int $product_id )` (array or `WP_Error`),
  `public static format_node( array $node ): array`,
  `public static feed_code_reason( string $feed_code ): array` (`[ 'code' => ..., 'message' => ... ]`, requirement 7).
- `includes/class-dc-skroutz-feed-product-checks.php` → `Dicha_Skroutz_Feed_Product_Checks`:
  `product_checks( WC_Product $product ): array`,
  `variation_checks( WC_Product_Variation $variation, WC_Product_Variable $parent ): array`,
  `price( WC_Product $product ): array`, `availability( WC_Product $product ): array`.
- `includes/class-dc-skroutz-feed-product-explainer.php` → `Dicha_Skroutz_Feed_Product_Explainer`:
  `__construct( ?Dicha_Skroutz_Feed_Product_Entry $entry = null, ?Dicha_Skroutz_Feed_Product_Checks $checks = null )`,
  `explain( int $product_id )` (array or `WP_Error`).
- `includes/class-dc-skroutz-feed-product-abilities.php` → `Dicha_Skroutz_Feed_Product_Abilities`:
  `definitions(): array`, `public static can_read(): bool`, `explain( array $input )`,
  `preview( array $input )` (array or `WP_Error`).
- `includes/class-dc-skroutz-feed-abilities.php` → `custom_definitions()` body only.
- Abilities `xml-feed-for-skroutz-for-woocommerce/explain-product` and `/preview-product-entry`. Error codes
  `dicha_skroutz_feed_product_not_found` (404) and `dicha_skroutz_feed_product_too_large` (422). Reason
  codes of requirement 7.
- `tests/manual/preview-matches-feed.php`: a WP-CLI `eval-file` QA script, not a unit test. It reads the
  generated feed, runs `for_product()` on every published simple or variable product (at most 500), and
  prints `OK <n>` or each difference. Every `<product>` and its fields must equal an entry, and every
  entry must be in the feed.
- No new option, table, hook or Action Scheduler action. Classes stay under 400 lines each.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | logic: the query args carry `include` `[id]` (a third-party `include` without the id gives `[0]`); an id the query does not return gives `in_query` false, no nodes and no `wc_get_product()`; a simple product gives one node keyed by its id with the keys of `get_simple_product_data()`; price 0 gives an error item with code `30` and no node; no filter of the preview stays added, also after an exception; no lock query, no `update_option()`, no `wc_get_logger()`, no output; a second call on the same instance does not carry the first one's nodes | `CreatorPreviewTest` (fake WooCommerce product classes in `tests/support/class-fake-wc-products.php`, loaded only when the real classes are missing) |
| 2 | logic: `format_node()` (control characters, trim, empty values left out, the image list, nested variations, 1000-character cut); a variation located by `id` and by `variationid`; the caps and `truncated`; not found; 1001 children are refused without calling the creator; a grouped product skips the creator; the feed-code table | `ProductEntryTest` |
| 3 | logic: each product check passing and failing; a category through an ancestor; exclude mode; backorders on and off; the variation checks; the three price sources (shop 10.00 with markup `12.5` → `11.25`); availability from product, parent and default; `5` hidden; an unknown value invalid | `ProductChecksTest` |
| 4 | logic: the order of requirement 13 with fake entry and checks; `excluded_by_query_filter`; `excluded_by_product_filter`; distinct codes with `count`; variation reasons and `variation_not_located`; `partly_in_feed`; `changed_by_filter`; `changed_since_last_generation`; `where` per code | `ProductExplainerTest` |
| 5 | security: `can_read()` is false without `manage_options`; at level `off` neither ability is registered; at `read` both are registered with level `read` and `readonly` true | `ProductAbilitiesTest` |

test-engineer: yes, for `CreatorPreviewTest` and `ProductExplainerTest` only, before task 1. The creator
method is the one place that could reach the generation, and the explanation is what support tells a
client about price and stock, so both get a check from a second writer. The implementer writes the other
three after the code. The strongest check of "equals the feed" is the QA script, which the implementer
runs on the local site.

## Acceptance criteria
Run on the local site from `C:/laragon/www/demo-wordpress` with `php wp-cli` (AGENTS.md). Restore
anything you change.
- [ ] `git diff main -- admin/class-dc-skroutz-feed-creator.php | grep '^-' | grep -v '^---'` prints
      nothing. The only diff in `includes/class-dc-skroutz-feed-abilities.php` is the body of
      `custom_definitions()`.
- [ ] Feed unchanged: run `php wp-cli dicha-skroutz-xml generate`, then
      `diff <(grep -v '<created_at>' wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/.git/dc-feed-baseline-skroutz.xml) <(grep -v '<created_at>' wp-content/uploads/dc-export-feeds/skroutz.xml)`.
      It prints nothing after task 1 and after task 5. If it differs, generate on `main` the same way to
      tell a data change from a code change, and report it. Never overwrite the baseline.
- [ ] After the checks below call the abilities on 370, 776, 787, 979, 980 and 50, the
      `dicha_skroutz_feed_last_run` value and `stat -c %Y` of the feed file are what they were before
      the calls, and the diff above still prints nothing.
- [ ] `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/preview-matches-feed.php`,
      run right after a generation, prints `OK 6`.
- [ ] The five test classes and `composer check` are green.
- [ ] At Off (set on the AI assistant page by a person),
      `php wp-cli --user=<admin> eval 'var_dump( wp_get_ability( "xml-feed-for-skroutz-for-woocommerce/explain-product" ) );'`
      prints `NULL`. At Read only, both abilities exist, and `->execute( [ "product_id" => 370 ] )`
      returns an array.
- [ ] `explain-product` gives:
      - 370: `verdict` `in_feed`, `reasons` `[]`, and `price.feed_price` equal to its `<price_with_vat>` in the feed;
      - 979: `not_in_feed` with `virtual`;
      - 50: `backorder_excluded` with `where` the settings page;
      - 980: `no_image` with `feed_code` `40`;
      - 743 (draft): `not_published` with `where` its edit screen;
      - 787: `in_feed`.
- [ ] `preview-product-entry`:
      - 776 gives the entries `776-21` and `776-22`;
      - 786 gives only the entry of 784, whose `variations` hold 786;
      - 999999 gives `dicha_skroutz_feed_product_not_found`.

## Tasks
1. Creator preview method (requirements 1 to 3). Files: `admin/class-dc-skroutz-feed-creator.php`,
   `tests/support/class-fake-wc-products.php` (written by the test-engineer). Tests: `CreatorPreviewTest`.
   Then the feed diff check.
2. Product entry and the QA script (requirements 4 to 7, and 16 for this file). Files:
   `includes/class-dc-skroutz-feed-product-entry.php`, `includes/class-dc-skroutz-feed.php`,
   `tests/manual/preview-matches-feed.php`, `tests/unit/ProductEntryTest.php`. Tests: `ProductEntryTest`.
3. Product checks (requirements 8 to 11). Files: `includes/class-dc-skroutz-feed-product-checks.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/unit/ProductChecksTest.php`. Tests: `ProductChecksTest`.
4. Explainer (requirements 12 and 13). Files: `includes/class-dc-skroutz-feed-product-explainer.php`,
   `includes/class-dc-skroutz-feed.php`. Tests: `ProductExplainerTest`.
5. Abilities (requirements 14 to 17). The custom ability class follows the shape of
   `Dc_Custom_Availability_Min_Qty_Ability` (`Digital-Challenge/dc-custom-availability`,
   `includes/class-dc-custom-availability-min-qty-ability.php`), with DCP-020's rules for custom
   abilities. Files: `includes/class-dc-skroutz-feed-product-abilities.php`,
   `includes/class-dc-skroutz-feed-abilities.php`, `includes/class-dc-skroutz-feed.php`, `README.txt`,
   `tests/unit/ProductAbilitiesTest.php`. Tests: `ProductAbilitiesTest`. Then the acceptance criteria.

## WooCommerce compatibility
- HPOS: not affected (no order data). Block checkout: not affected.

## Performance budget
Target: 50,000 products, 250,000 variations (5 per product on average), 5,000 terms, shared hosting
without object cache, 128 MB and 30 s per web request.
- No ability scans the catalogue: each call works on one product. A variation is computed together with
  its parent, because the parent's groups decide its node. The QA script scans at most 500 products,
  and only on the local site.
- Simple product, `explain-product`: the checks use about 10 queries (product, terms, the
  `product_cat_children` option for ancestors). The preview runs two id queries bounded by `post__in`
  (at most one row each) plus the data helper's getters for one product, about 20 queries (category
  tree, attachment URLs, tax rates, brand and attribute terms). Under 50 queries and about 0.3 s.
- Variable product with V children: one `get_children()`, then `ceil( V / 200 )` × 2 priming queries
  (posts, meta). After that, `get_available_variations()` loads each variation from the primed caches,
  at most about 2 uncached queries each, and `get_term_by()` runs once per distinct attribute term.
  For V = 5 (the average): under 0.5 s. For V = 1000 (the cap): about 2,000 queries, 2 to 4 s, and
  about 25 MB for the variation objects. Over 1000 children the call is refused before any of this
  runs (`dicha_skroutz_feed_product_too_large`).
- Output is bounded: 50 entries, 200 variations per entry, 50 skipped items, 30 reasons, and
  descriptions of 1000 characters. About 100 KB at most.
- The creator's `flush_runtime_cache()` empties the runtime cache at the end of the preview. The
  explainer has read its checks before that, so nothing is loaded twice.
- Calls are bounded per user by the template: 60 reads a minute, so the worst case is 60 × 4 s, one
  after the other.
- Storefront and other admin requests: only four class files are loaded, with no hooks and no queries.
  Nothing is written.
- No external API (Skroutz and BestPrice fetch the file themselves), so there is no rate-limit
  arithmetic and no sync time. The generation itself does not change (one action, a deviation Theo
  accepted on 2026-11-30).

## Security notes
- New surface: two abilities over the Abilities API (REST `wp-abilities/v1`, the MCP adapter), only at
  access level Read only or above. Permission is `manage_options`
  (`Dicha_Skroutz_Feed_Settings::CAPABILITY`, the plugin page's capability, Theo's choice). The template
  checks the level again at call time and rate-limits to 60 reads a minute per user. REST
  authentication (cookie with nonce, or application passwords) is WordPress core's.
- Input: one integer, `minimum` 1 in the schema and `absint()` in `execute`. An id of any other post
  type gives `dicha_skroutz_feed_product_not_found`. Drafts and private products can be explained:
  someone with `manage_options` sees them anyway.
- Output: product data that the product screen shows to the same capability, edit URLs and settings
  values. No customer data and no secrets (the plugin has none). Nothing is written: no option, file,
  log or lock (requirement 1g, acceptance criteria). The only writes are the template's rate-limit
  transients.
- Heavy work is reachable only by `manage_options` above Off, capped at 1000 variations and
  rate-limited.
- Developer filters run once for the product in an ability request (requirement 3). A client filter with
  side effects would run then too (open question 2).
- Human-only, as before: product fields, the access level, starting a generation.

## AI abilities (MCP)
- Common five: no change. No new check in `get-status`, no new area in `get-last-errors`, no registry
  entry.
- Custom, both read only, level `read`, capability `manage_options`, annotations `readonly` and
  `idempotent`:
  - `explain-product`. Input `product_id` (product or variation). Output: requirement 12. Answers
    "why is X not in the feed, or in it with another price or availability", with what to fix and where.
  - `preview-product-entry`. Input `product_id`. Output: requirement 5. Answers "how will X look in the
    XML": the fields as the generation writes them, computed now.
- No write ability: per-product fields stay human-only (spec 005), and a generation never starts from an
  assistant.

## Browser check
Not needed: there is no screen. The access level for the registration check is set by a person on
Digital Challenge → AI assistant, because WP-CLI cannot raise it (spec 005 guard). Put it back to
Off at the end.

## Open questions
1. Cap of 1000 variations per product (over it the call is refused). Recommended: 1000. The average is
   5 per product, and 1000 stays near 25 MB and 4 s. With no cap, a 5,000-variation product can time out
   the request.
2. Developer filters run during a preview, once per call and outside a generation. Recommended: accept,
   and document it in `docs/developer.md`. Only the same filters give the same values as the feed, and a
   feed filter with side effects is unlikely.
3. test-engineer for `CreatorPreviewTest` and `ProductExplainerTest` only. Recommended: yes (the reasons
   are under Tests).
4. Description in the preview cut at 1000 characters. Recommended: yes. Full descriptions can be tens of
   KB, and the assistant only needs to see what starts the field.

## Follow-ups
- (from 005, still open) WooCommerce log entries of the creator in `get-last-errors`.
- Spec 009 needs Theo's yes on a write path in the generation (`docs/decisions.md` → "Specs 006 to 009").

Next: spec 007 (`list-setting-values`), after this one is merged, in a new session from the updated `main`.
