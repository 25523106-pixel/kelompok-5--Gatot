FROM php:8.2-apache

RUN docker-php-ext-install pdo pdo_mysql
RUN a2enmod rewrite

COPY www/ /var/www/html/
RUN chown -R www-data:www-data /var/www/html/uploads

EXPOSE 80