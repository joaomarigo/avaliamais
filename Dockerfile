FROM php:8.2-apache

RUN docker-php-ext-install mysqli pdo pdo_mysql

# Copia tudo da raiz pro Apache
COPY . /var/www/html/

EXPOSE 80