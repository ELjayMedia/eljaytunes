# syntax=docker/dockerfile:1.10
# EljayTunes (BeMusic 3.1.4) production image for Coolify on linux/arm64 (PHP 8.4).
# Front-end assets ship prebuilt in public/build, so only Composer runs here.
# Audio is stored in Cloudflare R2 (s3_compatible backend, presigned URLs);
# only small public images (public/storage) and Laravel's storage/ live on volumes.
FROM serversideup/php:8.4-fpm-nginx-bookworm-v5.1.0 AS base
USER root
RUN install-php-extensions gd intl bcmath exif ftp
# Security: pull Debian security fixes on every build (e.g. libpq5 used by pdo_pgsql,
# apt) instead of relying on the base image's snapshot.
RUN apt-get update \
    && DEBIAN_FRONTEND=noninteractive apt-get -y --no-install-recommends upgrade \
    && apt-get clean && rm -rf /var/lib/apt/lists/*
# Security: only the front controller may execute. The base image passes every
# "*.php" under public/ to PHP-FPM, and public/, public/images and public/favicon
# are writable by the PHP user, so a stray uploaded .php would run. Exact
# "= /index.php" wins over regex locations; every other .php path returns 404.
RUN for f in /etc/nginx/site-opts.d/http.conf.template /etc/nginx/site-opts.d/https.conf.template; do \
      grep -q 'location ~ \\.php\$ {' "$f" || { echo "nginx template changed: $f" >&2; exit 1; }; \
      sed -i 's|^# Pass "\*\.php" files to PHP-FPM$|# Any other .php path is never executed|' "$f"; \
      sed -i 's|^location ~ \\.php\$ {|location ~ \\.php(?:/\|\$) {\n    return 404;\n}\n\n# Front controller only\nlocation = /index.php {|' "$f"; \
    done
ENV PHP_OPCACHE_ENABLE=1 \
    PHP_MEMORY_LIMIT=512M \
    PHP_UPLOAD_MAX_FILE_SIZE=256M \
    PHP_POST_MAX_SIZE=256M \
    PHP_MAX_EXECUTION_TIME=300 \
    AUTORUN_ENABLED=false
WORKDIR /var/www/html

FROM base AS vendor
COPY --chown=www-data:www-data composer.json composer.lock ./
USER www-data
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

FROM base
COPY --chown=www-data:www-data --from=vendor /var/www/html/vendor ./vendor
COPY --chown=www-data:www-data . .
COPY --chmod=755 docker/entrypoint.d/ /etc/entrypoint.d/
COPY --chmod=644 docker/nginx/eljaytunes-hosts.conf /etc/nginx/server-opts.d/eljaytunes-hosts.conf
USER www-data
# Admin-generated favicons live on a volume at public/favicon; favicon.ico is
# written to the web root, so point it into that volume.
RUN composer dump-autoload --optimize --no-dev --no-interaction \
    && rm -f .env \
    && mkdir -p public/favicon \
    && ln -sfn favicon/favicon.ico public/favicon.ico
