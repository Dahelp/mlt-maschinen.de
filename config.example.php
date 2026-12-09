<?php

declare(strict_types=1);
return [
    'environment' => 'local',
    'base_url' => 'http://127.0.0.1:8088',
    'allowed_hosts' => ['127.0.0.1', 'localhost'],
    'local_only' => true,
    'app_key' => 'GENERATE_WITH_CLI_INSTALL',
    'storage_path' => __DIR__ . '/storage',
    'contact_delivery' => 'inbox',
];
