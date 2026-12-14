START TRANSACTION;

INSERT INTO postal_codes (code, city) VALUES
    ('1000', 'Ljubljana'),
    ('2000', 'Maribor'),
    ('3000', 'Celje'),
    ('4000', 'Kranj'),
    ('6000', 'Koper')
ON DUPLICATE KEY UPDATE city = postal_codes.city;

-- Imena in mase s https://www.mocafino.si/kava-v-zrnu/
-- Opisi, poreklo, praženje in cene so izmišljeni za vajo.
-- Ob ponovnem uvozu ohranimo že urejene izdelke.
INSERT INTO coffees (slug, name, description, origin, roast, weight_grams, price_eur) VALUES
    -- https://www.mocafino.si/illy-classico-espresso-zrna-250-g/
    ('illy-classico-espresso-250', 'illy Classico Espresso', 'Nežen espresso z aromo karamele in pomarančnega cveta.', 'Brazilija', 'srednje', 250, 9.90),
    -- https://www.mocafino.si/kava-v-zrnju-lavazza-qualita-oro-1kg/
    ('lavazza-qualita-oro-1000', 'Lavazza Qualità Oro', 'Sladke note medu in zrele hruške z rahlo sadno kislino.', 'Kolumbija', 'srednje', 1000, 29.90),
    -- https://www.mocafino.si/bazzara-dolcevivace-zrnkova-kava-1kg/
    ('bazzara-dolcevivace-1000', 'Bazzara Dolčevivace', 'Mlečna čokolada in praženi mandlji v kremastem požirku.', 'Brazilija', 'srednje', 1000, 32.50),
    -- https://www.mocafino.si/bazzara-piacerepuro-zrnkova-kava-1kg/
    ('bazzara-piacerepuro-1000', 'Bazzara Piacerepuro', 'Cvetlična aroma z nežno noto bele breskve.', 'Etiopija', 'svetlo', 1000, 36.90),
    -- https://www.mocafino.si/hausbrandt-vending-premium-kavna-zrna-1kg/
    ('hausbrandt-vending-premium-1000', 'Hausbrandt Vending Premium', 'Poln okus kakava z rahlim pridihom začimb.', 'Indija', 'temno', 1000, 21.90),
    -- https://www.mocafino.si/kava-v-zrnju-caffe-borbone-miscela-blu-espresso-classico-1-kg/
    ('caffe-borbone-miscela-blu-espresso-classico-1000', 'Caffè Borbone Miscela Blu Espresso Classico', 'Gosta krema in dolg zaključek s priokusom lešnika.', 'Brazilija', 'temno', 1000, 23.50),
    -- https://www.mocafino.si/kava-v-zrnju-l-or-crema-absolu-classique-1kg/
    ('l-or-crema-absolu-classique-1000', 'L''OR Crema Absolu Classique', 'Zaokrožena kava z nežno aromo maslenih piškotov.', 'Honduras', 'srednje', 1000, 26.90),
    -- https://www.mocafino.si/kava-v-zrnju-l-or-espresso-brasil-500g/
    ('l-or-espresso-brasil-500', 'L''OR Espresso Brasil', 'Mehka tekstura z notami rjavega sladkorja in oreščkov.', 'Brazilija', 'srednje', 500, 14.50),
    -- https://www.mocafino.si/kava-v-zrnju-l-or-espresso-columbia-500g/
    ('l-or-espresso-columbia-500', 'L''OR Espresso Columbia', 'Živahna sadna kislina spominja na rdeči ribez.', 'Kolumbija', 'svetlo', 500, 15.90),
    -- https://www.mocafino.si/kava-v-zrnu-l-or-capri-450-g/
    ('l-or-capri-450', 'L''OR Capri', 'Lahkotna kava s svežino limonine lupinice.', 'Kostarika', 'svetlo', 450, 13.40),
    -- https://www.mocafino.si/kava-v-zrnju-l-or-espresso-forza-1-kg/
    ('l-or-espresso-forza-1000', 'L''OR Espresso Forza', 'Izrazit espresso z grenkobo temne čokolade.', 'Vietnam', 'temno', 1000, 27.90),
    -- https://www.mocafino.si/kavna-zrna-l-or-espresso-fortissimo-500g/
    ('l-or-espresso-fortissimo-500', 'L''OR Espresso Fortissimo', 'Močno pražena zrna z aromo opečenca in kakava.', 'Indija', 'temno', 500, 15.50),
    -- https://www.mocafino.si/kavna-zrna-l-or-espresso-onyx-500-g/
    ('l-or-espresso-onyx-500', 'L''OR Espresso Onyx', 'Globok okus z zemeljskimi toni in sledjo dima.', 'Indonezija', 'temno', 500, 16.90),
    -- https://www.mocafino.si/l-or-scandinavia-kavna-zrna-450-g/
    ('l-or-scandinavia-450', 'L''OR Scandinavia', 'Svež profil z notami brusnic in zelenega jabolka.', 'Kenija', 'svetlo', 450, 14.90),
    -- https://www.mocafino.si/kava-v-zrnju-lavazza-espresso-barista-gran-crema-1kg/
    ('lavazza-espresso-barista-gran-crema-1000', 'Lavazza Espresso Barista Gran Crema', 'Kremasta mešanica za kapučino z okusom karamele.', 'Brazilija', 'srednje', 1000, 25.90),
    -- https://www.mocafino.si/kavna-zrna-lavazza-expert-gusto-forte-1-kg/
    ('lavazza-expert-gusto-forte-1000', 'Lavazza Expert Gusto Forte', 'Krepka kava z nizko kislino in noto praženega žita.', 'Vietnam', 'temno', 1000, 18.90),
    -- https://www.mocafino.si/kavna-zrna-lavazza-gusto-pieno-1kg/
    ('lavazza-gusto-pieno-1000', 'Lavazza Gusto Pieno', 'Bogato telo z okusom orehov in kakavovih zrn.', 'Indija', 'temno', 1000, 20.50),
    -- https://www.mocafino.si/lavazza-espresso-barista-intenso-1-kg/
    ('lavazza-espresso-barista-intenso-1000', 'Lavazza Espresso Barista Intenso', 'Intenziven okus s pridihom muškatnega oreščka.', 'Uganda', 'temno', 1000, 26.40),
    -- https://www.mocafino.si/lavazza-espresso-barista-perfetto-kava-v-zrnju-1kg/
    ('lavazza-espresso-barista-perfetto-1000', 'Lavazza Espresso Barista Perfetto', 'Uravnotežen espresso z nežno sladkobo suhih fig.', 'Peru', 'srednje', 1000, 28.50),
    -- https://www.mocafino.si/lavazza-super-crema-kava-v-zrnju-1-kg/
    ('lavazza-super-crema-1000', 'Lavazza Super Crema', 'Žametna krema z aromo vanilje in praženih lešnikov.', 'Brazilija', 'srednje', 1000, 29.50),
    -- https://www.mocafino.si/lavazza-top-class-kava-v-zrnju-1-kg/
    ('lavazza-top-class-1000', 'Lavazza Top Class', 'Kakav in cimet dopolni blag priokus suhe slive.', 'Gvatemala', 'srednje', 1000, 31.90),
    -- https://www.mocafino.si/kava-v-zrnju-lollo-caffe-gran-cuvee-1kg/
    ('lollo-caffe-gran-cuvee-1000', 'Lollo Caffè Gran Cuvée', 'Gladek espresso z notami marcipana in medu.', 'Honduras', 'srednje', 1000, 24.90),
    -- https://www.mocafino.si/kava-v-zrnju-lollo-caffe-nero-1kg/
    ('lollo-caffe-nero-1000', 'Lollo Caffè Nero', 'Kratka in močna skodelica s pridihom melase.', 'Vietnam', 'temno', 1000, 19.90),
    -- https://www.mocafino.si/lollo-caffe-oro-kavna-zrna-1kg/
    ('lollo-caffe-oro-1000', 'Lollo Caffè Oro', 'Sladek vonj po mandljih z mehkim sadnim zaključkom.', 'Kolumbija', 'srednje', 1000, 26.50),
    -- https://www.mocafino.si/kavna-zrna-julius-meinl-cafe-crema-intenso-1kg/
    ('julius-meinl-cafe-crema-intenso-1000', 'Julius Meinl Café Crema Intenso', 'Izrazito pražena kava za daljši napitek z mlekom.', 'Indonezija', 'temno', 1000, 27.50),
    -- https://www.mocafino.si/kavna-zrna-julius-meinl-premium-collection-espresso-1kg/
    ('julius-meinl-premium-collection-espresso-1000', 'Julius Meinl Premium Collection Espresso', 'Svilnata tekstura z aromo breskve in kakava.', 'Gvatemala', 'srednje', 1000, 34.90),
    -- https://www.mocafino.si/trung-nguyen-espresso-innovator-kavna-zrna-500-g/
    ('trung-nguyen-espresso-innovator-500', 'Trung Nguyen Espresso Innovator', 'Močan začetek z notami pečenih kostanjev.', 'Vietnam', 'temno', 500, 15.40),
    -- https://www.mocafino.si/trung-nguyen-espresso-specialist-kavna-zrna-500-g/
    ('trung-nguyen-espresso-specialist-500', 'Trung Nguyen Espresso Specialist', 'Sladkoba karamele se prepleta z okusom kakava.', 'Vietnam', 'srednje', 500, 16.40),
    -- https://www.mocafino.si/trung-nguyen-legend-success-3-kavna-zrna-340-g/
    ('trung-nguyen-legend-success-3-340', 'Trung Nguyen Legend Success 3', 'Polna kava za pripravo z ledom in mlekom.', 'Vietnam', 'temno', 340, 12.90),
    -- https://www.mocafino.si/zicaff-crema-intazza-superiore-kavna-zrna-1-kg/
    ('zicaffe-crema-in-tazza-superiore-1000', 'Zicaffe Crema in Tazza Superiore', 'Puhasta krema z aromo mandljevega peciva.', 'Brazilija', 'srednje', 1000, 28.90)
ON DUPLICATE KEY UPDATE slug = coffees.slug;

COMMIT;
