# LoyaltyX – Loyalty Program, Points and Rewards for WooCommerce

**Contributors:** DevDiggers
**Plugin URI:** https://devdiggers.com/product/woocommerce-points-and-rewards/
**Author:** DevDiggers
**Author URI:** https://devdiggers.com/
**Version:** 1.1.3
**License:** GNU General Public License v3.0
**License URI:** http://www.gnu.org/licenses/gpl-3.0.html

**WordPress:** requires 6.5, tested up to 7.1
**WooCommerce:** requires 9.0.0, tested up to 11.0.1
**PHP:** requires 7.4

---

## Description

LoyaltyX runs a points based loyalty program on a WooCommerce store. Customers earn reward points when their orders reach the status you choose, see the balance in My Account and in a floating rewards widget, and convert points into a real WooCommerce coupon they apply at the cart or checkout.

This repository holds the free version. Pro features are listed below and are not part of this build.

## Intro video

[Watch the LoyaltyX intro video](https://www.youtube.com/watch?v=HyEl8VV0WjI)

---

## Free features

### Earning

- One global rate: points earned per unit of store currency
- Award points on the WooCommerce order statuses you select
- Revoke points on the statuses you select, for example refunded or cancelled
- Purchase amount earning rule with name, description, points value, icon, priority, and visibility to customers

### Redemption

- Points conversion rule: customer picks how many points to convert
- Creates a genuine `WC_Coupon`, so the discount behaves like any other coupon
- Custom coupon label, coupon expiry period, optional coupon sharing
- Partial redemption supported

### Storefront

- Floating rewards widget: balance, ways to earn, redemption options, earned coupons
  - Guest heading and message, logged-in greeting with `{user_name}`
  - Editable launcher label and Earn / Redeem / Rewards tab labels
  - Seven color controls, side and bottom spacing
  - Content loaded over Ajax
- Points messages on product (variation aware), shop loop, cart, checkout, order received, order view, and My Account
  - Each message: on/off, custom text, position picked from the WooCommerce hooks for that template
  - Shared styling: text/background/border color, font size, padding, margin, radius
- Points and Rewards tab in My Account with summary cards, earning list, redemption options, and a paginated log
- Rename points, singular and plural, across storefront, dashboard, widget, and emails

### Shortcodes

| Shortcode | Output |
|---|---|
| `[ddwcpr_points_dashboard]` | Full points and rewards dashboard |
| `[ddwcpr_available_points_value]` | Current customer's available balance |

Both names are editable under **LoyaltyX > Configuration > Shortcodes**.

### Emails

Editable heading, subject, and message body for:

- Points earned (with an editable reason line per activity type)
- Points redeemed
- Manual adjustment by an admin

### Admin

- Dashboard with store-wide program totals
- Users screen listing balances, searchable and paginated
- Manual adjustment for a single customer or a batch, with a note
- CSV import with column mapping, add or replace mode, batched over Ajax
- Points log covering every earn, redeem, and adjustment

### Technical

- Declares WooCommerce HPOS (`custom_order_tables`) compatibility
- Translation ready, `.pot` included, works with WPML, Polylang, Loco Translate
- Three custom tables: `ddwcpr_points_log`, `ddwcpr_earning_rules`, `ddwcpr_redeeming_rules`
- Filters and actions throughout, prefixed `ddwcpr_`
- Points messages hook into the classic WooCommerce cart and checkout templates

---

## Free vs Pro

| Capability | Free | Pro |
|---|---|---|
| Points on purchase amount | Yes | Yes |
| Points for products, referrals, signup, reviews, birthday, daily login, level-up | No | Yes |
| Points to coupon conversion | Yes | Yes |
| Fixed / percentage discount, free shipping, free product, Buy X Get Y, bundle rewards | No | Yes |
| Min and max redeemable points | No | Yes |
| Product, category, and sale item exclusions | No | Yes |
| User role, weekday, and date range conditions | No | Yes |
| Taxes, shipping, coupon handling and rounding in the calculation | No | Yes |
| Floating rewards widget | Yes | Yes |
| Widget position, device visibility, custom icon, logo, branding removal | No | Yes |
| My Account dashboard and shortcodes | Yes | Yes |
| My Account endpoint renaming and sidebar widgets | No | Yes |
| Editable storefront messages and emails | Yes | Yes |
| Manual adjustment, single and bulk | Yes | Yes |
| CSV import of balances | Yes | Yes |
| CSV export of balances | No | Yes |
| Points log | Yes | Yes |
| Points expiration, reminder emails, expiring points screen | No | Yes |
| Loyalty levels and badges | No | Yes |
| Per-customer analytics and revenue impact | No | Yes |

---

## Installation

1. Upload the plugin folder to `/wp-content/plugins/`, or install the zip from **Plugins > Add New > Upload Plugin**
2. Activate it. WooCommerce must be active
3. Follow the setup wizard, or open **LoyaltyX > Configuration**

---

## Configuration map

| Screen | What it sets |
|---|---|
| Configuration > General | Master on/off, award and revoke order statuses |
| Configuration > Display Messages | Point labels, message text, position, and styling per page |
| Configuration > Points Earning | Global points per currency unit |
| Configuration > Points Redeeming | Global points to currency conversion |
| Configuration > Layout | Dashboard icons, icon size, colors |
| Configuration > Rewards Widget | Launcher, content labels, colors, spacing |
| Configuration > Emails | Heading, subject, and body for the three notifications |
| Configuration > Shortcodes | Shortcode names |
| Points Rules | Earning and redeeming rules |
| Users | Balances, manual adjustment, CSV import |
| Logs | Every points event |

---

## Development

Compiled assets are built from `src/` with webpack and Babel.

```bash
npm install
npm run build     # production build
npm run watch     # rebuild on change
```

`npm run build:release` produces the distributable zip, filtered by `.distignore`.

---

## External services

Two admin-only requests to DevDiggers endpoints. Neither runs on the storefront and neither sends customer or order data.

- `https://devdiggers.com/wp-json/ddwcs/v1/plugins` returns the DevDiggers plugin list shown on the plugin dashboard
- The newsletter box, if an admin submits it, posts that email address and the site URL to `https://devdiggers.com/` to create a mailing list contact

[Terms and conditions](https://devdiggers.com/terms-and-conditions/) | [Privacy policy](https://devdiggers.com/privacy-policy/)

---

## Support

- Documentation: https://docs.devdiggers.com/woocommerce-points-and-rewards/
- Contact: https://devdiggers.com/contact/
- Email: support@devdiggers.com

---

## Changelog

### 1.2.0
- Upgraded to DevDiggers Framework 1.1.0: admin screens now open instantly without a full page reload, with skeleton placeholders while a screen loads.
- Improved list screens: the title action buttons, search box, bulk actions and pagination now follow one consistent layout.
- Fixed minor PHP warnings and JavaScript errors seen after in-place navigation.
- Bug fixes and stability improvements.

### 1.1.3
- Added the compatibility for WordPress 7.1 and WooCommerce 11.0.1.
- Added the LoyaltyX intro video to the plugin description.
- Bug fixes and stability improvements.

### 1.1.2
- Fixed guest checkouts collecting points into a single shared balance that any guest could redeem.
- Added the compatibility for WordPress 7.0.3 and WooCommerce 11.0.1.
- Bug fixes and stability improvements.

### 1.1.1
- Updated the DevDiggers Framework to the latest version.
- Bug fixes and stability improvements.

### 1.1.0
- Added the plugin setup wizard for a smoother onboarding experience.
- Added floating rewards widget with all customization options.
- Updated the framework to make the plugin faster and more stable.
- General performance improvements and code cleanup.

### 1.0.3
- Resolved the error showing on the activation of the plugin functionality.

### 1.0.2
- Resolved the issue of plugin conflict with other DevDiggers plugins.

### 1.0.1
- Updated DevDiggers Framework code
- Confirmed compatibility with WooCommerce 10.6.1 and WordPress 6.9.4
- Resolved reward coupon generation issue

### 1.0.0
- Initial release

---

## About DevDiggers

DevDiggers builds WordPress and WooCommerce plugins. More at [devdiggers.com](https://devdiggers.com/).
