#!/bin/sh
# Início do site no Railway (modo demonstração).
# A cada deploy o container é novo: o banco SQLite é recriado com os dados de exemplo.
set -e

# .env base: as variáveis definidas no painel do Railway têm prioridade sobre ele.
[ -f .env ] || cp .env.example .env

# Chave do app: usa a do painel (APP_KEY) se houver; senão gera uma para este container.
if [ -z "$APP_KEY" ] && ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force --no-interaction
fi

export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"
export QUEUE_CONNECTION="${QUEUE_CONNECTION:-sync}"
export MAIL_MAILER="${MAIL_MAILER:-log}"
if [ -z "$APP_URL" ] && [ -n "$RAILWAY_PUBLIC_DOMAIN" ]; then
    export APP_URL="https://$RAILWAY_PUBLIC_DOMAIN"
fi

# Descarta caches gerados no build (sem chave e sem banco), para valer o que está acima.
php artisan config:clear --no-interaction || true
php artisan route:clear --no-interaction || true
php artisan view:clear --no-interaction || true

touch database/database.sqlite
# Sem ADMIN_PASSWORD no painel, a senha do admin aparece nos registros do deploy.
php artisan migrate --force --seed --no-interaction
php artisan storage:link --no-interaction 2>/dev/null || true

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}" --no-reload
