<?php

declare(strict_types=1);
define("ROOT_PATH", dirname(__DIR__));
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, "Mlt\\")) {
        $file = ROOT_PATH . "/app/" . str_replace("\\", "/", substr($class, 4)) . ".php";
        if (is_file($file)) {
            require $file;
        }
    }
});
require __DIR__ . "/helpers.php";
$configFile = ROOT_PATH . "/.env.php";
Mlt\Config::load(is_file($configFile) ? require $configFile : require ROOT_PATH . "/config.example.php");
date_default_timezone_set("Europe/Berlin");
error_reporting(E_ALL);
ini_set("display_errors", "0");
ini_set("log_errors", "1");
if (is_dir(Mlt\Config::storage())) {
    ini_set("error_log", Mlt\Config::storage() . "/application.log");
}
