#!/usr/bin/env bash
# EWWW on a stand, with the settings of the owner's site (read from its database, no keys among them): photographs up to 2560 px,
# nothing recompressed, metadata removed, a WebP beside every JPEG and PNG, in the background. For dev/media.js.
#   WP_DIR=… dev/ewww.sh
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
w() { "$ROOT/dev/wp" "$@"; }
fetch() { # name, version: by curl, for WordPress itself may not reach out on a stand
  w plugin is-installed "$1" && return; local z; z="$(mktemp -d)/$1.zip"
  curl -fsSL --retry 4 -o "$z" "https://downloads.wordpress.org/plugin/$1.$2.zip" && w plugin install "$z" --quiet
}
fetch ewww-image-optimizer "${EWWW_VERSION:-8.9.4}"
w plugin is-active ewww-image-optimizer || w plugin activate ewww-image-optimizer
for o in jpg_level=0 png_level=0 gif_level=0 svg_level=0 jpg_quality=88 lossy_jpg_quality=80 maxmediawidth=2560 maxmediaheight=2560 \
  maxotherwidth=0 maxotherheight=0 resize_existing=1 metadata_remove=1 webp=1 webp_force=1 webp_level=0 webp_quality=83 \
  webp_conversion_method=local picture_webp=1 background_optimization=1 jpg_only_mode=1 wizard_complete=1; do
  w option update "ewww_image_optimizer_${o%%=*}" "${o#*=}" --quiet
done
w eval 'ewww_image_optimizer_install_table(); if ( function_exists( "ewwwio" ) ) { ewwwio()->local->install_tools(); }' || true
w plugin get ewww-image-optimizer --field=version
