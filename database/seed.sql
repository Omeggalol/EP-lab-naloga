START TRANSACTION;

INSERT INTO postal_codes (code, city) VALUES
    ('1000', 'Ljubljana'),
    ('2000', 'Maribor'),
    ('3000', 'Celje'),
    ('4000', 'Kranj'),
    ('6000', 'Koper');

INSERT INTO coffees (slug, name, description, origin, roast, weight_grams, price_eur) VALUES
    ('brazilija-santos-250', 'Brazilija Santos', 'Kava s čokoladnimi notami.', 'Brazilija', 'srednje', 250, 9.90),
    ('kolumbija-huila-250', 'Kolumbija Huila', 'Kava z notami karamele in pomaranče.', 'Kolumbija', 'srednje', 250, 11.50),
    ('etiopija-sidamo-250', 'Etiopija Sidamo', 'Kava s cvetličnimi in sadnimi notami.', 'Etiopija', 'svetlo', 250, 12.90),
    ('gvatemala-antigua-500', 'Gvatemala Antigua', 'Kava s polnim okusom in notami kakava.', 'Gvatemala', 'temno', 500, 19.90);

COMMIT;
