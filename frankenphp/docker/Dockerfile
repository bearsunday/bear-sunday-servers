# Production Dockerfile for BEAR.Sunday with FrankenPHP
FROM dunglas/frankenphp:php8.4-alpine AS base

# Install PHP extensions
RUN install-php-extensions \
    opcache \
    pdo_mysql \
    intl

# Copy PHP configuration
COPY frankenphp/docker/php.ini /usr/local/etc/php/conf.d/app.ini

# Set working directory
WORKDIR /app

# Build stage for composer dependencies
FROM base AS composer

# Install composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copy composer files first for caching
COPY app/composer.json app/composer.lock ./app/

# Install dependencies without dev
WORKDIR /app/app
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Copy application source
WORKDIR /app
COPY app/ ./app/
COPY frankenphp/ ./frankenphp/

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

# Copy Caddyfile
COPY frankenphp/docker/Caddyfile /etc/caddy/Caddyfile

# Set environment variables
ENV BEAR_CONTEXT=prod-hal-app \
    MAX_REQUESTS=1000 \
    SERVER_NAME=:8080 \
    FRANKENPHP_NUM_WORKERS=4

# Health check
HEALTHCHECK --interval=30s --timeout=3s --start-period=5s --retries=3 \
    CMD wget -q --spider http://localhost:8080/health || exit 1

# Expose port
EXPOSE 8080

# Run FrankenPHP
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
