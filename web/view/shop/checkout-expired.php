<?php
if (!defined('CART_URL') || !isset($customer)) {
    http_response_code(404);
    exit;
}

$title = 'Predračun ni več veljaven';
$back = BASE_URL;
require __DIR__ . '/header.php';
?>
<section class="checkout">
    <h1>Predračun ni več veljaven</h1>
    <p class="notice invalid" role="alert">Preveri vsebino košarice in znova odpri predračun.</p>
    <a href="<?= escape(CART_URL) ?>">Nazaj v košarico</a>
</section>
<?php require __DIR__ . '/footer.php'; ?>
