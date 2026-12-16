FROM node:22-bookworm-slim AS frontend
WORKDIR /src
COPY package.json package-lock.json ./
RUN npm ci
COPY resources ./resources
COPY vite.config.js postcss.config.js tailwind.config.js ./
RUN npm run build

FROM php:8.4-apache AS runtime
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev libxml2-dev libzip-dev libcurl4-openssl-dev libstdc++6 unzip \
    && docker-php-ext-install pdo_mysql mbstring xml dom zip curl \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=frontend /usr/local/bin/node /usr/local/bin/node
WORKDIR /var/www/html
COPY . .
COPY --from=frontend /src/public/build ./public/build
RUN node --version \
    && composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\nServerName localhost\n' > /etc/apache2/conf-available/english-course.conf \
    && a2enconf english-course
ENV APP_ENV=production APP_DEBUG=false APP_DEMO=false APP_LOCALE=bg APP_FALLBACK_LOCALE=en DB_CONNECTION=mariadb SESSION_DRIVER=database SESSION_SECURE_COOKIE=true CACHE_STORE=database LOG_CHANNEL=stderr
ENV STRIPE_MODE=test PORT=8080
EXPOSE 8080
ENTRYPOINT ["/bin/sh","/var/www/html/deploy/docker-entrypoint.sh"]
CMD ["apache2-foreground"]
