#!/usr/bin/env bash
# Installable archives from the committed files: dist/keka-<version>.zip (theme) and
# dist/keka-core-<version>.zip (plugin). Each holds exactly one folder, as WordPress expects.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"
if [ -n "$(git status --porcelain -- themes/keka plugins/keka-core)" ]; then
  echo "themes/keka or plugins/keka-core has uncommitted changes; commit them first." >&2
  exit 1
fi
# The compressed styles and script must be the ones made from the sources (npm ci, then npm run build).
node dev/assets.mjs --check
THEME_V="$(sed -n 's/^Version:[[:space:]]*//p' themes/keka/style.css | head -1)"
PLUGIN_V="$(sed -n 's/^[[:space:]]*\*[[:space:]]*Version:[[:space:]]*//p' plugins/keka-core/keka-core.php | head -1)"
CONST_V="$(sed -n "s/^const VERSION = '\(.*\)';/\1/p" plugins/keka-core/keka-core.php)"
if [ "$PLUGIN_V" != "$CONST_V" ]; then
  echo "Plugin header says $PLUGIN_V but VERSION says $CONST_V." >&2
  exit 1
fi
mkdir -p dist
rm -f "dist/keka-$THEME_V.zip" "dist/keka-core-$PLUGIN_V.zip"
# The same code gives the same archive, byte for byte, whenever it is made: every file carries the time of the last change of its
# own folder, so a plugin that has not changed keeps its checksum when only the theme is released.
when() { echo "@$(git log -1 --format=%ct -- "$1")"; }
export TZ=UTC
git archive --format=zip --mtime="$(when themes/keka)" --prefix=keka/ -o "dist/keka-$THEME_V.zip" HEAD:themes/keka
git archive --format=zip --mtime="$(when plugins/keka-core)" --prefix=keka-core/ -o "dist/keka-core-$PLUGIN_V.zip" HEAD:plugins/keka-core
for f in "dist/keka-$THEME_V.zip" "dist/keka-core-$PLUGIN_V.zip"; do
  (cd dist && sha256sum "$(basename "$f")" > "$(basename "$f").sha256")
  echo "$f  $(du -h "$f" | cut -f1)  $(unzip -l "$f" | tail -1 | awk '{print $2}') files"
done
