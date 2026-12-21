# Docker Compose — кабинет покупателя

Всё окружение описано в одном файле `docker-compose.yml`. Общие конфиги лежат в `etc/`, логи и данные в `var/`, Dockerfile образов в `images/`.
Все команды ниже выполняются из папки `docker/`.

```bash
cp .env.dist .env               # режим, порты, пароли MySQL
docker compose up -d --build    # сборка образов, запуск, миграции и учебные данные
```

Режим задаёт `COMPOSE_PROFILES` в `.env`:

- `dev`: исходники `backend/` и `frontend/` монтируются в контейнеры, фронтенд работает на Vite dev-server с HMR.
- `prod`: код упакован в образы, статика Vue раздаётся nginx. Нужно задать `APP_KEY`.

| Сервис | Профиль | Назначение |
|---|---|---|
| `mysql` | всегда | MySQL 8.4, данные в `var/storage/mysql/data`, порт `MYSQL_PUBLISHED_PORT` только на 127.0.0.1 |
| `gateway` | всегда | nginx: `/api`, `/up` → php-fpm, остальное → webapp; порт `GATEWAY_PORT` на адресе `GATEWAY_BIND` (по умолчанию 127.0.0.1) |
| `php-fpm` | dev | Laravel; при старте `composer install`, `key:generate` (если ключа нет), миграции |
| `php-fpm-prod` | prod | Laravel из образа; при старте миграции |
| `webapp` | dev | Vite dev-server |
| `webapp-prod` | prod | nginx со сборкой Vue |
| `tests` | tests | Разовый запуск PHPUnit в dev-образе (работает в любом режиме) |

При старте php-fpm применяет новые миграции. Учебная заявка загружается только в пустую БД, при перезапусках она не пересоздаётся. Пересоздать её вручную: `docker compose exec php-fpm php artisan db:seed --force`.

## Команды

В prod вместо `php-fpm` используйте `php-fpm-prod`.

| Команда | Что делает |
|---|---|
| `docker compose up -d --build` | Сборка и запуск (или обновление) всего окружения |
| `docker compose down` | Остановка и удаление контейнеров (данные в `var/` сохраняются) |
| `docker compose restart php-fpm` | Перезапуск сервиса |
| `docker compose exec php-fpm php artisan <команда>` | artisan, например `migrate:fresh --seed --force` |
| `docker compose exec php-fpm composer <команда>` | composer (dev) |
| `docker compose run --rm tests` | PHPUnit; аргументы передаются дальше, например `--filter=Invoice` |
| `docker compose ps` | Состояние сервисов |
| `docker compose logs -f php-fpm` | Логи сервиса |

Логи nginx лежат в `var/log/edge/gateway`, логи php-fpm в `var/log/core/php-fpm`.
