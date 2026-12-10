
FROM php:8.3-apache

# Instala certificados confiáveis e extensão PDO MySQL
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates \
    && docker-php-ext-install pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

# Copia o projeto PHP para o Apache
COPY EcoSP/ /var/www/html/

# Configura a porta utilizada pelo Render
RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:10000>/' \
    /etc/apache2/sites-available/000-default.conf

# Prepara o diretório de uploads
RUN mkdir -p /var/www/html/api/schedules/uploads \
    && chown -R www-data:www-data /var/www/html/api/schedules/uploads

EXPOSE 10000

CMD ["apache2-foreground"]
