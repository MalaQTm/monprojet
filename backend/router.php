<?php

$publicDirectory = realpath(__DIR__.'/public');
$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$requestedFile = realpath($publicDirectory.DIRECTORY_SEPARATOR.ltrim(str_replace('/', DIRECTORY_SEPARATOR, $requestPath), DIRECTORY_SEPARATOR));

if ($requestPath !== '/' && $requestedFile !== false
    && str_starts_with($requestedFile, $publicDirectory.DIRECTORY_SEPARATOR)
    && is_file($requestedFile)) {
    return false;
}

require $publicDirectory.'/index.php';
