<?php
$requestedPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$publicRoot = realpath(__DIR__);
$requestedFile = realpath(__DIR__ . $requestedPath);
if ($requestedFile && is_file($requestedFile) &&
    strpos($requestedFile, $publicRoot . DIRECTORY_SEPARATOR) === 0) {
    return false;
}
require __DIR__ . '/index.php';
