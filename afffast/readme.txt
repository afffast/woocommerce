=== AffFast ===
Contributors: afffast
Tags: woocommerce, affiliate, affiliate program, referral, tracking
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
WC requires at least: 8.2
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Run your affiliate program on AffFast. The plugin sends your WooCommerce orders to AffFast, so your publishers get their commission.

== Description ==

AffFast is an affiliate network. Publishers send visitors to your shop with AffFast links. This plugin tells AffFast which orders come from these visitors. AffFast then calculates the commission of each publisher.

* Enter one connect code. The plugin does the rest.
* It keeps the AffFast click of a visitor in a first-party cookie for the attribution days of your program.
* It sends an event when an order is paid, refunded or cancelled. It sends only the orders that AffFast can attribute: an order with an AffFast click or a coupon code, or a later order of a customer that came through AffFast.
* It sends the order value without tax and shipping.
* A later visit from another paid channel (for example Google Ads or another affiliate network) clears the AffFast click. So you never pay two networks for one order.
* It sends no email address and no name. A customer is an opaque value: a keyed hash that only your shop can make.
* It works with HPOS and with the block checkout.
* It works with the WP Consent API. It waits for the consent "marketing".

You need an AffFast account and a program. Make the account at [afffast.com](https://afffast.com).

= What the plugin stores in your shop =

* The click value (for example `Mb7Pq2Wn-0VxQm3a8KfZ2`) in the first-party cookie `afffast_click` and in the order. After a visit from another paid channel, the cookie has the value `other`.
* The settings of your program, a random ID of the install and a random secret salt, in the options of your site.

== External services ==

This plugin connects to the AffFast API (`https://api.afffast.com`). AffFast is the affiliate network that runs your program. The plugin needs the API to work.

The plugin sends data at these times:

* **When you click Connect** on the settings page, it sends the connect code to `https://api.afffast.com/direct/connect`. The answer has the settings of your program and the secret that signs the events.
* **When an order is paid, refunded or cancelled,** it sends a signed event to `https://api.afffast.com/direct/<program ID>/events`. It sends only the orders that AffFast can attribute to a publisher: an order with an AffFast click, an order with a coupon code (AffFast finds the coupons of your publishers), and a later order of a customer whose earlier order the plugin sent (for recurring commission). It sends no other order of your shop. A refund or a cancel goes only for an order that the plugin sent.
* **The fields of an event:** the order ID, the click value, the date, the currency, the amount without tax and shipping, the coupon code, the items (SKU, quantity and amount), the customer reference and the word "other" after a visit from another paid channel. A refund event has the refund ID and the refunded amount. A cancel event has the order ID and the date. The customer reference is a keyed hash (HMAC-SHA256) of the billing email address. The key is a random salt that stays in your shop, so AffFast cannot find the email address. The plugin never sends an email address, a name, an address or a payment detail.
* **When you click "Send a test event",** it sends a test order to the same address.

The visitors of your shop do not connect to AffFast. The plugin connects from your server only.

* AffFast terms of service: [https://afffast.com/terms](https://afffast.com/terms)
* AffFast terms for merchants: [https://afffast.com/terms/merchants](https://afffast.com/terms/merchants)
* AffFast privacy policy: [https://afffast.com/privacy](https://afffast.com/privacy)

== Installation ==

1. Install and activate the plugin. WooCommerce must be active.
2. Open WooCommerce, Settings, Integrations, AffFast.
3. Make a connect code in your AffFast program. Paste it in the field. Click Connect.
4. Click "Send a test event". AffFast shows the test in your program.

== Frequently Asked Questions ==

= Does the plugin work with a page cache? =

Yes. A small script sends the click to the plugin with a POST request. A page cache does not keep a POST request.

= Can I connect more than one program? =

No. A shop has one AffFast program. A new connect code replaces the connected program.

= Which channels clear the AffFast click? =

By default, a visit with one of these URL parameters: `awc`, `gclid`, `fbclid`, `msclkid`, `irclickid`, `cjevent` or `utm_medium=affiliate`. Change the list in your AffFast program. Then make a new connect code and connect again.

= An event did not arrive. What now? =

The plugin tries again after 1 minute, 5 minutes, 30 minutes, 2 hours, 6 hours, 12 hours and 24 hours. Then it stops. Look at the logs in WooCommerce, Status, Logs, source "afffast".

== Changelog ==

= 0.1.0 =
* First version.
