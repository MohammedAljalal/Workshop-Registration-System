FROM php:8.2-apache

# Install PDO MySQL extension
RUN docker-php-ext-install pdo pdo_mysql

# Enable Apache rewrite module
RUN a2enmod rewrite

# Copy project files
COPY . /var/www/html/

# Set appropriate directory permissions
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80

# Dynamically set Apache port at container boot from Railway's $PORT
CMD ["sh", "-c", "PORT=${PORT:-80} && sed -i \"s/Listen [0-9]*/Listen $PORT/g\" /etc/apache2/ports.conf && sed -i \"s/<VirtualHost \\*:[0-9]*>/<VirtualHost \\*:$PORT>/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
