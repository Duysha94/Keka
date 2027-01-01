#!/usr/bin/env bash
# Two equal sites for dev/visual.js: the reference (the approved 1.3.3 / 1.4.1 unless REFERENCE says otherwise) on 8083 and this
# checkout on 8085. The reference fills the site, then its copy goes on with this version, as the site of the owner would.
# Needs a database server: DB_HOST, DB_USER, DB_PASS; the databases keka_a and keka_b must exist.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
REFERENCE="${REFERENCE:-fe53b45c2e1e3ac663bb54b95835c65899b788d7}"
W="${TWINS:-$ROOT/.wp-twins}"; export PHP="${PHP:-php}" WORKERS="${WORKERS:-4}"
mkdir -p "$W"
[ -d "$W/reference" ] || git -C "$ROOT" worktree add --detach "$W/reference" "$REFERENCE" >/dev/null
WP_DIR="$W/a" PORT=8083 DB_NAME=keka_a KEKA_ROOT="$W/reference" SERVE=0 "$ROOT/dev/filled.sh" | tail -1
a() { WP_DIR="$W/a" "$ROOT/dev/wp" "$@"; }
b() { WP_DIR="$W/b" "$ROOT/dev/wp" "$@"; }
mkdir -p "$W/b"; cp -a "$W/a/." "$W/b/"
b config set DB_NAME keka_b --quiet
b config set KEKA_MAIL_DIR "$W/b/mail" --quiet
a db export "$W/a.sql" --quiet; b db import "$W/a.sql" --quiet
b search-replace http://localhost:8083 http://localhost:8085 --skip-columns=guid --quiet
ln -sfn "$ROOT/themes/keka" "$W/b/site/wp-content/themes/keka"
ln -sfn "$ROOT/plugins/keka-core" "$W/b/site/wp-content/plugins/keka-core"
for x in "a 8083" "b 8085"; do
  set -- $x
  WP_DIR="$W/$1" PORT=$2 PHP_CLI_SERVER_WORKERS=$WORKERS setsid nohup "$ROOT/dev/serve.sh" > "$W/$1/serve.log" 2>&1 &
done
sleep 2
for p in 8083 8085; do curl -s -o /dev/null --max-time 40 -w "$p answers %{http_code} in %{time_total} s\n" "http://localhost:$p/"; done
echo "reference: $(a theme list --name=keka --field=version) / $(a plugin get keka-core --field=version), this checkout: $(b theme list --name=keka --field=version) / $(b plugin get keka-core --field=version)"
