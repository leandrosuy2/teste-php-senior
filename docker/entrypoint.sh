#!/bin/sh
set -e

# Garante que storage e bootstrap/cache existem e têm permissão de escrita
mkdir -p storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views storage/app/public
chmod -R 775 storage bootstrap/cache 2>/dev/null || true
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

exec "$@"
