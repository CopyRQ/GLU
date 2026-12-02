<?php
declare(strict_types=1);

$configPath = __DIR__ . "/../api/config.local.php";
if (is_file($configPath)) {
    $databaseConfig = require $configPath;
    if (!is_array($databaseConfig)) {
        throw new RuntimeException("The database configuration must return an array.");
    }
} else {
    // lokale Docker development settings
    $databaseConfig = [
        "DB_HOST" => "mysql_db",
        "DB_NAME" => "mijn_webshop",
        "DB_USER" => "root",
        "DB_PASSWORD" => "root",
    ];
}

$variables = ["DB_HOST", "DB_NAME", "DB_USER", "DB_PASSWORD"];
$connection = [];
foreach ($variables as $variable) {
    $value = $databaseConfig[$variable] ?? null;
    if (!is_string($value) || $value === "") {
        throw new RuntimeException("Missing required database configuration value: " . $variable);
    }
    $connection[$variable] = $value;
}

$pdo = new PDO(
    "mysql:host={$connection["DB_HOST"]};dbname={$connection["DB_NAME"]};charset=utf8mb4",
    $connection["DB_USER"],
    $connection["DB_PASSWORD"],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ],
);
