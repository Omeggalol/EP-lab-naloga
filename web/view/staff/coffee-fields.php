<fieldset>
    <legend>Podatki za katalog</legend>
    <label class="wide">Ime kave
        <input name="name" maxlength="120" value="<?= escape($values['name'] ?? '') ?>" required>
        <small><?= escape($errors['name'] ?? '') ?></small>
    </label>
    <label>Poreklo
        <input name="origin" maxlength="100" value="<?= escape($values['origin'] ?? '') ?>" required>
        <small><?= escape($errors['origin'] ?? '') ?></small>
    </label>
    <label>Praženje
        <select name="roast" required>
            <option value="">Izberi praženje</option>
            <?php foreach (CoffeeDB::ROASTS as $key => $label): ?>
                <option value="<?= $key ?>" <?= ($values['roast'] ?? '') === $key ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
        <small><?= escape($errors['roast'] ?? '') ?></small>
    </label>
    <label>Teža (g)
        <input name="weight_grams" type="number" min="1" max="65535" value="<?= escape($values['weight_grams'] ?? '') ?>" required>
        <small><?= escape($errors['weight_grams'] ?? '') ?></small>
    </label>
    <label>Cena (€)
        <input name="price_eur" inputmode="decimal" placeholder="9,90" value="<?= escape($values['price_eur'] ?? '') ?>" required>
        <small><?= escape($errors['price_eur'] ?? '') ?></small>
    </label>
    <label class="wide">Opis
        <textarea name="description" rows="4" maxlength="4000" required><?= escape($values['description'] ?? '') ?></textarea>
        <small><?= escape($errors['description'] ?? '') ?></small>
    </label>
</fieldset>
<fieldset class="coffee-images">
    <legend>Slike kave</legend>
    <?php foreach ($images as $image): ?>
        <div class="wide coffee-image">
            <?php if (photo($image['path'])): ?>
                <img src="<?= escape(BASE_URL . $image['path']) ?>" alt="<?= escape($image['alt_text']) ?>">
            <?php endif; ?>
            <label>Zamenjaj sliko <?= (int) $image['position'] ?>
                <input type="file" name="replace[<?= (int) $image['id'] ?>]" accept="image/jpeg,image/png,image/webp">
            </label>
        </div>
    <?php endforeach; ?>
    <label class="wide">Dodaj slike
        <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp">
        <small><?= escape($errors['images'] ?? '') ?></small>
    </label>
    <p class="wide">Izbereš lahko več slik JPG, PNG ali WebP do 2 MB na sliko. Prva slika se prikaže v katalogu.</p>
    <?php if ($errors): ?>
        <p class="wide">Če si izbral slike, jih pred shranjevanjem izberi znova.</p>
    <?php endif; ?>
</fieldset>
