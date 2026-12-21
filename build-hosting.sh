#!/usr/bin/env bash
#
# Сборка пакета для обычного PHP-хостинга (без Docker и консоли на сервере).
#
#   ./build-hosting.sh [--env=hosting/.env.hosting] [--out=build/hosting] [--skip-frontend] [--skip-sql]
#
# Результат в build/hosting/:
#   cabinet-hosting.zip — распаковать в корень сайта: Laravel + vendor (без dev-пакетов),
#                         собранный Vue в public/, .env из hosting/.env.hosting, .htaccess;
#   database.sql        — структура БД и учебная заявка, импортировать в MySQL (phpMyAdmin).
#
# Нужно: bash, PHP 8.3+ (pdo_mysql), Composer, Node.js/npm, zip (или bsdtar) и MySQL-сервер,
# в котором можно создать временную базу. По умолчанию — MySQL из docker-compose: порт и
# root-пароль берутся из docker/.env; если клиента mysql нет, команды выполняются в контейнере.
# Переопределить: MYSQL_HOST, MYSQL_PORT, MYSQL_USER, MYSQL_PASSWORD, MYSQL_CONTAINER.
#
# Подробнее: README.md, раздел «Выкладка на обычный хостинг».

set -euo pipefail

ROOT=$(cd "$(dirname "$0")" && pwd)
ENV_FILE="$ROOT/hosting/.env.hosting"
OUT="$ROOT/build/hosting"
SKIP_FRONTEND=0
SKIP_SQL=0

for arg in "$@"; do
  case "$arg" in
    --env=*)         ENV_FILE="${arg#*=}" ;;
    --out=*)         OUT="${arg#*=}" ;;
    --skip-frontend) SKIP_FRONTEND=1 ;;
    --skip-sql)      SKIP_SQL=1 ;;
    -h|--help)       sed -n '2,18p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
    *)               echo "Неизвестный параметр: $arg (см. --help)" >&2; exit 1 ;;
  esac
done

step() { printf '\n==> %s\n' "$*"; }
info() { printf '    %s\n' "$*"; }
fail() { printf '\nОшибка: %s\n' "$*" >&2; exit 1; }

for cmd in php composer npm; do
  command -v "$cmd" >/dev/null || fail "не найдена команда $cmd"
done

# --- упаковщик zip: zip, иначе bsdtar (macOS, Windows 10+) ---------------------
if command -v zip >/dev/null; then
  ZIPPER=zip
elif command -v bsdtar >/dev/null; then
  ZIPPER=bsdtar
elif [ -x /c/Windows/System32/tar.exe ]; then
  ZIPPER=/c/Windows/System32/tar.exe
else
  fail "нужен zip (apt install zip) или bsdtar"
fi

STAGE="$OUT/stage"
ZIP_FILE="$OUT/cabinet-hosting.zip"
SQL_FILE="$OUT/database.sql"

# =============================================================================
step "Настройки .env: $ENV_FILE"
if [ ! -f "$ENV_FILE" ]; then
  cp "$ROOT/hosting/env.example" "$ENV_FILE"
  fail "создан $ENV_FILE из шаблона. Впишите APP_URL и DB_* (доступ к MySQL на хостинге) и запустите снова."
fi
grep -q '^DB_PASSWORD=.' "$ENV_FILE" || fail "в $ENV_FILE не заполнен DB_PASSWORD"
if ! grep -q '^APP_KEY=.' "$ENV_FILE"; then
  KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
  sed "s|^APP_KEY=.*|APP_KEY=$KEY|" "$ENV_FILE" > "$ENV_FILE.tmp" && mv "$ENV_FILE.tmp" "$ENV_FILE"
  info "сгенерирован APP_KEY и записан в $ENV_FILE"
fi
info "$(grep '^APP_URL=' "$ENV_FILE")"

# =============================================================================
if [ "$SKIP_FRONTEND" = 0 ]; then
  step "Сборка frontend (npm run build)"
  [ -d "$ROOT/frontend/node_modules" ] || (cd "$ROOT/frontend" && npm ci)
  (cd "$ROOT/frontend" && npm run build)
fi
[ -f "$ROOT/frontend/dist/index.html" ] || fail "нет frontend/dist/index.html — запустите без --skip-frontend"

# =============================================================================
step "Подготовка $STAGE"
mkdir -p "$OUT"
rm -rf "$STAGE" "$ZIP_FILE"
mkdir -p "$STAGE"

# artisan, database/ и composer.lock нужны только для сборки (composer install, миграции) — в архив не попадут
for item in app bootstrap config database public routes storage artisan composer.json composer.lock; do
  cp -R "$ROOT/backend/$item" "$STAGE/"
done
# кэши, логи и тестовые файлы из рабочей копии в пакет не берём
rm -rf "$STAGE/storage/framework/testing"
find "$STAGE/storage/framework/views" "$STAGE/storage/framework/sessions" "$STAGE/storage/framework/cache/data" \
     "$STAGE/storage/logs" "$STAGE/bootstrap/cache" -type f ! -name .gitignore -delete
mkdir -p "$STAGE/storage/framework/views" "$STAGE/storage/framework/sessions" "$STAGE/storage/framework/cache/data" \
         "$STAGE/storage/logs" "$STAGE/storage/app/private/invoices" "$STAGE/bootstrap/cache"

cp -R "$ROOT/frontend/dist/." "$STAGE/public/"
cp "$ROOT/hosting/public.htaccess"     "$STAGE/public/.htaccess"
cp "$ROOT/hosting/root.htaccess"       "$STAGE/.htaccess"
cp "$ENV_FILE"                         "$STAGE/.env"
# PDF-счёт учебной заявки (seeder кладёт его туда же)
cp "$ROOT/backend/database/data/invoice-demo.pdf" "$STAGE/storage/app/private/invoices/invoice-demo.pdf"

step "Production-зависимости (composer install --no-dev)"
(cd "$STAGE" && composer install --no-dev --optimize-autoloader --classmap-authoritative \
                 --no-interaction --prefer-dist --no-progress)

# =============================================================================
if [ "$SKIP_SQL" = 0 ]; then
  step "Дамп БД: миграции и учебные данные во временной базе"

  docker_env() { [ -f "$ROOT/docker/.env" ] && sed -n "s/^$1=//p" "$ROOT/docker/.env" | tr -d '"'"'" || true; }
  MYSQL_HOST=${MYSQL_HOST:-127.0.0.1}
  MYSQL_PORT=${MYSQL_PORT:-$(docker_env MYSQL_PUBLISHED_PORT)}
  MYSQL_PORT=${MYSQL_PORT:-3308}
  MYSQL_USER=${MYSQL_USER:-root}
  MYSQL_PASSWORD=${MYSQL_PASSWORD:-$(docker_env MYSQL_ROOT_PASSWORD)}

  # клиент mysql на машине или, если его нет, в docker-контейнере с MySQL
  if [ -z "${MYSQL_CONTAINER:-}" ] && ! command -v mysqldump >/dev/null; then
    command -v docker >/dev/null || fail "нет ни mysqldump, ни docker"
    # образ mysql:/percona:/mariadb:, контейнеры этого проекта (cabinet*) — в первую очередь
    MYSQL_CONTAINER=$(docker ps --format '{{.Names}} {{.Image}}' \
      | awk '$2 ~ /^(library\/)?(mysql|percona|mariadb)(:|$)/ {print ($1 ~ /^cabinet/ ? 0 : 1), $1}' \
      | sort | awk '{print $2; exit}')
    [ -n "$MYSQL_CONTAINER" ] || fail "не найден запущенный контейнер MySQL (задайте MYSQL_CONTAINER)"
  fi
  if [ -n "${MYSQL_CONTAINER:-}" ]; then
    info "клиент MySQL: контейнер $MYSQL_CONTAINER"
    my()     { docker exec -i -e MYSQL_PWD="$MYSQL_PASSWORD" "$MYSQL_CONTAINER" mysql -u"$MYSQL_USER" "$@"; }
    mydump() { docker exec -i -e MYSQL_PWD="$MYSQL_PASSWORD" "$MYSQL_CONTAINER" mysqldump -u"$MYSQL_USER" "$@"; }
  else
    my()     { MYSQL_PWD="$MYSQL_PASSWORD" mysql     -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" "$@"; }
    mydump() { MYSQL_PWD="$MYSQL_PASSWORD" mysqldump -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" "$@"; }
  fi

  TMP_DB="cabinet_build_$(date +%s)"
  my -e "CREATE DATABASE \`$TMP_DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
  trap 'my -e "DROP DATABASE IF EXISTS \`$TMP_DB\`" || true' EXIT
  info "временная база $TMP_DB (artisan подключается к $MYSQL_HOST:$MYSQL_PORT)"

  # переменные окружения важнее .env, поэтому настройки хостинга в .env не трогаем
  (cd "$STAGE" && DB_CONNECTION=mysql DB_HOST="$MYSQL_HOST" DB_PORT="$MYSQL_PORT" DB_DATABASE="$TMP_DB" \
     DB_USERNAME="$MYSQL_USER" DB_PASSWORD="$MYSQL_PASSWORD" LOG_CHANNEL=stderr \
     php artisan migrate --seed --force --no-interaction)

  {
    echo "-- Кабинет покупателя: структура БД и учебная заявка № 853933."
    echo "-- Собрано build-hosting.sh $(date '+%Y-%m-%d %H:%M'). Импортировать в пустую базу utf8mb4 (phpMyAdmin, mysql-клиент)."
    echo "-- Внимание: таблицы с такими же именами будут пересозданы."
    echo
    mydump --single-transaction --skip-comments --no-tablespaces --skip-add-locks \
           --default-character-set=utf8mb4 "$TMP_DB"
  } > "$SQL_FILE"
  info "database.sql: $(wc -c < "$SQL_FILE" | tr -d ' ') байт"

  # логи и кэши, появившиеся при запуске artisan, в архив не берём
  find "$STAGE/storage/logs" "$STAGE/bootstrap/cache" -type f ! -name packages.php -delete
fi

# =============================================================================
step "Удаление файлов, не нужных на хостинге"
# сборочное: консоль, миграции/сидеры, lock-файл (composer.json остаётся: Laravel читает из него namespace)
rm -rf "$STAGE/artisan" "$STAGE/composer.lock" "$STAGE/database"
# служебные файлы приложения
find "$STAGE" -name .gitignore -type f -delete
# vendor: документация, тесты, CI и конфиги разработки пакетов (лицензии остаются — они обязательны)
find "$STAGE/vendor" -mindepth 3 -maxdepth 3 -type d \
     \( -iname tests -o -iname test -o -iname docs -o -iname doc -o -name .github -o -name .circleci \) \
     -prune -exec rm -rf {} +
find "$STAGE/vendor" -type f \( -iname '*.md' -o -iname '*.markdown' -o -iname '*.rst' -o -iname 'CHANGELOG*' \
     -o -iname 'UPGRADE*' -o -iname 'CONTRIBUTING*' -o -iname 'SECURITY*' -o -iname 'CODE_OF_CONDUCT*' \
     -o -name '.gitignore' -o -name '.gitattributes' -o -name '.editorconfig' -o -name '.php-cs-fixer*' \
     -o -name '.php_cs*' -o -name '.styleci.yml' -o -name '.travis.yml' -o -name '.scrutinizer.yml' \
     -o -name 'phpunit.xml*' -o -name 'phpstan*.neon*' -o -name 'psalm*.xml' -o -name 'phpcs.xml*' \
     -o -name 'infection.json*' -o -name 'rector.php' -o -name 'Makefile' -o -name 'Dockerfile' \) -delete
find "$STAGE/vendor" -mindepth 3 -maxdepth 3 -type f -name composer.json -delete
# пустые каталоги storage/ и bootstrap/cache/ нужны Laravel: zip сохраняет их и без .gitignore

# =============================================================================
step "Упаковка cabinet-hosting.zip"
ZIP_ABS="$(cd "$OUT" && pwd)/cabinet-hosting.zip"
# файлы лежат в корне архива (без общей папки): распаковывается прямо в корень сайта
if [ "$ZIPPER" = zip ]; then
  (cd "$STAGE" && zip -qrX "$ZIP_ABS" .)
else
  (cd "$STAGE" && "$ZIPPER" --format zip -cf "$ZIP_ABS" -- * .htaccess .env)
fi
info "$(du -h "$ZIP_FILE" | cut -f1)"

rm -rf "$STAGE"

printf '\nГотово:\n  %s\n' "$ZIP_FILE"
[ -f "$SQL_FILE" ] && [ "$SKIP_SQL" = 0 ] && printf '  %s\n' "$SQL_FILE"
echo "Выкладка: README.md, раздел «Выкладка на обычный хостинг»."
