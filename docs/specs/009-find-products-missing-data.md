# Spec 009: Find the feed's products with missing data (AI read ability)

Status: draft · Size: M · Depends on: 007 and 008 (both merged) · Branch: feature/009-find-products-missing-data

Plan: `docs/decisions.md` → "Specs 006 to 009" (the 008 row there is this ability) and "Spec 007"
(it reuses `check_node()` and `image_sizes()`). Numbering (Theo, 2026-12-03): 009 is this spec, 010
`get-generation-stats`, 011 `list-setting-values`.

## Goal
An assistant at access level Read only can ask "which products of my Skroutz feed have no EAN, image,
category, price or manufacturer?" and get the answer page by page: per product the gaps, the entry
ids, whether the gap keeps it out of the feed, and the edit link. The values come from the creator's
own build, run on a bounded window of products (no generation, nothing written), so the answer
equals the feed. The same 007 rules can also flag invalid values (an EAN `fgdshgdfsd`) on request.

## Out of scope
- Other gaps (MPN, description, availability, stock, "Any" variations, filters): `explain-product`
  explains them per product. Products the feed leaves out for another reason are not listed.
- A whole-catalogue report in one call or in the background (Action Scheduler job, stored report).
- Any write: product fields stay human-only (spec 005). A generation never starts.
- A product left out by an error (no image, no category, price 0) shows only those errors: the
  creator builds no node for it, so its EAN or manufacturer are not checked until the error is fixed.
- WPML sites whose default language is not Greek: they work as a preview does (006 requirement 3),
  not checked here.

## External API facts
No external API. WordPress and WooCommerce internals, local core 7.2-RC4 and WooCommerce 11.3.1, read
2026-12-03:
- `wp_posts` has `PRIMARY (ID)`, `KEY type_status_date (post_type,post_status,post_date,ID)` and
  `KEY post_parent (post_parent)` (`wp-admin/includes/schema.php` lines 185-186).
- `WC_Product_Variable::get_available_variations()` (`includes/class-wc-product-variable.php`
  lines 346-372) skips a variation that is not visible; `variation_is_visible()`
  (`class-wc-product-variation.php` line 679) is `publish` and `'' !== get_price()`. So a published
  variation without a price is left out of the feed with no error item.
- `WC_Product_Variation::get_image_id( 'view' )` falls back to the parent's image (same file, line 440).
- `WC_Product_Variable_Data_Store_CPT::read_children()` (line 178): children are `publish` and
  `private`, visible ones `publish`.
- `WC_Data_Store_WP::read_meta()` reads `$wpdb` directly (line 86): about one query per product or
  variation that cannot be primed (measured in 006: 1,126 queries for 1000 variations).
- `WC_Product_Factory::get_product_type( $id )` (`includes/class-wc-product-factory.php` line 107).
- `_prime_post_caches()` and `wp_cache_supports()`: as spec 006 → External API facts.

## Requirements
Creator (`admin/class-dc-skroutz-feed-creator.php`)
1. One new public method `preview_products( array $product_ids )`, with its docblock, and nothing else:
   `git diff main -- admin/class-dc-skroutz-feed-creator.php` shows only added lines. It works as
   `preview_product()` (006 requirement 1: step 0 `preview_unavailable()`, `find_max_memory_limit()`,
   a to g) with these differences:
   - The ids are cast to int, kept above 0 and unique. None left: it returns
     `[ 'in_query' => [], 'nodes' => [], 'errors' => [] ]` and runs no query.
   - The closure on `dicha_skroutz_feed_product_query_args` (priority `PHP_INT_MAX`) sets `include` to
     the ids, or, when the args already have a non-empty `include`, to the ids also in it (as ints);
     `[ 0 ]` when none is.
   - `in_query` is the list (ints, ascending) of the asked ids that `collect_products_for_export()`
     returns. The build runs only when it is not empty.
2. The generation does not change: the feed generated on the local site equals
   `.git/dc-feed-baseline-skroutz.xml` except for `<created_at>`, before and after scans.

Window (`Dicha_Skroutz_Feed_Scan_Window`)
3. `candidates( int $after_id, int $limit )`: one query, `$wpdb->prepare()`:
   `SELECT ID FROM {posts} WHERE post_type = 'product' AND post_status = 'publish' AND ID > %d ORDER BY ID ASC LIMIT %d`.
   Returns ints. The creator's query decides later which of them are in the feed.
4. `child_counts( array $parent_ids )`: published `product_variation` rows per `post_parent`, one
   `GROUP BY post_parent` query with one `%d` placeholder per id; `[]` and no query for no ids.
   `children( array $parent_ids )`: `child id => parent id` of the published variations, ascending,
   same `WHERE`, one query.
5. `select( array $candidates, array $child_counts, bool $more )` (static, pure) walks the candidates
   in order, with `items` = products + their children:
   - more than `MAX_VARIATIONS` (1000) children: added to `too_large`, not built, passed;
   - else, when `build` is not empty and `items + 1 + children > MAX_ITEMS` (500): the window ends
     before it;
   - else added to `build`.

   Returns `{ build, too_large, next_cursor }`. `next_cursor` is the last candidate added to
   `build` or `too_large` when the window ended early or `$more` is true (the query returned `limit`
   rows); otherwise null. The first candidate that is not too large is always built.
6. `prime( array $product_ids, array $child_ids )`: `_prime_post_caches( $chunk, true, true )` in
   chunks of `PRIME_CHUNK` (200) for the products, then for the children. Returns the image ids read
   from the primed meta (no query): `_thumbnail_id` of each product and child, the ids of each
   product's `_product_image_gallery`, as ints, above 0, unique.

Scan (`Dicha_Skroutz_Feed_Missing_Data`)
7. `scan( int $after_id, int $limit, array $fields, bool $include_invalid )`:
   1. `$after_id` below 0 becomes 0; `$limit` is clamped to 1..`MAX_LIMIT` (100); `$fields` keeps
      the values of `FIELDS` (`ean`, `image`, `category`, `price`, `manufacturer`) in that order, and
      none left means all five.
   2. `Dicha_Skroutz_Feed_Creator::preview_unavailable()` is returned unchanged before any query.
   3. Window: requirements 3 to 6, then `Dicha_Skroutz_Feed_Node_Warnings::image_sizes()` on the image
      ids, then, still before the creator (whose build flushes the runtime cache), for each built
      product its `post_title` (`get_post_field( 'post_title', $id, 'raw' )`) and
      `WC_Product_Factory::get_product_type()`, and the children whose stored `_price`
      (`get_post_meta( $id, '_price', true )`) is `''` ("no price").
   4. `preview_products( build )` on the creator given to the constructor, or a new
      `Dicha_Skroutz_Feed_Creator( 'skroutz' )`. Its `WP_Error` is returned unchanged.
   5. Returns the result of requirement 10.
8. `problems( array $preview, array $owners, array $no_price, array $image_sizes, array $fields, bool $include_invalid )`
   (pure) returns `{ by_product: product id => groups, unmatched: int }`. `$owners` maps each built
   product to itself and each child to its parent. A key belongs to the product found by: the part of
   the key before the first `-`, as an int, in `$owners`. Error items, nodes and keys that match none
   count in `unmatched` (only a developer filter on the ids can cause it). Only products in
   `$preview['in_query']` get groups. Hits, in this order:
   - Each node (`check_node( $node, $image_sizes )`), hits whose `field` maps to an asked field:
     `ean` and `variations.ean` → ean; `image` → image; `category` → category; `price_with_vat`
     and `variations.price_with_vat` → price; `manufacturer` → manufacturer. A `*.required` rule
     gives code `missing`; any other rule gives `invalid`, only with `$include_invalid`.
     `in_feed` true, `rule` and `section` the hit's.
   - A node whose `manufacturer`, read as the XML writes it (007 requirement 6), is exactly `OEM`
     (the data helper's fallback when no manufacturer attribute has a value): code
     `manufacturer_fallback`, `value` `OEM`, `in_feed` true.
   - Each `WP_Error` of each error item with code `30`, `40` or `50`: field price, image or category,
     code `missing`, `feed_code` the code, `in_feed` false, `id` the item key. Other codes are ignored.
   - Each `$no_price` variation whose parent has at least one node or error item: field price, code
     `missing`, `in_feed` false, `id` the variation id.

   `rule` is null and `section` the field's (`ean`, `image_link`, `category_name`, `price`,
   `manufacturer`) when no `check_node()` hit gave them; `feed_code` is null except for error items.
9. Groups: hits of one product with the same `field`, `code`, `rule`, `feed_code` and `in_feed`, in
   first-hit order: `{ field, code, section, rule, feed_code, in_feed, count, ids, value }`. `count`
   the hits; `ids` the first `Dicha_Skroutz_Feed_Node_Warnings::MAX_IDS` (10) distinct ids, as
   strings; `value` the first hit's (null for `missing`). Bounded by the rule table: at most 10 groups
   per product, 22 with `$include_invalid`.
10. The result of `scan()` (Interfaces has the example):
    - `products`: one row per product in `in_query` with at least one group, ascending id:
      `{ product_id, name, type, edit_url, in_feed, problems }`;
    - `counts`: per asked field, the rows with at least one group of that field;
    - `scanned`: `{ products, in_feed_query, variations, too_large, unmatched }`;
    - `fields`, `include_invalid`, `after_id`, `next_cursor`, `done` (`next_cursor` is null),
      `computed_at` (ISO 8601 UTC), `last_generation` (as 006).
11. Nothing is written: no option, file, log, lock or meta (only the template's rate-limit transients).

`Dicha_Skroutz_Feed_Node_Warnings`
12. F-UP-007-5: in `check_node()` and `check_fields()` each `$hits = array_merge( $hits, $x )` in a
    loop becomes `array_push( $hits, ...$x )`. Output identical; `NodeWarningsTest` unchanged and green.

Ability
13. `Dicha_Skroutz_Feed_Missing_Data_Abilities::definitions()` returns `find-products-missing-data`:
    level `read`, `readonly` true, `permission` `[ 'Dicha_Skroutz_Feed_Product_Abilities', 'can_read' ]`,
    `capabilities` `[ Dicha_Skroutz_Feed_Settings::CAPABILITY ]`, execute `find()`. Input: `after_id`
    (integer, minimum 0, default 0), `limit` (integer, 1 to 100, default 50), `fields` (array of the
    five enum values, `uniqueItems`, `maxItems` 5, default `[]`), `include_invalid` (boolean, default
    false); nothing required, `additionalProperties` false, object `default` `[]`. Output schema: the
    top-level fields of requirement 10. `find()` passes the four inputs (defaults when missing) to `scan()`.
    Label "Find products with missing feed data". Description, exactly: "Lists the products of the
    Skroutz/BestPrice feed that lack an EAN, image, category, price or manufacturer, a window of
    products per call: pass next_cursor as after_id until done is true. Each product lists its problems
    grouped by field and code: missing (empty in its entry, or the entry is left out of the feed:
    in_feed false, feed_code 30, 40 or 50, or a variation without a price), manufacturer_fallback (OEM
    was sent because no manufacturer attribute has a value) and, with include_invalid, invalid (the
    value breaks an objective Skroutz rule; rule and section point to get-skroutz-feed-rules).
    Products the feed leaves out for other reasons are not listed: explain-product tells why. The
    values are computed now; the feed file changes only at the next generation."
14. `custom_definitions()` returns the union of the product, rules and missing-data definitions; its
    only change. `load_dependencies()` requires the three new files after
    `class-dc-skroutz-feed-rules-abilities.php`.
15. `README.txt` → Changelog → Unreleased: "Feature: AI assistants can list, page by page, the products
    of the feed that lack an EAN, image, category, price or manufacturer."
16. Docs (docs-writer, same PR): `docs/support-agent.md` (the ability, the codes, paging, `too_large`
    → `explain-product` also refuses over 1000 variations, why a skipped product shows only its
    error); `docs/developer.md` (`preview_products()`, the window rules and constants, that the
    developer filters run during a scan); `docs/user-guide.md` (one short Greek paragraph).

## Interfaces
- `admin/class-dc-skroutz-feed-creator.php` → `Dicha_Skroutz_Feed_Creator::preview_products( array $product_ids )`,
  no return type, `@return array|WP_Error`: `{ in_query: int[], nodes: array, errors: array }` (keys as
  the generation keys them), or `dicha_skroutz_feed_preview_unavailable` (503).
- `includes/class-dc-skroutz-feed-scan-window.php` → `Dicha_Skroutz_Feed_Scan_Window`:
  `const MAX_LIMIT = 100`, `DEFAULT_LIMIT = 50`, `MAX_ITEMS = 500`, `MAX_VARIATIONS = 1000`,
  `PRIME_CHUNK = 200`; `candidates( int $after_id, int $limit ): array`, `child_counts( array $parent_ids ): array`,
  `children( array $parent_ids ): array`, `public static select( array $candidates, array $child_counts, bool $more ): array`,
  `prime( array $product_ids, array $child_ids ): array`.
  `select()` example: `{ "build": [776, 784], "too_large": [790], "next_cursor": 790 }`: `build` ids
  the creator builds now; `too_large` ids with over 1000 published variations, passed unchecked;
  `next_cursor` the last id read, null when the catalogue is done.
- `includes/class-dc-skroutz-feed-missing-data.php` → `Dicha_Skroutz_Feed_Missing_Data`:
  `const FIELDS = [ 'ean', 'image', 'category', 'price', 'manufacturer' ]`,
  `__construct( ?Dicha_Skroutz_Feed_Scan_Window $window = null, ?Dicha_Skroutz_Feed_Creator $creator = null )`,
  `scan( int $after_id, int $limit, array $fields, bool $include_invalid )` (array or `WP_Error`),
  `problems( array $preview, array $owners, array $no_price, array $image_sizes, array $fields, bool $include_invalid ): array`.
- `includes/class-dc-skroutz-feed-missing-data-abilities.php` → `Dicha_Skroutz_Feed_Missing_Data_Abilities`:
  `definitions(): array`, `find( array $input )` (array or `WP_Error`).
- Ability `xml-feed-for-skroutz-for-woocommerce/find-products-missing-data`. Codes `missing`,
  `invalid`, `manufacturer_fallback` (a contract, tested). No new error code, option, table, hook or
  Action Scheduler action; no translatable string.
- Result of `scan()`, one example:
  ```json
  { "products": [ { "product_id": 776, "name": "Variable with size and color", "type": "variable",
      "edit_url": "http://demo-wordpress.test/wp-admin/post.php?post=776&action=edit", "in_feed": true,
      "problems": [
        { "field": "ean", "code": "missing", "section": "ean", "rule": "ean.required", "feed_code": null,
          "in_feed": true, "count": 2, "ids": [ "776-21", "776-22" ], "value": null },
        { "field": "price", "code": "missing", "section": "price", "rule": null, "feed_code": null,
          "in_feed": false, "count": 1, "ids": [ "779" ], "value": null } ] } ],
    "counts": { "ean": 1, "image": 0, "category": 0, "price": 1, "manufacturer": 0 },
    "scanned": { "products": 50, "in_feed_query": 41, "variations": 212, "too_large": [], "unmatched": 0 },
    "fields": [ "ean", "image", "category", "price", "manufacturer" ], "include_invalid": false,
    "after_id": 0, "next_cursor": 1032, "done": false,
    "computed_at": "2026-12-03T10:00:00+00:00", "last_generation": "2026-12-03T03:00:00+00:00" }
  ```
  - `name` raw post title; `type` from `get_product_type()`; `edit_url` the product's edit screen;
    `in_feed` true when the product has at least one entry.
  - `problems[]`: `field` one of the five; `code` (requirement 8); `section` a section of
    `get-skroutz-feed-rules`; `rule` the 007 rule id, null when the gap is not from a rule;
    `feed_code` the creator's code `30`/`40`/`50`, else null; `in_feed` whether these entries are
    written (false: they are left out); `count` hits; `ids` entry or variation ids (up to 10);
    `value` the first value for `invalid` and `manufacturer_fallback` (cut to 100 characters), else null.
  - `scanned.products` candidates read (built and too large); `in_feed_query` of them in the
    creator's query; `variations` published children of the built ones; `too_large` ids (never
    more than `limit`); `unmatched` requirement 8.
  - `next_cursor` the id to pass as `after_id`, null with `done` true when no product is left.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | logic: `include` is the ids; a third-party `include` keeps the common ids, or `[0]`; `in_query` ints ascending, only asked ids; no build when empty; empty input runs no query; filters removed, also after an exception; no lock, option, log or output; `preview_unavailable` | `CreatorPreviewTest` (existing class, new methods) |
| 2 | logic: `select()` (limit reached → cursor; budget 500 ends the window before a product, never before the first; 1001 children → `too_large` and passed; 1000 built alone; empty → null); `prime()` returns thumbnail, child and gallery ids, unique, above 0, after priming in chunks of 200. security: the cursor and the ids reach `$wpdb->prepare()` as `%d` values | `ScanWindowTest` |
| 3 | logic: requirements 7 to 10 with a fake window and creator: field mapping; `required` → `missing`; other rules only with `include_invalid`; `OEM` exactly; feed codes 30/40/50 and other codes ignored; a size item error keyed by a variation → its parent; group key `776-21` → 776; `unmatched`; no-price variations only of parents with a node or error item; groups, `count`, 10 ids; `counts`; `fields` filter and normalisation; rows only for `in_query`, ascending; `preview_unavailable` and creator errors passed on; `too_large` and `next_cursor` passed through | `MissingDataTest` |
| 4 | security: `can_read()` false without `manage_options`; not registered at `off`, registered at `read` with `readonly` true; `capabilities` `[ 'manage_options' ]`. logic: `find()` defaults | `MissingDataAbilitiesTest` |
| 5 | none: manual QA scripts and measurements on the local site | |

test-engineer: no. The scan reports; it changes no price, stock, order or anything sent to a third
party. The creator method's safety is checked by the byte-for-byte diff and the feed baseline, and its
tests mirror the existing `CreatorPreviewTest` cases. The implementer writes the tests after the code.

## Acceptance criteria
Local site, from `C:/laragon/www/demo-wordpress` with `php wp-cli` (AGENTS.md). A person sets the
access level to Read only for the ability checks and back afterwards. Restore anything changed.
- [ ] `git diff main -- admin/class-dc-skroutz-feed-creator.php | grep '^-' | grep -v '^---'` prints
      nothing; in `includes/class-dc-skroutz-feed-abilities.php` only `custom_definitions()` differs.
- [ ] The feed baseline diff of spec 006 prints nothing after task 1 and after task 4; after the
      checks below, `dicha_skroutz_feed_last_run` and the feed file's `stat -c %Y` are unchanged.
- [ ] Right after a generation, `tests/manual/missing-data-matches-feed.php` prints `OK 6`.
- [ ] Default call: 980 has `image` `missing` with `feed_code` `40`, `in_feed` false; 776 `ean`
      `missing` with ids `776-21` and `776-22`; 803 `manufacturer_fallback` with ids `804`, `805`; 979
      and 50 are not listed; `done` true. With `include_invalid` true, 784 also has `ean` `invalid`,
      rule `ean.digits`, value `ytfgyt` (if its EAN is still that of the baseline feed).
- [ ] `{ "fields": [ "image" ] }`: every group has field `image`, and 980 is listed.
- [ ] Paging: `limit` 2 from `after_id` 0, following `next_cursor` until `done`, lists the same
      product ids as one call with `limit` 100, none twice, cursors strictly increasing.
- [ ] Cost, each run in a fresh process (`tests/manual/measure-missing-data.php <after_id> <limit>`,
      memory as growth over the boot, performance.md):
      - 100 simple products (`tests/manual/many-simple-products.php create`), `limit` 100: at most
        1,000 queries, 3 s, 64 MB. Else `MAX_LIMIT` becomes 50 and `DEFAULT_LIMIT` 25;
      - the 1000-variation fixture of 006 alone (`limit` 1): at most 1,500 queries, 5 s, 64 MB. Else
        `MAX_VARIATIONS` becomes the largest of 750, 500, 250 that passes.
      Delete both fixtures (`... delete`; the marker count is `0`). Record the numbers in the PR.
- [ ] At Off the ability is not registered; at Read only it is and returns an array.
- [ ] The five test classes, `composer check`, `composer analyse` and `composer test` are green.

## Tasks
1. Creator method (requirements 1, 2). Files: `admin/class-dc-skroutz-feed-creator.php`,
   `tests/unit/CreatorPreviewTest.php`. Tests: `CreatorPreviewTest`. Then the feed diff.
2. Window and the 007 follow-up (requirements 3 to 6, 12). Files:
   `includes/class-dc-skroutz-feed-scan-window.php`, `includes/class-dc-skroutz-feed-node-warnings.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/unit/ScanWindowTest.php`. Tests: `ScanWindowTest`,
   `NodeWarningsTest` (existing, unchanged).
3. Scan (requirements 7 to 11). Files: `includes/class-dc-skroutz-feed-missing-data.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/unit/MissingDataTest.php`. Tests: `MissingDataTest`.
4. Ability (requirements 13 to 15), custom ability after DCP-020 "Rules for every ability" in the shape
   of `Dicha_Skroutz_Feed_Rules_Abilities` (spec 007). Files:
   `includes/class-dc-skroutz-feed-missing-data-abilities.php`, `includes/class-dc-skroutz-feed-abilities.php`,
   `includes/class-dc-skroutz-feed.php`, `README.txt`, `tests/unit/MissingDataAbilitiesTest.php`.
   Tests: `MissingDataAbilitiesTest`.
5. QA scripts and measurements (no tests): `tests/manual/many-simple-products.php` (`create [n]`,
   default 100 published simple products, price 10, in stock, one category, a copied image on all but
   every tenth, no EAN, marker `_dc_perf_fixture`; `delete`), `tests/manual/measure-missing-data.php`
   (queries, seconds, memory growth over the boot of one `scan()`), `tests/manual/missing-data-matches-feed.php`
   (after a generation: pages through `scan()` with `limit` 100; every `<product>` without `<ean>` is
   in an `ean`/`missing` group, every `<manufacturer>OEM` in a `manufacturer_fallback` group, every
   id of those groups is a `<product>`; prints `OK <n>` or each difference). Then the acceptance criteria.

## WooCommerce compatibility
- HPOS: not affected (no order data). Block checkout: not affected.

## Performance budget
Target as 006: 50,000 products, 250,000 variations, shared hosting without object cache, 128 MB and
30 s per web request. No ability scans the catalogue in one request.
- Bounds per call: at most `limit` (100) candidates and `MAX_ITEMS` (500) products plus variations,
  except one lone product of up to 1000 variations (006's measured case); more is `too_large`.
- Window queries: candidates 1 (`PRIMARY` range `ID > cursor`, or `type_status_date`; it reads at
  most the rows between two products' ids), child counts 1 and child ids 1 (`post_parent` index, one
  `IN` list of at most 100 ids), priming `ceil(P/200)×3 + ceil(V/200)×3 + ceil(I/200)×2`. At
  P = 100, V = 400, I = 500: 3 + 6 + 6 = 15.
- Build: the creator's query 1 (`post__in`), then per product about one `read_meta()`, one
  `wp_get_post_terms()` for the category and a few others (term parents once per term, tax rates once
  per class); per variation about 1.1 (006 measured). Estimate: 100 simple products about 800, a mixed
  window of 500 items about 1,100, the lone 1000-variation product about 1,150 queries. At 2 to 5 ms
  a query on shared hosting: 2 to 6 s per call. The measured criteria decide, with the fallbacks.
- No N+1 left that can be primed: names, types, `_price` and thumbnails are read from the primed
  caches before the build; image sizes from `image_sizes()` (chunks of 200); the creator flushes the
  runtime cache once at the end, as a preview does. Checks: `check_node()` on at most about 1,000
  nodes or items in memory (F-UP-007-5 removes the quadratic `array_merge`).
- Memory: at most the nodes of one window (006 measured about 30 MB at 1000 variations); limit 64 MB
  growth over the boot.
- Output: rows only for products with gaps, at most `limit`, each at most 10 groups (22 with
  `include_invalid`) of 10 ids and 100-character values, about 250 bytes a group: worst case about
  125 KB at the default `limit` 50 (250 KB at 100, 550 KB at 100 with `include_invalid`). Typically a
  few KB, because a product rarely has more than three gaps.
- Full scan at target scale: max( 50,000 / 100, 300,000 / 500 ) = 600 calls at 2 to 6 s, 20 to 60
  minutes of sequential calls; the template's 60 reads a minute never binds (at most 30 calls a minute
  at 2 s). A shop of 2,000 products and 5,000 variations: max( 20, 14 ) = 20 calls.
- Storefront and other admin requests: three more class files, no hooks, no queries. Nothing written.

## Security notes
- New surface: one read ability over the Abilities API (REST `wp-abilities/v1`, MCP adapter), only at
  level Read only or above, `manage_options` both as `permission_callback` and, on 7.2+,
  `required_capabilities`; the template checks the level again at call time and rate-limits 60 reads a
  minute per user.
- Input: integers and an enum list, validated by the schema, then clamped and filtered in `scan()`.
  SQL only through `$wpdb->prepare()` with `%d` placeholders (one per id of an `IN` list), table
  names from `$wpdb->posts`.
- Output: product titles, ids, edit links and feed values that the product screen shows to the same
  capability. No customer data, no secrets. Nothing is written (requirement 11).
- Heavy work only for `manage_options`, bounded per call (Performance budget). The developer filters
  of the feed run during a scan, as in a preview (006 open question 2). F-UP-006-11 applies here too:
  a third-party query filter that ignores `include` would build the whole catalogue in one call.
- Human-only, as before: product fields, settings outside `update-setting`, the access level,
  starting a generation.

## AI abilities (MCP)
- Common five: no change. No `get-status` check, no `get-last-errors` area, no registry entry: the
  scan has no state.
- New `find-products-missing-data`: read only, level `read`, `manage_options`, annotations `readonly`
  and `idempotent`. Input and output: requirements 10 and 13. Answers "which products lack EAN, image,
  category, price or manufacturer"; the agent then uses `explain-product` for one product and
  `get-skroutz-feed-rules` for a section.
- No write ability: filling product fields stays human-only (spec 005).

## Browser check
Not needed: there is no screen. The access level for the registration check is set by a person on
Digital Challenge → AI assistant and put back afterwards.

## Open questions
1. **The creator gains a second read-only method, `preview_products()`.** The plan said this spec does
   not touch the creator and calls the data helper getters directly. Recommended: the creator method
   (about 40 added lines, same byte-for-byte rule as 006). It runs those same getters inside the
   creator's own build, so the gaps are those of the real entries. Calling the getters from a new
   class would mean copying the creator's private options (`init_options()`) and its variation
   grouping. Without that grouping, the EAN of size groups and the image of variations would be
   reported wrongly. The cost per product is about the same.
2. **`OEM` as a missing manufacturer.** Recommended: yes, as its own code `manufacturer_fallback`.
   The data helper sends `OEM` when no manufacturer attribute has a value, so `manufacturer` is never
   empty, and "lacks manufacturer" would otherwise find nothing. A shop whose real brand is `OEM` sees
   it listed, and the agent can tell the two apart by the code.
3. **Invalid values only on request (`include_invalid`, default false).** Recommended: yes. Without
   it the answer stays "missing data", as asked; with it the same window also lists the 007 rules on
   the five fields. Image size warnings (`min_size`) would otherwise flood most shops.
4. **Published variations without a price.** WooCommerce leaves them out of the feed without an error.
   Recommended: list them as `price` `missing` with `in_feed` false (stored `_price` empty). This is
   the most common gap of variable products, and the creator's error for it (`80-1`) is misleading.
5. **Window limits and full-scan time:** `limit` up to 100 (default 50), 500 items per call, and over
   1000 variations listed as `too_large`. That is about 600 calls for the target 50,000-product shop.
   Recommended: accept, with the measured fallbacks. A background report for very large shops can be
   its own spec if a client needs it.

## Follow-ups
Next: [F-UP-009-01]

Next spec: 010 `get-generation-stats` (needs Theo's yes on the write path, `docs/decisions.md` →
"Specs 006 to 009"), then 011 `list-setting-values`, each after the one before is merged.
