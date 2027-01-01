#!/usr/bin/env bash
# Adds to a stand made by dev/filled.sh what stands between keka.design and its visitors: W3 Total Cache keeping pages on disk
# and a network in front (dev/edge.mjs on PORT+10), to which the real classes of the Cloudflare plugin talk. Then: dev/cache-e2e.js.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
export WP_DIR="${WP_DIR:-$ROOT/.wp-ci}" PORT="${PORT:-8080}" PHP="${PHP:-php}"
wp() { "$ROOT/dev/wp" "$@"; }
get() { [ -d "$2/$1" ] || { curl -fsSL -o "$WP_DIR/$1.zip" "https://downloads.wordpress.org/plugin/$1.latest-stable.zip"; mkdir -p "$2"; (cd "$2" && unzip -q "$WP_DIR/$1.zip"); }; }
get w3-total-cache "$WP_DIR/site/wp-content/plugins"
get cloudflare "$WP_DIR/aside"
ln -sfn "$ROOT/dev/mu-plugins/keka-dev-edge.php" "$WP_DIR/site/wp-content/mu-plugins/"
wp config set KEKA_DEV_CLOUDFLARE "$WP_DIR/aside/cloudflare" --quiet
wp config set KEKA_DEV_EDGE "$((PORT + 10))" --raw --quiet
wp config set WP_CACHE true --raw --quiet
# A job of the fresh shop may write the list of plugins back at the same moment: look whether it stayed on.
for _ in 1 2 3; do
  wp plugin activate w3-total-cache --quiet
  wp plugin is-active w3-total-cache && break
  echo "W3 Total Cache is off again; on: $(wp plugin list --status=active --field=name | tr '\n' ' ')"; sleep 3
done
wp w3-total-cache option set pgcache.engine file_generic >/dev/null
for o in pgcache.enabled browsercache.enabled browsercache.html.cache.control; do wp w3-total-cache option set $o true --type=boolean >/dev/null; done
for o in dbcache.enabled objectcache.enabled minify.enabled; do wp w3-total-cache option set $o false --type=boolean >/dev/null; done
wp w3-total-cache fix_environment >/dev/null
setsid nohup node "$ROOT/dev/edge.mjs" "$((PORT + 10))" "http://localhost:$PORT" > "$WP_DIR/edge.log" 2>&1 &
sleep 1
for _ in 1 2; do curl -s -o /dev/null -D - "http://localhost:$((PORT + 10))/about/" | grep -i "cf-cache-status"; done
curl -s "http://localhost:$PORT/about/" | grep -o "Page Caching using .*"
