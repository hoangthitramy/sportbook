# Image chạy toàn bộ SportBook trong một container cho bản demo:
# nginx (cổng $PORT) → php-fpm (Laravel) và → Node.js (Socket.IO tại /socket.io)
FROM php:8.4-fpm-alpine

RUN apk add --no-cache nginx nodejs npm supervisor sqlite gettext icu-libs libzip \
    && apk add --no-cache --virtual .build icu-dev libzip-dev $PHPIZE_DEPS \
    && docker-php-ext-install intl zip bcmath pcntl opcache \
    && apk del .build

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Cài thư viện trước để tận dụng cache của Docker
COPY api/composer.json api/composer.lock api/
RUN cd api && composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY realtime/package.json realtime/package-lock.json realtime/
RUN cd realtime && npm ci --omit=dev

COPY api api
COPY realtime/src realtime/src
RUN cd api && composer dump-autoload --optimize --no-dev \
    && rm -f .env database/database.sqlite \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache database

COPY deploy/nginx.conf /etc/nginx/http.d/default.conf.template
COPY deploy/supervisord.conf /etc/supervisord.conf
COPY deploy/php.ini /usr/local/etc/php/conf.d/zz-sportbook.ini
COPY deploy/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

ENV PORT=10000
EXPOSE 10000
ENTRYPOINT ["/entrypoint.sh"]
