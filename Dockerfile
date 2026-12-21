# PHP 8.3 + Apache con la extensión pdo_mysql que necesita Plainer
FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql

# Solo se copia lo que la web necesita: así .env, misc/ o docker/ nunca quedan accesibles desde el navegador
COPY index.php /var/www/html/
COPY src/ /var/www/html/src/
