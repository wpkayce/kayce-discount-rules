=== Kayce Discount Rules: Tiered Pricing, Quantity & Bulk Discounts for WooCommerce ===
Contributors: wpkayce
Tags: tiered pricing, quantity discount, bulk discount, dynamic pricing, volume discount
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Tiered pricing, quantity and bulk discounts, category sales and cart discounts for WooCommerce. Dynamic pricing with no coupons and no rule limits.

== Description ==

[Documentation](https://wpkayce.io/docs/kayce-discount-rules/) | [Plugin page](https://wpkayce.io/plugins/kayce-discount-rules/) | [Guides](https://wpkayce.io/category/woocommerce-guides/) | [Black Friday sale guide](https://wpkayce.io/woocommerce-black-friday-sale/) | [Support](https://wpkayce.io/support/?plugin=kayce-discount-rules)

https://www.youtube.com/watch?v=mLdSqEKwk1o

Kayce Discount Rules adds tiered pricing, quantity discounts, bulk discounts, category sales and cart discounts to WooCommerce, without coupon codes. Customers see the discounted price in the shop, on the product page and in the cart.

Use it for volume discounts such as "buy 10, save 20%", a sale on one category, a discount on one colour or size, or money off when the cart passes a set amount.

**Why store owners choose it**

* **A free version that's genuinely useful**: category discounts, fixed-amount discounts, tiered pricing, mix and match, scheduled sales and cart discounts are all free, with no limit on rules.
* **Light on your store**: when no rules are active, it skips discount checks entirely, and active rules are read once per page.
* **No surprises**: when two rules match, the shopper gets the better price. Discounts never stack unless you choose that in Pro.
* **A quiet admin**: Pro is only mentioned on the Discount Rules screen. The one review request appears there too, after 3 discounted orders and at least 14 days, and goes away for good once dismissed.
* **See it before you save it**: a live preview shows the price, saving and messages shoppers will see.

Coming from another discount plugin? See our side-by-side comparisons with [Discount Rules for WooCommerce](https://wpkayce.io/kayce-discount-rules-vs-discount-rules-for-woocommerce/) and [Tiered Pricing Table](https://wpkayce.io/kayce-discount-rules-vs-tiered-pricing-table/).

Everything below is in the free plugin, with no limit on the number of rules.

**Rule types**

* **Product discount**: a percentage off, a fixed amount off, or a fixed price on every product you choose.
* **Bulk pricing (quantity discounts)**: quantity tiers such as "5 to 9 items: 10% off, 10 or more: 20% off". Count quantity per product, per variation, or across every matching item so customers can mix and match ("any 6 bottles from the Wine category").
* **Cart discount**: a percentage or fixed amount off the cart, with an optional minimum such as "10% off orders over $100". It shows as its own line in the cart and checkout totals.

**Schedule your sales**

* Give any rule a start and end date and time, so a Black Friday sale starts and stops on its own
* A ready-made Black Friday template fills in the dates for you

**Choose what each rule applies to**

* All products, specific products, categories, tags, brands or attribute values (such as Colour: Red or Size: XL, down to the exact variation)
* Exclude products or categories
* Skip products that are already on sale

**On the storefront**

* Struck-through original prices in the shop, on product pages and in the cart
* Sale badges with the percentage saved (badge text is configurable)
* A quantity pricing table on the product page that highlights the tier the shopper's quantity falls into, shown as a table or as tier cards
* "Add 2 more to get 15% off" messages on the product page and in the cart, which update as the quantity changes
* How much each line saves in the cart: a "Save" badge on each line in the Cart block, and a "You save" line in the totals of the classic cart and checkout
* A **Quantity Pricing Table** block for block themes and a `[kayce_discount_table]` shortcode for everything else

**Easy to set up**

* Start from ready-made templates: Black Friday sale, spend and save, store-wide sale, category sale, buy more save more, mix and match, wholesale pricing, clearance price
* A live preview shows exactly what shoppers will see, with a quantity simulator, before you save
* Clear warnings for overlapping tiers, gaps and missing products
* See how many orders each rule discounted and how much customers saved in the last 30 days
* Drag and drop to reorder rules, pause or duplicate them in one click

**Built for modern WooCommerce**

* Works with the Cart and Checkout blocks and with the classic shortcodes
* Compatible with High-Performance Order Storage (HPOS)
* The rule each order line was priced by is saved on the order and shown in the admin
* When two rules match the same item, the customer gets the better price
* Fully translatable and RTL-ready, with an admin built from WordPress components

**Pro**

[Kayce Discount Rules Pro](https://wpkayce.io/plugins/kayce-discount-rules/) adds Buy X Get Y, free gifts, free shipping rules, conditions (cart subtotal, item count, user role, first order, shipping country, email domain, purchase history, weekday and time-of-day schedules), and control over how rules stack. Rules you create in the free plugin keep working when you add Pro.

== Installation ==

1. Install and activate WooCommerce.
2. Install Kayce Discount Rules from Plugins → Add New, or upload the zip.
3. Go to **WooCommerce → Discount Rules** and click **Add rule**.

== Frequently Asked Questions ==

= Is the free version limited? =

No rule limits, and no time limit. Product discounts, tiered and bulk pricing, cart discounts, category, tag, brand and attribute targeting, exclusions and scheduled sales are all free. Pro adds Buy X Get Y, free gifts, free shipping, conditions such as user role, first order, shipping country and purchase history, weekday and time schedules, and rule stacking.

= Can I discount a whole category? =

Yes. Choose **Categories** under "Which products?" in any rule, or start from the **Category sale** template. Tags and brands work the same way.

= Does it work with variable products? =

Yes. Bulk pricing can count quantity per product, per variation, or across every matching item.

= How do I offer a quantity discount in WooCommerce? =

Go to **WooCommerce → Discount Rules**, click **Add rule**, choose **Buy more, save more** and set your tiers, for example 5 items for 10% off and 10 items for 20% off. The product page shows a quantity discount table, and the cart applies the right price as the quantity changes. Bulk discounts and volume discounts are set up the same way.

= Can I give a discount based on the cart total? =

Yes. Start from the **Spend and save** template and set a minimum, such as 10% off orders over $100. It shows as its own line in the cart and checkout. See [WooCommerce discounts based on the cart total](https://wpkayce.io/woocommerce-cart-total-discount/).

= Can I offer wholesale prices, or buy one get one free? =

Quantity tiers that apply to everyone are free. Prices for one user role, such as wholesale customers, need Pro, and so do buy one get one free (BOGO) offers and free gifts. See our guides to [wholesale pricing](https://wpkayce.io/woocommerce-wholesale-pricing/) and [BOGO offers](https://wpkayce.io/woocommerce-buy-one-get-one-free/).

= Why is my discount not showing? =

The usual causes are a rule that is paused or outside its dates, a product that is already on sale while **Skip products that are already on sale** is on, or a cached page. Our [discount troubleshooting guide](https://wpkayce.io/woocommerce-discount-not-working/) covers each one.

= How do I set up tiered pricing? =

Start from the **Buy more, save more** template and adjust the tiers. Our guide to [tiered pricing in WooCommerce](https://wpkayce.io/woocommerce-tiered-pricing/) walks through it, with screenshots.

= Does it work with the Cart and Checkout blocks? =

Yes. Discounted prices are applied when WooCommerce calculates the cart, so the blocks show them, including their own "Save" badge on each line.

= What happens if two rules match the same product? =

The customer gets the lowest price. If two rules give the same price, the rule higher in the list wins. Pro adds "apply by priority" and "stack all discounts".

= Can a sale start and end automatically? =

Yes. Set a start and end date in step 3 of a rule. Times use your store's timezone. If you use full-page caching, cached product pages may show the old price for a short while after a sale starts or ends. The cart and checkout always charge the right price.

= Can shoppers use a coupon as well? =

Yes. Rules and coupons work side by side. Restrict your coupons in WooCommerce if you don't want them combined.

= Does it change my product prices? =

No. Stored prices are never changed. Discounts are calculated on display and in the cart, so turning a rule off restores the normal price immediately.

= Can I move or restyle the pricing table? =

Choose its position and layout (table or tier cards) under **Settings**, hide it and place the block or shortcode yourself, or copy `templates/pricing-table.php` (or `pricing-cards.php`) to `yourtheme/woocommerce/kayce-discount-rules/` and edit it. The shortcode takes `style="cards"` and the block has a Layout option.

= Can I discount one colour or size? =

Yes. Choose **Attributes** under "Which products?" and pick values such as Red or XL. A variation counts only for the values it is set to, so a rule for Red discounts the red variation and not the blue one. See [how to discount one variation](https://wpkayce.io/woocommerce-discount-one-variation/).

= Is the source code for the admin screen available? =

Yes. The uncompiled JavaScript is in the `src` folder of the plugin. Run `npm install && npm run build` to rebuild `build/`.

= Does the plugin contact any external service? =

No. Everything runs on your own site.

== Screenshots ==

1. Rules list with 30-day usage stats.
2. Editing a bulk pricing rule, with the live preview at a quantity of 4.
3. Quantity pricing shown as tier cards on a product page, with "Add 2 more to get 15% off".
4. Discounted prices in the Cart block, with the next-tier offer under the line.
5. A cart discount with a minimum spend, start and end dates, and a live preview.
6. On a new store, the Discount Rules screen starts with ready-made templates.

== Changelog ==

= 1.2.2 =
* Fixed: when a rule discounts only some variations of a product whose variations all cost the same, choosing a variation now shows its price.
* Clearer plugin name and description, so it's easier to find when you search for quantity, bulk or volume discounts. The plugin works the same, and your rules and settings are unchanged.
* New FAQs about quantity discounts, cart total discounts, wholesale prices and discounts that don't show.
* Readme: corrected when the review request appears.

= 1.2.1 =
* New: when you have no rules yet, the Discount Rules screen shows the templates straight away, so your first discount is one click from a template.
* New: after activation, a one-time notice on the Plugins screen links to the templates. It appears once and is never shown again.
* The review request now appears after 3 discounted orders and at least 14 days with the plugin, instead of 10 orders in 30 days. It still shows once, only on the Discount Rules screen, and dismissing it removes it for good.
* New screenshots of the current screens.
* Tested with WordPress 7.2 and WooCommerce 11.4.
* Readme: clarified that the "You save" line appears in the classic cart and checkout totals; the Cart block shows a "Save" badge on each line instead.

= 1.2.0 =
* New: target rules by product attribute values, such as Colour: Red or Size: XL. Variations count only for the values they are set to.
* New: show quantity pricing as tier cards instead of a table. Choose the layout under Settings, per block, or with `style="cards"` on the shortcode.
* The "Add 2 more" message and active-tier highlight work with both layouts.
* Pro 1.5.0 adds free shipping rules and shipping country, email domain and purchase history conditions; the rule gallery now lists Free shipping.

= 1.1.3 =
* Clearer plugin description, with what's free and links to guides and comparisons.
* New FAQs about the free version, category discounts, variable products and tiered pricing.

= 1.1.2 =
* Added a short video to the plugin description showing how to set up a Black Friday sale.

= 1.1.1 =
* Renamed to Kayce Discount Rules – Dynamic & Tiered Pricing for WooCommerce. Your rules and settings are unchanged.
* Added Documentation and Support links on the Plugins screen and the Discount Rules screen.
* Performance: stores with no active rules now skip discount checks on prices, sale badges and cart messages, and the rule list is read once per page.
* Uninstalling now also removes cached usage stats.
* Security review: checked permissions, input handling and output escaping, with no problems found.
* Translations: the note for translators on the "Add more" message now reaches them, and the translation template is updated.
* Tested with WordPress 7.1 and WooCommerce 11.2 on PHP 8.1 to 8.4.

= 1.1.0 =
* New: schedule any rule with a start and end date and time.
* New: Cart discount rule type, with an optional minimum cart subtotal.
* New: target products by tag or brand.
* New: "Add 2 more to get 15% off" messages on the product page and in the cart. Turn them off under Settings.
* New: Black Friday sale and Spend and save templates.
* Usage stats now include cart discounts.

= 1.0.0 =
* First release: product discounts, bulk and tiered pricing, rule templates, live preview, usage stats, sale badges, pricing table block and shortcode, Cart and Checkout block support.
