    <fieldset>
        <legend>Geslo za prijavo</legend>
        <label>Geslo (vsaj 8 znakov)
            <input type="password" name="password" autocomplete="new-password" minlength="8" required>
            <small><?= escape($errors['password'] ?? '') ?></small>
        </label>
        <label>Ponovi geslo
            <input type="password" name="password_confirmation" autocomplete="new-password" required>
            <small><?= escape($errors['password_confirmation'] ?? '') ?></small>
        </label>
    </fieldset>
