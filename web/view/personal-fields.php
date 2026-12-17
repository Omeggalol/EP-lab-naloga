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
