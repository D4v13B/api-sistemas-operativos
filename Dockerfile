# Use an official PHP image with FPM
FROM php:8.2-fpm-alpine

# Set working directory
WORKDIR /var/www/html

# Install system dependencies
RUN apk add --no-cache \
    git \
    curl \
    zip \
    unzip \
    nodejs \
    npm \
    build-base \
    php82-pdo_mysql \
    php82-dom \
    php82-xml \
    php82-ctype \
    php82-mbstring \
    php82-tokenizer \
    php82-fileinfo \
    php82-session \
    php82-opcache \
    php82-gd \
    php82-json \
    php82-curl \
    php82-fpm \
    dcron # Install dcron for cron functionality

# Copy composer.lock and composer.json
COPY composer.json composer.lock ./

# Install Composer dependencies
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
RUN composer install --no-dev --optimize-autoloader --ignore-platform-reqs

# Copy the rest of the application code
COPY . .

# Generate application key (if not already set in .env) and run migrations/cache commands
RUN cp .env.example .env || true
RUN php artisan key:generate || true
RUN php artisan config:clear
RUN php artisan cache:clear
RUN php artisan view:clear
RUN php artisan optimize

# Add cron job for Laravel scheduler
COPY docker/crontab /etc/crontabs/root
RUN chmod 0644 /etc/crontabs/root

# Set permissions for storage and bootstrap/cache
RUN chown -R www-data:www-data storage bootstrap/cache
RUN chmod -R 775 storage bootstrap/cache

# Expose port 9000 for PHP-FPM
EXPOSE 9000

# Start PHP-FPM and Cron
CMD ["sh", "-c", "php-fpm && crond -f"]
