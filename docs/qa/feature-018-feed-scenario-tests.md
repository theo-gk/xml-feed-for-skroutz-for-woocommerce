# QA: feature/018-feed-scenario-tests (spec 018, PR #25)

Browser QA did not run (no screen). Checks 1-6 are manual, on plugindev.dicha.app or the local site (site idle).

1. Run the full feed scenario suite on the local site, from the WordPress root: `php wp-cli eval-file wp-content/plugins/xml-feed-for-skroutz-for-woocommerce/tests/feed/run.php`. Expect exit 0, every group PASS (85 scenarios), database check PASS.
2. Generate the feed on a shop with colour x size products (`php wp-cli dicha-skroutz-xml generate`). For a colour group, `price_with_vat` of the `<product>` is the lowest price of that colour's own sizes (R25).
3. On a shop with Greek-slug attributes, open a group link from the feed. The product page opens with the colour selected, and the link has no size argument (R26).
4. Admin screens load (settings page, product data tab "Export feeds"), no PHP notices.
5. Add to cart and checkout work.
6. No new JS console errors in the admin and on the shop. WP-CLI commands run (`dicha-skroutz-xml generate`).

Browser-qa passed: none (not run).
