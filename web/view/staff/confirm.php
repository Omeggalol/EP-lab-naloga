<?php
$title = 'Potrdi prijavo';
require __DIR__ . '/../shop/header.php';
?>
<form class="account login" id="confirm-staff" action="<?= escape($action) ?>" method="post">
    <h1>Potrdi prijavo</h1>
    <p>V brskalniku izberi osebno potrdilo za svoj račun. Za izbiro imaš dve minuti.</p>
    <input type="hidden" name="csrf_token" value="<?= escape($token) ?>">
    <button type="submit">Nadaljuj s potrdilom</button>
    <p><a href="<?= escape(LOGIN_URL) ?>">Nazaj na prijavo</a></p>
</form>
<script>document.getElementById('confirm-staff').requestSubmit();</script>
<?php require __DIR__ . '/../shop/footer.php'; ?>
