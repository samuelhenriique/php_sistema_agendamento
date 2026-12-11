#!/bin/sh
# Início do site no Railway.
#
# Dois modos:
#  - Demonstração (padrão): a cada deploy o banco SQLite é recriado com os dados de exemplo.
#  - Produção: defina DATA_DIR (ex.: /data) e monte um volume nesse caminho. O banco, as
#    fotos enviadas pelo painel e a chave do app ficam no volume e sobrevivem aos deploys;
#    os dados de exemplo só entram na primeira vez, e o agendador (lembretes, resumo) roda junto.
set -e

# .env base: as variáveis definidas no painel do Railway têm prioridade sobre ele.
[ -f .env ] || cp .env.example .env
# A senha do admin vem só do painel do Railway (a linha vazia do exemplo não pode valer).
sed -i '/^ADMIN_PASSWORD=/d' .env

export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"
export QUEUE_CONNECTION="${QUEUE_CONNECTION:-sync}"
export MAIL_MAILER="${MAIL_MAILER:-log}"
if [ -z "$APP_URL" ] && [ -n "$RAILWAY_PUBLIC_DOMAIN" ]; then
    export APP_URL="https://$RAILWAY_PUBLIC_DOMAIN"
fi

if [ -n "$DATA_DIR" ]; then
    echo "Modo produção: dados em $DATA_DIR."
    mkdir -p "$DATA_DIR/uploads"

    # Chave do app fixa: a do painel (APP_KEY) ou uma gerada uma única vez e guardada no volume.
    if [ -z "$APP_KEY" ]; then
        if [ ! -s "$DATA_DIR/app.key" ]; then
            php artisan key:generate --show --no-interaction > "$DATA_DIR/app.key"
            echo "Chave do app criada e guardada no volume."
        fi
        export APP_KEY="$(cat "$DATA_DIR/app.key")"
    fi

    # Banco no volume. Os dados de exemplo (serviços e admin) só entram quando o banco é novo,
    # para não sobrescrever o que o dono editar pelo painel.
    export DB_DATABASE="$DATA_DIR/database.sqlite"
    FIRST_RUN=0
    if [ ! -s "$DB_DATABASE" ]; then
        touch "$DB_DATABASE"
        FIRST_RUN=1
    fi

    # Fotos enviadas pelo painel (galeria) também no volume.
    if [ ! -L storage/app/public ]; then
        cp -rn storage/app/public/. "$DATA_DIR/uploads/" 2>/dev/null || true
        rm -rf storage/app/public
        ln -s "$DATA_DIR/uploads" storage/app/public
    fi
else
    echo "Modo demonstração: o banco é recriado a cada deploy."
    if [ -z "$APP_KEY" ] && ! grep -q '^APP_KEY=base64:' .env; then
        php artisan key:generate --force --no-interaction
    fi
    touch database/database.sqlite
    FIRST_RUN=1
fi

# Descarta caches gerados no build (sem chave e sem banco), para valer o que está acima.
php artisan config:clear --no-interaction || true
php artisan route:clear --no-interaction || true
php artisan view:clear --no-interaction || true

php artisan migrate --force --no-interaction
if [ "$FIRST_RUN" = 1 ]; then
    php artisan db:seed --force --no-interaction
fi
# Mantém o admin com a senha de ADMIN_PASSWORD (se definida no painel).
php artisan admin:sincronizar --no-interaction
php artisan storage:link --no-interaction 2>/dev/null || true

if [ -n "$DATA_DIR" ]; then
    # Agendador do Laravel: lembretes do dia anterior e resumo diário da agenda.
    php artisan schedule:work --no-interaction &
fi

# Servidor PHP com vários processos, para atender mais de uma pessoa ao mesmo tempo.
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}" --no-reload
