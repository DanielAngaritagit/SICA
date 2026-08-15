# Imagen para desplegar SICA en un host basado en contenedores (Render, etc.).
# Render (y la mayoría de estos hosts) inyecta la variable PORT en tiempo de ejecución — Apache
# tiene que escuchar ahí, no en el 80 fijo. Eso lo resuelve docker-entrypoint.sh al arrancar.

FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev libzip-dev libicu-dev libfreetype6-dev libjpeg62-turbo-dev libpng-dev libxml2-dev libonig-dev unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_pgsql pgsql mbstring zip gd intl \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
# xml, dom, simplexml, xmlreader y xmlwriter NO se instalan — la imagen base php:8.3-apache ya
# las trae compiladas (confirmado con el aviso "simplexml (simplexml) is already loaded!" al
# intentar reconstruirlas). Intentar reinstalarlas rompía el build por un header interno de dom
# (ext/dom/dom_ce.h) que no queda expuesto entre extensiones al recompilarlas por separado.

WORKDIR /var/www/html
COPY . .

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer \
    && composer install --no-dev --optimize-autoloader --no-interaction \
    && chown -R www-data:www-data /var/www/html

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
