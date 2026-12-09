<?php

declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
try {
    if (!is_file(Mlt\Config::storage().'/catalog.sqlite')) {
        throw new Mlt\HttpException(503, 'Сначала выполните php cli.php install.');
    }
    Mlt\Security::start();
    (new Mlt\Application())->handle();
} catch (Mlt\HttpException $e) {
    http_response_code($e->status);
    Mlt\View::render('site/error', ['code' => $e->status,'message' => $e->getMessage(),'title' => (string)$e->status]);
} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>MLT</title><h1>Die Seite ist vorübergehend nicht verfügbar.</h1><p>Bitte versuchen Sie es später erneut.</p>';
}
