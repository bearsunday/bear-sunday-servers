# Production Dockerfile for BEAR.Sunday with RoadRunner
FROM php:8.4-cli-alpine AS base

# Install PHP extensions
RUN apk add --no-cache \
    $PHPIZE_DEPS \
    curl-dev \
    libpq-dev \
    icu-dev \
    && docker-php-ext-install \
    opcache \
    pdo_mysql \
    intl \
    sockets \
    && apk del $PHPIZE_DEPS \
    && rm -rf /var/cache/apk/*

# Copy PHP configuration
COPY roadrunner/docker/php.ini /usr/local/etc/php/conf.d/app.ini

# Set working directory
WORKDIR /app

# Build stage for composer dependencies
FROM base AS composer

# Install composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copy composer files first for caching
COPY app/composer.json app/composer.lock ./app/

# Install dependencies without dev (add RoadRunner packages)
WORKDIR /app/app
RUN composer require spiral/roadrunner-http:^3.0 nyholm/psr7:^1.8 --no-update \
    && composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Copy application source
WORKDIR /app
COPY app/ ./app/
COPY roadrunner/ ./roadrunner/

# Generate autoloader and run scripts
WORKDIR /app/app
RUN composer dump-autoload --optimize --classmap-authoritative \
    && composer run-script post-install-cmd --no-dev || true

# Compile for production
RUN composer compile

# Final production image
FROM base AS production

# Install RoadRunner binary
COPY --from=ghcr.io/roadrunner-server/roadrunner:2024 /usr/bin/rr /usr/bin/rr

# Copy application from composer stage
COPY --from=composer /app /app

# Set environment variables
ENV BEAR_CONTEXT=prod-hal-app \
    MAX_REQUESTS=1000

# Health check
HEALTHCHECK --interval=30s --timeout=3s --start-period=5s --retries=3 \
    CMD curl -f http://localhost:8082/ || exit 1

# Expose ports
EXPOSE 8082 2112

# Run RoadRunner
CMD ["rr", "serve", "-c", "/app/roadrunner/.rr.yaml"]
