#!/usr/bin/env bash
#
# Builds the installable plugin zip (runtime vendor/ included) and SHA256SUMS
# into dist/.
#
# The sources come from `git archive`, so development files marked
# export-ignore in .gitattributes (tests, CI, tooling) are left out and only
# committed files are shipped. Runtime Composer dependencies are then
# installed into the build directory with --no-dev.
#
# Usage: bin/build-zip.sh [<version>]   (defaults to the version in the plugin header)

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SLUG="wc-vietqr-gateway"
HEADER_VERSION="$(sed -n 's/^ \* Version: *//p' "${ROOT}/${SLUG}.php")"
VERSION="${1:-$HEADER_VERSION}"
BUILD="${ROOT}/build/${SLUG}"

fail() { echo "error: $*" >&2; exit 1; }

# Every place that carries the version must agree before anything is shipped.
[[ "$HEADER_VERSION" == "$VERSION" ]] || fail "plugin header says ${HEADER_VERSION}, expected ${VERSION}"
grep -q "^const VERSION = '${VERSION}';\$" "${ROOT}/${SLUG}.php" || fail "VERSION constant is not ${VERSION}"
grep -q "^Stable tag: ${VERSION}\$" "${ROOT}/readme.txt" || fail "readme.txt Stable tag is not ${VERSION}"

rm -rf "${ROOT}/build" "${ROOT}/dist"
mkdir -p "${ROOT}/build" "${ROOT}/dist"
git -C "$ROOT" archive --format=tar --prefix="${SLUG}/" HEAD | tar -x -C "${ROOT}/build"

composer install --working-dir="$BUILD" --no-dev --no-interaction --no-progress --optimize-autoloader --classmap-authoritative
rm -f "${BUILD}/composer.lock"

for file in "${SLUG}.php" readme.txt LICENSE uninstall.php vendor/autoload.php assets/js/blocks.js \
    templates/vietqr/payment-details.php templates/vietqr/payment-details-plain.php \
    vendor/chillerlan/php-qrcode/LICENSE-MIT vendor/chillerlan/php-qrcode/NOTICE; do
    [[ -f "${BUILD}/${file}" ]] || fail "missing ${file} in the build"
done
[[ ! -e "${BUILD}/tests" ]] || fail "tests/ must not be shipped"
[[ ! -e "${BUILD}/vendor/phpunit" ]] || fail "dev dependencies must not be shipped"

# Every shipped PHP file must at least parse.
find "$BUILD" -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null

(cd "${ROOT}/build" && zip -qr "../dist/${SLUG}-${VERSION}.zip" "$SLUG")
(cd "${ROOT}/dist" && sha256sum "${SLUG}-${VERSION}.zip" > SHA256SUMS && cat SHA256SUMS)
