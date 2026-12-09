<?php

declare(strict_types=1);
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
$file = realpath(__DIR__.'/public'.$path);
$assets = realpath(__DIR__.'/public/assets');
if (str_starts_with($path, '/assets/') && $file && $assets && str_starts_with($file, $assets.DIRECTORY_SEPARATOR) && is_file($file) && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['css','js','svg','woff2','ttf','webp','png','ico'], true)) {
    return false;
}
require __DIR__.'/public/index.php';
