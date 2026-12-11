# Image locale de Chou'zy : même PHP (8.4) et même serveur (Apache) que le VPS,
# pour que ce qui marche ici marche aussi le jour de la mise en ligne.
FROM php:8.4-apache

# Extensions PHP utiles à Symfony :
# intl (dates et prix à la française), pdo_mysql (MariaDB), zip (Composer), opcache (vitesse).
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev \
    && docker-php-ext-install intl pdo_mysql zip opcache \
    && rm -rf /var/lib/apt/lists/*

# mod_rewrite : toutes les adresses passent par public/index.php (routeur de Symfony).
RUN a2enmod rewrite && echo "ServerName localhost" > /etc/apache2/conf-enabled/servername.conf

# Composer, copié depuis son image officielle.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/apache/vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php/php.ini /usr/local/etc/php/conf.d/chouzy.ini
COPY docker/php/entrypoint.sh /usr/local/bin/chouzy-entrypoint
RUN chmod +x /usr/local/bin/chouzy-entrypoint

WORKDIR /var/www/app

ENTRYPOINT ["chouzy-entrypoint"]
CMD ["apache2-foreground"]
