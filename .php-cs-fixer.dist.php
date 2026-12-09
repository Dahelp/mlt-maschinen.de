<?php
declare(strict_types=1);

$finder = PhpCsFixer\Finder::create()
    ->in([__DIR__ . '/app', __DIR__ . '/tests'])
    ->append([__DIR__ . '/cli.php', __DIR__ . '/router.php', __DIR__ . '/public/index.php', __DIR__ . '/config.example.php'])
    ->name('*.php');

return (new PhpCsFixer\Config())
    ->setRules(['@PSR12' => true, 'array_syntax' => ['syntax' => 'short'], 'single_quote' => true])
    ->setFinder($finder)
    ->setUsingCache(false);
