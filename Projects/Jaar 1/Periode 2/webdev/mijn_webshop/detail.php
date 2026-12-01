<?php
// laad de databaseverbinding
include "includes/db.php";

// lees het productnummer uit de adresbalk
$id = isset($_GET["id"]) && is_string($_GET["id"])
    ? filter_var($_GET["id"], FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]])
    : false;
$product = false;

// zoek het product in de database
if ($id !== false) {
    $statement = $pdo->prepare("SELECT id, naam, prijs, omschrijving, afbeelding FROM producten WHERE id = :id");
    $statement->execute(["id" => $id]);
    $product = $statement->fetch();
}

// maak een lijst voor de beschikbare productfoto's
$productImages = [];
if ($product && isset($product["afbeelding"]) && is_string($product["afbeelding"])) {
    $imageName = basename($product["afbeelding"]);
    if (preg_match('/\A[a-zA-Z0-9_-]+\.(?:png|jpe?g|webp)\z/i', $imageName)) {
        $imageDirectory = __DIR__ . "/assets/images/deltarune/products/";
        $imageExtension = pathinfo($imageName, PATHINFO_EXTENSION);
        $imageStem = pathinfo($imageName, PATHINFO_FILENAME);

        // controleer welke fotobestanden echt bestaan
        foreach ([$imageName, $imageStem . "-2." . $imageExtension, $imageStem . "-3." . $imageExtension] as $photo) {
            if (is_file($imageDirectory . $photo)) {
                $productImages[] = "assets/images/deltarune/products/" . rawurlencode($photo) . "?v=3";
            }
        }
    }
}

// toon een foutstatus als het product niet bestaat
if (!$product) {
    http_response_code(404);
}

$previewProduct = $product;
$largePreview = (bool) $product;
// kies de tekst onder het winkelkarakter
$dialogueLines = $product
    ? ["A curious little find.", "Have a closer look before you decide."]
    : ["That item is not on the shelf."];
// laad de pagina-opmaak
include "includes/header.php";
?>
            <?php if (!$product): ?>
                <!-- bericht voor een onbekend product -->
                <h2>Product niet gevonden</h2>
                <p>Dit product bestaat niet (meer).</p>
                <p><a class="pixel-link" href="index.php#producten">terug naar de plushies</a></p>
            <?php else: ?>
                <!-- naam en prijs van het product -->
                <h2 id="product"><img src="assets/images/deltarune/spr_sparestar_0.png" alt=""> <?php echo htmlspecialchars($product["naam"], ENT_QUOTES, "UTF-8"); ?> plush</h2>
                <div class="detail-product">
                    <h3><?php echo htmlspecialchars($product["naam"], ENT_QUOTES, "UTF-8"); ?></h3>
                    <?php if (count($productImages) > 1): ?>
                        <!-- fotoknoppen voor de productgalerij -->
                        <div class="product-gallery" role="group" aria-label="Fotogalerij">
                            <div class="gallery-thumbnails" aria-label="Kies een productfoto">
                                <?php foreach ($productImages as $index => $image): ?>
                                    <button
                                        class="gallery-thumb"
                                        type="button"
                                        data-gallery-thumb
                                        data-image-alt="<?php echo htmlspecialchars($product["naam"], ENT_QUOTES, "UTF-8"); ?> plush, foto <?php echo $index + 1; ?>"
                                        aria-label="Toon foto <?php echo $index + 1; ?>"
                                        aria-pressed="<?php echo $index === 0 ? "true" : "false"; ?>"
                                    >
                                        <img
                                            src="<?php echo htmlspecialchars($image, ENT_QUOTES, "UTF-8"); ?>"
                                            alt=""
                                        >
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <p class="prijs">&euro; <?php echo number_format((float) $product["prijs"], 2, ",", "."); ?></p>
                    <p><?php echo nl2br(htmlspecialchars($product["omschrijving"], ENT_QUOTES, "UTF-8")); ?></p>
                    <!-- acties onder de productinformatie -->
                    <ul class="game-menu detail-actions" data-game-menu>
                        <li><a class="buy-link selected" href="bestellen.php?id=<?php echo (int) $product["id"]; ?>">buy</a></li>
                        <li><a href="index.php?screen=buy" data-game-back>back to the shelf</a></li>
                    </ul>
                </div>
            <?php endif; ?>
<?php include "includes/footer.php"; ?>
