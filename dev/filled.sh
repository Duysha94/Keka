#!/usr/bin/env bash
# A filled site from nothing, for the checks on GitHub and on a clean machine: WordPress, WooCommerce, Contact Form 7, KEKA,
# its own setup, a story with a gallery and pieces of every kind; the shop closed, as on keka.design. Then it is served.
# The same variables as in dev/setup.sh, and PORT. Letters are written to $WP_DIR/mail and never leave the machine.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
export WP_DIR="${WP_DIR:-$ROOT/.wp-ci}" PORT="${PORT:-8080}" PHP="${PHP:-php}"
export WP_URL="http://localhost:$PORT"
wp() { "$ROOT/dev/wp" "$@"; }
"$ROOT/dev/setup.sh"
mkdir -p "$WP_DIR/mail" "$WP_DIR/site/wp-content/mu-plugins"
for m in mail steady ${MU:-}; do ln -sfn "$ROOT/dev/mu-plugins/keka-dev-$m.php" "$WP_DIR/site/wp-content/mu-plugins/"; done
wp config set KEKA_MAIL_DIR "$WP_DIR/mail" --quiet
wp config set KEKA_SEED_MEDIA_DIR "$ROOT/concepts/media" --quiet
wp config set WP_HTTP_BLOCK_EXTERNAL true --raw --quiet
wp config set WP_ACCESSIBLE_HOSTS localhost --quiet
wp plugin activate woocommerce keka-core --quiet
wp keka setup
wp option update woocommerce_coming_soon yes --quiet
wp option update woocommerce_store_pages_only yes --quiet
wp option update blog_public 1 --quiet
# WordPress makes its privacy page as a draft; on keka.design it is published.
wp post update "$(wp option get wp_page_for_privacy_policy)" --post_status=publish --quiet
wp eval-file "$ROOT/dev/kinds.php" >/dev/null
# Scripts as visitors get them: compressed.
wp config set SCRIPT_DEBUG false --raw --quiet
[ "${SERVE:-1}" = 1 ] || exit 0
PHP_CLI_SERVER_WORKERS="${WORKERS:-6}" setsid nohup "$ROOT/dev/serve.sh" > "$WP_DIR/serve.log" 2>&1 &
for _ in $(seq 30); do curl -s -o /dev/null --max-time 20 "$WP_URL/" && break; sleep 1; done
curl -s -o /dev/null -w "$WP_URL answers %{http_code} in %{time_total} s\n" "$WP_URL/"
