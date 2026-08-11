#!/usr/bin/env bash
set -e

cd /var/www/html

# 1. Garante dependências instaladas
if [ ! -d vendor ]; then
  echo "==> Instalando dependências (composer install)..."
  composer install --no-interaction
fi

# 2. Cria/ajusta o .env do Laravel
if [ ! -f .env ]; then
  cp .env.example .env
fi

set_env() {
  local key=$1 value=$2
  if grep -qE "^${key}=" .env; then
    sed -i "s#^${key}=.*#${key}=${value}#" .env
  else
    echo "${key}=${value}" >> .env
  fi
}

set_env APP_NAME "${APP_NAME:-EuNaFeira}"
set_env APP_URL "http://localhost:8000"
set_env DB_CONNECTION mysql
set_env DB_HOST db
set_env DB_PORT 3306
set_env DB_DATABASE "${DB_DATABASE:-eunafeira}"
set_env DB_USERNAME "${DB_USERNAME:-eunafeira}"
set_env DB_PASSWORD "${DB_PASSWORD:-secret}"
set_env REDIS_HOST redis
set_env REDIS_PORT 6379
set_env REDIS_CLIENT phpredis
set_env CACHE_STORE redis
set_env QUEUE_CONNECTION redis
set_env SESSION_DRIVER redis

# 3. Gera APP_KEY se necessário
if ! grep -qE "^APP_KEY=base64" .env; then
  php artisan key:generate --force
fi

# 4. Permissões de escrita (php-fpm roda como www-data)
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true

# 5. Aguarda o MariaDB e roda as migrations
echo "==> Aguardando MariaDB..."
until php -r "try{new PDO('mysql:host=db;port=3306','${DB_USERNAME:-eunafeira}','${DB_PASSWORD:-secret}');}catch(Exception \$e){exit(1);}" 2>/dev/null; do
  sleep 2
done

echo "==> Rodando migrations..."
php artisan migrate --force || true
php artisan config:clear || true

echo "==> Pronto. API em http://localhost:8000/api"
exec "$@"
