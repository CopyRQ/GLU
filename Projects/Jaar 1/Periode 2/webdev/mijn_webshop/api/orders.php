<?php
declare(strict_types=1);

// start de api en controleer de methode
require __DIR__ . "/bootstrap.php";
requireMethod("POST");

$contentType = $_SERVER["CONTENT_TYPE"] ?? "";
if (stripos($contentType, "application/json") !== 0) {
    jsonResponse(["error" => "Content-Type must be application/json."], 415);
}

try {
    // lees json uit het request
    $order = json_decode(file_get_contents("php://input"), true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $error) {
    jsonResponse(["error" => "The order request must contain valid JSON."], 400);
}

if (!is_array($order)) {
    jsonResponse(["error" => "The order request must be a JSON object."], 400);
}

$productId = $order["product_id"] ?? null;
$quantity = $order["aantal"] ?? null;
$firstName = $order["voornaam"] ?? null;
$lastName = $order["achternaam"] ?? null;
$email = $order["email"] ?? null;

if (!is_int($productId) || $productId < 1) {
    jsonResponse(["error" => "A valid product id is required."], 400);
}
if (!is_int($quantity) || $quantity < 1) {
    jsonResponse(["error" => "Quantity must be a positive whole number."], 400);
}
if (!is_string($firstName) || trim($firstName) === "" || strlen(trim($firstName)) > 100) {
    jsonResponse(["error" => "Enter a first name of up to 100 characters."], 400);
}
if (!is_string($lastName) || trim($lastName) === "" || strlen(trim($lastName)) > 100) {
    jsonResponse(["error" => "Enter a last name of up to 100 characters."], 400);
}
if (!is_string($email) || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(["error" => "Enter a valid email address."], 400);
}

try {
    $pdo = database();
    // controleer of het product bestaat
    $productStatement = $pdo->prepare(
        "SELECT id, naam, prijs FROM producten WHERE id = :id"
    );
    $productStatement->execute(["id" => $productId]);
    $product = $productStatement->fetch();
    if (!$product) {
        jsonResponse(["error" => "Product not found."], 404);
    }

    // sla de nieuwe bestelling op
    $orderStatement = $pdo->prepare(
        "INSERT INTO bestellingen (product_id, product_naam, prijs_per_stuk, voornaam, achternaam, email, aantal)
         VALUES (:product_id, :product_naam, :prijs_per_stuk, :voornaam, :achternaam, :email, :aantal)"
    );
    $orderStatement->execute([
        "product_id" => $product["id"],
        "product_naam" => $product["naam"],
        "prijs_per_stuk" => $product["prijs"],
        "voornaam" => trim($firstName),
        "achternaam" => trim($lastName),
        "email" => trim($email),
        "aantal" => $quantity,
    ]);

    jsonResponse(["data" => ["order_id" => (int) $pdo->lastInsertId()]], 201);
} catch (PDOException $error) {
    error_log("Shop API order creation failed: " . $error->getMessage());
    jsonResponse(["error" => "The order could not be saved."], 500);
}
