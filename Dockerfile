# ============================================================
# HR Portal - Dockerfile
# VULNERABLE: PHP 7.4 with intentionally insecure configuration
# ============================================================

FROM php:7.4-apache

# Install PHP extensions
RUN docker-php-ext-install mysqli pdo pdo_mysql

# ---------------------------------------------------------------
# VULNERABLE: Enable display_errors, expose PHP version
# ---------------------------------------------------------------
RUN { \
    echo 'display_errors         = On';  \
    echo 'display_startup_errors = On';  \
    echo 'error_reporting        = E_ALL'; \
    echo 'expose_php             = On';  \
    echo 'allow_url_include      = On';  \
    echo 'allow_url_fopen        = On';  \
} >> /usr/local/etc/php/php.ini

# ---------------------------------------------------------------
# VULNERABLE Apache configuration:
#   - Directory listing enabled for /uploads/
#   - .env file served (Apache normally blocks dotfiles)
#   - PHP execution enabled in /uploads/ (webshell execution)
#   - Server signature / version exposed
# ---------------------------------------------------------------
RUN { \
    echo '<Directory /var/www/html/uploads>'; \
    echo '    Options Indexes FollowSymLinks'; \
    echo '    AllowOverride None'; \
    echo '    Require all granted'; \
    echo '    php_admin_value engine On'; \
    echo '</Directory>'; \
    echo ''; \
    echo '<Directory /var/www/html/backup>'; \
    echo '    Options Indexes FollowSymLinks'; \
    echo '    AllowOverride None'; \
    echo '    Require all granted'; \
    echo '</Directory>'; \
    echo ''; \
    echo '# VULNERABLE: Allow .env to be served'; \
    echo '<FilesMatch "^\.env">'; \
    echo '    Require all granted'; \
    echo '</FilesMatch>'; \
    echo ''; \
    echo '# VULNERABLE: Expose server version'; \
    echo 'ServerTokens Full'; \
    echo 'ServerSignature On'; \
} > /etc/apache2/conf-available/hrportal-vuln.conf

RUN a2enconf hrportal-vuln

# Remove Apache default dotfile protection (allow .env)
RUN sed -i 's/<FilesMatch "^\\.ht">/<FilesMatch "^\\.ht_disabled">/' \
    /etc/apache2/conf-available/security.conf 2>/dev/null || true

# Enable mod_rewrite
RUN a2enmod rewrite

# Copy application files
COPY public/           /var/www/html/
COPY config.php        /var/www/html/config.php
COPY .env              /var/www/html/.env
COPY backup/           /var/www/html/backup/
COPY uploads/          /var/www/html/uploads/

# Fix permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 777 /var/www/html/uploads

# VULNERABLE: Running as default www-data (not dropped to minimal user)
EXPOSE 80
