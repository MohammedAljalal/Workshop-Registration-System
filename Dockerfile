FROM php:8.2-apache

# Install PDO MySQL
RUN docker-php-ext-install pdo pdo_mysql

# Enable rewrite and dir modules
RUN a2enmod rewrite dir

# Copy custom Apache virtualhost config
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

# Copy application files
COPY . /var/www/html/

# Permissions
RUN chown -R www-data:www-data /var/www/html

EXPOSE 8080

# Dynamically write Railway's $PORT to ports.conf and start Apache
CMD ["sh", "-c", "echo \"Listen ${PORT:-8080}\" > /etc/apache2/ports.conf && exec apache2-foreground"]
