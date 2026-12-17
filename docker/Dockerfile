# Tools image of the quality gate. The gate script of each oxid-nova package runs inside this image,
# locally and in CI, so that every run uses the same PHP, Composer and gitleaks.
# The PHP extension "amqp" is for the RabbitMQ transport of the kernel (Symfony Messenger, AMQP); "pcntl" lets a
# worker command of the kernel end its work when the container stops.
# The image also holds the tools of the contract checks: oasdiff (OpenAPI) and graphql-inspector (GraphQL, on Node.js).
ARG PHP_VERSION=8.4
FROM zricethezav/gitleaks:v8.30.0 AS gitleaks
FROM tufin/oasdiff:v1.45.0 AS oasdiff
FROM node:22-slim AS node
FROM composer:2 AS composer
FROM php:${PHP_VERSION}-cli

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions pdo_mysql pdo_pgsql zip intl mbstring pcntl

# Built from the source: the PHP 8.6 image has no "pecl", which the extension installer needs for "amqp".
ARG AMQP_VERSION=2.3.0
RUN apt-get update \
    && apt-get install -y --no-install-recommends librabbitmq-dev \
    && rm -rf /var/lib/apt/lists/* \
    && git clone --quiet --depth 1 --branch "v${AMQP_VERSION}" https://github.com/php-amqp/php-amqp.git /tmp/php-amqp \
    && cd /tmp/php-amqp && phpize && ./configure --quiet && make --quiet -j"$(nproc)" && make --quiet install \
    && docker-php-ext-enable amqp \
    && cd / && rm -r /tmp/php-amqp

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY --from=gitleaks /usr/bin/gitleaks /usr/local/bin/gitleaks
COPY --from=oasdiff /usr/bin/oasdiff /usr/local/bin/oasdiff
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && npm install --global --no-fund --no-audit @graphql-inspector/cli@8.0.1 graphql@16 \
    && npm cache clean --force

# The container runs with the user ID of the caller, so HOME must be writable for any user.
ENV HOME=/tmp/home \
    COMPOSER_HOME=/tmp/home/composer \
    COMPOSER_NO_INTERACTION=1
RUN mkdir -p /tmp/home/composer && chmod -R 0777 /tmp/home \
    && git config --system --add safe.directory '*'
