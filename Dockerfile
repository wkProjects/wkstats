FROM composer:2 AS builder

COPY composer.* .

RUN composer install --ignore-platform-reqs

FROM php:8.4-apache

RUN a2enmod rewrite

COPY ca-cert.pem /usr/local/share/ca-certificates

RUN update-ca-certificates
COPY php.ini $PHP_INI_DIR/conf.d/custom.ini
RUN curl -sSLf \
        -o /usr/local/bin/install-php-extensions \
        https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions && \
    chmod +x /usr/local/bin/install-php-extensions && \
    install-php-extensions \
        gd \
        mysqli

COPY --from=builder /app/vendor /var/www/vendor
COPY lib /var/www/lib
COPY web /var/www/html

RUN chown -R www-data: /var/www
