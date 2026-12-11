#!/bin/sh
set -e

# Base SQLite : migrations à chaque démarrage, données de démo si la base est vide.
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

if [ "$(php bin/console dbal:run-sql 'SELECT COUNT(*) AS n FROM product' 2>/dev/null | grep -Eo '[0-9]+' | tail -1)" = "0" ]; then
    echo "Base vide : chargement des données de démo"
    php bin/console doctrine:fixtures:load --no-interaction
fi

php bin/console cache:warmup

exec frankenphp php-server --root public/ --listen ":${PORT:-8080}"
