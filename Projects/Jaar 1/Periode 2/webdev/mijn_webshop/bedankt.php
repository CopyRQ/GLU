<?php
// laad de databaseverbinding
include "includes/db.php";

// controleer of het formulier is verstuurd
$bestellingOntvangen = $_SERVER["REQUEST_METHOD"] === "POST";
$voornaam = $bestellingOntvangen && isset($_POST["voornaam"])
    ? trim((string) $_POST["voornaam"])
    : "";
$achternaam = $bestellingOntvangen && isset($_POST["achternaam"])
    ? trim((string) $_POST["achternaam"])
    : "";
$email = $bestellingOntvangen && isset($_POST["email"])
    ? trim((string) $_POST["email"])
    : "";
$aantal = $bestellingOntvangen && isset($_POST["aantal"])
    ? filter_var($_POST["aantal"], FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]])
    : false;
$productId = $bestellingOntvangen && isset($_POST["product_id"])
    ? filter_var($_POST["product_id"], FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]])
    : false;

$product = false;
// zoek het product uit het verstuurde formulier
if ($bestellingOntvangen && $productId !== false) {
    $statement = $pdo->prepare(
        "SELECT id, naam, prijs, afbeelding FROM producten WHERE id = :id"
    );
    $statement->execute(["id" => $productId]);
    $product = $statement->fetch();
}

// controleer alle verplichte formulierwaarden
$formulierGeldig = $bestellingOntvangen
    && $voornaam !== ""
    && strlen($voornaam) <= 100
    && $achternaam !== ""
    && strlen($achternaam) <= 100
    && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
    && $aantal !== false
    && $product !== false;

if ($formulierGeldig) {
    // sla de bestelling op
    $statement = $pdo->prepare(
        "INSERT INTO bestellingen
            (product_id, product_naam, prijs_per_stuk, voornaam, achternaam, email, aantal)
         VALUES
            (:product_id, :product_naam, :prijs_per_stuk, :voornaam, :achternaam, :email, :aantal)"
    );
    $statement->execute([
        "product_id" => $product["id"],
        "product_naam" => $product["naam"],
        "prijs_per_stuk" => $product["prijs"],
        "voornaam" => $voornaam,
        "achternaam" => $achternaam,
        "email" => $email,
        "aantal" => $aantal,
    ]);
}

$previewProduct = $product;
$largePreview = (bool) $product;
// kies het bevestigingsbericht
$dialogueLines = $formulierGeldig
    ? ["Your order is safe with me.", "A good find, a good choice."]
    : ["Something about that order needs another look."];

include "includes/header.php";
?>
            <?php if (!$bestellingOntvangen): ?>
                <!-- nog geen bestelling verstuurd -->
                <section class="game-message">
                    <h2>Bestelling niet verstuurd</h2>
                    <p>Gebruik het bestelformulier om een bestelling te plaatsen.</p>
                    <p><a class="pixel-link" href="index.php?screen=buy" data-game-back>terug naar de winkel</a></p>
                </section>
            <?php elseif (!$formulierGeldig): ?>
                <!-- ongeldige of onvolledige bestelling -->
                <section class="game-message" role="alert">
                    <h2>Bestelling niet verwerkt</h2>
                    <p>Controleer het formulier en probeer het opnieuw.</p>
                    <?php if ($product): ?>
                        <p><a class="pixel-link" href="bestellen.php?id=<?php echo (int) $product["id"]; ?>" data-game-back>terug naar bestellen</a></p>
                    <?php else: ?>
                        <p><a class="pixel-link" href="index.php?screen=buy" data-game-back>terug naar de winkel</a></p>
                    <?php endif; ?>
                </section>
            <?php else: ?>
                <!-- bevestiging na een geldige bestelling -->
                <section class="game-message">
                    <h2>Bedankt!</h2>
                    <p>
                        Bedankt, <?php echo htmlspecialchars($voornaam . " " . $achternaam, ENT_QUOTES, "UTF-8"); ?>!
                        Je hebt <?php echo (int) $aantal; ?>x
                        <?php echo htmlspecialchars($product["naam"], ENT_QUOTES, "UTF-8"); ?> besteld.
                    </p>
                    <p><a class="pixel-link" href="index.php?screen=buy" data-game-back>terug naar de winkel</a></p>
                </section>
            <?php endif; ?>
<?php include "includes/footer.php"; ?>
