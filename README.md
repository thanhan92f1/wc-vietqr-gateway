# VietQR Bank Transfer for WooCommerce

A WooCommerce payment gateway for the way most Vietnamese shops actually get
paid: the customer scans a **VietQR** code with their banking app and makes an
instant NAPAS 247 transfer to the shop's bank account. The plugin builds the
QR payload itself (no third-party QR or payment service), renders it on the
server and shows it on the thank-you page and in the order email. Orders stay
**on hold** until the merchant has seen the money arrive and confirms them.

> Status: work in progress, first release pending.

## Why

VietQR is a profile of the public EMVCo Merchant-Presented QR specification
(NAPAS GUID `A000000727`, bank BIN + account number, service code `QRIBFTTA`).
Every Vietnamese banking app can scan it and pre-fills the account, amount and
transfer content, which removes the typing errors that make manual bank
transfers painful to reconcile. WooCommerce's built-in "Direct bank transfer"
method only prints the account details, and the existing VietQR plugins
either depend on a hosted payment service or call an external image API with
the order data.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
