=== LoyaltyX – Loyalty Program, Points and Rewards for WooCommerce ===

Contributors: DevDiggers
Plugin URI: https://devdiggers.com/product/woocommerce-points-and-rewards/
Author: DevDiggers
Author URI: https://devdiggers.com/
Version: 1.3.1
License: GNU General Public License v3.0
License URI: http://www.gnu.org/licenses/gpl-3.0.html
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 9.0.0
WC tested up to: 11.0.1
Stable tag: 1.3.1
Tags: points and rewards, loyalty program, reward points, woocommerce rewards, customer rewards

Run a WooCommerce loyalty program where customers earn reward points on orders and redeem them for discount coupons at cart or checkout.

== Description ==

LoyaltyX is a free **[WooCommerce points and rewards plugin](https://devdiggers.com/product/woocommerce-points-and-rewards/)** for store owners who want repeat orders instead of one-time buyers.

Customers earn reward points when their orders reach the status you choose, see their balance in My Account, and turn those points into a real WooCommerce coupon they can apply at the cart or checkout. You set the earning rate, the redemption rate, and the wording your shoppers see. No monthly SaaS fee and no developer needed.

A setup wizard walks you through the basic rules on activation, so a working loyalty program is running a minute after install.

= Watch LoyaltyX in action =

https://www.youtube.com/watch?v=HyEl8VV0WjI

= Quick Links =

* [View Free Demo](https://demo.devdiggers.com/woocommerce-loyaltyx-free/)
* [View Pro Demo](https://demo.devdiggers.com/woocommerce-loyaltyx/)
* [Full Documentation](https://docs.devdiggers.com/woocommerce-points-and-rewards/)
* [Free vs Pro Comparison](https://devdiggers.com/product/woocommerce-points-and-rewards/#free-vs-pro)
* [Upgrade to Pro](https://devdiggers.com/product/woocommerce-points-and-rewards/)

= What the free version does =

* Customers earn points on every order, using one global rate you set
* Points convert into a WooCommerce coupon customers apply at cart or checkout
* Floating rewards widget on the storefront, styled with your colors
* Points and Rewards dashboard inside My Account, plus two shortcodes
* Earn points messages on product, shop, cart, checkout, and order pages
* Manual points adjustments for one customer or many at once
* CSV import so you can bring balances over from another loyalty plugin
* Full points log of every earn, redeem, and adjustment
* Points revoked automatically on the order statuses you pick, such as refunded or cancelled
* Compatible with WooCommerce High-Performance Order Storage (HPOS)

= How it works =

1. Install and activate the plugin
2. Follow the setup wizard to set your earning and redemption rates
3. Match the rewards widget colors to your theme
4. Customers start collecting points on their next order

Shoppers check their balance in My Account or in the floating widget, redeem points for a coupon, and apply it to their order.

= Why stores add a points program =

A customer who buys once has no particular reason to come back to your store rather than the next search result. A points balance is that reason. It only works if shoppers can see the balance and spend it without asking support how, which is why LoyaltyX puts the balance on the product page, the cart, the checkout, and a widget that follows the customer around the store.

== Free version features ==

=== Earn points on WooCommerce purchases ===

Set one global earning rate and the plugin handles the rest.

* Define how many points a customer earns per unit of store currency, for example 10 points per $1
* Choose which WooCommerce order statuses award points, such as processing or completed
* Choose which statuses revoke points, such as refunded or cancelled
* Create a purchase amount earning rule with its own name, description, points value, icon, and priority
* Show or hide each rule from the customer-facing list of ways to earn
* Turn the whole program on or off from one setting while you make changes

=== Redeem points for discounts at cart and checkout ===

Redemption creates a genuine WooCommerce coupon, so it behaves like any other coupon in your store and shows up in order records.

* Set the conversion rate, for example 100 points equals $1 off
* Customers choose how many points to convert, so partial redemption works out of the box
* Coupons carry your own label, and you can set an expiry period for them
* Optionally let customers share a reward coupon
* Customers apply the coupon from their dashboard or the rewards widget

=== Floating rewards widget ===

A slide-out rewards panel sits on the storefront so the program stays visible without a dedicated page.

* Shows the current balance, the ways to earn, redemption options, and coupons already earned
* Separate heading and message for guests, inviting them to sign up and start earning
* Greeting for logged-in customers, with `{user_name}` for the customer name
* Rename the launcher button and the Earn, Redeem, and Rewards tabs
* Set the primary, text, background, card, border, and muted colors
* Adjust side and bottom spacing so the launcher clears other floating elements
* Loads its content over Ajax

=== Points and rewards dashboard in My Account ===

Logged-in customers get a Points and Rewards tab in My Account with everything in one place.

* Summary cards for total earned, available balance, and redeemed points
* The list of ways to earn points, with your own icons and descriptions
* Redemption options and the coupons the customer already holds
* A paginated points log with dates and reasons
* Icon set, icon size, card colors, and table header colors are all editable

Shortcodes included:
`[ddwcpr_points_dashboard]` shows the full dashboard on any page
`[ddwcpr_available_points_value]` shows the current customer's balance
Both shortcode names can be renamed under Configuration, Shortcodes.

=== Points messages across the storefront ===

Every message is optional, editable, and positioned with a WooCommerce hook you pick from a list.

* Product page, including the correct value for the selected variation
* Shop and category product cards
* Cart page, both the points this order will earn and the balance available to redeem
* Checkout page, same pair of messages
* Order received and order view pages
* My Account page
* Shared styling for text color, background, border, font size, padding, margin, and radius

=== Rename points to fit your brand ===

Set a singular and plural label once, and the new wording follows through the storefront messages, the dashboard, the widget, and the emails. Stars, Credits, Coins, or anything else.

=== Customer emails you can edit ===

Three notifications ship in the free version and each one has its own heading, subject, and message body.

* Points earned
* Points redeemed
* Manual adjustment made by an admin

The reason line inside the earned email is editable per activity type.

=== Admin management ===

Everything lives under the LoyaltyX menu in wp-admin.

* Dashboard with program totals across your store
* Users screen listing every customer with their balance, searchable and paginated
* Manual adjustment screen to add or deduct points with a note, for a single customer or a batch of them
* CSV import that maps your columns to users and points, and runs in batches for large files
* Logs screen with a searchable record of every points event

=== AI assistants (MCP) ===

Ask Claude, ChatGPT, Cursor, VS Code or any MCP client about your points program in plain words, such as "How is the loyalty program doing?" or "How many points does this customer have?"

* Tools for the program overview, a points report for any period, customers and their balances, top customers, one customer's account, the points history, earning and redeeming rules and reward coupons
* A Loyalty program health review prompt
* An optional tool to add or deduct a customer's points with a required reason, through the same ledger and email as Manual Adjustment. It stays off until you allow changes, and every change is logged under WooCommerce > Status > Logs
* Managed in DevDiggers Plugins > AI & MCP, with an on / off switch per plugin and per write tool
* Needs WordPress 6.9 or later and the MCP Adapter, which WooCommerce 10.3 and later bundles
* Developers: the abilities live in `includes/integrations/mcp-integration.php`; add, change or remove one with the `ddwcpr_mcp_abilities` filter

=== Compatibility and translation ===

* Declares compatibility with WooCommerce High-Performance Order Storage
* Ships with a `.pot` file and works with WPML, Polylang, and Loco Translate
* Points messages hook into the standard WooCommerce cart and checkout templates
* Works alongside your existing payment gateways and coupons, since rewards are normal WooCommerce coupons
* Hooks and filters throughout for developers

[View the free version demo](https://demo.devdiggers.com/woocommerce-loyaltyx-free/)

== LoyaltyX Pro ==

Pro is for stores that have a points program running and now want more reasons for customers to come back, plus deeper reporting. The [Pro version](https://devdiggers.com/product/woocommerce-points-and-rewards/) adds:

=== More ways to earn ===

* Points for specific products
* Referral program
* Sign-up bonus
* Product review rewards
* Daily login rewards
* Birthday rewards
* Bonus points on reaching a new level

=== More reward types ===

* Fixed amount discount rewards
* Percentage discount rewards
* Free shipping rewards
* Free product rewards
* Buy X Get Y rewards
* Product bundle rewards

=== Rules, limits, and targeting ===

* Minimum and maximum redeemable points
* Minimum order value and maximum points per order
* Exclude products, categories, and sale items from earning or redemption
* Restrict rules to user roles, days of the week, or a date range
* Cart amount and balance conditions on redemption rules
* Include or exclude taxes, shipping, and coupon discounts in the calculation, plus rounding control

=== Levels, expiration, and reporting ===

* Loyalty levels and badges with automatic assignment and progress tracking
* Points expiration with reminder and expiry emails
* Expiring points dashboard with filtering
* Per-customer analytics with earning sources and revenue impact
* CSV export of balances
* Widget position, device visibility, custom launcher icon, logo, and branding removal
* My Account endpoint renaming and sidebar widgets

[View the Pro demo](https://demo.devdiggers.com/woocommerce-loyaltyx/)
[Compare Free and Pro](https://devdiggers.com/product/woocommerce-points-and-rewards/#free-vs-pro)

= A note from the founder =

Hi, I am Yash Kapoor, founder of DevDiggers. Stores pay for ads to win a customer and then lose them after one order. I built this plugin to give shoppers a points balance worth coming back for without a monthly loyalty SaaS bill. My team keeps it updated for every new WooCommerce release, and the developers who wrote it answer the support forum.

Have a question? Ask in the support forum or message me directly on [LinkedIn](https://www.linkedin.com/in/iamyashkapoor/).

== Installation ==

= Automatic installation =

1. Go to Plugins, Add New in your WordPress admin
2. Search for LoyaltyX Points and Rewards for WooCommerce
3. Click Install Now, then Activate
4. Follow the setup wizard, or go to LoyaltyX, Configuration

= Manual installation =

1. Download the plugin zip file
2. Go to Plugins, Add New, Upload Plugin
3. Upload the zip and activate it

You can also upload the plugin folder to `/wp-content/plugins/` over FTP and activate it from the Plugins screen. WooCommerce must be installed and active.

== Frequently Asked Questions ==

= How do I set up a loyalty program in WooCommerce? =

Activate the plugin and the setup wizard asks for the two numbers that matter: how many points a customer earns per unit of currency, and how many points equal one unit of discount. Everything else has a working default. You can change all of it later under LoyaltyX, Configuration.

= How do customers earn reward points? =

On purchases. Points are calculated from the order total using your global rate and are added when the order reaches one of the statuses you selected under Configuration, General, usually processing or completed. Earning for other activities such as referrals, sign-ups, reviews, birthdays, and daily logins is part of Pro.

= How do customers redeem points for a discount? =

From the Points and Rewards dashboard in My Account or from the floating rewards widget. The customer chooses how many points to convert, the plugin creates a WooCommerce coupon for the matching amount, and the customer applies it at the cart or checkout. Partial redemption is supported, so nobody has to spend their whole balance at once.

= Can I import points from another loyalty plugin? =

Yes. Go to LoyaltyX, Users, Import and upload a CSV. You map your own columns to the user and points fields, choose whether to add to or replace existing balances, and the import runs in batches so large files do not time out.

= How do I give a customer points manually? =

Open LoyaltyX, Users, Manual Adjustment. Pick one customer or several, enter a positive or negative amount, and add a note. The adjustment shows up in the customer's log with your note, and the manual adjustment email goes out.

= Can I rename Points to Credits or Stars? =

Yes. Set a singular and plural label under Configuration, Display Messages. The new wording is used on product pages, cart, checkout, the My Account dashboard, the rewards widget, and the emails.

= What is the floating rewards widget? =

A launcher button that sits in the corner of your storefront and opens a rewards panel. Customers see their balance, the ways to earn, what they can redeem, and the coupons they already have, without leaving the page. Guests see a sign-up message instead. Enable it and set the colors under Configuration, Rewards Widget.

= What happens to points if an order is refunded or cancelled? =

Points earned on that order are taken back automatically. You decide which order statuses trigger this under Configuration, General, and the reversal is written to the customer's log with the reason.

= Do reward points expire? =

Not in the free version. Points expiration, reminder emails before expiry, and the expiring points dashboard are Pro features.

= Where can I show the points balance outside My Account? =

Use `[ddwcpr_available_points_value]` for the balance on its own, or `[ddwcpr_points_dashboard]` for the full dashboard. Both work in pages, page builders, and widget areas, and both shortcode names can be changed under Configuration, Shortcodes.

= Does it work with HPOS? =

Yes. The plugin declares compatibility with WooCommerce High-Performance Order Storage and needs no extra setup when HPOS is enabled.

= Can I change where the points messages appear? =

Yes. Each message has a position setting listing the standard WooCommerce hooks for that template, so you can move the checkout message above the order review, after the payment section, and so on. Any message you do not want can be switched off.

= Is it translation ready? =

Yes. A `.pot` file is included and the plugin works with WPML, Polylang, and Loco Translate. Customer-facing text is also editable directly in the settings, which is often quicker than translating.

= What is the difference between free and Pro? =

Free covers purchase-based earning, points to coupon redemption, the customer dashboard, the rewards widget, storefront messages, editable emails, manual adjustments, CSV import, and the points log. Pro adds referrals, sign-up, review, birthday and daily login earning, more reward types such as free shipping and free products, loyalty levels and badges, points expiration, rule conditions and exclusions, per-customer analytics, and CSV export. The full list is at [devdiggers.com](https://devdiggers.com/product/woocommerce-points-and-rewards/#free-vs-pro).

= Can I try it before installing? =

Yes. The free demo is at [demo.devdiggers.com/woocommerce-loyaltyx-free/](https://demo.devdiggers.com/woocommerce-loyaltyx-free/) and the Pro demo is at [demo.devdiggers.com/woocommerce-loyaltyx/](https://demo.devdiggers.com/woocommerce-loyaltyx/).

= Where do I get support? =

Use the support forum on WordPress.org for the free version. Setup guides for every screen are at [docs.devdiggers.com](https://docs.devdiggers.com/woocommerce-points-and-rewards/).

== External services ==

This plugin connects to two DevDiggers endpoints from the WordPress admin. Neither is used on the storefront and neither sends customer or order data.

**DevDiggers plugin directory API**

The DevDiggers plugin dashboard screen requests the list of DevDiggers plugins from `https://devdiggers.com/wp-json/ddwcs/v1/plugins` so it can show which of them are installed on your site. The request sends no site or personal data beyond the plugin's user agent string, and the response is only a plugin list.

**DevDiggers newsletter subscription**

If an administrator enters an email address in the newsletter box inside the plugin dashboard and submits it, that email address and your site URL are sent to `https://devdiggers.com/` to create a contact in the DevDiggers mailing list. Nothing is sent unless the form is submitted.

Both endpoints are operated by DevDiggers Technologies. See the [terms and conditions](https://devdiggers.com/terms-and-conditions/) and the [privacy policy](https://devdiggers.com/privacy-policy/).

== Source code and build tools ==

The JavaScript and CSS shipped in this plugin are compiled with webpack and Babel from the uncompiled sources in the `src/` directory. The full source, including build configuration, is available at [github.com/DevDiggers-Technologies/loyaltyx-for-woocommerce](https://github.com/DevDiggers-Technologies/loyaltyx-for-woocommerce).

To build the assets:

1. `npm install`
2. `npm run build` for a production build, or `npm run watch` while developing

== Screenshots ==

1. Admin dashboard with program totals across all customers
2. Points and Rewards dashboard in My Account, showing balance, total earned, and total redeemed
3. Ways to earn points listed for the customer with point values
4. Redemption section where the customer converts points into a discount coupon
5. Customer rewards and points history with dates and reasons
6. Floating rewards widget open on the storefront
7. Shop page product cards showing the points each product earns
8. Product page points message shown before add to cart
9. Cart page with the points this order earns and the redemption prompt
10. Checkout page showing pending points and the redemption option
11. Rewards popup on cart and checkout
12. Setup wizard for configuring the program on activation
13. Users screen in admin listing each customer's points balance
14. Points log in admin covering every points event in the store
15. Order received page showing the points earned on the order

== Changelog ==

= 1.3.1 =
* Fixed: With a DevDiggers Pro plugin active, the site could stop with "Class DevDiggers_Notifications not found" or "Call to undefined function ddfw_register_plugin_for_updates()" when this plugin carried a newer DevDiggers framework than the Pro plugin. The Pro plugin's framework now always runs when one is active (DevDiggers framework 1.3.2).

= 1.3.0 =
* Added AI assistants (MCP): ask Claude, ChatGPT, Cursor, VS Code or any MCP client about your points program, points reports, customers and their balances, top customers, the points history, earning and redeeming rules and reward coupons. An optional tool adds or deducts a customer's points with a required reason; it stays off until you allow changes.
* Added the DevDiggers Plugins > AI & MCP page: connect Claude, ChatGPT, Claude Code, Codex, Cursor, VS Code or any MCP client by signing in and clicking Allow in WordPress, with nothing to copy. Switch each plugin and each write tool on or off, test tools in the Try panel and review every call in the activity log.
* Added a Search button in the plugin header (or press Ctrl/Cmd + K) that finds members, points logs, rules, reward coupons and settings from any plugin screen.
* Added a filter for developers to change the points an order earns.
* Improved the Dashboard cards. Each one now shows the previous period's figure or a short note, compares with a previous period of the same length, and no longer shows a misleading percentage when the previous period had nothing to compare with.
* Improved the Dashboard Recent Activities and Top Customers lists, which now show avatars and link to each customer's points page.
* Improved the points rule screens: the start and end dates now sit under an Active Dates label with clearer help text.
* Updated the bundled DevDiggers framework to 1.3.1. The title bar with the Save button now stays visible on desktop while you scroll an edit screen, and admin charts and pickers no longer break when another theme or plugin replaces the shared select2 script.
* Fixed LoyaltyX emails never being sent. They are now registered before WooCommerce loads its email list.
* Fixed the Total Discount Given card always showing its change in red. A rise now shows red and a fall shows green.
* Fixed the Revenue with Rewards card: it now compares with the previous period's revenue instead of showing 0, and a rise shows green.
* Security: manual points adjustment, points import and the user list now check the user's permission.

= 1.2.0 =
* Upgraded to DevDiggers Framework 1.1.0: admin screens now open instantly without a full page reload, with skeleton placeholders while a screen loads.
* Improved list screens: the title action buttons, search box, bulk actions and pagination now follow one consistent layout.
* Fixed minor PHP warnings and JavaScript errors seen after in-place navigation.
* Bug fixes and stability improvements.

= 1.1.3 =
* Added the compatibility for WordPress 7.1 and WooCommerce 11.0.1.
* Added the LoyaltyX intro video to the plugin description.
* Bug fixes and stability improvements.

= 1.1.2 =
* Fixed guest checkouts collecting points into a single shared balance that any guest could redeem.
* Added the compatibility for WordPress 7.0.3 and WooCommerce 11.0.1.
* Bug fixes and stability improvements.

= 1.1.1 =
* Updated the DevDiggers Framework to the latest version.
* Bug fixes and stability improvements.

= 1.1.0 =
* Added the plugin setup wizard for a smoother onboarding experience.
* Added floating rewards widget with all customization options.
* Updated the framework to make the plugin faster and more stable.
* General performance improvements and code cleanup.

= 1.0.3 =
* Resolved the error showing on the activation of the plugin functionality.

= 1.0.2 =
* Resolved the issue of plugin conflict with other DevDiggers plugins.

= 1.0.1 =
* Updated DevDiggers Framework code
* Confirmed compatibility with WooCommerce 10.6.1 and WordPress 6.9.4
* Resolved reward coupon generation issue

= 1.0.0 =
* Initial release
