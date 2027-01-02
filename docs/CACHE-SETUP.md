# W3 Total Cache и Cloudflare: проверить и настроить

Порядок действий для владельца. Платных услуг не нужно, защита не ослабляется, новые плагины не ставятся. Как устроен кеш и почему числа такие — в [CACHE.md](CACHE.md).

Названия полей W3 Total Cache сняты с версии 2.11.1, названия Cloudflare — из его [документации](https://developers.cloudflare.com/cache/how-to/cache-rules/settings/) 2 января 2027. Ваш Cloudflare и настройки W3 Total Cache на живом сайте мне не видны: поэтому каждый шаг начинается с «посмотрите».

**Сколько шагов обязательных:** часть 1 (Cloudflare) обязательна до открытия магазина. Часть 2 делает сайт быстрее.

## Перед началом

1. Сохраните настройки W3 Total Cache: Performance → General Settings → **Import / Export Settings** → Export configuration → кнопка **Download**. Файл положите к себе.
2. Сделайте снимки экрана в Cloudflare: Caching → Cache Rules (каждое правило открыто) и Caching → Configuration.

Этого хватит, чтобы вернуть всё как было.

## Часть 1. Cloudflare

**Что не так сейчас.** 2 января в 10:58 (UTC) главная пришла из Cloudflare с возрастом 4 438 секунд, хотя сайт просит хранить её не дольше 3 600. Значит, правило держит страницы по своему сроку и просьбы сайта не слушает. Из-за этого посетители видели чужую страницу «One moment, please…», а в открытом магазине увидели бы старую цену.

### Шаг 1. Правило страниц слушает сайт

1. Cloudflare → keka.design → Caching → **Cache Rules**.
2. Откройте правило, которое хранит страницы: у него Cache eligibility — «Eligible for cache», а в Edge TTL стоит «Ignore cache-control header and use this TTL» со сроком.
3. **Edge TTL** → «Use cache-control header if present, bypass cache if not».
4. **Browser TTL** → «Respect origin», если это поле добавлено в правило.
5. Сохраните.

Стили, скрипты, шрифты и фото сайт и так просит хранить год (проверено на живом сайте), их это изменение не замедлит.

**Если правила там нет**, посмотрите Rules → Page Rules: прежние правила с «Cache Everything» и «Edge Cache TTL» живут там. Пришлите снимок, не удаляйте.

**Если правил нет совсем, но страницы приходят из Cloudflare**, создайте одно: Create rule, имя `KEKA pages`, Custom filter expression → Edit expression:

```
(http.host eq "keka.design"
 and not http.cookie contains "wordpress_logged_in"
 and not http.cookie contains "wp-postpass_"
 and not http.cookie contains "woocommerce_items_in_cart"
 and not http.cookie contains "wp_woocommerce_session"
 and not starts_with(http.request.uri.path, "/wp-admin")
 and not starts_with(http.request.uri.path, "/wp-login.php")
 and not starts_with(http.request.uri.path, "/wp-json"))
```

Then: Eligible for cache; Edge TTL и Browser TTL как в шаге 1. На бесплатном тарифе можно держать 10 правил, нужно одно. Выражение составлено по документации, на вашем Cloudflare не запускалось.

### Шаг 2. Администратор видит свежий сайт

Войдите на сайт и откройте главную. Сверху должна стоять чёрная полоса WordPress. Если её нет, правило хранит страницы и для вошедших: добавьте в его условие строку `and not http.cookie contains "wordpress_logged_in"`.

### Шаг 3. Общий срок браузера

Caching → Configuration → **Browser Cache TTL** → «Respect Existing Headers». Если там стоит свой срок, Cloudflare увеличивает срок, который назвал сайт.

### Шаг 4. Забыть старое

Caching → Configuration → Purge Cache → **Purge Everything**. Первые минуты сайт будет отвечать медленнее: страницы собираются заново.

### Не менять

| Что | Почему |
| --- | --- |
| Bot Fight Mode, правила безопасности, Turnstile | это защита. Bot Fight Mode занимает телефон примерно на полсекунды, это её цена |
| APO в плагине Cloudflare | на бесплатном тарифе платная, сайту не нужна |
| Rocket Loader | перекладывает порядок скриптов; с темой не проверялся |
| Always Online | передаёт адреса страниц Internet Archive и показывает оттуда старые копии |
| плагин Cloudflare и его ключ | через него KEKA просит забыть изменённые страницы |

## Часть 2. W3 Total Cache

### Шаг 5. Performance → General Settings

| Поле | Должно быть | Если не так |
| --- | --- | --- |
| Page Cache | включён, метод «Disk: Enhanced» | включить. На живом сайте сейчас так и есть |
| Browser Cache | включён | включить |
| Object Cache | **выключен** | выключить: данные держит плагин Redis, двоим это нельзя |
| Database Cache | выключен | выключить: ту же работу делает Redis |
| Minify | выключен | выключить: файлы KEKA уже сжаты, склейка ломает их порядок |
| CDN | выключен | выключить: фото и так отдаёт Cloudflare |

### Шаг 6. Performance → Page Cache

| Раздел | Поле | Значение |
| --- | --- | --- |
| General | Don't cache front page | снято |
| General | Cache SSL (HTTPS) requests | стоит |
| General | Cache 404 (not found) pages | снято |
| General | **Don't cache pages for logged in users** | **стоит**: иначе гость может увидеть страницу администратора |
| Cache Preload | Automatically prime the page cache | включить |
| Cache Preload | Update interval | 900 |
| Cache Preload | Pages per interval | 20 |
| Cache Preload | Sitemap URL | `https://keka.design/sitemap_index.xml` |
| Cache Preload | остальные галочки | не ставить |
| Advanced | Maximum lifetime of cache objects | 36000 |
| Advanced | Garbage collection interval | оставить 3600 |
| Advanced | Never cache the following pages, Rejected cookies | не менять |

Нажмите **Save Settings & Purge Caches**. Зачем эти числа и почему 10 часов безопасны — в [CACHE.md](CACHE.md#прогрев-чтобы-посетитель-не-ждал-php).

### Шаг 7. Performance → Browser Cache

| Раздел | Поле | Значение |
| --- | --- | --- |
| CSS & JS; Media & Other Files | Expires header lifetime | 31536000 (год), как сейчас |
| HTML & XML | Expires header lifetime | 3600, как сейчас |
| HTML & XML | Set cache control header, политика «cache with max-age» | стоит |
| General | Prevent caching of objects after settings change | снято |
| Security Headers | Referrer Policy | снять: заголовок приходит дважды, более строгий остаётся от сервера. Защита не уменьшится |

Час в «HTML & XML» не увеличивайте: этот срок получают и Cloudflare, и браузер посетителя, а браузер посетителя очистить нельзя.

### Шаг 8. Очистить оба кеша

Performance → **Purge All Caches**, затем Cloudflare → Purge Everything.

## Проверка

Сразу и ещё раз через два часа, в окне инкогнито.

| Что | Как посмотреть | Должно быть |
| --- | --- | --- |
| Cloudflare слушает сайт | Chrome → F12 → Network → обновить страницу → первая строка → Headers: `age` и `cache-control` | `age` никогда не больше числа в `max-age` (3600) |
| Страница из кеша сайта | правая кнопка → «Просмотреть код», самый низ | «Page Caching using Disk: Enhanced» |
| Чужой страницы нет | `/`, `/news/`, `/contact/`, `/collections/` по несколько раз | нигде нет «One moment, please…» |
| Очистка настоящая | измените и сохраните подпись в коллекции, через минуту «Инструменты → Здоровье сайта» | «Cloudflare gives fresh pages after a change» |
| Магазин закрыт | `/shop/` и любая вещь | страница «Coming soon», ни одной цены |
| Referrer-Policy один | там же, где `age`: строка `referrer-policy` | ровно одна. Если её нет совсем, верните галочку из шага 7 |
| Войти можно | `/wp-admin/` | обычный вход |

Строку «could not be looked at from here» в «Здоровье сайта» считать ошибкой не нужно: сервер обращается к сайту мимо Cloudflare. Тогда проверьте сами: сохраните подпись и через минуту откройте страницу в инкогнито.

## Если стало хуже

| Что видно | Что сделать |
| --- | --- |
| Сайт выглядит сломанным или старым | Performance → Purge All Caches, Cloudflare → Purge Everything |
| Не помогло, виноват W3 Total Cache | General Settings → Import / Export Settings → Import configuration: выбрать файл из «Перед началом», кнопка **Upload** |
| Не помогло, виноват Cloudflare | вернуть правило по снимку экрана; быстрый способ на время — Caching → Configuration → Development Mode: три часа страницы идут мимо Cloudflare |
| В админку не войти | в файловом менеджере хостинга переименовать три вещи: папку `wp-content/plugins/w3-total-cache`, файл `wp-content/advanced-cache.php` и папку `wp-content/cache/page_enhanced`. Сайт заработает без кеша, данные не пострадают. Без третьей сервер продолжит отдавать старые страницы: проверено на копии |

## Чего эта настройка не сделает

- Не держит PHP включённым: первый запрос мимо кеша лечит только [хостинг](HOSTING.md).
- Прогрев идёт вместе с посещениями: ночью на пустом сайте он может не сработать.
- Шаги 6–8 пройдены на копии с вашими данными: страницы сохраняются, цен в них нет, магазин закрыт. Прогрев на копии запустить нельзя: он не работает с адресом `localhost`.
- На живом сайте эти шаги не проверялись, выполняете их вы. Если на любом шаге экран не такой, как описано, остановитесь и пришлите снимок.
