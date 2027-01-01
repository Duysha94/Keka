#!/usr/bin/env bash
# Serve the local stand with PHP's built-in server: http://localhost:8080
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
export WP_DIR="${WP_DIR:-$ROOT/.wp}"
cd "$WP_DIR/site"
exec "${PHP:-php}" -d memory_limit=512M -d upload_max_filesize=64M -d post_max_size=64M -d opcache.enable=1 -S "${HOST:-127.0.0.1}:${PORT:-8080}" "$ROOT/dev/router.php"
