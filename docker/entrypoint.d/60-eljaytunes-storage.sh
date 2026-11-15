#!/bin/sh
# Persistent volumes start empty: recreate Laravel's storage tree and the
# public disk scaffolding before PHP-FPM starts. Idempotent.
set -e
cd /var/www/html
for d in storage/app/chunks storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs public/storage; do
  mkdir -p "$d"
done
