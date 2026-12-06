FROM composer:2 AS builder

WORKDIR /app

# Dependencies first (cached as long as composer.json/lock don't change)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-autoloader --no-scripts --ignore-platform-reqs

# Then the application classes, so the optimized autoloader includes them
COPY src ./src
RUN composer dump-autoload --no-dev --optimize

# Pinned by digest: after every build of its main branch, docker-php-runtime opens a pull request here with the new one
# (.github/runtime-update.sh there)
FROM ghcr.io/wkprojects/docker-php-runtime:main@sha256:fa6cf4c005146d37de17b5be4c08a1031e782b2ebc4c3f48288083b1cb423f99

# Everything except web/ stays outside the document root (/var/www/html). The files stay root's, so the web server
# can't change them (docker-php-runtime makes the document root root's too); it only writes to /tmp (Twig cache,
# sessions)
COPY --from=builder /app/vendor /var/www/vendor
COPY src /var/www/src
COPY bootstrap.php /var/www/bootstrap.php
COPY config /var/www/config
COPY bin /var/www/bin
COPY migrations /var/www/migrations
COPY templates /var/www/templates
COPY resources /var/www/resources
COPY web /var/www/html

# Logs without the stream tokens that reach /__count.php (see the file)
COPY apache/000-default.conf /etc/apache2/sites-available/000-default.conf
