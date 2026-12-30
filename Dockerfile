FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libsqlite3-dev libonig-dev libicu-dev libzip-dev sqlite3 openssl \
    && docker-php-ext-install -j"$(nproc)" bcmath mbstring pdo_sqlite intl \
    && a2enmod rewrite headers \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY ["ERP Client/", "/var/www/html/"]

RUN mkdir -p /var/www/html/storage/database /var/www/html/storage/logs /var/www/html/storage/sessions /var/www/html/storage/cache /var/www/html/storage/uploads /var/www/html/storage/backups \
    && chown -R www-data:www-data /var/www/html/storage \
    && sed -ri 's#^Listen 80$#Listen 10000#' /etc/apache2/ports.conf \
    && sed -ri 's#<VirtualHost \*:80>#<VirtualHost *:10000>#' /etc/apache2/sites-enabled/000-default.conf \
    && sed -ri 's#DocumentRoot /var/www/html#DocumentRoot /var/www/html/public#' /etc/apache2/sites-enabled/000-default.conf

RUN printf '<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' > /etc/apache2/conf-available/erp.conf \
    && a2enconf erp

COPY docker-entrypoint.sh /usr/local/bin/erp-entrypoint
RUN chmod 0755 /usr/local/bin/erp-entrypoint

EXPOSE 10000
ENTRYPOINT ["erp-entrypoint"]
