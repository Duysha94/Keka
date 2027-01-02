# KEKA

Тема WordPress и плагин для [keka.design](https://keka.design).

| Папка | Что это |
| --- | --- |
| `themes/keka` | тема: внешний вид сайта, магазина и писем |
| `plugins/keka-core` | плагин KEKA Core: коллекции, лайн-ап, блоки, тексты, настройки, перенос |
| `docs/BASELINE-2027.md` | **эталон 2027**: что зафиксировано и чего менять нельзя. Читать первым |
| `docs/INSTALL.md` | установка, обновление, восстановление и что где правится — для владельца |
| `docs/HOSTING.md`, `docs/CACHE-SETUP.md`, `docs/PLUGINS-OFF.md` | что настроить владельцу: хостинг, W3 Total Cache и Cloudflare, ненужные плагины |
| `docs/COMMERCE-RISKS.md` | что закрыть до открытия магазина |
| `docs/DEVELOPMENT.md` | порядок работы над одной задачей, выпуск версии — для разработчика |
| `docs/PASSPORT.md` | паспорт платформы: стек, модули, замеры, ограничения, рекомендации |
| `docs/ARCHITECTURE.md` | устройство и как добавить блок, скрипт, цвет — для разработчика |
| `docs/COMMERCE.md`, `docs/PLUGINS.md`, `docs/PHOTOS.md`, `docs/DATA.md`, `docs/PHP-8.6.md` | магазин, чужие плагины, фото, данные, PHP |
| `docs/TESTING.md` | как проверяется платформа |
| `docs/CACHE.md` | умный кеш: что после чего обновляется |
| `docs/AUDIT-1.1.4.md` | аудит и что по нему сделано |
| `CHANGELOG.md` | история изменений |
| `dev` | копия сайта для проверки, проверки, сборка архивов |
| `PRODUCT.md` | бренд и правила оформления |

Нужно: WordPress 7.1+, PHP 8.4+, WooCommerce.

## Работа с кодом

```bash
npm ci                 # инструменты для JS и CSS
npm run build          # собирает стили и скрипты из src (готовые файлы хранятся в git)
npm run lint           # ESLint и Stylelint
dev/tools.sh lint      # PHPCS
dev/tools.sh analyse   # PHPStan
dev/setup.sh           # чистый WordPress в .wp
dev/serve.sh           # http://localhost:8080
dev/wp eval-file dev/checks.php   # письма, размеры фото, адрес посетителя
node dev/e2e.js        # сквозные проверки в браузере (WP_URL, WP_USER)
dev/build.sh           # архивы в dist/ из закоммиченных файлов
```

Фото: загрузка остаётся одним файлом. Копий не делает никто, ни WordPress, ни тема, ни плагин; обрабатывает фото только EWWW по своим настройкам (решение владельца, 01.01.2027). Используйте только размеры WordPress: `thumbnail`, `medium`, `medium_large`, `large`, `full`.

Стили правьте в `src/css`, цвета, шрифт и размеры — в `src/design/tokens.json`, скрипты — в `src/js` (TypeScript), потом запускайте `npm run build`: сайт загружает собранные файлы. `npm run lint` проверяет типы и правила. Как всё устроено — [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). `dev/build.sh` не соберёт архив, если собранные файлы отстали от исходных.
