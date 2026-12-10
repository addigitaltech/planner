# PHP 8.4.27 includes Render's published PHP2Shell security fixes.
FROM node:22-bookworm-slim AS assets
WORKDIR /src
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY vite.config.js ./
COPY public ./public
RUN npm run build

FROM php:8.4.27-apache-bookworm AS app

RUN apt-get update && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libpq-dev \
        libxml2-dev \
        libzip-dev \
    && for ext in bcmath curl exif gd intl mbstring opcache pdo_pgsql zip; do \
        if ! php -m | grep -qi "^${ext}$"; then \
            if [ "${ext}" = "gd" ]; then \
                docker-php-ext-configure gd --with-freetype --with-jpeg; \
            fi; \
            docker-php-ext-install -j"$(nproc)" "${ext}"; \
        fi; \
    done \
    && a2enmod headers rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY . .
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

COPY --from=assets /src/public/build ./public/build
COPY deploy/render/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/render/start.sh /usr/local/bin/render-start
RUN chmod 0755 /usr/local/bin/render-start

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
EXPOSE 10000
CMD ["/usr/local/bin/render-start"]
