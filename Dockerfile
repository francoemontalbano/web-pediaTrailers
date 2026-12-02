FROM php:8.2-apache-bookworm

RUN docker-php-ext-install mysqli \
    && php -r 'foreach (["mysqli", "mbstring", "curl"] as $e) { if (!extension_loaded($e)) exit(1); }' \
    && printf 'RedirectMatch 302 "^/$" "/pages/login.php"\n<Directory "/var/www/html">\n    Options -Indexes\n</Directory>\n' > /etc/apache2/conf-available/pediatrailers.conf \
    && a2enconf pediatrailers

COPY pages/ /var/www/html/pages/
COPY css/ /var/www/html/css/
COPY img/ /var/www/html/img/
