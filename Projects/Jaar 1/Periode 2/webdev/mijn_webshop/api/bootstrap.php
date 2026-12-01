<?php
declare(strict_types=1);

// stuur het antwoord als json
function jsonResponse(array $body, int $status = 200): void
{
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$localConfigPath = __DIR__ . "/config.local.php";
$localConfig = [];
if (is_file($localConfigPath)) {
    $loadedConfig = require $localConfigPath;
    if (!is_array($loadedConfig)) {
        error_log("The local API configuration must return an array.");
        jsonResponse(["error" => "The API configuration is invalid."], 503);
    }
    $localConfig = $loadedConfig;
}

function configurationValue(string $name): ?string
{
    global $localConfig;
    $value = $localConfig[$name] ?? getenv($name);
    return is_string($value) && $value !== "" ? $value : null;
}

$allowedOrigin = configurationValue("SHOP_ALLOWED_ORIGIN");
if ($allowedOrigin === null) {
    $allowedOrigin = "https://copyrq.github.io";
}

$origin = $_SERVER["HTTP_ORIGIN"] ?? "";
if ($origin !== "" && !hash_equals($allowedOrigin, $origin)) {
    jsonResponse(["error" => "Origin is not allowed."], 403);
}

header("Access-Control-Allow-Origin: " . $allowedOrigin);
header("Vary: Origin");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// beantwoord een preflight-request
if (($_SERVER["REQUEST_METHOD"] ?? "") === "OPTIONS") {
    http_response_code(204);
    exit;
}

function requireMethod(string $method): void
{
    if (($_SERVER["REQUEST_METHOD"] ?? "") !== $method) {
        header("Allow: " . $method . ", OPTIONS");
        jsonResponse(["error" => "Method not allowed."], 405);
    }
}

function database(): PDO
{
    // haal alle database-instellingen op
    $variables = ["DB_HOST", "DB_NAME", "DB_USER", "DB_PASSWORD"];
    $configuration = [];
    foreach ($variables as $variable) {
        $value = configurationValue($variable);
        if ($value === null) {
            error_log("Missing required API configuration value: " . $variable);
            jsonResponse(["error" => "The API database is not configured."], 503);
        }
        $configuration[$variable] = $value;
    }

    try {
        return new PDO(
            "mysql:host={$configuration["DB_HOST"]};dbname={$configuration["DB_NAME"]};charset=utf8mb4",
            $configuration["DB_USER"],
            $configuration["DB_PASSWORD"],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ],
        );
    } catch (PDOException $error) {
        error_log("Shop API database connection failed: " . $error->getMessage());
        jsonResponse(["error" => "The API could not connect to its database."], 503);
    }
}
