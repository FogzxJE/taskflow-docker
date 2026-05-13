# PHP 8.2 with Apache
FROM php:8.2-apache

# Install PostgreSQL driver + Redis extension
RUN apt-get update && apt-get install -y libpq-dev && \
    docker-php-ext-install pdo pdo_pgsql && \
    pecl install redis && docker-php-ext-enable redis && \
    apt-get clean && rm -rf /var/lib/apt/lists/*

# Enable Apache mod_rewrite (for clean URLs)
RUN a2enmod rewrite

# Copy source
COPY . /var/www/html/

# Apache config: allow .htaccess
RUN sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

# .htaccess to route all requests to index.php and pass Authorization header
# We need to manually pass the Authorization header because Apache strips it by default for PHP
RUN echo '<IfModule mod_rewrite.c>\n\
    RewriteEngine On\n\
    RewriteCond %{HTTP:Authorization} .\n\
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]\n\
    RewriteCond %{REQUEST_FILENAME} !-f\n\
    RewriteRule ^ index.php [QSA,L]\n\
</IfModule>' > /var/www/html/.htaccess

# Health check
HEALTHCHECK --interval=30s --timeout=10s --start-period=30s --retries=3 \
    CMD curl -f http://localhost/api/health || exit 1

EXPOSE 80
