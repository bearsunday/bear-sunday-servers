# Production Dockerfile for BEAR.Sunday with Swoole
FROM php:8.4-cli-alpine AS base

ARG SWOOLE_VERSION=6.0.0

# Install build dependencies and PHP extensions
RUN apk add --no-cache \
    $PHPIZE_DEPS \
    openssl-dev \
    linux-headers \
    curl \
    curl-dev \
    libpq-dev \
    icu-dev \
    && docker-php-ext-install \
    opcache \
    pdo_mysql \
    intl \
    && pecl install "swoole-${SWOOLE_VERSION}" \
    && docker-php-ext-enable swoole \
    && apk del $PHPIZE_DEPS linux-headers \
    && rm -rf /var/cache/apk/*

# Copy PHP configuration
COPY swoole/docker/php.ini /usr/local/etc/php/conf.d/app.ini

# Set working directory
WORKDIR /app

# Build stage for composer dependencies
FROM base AS composer

# Install composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copy composer files first for caching
COPY app/composer.json app/composer.lock ./app/

# Install dependencies without dev (add bear/swoole)
WORKDIR /app/app
RUN composer require bear/swoole --no-update \
    && composer require fastd/http:5.0.x-dev --no-update \
    && composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Copy application source
WORKDIR /app
COPY app/ ./app/
COPY swoole/ ./swoole/

# Generate autoloader and run scripts
WORKDIR /app/app
RUN composer dump-autoload --optimize --classmap-authoritative \
    && composer run-script post-install-cmd --no-dev || true

# Compile for production
RUN composer compile

# Final production image
FROM base AS production

# Copy application from composer stage
COPY --from=composer /app /app

# Set environment variables
ENV BEAR_CONTEXT=prod-hal-app \
    SWOOLE_IP=0.0.0.0 \
    SWOOLE_PORT=8081

# Health check
HEALTHCHECK --interval=30s --timeout=3s --start-period=5s --retries=3 \
    CMD curl -f http://localhost:8081/ || exit 1

# Expose port
EXPOSE 8081

# Run Swoole server
WORKDIR /app
CMD ["php", "swoole/bin/swoole.php"]
