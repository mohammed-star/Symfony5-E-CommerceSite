# Image de production / démo : FrankenPHP (serveur PHP moderne recommandé par Symfony).
FROM dunglas/frankenphp:1-php8.3

RUN install-php-extensions intl pdo_sqlite zip opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV APP_ENV=prod \
    APP_DEBUG=0 \
    COMPOSER_ALLOW_SUPERUSER=1 \
    PORT=8080 \
    # Derrière le proxy HTTPS de l'hébergeur : URLs absolues en https (retour Stripe, emails)
    SYMFONY_TRUSTED_PROXIES=private_ranges \
    SYMFONY_TRUSTED_HEADERS=x-forwarded-for,x-forwarded-proto,x-forwarded-host,x-forwarded-port

WORKDIR /app

# Dépendances d'abord (meilleur cache Docker)
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --classmap-authoritative --no-dev \
    && composer dump-env prod \
    && composer run-script --no-dev post-install-cmd \
    && mkdir -p var public/uploads/products \
    && chmod +x docker/entrypoint.sh

EXPOSE 8080

ENTRYPOINT ["docker/entrypoint.sh"]
