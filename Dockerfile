FROM php:8.3-apache

# Install SQLite & MySQL PDO extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
        libsqlite3-dev \
    && docker-php-ext-install pdo pdo_sqlite pdo_mysql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY . /var/www/html/

# Ensure SQLite & avatar upload directory is writable by Apache
RUN mkdir -p /var/www/html/database/data/avatars \
    && chown -R www-data:www-data /var/www/html/database/data \
    && chmod -R 775 /var/www/html/database/data

# Support dynamic $PORT (Railway / Render / Fly.io)
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

EXPOSE 8080

CMD ["sh", "-c", "PORT=${PORT:-8080}; sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf; sed -i \"s/:80>/:${PORT}>/\" /etc/apache2/sites-available/000-default.conf; apache2-foreground"]
