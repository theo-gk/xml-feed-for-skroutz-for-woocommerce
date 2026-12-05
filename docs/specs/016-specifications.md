# Spec 016: Specifications in the feed

Status: draft · Size: M · Depends on: 014 (merged, PR #17) · Branch: feature/016-specifications

Plan: `docs/decisions.md` → "Specs 013 to 016, the new Skroutz feed fields (Theo, 2026-12-04)": the Specifications row,
"016, Specifications" and "Common to the four specs". Built on specs 013 and 014 (`includes/fields/`, nodes added with
`+=` after the creator's merge, the section "Optional product fields", `Optional_Fields_Status`).

## Goal
A shop can send Skroutz `specifications`: the product attributes it picks in a new row "Specifications" of the section
"Optional product fields" (a multi-select of all attributes, Size and Color included). Each picked attribute that an
entry has becomes `<spec name="<attribute label>">terms joined with ", "</spec>`. An attribute used for variations gives
each entry the value of its own variations. An attribute whose value already goes to its own node in that entry
(Manufacturer, Color, Size, Season, Size Fit, Author, Country of Origin) is not repeated. Nothing picked: the same feed
byte for byte. Assistants change the setting with the existing abilities; `get-status`, `list-setting-values`, the
warnings and the rules file know it. Optional task 4 frees the SimpleXML tree before the DOM is built, which cuts the
peak memory of the XML stage by about 44 % for every shop.

## Out of scope
- Custom (per-product, non-taxonomy) attributes; a name of our own per attribute; specs from custom fields; specs inside a
  size `<variation>` (Skroutz has none); a cap on the number of specs; a warning that guesses whether Skroutz will ignore
  a spec (the rules file tells the agent); Wholesale Price (015).
- New hooks: `dicha_skroutz_feed_custom_options` gets the key `specifications` (slugs), `dicha_skroutz_feed_custom_node_data`
  sees the key `specifications`, `dicha_skroutz_feed_fields_in_cdata` gets `spec`.
- Streaming the XML (F-UP-013-01). Task 4 does only the cheap part, and only if Theo says yes (open question 1).
- `wpml-config.xml`: the setting holds slugs, no text. F-UP-013-05 (settings class size): the class grows by about 12 lines,
  as 014 decided (decided 7 there).

## External API facts
Skroutz XML specification, the EN and EL files of spec 007 → External API facts, read 2026-12-05 with `gh api
repos/skroutz/developer.skroutz.gr/contents/<path>` (last commit of both `843ddc8`, 2026-11-13; Specifications added in
`25509b9` "Extra attributes feedspec", 2026-06-25):
- EN https://github.com/skroutz/developer.skroutz.gr/blob/master/source/localizable/products/xml_feed/index.en.html.md.erb
- EL https://github.com/skroutz/developer.skroutz.gr/blob/master/source/localizable/products/xml_feed/index.el.html.md.erb

| Fact | EN | EL |
|---|---|---|
| Table: Specifications, type "Embedded XML Element", length `-`, required No, example `<specifications><spec name="...">...</spec></specifications>` | 207 | 210 |
| Each attribute is a `<spec>` whose `name` XML attribute is the label and whose text is the value. EN: "arbitrary product-specific attributes as key-value pairs"; EL: "χαρακτηριστικά προϊόντος που δεν καλύπτονται από τα βασικά XML πεδία" (not covered by the basic fields) | 772-776 | 801-804 |
| "These extra attributes are stored and may be used internally for catalogue enrichment." | 778 | 806-807 |
| "Attribute names and values must not contain HTML notation." | 780 | 809 |
| "If the same `name` appears more than once, the last occurrence is taken into consideration." | 782 | 811 |
| Not for "information already covered by a dedicated feed field (e.g. `manufacturer`, `mpn`, `color`, `size`, `author`, `country_of_origin`). Such entries will be **ignored**." | 784-786 | 813-815 |
| Examples: `<spec name="Bulb Power (W)">10</spec>`, product XML `<spec name="Material">Canvas</spec>` placed before `<variations>`, no CDATA | 791-794, 1127-1130, 1177-1180 | 820-823, 1166-1169, 1218-1221 |
| The size variation table has no Specifications row | 822-833 | |
| XSD (outdated, ignored, spec 007): `spec` string content, `name` required; product children in `xs:all` (any order) | 1377-1437, 1420-1435 | |

UNVERIFIED (not stated): how Skroutz decides that a spec repeats a dedicated field (by name? in which language?); any limit
on the number of specs or the length of a name or value; whether `<specifications>` after `<variations>` (where 013 and
014 already put their nodes) and CDATA in a `spec` pass the Data Feed Validator (`http://validator.skroutz.gr`), or a
field present on some products only: QA, NEEDS HUMAN. BestPrice ignores nodes it does not know (Theo, 2026-12-04).

Local code, read 2026-12-05 (WooCommerce 11.3.1, PHP 8.2.35, libxml 2.10.4):
- `read_attributes()` (`class-wc-product-data-store-cpt.php:613-660`) loads each taxonomy attribute's terms with
  `wc_get_object_terms()` → `get_the_terms()`: they are in the object term cache after `wc_get_product()`.
  `WC_Product::set_attributes()` (`abstract-wc-product.php:1315-1325`) keys them by `sanitize_title( name )` and sorts them
  by position (the order of the product page).
- A variation's attributes are `sanitize_title( parent attribute name )` → term slug, read at load by
  `wc_get_product_variation_attributes()` (`wc-product-functions.php:1192`); `''` is "Any".
  `WC_Product_Variation::get_attribute()` calls `get_term_by()` per call (`class-wc-product-variation.php:144-162`): not used.
- `wc_attribute_label( $taxonomy )` reads the cached label list and applies `woocommerce_attribute_label`
  (`wc-attribute-functions.php:213-238`). Whether WPML's WooCommerce Multilingual translates labels there is UNVERIFIED
  (no WPML on the local site).
- `SimpleXMLElement::addAttribute()` escapes the value: `Dolce & "G" <x>` is written `Dolce &amp; &quot;G&quot; &lt;x&gt;`,
  a tab and a newline as `&#9;` and `&#10;`; a CDATA value holding `]]>` is split into two sections and parses back
  intact (`php -r` checks, 2026-12-05). `addChildCData()` of `admin/mod_simplexml.php` returns nothing.
- XML stage memory, scratch benchmark 2026-12-05 (100,000 products, SimpleXML tree, `asXML()`, `loadXML()`, `saveXML()` as
  in `saveXML()`; peak working set by `getrusage()`): 0 specs 90 MB, 1 spec 244 MB, 5 specs 726 MB, so about 1.2 KB per
  spec and 0.34 KB per `<specifications>`; 500,000 specs added 2.0 s. With the SimpleXML tree freed before `loadXML()`:
  50 MB and 407 MB (−44 %), the output the same.

## Design notes (the "For the architect" points)
1. **Name:** the attribute's label (Products → Attributes), `wc_attribute_label()`, read the first time a product has the
   attribute, after the creator has switched WPML to Greek, and kept for the run. It is what the shop shows in "Additional
   information"; Skroutz's own examples are labels (`Material`, `Type`). Open question 2.
2. **Value:** the product's terms joined with `, ` in one spec, as 013's attribute fields. One spec per term would keep only
   the last (a repeated name: the last counts). Open question 3.
3. **Order:** the product's attribute order (the product page), not the setting's (selectWoo posts the list order anyway).
4. **Variations** (open question 4): an attribute used for variations gives each entry the distinct values of its own
   variations. A colour group (or any non-size group, e.g. 803) has one combination of non-size values, so one term; a
   variation with "Any" gives the parent's terms (the entry stands for all of them). Size items get no specs (Skroutz has
   none in `<variation>`), and a size attribute is in `<size>`, so it is skipped (5).
5. **Skip "for that product"** (Theo's guidance, open question 5): an attribute is left out of an entry when a node it is
   configured for has a value in that entry: `manufacturer`, `color`, `size` (their settings) and `season`, `size_fit`,
   `author`, `country_of_origin` (013 source `attribute`). Checked on the entry's node, so nothing is lost where that node
   stays empty (Season ← an attribute used for variations on 803: no `<season>`, so 804 and 805 get the spec). Not the
   name's title attributes (the name is no dedicated field) and not MPN or EAN (they never come from attributes).
6. **Node shape:** `'specifications' => [ name => value ]`, the last key, added with `+=` after the merge (26 of 32 slots,
   013 Design notes 3): the cheapest shape, and "the last counts" by itself. Equal maps of one product share one array.
7. **Writer:** `xmlProcess()` writes no XML attributes today; added lines hand the `specifications` key to `write_xml()`
   (`addAttribute()`, value as CDATA through the CDATA list entry `spec`, the only changed creator line besides task 4).
8. **Hidden attributes** ("Visible on the product page" unticked) are read too, as in 013 (open question 6).
9. No new ability; the registry entry gives the change log (DCP-019); the `optional_fields` check covers the status, so
   `Agent_Status` (594 lines, limit 600) changes one line.

## Requirements
Reader and writer (`Dicha_Skroutz_Feed_Specifications`)
1. `slugs( $raw )`: a non-array gives `[]`; scalar items as trimmed strings; `''` dropped; duplicates by key (2) dropped, the
   first kept; order kept. `stored_slugs()` = `slugs( get_option( OPTION, [] ) )`.
2. Taxonomy of a slug: as is when it starts with `pa_`, else `pa_<slug>`; its key `sanitize_title( taxonomy )`.
   `own_nodes( array $options )`: key → node names, from the lists `$options['manufacturer']`, `['color']`, `['size']` →
   `manufacturer`, `color`, `size`, and from each config of `$options['optional_fields']` whose `source` is `attribute`
   with a non-empty `attribute` → its field name; each node once per key. Non-array options and non-string items are
   ignored.
3. `__construct( array $slugs, array $own_nodes )`: the chosen keys are those of `slugs( $slugs )` whose taxonomy exists
   (`taxonomy_exists()`, once each). A label is read on first need by `wc_attribute_label( $taxonomy )` (the product
   attribute's own taxonomy), decoded with `wp_specialchars_decode( ENT_QUOTES )`, control characters to spaces, trimmed,
   `''` → the slug, and kept for the object's life.
4. `values( WC_Product $product )` (a simple product or a variable product's parent): no chosen key → `[]` and no product
   method called. Else, in the order of `$product->get_attributes()`, each chosen key whose attribute is a
   `WC_Product_Attribute` with `is_taxonomy()`: terms `wc_get_object_terms( $product->get_id(), $attribute->get_name() )`;
   `value` their names decoded (`wp_specialchars_decode( ENT_QUOTES )`) joined with `, `, control characters to spaces,
   trimmed, cut to 1,024 characters (`mb_substr`) when longer; `terms` slug → decoded name when the product is variable and
   `get_variation()` is true, else `[]`. An item whose `value` is `''` is left out.
5. `nodes( array $values, array $node_data )`: per item in order, left out when any node of `own_nodes[ key ]` holds a
   scalar in `$node_data` whose trimmed string is not `''`; else `name => value` (a later item with the same name replaces
   the value). Empty → `[]`, else `[ 'specifications' => map ]`.
6. `for_node( WC_Product $product, array $node_data )` = `nodes( values( $product ), $node_data )`.
7. `for_group( array $parent_values, array $group_variations, array $node_data )`: an item with `terms` gets the entry's
   value from each variation's `get_attributes()[ key ]` (a slug; missing = `''`): any `''` → the item's `value` (the
   parent's terms); else the distinct `terms[ slug ]` in order of first appearance joined with `, ` (a slug not in
   `terms` adds nothing); `''` → the item is left out. Items without `terms` stay as they are. Then `nodes()`. When the
   result equals the one returned by the previous call since the last `values()`, that same array is returned. Reads no
   meta, term or option.
8. `write_xml( SimpleXMLElement $product_node, array $specs, bool $cdata )`: name (cast to string) and value (scalars only)
   with control characters to spaces and trimmed; a pair with an empty name or value is skipped; none left → nothing is
   written; else one `<specifications>` child of `$product_node` with a `<spec>` per pair, the value as CDATA when
   `$cdata`, else as text escaped with `htmlspecialchars( ENT_XML1 | ENT_QUOTES, 'UTF-8' )`, and the XML attribute `name`
   set with `addAttribute()`.

Feed
9. Creator, only added lines: `init_options()` adds `'specifications' => Dicha_Skroutz_Feed_Specifications::stored_slugs()`
   after `optional_fields`; `init_data_helper()` builds `$this->specifications` from `$this->options['specifications'] ?? []`
   and `own_nodes( $this->options )`.
10. Simple: after the 014 `+=`, `$node_data += $this->specifications->for_node( $product, $node_data );`. Variable: before the
    group loop `$specs_parent_values = $this->specifications->values( $product );`, and after the 014 `+=` in the loop
    `$node_data += $this->specifications->for_group( $specs_parent_values, $variations_group['group_variations'], $node_data );`.
    Both before `dicha_skroutz_feed_custom_node_data`.
11. `xmlProcess()`: right after `$node_name` is set, a `specifications` key with an array value goes to `write_xml(
    $xml_data, $value, in_array( 'spec', $this->fields_in_cdata, true ) )` and the loop continues. `decide_nodes_for_cdata()`:
    the default list ends with `'spec'`.
12. Against `git merge-base HEAD origin/dev`, the creator's diff has only added lines except `'expiration_date'` gaining a
    comma (and task 4's line). Nothing chosen (option missing or `[]`, or only missing attributes): node arrays and feed
    file as on the base.
13. Node warnings: `check_node()` checks each pair of an array `specifications`: the `general.html` pattern in the name or the
    value → hit `specifications.html` (section and field `specifications`, value `<name>: <value>`). `rule_ids()` has it.
14. Rules file: `## Specifications {#specifications}` after `expiration_date`, in the others' format: `Node: \`specifications\`,
    one \`spec\` per specification ...`, `Required: no. Max: none stated.`; the facts above (EN and EL wording, catalogue
    enrichment, no HTML, last name counts, ignored for dedicated fields with the list, product level only); how the
    plugin writes it (label, `, `, variations, skip rule); `Plugin checks: specifications.html`. `other_fields` keeps
    Wholesale Price and InStock. Header date unchanged (2026-12-05). 37 sections.

Settings page
15. Section text gains: "Specifications also read the attributes used for variations: each entry gets the value of its own
    variations."
16. Row "Specifications" after Expiration Date, `Optional_Fields_Form::render_specifications()`: a select, id and
    `name="dicha_skroutz_feed_specifications[]"`, class `select-woo-input`, `multiple`, one option per
    `wc_get_attribute_taxonomies()` row (value `attribute_name`, label `attribute_label`), the stored ones selected, and each
    stored slug not in the list as an extra selected option "<slug> (not found)". Description: each chosen attribute is
    written for the products that have it, its name as the name and its values joined with commas as the value, example
    `<spec name="Υλικό">Βαμβάκι</spec>`; not repeated where its value goes to its own field (Manufacturer, Color, Size or a
    field above); an attribute used for variations gives each entry its own value. All escaped; no JS change (the page's
    selectWoo init covers the class).
17. `register_setting()` with `sanitize_attribute_list` (type `array`; a truncated save keeps the stored value); autoload off
    through the registry; registry entry `specifications` (AI abilities).

AI, status, release
18. `Optional_Fields_Status::check( array $configs, array $specifications = [] )`; `Agent_Status::check_optional_fields()`
    passes `Dicha_Skroutz_Feed_Specifications::stored_slugs()`. In use: "Specifications (<n> attribute(s))"; problem, a slug
    whose taxonomy does not exist: "Specifications: the attribute nope does not exist." / "the attributes nope, gone do not
    exist." (at most 10 named, then "and <n> more"); `off` only when no field and no specification is used.
19. `Setting_Values::SETTINGS` gains `'specifications' => ''`; the `list-setting-values` description reads "manufacturer, color,
    size, title_attributes and specifications store attribute slugs without pa_ ...".
20. `README.txt` under `= Unreleased =`: "Feature: The feed can include Skroutz Specifications: the product attributes chosen
    in the settings, each with its name and values." `.pot` regenerated.
21. Docs (docs-writer): user guide (the row, the skip rule, variations, the example), support agent guide (the setting, the
    status line, the rule id, the node in `preview-product-entry`), developer guide (class, creator lines, node shape, CDATA
    entry, task 4).

XML stage memory (task 4, only if open question 1 is yes)
22. `saveXML()`: `$dom->loadXML( $xml_data->asXML(), LIBXML_PARSEHUGE );` becomes `$xml_string = $xml_data->asXML();`,
    `unset( $xml_data );`, `$dom->loadXML( $xml_string, LIBXML_PARSEHUGE );`, `unset( $xml_string );`. Nothing else changes.

## Interfaces
- `includes/fields/class-dc-skroutz-feed-specifications.php` → `Dicha_Skroutz_Feed_Specifications` (new): `OPTION =
  'dicha_skroutz_feed_specifications'`, `NODE = 'specifications'`, `SPEC = 'spec'`, `MAX_VALUE = 1024`; `public static slugs(
  $raw ): array`; `public static stored_slugs(): array`; `public static own_nodes( array $options ): array`; `public
  __construct( array $slugs, array $own_nodes )`; `public values( WC_Product $product ): array`; `public nodes( array $values,
  array $node_data ): array`; `public for_node( WC_Product $product, array $node_data ): array`; `public for_group( array
  $parent_values, array $group_variations, array $node_data ): array`; `public static write_xml( SimpleXMLElement
  $product_node, array $specs, bool $cdata ): void`.
  - `own_nodes()` with Season ← `yliko`: `{ "pa_brand": [ "manufacturer" ], "pa_color": [ "color" ], "pa_megethos": [ "size" ],
    "pa_yliko": [ "season" ] }`: attribute key → node names (strings); `{}` when nothing is configured.
  - `values( 803 )`: `{ "pa_yliko": { "name": "Υλικό", "value": "Μέταλλο, Ξύλο", "terms": { "metallo": "Μέταλλο", "xylo":
    "Ξύλο" } } }`: keyed by attribute key in product order; `name` the label, never `""`; `value` the product's term names,
    never `""`, at most 1,024 characters; `terms` slug → name only for an attribute used for variations on a variable
    product, else `[]`. Strings only.
  - `nodes()`, `for_node()`, `for_group()`: `{ "specifications": { "Υλικό": "Μέταλλο" } }` (803's entry 804), `[]` when no
    spec: name → value, both non-empty strings (a name like `2024` becomes an int key in PHP; the writer casts it back).
  - Node of 370 with Υλικό and Διαθεσιμότητα chosen, last key: `"specifications": { "Υλικό": "Μέταλλο, Ξύλο",
    "Διαθεσιμότητα": "Διαθέσιμο σε 4-10 μέρες" }`. XML, last in the product (after `<variations>` and the 013/014 nodes):
    `<specifications><spec name="Υλικό"><![CDATA[Μέταλλο, Ξύλο]]></spec><spec name="Διαθεσιμότητα"><![CDATA[Διαθέσιμο σε
    4-10 μέρες]]></spec></specifications>`.
- Changed: `Dicha_Skroutz_Feed_Creator` (private `?Dicha_Skroutz_Feed_Specifications $specifications = null`, the lines of
  requirements 9 to 11, task 4's line); `Dicha_Skroutz_Feed_Node_Warnings::check_node()`, `rule_ids()`;
  `Dicha_Skroutz_Feed_Optional_Fields_Form` (`public render_specifications( array $args ): void`, `print_section_info()`);
  `Dicha_Skroutz_Feed_Settings::register_plugin_settings()`; `Dicha_Skroutz_Feed_Settings_Registry::entries()`;
  `Dicha_Skroutz_Feed_Optional_Fields_Status::check( array $configs, array $specifications = [] ): array`;
  `Dicha_Skroutz_Feed_Agent_Status::check_optional_fields()`; `Dicha_Skroutz_Feed_Setting_Values::SETTINGS`; the
  `list-setting-values` description; `Dicha_Skroutz_Feed::load_dependencies()` (the new file after the 014 ones).
- Option `dicha_skroutz_feed_specifications`: `[ "yliko", "availability" ]`, attribute slugs as in Products → Attributes
  without `pa_`, `[]` or missing: none; autoload off; deleted by `uninstall.php`'s `dicha_skroutz_feed_%`. Creator options
  key `specifications` (the same list).
- `get-status` row `optional_fields`: `{ "state": "ok", "message": "In use: Season (the attribute yliko), Specifications (2
  attributes)." }`; `attention`: "Specifications: the attribute nope does not exist.".
- `list-setting-values` `specifications`: `"value_kind": "attribute_slug"`, `"taxonomy": null`, `"stored": [ { "value":
  "yliko", "name": "Υλικό", "path": null, "exists": true } ]`.
- Rule id `specifications.html`. No new table, meta, hook, Action Scheduler action or ability.

## Tests

| Task | Kinds | Test class |
|---|---|---|
| 1 | logic: requirements 1 to 8 (slugs: non-array, non-scalar items, `pa_yliko` and `yliko` as one, order; `own_nodes()` from the three lists and the 013 configs, a config with another source ignored; `values()`: product order, an attribute not chosen or not on the product, a custom attribute ignored, names decoded and joined, a 2,000-character value cut to 1,024, a missing taxonomy dropped, nothing chosen calls no product method, `terms` only for a variation attribute of a variable product; `nodes()`: skipped when its own node has a value, kept when that node is empty or absent, two attributes with one label keep the later value; `for_group()`: the entry's own term, distinct values joined, Any → the parent's value, a slug not among the parent's terms gives no spec, other items unchanged; `write_xml()`: `&`, `"`, `<` in a name escaped, a CDATA value with `]]>` parses back intact, escaped text without CDATA, control characters, empty pairs skipped, nothing left writes no `<specifications>`) | `SpecificationsTest` |
| 2 | regression: nothing chosen keeps today's keys (existing test); logic: a simple node ends with `specifications`; each group node of a variable product gets its own entry's value; an attribute set as Color is skipped where the group has `color` and kept where it has none; the CDATA list ends with `spec`; `specifications.html` on a name and on a value; 37 section ids in order | `CreatorPreviewTest`, `NodeWarningsTest`, `RulesFileTest` |
| 3 | logic: `stored` of `specifications` lists each slug with its name, `exists` false for a deleted one; `value_kind` `attribute_slug` | `SettingValuesTest` |
| 4 | none: output only; the byte-for-byte criterion and the cost check prove it | |
| 5 | none: measurement, no code | |

None for the status lines, the form row and the registry entry (status text, output, wiring: QA). Existing tests to change,
the spec as the reason: `CreatorPreviewTest::test_cdata_list_holds_the_optional_nodes` (ends with `spec`),
`RulesFileTest::SECTION_IDS` (37). Test files that require the creator also require the new class;
`tests/support/class-fake-wc-products.php` gains what the tests need (variation attributes, term objects with slug and name).

test-engineer: yes, for `SpecificationsTest`: these values go to Skroutz and BestPrice for every product and entry, and the
variation, skip and escaping rules are what a wrong reading breaks silently. The implementer writes the other tests.

## Acceptance criteria
Local site, from `C:/laragon/www/demo-wordpress`, `php wp-cli`; `$P` the plugin folder, `$S` the scratchpad; set the option
with `php wp-cli option update dicha_skroutz_feed_specifications '<json>' --format=json`; restore all you change (the option
does not exist today: delete it at the end). Stored today: Manufacturer `brand`, Color `color`, Size `megethos`, `μεγεθος`.
- [ ] Task test classes, `composer analyse`, `composer lint:security -- <changed PHP files>` green.
- [ ] Requirement 12: `git -C $P diff "$(git -C $P merge-base HEAD origin/dev)" -- admin/class-dc-skroutz-feed-creator.php | grep -E '^-[^-]'` prints only the `'expiration_date'` line (with task 4 also the `loadXML` line).
- [ ] Byte for byte (testing.md → Comparing generated output, as in spec 013): `diff` without `<created_at>` prints nothing
      (a) with the option missing, (b) after saving the page with nothing chosen.
- [ ] `["yliko","brand","color","megethos","availability"]`, generate: 370 `Υλικό` `Μέταλλο, Ξύλο` then `Διαθεσιμότητα`;
      776-21 and 776-22 only `Υλικό` `Ξύλο`; 784 no `<specifications>`; 804 `Υλικό` `Μέταλλο`, 805 `Ξύλο`; values in CDATA,
      `<specifications>` last in each product.
- [ ] Also Season `{"source":"attribute","attribute":"yliko"}`: 370 and 776-* have `<season>` and no `Υλικό` spec; 804 and
      805 keep theirs (no `<season>`). Restore Season.
- [ ] Access `read_changes` (precondition the human sets): `update-setting` `specifications` `["yliko"]` previews and applies
      after the yes; `list-setting-changes` has it via `ability`; `list-setting-values` `specifications` gives the
      Interfaces example; `get-status` `optional_fields` `ok` with "Specifications (1 attribute)", `attention` with
      `["nope"]`; `preview-product-entry` 370 shows `specifications`; `get-skroutz-feed-rules` 37 sections, `{ "sections": [
      "specifications" ] }` ends with `Plugin checks: specifications.html`.
- [ ] Cost check (task 5): numbers within the limits of the Performance budget, in the PR.
- [ ] NEEDS HUMAN, Skroutz validator: the feed of the fourth criterion. Result in the PR; a refusal goes to Theo.

## Tasks
1. Reader and writer (requirements 1 to 8). Files: new `includes/fields/class-dc-skroutz-feed-specifications.php`,
   `includes/class-dc-skroutz-feed.php`, `tests/support/class-fake-wc-products.php`. Tests: `SpecificationsTest`
   (test-engineer).
2. Feed, warnings, rules (requirements 9 to 14). Files: `admin/class-dc-skroutz-feed-creator.php` (added lines, the comma),
   `includes/class-dc-skroutz-feed-node-warnings.php`, `includes/reference/skroutz-feed-rules.md`, the test files that require
   the creator. Tests: `CreatorPreviewTest`, `NodeWarningsTest`, `RulesFileTest`; then byte for byte.
3. Settings, AI, release (requirements 15 to 21): field and registry entry of the settings class of DCP-016
   (`patterns/DCP-016-settings-page/admin/class-{{SLUG}}-settings.php`); the change log of DCP-019
   (`patterns/DCP-019-settings-change-log/includes/class-{{SLUG}}-change-log.php`, not edited) follows the registry; the
   plugin's parts of DCP-020 (`patterns/DCP-020-ai-abilities/includes/ai/class-{{SLUG}}-abilities.php`, not edited). Files:
   `includes/fields/class-dc-skroutz-feed-optional-fields-form.php`, `-optional-fields-status.php`,
   `admin/class-dc-skroutz-feed-settings.php`, `-settings-registry.php`, `includes/class-dc-skroutz-feed-agent-status.php`,
   `includes/class-dc-skroutz-feed-setting-values.php`, `includes/ai/class-dc-skroutz-feed-setting-values-abilities.php`,
   `README.txt`, the `.pot`. Tests: `SettingValuesTest`.
4. XML stage memory (requirement 22), only if open question 1 is yes. Files: `admin/class-dc-skroutz-feed-creator.php`.
   No tests; byte for byte again.
5. Cost check (Performance budget), one run after the last task, no code. No tests.

## WooCommerce compatibility
- HPOS: not affected (no order data). Block checkout: not affected.

## Performance budget
Target: 50,000 products, 250,000 variations; worst case 290,000 entries (40,000 simple + 250,000 one-variation colour
groups under 10,000 parents); up to 300 attribute taxonomies chosen, 20,000 terms per attribute (only a product's own terms
are read); K specs per entry, K = 5 in the sums; shared hosting, no object cache; one run over the catalogue (spec 005).
- Queries: +1 per run and per preview (the option, autoload off); labels from WooCommerce's cached list, at most 1 query per
  chosen attribute per run after a runtime cache flush (the label is then kept). Per product and per variation 0: terms from
  the object term cache that `read_attributes()` filled, variation slugs from the loaded variation, no `get_term_by()`.
  Storefront: 0 (the class file loads). No index needed: no new query.
- Loops, all over data WooCommerce already loaded for the product: its attributes (membership by `isset` on the chosen
  keys, never a scan of the 300); one attribute's terms of that product; the variations of one group (already loaded by
  `get_available_variations()`); one entry's map in `write_xml()`. Nothing grows with the catalogue but the existing loop.
- CPU: reading ~40 µs per chosen attribute a product has (013's estimate for `get_the_terms()` and decoding): 50,000 × 5 ×
  40 µs = 10 s; `nodes()` / `for_group()` ~10 µs per entry: 290,000 × 10 µs ≈ 3 s; writing, parsing and serializing 4 µs per
  spec (measured): 1.45 M × 4 µs ≈ 6 s. ≈ 20 s at target with K = 5.
- Memory, PHP (inside `memory_limit`, growth): a map of ≤ 8 pairs ≈ 384 B (zend_array 56 B, 8 buckets × 32 B, hash 64 B);
  labels shared from the cache; a one-term value shares the term's name; a joined value ≈ 48 B. Simple 40,000 × (384 + 5 ×
  48) ≈ 25 MB; parents with no variation attribute chosen: one map per parent shared by its entries (requirement 7), 10,000
  × 624 B ≈ 6 MB; a variation attribute chosen, every entry its own map: 250,000 × (384 + 48) ≈ 108 MB. So ≈ 31 MB typical,
  ≈ 133 MB worst. The node table stays at 32 slots (+0). More PHP memory makes the creator's runtime cache flush start
  earlier on a catalogue near its limit.
- Memory, libxml (outside `memory_limit`, measured, External API facts): 1.2 KB per spec + 0.34 KB per `<specifications>`,
  about twice 013's 0.6 KB per value (an XML attribute and its text node). At target, K = 5: 290,000 × (0.34 + 6.0) KB ≈
  1.8 GB more at the XML stage, over 013's and 014's ≈ 1.1 GB. With task 4: −44 % of the whole stage (measured), specs ≈ 1.0
  GB and the rest of the feed's stage −44 % too. A shop of 20,000 entries with 4 specs: ≈ 100 MB (≈ 56 MB with task 4).
- Settings page: one `wc_get_attribute_taxonomies()` (cached), one multi-select of ≤ 300 attributes (not terms): no AJAX.
  `get-status`: the option and `taxonomy_exists()` per chosen slug, in memory.
- Cost check (task 5), commands named so that every run measures the same. Fixture `php wp-cli eval-file
  wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/manual/many-products.php create 1000 variable 10 fields`
  (1,000 parents with `dcperffit` = 2 terms, 10,000 one-variation groups in `pa_color`); option `["dcperffit","color"]`.
  - Microbenchmark, branch: `php wp-cli eval '$s = new Dicha_Skroutz_Feed_Specifications( Dicha_Skroutz_Feed_Specifications::stored_slugs(), [] ); $tv = 0; $tg = 0; $np = 0; $ng = 0; foreach ( get_posts( [ "post_type" => "product", "post_status" => "any", "posts_per_page" => -1, "fields" => "ids", "meta_key" => "_dc_perf_fixture" ] ) as $id ) { $p = wc_get_product( $id ); $vars = $p->is_type( "variable" ) ? $p->get_available_variations( "objects" ) : []; $a = hrtime( true ); $v = $s->values( $p ); $tv += hrtime( true ) - $a; ++$np; foreach ( $vars as $var ) { $a = hrtime( true ); $s->for_group( $v, [ $var ], [] ); $tg += hrtime( true ) - $a; ++$ng; } wp_cache_flush_runtime(); } printf( "parents %d us_values %.1f groups %d us_group %.1f\n", $np, $tv / 1e3 / max( 1, $np ), $ng, $tg / 1e3 / max( 1, $ng ) );'`.
    Limits: `us_values` ≤ 150, `us_group` ≤ 20.
  - Full runs: spec 013's command (Performance budget → "Full run"), 3 fresh processes on the base (`switch --detach
    <merge-base>`) and 3 on the branch, same fixture and options, medians.
    (A) Color `[]` (the colour attribute becomes a spec, every entry its own map): `grep -c '<spec '` 20,000; queries ≤ base
    + 3, growth ≤ base + 8 MB (10,000 × ~0.45 KB ≈ 4.5 MB expected), maxrss ≤ base + 40 MB (≈ 27 MB expected).
    (B) Color `["color"]` (the colour spec skipped, maps shared): `grep -c '<spec '` 10,000; queries ≤ base + 3, growth ≤
    base + 3 MB, maxrss ≤ base + 25 MB (≈ 15 MB expected).
    (C) With task 4, option `[]`: branch maxrss below the base's, both reported.
  - Then `delete` (marker count 0), restore Color `["color"]` and delete the option.
- No external API (0 calls), no HTTP, no order read, no scheduled action.

## Security notes
- No new entry point: one field on the existing form (`options.php`, the `settings_fields()` nonce, `manage_options` through
  `option_page_capability_*`), sanitized by the existing `sanitize_attribute_list()` (scalars, `wc_clean()`), escaped on
  output. No secret.
- Abilities: the existing `list-settings`, `update-setting` (preview, `preview_token`, the person's yes, change log) and
  `list-setting-values`, at their levels. An assistant at `read_changes` can add an attribute, hidden ones included, to the
  public feed only after the person's yes on a preview that names it (as F-UP-013-02 for meta keys).
- XML: names through `addAttribute()` (escaped by libxml), values as CDATA (libxml splits `]]>`) or escaped text, control
  characters removed: no XML injection.

## AI abilities (MCP)
- `get-status`: the check `optional_fields` covers Specifications (requirement 18). `get-last-errors`: no new area (an
  attribute without terms is no error).
- Registry entry `specifications`: type `list`, key null, `secret` false, `agent` true (spec 005), label Specifications,
  `sanitize` `sanitize_attribute_list`, description: 'Product attributes written as Skroutz specifications (node
  specifications, one spec per attribute: its label as name, its terms joined with ", " as the value): the whole new list as
  a JSON array of attribute slugs as in Products > Attributes, without pa_; [] writes none. Size and Color may be chosen: an
  attribute is not repeated in an entry whose own node already holds its value (manufacturer, color, size, season,
  size_fit, author, country_of_origin). An attribute used for variations gives each entry the value of its own variations.
  Names, and the slugs of attributes not stored yet: list-setting-values.'
- `list-setting-values` `specifications` (requirement 19); `explain-product` and `preview-product-entry` show the node and
  `specifications.html`; `get-skroutz-feed-rules` the section.
- No custom ability: reading the setting with names (`list-settings`, `list-setting-values`), changing it (`update-setting`,
  preview and yes, change log), the result per product (`preview-product-entry`) and the rules (`get-skroutz-feed-rules`)
  are covered. A spec has no value of its own to edit: it comes from the product's attributes. Human-only as before: the
  access level.

## Browser check
Local site, admin logged in; no access level needed. Delete the option at the end.
1. Settings page, "Optional product fields": the section text has the variations line; a seventh row "Specifications" after
   Expiration Date, a multi-select listing Brand, Color, Διαθεσιμότητα, Μέγεθος, Υλικό, Ελληνικό μέγεθος, Ελληνικό χρώμα;
   the description shows `<spec name="Υλικό">Βαμβάκι</spec>`.
2. Choose Υλικό, Color and Διαθεσιμότητα, Save: "Settings saved.", the three still selected after reload.
3. Generate with the page's button, open http://demo-wordpress.test/wp-content/uploads/dc-export-feeds/skroutz.xml: 370 has
   `<specifications>` with `Υλικό` then `Διαθεσιμότητα`; 776-21 only `Υλικό` (Color is in `<color>`); 804 `Υλικό` `Μέταλλο`;
   784 none.
4. `php wp-cli option update dicha_skroutz_feed_specifications '["yliko","nope"]' --format=json`, reload: Υλικό and "nope (not
   found)" selected.
5. Clear the select, Save, generate: no `<specifications>` in the file; then `php wp-cli option delete
   dicha_skroutz_feed_specifications`.

## Open questions
1. Task 4: free the SimpleXML tree before the DOM is built (4 lines in `saveXML()`, the feed byte for byte)? Recommended:
   yes. A spec costs 1.2 KB at the XML stage, twice a 013 value, and this measured −44 % of the whole stage for every shop
   pays for it; it is not the streaming that Theo put later (F-UP-013-01 stays open).
2. The spec's `name` is the attribute's label (Products → Attributes, WPML's translation when the feed is in Greek)?
   Recommended: yes; a name of our own per attribute needs a mapping screen, later if a client asks.
3. Several terms in one spec, joined with `, `? Recommended: yes; one spec per term would keep only the last (Skroutz).
4. An attribute used for variations: each entry its own variations' value, "Any" the parent's terms, no specs in size
   items? Recommended: yes (Design notes 4).
5. Skip an attribute only where its own node has a value in that entry (not always when it is set as Manufacturer, Color,
   Size or a 013 field)? Recommended: yes; the same in almost every case, and nothing is lost where that node is empty.
6. Attributes hidden from the product page are written too when chosen? Recommended: yes, as 013; the admin chooses the
   attribute, and the description says so.
7. Custom (per-product) attributes? Recommended: not now; only attributes from Products → Attributes can be chosen, and
   nothing is loaded automatically (Theo's guidance).

## Follow-ups
Review findings that did not block (major, medium, minor, low) and what QA found. The supervisor writes them, a human
decides: fix now, new task, or reject. The requirements above never change because of a review.

Each one starts with its ID, `[F-UP-<spec number>-<n>]`, so that it can be named exactly. When one is fixed or rejected,
its line is removed and its ID is never used again: the `Next:` line only goes up.

Next: [F-UP-016-01]
