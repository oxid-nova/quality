# Tools image of the quality gate. The gate script of each oxid-nova package runs inside this image,
# locally and in CI, so that every run uses the same PHP, Composer and gitleaks.
ARG PHP_VERSION=8.4
FROM zricethezav/gitleaks:v8.30.0 AS gitleaks
FROM composer:2 AS composer
FROM php:${PHP_VERSION}-cli

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions pdo_mysql pdo_pgsql zip intl mbstring

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY --from=gitleaks /usr/bin/gitleaks /usr/local/bin/gitleaks

# The container runs with the user ID of the caller, so HOME must be writable for any user.
ENV HOME=/tmp/home \
    COMPOSER_HOME=/tmp/home/composer \
    COMPOSER_NO_INTERACTION=1
RUN mkdir -p /tmp/home/composer && chmod -R 0777 /tmp/home \
    && git config --system --add safe.directory '*'
