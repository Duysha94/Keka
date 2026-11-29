#!/usr/bin/env bash
# Code-check tools without Composer's GitHub API (blocked in some sandboxes): release phars and git clones in .tools/.
#   dev/tools.sh            install (idempotent)
#   dev/tools.sh lint       PHPCS, WordPress standards
#   dev/tools.sh analyse    PHPStan, level 6, WordPress and WooCommerce stubs
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
T="$ROOT/.tools"; V="$T/vendor"
clone() { [ -d "$V/$1" ] || git clone -q --depth 1 --branch "$3" "https://github.com/$2.git" "$V/$1"; }
install() {
  mkdir -p "$V"
  [ -f "$T/phpcs.phar" ] || curl -fsSL -o "$T/phpcs.phar" https://github.com/PHPCSStandards/PHP_CodeSniffer/releases/download/3.13.5/phpcs.phar
  [ -f "$T/phpstan.phar" ] || curl -fsSL -o "$T/phpstan.phar" https://github.com/phpstan/phpstan/releases/download/2.1.33/phpstan.phar
  clone wp-coding-standards/wpcs WordPress/WordPress-Coding-Standards 3.3.0
  clone phpcsstandards/phpcsutils PHPCSStandards/PHPCSUtils 1.2.2
  clone phpcsstandards/phpcsextra PHPCSStandards/PHPCSExtra 1.5.0
  clone phpcompatibility/php-compatibility PHPCompatibility/PHPCompatibility 9.3.5
  clone phpcompatibility/phpcompatibility-wp PHPCompatibility/PHPCompatibilityWP 2.1.8
  clone phpcompatibility/phpcompatibility-paragonie PHPCompatibility/PHPCompatibilityParagonie 1.3.4
  clone szepeviktor/phpstan-wordpress szepeviktor/phpstan-wordpress v2.0.3
  clone php-stubs/wordpress-stubs php-stubs/wordpress-stubs v6.9.0
  clone php-stubs/woocommerce-stubs php-stubs/woocommerce-stubs v10.4.3
  clone php-stubs/wp-cli-stubs php-stubs/wp-cli-stubs v2.12.0
  php "$T/phpcs.phar" --config-set installed_paths "$V/wp-coding-standards/wpcs,$V/phpcsstandards/phpcsutils,$V/phpcsstandards/phpcsextra,$V/phpcompatibility/php-compatibility,$V/phpcompatibility/phpcompatibility-wp,$V/phpcompatibility/phpcompatibility-paragonie" >/dev/null
}
install
case "${1:-}" in
  lint) php "$T/phpcs.phar" --standard="$ROOT/phpcs.xml.dist" "${@:2}" ;;
  analyse) php "$T/phpstan.phar" analyse -c "$ROOT/phpstan.neon.dist" -a "$ROOT/dev/phpstan-autoload.php" --memory-limit=3G "${@:2}" ;;
  *) echo "tools ready in $T" ;;
esac
