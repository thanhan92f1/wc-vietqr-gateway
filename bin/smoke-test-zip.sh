#!/usr/bin/env bash
#
# Installs WooCommerce and the built zip into a throwaway WordPress site with
# WP-CLI, places a real order through the gateway and checks the thank-you
# page over HTTP.
#
# Usage: bin/smoke-test-zip.sh <zip> <wordpress-path>
# Needs WP-CLI (installed if missing), MySQL (DB_* variables), curl and php.

set -euo pipefail

ZIP="$(realpath "${1:?Usage: smoke-test-zip.sh <zip> <wordpress-path>}")"
WP_PATH="${2:?Usage: smoke-test-zip.sh <zip> <wordpress-path>}"
PORT="${PORT:-8089}"
URL="http://127.0.0.1:${PORT}"
DB_NAME="${DB_NAME:-wordpress}"
DB_USER="${DB_USER:-root}"
DB_PASS="${DB_PASS:-root}"
DB_HOST="${DB_HOST:-127.0.0.1}"

if ! command -v wp >/dev/null 2>&1; then
    curl -fsSL --retry 5 --retry-all-errors --retry-delay 5 -o /tmp/wp-cli.phar \
        https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
    chmod +x /tmp/wp-cli.phar
    sudo mv /tmp/wp-cli.phar /usr/local/bin/wp
fi
WP=(wp --path="$WP_PATH")

"${WP[@]}" core download --force --quiet
"${WP[@]}" config create --dbname="$DB_NAME" --dbuser="$DB_USER" --dbpass="$DB_PASS" \
    --dbhost="$DB_HOST" --skip-check --force
"${WP[@]}" core install --url="$URL" --title="Smoke test" --admin_user=admin \
    --admin_password="$(openssl rand -hex 16)" --admin_email=admin@example.com --skip-email
"${WP[@]}" plugin install woocommerce --activate
# WooCommerce schedules a redirect to its setup wizard on activation; WP-CLI
# stops any later command that triggers it (silently, exit code 0).
"${WP[@]}" transient delete _wc_activation_redirect
# New stores start in "coming soon" mode, which hides every page from visitors.
"${WP[@]}" option update woocommerce_coming_soon no
"${WP[@]}" plugin install "$ZIP" --activate
"${WP[@]}" plugin list --fields=name,status,version
"${WP[@]}" plugin is-active wc-vietqr-gateway || { echo "the plugin is not active" >&2; exit 1; }

"${WP[@]}" option update woocommerce_currency VND
"${WP[@]}" option update woocommerce_price_num_decimals 0
"${WP[@]}" option update woocommerce_vietqr_settings --format=json \
    '{"enabled":"yes","title":"Bank transfer (VietQR)","description":"","bank_bin":"970436","account_number":"0011001234567","account_name":"NGUYEN VAN A","transfer_template":"DH{order_number}","instructions":""}'

FAILURES=0
contains() { grep -qF -- "$1" <<<"$2" && echo yes || echo no; }
check() { # name expected actual
    if [[ "$2" == "$3" ]]; then echo "ok   - $1"; else echo "FAIL - $1 (expected '$2', got '$3')"; FAILURES=$((FAILURES + 1)); fi
}

check "gateway is registered and available" "yes" \
    "$("${WP[@]}" eval 'echo ( WC()->payment_gateways()->get_available_payment_gateways()["vietqr"] ?? null ) ? "yes" : "no";')"

# Place an order the way checkout does: create it, then let the gateway process it.
ORDER_JSON="$("${WP[@]}" eval '
    $product = new WC_Product_Simple();
    $product->set_name( "Smoke test product" );
    $product->set_regular_price( "125000" );
    $product->save();
    $order = wc_create_order();
    $order->add_product( $product, 2 );
    $order->set_currency( "VND" );
    $order->set_billing_email( "customer@example.com" );
    $order->set_payment_method( "vietqr" );
    $order->calculate_totals( false );
    $order->save();
    $result  = WC()->payment_gateways()->payment_gateways()["vietqr"]->process_payment( $order->get_id() );
    $order   = wc_get_order( $order->get_id() );
    $payment = \WcVietQr\OrderPayment::for_order( $order );
    echo wp_json_encode( array(
        "result"  => $result["result"],
        "status"  => $order->get_status(),
        "number"  => $order->get_order_number(),
        "url"     => $order->get_checkout_order_received_url(),
        "payload" => $payment ? $payment->payload->encode() : null,
    ) );
')"
echo "$ORDER_JSON"
check "payment result" "success" "$(jq -r .result <<<"$ORDER_JSON")"
check "order is on hold" "on-hold" "$(jq -r .status <<<"$ORDER_JSON")"

PAYLOAD="$(jq -r .payload <<<"$ORDER_JSON")"
NUMBER="$(jq -r .number <<<"$ORDER_JSON")"
check "payload starts with the EMVCo header" "000201010212" "${PAYLOAD:0:12}"
check "payload carries the NAPAS GUID" "yes" "$(contains A000000727 "$PAYLOAD")"
check "payload amount (ID 54)" "yes" "$(contains 5406250000 "$PAYLOAD")"
check "payload decodes" "250000 DH${NUMBER}" \
    "$("${WP[@]}" eval "\$p = \\WcVietQr\\VietQr\\Payload::decode( '${PAYLOAD}' ); echo \$p->amount . ' ' . \$p->purpose;")"

php -S "127.0.0.1:${PORT}" -t "$WP_PATH" >/tmp/php-server.log 2>&1 &
SERVER_PID=$!
trap 'kill "$SERVER_PID" 2>/dev/null || true' EXIT
for _ in $(seq 1 30); do
    curl -fs -o /dev/null "${URL}/" && break
    sleep 1
done

# The order-received URL is protected by the order key, which it contains.
PAGE="$(curl -fsSL "$(jq -r .url <<<"$ORDER_JSON")")"
check "thank-you page shows the QR image" "yes" "$(contains 'data:image/svg+xml;base64,' "$PAGE")"
check "thank-you page shows the account number" "yes" "$(contains 0011001234567 "$PAGE")"
check "thank-you page shows the transfer content" "yes" "$(contains "DH${NUMBER}" "$PAGE")"

if [[ "$FAILURES" -ne 0 ]]; then
    echo "--- thank-you page structure"
    grep -oE '(wp-block-woocommerce-[a-z-]+|woocommerce-[a-z-]+|wc-vietqr[a-z_-]*)' <<<"$PAGE" | sort | uniq -c || true
    grep -oiE '[^<>]{0,80}(verify|log in|login)[^<>]{0,80}' <<<"$PAGE" | head -n 5 || true
fi
echo "# ${FAILURES} failure(s)"
[[ "$FAILURES" -eq 0 ]] || { echo "--- PHP server log"; cat /tmp/php-server.log; exit 1; }
