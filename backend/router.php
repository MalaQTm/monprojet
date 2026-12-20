<?php

/*
 * Routeur pour le serveur PHP intégré (développement uniquement) :
 *   php -S 127.0.0.1:8000 -t public router.php
 * Les fichiers existants de public/ sont servis directement ; tout le reste passe par Symfony.
 */
$publicDirectory = realpath(__DIR__.'/public');
$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$requestedFile = realpath($publicDirectory.DIRECTORY_SEPARATOR.ltrim(str_replace('/', DIRECTORY_SEPARATOR, $requestPath), DIRECTORY_SEPARATOR));

if ($requestPath !== '/' && $requestedFile !== false
    && str_starts_with($requestedFile, $publicDirectory.DIRECTORY_SEPARATOR)
    && is_file($requestedFile)) {
    return false;
}

// Le runtime Symfony lit le front controller depuis SCRIPT_FILENAME.
$_SERVER['SCRIPT_FILENAME'] = $publicDirectory.DIRECTORY_SEPARATOR.'index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require $publicDirectory.'/index.php';
