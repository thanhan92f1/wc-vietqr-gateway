# Security Policy

## Supported versions

Only the latest released minor version receives security fixes.

## Reporting a vulnerability

Please do **not** open a public issue for security problems.

Report it privately through GitHub's
[private vulnerability reporting](https://github.com/thanhan92f1/wc-vietqr-gateway/security/advisories/new)
("Security" tab -> "Report a vulnerability"). You should get a first answer within
7 days. Once a fix is available a security advisory will be published and you will
be credited unless you prefer otherwise.

In scope, for example: a way to make the plugin show a QR code or bank details
for an account other than the one configured by the shop, showing one customer's
order payment details to another visitor, stored XSS through settings or order
data, and anything that changes an order's status without the merchant.

Out of scope: the plugin never talks to a bank and never marks orders as paid,
so it cannot detect fraudulent transfers; merchants must check their bank
statement before confirming an order.
