#!/bin/sh
# Build Laravel's route, view and event caches at container start (TUNES-42).
# AUTORUN_ENABLED=false (Dockerfile) means the base image builds none, so
# Laravel otherwise rebuilds them on every request. Measured on eljay-ops-01
# on 25 Dec 2026 with 10 visitors at once: home page p50 314 to 214 ms and
# p95 566 to 418 ms with the caches on.
#
# config:cache is left out on purpose: BeMusic's admin writes settings to
# .env at runtime, and a config cache would hide them. A cache that fails to
# build is cleared, so the app falls back to building it per request rather
# than serving a stale one. Never stops the container from starting.
cd /var/www/html || exit 0
for kind in route view event; do
  if ! php artisan "$kind:cache" >/dev/null 2>&1; then
    echo "eljaytunes: $kind:cache failed, clearing it" >&2
    php artisan "$kind:clear" >/dev/null 2>&1 || true
  fi
done
exit 0
