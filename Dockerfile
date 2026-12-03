# MediTrack production image
# Apache + PHP 8.3, MySQL and PostgreSQL PDO drivers, listens on $PORT (10000).

FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql pdo_pgsql \
    && if ! php -m | grep -qi '^mbstring$'; then \
         apt-get install -y --no-install-recommends libonig-dev; \
         docker-php-ext-install -j"$(nproc)" mbstring; \
       fi \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-meditrack.ini
COPY docker/entrypoint.sh /usr/local/bin/meditrack-entrypoint
RUN chmod 755 /usr/local/bin/meditrack-entrypoint

WORKDIR /var/www/html
COPY . /var/www/html
RUN chown -R www-data:www-data /var/www/html

ENV PORT=10000
EXPOSE 10000

ENTRYPOINT ["meditrack-entrypoint"]
CMD ["apache2-foreground"]
