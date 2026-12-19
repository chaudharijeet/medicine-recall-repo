FROM php:8.4-cli-alpine
RUN --mount=type=secret,id=build_ca,target=/etc/ssl/certs/ca-certificates.crt docker-php-ext-install pdo_mysql
WORKDIR /app
COPY --chown=www-data:www-data . .
USER www-data
EXPOSE 3000
CMD ["php", "-S", "0.0.0.0:3000", "-t", "public"]
