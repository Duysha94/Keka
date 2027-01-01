#!/usr/bin/env bash
# The archives the owner gets, on a clean WordPress with WooCommerce (dev/fresh.js), then the checks of the functions on it.
#   DB_HOST=… DB_USER=… DB_PASS=… DB_NAME=keka_z WP_DIR=… PORT=8089 dev/fresh.sh      the archives are made by dev/build.sh
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; cd "$ROOT"
export WP_DIR="${WP_DIR:-$ROOT/.wp-ci-fresh}" PORT="${PORT:-8089}" PHP="${PHP:-php}"; export WP_URL="http://localhost:$PORT"
dev/build.sh
KEKA_LINK=0 dev/setup.sh
mkdir -p "$WP_DIR/mail" "$WP_DIR/site/wp-content/mu-plugins"
cp dev/mu-plugins/keka-dev-mail.php "$WP_DIR/site/wp-content/mu-plugins/"
dev/wp config set KEKA_MAIL_DIR "$WP_DIR/mail" --quiet
dev/wp config set KEKA_SEED_MEDIA_DIR "$ROOT/concepts/media" --quiet
dev/wp config set WP_HTTP_BLOCK_EXTERNAL true --raw --quiet
dev/wp config set WP_ACCESSIBLE_HOSTS localhost --quiet
dev/wp plugin activate woocommerce --quiet
PHP_CLI_SERVER_WORKERS="${WORKERS:-4}" setsid nohup dev/serve.sh > "$WP_DIR/serve.log" 2>&1 &
for _ in $(seq 30); do curl -s -o /dev/null --max-time 20 "$WP_URL/" && break; sleep 1; done
node dev/fresh.js dist
dev/wp eval-file dev/checks.php
dev/wp eval-file dev/woo.php
dev/quiet.sh
