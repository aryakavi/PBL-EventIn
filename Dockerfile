
FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libpq-dev \
        libicu-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_pgsql intl gd \
    && docker-php-ext-enable opcache \
    && a2enmod expires headers \
    && rm -rf /var/lib/apt/lists/*

# OPcache: bytecode PHP disimpan di memori supaya file tidak di-parse ulang
# pada setiap request. Kode tidak berubah tanpa deploy, jadi pengecekan
# timestamp dimatikan (validate_timestamps=0).
RUN printf '%s\n' \
    'opcache.enable=1' \
    'opcache.enable_cli=0' \
    'opcache.memory_consumption=128' \
    'opcache.interned_strings_buffer=16' \
    'opcache.max_accelerated_files=20000' \
    'opcache.validate_timestamps=0' \
    'opcache.save_comments=1' \
    > /usr/local/etc/php/conf.d/opcache.ini

# Cache aset statis di browser (CSS/JS/gambar). Tanpa ini browser selalu
# menanyakan ulang ke server (hanya ETag/Last-Modified yang dikirim Apache).
RUN printf '%s\n' \
    '<IfModule mod_expires.c>' \
    '  ExpiresActive On' \
    '  ExpiresByType text/css "access plus 1 day"' \
    '  ExpiresByType application/javascript "access plus 1 day"' \
    '  ExpiresByType image/png "access plus 30 days"' \
    '  ExpiresByType image/jpeg "access plus 30 days"' \
    '  ExpiresByType image/webp "access plus 30 days"' \
    '  ExpiresByType image/svg+xml "access plus 30 days"' \
    '  ExpiresByType font/woff2 "access plus 30 days"' \
    '</IfModule>' \
    > /etc/apache2/conf-enabled/cache-aset.conf

COPY . /var/www/html/

ENV PORT=10000
EXPOSE 10000

CMD ["sh", "-c", "sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -i \"s/:80/:${PORT}/\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
