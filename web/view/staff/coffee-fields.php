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
            <div class="coffee-preview">
                <?php if (photo($image['path'])): ?>
                    <img src="<?= escape(BASE_URL . $image['path']) ?>" alt="<?= escape($image['alt_text']) ?>">
                <?php else: ?>
                    Ni slike
                <?php endif; ?>
            </div>
            <label>Zamenjaj sliko <?= (int) $image['position'] ?>
                <input type="file" name="replace[<?= (int) $image['id'] ?>]" accept="image/jpeg,image/png,image/webp">
            </label>
            <span class="removal-status" hidden>Slika bo izbrisana ob shranjevanju.</span>
            <input type="hidden" name="remove_images[]" value="<?= (int) $image['id'] ?>" disabled>
            <button type="button" class="coffee-image-remove">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/>
                </svg>
                <span>Izbriši sliko</span>
            </button>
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
<?php if ($images): ?>
    <script defer src="<?= escape(BASE_URL) ?>assets/js/coffee-images.js"></script>
<?php endif; ?>
