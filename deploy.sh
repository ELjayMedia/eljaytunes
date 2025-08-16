#!/usr/bin/env bash
# Deploy script for eljaytunes

set -euo pipefail

BRANCH="${1:-main}"
APP_DIR="/var/www/eljaytunes"
LOG_FILE="/var/log/eljaytunes-deploy.log"
PHP_FPM_SERVICE="php8.1-fpm"  # adjust if using a different PHP-FPM service name
NGINX_SERVICE="nginx"

mkdir -p "$(dirname "$LOG_FILE")"

log() {
    echo "$(date '+%Y-%m-%d %H:%M:%S') $*" | tee -a "$LOG_FILE"
}

run() {
    log "Running: $*"
    "$@" 2>&1 | while IFS= read -r line; do log "$line"; done
}

trap 'log "Deployment failed"; exit 1' ERR

log "Starting deployment of branch $BRANCH"

log "Changing to application directory $APP_DIR"
cd "$APP_DIR"

run git fetch origin
run git reset --hard "origin/$BRANCH"

run composer install --no-interaction --no-dev --optimize-autoloader
run php artisan migrate --force

# Build frontend assets if package.json exists
if [ -f package.json ]; then
    run npm ci
    run npm run build
fi

# Clear and warm caches
run php artisan cache:clear
run php artisan config:clear
run php artisan route:clear
run php artisan view:clear
run php artisan config:cache
run php artisan route:cache
run php artisan view:cache

# Reload or restart services if systemctl is available
if command -v systemctl >/dev/null 2>&1; then
    for service in "$PHP_FPM_SERVICE" "$NGINX_SERVICE"; do
        if systemctl list-unit-files | grep -q "^${service}.service"; then
            run systemctl reload "$service" || run systemctl restart "$service"
        else
            log "Service $service not found, skipping"
        fi
    done
fi

log "Deployment complete"
