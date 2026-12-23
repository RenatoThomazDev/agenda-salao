#!/bin/sh
set -e

# Há hospedagem que mantém o ENTRYPOINT da imagem ao trocar o comando, e há a que o substitui. "entrypoint tudo"
# funciona nas duas.
if [ "$1" = "entrypoint" ]; then
    shift
fi

if [ "$1" = "tudo" ]; then
    # Site, fila e agendador no mesmo container, para quem só aceita um (render.yaml). O HTTPS fica com a hospedagem.
    export SERVER_NAME=":${PORT:-10000}"
    # O Render sorteia a chave sem o prefixo que diz ao Laravel que ela está em base64.
    case "$APP_KEY" in
        base64:*) ;;
        *) export APP_KEY="base64:$APP_KEY" ;;
    esac
fi

# Só o site prepara o banco. A fila e o agendador esperam ele ficar de pé (docker-compose.prod.yml).
if [ "$1" = "frankenphp" ] || [ "$1" = "tudo" ]; then
    touch "$DB_DATABASE"
    php artisan migrate --force
    # Fora do modo demonstração, o comando se recusa a apagar, e o site sobe com os dados que já tem.
    if [ "$DEMO_MODE" = "true" ]; then
        php artisan demo:reset
    fi
fi

# Aqui, e não na imagem: o cache guarda os valores do ambiente, que só existem agora.
php artisan optimize

if [ "$1" = "tudo" ]; then
    # Se um deles parar, volta em seguida: aqui não há o Docker Compose para reiniciar.
    (while true; do php artisan queue:work --tries=3 --max-time=3600 || true; sleep 2; done) &
    (while true; do php artisan schedule:work || true; sleep 2; done) &
    set -- frankenphp run --config /etc/frankenphp/Caddyfile --adapter caddyfile
fi

exec "$@"
