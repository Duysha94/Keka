#!/usr/bin/env bash
# The update as the owner does it, from archives (dev/update.js): a site with the earlier version in real folders, both pairs of
# archives, then forward, back and forward again.
#   DB_HOST=… DB_USER=… DB_PASS=… DB_NAME=keka_u dev/update.sh      from the approved 1.5.0 / 1.6.0, or FROM=<commit>
#   READY=1 WP_DIR=… WP_URL=… dev/update.sh                        on a stand that is there already, for example a copy of the site
# The new archives are made from the last commit by dev/build.sh.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; cd "$ROOT"
FROM="${FROM:-e7371941030897229bbb47522ca1a81a6e6aa706}"
export WP_DIR="${WP_DIR:-$ROOT/.wp-ci-update}" PORT="${PORT:-8087}" PHP="${PHP:-php}"; export WP_URL="${WP_URL:-http://localhost:$PORT}"
archive() { # commit, folder
  mkdir -p "$2"; local t p
  t=$(git show "$1:themes/keka/style.css" | sed -n 's/^Version:[[:space:]]*//p' | head -1); p=$(git show "$1:plugins/keka-core/keka-core.php" | sed -n "s/^const VERSION = '\(.*\)';/\1/p")
  git archive --format=zip --prefix=keka/ -o "$2/keka-$t.zip" "$1:themes/keka"; git archive --format=zip --prefix=keka-core/ -o "$2/keka-core-$p.zip" "$1:plugins/keka-core"; echo "$2: $t / $p"
}
archive "$FROM" "$WP_DIR/old"
# The new ones are the very archives the owner gets.
dev/build.sh; mkdir -p "$WP_DIR/fresh"
for x in "dist/keka-$(sed -n 's/^Version:[[:space:]]*//p' themes/keka/style.css | head -1).zip" "dist/keka-core-$(sed -n "s/^const VERSION = '\(.*\)';/\1/p" plugins/keka-core/keka-core.php).zip"; do cp "$x" "$WP_DIR/fresh/"; done
if [ "${READY:-0}" != 1 ]; then
  [ -d "$WP_DIR/reference" ] || git worktree add --detach "$WP_DIR/reference" "$FROM" >/dev/null
  KEKA_ROOT="$WP_DIR/reference" SERVE=0 dev/filled.sh | tail -1
fi
C="$WP_DIR/site/wp-content"
for x in themes/keka plugins/keka-core; do [ ! -L "$C/$x" ] || rm "$C/$x"; done
[ -d "$C/themes/keka" ] || unzip -q "$WP_DIR"/old/keka-[0-9]*.zip -d "$C/themes"
[ -d "$C/plugins/keka-core" ] || unzip -q "$WP_DIR"/old/keka-core-*.zip -d "$C/plugins"
if [ "${READY:-0}" != 1 ]; then
  PHP_CLI_SERVER_WORKERS="${WORKERS:-4}" setsid nohup dev/serve.sh > "$WP_DIR/serve.log" 2>&1 &
  for _ in $(seq 30); do curl -s -o /dev/null --max-time 30 "$WP_URL/" && break; sleep 1; done
fi
node dev/update.js "$WP_DIR/old" "$WP_DIR/fresh"
