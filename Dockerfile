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

# Dynamically bind to Railway's $PORT (defaults to 8080) and start Apache
CMD sed -i "s/Listen 80/Listen ${PORT:-8080}/" /etc/apache2/ports.conf && sed -i "s/<VirtualHost \*:80>/<VirtualHost \*:${PORT:-8080}>/" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground
