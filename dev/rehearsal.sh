#!/usr/bin/env bash
# A rehearsal of the move on a copy of the live database (never the live site itself).
#   dev/rehearsal.sh <dump.sql>   load the dump into MariaDB (database keka_r), WordPress in .wp-r,
#                                 http://localhost:8083, the live site's free plugins, the KEKA
#                                 theme and plugin linked from the repository, local admin / admin.
#   MEDIA=1 dev/rehearsal.sh ...  also download the original photographs from the live media library.
# The dump holds personal data: it stays outside the repository, .wp-r is ignored by git.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DUMP="${1:?path to the .sql dump}"
WP_DIR="${WP_DIR:-$ROOT/.wp-r}"
DB="${DB:-keka_r}"
PORT="${PORT:-8083}"
URL="http://localhost:$PORT"
LIVE="${LIVE:-https://keka.design}"
WP="php $ROOT/.wp/bin/wp-cli.phar --path=$WP_DIR/site"
[ "$(id -u)" = "0" ] && WP="$WP --allow-root"

service mariadb status >/dev/null 2>&1 || service mariadb start
mariadb -e "DROP DATABASE IF EXISTS \`$DB\`; CREATE DATABASE \`$DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER IF NOT EXISTS 'keka'@'localhost' IDENTIFIED BY 'keka'; GRANT ALL ON \`$DB\`.* TO 'keka'@'localhost'; FLUSH PRIVILEGES;"
mariadb "$DB" < "$DUMP"

mkdir -p "$WP_DIR/site/wp-content/plugins" "$WP_DIR/site/wp-content/themes" "$WP_DIR/site/wp-content/uploads" "$WP_DIR/mail"
# WordPress core from the main stand (same version), without its content and config.
rsync -a --exclude wp-content --exclude wp-config.php "$ROOT/.wp/site/" "$WP_DIR/site/"
cat > "$WP_DIR/site/wp-config.php" <<PHP
<?php
define( 'DB_NAME', '$DB' );
define( 'DB_USER', 'keka' );
define( 'DB_PASSWORD', 'keka' );
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
\$table_prefix = 'wp_';
define( 'AUTH_KEY', 'rehearsal' ); define( 'SECURE_AUTH_KEY', 'rehearsal' ); define( 'LOGGED_IN_KEY', 'rehearsal' ); define( 'NONCE_KEY', 'rehearsal' );
define( 'AUTH_SALT', 'rehearsal' ); define( 'SECURE_AUTH_SALT', 'rehearsal' ); define( 'LOGGED_IN_SALT', 'rehearsal' ); define( 'NONCE_SALT', 'rehearsal' );
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'DISALLOW_FILE_EDIT', true );
define( 'KEKA_SEED_MEDIA_DIR', '$ROOT/concepts/media' );
define( 'KEKA_MAIL_DIR', '$WP_DIR/mail' );
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
require_once ABSPATH . 'wp-settings.php';
PHP
mkdir -p "$WP_DIR/site/wp-content/mu-plugins"
ln -sfn "$ROOT/dev/mu-plugins/keka-dev-mail.php" "$WP_DIR/site/wp-content/mu-plugins/keka-dev-mail.php"

# The live site's plugins that are free on wordpress.org (commercial ones stay missing, as after a switch).
for p in woocommerce contact-form-7 simple-cloudflare-turnstile mailpoet wordpress-seo mailchimp-for-wp cookie-notice \
         simply-gallery-block elementor meta-box kirki wcboost-variation-swatches wcboost-wishlist wcboost-products-compare \
         woocommerce-currency-switcher disable-xml-rpc pubsubhubbub database-cleaner; do
  if [ ! -d "$WP_DIR/site/wp-content/plugins/$p" ]; then
    if [ -d "$ROOT/.wp/site/wp-content/plugins/$p" ]; then cp -r "$ROOT/.wp/site/wp-content/plugins/$p" "$WP_DIR/site/wp-content/plugins/"
    else
      curl -fsSL -o "$WP_DIR/$p.zip" "https://downloads.wordpress.org/plugin/$p.latest-stable.zip" || { echo "skip $p"; continue; }
      (cd "$WP_DIR/site/wp-content/plugins" && unzip -q -o "$WP_DIR/$p.zip")
    fi
  fi
done
# ZIPS=1 installs the archives from dist/ (as on the live site) instead of linking the repository.
# Theme and plugin left by an earlier run: links are unlinked, installed copies are moved aside (never
# deleted: a recursive delete could follow a link into the repository).
for d in "$WP_DIR/site/wp-content/themes/keka" "$WP_DIR/site/wp-content/plugins/keka-core"; do
  if [ -L "$d" ]; then unlink "$d"; elif [ -d "$d" ]; then mkdir -p "$WP_DIR/old"; mv "$d" "$WP_DIR/old/$(basename "$d").$(date +%s)"; fi
done
if [ "${ZIPS:-0}" != "1" ]; then
  ln -sfn "$ROOT/themes/keka" "$WP_DIR/site/wp-content/themes/keka"
  ln -sfn "$ROOT/plugins/keka-core" "$WP_DIR/site/wp-content/plugins/keka-core"
fi

# Local addresses; the guid column stays as it is.
$WP search-replace "$LIVE" "$URL" --skip-columns=guid --all-tables-with-prefix --quiet
$WP search-replace "${LIVE/https:/http:}" "$URL" --skip-columns=guid --all-tables-with-prefix --quiet
$WP search-replace "${LIVE/https:\/\//https:\/\/www.}" "$URL" --skip-columns=guid --all-tables-with-prefix --quiet
# Local sign-in for the one account; no mail leaves the machine (dev mail plugin writes files).
ADMIN_ID="$($WP user list --role=administrator --field=ID | head -1)"
$WP user update "$ADMIN_ID" --user_pass=admin --skip-email --quiet
$WP user list --role=administrator --field=user_login | head -1 > "$WP_DIR/admin-login.txt"
# Cloudflare Turnstile cannot answer on localhost: off on the sign-in and shop forms of the copy only.
for o in cfturnstile_login cfturnstile_register cfturnstile_reset cfturnstile_woo_login cfturnstile_woo_register cfturnstile_woo_reset cfturnstile_woo_checkout; do
  $WP option update "$o" "" --quiet 2>/dev/null || true
done
# Caching and security services of the live host are not here.
$WP option update w3tc_pgcache_enabled 0 --quiet 2>/dev/null || true

if [ "${MEDIA:-0}" = "1" ]; then
  echo "Downloading the original photographs…"
  $WP db query "SELECT meta_value FROM wp_postmeta WHERE meta_key='_wp_attached_file'" --skip-column-names | while read -r f; do
    [ -f "$WP_DIR/site/wp-content/uploads/$f" ] && continue
    mkdir -p "$WP_DIR/site/wp-content/uploads/$(dirname "$f")"
    curl -fsS -o "$WP_DIR/site/wp-content/uploads/$f" "$LIVE/wp-content/uploads/$f" || echo "missing $f"
  done
fi
if [ "${ZIPS:-0}" = "1" ]; then
  $WP plugin install "$(ls -t "$ROOT"/dist/keka-core-*.zip | head -1)" --force --quiet
  $WP theme install "$(ls -t "$ROOT"/dist/keka-[0-9]*.zip | head -1)" --force --quiet
fi
echo "Rehearsal copy ready: $URL (login: $(cat "$WP_DIR/admin-login.txt") / admin). Serve with: WP_DIR=$WP_DIR PORT=$PORT dev/serve.sh"
