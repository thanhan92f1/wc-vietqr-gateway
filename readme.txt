=== VietQR Bank Transfer for WooCommerce ===
Contributors: thanhan92f1
Tags: woocommerce, vietqr, napas, bank transfer, vietnam
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Customers pay by scanning a VietQR code with any Vietnamese banking app. The QR code is generated on your server; orders stay on hold until you confirm the transfer.

== Description ==

VietQR is the interbank QR standard of NAPAS, supported by every Vietnamese banking app. This gateway shows a VietQR code that pre-fills your bank account, the exact order amount and a transfer content identifying the order.

* QR payload built by the plugin (EMVCo/NAPAS VietQR), image rendered on your server: no external API, no payment intermediary.
* Shown on the thank-you page, the "My account" order page and in customer e-mails (inline PNG).
* Orders are put on hold; you confirm them once the money is on your statement.
* Classic checkout and Cart/Checkout blocks, HPOS compatible.
* Templates can be overridden from your theme.

The store currency must be VND.

== Installation ==

1. Upload the release zip in Plugins > Add New > Upload Plugin and activate it.
2. Go to WooCommerce > Settings > Payments > VietQR bank transfer.
3. Choose your bank, enter the account number and holder name, and enable the method.

== Frequently Asked Questions ==

= Does the plugin confirm payments automatically? =

No. It never talks to a bank. Check your statement for the transfer content shown on the order and change the order status yourself.

= Why is the transfer content so restricted? =

EMVCo limits it to 25 characters and several banks reject punctuation, so only letters, digits and spaces are used. Vietnamese letters are transliterated.

== Changelog ==

= 0.1.0 =
* First release.
