# VietQR Bank Transfer for WooCommerce

[![CI](https://github.com/thanhan92f1/wc-vietqr-gateway/actions/workflows/ci.yml/badge.svg)](https://github.com/thanhan92f1/wc-vietqr-gateway/actions/workflows/ci.yml)

A WooCommerce payment gateway for the way most Vietnamese shops actually get
paid: the customer scans a **VietQR** code with their banking app and makes an
instant NAPAS 247 transfer to the shop's own bank account.

* The QR payload is built by the plugin itself (an EMVCo TLV encoder with the
  NAPAS VietQR profile) and the image is rendered **on your server**. No order
  data is sent to a QR API or a payment intermediary.
* The code pre-fills the bank, account number, exact amount and a transfer
  content that identifies the order (`DH1042` by default), so payments are easy
  to find on the bank statement.
* Shown on the thank-you page, on the order page in "My account" and in the
  customer e-mails (as an inline PNG that Gmail and Outlook display), with the
  bank details as text next to it.
* Orders stay **on hold** until you have seen the money arrive and confirm them.
  The plugin never talks to a bank and never marks an order as paid by itself.
* Works with the classic checkout and the Cart/Checkout blocks, and with HPOS.

## Why

VietQR is the national interbank QR standard run by NAPAS. It is a profile of
the public EMVCo Merchant-Presented QR specification: template ID 38 with the
NAPAS GUID `A000000727`, the bank's BIN and the account number, service code
`QRIBFTTA` (to account) or `QRIBFTTC` (to card), currency 704, the amount and
the transfer content in the additional data field, protected by a CRC-16.
Every Vietnamese banking app can scan it, which removes the typing errors that
make manual bank transfers painful to reconcile.

WooCommerce's built-in "Direct bank transfer" only prints the account details.
Shops keep asking for a VietQR option, and the existing plugins either need an
account with a hosted payment service, call a third-party image API with the
order data, or keep basics behind a paid tier:

* [Vietnam Store Toolkit for WooCommerce](https://wordpress.org/plugins/yoohw-vietnam-store-tools/) adds VietQR to the BACS method.
* [payOS](https://wordpress.org/plugins/payos/), [HENO Tingee Gateway](https://wordpress.org/plugins/heno-tingee-gateway-for-woocommerce/) and MONA Pay generate VietQR codes through their own services.
* NAPAS launched VietQR in 2021 to standardise QR transfers across banks
  ([report](https://www.thestar.com.my/aseanplus/aseanplus-news/2021/06/16/vietqr-launched-to-promote-digital-transformation-in-banking-sector)).

This plugin is the small, dependency-light, self-hosted option: GPL, no
account anywhere, no external requests.

## Requirements

* WordPress 6.6+, WooCommerce 9.0+, PHP 8.2+ with `mbstring`
* Store currency **VND** (VietQR transfers are in dong only; the method is
  hidden for other currencies)
* `gd` for the QR image in e-mails and the "save image" link (optional: without
  it e-mails contain the bank details as text only)

## Installation

1. Download `wc-vietqr-gateway-<version>.zip` from the
   [latest release](https://github.com/thanhan92f1/wc-vietqr-gateway/releases/latest)
   and check it against `SHA256SUMS`:
   `sha256sum -c SHA256SUMS`.
2. In WordPress go to **Plugins > Add New > Upload Plugin** and upload the zip
   (it already contains its `vendor/` directory).
3. Go to **WooCommerce > Settings > Payments > VietQR bank transfer**, choose
   your bank, enter the account number and the account holder name exactly as
   the bank shows it, and enable the method.

Installing from a git checkout needs `composer install --no-dev` in the plugin
folder.

## Settings

| Setting | Notes |
| --- | --- |
| Bank | NAPAS BIN of the bank holding the account. Missing banks can be added with the `wc_vietqr_banks` filter. |
| Account number | Letters and digits, at most 19; spaces, dots and dashes are removed. |
| Account holder | Shown to the customer so they can check the beneficiary. Not part of the QR code. |
| Transfer content | Template with `{order_number}` and/or `{order_id}`. Letters, digits and spaces only (Vietnamese letters are transliterated: "Thanh toán" becomes "Thanh toan"), at most 25 characters with a 10-digit order number. Default `DH{order_number}`. |
| Instructions | Optional text below the QR code and in e-mails. |

The bank, account and transfer content are **copied onto each order** when it
is placed. Changing the settings later never changes the QR code of an order a
customer has already received.

## Customising

Templates can be overridden from a theme:

```text
yourtheme/woocommerce/vietqr/payment-details.php        (pages and HTML e-mails)
yourtheme/woocommerce/vietqr/payment-details-plain.php  (plain-text e-mails)
```

Add a bank that is not in the bundled list:

```php
add_filter( 'wc_vietqr_banks', function ( array $banks ): array {
	$banks[] = array( 'bin' => '970499', 'short_name' => 'Example Bank', 'name' => 'Example Bank Ltd' );
	return $banks;
} );
```

The encoder is usable on its own, for example to print a static code:

```php
use WcVietQr\VietQr\Payload;

$payload = new Payload( '970436', '0011001234567', 150000, 'DH1042' );
echo $payload->encode();
// 00020101021238570010A00000072701270006970436011300110012345670208QRIBFTTA...6304XXXX

$decoded = Payload::decode( $scanned_string ); // throws WcVietQr\Emv\MalformedPayload
```

## How payments are confirmed

They are not, automatically: when the transfer shows up on your account,
open the order (its transfer content is shown under the billing address) and
change the status to *Processing*. Bank webhooks or statement polling are out
of scope; each bank's API is different and many need a contract.

## Bank list

`src/Banks.php` is generated by `bin/update-banks.sh` from the public VietQR
bank list (<https://api.vietqr.io/v2/banks>), which republishes the BINs that
NAPAS assigns to its members; it was last generated on 2026-12-27. The
well-known BINs are spot-checked in the tests. A BIN that is wrong or missing
can be fixed with the filter above while a correction is released.

## Limitations

* VND only, one receiving account per shop.
* The transfer content is limited to 25 ASCII letters, digits and spaces
  (EMVCo limit for ID 62-08; several banks reject punctuation).
* Customers can edit the amount or content in some banking apps; always check
  the bank statement before shipping.
* The QR image in e-mails needs mail to go through PHPMailer (WordPress'
  default and SMTP plugins). Mailers that replace `wp_mail()` with an HTTP API
  get the text details only.
* The Composer dependency (chillerlan/php-qrcode) is bundled unprefixed; if
  another plugin loads an incompatible major version of it first, one of the
  two may break.
* The checkout block shows the method's title and description; the QR code
  itself appears on the order confirmation page, as with the classic checkout.

## Development

See [CONTRIBUTING.md](CONTRIBUTING.md). CI runs WPCS, PHPStan (level 8), the
unit tests on PHP 8.2-8.4, integration tests inside the WordPress test suite
with WooCommerce (latest, and WordPress 6.6 with WooCommerce 9.0), and builds
the zip and places a real order with it in a throwaway site.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

The release zip bundles chillerlan/php-qrcode (MIT; dual-licensed MIT/Apache-2.0,
used here under MIT) and chillerlan/php-settings-container (MIT), with their
licence files in `vendor/`. php-qrcode also contains a QR *reader* ported from
ZXing that is Apache-2.0 only (see its `NOTICE`); the plugin never uses it at
run time, and Apache-2.0 code may be combined with GPL code under GPL-3.0,
which the "or later" clause of this plugin's licence permits.
