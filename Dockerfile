FROM php:8.2-fpm-alpine

WORKDIR /var/www/html

# Instalar dependencias
RUN apk add --no-cache \
    git curl zip unzip nodejs npm build-base \
    bash \
    dcron \
    libzip-dev \
    libpng-dev \
    libxml2-dev \
    oniguruma-dev

# Extensiones PHP necesarias
RUN docker-php-ext-install pdo_mysql mbstring zip exif pcntl gd

# Instalar composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Copiar archivos de Laravel
COPY . .

# Instalar dependencias PHP
RUN composer install --no-dev --optimize-autoloader --ignore-platform-reqs -vvv

# Copiar crontab
COPY docker/crontab /etc/crontabs/root
RUN chmod 0644 /etc/crontabs/root

# Permisos para storage y cache
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Exponer puerto interno
EXPOSE 9000

# Ejecutar PHP-FPM y Cron
CMD ["sh", "-c", "php artisan migrate --force && php-fpm && crond -f"]
