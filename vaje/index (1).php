<?php
session_start();

require_once 'Knjiga.php';
require_once 'BazaKnjig.php';

$url = filter_input(INPUT_SERVER, "PHP_SELF", FILTER_SANITIZE_SPECIAL_CHARS);
$method = filter_input(INPUT_SERVER, "REQUEST_METHOD", FILTER_SANITIZE_SPECIAL_CHARS);

if ($method == "POST") {
    $validationRules = [
        'do' => [
            'filter' => FILTER_VALIDATE_REGEXP,
            'options' => [
                // dopustne vrednosti spremenljivke do, popravi po potrebi
                "regexp" => "/^(add_into_cart|purge_cart|update_cart)$/"
            ]
        ],
        'id' => [
            'filter' => FILTER_VALIDATE_INT,
            'options' => ['min_range' => 0]
        ],
        'quantity' => [
            'filter' => FILTER_VALIDATE_INT,
            'options' => ['min_range' => 1]
        ]
    ];
    $post = filter_input_array(INPUT_POST, $validationRules);
    
    switch ($post["do"]) {
        case "add_into_cart":
            try {
                $knjiga = BazaKnjig::vrniKnjigo($post["id"]);

                if (isset($_SESSION["cart"][$knjiga->id])) {
                    $_SESSION["cart"][$knjiga->id]++;
                } else {
                    $_SESSION["cart"][$knjiga->id] = 1;
                }
            } catch (Exception $exc) {
                die($exc->getMessage());
            }
            break;
        case "purge_cart":
            unset($_SESSION["cart"]);
            break;
        
        // blok za posodabljanje
        case "update_cart":
            $id = $post["id"];
            $quantity = $post["quantity"];

            if (isset($_SESSION["cart"][$id])) {
                $_SESSION["cart"][$id] = $quantity;
            }

            break;
            
        default:
            // default naj bo prazen
            break;
    }
}

?><!DOCTYPE html>
<html>
    <head>
        <link rel="stylesheet" type="text/css" href="style.css">
        <meta charset="UTF-8" />
        <title>Knjigarna</title>
    </head>
    <body>
        <h1>Knjigarna</h1>

        <div id="main">
            <?php foreach (BazaKnjig::seznamVsehKnjig() as $knjiga): ?>
                <div class="book">
                    <form action="<?= $url ?>" method="post">
                        <input type="hidden" name="do" value="add_into_cart" />
                        <input type="hidden" name="id" value="<?= $knjiga->id ?>" />
                        <p><?= $knjiga->avtor ?>: <?= $knjiga->naslov ?></p>
                        <p><?= number_format($knjiga->cena, 2) ?> EUR<br/>
        <button type="submit">V košarico</button></p>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="cart">
            <h3>Košarica</h3>

            <?php
            $total = 0;

            if (isset($_SESSION["cart"])) {
                foreach ($_SESSION["cart"] as $id => $quantity) {
                    $knjiga = BazaKnjig::vrniKnjigo($id);
                    $total = $total + $knjiga->cena * $quantity;
                    ?>

                    <form action="<?= $url ?>" method="post">
                        <input type="hidden" name="do" value="update_cart" />
                        <input type="hidden" name="id" value="<?= $id ?>" />

                        <input type="number" name="quantity"
                               value="<?= $quantity ?>" min="1"
                               class="short_input" />

                        × <?= $knjiga->naslov ?>

                        <button type="submit">Posodobi</button>
                    </form>

                    <?php
                }
            } else {
                echo "Košara je prazna.";
            }
            ?>

            <p>Total: <strong><?= number_format($total, 2) ?> EUR</strong></p>

            <form action="<?= $url ?>" method="post">
                <input type="hidden" name="do" value="purge_cart" />
                <button type="submit">Izprazni košarico</button>
            </form>
        </div>
    </body>
</html>
