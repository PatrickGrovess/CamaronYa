#!/bin/sh
set -eu
cd /var/www/html

if [ ! -f .env ]; then cp .env.example .env; fi
if [ -z "${APP_KEY:-}" ]; then
  key_file=/var/www/secrets/app_key
  mkdir -p /var/www/secrets
  if [ ! -s "$key_file" ]; then
    php artisan key:generate --show > "$key_file.tmp"
    mv "$key_file.tmp" "$key_file"
  fi
  export APP_KEY="$(cat "$key_file")"
  sed -i "s|^APP_KEY=.*$|APP_KEY=$APP_KEY|" .env
fi

attempt=0
until php artisan db:monitor --databases=mysql >/dev/null 2>&1; do
  attempt=$((attempt + 1))
  if [ "$attempt" -ge 30 ]; then echo "MySQL did not become ready" >&2; exit 1; fi
  sleep 2
done

php artisan migrate --force
if [ "${SEED_DEMO:-false}" = "true" ]; then php artisan db:seed --force; fi
exec apache2-foreground
