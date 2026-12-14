<?php
if (!defined('REGISTER_URL')) {
    http_response_code(404);
    exit;
}

$title = 'Registracija je uspela';
$back = BASE_URL;
require __DIR__ . '/header.php';
?>
<section class="account">
    <h1>Registracija je uspela</h1>
    <p class="notice valid" role="status">Tvoj račun je ustvarjen.</p>
    <a href="<?= escape(LOGIN_URL) ?>">Prijavi se</a>
</section>
<?php require __DIR__ . '/footer.php'; ?>
