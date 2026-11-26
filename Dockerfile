FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev \
    && docker-php-ext-install -j"$(nproc)" mysqli curl \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY --chown=www-data:www-data . /var/www/html/
COPY docker-entrypoint.sh /usr/local/bin/studymate-entrypoint
RUN chmod 755 /usr/local/bin/studymate-entrypoint

EXPOSE 8080

ENTRYPOINT ["studymate-entrypoint"]
