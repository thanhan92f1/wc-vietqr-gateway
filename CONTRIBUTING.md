# Contributing

Thanks for taking the time to contribute!

## Development setup

```sh
git clone https://github.com/thanhan92f1/wc-vietqr-gateway.git
cd wc-vietqr-gateway
composer install
```

## Checks

These run in CI and must pass before a pull request is merged:

```sh
composer lint      # PHP_CodeSniffer with the WordPress Coding Standards
composer analyse   # PHPStan level 8 with WordPress and WooCommerce stubs
composer test      # PHPUnit unit tests (no WordPress needed)
```

Integration tests run inside the official WordPress test suite with
WooCommerce loaded, against MySQL. `bin/run-integration-tests.sh [wp] [wc]`
sets everything up the way CI does; it needs a disposable database and
reinstalls the plugin's dependencies with `--no-dev`.

## Encoder changes

The EMV/VietQR classes in `src/Emv` and `src/VietQr` do not depend on
WordPress. Any change there needs a test, and new known-answer vectors must
come from an independent source (a published specification example or a
payload produced by another implementation), not from this code's output.

## Bank list

Do not edit `src/Banks.php` by hand. Run `bin/update-banks.sh` (needs `curl`
and `jq`) and mention the source date in the pull request.

## Pull requests

1. Keep changes focused; one topic per pull request.
2. Add or update tests for behaviour changes.
3. Add a line to the `Unreleased` section of `CHANGELOG.md`.

## Building the zip

```sh
bin/build-zip.sh              # dist/wc-vietqr-gateway-<version>.zip + SHA256SUMS
```

The version in the plugin header, the `VERSION` constant and `Stable tag` in
`readme.txt` must match; the script refuses to build otherwise. Releases are
built by the `Release` workflow when a `v*` tag is pushed.
