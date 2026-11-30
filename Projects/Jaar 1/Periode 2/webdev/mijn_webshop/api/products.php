<?php
declare(strict_types=1);

require __DIR__ . "/bootstrap.php";
requireMethod("GET");

try {
    $pdo = database();
    if (isset($_GET["id"])) {
        $id = is_string($_GET["id"])
            ? filter_var($_GET["id"], FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]])
            : false;
        if ($id === false) {
            jsonResponse(["error" => "A valid product id is required."], 400);
        }

        $statement = $pdo->prepare(
            "SELECT id, naam, prijs, omschrijving, afbeelding FROM producten WHERE id = :id"
        );
        $statement->execute(["id" => $id]);
        $product = $statement->fetch();
        if (!$product) {
            jsonResponse(["error" => "Product not found."], 404);
        }
        jsonResponse(["data" => $product]);
    }

    $products = $pdo->query(
        "SELECT id, naam, prijs, omschrijving, afbeelding FROM producten ORDER BY id"
    )->fetchAll();
    jsonResponse(["data" => $products]);
} catch (PDOException $error) {
    error_log("Shop API product query failed: " . $error->getMessage());
    jsonResponse(["error" => "Products could not be loaded."], 500);
}
