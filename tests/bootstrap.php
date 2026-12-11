<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// Base de test reconstruite à chaque lancement : migrations + fixtures.
// Chaque test tourne ensuite dans une transaction annulée (dama/doctrine-test-bundle).
if (!getenv('SKIP_DB_RESET')) {
    $console = escapeshellarg(dirname(__DIR__).'/bin/console');
    foreach ([
        'doctrine:schema:drop --force --full-database',
        'doctrine:migrations:migrate --no-interaction',
        'doctrine:fixtures:load --no-interaction',
    ] as $command) {
        passthru(sprintf('php %s %s --env=test --quiet', $console, $command), $exitCode);
        if (0 !== $exitCode) {
            throw new RuntimeException(sprintf('La commande "%s" a échoué.', $command));
        }
    }
}
