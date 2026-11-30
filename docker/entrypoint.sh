#!/bin/sh
set -e

cd /var/www/html

# Laravel lee las variables del entorno del contenedor (docker-compose
# env_file); este .env vacío solo evita avisos de archivo faltante.
[ -f .env ] || touch .env

echo "Esperando a la base de datos ${DB_HOST}:${DB_PORT}..."
until php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); } catch (Exception $e) { exit(1); }' 2>/dev/null; do
    sleep 2
done

# Solo el contenedor web prepara la base; el worker de la cola solo espera.
if [ "${PREPARAR_APP:-false}" = "true" ]; then
    php artisan migrate --force
    php artisan db:seed --force

    if [ "${SEMBRAR_DEMO:-false}" = "true" ]; then
        # Datos de ejemplo: si fallan, se avisa pero la app arranca igual.
        php artisan db:seed --class=DemostracionSeeder --force || echo "AVISO: DemostracionSeeder falló"
        php artisan db:seed --class=DatosFicticiosSeeder --force || echo "AVISO: DatosFicticiosSeeder falló"
    fi

    php artisan storage:link 2>/dev/null || true
fi

chown -R www-data:www-data storage bootstrap/cache

exec "$@"
