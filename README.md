# SkladPro — бэкенд (Laravel REST API)

API для фронтенда `~/Desktop/skladpro-front`. Laravel, Sanctum (токены), SQLite по умолчанию (можно MySQL).

## Запуск

```bash
composer install
cp .env.example .env        # если .env ещё нет
php artisan key:generate
php artisan migrate:fresh --seed   # таблицы + демо-данные
php artisan serve                  # http://localhost:8000, API на /api
```

Во фронтенде в `.env` поставить `VITE_USE_MOCK=false` (и `VITE_API_URL=/api`) — Vite проксирует `/api` на `localhost:8000`.

Демо-вход: `admin@example.com` / `password` (POST `/api/auth/login` → `{ token, user }`).

## Тесты

```bash
php artisan test
```

74 теста в `tests/Feature` проверяют каждый эндпоинт: вход и токены, CRUD всех разделов, коробки, склад, клиенты и их продукты, центр заявок, уведомления, календарь, пагинацию, поиск (в т.ч. по-русски без учёта регистра), сортировку, формат ошибок и то, что в ответах только camelCase, как ждёт фронтенд. Тесты идут на отдельной БД в памяти, ваши данные не трогают.

## Авторизация

Включена по умолчанию (`API_AUTH_REQUIRED=true`): все маршруты, кроме `POST /api/auth/login`, требуют заголовок `Authorization: Bearer <token>`, иначе 401.
Вход: `POST /api/auth/login {email, password}` → `{ token, user }` (не больше 10 попыток в минуту), выход: `POST /api/auth/logout` удаляет токен.
Фронтенд хранит токен в localStorage и сам отправляет его в каждом запросе.
Для отладки без входа можно поставить `API_AUTH_REQUIRED=false` — тогда `/me` отдаёт первого пользователя.

## MySQL вместо SQLite

В `.env`: `DB_CONNECTION=mysql`, `DB_DATABASE=skladpro`, `DB_USERNAME`, `DB_PASSWORD`, затем `php artisan migrate:fresh --seed`.

## Формат ответов

- Списки: `{ items, total, page, limit, pages }`; параметры `page, limit, search, sort, order`, фильтры `поле=значение`, `полеLike=подстрока`, `from`/`to` по дате.
- Поля в JSON — camelCase (`clientId`, `discountPrice`), в БД — snake_case.
- Ошибки: `{ message, errors: { поле: "текст" } }`, коды 400/404/422/401.

## Структура

```
app/Http/Controllers/Api/  контроллеры (CrudController — общий CRUD)
app/Models/                модели; Concerns/ApiAttributes — camelCase ⇄ snake_case
app/Support/ApiList.php    пагинация, поиск, фильтры, сортировка
app/Support/Defaults.php   настройки по умолчанию, поля и этапы заявок
app/Support/Telegram.php   проверка токена бота и рассылка
database/migrations/       таблицы
database/seeders/          демо-данные (как в мок-API фронта)
routes/api.php             все маршруты
```

Полный список эндпоинтов — в `routes/api.php` и в README фронтенда.
