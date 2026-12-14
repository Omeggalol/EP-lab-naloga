<?php
if (!defined('BASE_URL')) {
    http_response_code(404);
    exit;
}
?>
<fieldset>
    <legend>Osebni podatki</legend>
    <label>Ime
        <input type="text" name="first_name" autocomplete="given-name" maxlength="80"
               value="<?= escape($values['first_name'] ?? '') ?>" required>
        <small><?= escape($errors['first_name'] ?? '') ?></small>
    </label>
    <label>Priimek
        <input type="text" name="last_name" autocomplete="family-name" maxlength="80"
               value="<?= escape($values['last_name'] ?? '') ?>" required>
        <small><?= escape($errors['last_name'] ?? '') ?></small>
    </label>
    <label class="wide">E-poštni naslov
        <input type="email" name="email" autocomplete="email" maxlength="254"
               value="<?= escape($values['email'] ?? '') ?>" required>
        <small><?= escape($errors['email'] ?? '') ?></small>
    </label>
</fieldset>

<fieldset>
    <legend>Naslov</legend>
    <label>Ulica
        <input type="text" name="street" autocomplete="address-line1" maxlength="180"
               value="<?= escape($values['street'] ?? '') ?>" required>
        <small><?= escape($errors['street'] ?? '') ?></small>
    </label>
    <label>Hišna številka
        <input type="text" name="house_number" maxlength="20"
               value="<?= escape($values['house_number'] ?? '') ?>" required>
        <small><?= escape($errors['house_number'] ?? '') ?></small>
    </label>
    <label class="wide">Poštna številka in kraj
        <select name="postal_code" autocomplete="postal-code" required>
            <option value="">Izberi pošto</option>
            <?php foreach ($postalCodes as $post): ?>
                <option value="<?= escape($post['code']) ?>"
                        <?= ($values['postal_code'] ?? '') === $post['code'] ? 'selected' : '' ?>>
                    <?= escape($post['code']) ?> <?= escape($post['city']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <small><?= escape($errors['postal_code'] ?? '') ?></small>
    </label>
</fieldset>
