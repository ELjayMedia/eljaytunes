#!/bin/sh
# Persistent volumes start empty: recreate Laravel's storage tree and the
# public disk scaffolding before PHP-FPM starts. Idempotent.
set -e
cd /var/www/html
for d in storage/app/chunks storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs public/storage; do
  mkdir -p "$d"
done

# BeMusic reads (and its admin settings write) /var/www/html/.env. Keep it on
# the persistent storage volume (outside the web root) so admin-saved settings
# survive redeploys. Coolify environment variables still take precedence.
[ -f storage/.env ] || : > storage/.env
ln -sfn storage/.env .env
