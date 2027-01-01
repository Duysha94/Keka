#!/usr/bin/env bash
# Local WordPress for KEKA: WordPress, WP-CLI, WooCommerce, Contact Form 7. The theme and the plugin are symlinked from the repository.
#   dev/setup.sh      install (idempotent), SQLite instead of a database server
#   DB_HOST=127.0.0.1 DB_NAME=keka DB_USER=keka DB_PASS=keka dev/setup.sh      MySQL or MariaDB
#   WP_DIR=… another folder, WP_URL=… its address, WP_VERSION=7.1 another WordPress, WC_VERSION=11.4.2 another WooCommerce,
#   KEKA_ROOT=… theme and plugin from another checkout, PHP=php8.5 another PHP
#   dev/serve.sh      run on http://localhost:8080 (admin / admin)
#   dev/wp ...        WP-CLI against the stand
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
WP_DIR="${WP_DIR:-$ROOT/.wp}"
URL="${WP_URL:-http://localhost:8080}"
mkdir -p "$WP_DIR/bin"
PHP="${PHP:-php}"
KEKA_ROOT="${KEKA_ROOT:-$ROOT}"
WP="$PHP $WP_DIR/bin/wp-cli.phar --path=$WP_DIR/site"
[ "$(id -u)" = "0" ] && WP="$WP --allow-root"
[ -f "$WP_DIR/bin/wp-cli.phar" ] || curl -fsSL -o "$WP_DIR/bin/wp-cli.phar" https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
mkdir -p "$WP_DIR/site"
[ -f "$WP_DIR/site/wp-load.php" ] || $WP core download --skip-content ${WP_VERSION:+--version=$WP_VERSION}
mkdir -p "$WP_DIR/site/wp-content/plugins" "$WP_DIR/site/wp-content/themes" "$WP_DIR/site/wp-content/uploads"
if [ -z "${DB_HOST:-}" ] && [ ! -d "$WP_DIR/site/wp-content/plugins/sqlite-database-integration" ]; then
  curl -fsSL -o "$WP_DIR/sqlite.zip" https://downloads.wordpress.org/plugin/sqlite-database-integration.latest-stable.zip
  (cd "$WP_DIR/site/wp-content/plugins" && unzip -q "$WP_DIR/sqlite.zip")
fi
[ -n "${DB_HOST:-}" ] || sed -e "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#$WP_DIR/site/wp-content/plugins/sqlite-database-integration#" \
    -e "s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" \
    "$WP_DIR/site/wp-content/plugins/sqlite-database-integration/db.copy" > "$WP_DIR/site/wp-content/db.php"
if [ ! -f "$WP_DIR/site/wp-config.php" ]; then
  $WP config create --dbname="${DB_NAME:-keka}" --dbuser="${DB_USER:-keka}" --dbpass="${DB_PASS:-keka}" --dbhost="${DB_HOST:-localhost}" --skip-check --extra-php <<'PHP'
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'SCRIPT_DEBUG', true );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'DISALLOW_FILE_EDIT', true );
PHP
fi
$WP core is-installed 2>/dev/null || $WP core install --url="$URL" --title="KEKA" --admin_user=admin --admin_password=admin --admin_email=dev@keka.local --skip-email
# The forms of the site are Contact Form 7's.
if [ ! -d "$WP_DIR/site/wp-content/plugins/contact-form-7" ]; then
  curl -fsSL -o "$WP_DIR/cf7.zip" https://downloads.wordpress.org/plugin/contact-form-7.latest-stable.zip
  (cd "$WP_DIR/site/wp-content/plugins" && unzip -q "$WP_DIR/cf7.zip")
fi
$WP plugin activate contact-form-7 --quiet
# KEKA_LINK=0 leaves the theme and the plugin out (a clean site to install the zips on).
if [ "${KEKA_LINK:-1}" = "1" ]; then
  ln -sfn "$KEKA_ROOT/themes/keka" "$WP_DIR/site/wp-content/themes/keka"
  ln -sfn "$KEKA_ROOT/plugins/keka-core" "$WP_DIR/site/wp-content/plugins/keka-core"
fi
# Downloads go through curl (system CA bundle); WordPress's own HTTP client may not trust the proxy.
for p in woocommerce; do
  if [ ! -d "$WP_DIR/site/wp-content/plugins/$p" ]; then
    curl -fsSL -o "$WP_DIR/$p.zip" "https://downloads.wordpress.org/plugin/$p.${WC_VERSION:-latest-stable}.zip"
    (cd "$WP_DIR/site/wp-content/plugins" && unzip -q "$WP_DIR/$p.zip")
  fi
done
$WP rewrite structure '/%postname%/' --quiet
echo "WordPress $($WP core version) ready in $WP_DIR/site"
