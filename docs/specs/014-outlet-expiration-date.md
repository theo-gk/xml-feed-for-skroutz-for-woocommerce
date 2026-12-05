# Spec 014: Outlet and Expiration Date in the feed

Status: draft · Size: M · Depends on: 013 (merged, PR #16) · Branch: feature/014-outlet-expiration-date

Plan: `docs/decisions.md` → "Specs 013 to 016, the new Skroutz feed fields (Theo, 2026-12-04)", "014" and "Common to the
four specs". Built on spec 013 (`Dicha_Skroutz_Feed_Value_Source`, nodes added after the merge, `docs/developer.md` →
"Optional product fields").

## Goal
A shop can send Skroutz Outlet (`outlet`, also inside a size `<variation>`) and Expiration Date (`expiration_date`). The
"Optional product fields" section gets two rows. Outlet: Not used, a Product tag, a Custom field, or Field on the
product page (a checkbox on the product, a choice on each variation). Expiration Date: Not used, a Custom field, or Field
on the product page (a date on the product and on each variation). Unlike the four fields of 013, a variation's own value
counts: it is the entry's value for a colour variation, and a size variation gets its own `<outlet>` when it differs.
Custom field values are read as Y/N and as dates in `YYYY-MM-DD`. Nothing set: the same feed byte for byte. Assistants
change the settings with the existing abilities; `get-status`, `list-setting-values`, the warnings and the rules file
know the new fields.

## Out of scope
- Quick and bulk edit, a products list column, CSV import of the new meta; a write ability for product values (open
  question 8); Specifications (016), Wholesale Price (015).
- Expiration Date on size variations (Skroutz has no such node); leaving out products whose date has passed (open
  question 4); anything Skroutz may do with outlet products (prices, badges).
- New hooks: `dicha_skroutz_feed_custom_options` gets the two configs under `optional_fields`,
  `dicha_skroutz_feed_custom_node_data` sees the new keys (variation items included).
- The settings class split (F-UP-013-05, open question 7) and lower memory at the XML stage (F-UP-013-01, question 10).

## External API facts
Skroutz XML specification, the EN and EL files of spec 007 → External API facts, read 2026-12-05 with `gh api
repos/skroutz/developer.skroutz.gr/contents/<path>` (last commit of both 2026-11-13, `843ddc8`). EN and EL agree.

| Field → node | Type | Length (table) | Required | Text (EN) | Example |
|---|---|---|---|---|---|
| Outlet → `outlet` | String | 1 | No | "Indicates whether the product is an outlet item." "Allowed values: `Y`, `N`, `Yes`, `No`." "The outlet field can also be set at the variation level inside `<variation>` elements." | `Y` |
| Expiration Date → `expiration_date` | String | 255 | No | "The expiration date of the product. Useful for perishable goods, cosmetics, and supplements." "Maximum length: 255 characters. Recommended format: `YYYY-MM-DD`." | `2026-12-31` |
| Variation Outlet → `variation > outlet` | String | 1 | No (not beta) | "Indicates whether this specific variation is an outlet item. This overrides the product-level outlet value for the given variation." Same allowed values. | `Y` |

- Lines: EN table 203, 205, sections 714-728, 744-756, size variation table 833, Variation Outlet 1041-1058, XML example
  product `Y` (1160) with size variations `Y` (1191) and `N` (1202); EL 206, 208, 743-757, 773-785, 862, 1075-1092, 1232, 1243.
- Length 1 and `Yes`/`No` contradict each other; `Y`/`N` meets both. The XSD (outdated, ignored, spec 007) allows only
  `Y`/`N` (EN 1616-1624), puts product children in an `xs:all` (any order, EN 1377-1437) and the variation's `outlet` last
  (EN 1748). No Expiration Date on size variations (EN 825-833).
- UNVERIFIED (not stated): whether a product stays outlet after its `<outlet>` disappears; how Skroutz treats a past date or
  one not in `YYYY-MM-DD`; whether the Data Feed Validator (`http://validator.skroutz.gr`) accepts `<outlet>` on one
  product only or `<outlet>N</outlet>` in a variation: QA, NEEDS HUMAN. BestPrice ignores unknown nodes (Theo, 2026-12-04).

Dates, checked 2026-12-05:
- PHP `strtotime()`/`DateTime` read `mm/dd/y` with slashes month first and `dd-mm-YY`, `dd.mm.YY` day first
  (https://www.php.net/manual/en/datetime.formats.php, "Localized Notations"): `05/06/2026` would be 6 May. So explicit
  formats only. `dc-feed-google-meta` (`admin/class-dc-feed-google-meta-data-helper.php` → `get_availability_date()`)
  uses `new DateTime()` and drops past dates: not copied.
- ACF: Date Picker "always saved as `Ymd`" (https://www.advancedcustomfields.com/resources/date-picker/), Date Time
  Picker "always saved as `Y-m-d H:i:s`" (https://www.advancedcustomfields.com/resources/date-time-picker/).
- `<input type="date">`: "the parsed `value` is always formatted `yyyy-mm-dd`"
  (https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/input/date).

Local code, WooCommerce 11.3.1, read 2026-12-05: `read_product_data()` sets `tag_ids` from `get_the_terms()`
(`class-wc-product-data-store-cpt.php:509`, ints: `abstract-wc-product.php:1379`): the tag test needs no query. The
variation store's `read_product_data()` calls `get_post_meta( $id )` (`class-wc-product-variation-data-store-cpt.php:413`):
variations loaded by `get_available_variations( 'objects' )` (creator:409) have their meta cached. QA data: tag
`myapodixi` (id 80) on 370; 784 size items 786, 787; 776-21 items 842, 777, 779; 776-22 items 780, 781, 782; 803 → 804, 805.

WooCommerce term search, checked 2026-12-05: `WC_AJAX::json_search_taxonomy_terms()` (action
`woocommerce_json_search_taxonomy_terms`, `check_ajax_referer( 'search-taxonomy-terms', 'security' )`, `edit_products`,
`get_terms()` with `name__like` and `number` = `limit`; local `includes/class-wc-ajax.php:2507`) and the select class
`wc-taxonomy-term-search` of `wc-enhanced-select.js` (`data-taxonomy`, `data-return_id`, `data-limit`,
`data-minimum_input_length`, default 3; local `assets/js/admin/wc-enhanced-select.js:539`); script and nonce registered on
`admin_init` for every admin page (`includes/admin/class-wc-admin-assets.php:37,404,432`). Added in 7.1.0: absent from
`class-wc-ajax.php` at tag 7.0.0, present at 7.1.0
(https://github.com/woocommerce/woocommerce/blob/7.1.0/plugins/woocommerce/includes/class-wc-ajax.php, via `gh api`), so
missing on the minimum 6.5.0 (requirement 18 keeps a fallback).

## Design notes (the "For the architect" points)
1. **Outlet values** (requirement 4): Skroutz's own, `wc_string_to_bool()`'s, ACF true/false `1`/`0`, checkbox `on`, and
   Greek `Ναι`/`Όχι`, in any case. Anything else is no value: nothing is guessed.
2. **`N`** only inside a size `<variation>` whose entry is `Y`; an entry gets `Y` or nothing (absence means not outlet,
   decisions → Common; a smaller feed; Skroutz's example does the same). Open question 2.
3. **Dates** (requirement 5): what custom fields hold in practice (ACF `YYYYMMDD` and `YYYY-MM-DD HH:MM:SS`, Greek day
   first, Unix time), never `strtotime()` (American order). Other values are written unchanged with a warning (question 3).
4. **Variation meets product** (requirements 10, 11): an entry's outlet is the value its variations share when every one
   has its own and they agree (all Yes → `Y`, all No → none), else the parent's. So one variation per entry (colour groups,
   803) uses its own value, else the parent's, and its "No" removes the parent's `Y`; a size entry whose sizes are all
   marked (an ERP writing per SKU, parent empty) gets one `<outlet>Y</outlet>` instead of one per size. A `<variation>`
   gets `<outlet>` only when it differs from its entry. The date: a colour variation's own, else the parent's; with sizes
   the parent's, else the earliest of the group. A tag: product level only.
5. **Meta** `dicha_skroutz_feed_is_outlet` (`yes`, on variations also `no`) and `dicha_skroutz_feed_expiry_date`
   (`YYYY-MM-DD`), absent when not set; not the option names (`dicha_skroutz_feed_outlet`, `_expiration_date`), so a
   setting and a product value are never confused. Kept at uninstall (AGENTS.md); copied by WPML (`wpml-config.xml`).
6. **Source (c)** "Field on the product page" (`plugin_field`): a checkbox on the product, a choice "Same as the product /
   Yes / No" on each variation (open questions 1, 5).
7. One `Optional_Fields::FIELDS` for the six (settings loop, sanitizer, status, form); 013's `for_node()` keeps the four,
   the new `Entry_Fields` reads the two. Added with `+=` after the merge: 25 of 32 slots (013 Design notes 3).
8. `expiration_date` is CDATA (an unconverted value may hold `&`), `outlet` not: the comma after `'country_of_origin'` is
   the creator's only changed line.
9. The `get-status` check moves to `includes/fields/` (`Agent_Status` is 632 lines, limit 600) with English names
   (F-UP-013-04); the form's overwritten `$label` becomes `$field_label` (F-UP-013-07). Approving the spec decides both.

## Requirements
Value source and formats
1. `Value_Source` gains `TAG = 'tag'`, `PLUGIN_FIELD = 'plugin_field'`. `sanitize( $input, $sources, $max_text )` is 013's
   requirement 2, plus: `attribute` is `''` when `attribute` is not in `$sources`; when `tag` is in `$sources` the config
   has a fifth key `tag`, a scalar input as `(string) absint()` and `''` for 0 or a non-scalar; otherwise exactly 013's
   four keys, so a stored 013 config sanitizes to itself. The form posts `source` `tag` and `tag` `<id>` (no prefix).
2. `__construct( array $config, string $plugin_meta_key = '' )`. Source `tag` with `tag` not `''`: the ids to match are
   computed once, `(int) tag` and `(int) apply_filters( 'wpml_object_id', (int) tag, 'product_tag', true, 'el' )`.
3. `read( WC_Product $product )`: `tag`: `''` for a variation (`is_type( 'variation' )`) or without ids; `'yes'` when
   `get_tag_ids( 'edit' )` holds one of the ids; else `''`. `plugin_field`: as `meta` with `$plugin_meta_key` (`''` → `''`).
   `meta` and `plugin_field` read the product given, a variation included (`get_post_meta()` of its id, never `get_meta()`).
   The result trimmed and cut to `MAX_VALUE` as before.
4. `Field_Formats::outlet( string $raw )`: `mb_strtolower( trim() )`; `y`, `yes`, `1`, `true`, `on`, `ναι` → `Y`; `n`, `no`,
   `0`, `false`, `off`, `όχι`, `οχι` → `N`; else `''`.
5. `Field_Formats::date( string $raw )`: trimmed, `''` → `''`; first match: `^\d{4}-\d{2}-\d{2}$` as is;
   `^(\d{4})-(\d{2})-(\d{2})[T ]` the date part; `^\d{8}$` as `YYYYMMDD`; `^(\d{4})([/.])(\d{1,2})\2(\d{1,2})$`;
   `^(\d{1,2})([/.-])(\d{1,2})\2(\d{4})$` day first; `^\d{9,10}$` → `wp_date( 'Y-m-d', (int) $raw )`. Month and day padded to
   two digits; a match that fails `checkdate()` is not converted; not converted → the trimmed raw value. A converted date
   is returned from a static map (date → the same string, at most 1,000 entries, not stored when full), so equal dates
   share one string. `is_date( string $value ): bool`: `^\d{4}-\d{2}-\d{2}$` and `checkdate()`.

Optional and entry fields
6. `Optional_Fields::FIELDS` entries gain `variations` (bool) and `plugin_meta` (string): the four of 013 `false`, `''`;
   then `outlet` (option `dicha_skroutz_feed_outlet`, max 1, sources `''`, `tag`, `meta`, `plugin_field`, `true`,
   `dicha_skroutz_feed_is_outlet`) and `expiration_date` (`dicha_skroutz_feed_expiration_date`, 255, `''`, `meta`,
   `plugin_field`, `true`, `dicha_skroutz_feed_expiry_date`). `sanitize()`, `stored_configs()`, `label()`, `configs()`
   cover six; the constructor builds sources only for `variations` false, so `for_node()` never returns the two.
7. `Entry_Fields::__construct( array $configs )` sanitizes `outlet` and `expiration_date` with `Optional_Fields::sanitize()`
   and builds a `Value_Source` with the field's `plugin_meta` for each that has a source. `has_source()`.
8. `values( WC_Product $product )`: `outlet` = `Field_Formats::outlet( read )`, `expiration_date` = `Field_Formats::date(
   read )`, for a simple product, a parent or a variation. A field without a source is `''`; neither: no product method.
9. `nodes( array $values )` (static): `outlet` only when `Y`, then `expiration_date` only when not `''`.
   `for_node( $product )` = `nodes( values( $product ) )`.
10. `group_outlet( string $parent_outlet, array $group_variations )` → `'Y'` or `''`: outlet source `''` or `tag`, or an
    empty group: `'Y'` when `$parent_outlet` is `Y`, else `''`, nothing read. Otherwise it reads each variation's outlet
    once and keeps them (variation id → `Y`/`N`/`''`, replaced on each call, so one group at most); every variation has a
    value and all are equal: `Y` → `'Y'`, `N` → `''`; else as without a source.
    `for_group( $parent_values, $group_outlet, $group_variations, $has_size_variations )`: no source → `[]`, nothing read.
    `outlet` is `$group_outlet`. `expiration_date`: without size variations and exactly one variation, the variation's
    date when not `''`, else the parent's; otherwise the parent's, else the smallest `is_date()` date of the group's
    variations, else the first non-empty one in group order. It reads only dates. Returns `nodes()` of the result.
11. `variation_outlet( WC_Product $variation, string $entry_outlet )`: the variation's outlet as `group_outlet()` kept it
    (read only when not kept); its `Y` when `$entry_outlet` is not `Y`, its `N` when `$entry_outlet` is `Y`, else `''`;
    source `''` or `tag`: `''`, no read.

Feed
12. Creator, only added lines: `init_data_helper()` builds `$this->entry_fields` from `$this->options['optional_fields'] ??
    []`. Simple: after the 013 `+=`, `$node_data += $this->entry_fields->for_node( $product );`. Variable: before the
    group loop `$entry_parent_values = $this->entry_fields->values( $product );`; first in the loop, before the
    `array_merge()`, `$this->entry_group_outlet = $this->entry_fields->group_outlet( $entry_parent_values['outlet'],
    $variations_group['group_variations'] );`; after `$node_data += $optional_nodes;`, `$node_data +=
    $this->entry_fields->for_group( $entry_parent_values, $this->entry_group_outlet, $variations_group['group_variations'],
    $has_size_variations );`. In `get_variations_group_data()`, right after a size item is added to `$variation_nodes`, a
    non-empty `variation_outlet( $variation, $this->entry_group_outlet )` becomes that item's last key `outlet`. All
    before `dicha_skroutz_feed_custom_node_data`.
13. `decide_nodes_for_cdata()`: the default list ends with `'expiration_date'` (the `'country_of_origin'` line gains a comma).
14. Nothing set (options missing, or both sources `''`): node arrays and feed file as on the base, byte for byte.
15. Node warnings: `node_fields()` after `country_of_origin`: `outlet` `[ 'outlet', 0, [ 'yes_no' ] ]`, `expiration_date`
    `[ 'expiration_date', 255, [ 'date_format' ] ]`; `item_fields()` last: `outlet` `[ 'variation_outlet', 0, [ 'yes_no' ] ]`.
    `yes_no` hits a value other than `Y`, `N`, `Yes`, `No`; `date_format` one that is not `Field_Formats::is_date()`.
    Messages: 'The value is not Y, N, Yes or No.' and 'The date is not in the format YYYY-MM-DD that Skroutz recommends.'
16. Rules file: `## Outlet {#outlet}` and `## Expiration Date {#expiration_date}` after `country_of_origin`, `## Variation
    Outlet {#variation_outlet}` after `variation_ean`, in the others' format (`Node:`, `Required: no`, `Max:`), with the doc
    text, allowed values, the length contradiction and the plugin writing `Y`/`N`, "also per size variation, overrides the
    product's", "Product level only" and the recommended format, the example, `Plugin checks:` `outlet.yes_no` /
    `expiration_date.max_length, expiration_date.date_format` / `variation_outlet.yes_no`. `other_fields` keeps Wholesale
    Price, Specifications, InStock. Header `Read on 2026-12-05 (last commit of the sources 2026-11-13)`. 36 sections.
17. `tests/manual/many-products.php create ... [entry] [size]`: with `entry` every odd variation gets `dc_perf_expiry` =
    `1830254400` (a Unix time, 2027-12-31 12:00 UTC) and every even one `31/12/2027`; without `size` every product gets
    `dc_perf_outlet` = `yes` and every even variation `no`; with `size` the variations are on the first attribute of
    `dicha_skroutz_feed_size` (the script stops when none is set), the parents get no `dc_perf_outlet` and every variation
    `yes`. All removed with the posts by `delete`.

Settings page and product screen
18. Section text adds: "Outlet and Expiration Date are also read from each variation, whose own value comes first." Rows
    Outlet and Expiration Date through the FIELDS loop. Select: "Not used"; Outlet "Product tag" (`tag`); "Custom field"
    (`meta`); "Field on the product page" (`plugin_field`). Below it, each on its own line as wide as the select, no visible
    label (decisions → 2026-12-05): Outlet a select `<option>[tag]` (aria-label "Product tag for Outlet") with an empty
    first option and the stored tag only: its name after one `get_term( id, 'product_tag' )`, or "<id> (not found)" when
    that finds none, selected. WooCommerce ≥ 7.1.0: class `wc-taxonomy-term-search`, `data-taxonomy="product_tag"
    data-return_id="true" data-limit="50" data-minimum_input_length="1" data-allow_clear="true" data-placeholder="Choose a
    tag…"` (WooCommerce's own search, External API facts; the settings script gains the dependency `wc-enhanced-select`).
    Older: class `select-woo-input` and every tag of `Settings_Fields::get_taxonomy_list_tree( 'product_tag' )`, which
    keeps each taxonomy's tree for the request so the tags filter and this select build it once. Then the meta key input
    of 013; for `plugin_field` a line naming the Export Feeds tab. Descriptions: Outlet lists the values of requirement 4
    and says a size variation gets its own Y or N; Expiration Date shows `YYYY-MM-DD` (`2026-12-31`) and the formats of
    requirement 5. The form's constructor takes the page's `Settings_Fields`.
19. `admin/js/dc-skroutz-feed-admin.js` shows the tag select only for `tag`, the meta key only for `meta`, the plugin field
    line only for `plugin_field`, on load and on change. Without JavaScript all show and saving works.
20. `register_setting()` for both options (type `array`, `sanitize_outlet`, `sanitize_expiration_date`, through
    `sanitize_optional_field()`: a truncated save keeps the stored value); autoload off; registry entries (AI abilities).
21. Product screen, only for a field whose source is `plugin_field`: in the Export Feeds panel after the availability, a
    checkbox "Skroutz outlet" (`dicha_skroutz_feed_is_outlet`, value `yes`, after a hidden input of the same name with
    `''`) and a date input "Expiration date" (`dicha_skroutz_feed_expiry_date`, `type="date"`); on each variation a select
    `variable_dicha_skroutz_feed_is_outlet[<loop>]` (`''` "Same as the product", `yes`, `no`) and a date input
    `variable_dicha_skroutz_feed_expiry_date[<loop>]` ("Empty: the product's date"). `Product_Fields` is built on every
    request (storefront included, `class-dc-skroutz-feed.php:258`): `Entry_Field_Inputs`' constructor and `save()` read
    no option; `render_product()` / `render_variation()` read the two options on their first call, once per request.
22. Saving: after their nonce checks, `save_product_custom_fields()` and `save_variation_skroutz_fields()` pass the posted
    strings (`wc_clean( wp_unslash() )`, `null` when absent or not a string) to `Entry_Field_Inputs::save()`, which needs
    `current_user_can( 'edit_post', $post_id )`. `outlet_input()`: `null` → no change, `''` → delete, `yes` → `yes`, `no` →
    `no` on a variation, else no change. `date_input()`: `null` → no change, `''` → delete, `is_date()` → it, else no change.
23. `wpml-config.xml`: `<custom-field action="copy">` for both meta. No setting holds translatable text (013 Design notes 2).

AI, status, release
24. `Optional_Fields_Status::check( $configs )` (from `Agent_Status::check_optional_fields()`, which now calls it) over the six
    fields, English names: `tag`: no tag → "no tag is chosen."; no `product_tag` term with that id (`get_term()`) → "the
    product tag <id> does not exist."; `plugin_field`: "the field on the product page", never a problem. 013's rules stay.
25. `Setting_Values::SETTINGS` gains `'outlet' => 'product_tag'`; `OBJECT_SETTINGS` becomes setting → key (the four →
    `attribute`, `outlet` → `tag`) and `stored()` reads that key. The `list-setting-values` description reads: "...season,
    size_fit, author and country_of_origin store one attribute slug in the attribute key of their object, and outlet one
    product tag id in its tag key; to change it send the whole object to update-setting...".
26. `README.txt` under `= Unreleased =`: "Feature: The feed can include Outlet and Expiration Date, from a custom field or a
    new field on the product and on each variation; Outlet also from a product tag." `.pot` regenerated.
27. Docs (docs-writer): user guide (sources, the outlet values, the date formats, the variation rules), support agent guide
    (configs, status, rule ids, meta names), developer guide (classes, the creator lines, meta, the variation item key).

## Interfaces
- `includes/fields/class-dc-skroutz-feed-value-source.php` → `Dicha_Skroutz_Feed_Value_Source` (changed): `TAG`, `PLUGIN_FIELD`;
  `public __construct( array $config, string $plugin_meta_key = '' )`; `sanitize()`, `read()` as requirements 1 to 3.
  Outlet config, stored and in `list-settings`: `{ "source": "tag", "attribute": "", "meta_key": "", "text": "", "tag": "80" }`:
  `tag` a product tag's term id as digits (`""` none); `attribute`, `text` always `""` for both new fields. Expiration Date
  has 013's four keys: `{ "source": "plugin_field", "attribute": "", "meta_key": "", "text": "" }`. Strings, never null.
- `includes/fields/class-dc-skroutz-feed-field-formats.php` → `Dicha_Skroutz_Feed_Field_Formats` (new, static): `OUTLET_YES`,
  `OUTLET_NO`; `public static outlet( string $raw ): string`; `public static date( string $raw ): string`;
  `public static is_date( string $value ): bool`.
- `includes/fields/class-dc-skroutz-feed-optional-fields.php` (changed): `FIELDS` field → `[ 'option' => string, 'max' =>
  int, 'sources' => string[], 'variations' => bool, 'plugin_meta' => string ]`, six fields.
- `includes/fields/class-dc-skroutz-feed-entry-fields.php` → `Dicha_Skroutz_Feed_Entry_Fields` (new): `const FIELDS = [
  'outlet', 'expiration_date' ]`; `public __construct( array $configs )`; `public has_source(): bool`; `public values(
  WC_Product $product ): array`; `public static nodes( array $values ): array`; `public for_node( WC_Product $product ):
  array`; `public group_outlet( string $parent_outlet, array $group_variations ): string`; `public for_group( array
  $parent_values, string $group_outlet, array $group_variations, bool $has_size_variations ): array`; `public
  variation_outlet( WC_Product $variation, string $entry_outlet ): string`; private `array $group_outlets` (variation id
  → `"Y"`, `"N"` or `""`, the last group only). `group_outlet()`: `"Y"` or `""`, never `"N"`.
  `values()` of variation 805: `{ "outlet": "N", "expiration_date": "2028-01-15" }`: `outlet` `"Y"` outlet, `"N"`
  explicitly not, `""` no value (no source, empty or unknown value, a tag source on a variation); `expiration_date`
  `YYYY-MM-DD`, else the trimmed value (≤ 1,024 characters), `""` none. Both keys always, strings.
  `for_node()` / `for_group()` of 784: `{ "outlet": "Y", "expiration_date": "2027-05-30" }`: `outlet` only `"Y"`, never
  `"N"`; a field without a value is absent, never `""`. `variation_outlet()`: `"Y"`, `"N"` or `""`.
  XML, last in the product: `<outlet>Y</outlet><expiration_date><![CDATA[2027-05-30]]></expiration_date>`; in a size
  item, last: `<variation>…<ean>…</ean><outlet>N</outlet></variation>`.
- `includes/fields/class-dc-skroutz-feed-entry-field-inputs.php` → `Dicha_Skroutz_Feed_Entry_Field_Inputs` (new):
  `public render_product( int $product_id ): void`; `public render_variation( int $loop, int $variation_id ): void`;
  `public save( int $post_id, ?string $outlet, ?string $date, bool $is_variation ): void`; `public static outlet_input(
  ?string $raw, bool $is_variation ): ?string`; `public static date_input( ?string $raw ): ?string`. Stored meta: product
  `dicha_skroutz_feed_is_outlet` `"yes"`; variation `"yes"` or `"no"`; `dicha_skroutz_feed_expiry_date` `"2027-05-30"`.
- `includes/fields/class-dc-skroutz-feed-optional-fields-status.php` → `Dicha_Skroutz_Feed_Optional_Fields_Status` (new):
  `const NAMES` (field → English name); `public static check( array $configs ): array` → `{ "state": "attention",
  "message": "Outlet: the product tag 999999 does not exist." }` (`state` `off`, `ok` or `attention`).
- `includes/fields/class-dc-skroutz-feed-optional-fields-form.php` (changed): `public __construct(
  Dicha_Skroutz_Feed_Settings_Fields $data_fields )`; `render_field()` for the six. `Dicha_Skroutz_Feed_Settings_Fields::
  get_taxonomy_list_tree()` (same signature) keeps its result per taxonomy (private `array $taxonomy_trees`).
  `Dicha_Skroutz_Feed_Admin::enqueue_scripts()`: the settings script depends on `jquery`, `selectWoo`, `wc-enhanced-select`.
- Changed: `Dicha_Skroutz_Feed_Creator` (private `?Dicha_Skroutz_Feed_Entry_Fields $entry_fields`, private `string
  $entry_group_outlet = ''`); `Dicha_Skroutz_Feed_Settings` (`public sanitize_outlet( $input ): array`, `public
  sanitize_expiration_date( $input ): array`); `Dicha_Skroutz_Feed_Product_Fields` (private `$entry_inputs`, four calls);
  `Dicha_Skroutz_Feed_Agent_Status::check_optional_fields()`; `Node_Warnings`, `Setting_Values`, the registry, the
  `list-setting-values` description; `load_dependencies()` (the four new files after the 013 ones); `wpml-config.xml`.
- Options `dicha_skroutz_feed_outlet`, `dicha_skroutz_feed_expiration_date` (configs, autoload off, deleted by
  `uninstall.php`'s `dicha_skroutz_feed_%`). Meta `dicha_skroutz_feed_is_outlet`, `dicha_skroutz_feed_expiry_date` (kept).
- `list-setting-values` `outlet`: `"value_kind": "term_id"`, `"taxonomy": "product_tag"`, `"stored": [ { "value": "80",
  "name": "myapodixi", "path": null, "exists": true } ]`, `"stored_count": 1`.
- Rule ids `outlet.yes_no`, `expiration_date.max_length`, `expiration_date.date_format`, `variation_outlet.yes_no`. No new
  table, hook, filter, Action Scheduler action or ability.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | logic: requirements 1 to 3 (fifth key only with `tag`, `attribute` blanked where not allowed, `absint`, idempotent; tag match with the WPML id; a variation never matches a tag; `plugin_field` reads its key, a variation's own meta) | `ValueSourceTest` (new methods) |
| 1 | logic: requirements 4, 5 (each word in any case and Greek capitals; each format, padding, `31/02/2027` and `13/13/2027` unchanged, a 9- and a 10-digit time with a stubbed `wp_date`, `05/06/2026` → `2026-06-05`) | `FieldFormatsTest` |
| 1 | data: a stored 013 config sanitizes to its four keys, no `tag`; logic: six FIELDS in order, `for_node()` never returns the two | `OptionalFieldsTest` |
| 2 | logic: requirements 7 to 11 (no source reads nothing; `group_outlet()`: all `Y` with the parent empty → `Y`, all `N` with the parent `Y` → `''`, mixed or one without a value → the parent's, `tag` → the parent's with no read; colour group own `N` drops the parent's `Y`; earliest date, raw fallback; `variation_outlet()` both ways, `''` when equal, each variation's outlet read once per group) | `EntryFieldsTest` |
| 2 | regression: nothing set keeps today's keys (existing test); logic: simple node ends with `outlet`, `expiration_date`; a size item gets `outlet` last; a size group whose sizes are all `Y` gets the entry's `Y` and no item `outlet`; CDATA list ends with `expiration_date`; `yes_no`, `date_format`, 255/256; 36 ids and the header date | `CreatorPreviewTest`, `NodeWarningsTest`, `RulesFileTest` |
| 3 | logic: both sanitizers with the form shape (`tag`) and the object shape; a truncated save keeps the stored value | `SettingsSanitizeTest` |
| 3 | security: `save()` without `edit_post` writes no meta; `save_product_custom_fields()` without the nonce never saves; logic: the `outlet_input()` / `date_input()` table, `null` leaves the meta, `''` deletes | `EntryFieldInputsTest` |
| 4 | logic: `stored` of `outlet` is `[ tag ]`, `[]` when empty; `value_kind` `term_id`, `taxonomy` `product_tag` | `SettingValuesTest` |

None for the status check, the form, the product inputs' HTML, the registry entries, the JS and the fixture (status text,
output, data, wiring, a manual script: QA). Existing tests to change, with the spec as the reason:
`OptionalFieldsTest::test_fields_are_in_node_order_with_their_options_limits_and_sources` and
`test_stored_configs_reads_and_sanitizes_the_four_options` (six fields), `CreatorPreviewTest::test_cdata_list_holds_the_four_optional_nodes`,
`RulesFileTest::test_shipped_file_has_every_section_and_a_complete_header`. Test files that require the creator or the node
warnings also require the new classes; `tests/support/class-fake-wc-products.php` gains `get_tag_ids()`.

test-engineer: yes, for `FieldFormatsTest`, `EntryFieldsTest` and the new `ValueSourceTest` methods: these values go to
Skroutz for every product and variation, and the word lists, the date formats and the variation rules are what a wrong
reading breaks silently. The implementer writes the other tests after the code.

## Acceptance criteria
Local site, from `C:/laragon/www/demo-wordpress`, `php wp-cli`; `$P` the plugin folder, `$S` the scratchpad. Options set
with `php wp-cli option update <option> '<json>' --format=json`, meta with `php wp-cli post meta update <id> <key> <value>`.
Restore and delete all you change.
- [ ] Task test classes, `composer analyse`, `composer lint:security -- <changed PHP files>` green.
- [ ] Requirement 12: `git -C $P diff "$(git -C $P merge-base HEAD origin/dev)" -- admin/class-dc-skroutz-feed-creator.php | grep -E '^-[^-]'` prints only the `'country_of_origin'` line.
- [ ] Byte for byte, as in spec 013 (merge-base checkout, generate, `diff` without `<created_at>`): nothing printed (a)
      with neither option stored, (b) after saving the page with both Not used.
- [ ] Outlet `{"source":"tag","tag":"80"}`: only 370 has `<outlet>Y</outlet>`; no `<variation>` has `<outlet>`.
- [ ] Outlet `{"source":"plugin_field"}`, `dicha_skroutz_feed_is_outlet` 784 `yes`, 786 `no`, 777 `yes`, 803 `yes`, 805 `no`:
      784 `Y` with item 786 `N` and 787 none; 776-21 none with item 777 `Y`; 776-22 none; 804 `Y`; 805, 370 none. Then 780,
      781, 782 `yes`: 776-22 `Y` and none of its items has `<outlet>`.
- [ ] Outlet `{"source":"meta","meta_key":"dc_qa_outlet"}`, 370 `ΝΑΙ`, 784 `true`, 786 `0`, 776 `maybe`: 370 `Y`; 784 `Y`
      with item 786 `N`; 776-* none; no PHP warning.
- [ ] Expiration `{"source":"meta","meta_key":"dc_qa_expiry"}`, 370 `31/12/2027`, 803 `20271130`, 805 `2028-01-15 10:00:00`,
      786 `2027-06-30`, 787 `30.05.2027`, 776 `next spring`: 370 `2027-12-31`, 804 `2027-11-30`, 805 `2028-01-15`, 784
      `2027-05-30`, 776-21 and 776-22 `next spring`, all CDATA, last in the product; `preview-product-entry` 776 warns
      `expiration_date.date_format`.
- [ ] Access `read_changes` (precondition the human sets): `update-setting` `outlet` `{ "source": "tag", "tag": "80" }`
      previews `after` with five keys and applies after the yes; `list-setting-changes` has it via `ability`.
- [ ] `list-setting-values` `outlet` gives the Interfaces example; `get-status` `optional_fields`: `ok` "In use: Outlet (the
      product tag 80), ..." and `attention` with `tag` `999999`.
- [ ] `get-skroutz-feed-rules`: 36 sections; `{ "sections": [ "outlet" ] }` ends with `Plugin checks: outlet.yes_no`.
- [ ] Cost (Performance budget): microbenchmark, both fixtures' full runs and the storefront query count within their
      limits, numbers in the PR.
- [ ] Outlet → Product tag, settings page: typing `myap` in the tag select lists myapodixi (WooCommerce's term search);
      the page's HTML holds one tag option (the stored one).
- [ ] NEEDS HUMAN, Skroutz validator: the feed of the plugin field and Expiration cases (it has `<variation><outlet>N` and
      `next spring`). Result in the PR; a refusal goes to Theo.

## Tasks
1. Formats, value source, fields (requirements 1 to 6). Files: `includes/fields/` (value source, new field formats, optional
   fields), `includes/class-dc-skroutz-feed.php`, `tests/support/class-fake-wc-products.php`. Tests: `ValueSourceTest`,
   `FieldFormatsTest` (test-engineer), `OptionalFieldsTest`.
2. Entry fields and feed (requirements 7 to 17). Files: new `includes/fields/class-dc-skroutz-feed-entry-fields.php`,
   `admin/class-dc-skroutz-feed-creator.php` (added lines, the comma), `includes/class-dc-skroutz-feed-node-warnings.php`,
   `includes/reference/skroutz-feed-rules.md`, `tests/manual/many-products.php`, the test files that require the creator.
   Tests: `EntryFieldsTest` (test-engineer), `CreatorPreviewTest`, `NodeWarningsTest`, `RulesFileTest`; then byte for byte
   and the cost check.
3. Settings page and product screen (requirements 18 to 23): fields, sanitizers and registry entries of the settings class
   of DCP-016 (`patterns/DCP-016-settings-page/admin/class-{{SLUG}}-settings.php`); the change log of DCP-019
   (`patterns/DCP-019-settings-change-log/includes/class-{{SLUG}}-change-log.php`, not edited) follows the registry. Files:
   `includes/fields/class-dc-skroutz-feed-optional-fields-form.php`, new `-entry-field-inputs.php`,
   `admin/class-dc-skroutz-feed-settings.php`, `-settings-registry.php`, `-settings-fields.php` (tree per taxonomy),
   `-product-fields.php`, `-admin.php` (script dependency), `admin/js/dc-skroutz-feed-admin.js`, `wpml-config.xml`.
   Tests: `SettingsSanitizeTest`, `EntryFieldInputsTest`.
4. AI, status, release (requirements 24 to 26), the plugin's parts of DCP-020
   (`patterns/DCP-020-ai-abilities/includes/ai/class-{{SLUG}}-abilities.php`, not edited). Files: new
   `includes/fields/class-dc-skroutz-feed-optional-fields-status.php`, `includes/class-dc-skroutz-feed-agent-status.php`,
   `includes/class-dc-skroutz-feed-setting-values.php`, `includes/ai/class-dc-skroutz-feed-setting-values-abilities.php`,
   `README.txt`, the `.pot`. Tests: `SettingValuesTest`.

## WooCommerce compatibility
- HPOS: not affected (no order data). Block checkout: not affected.

## Performance budget
Target: 50,000 products, 250,000 variations, worst case 290,000 nodes (40,000 simple + 250,000 one-variation colour
groups) or 250,000 size items; up to 20,000 product tags (`Settings_Fields::TERMS_CAP`); shared hosting, no object cache;
one run over the catalogue (spec 005).
- Queries: +2 per run and per preview (the two `get_option()`, autoload off), 0 per product and variation: meta through
  `get_post_meta()`, cached by `read_product_data()` of the product and of each variation (External API facts); the tag
  from `get_tag_ids()`; WPML: one `wpml_object_id` per run. No source set: nothing is read. Storefront and every other
  request: 0 (requirement 21).
- CPU (estimate): per product or variation at most two meta reads (~3 µs) and two formats (outlet ~1 µs, date up to six
  regexes ~5 µs); a variation's outlet and date are each read once per run (`group_outlet()` keeps the outlets for
  `variation_outlet()`). Colour layout: 290,000 × ~16 µs ≈ 5 s. Size layout: 250,000 outlet reads ≈ 1 s (the group check
  ~0.5 s of it), 250,000 date reads ≈ 2 s only for parents without a date. Under 10 s per run: the measured limit,
  `values()` ≤ 30 µs per item, gives at most 290,000 × 30 µs = 8.7 s.
- Memory, PHP (inside `memory_limit`), worst cases at target:
  - Nodes: 25 keys stay in the 32-slot table (+0); `'Y'` is an interned literal; dates share at most 1,000 strings
    (requirement 5's map, ≈ 0; without it 290,000 × ~40 B ≈ 12 MB).
  - Size items: one with its own `outlet` grows from an 8- to a 16-slot table (+320 B). The group check (requirement 10)
    keeps the common case at 0: every size marked by an ERP, the parent empty → the entry gets `Y`, no item does
    (without it 250,000 × 320 B ≈ 80 MB). Remaining worst case, half of each group differs from its entry: 125,000 ×
    320 B ≈ 40 MB. `group_outlets` holds one group.
  - `saveXML()` string and file: Expiration on every node 290,000 × ~62 B ≈ 18 MB, Outlet 290,000 × ~24 B ≈ 7 MB: +25 MB.
- Memory, libxml (outside `memory_limit`; ~0.6 KB per written value, spec 013's measurement): Expiration on 290,000 nodes
  ≈ 175 MB, Outlet on 290,000 ≈ 175 MB, the size items' remaining worst case 125,000 ≈ 75 MB. 014 at worst ≈ 350 MB; with
  013's ~720 MB ≈ 1.1 GB at the XML stage, which a host capping a process at 1 GB (a CloudLinux LVE limit, for example)
  ends without a PHP error. A shop with dates on part of the catalogue and outlet on a few products is far below.
  Open questions 9 and 10 (streaming, F-UP-013-01).
- Settings page: the tag select prints one option (the stored tag, one `get_term()`); tags come from WooCommerce's term
  search, 50 names per request (`get_terms()` with `name__like`, `number`), only while the admin types, so the page does
  not grow with the tags. WooCommerce < 7.1.0 only: every tag, at most 20,000 (~1 MB HTML, built by selectWoo), from the
  tree the tags filter already built (kept per taxonomy: one build, the term query cache serves the query); the tags
  filter's accepted deviation (spec 003 follow-up; open question 6). Product screen: the two options once per request,
  meta from the loaded variations: 0-2 queries.
- Cost check (requirement 17), fixtures created once with the branch's script, Outlet ← Custom field `dc_perf_outlet`,
  Expiration ← Custom field `dc_perf_expiry`, the 013 fields Not used. Colour, `create 1000 variable 10 entry` (1,000
  parents, 10,000 one-variation groups):
  - Microbenchmark, branch: `php wp-cli eval '$f = new Dicha_Skroutz_Feed_Entry_Fields( Dicha_Skroutz_Feed_Optional_Fields::stored_configs() ); $t = 0; $n = 0; foreach ( get_posts( [ "post_type" => [ "product", "product_variation" ], "post_status" => "any", "posts_per_page" => -1, "fields" => "ids", "meta_key" => "_dc_perf_fixture" ] ) as $id ) { $p = wc_get_product( $id ); if ( ! $p ) continue; $s = hrtime( true ); $f->values( $p ); $t += hrtime( true ) - $s; ++$n; wp_cache_flush_runtime(); } printf( "items %d us_per_item %.1f\n", $n, $t / 1e3 / $n );'`. Limit ≤ 30 µs.
  - Full run: spec 013's command, 3 fresh processes on the base (`switch --detach <merge-base>`) and 3 on the branch, same
    fixture and options. Limits, medians: queries ≤ base + 2; growth ≤ base + 2 MB; maxrss ≤ base + 25 MB (5,000 outlets
    + 10,000 dates × ~0.6 KB ≈ 9 MB expected); time reported.
  - Size: `delete`, then `create 1000 variable 10 entry size` (1,000 entries of 10 size items). In the feed,
    `grep -o '<outlet>Y</outlet>' | wc -l` 1000, `grep -o '<outlet>N</outlet>' | wc -l` 0, `grep -o '<expiration_date>' |
    wc -l` 1000, each `2027-12-31`. Full runs as above, limits: queries ≤ base + 2; growth ≤ base + 1 MB; maxrss ≤ base +
    4 MB (2,000 values ≈ 1.2 MB expected).
  - Storefront, both options `{"source":"plugin_field"}`: `php wp-cli eval 'global $wpdb; echo $wpdb->num_queries;'`
    prints the same on the base and the branch.
  - Then `delete` (marker count 0), restore options.
- No external API, HTTP call or scheduled action; on the storefront only class files load.

## Security notes
- Settings: two rows on the existing form (`options.php`, the `settings_fields()` nonce, `manage_options` through
  `option_page_capability_*`), sanitized (requirements 1, 20), escaped on output; the tag id through `absint()`.
- Product screen: no new entry point. The inputs are saved by the existing handlers after their nonces
  (`dicha_skroutz_save_product_fields`, `dicha_skroutz_save_variation_fields`) on WooCommerce's hooks, which already require
  `edit_post` (product save) and `edit_products` (variations AJAX); `save()` checks `edit_post` again. Allowlists: `yes`,
  `no`, a valid `YYYY-MM-DD`, `''`; anything else changes nothing. No new AJAX, REST route, cron job or secret.
- The tag select calls WooCommerce's existing `woocommerce_json_search_taxonomy_terms` (its nonce `search-taxonomy-terms`
  and `edit_products`, External API facts): it returns product tag names to users who can edit products, which they see
  anyway. The posted id is still `absint()`ed and checked by the status (requirement 24).
- A meta key can put a product meta in the public feed (F-UP-013-02 applies): Outlet leaks at most `Y`/`N`, an unconverted
  Expiration value is written as is. Values reach the XML through the existing writer (control characters removed; the
  date as CDATA).

## AI abilities (MCP)
- `get-status`: the check `optional_fields` covers the six fields (requirement 24). `get-last-errors`: no new area.
- Registry entries `outlet`, `expiration_date`: type `object`, key null, `secret` false, `agent` true (spec 005), labels
  Outlet, Expiration Date, `sanitize` `sanitize_outlet` / `sanitize_expiration_date`. Descriptions (the preview's `effect`):
  - `outlet`: 'Where the feed reads whether a product is outlet (node outlet, written as Y; a size variation gets its own Y
    or N when it differs from its entry): a JSON object of strings {"source", "attribute", "meta_key", "text", "tag"};
    keys left out become "". source "" writes nothing; "tag": products with the product tag whose term id is in tag
    (product level only); "meta": the custom field named in meta_key, read from the product and from each variation;
    "plugin_field": the plugin\'s checkbox on the product and choice on each variation (product edit screen, Export Feeds).
    Outlet: Y, Yes, 1, true, on, Ναι; not outlet: N, No, 0, false, off, Όχι, any case; other values are ignored. An
    entry is outlet when all its variations say so, not outlet when all say not, else as its product. attribute and text
    are always "". Tag names and ids: list-setting-values.'
  - `expiration_date`: 'Where the feed reads each product\'s Expiration Date (node expiration_date, up to 255 characters):
    a JSON object of strings {"source", "attribute", "meta_key", "text"}; keys left out become "". source "" writes
    nothing; "meta": the custom field named in meta_key, read from the product and from each variation; "plugin_field": the
    plugin\'s date field on the product and on each variation. Written as YYYY-MM-DD from YYYY-MM-DD, YYYYMMDD, YYYY/MM/DD,
    DD/MM/YYYY, DD-MM-YYYY, DD.MM.YYYY, a date with a time or a Unix time; other values unchanged. A colour variation\'s
    own date is used for its entry; with size variations the product\'s date, else the earliest of its variations.
    attribute and text are always "".'
- The change log (DCP-019) records the two options from every writer; product meta is product data, not a setting, and is
  not logged. `list-setting-values` `outlet` (requirement 25); `explain-product`, `preview-product-entry` and
  `get-skroutz-feed-rules` show the new nodes, warnings and sections. No new custom ability: these and `update-setting`
  cover reading and changing the settings; marking products stays on the product screen (open question 8).

## Browser check
Local site, admin logged in; no access level needed. Restore every setting and product value changed.
1. Settings page, "Optional product fields": six rows. Outlet offers Not used, Product tag, Custom field, Field on the
   product page; Expiration Date Not used, Custom field, Field on the product page.
2. Outlet → Product tag: a tag select "Choose a tag…" appears on its own line below, as wide as the source select; typing
   `myap` lists myapodixi. Custom field shows the meta key input (`Enter meta key…`); Field on the product page shows the
   Export Feeds line; Not used shows none.
3. Outlet Product tag myapodixi, Expiration Date Field on the product page, Save: "Settings saved.", both kept after reload.
4. Product 784 → Export Feeds: an "Expiration date" date picker and no outlet checkbox. Set 2027-05-30, Update, reload:
   kept. Variations: each has "Expiration date"; set 786 to 2027-06-30, Save changes, reload: kept.
5. Outlet → Field on the product page, Save. 784 → Export Feeds: "Skroutz outlet" checkbox; tick, Update. Variation 786:
   "Skroutz outlet" select (Same as the product, Yes, No) → No, Save changes. Reload: both kept.
6. Generate with the page's button, open http://demo-wordpress.test/wp-content/uploads/dc-export-feeds/skroutz.xml: 784
   has `<outlet>Y</outlet>` and `<expiration_date><![CDATA[2027-05-30]]></expiration_date>`, its variation 786
   `<outlet>N</outlet>`; 370 has neither.
7. Untick, clear the dates, both Not used, Save, generate.

## Open questions
1. Variation outlet: a choice "Same as the product / Yes / No" instead of a checkbox? Recommended: yes; only it can say `N`
   for one size or colour of an outlet product (Skroutz's override), a checkbox only adds `Y`. The product keeps a checkbox.
2. `N` only in size variations under an outlet entry, never at product level? Recommended: yes (absence is not outlet, a
   smaller feed, Skroutz's example). Whether Skroutz drops the mark when the node disappears is UNVERIFIED.
3. A value that is not a known date: written unchanged with a warning? Recommended: yes; Skroutz takes any string up to 255
   and only recommends the format, and leaving it out would hide the shop's data without a trace.
4. Past dates: written as they are? Recommended: yes; leaving the date out would make an expired product look fresh.
5. Source (c) named "Field on the product page"? Recommended: yes, it says where the field is ("Use a new field" does not).
6. The tag select searches with WooCommerce's term search (WooCommerce 7.1.0 and later) and lists every tag only on
   older WooCommerce, where that search does not exist? Recommended: yes; the page stays small at any number of tags
   without a new endpoint, and the fallback costs what the tags filter already costs. That fallback is checked only by
   review (the local site has 11.3.1).
7. Settings class at 903 lines (limit 600), +2 short sanitizers here: split it (F-UP-013-05) as its own chore before 016?
   Recommended: yes, so this feature PR holds no refactor of the DCP-016 file.
8. A write ability to mark products outlet or set dates? Recommended: not now; it writes product data, which the settings
   change log does not cover, and needs its own spec.
9. Accept 014's memory at the XML stage, outside `memory_limit`: at target with both fields on every node ≈ 350 MB, ≈ 1.1 GB
   with 013's fields, which a host capping a process at 1 GB ends without a trace (Performance budget)? Recommended: yes,
   with question 10; typical shops are far below, and leaving the fields out is not an option a shop would take.
10. Make streaming the XML (F-UP-013-01, `XMLWriter`) its own spec, built before 015 and 016, which add more nodes?
    Recommended: yes (the performance-reviewer's advice); it removes the libxml cost of 013, 014 and the next two at once.

## Follow-ups
Review findings that did not block (major, medium, minor, low) and what QA found. The supervisor writes them, a human
decides: fix now, new task, or reject. The requirements above never change because of a review.

Each one starts with its ID, `[F-UP-<spec number>-<n>]`, so that it can be named exactly. When one is fixed or rejected,
its line is removed and its ID is never used again: the `Next:` line only goes up.

Next: [F-UP-014-01]
