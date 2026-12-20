<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

/*
 * Base de test dédiée (technoplus_stock_test) recréée à chaque lancement de la suite :
 * schéma Doctrine + jeu de données de démonstration.
 */
if (($_SERVER['APP_ENV'] ?? '') === 'test' && !getenv('TP_SANS_RESET')) {
    $console = escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/bin/console').' --env=test --no-interaction --quiet ';
    foreach ([
        'doctrine:database:drop --force --if-exists',
        'doctrine:database:create',
        'doctrine:schema:create',
        'app:donnees-demo',
    ] as $commande) {
        passthru($console.$commande, $code);
        if ($code !== 0) {
            fwrite(STDERR, "Échec de la préparation de la base de test : $commande\n");
            exit(1);
        }
    }
}
