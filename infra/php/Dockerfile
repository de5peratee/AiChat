# Базовый PHP-образ для всех Laravel-сервисов (TICKET-001).
# Один образ = ноль дрейфа между сервисами (см. tickets/devops/README.md «Расширяемо»).
FROM php:8.3-fpm-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libpq-dev libzip-dev curl ca-certificates \
    libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install pdo pdo_pgsql pgsql pcntl zip gd \
 && pecl install redis pcov \
 && docker-php-ext-enable redis pcov \
 && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Запуск dev-сервера Laravel (в проде заменить на php-fpm + nginx).
# APP_KEY генерируем только если его нет: иначе каждый рестарт переписывал бы ключ
# в .env, и зашифрованные данные (ключи LLM-провайдеров) становились бы нечитаемыми.
# Порт внутри контейнера всегда 8000; наружу маппится в compose (8080..8085).
# PHP_CLI_SERVER_WORKERS — конкурентные запросы dev-сервера (SSE не блокирует API).
EXPOSE 8000
ENV PHP_CLI_SERVER_WORKERS=4
CMD ["sh", "-c", "composer install --no-interaction --prefer-dist && (grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force --no-interaction 2>/dev/null); php artisan migrate --force --no-interaction 2>/dev/null; php artisan serve --host=0.0.0.0 --port=8000"]
