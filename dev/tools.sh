#!/usr/bin/env bash
# PHP tools of the project, versions fixed in composer.lock. They need PHP 8.4.1 or newer; PHP=php8.5 picks another.
#   dev/tools.sh            install (idempotent)
#   dev/tools.sh lint       PHPCS: WordPress standards, compatibility with PHP 8.4 and newer
#   dev/tools.sh analyse    PHPStan with the signatures of WordPress and WooCommerce
#   dev/tools.sh test       PHPUnit: unit tests, without WordPress
set -euo pipefail
cd "$(dirname "$0")/.."
PHP="${PHP:-php}"
"$PHP" -r 'exit( PHP_VERSION_ID >= 80401 ? 0 : 1 );' || PHP="$(command -v php8.4 || command -v php8.5 || command -v php8.6)"
[ -x vendor/bin/phpcs ] && [ vendor/composer/installed.json -nt composer.lock ] ||
  COMPOSER_ALLOW_SUPERUSER=1 "$PHP" "$(command -v composer)" install --no-interaction --no-progress --quiet
case "${1:-}" in
  lint) "$PHP" vendor/bin/phpcs "${@:2}" ;;
  fix) "$PHP" vendor/bin/phpcbf "${@:2}" ;;
  analyse) "$PHP" vendor/bin/phpstan analyse --memory-limit=3G "${@:2}" ;;
  test) "$PHP" vendor/bin/phpunit "${@:2}" ;;
  *) "$PHP" --version | head -1; echo "tools ready in vendor/bin" ;;
esac
