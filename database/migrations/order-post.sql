-- MySQL 8. Med selitvijo ustavi oddajanje naročil in urejanje šifranta.
-- Ob neskladju ne odstrani izvirnega kraja.
SET @migration = IF(EXISTS (
    SELECT 1 FROM orders o
    LEFT JOIN postal_codes p ON p.code = o.delivery_postal_code
    WHERE p.code IS NULL OR BINARY p.city <> BINARY o.delivery_city
), 'SELECT "STOP: kraj dostave se ne ujema s sifrantom" AS napaka',
   'ALTER TABLE orders
        ADD CONSTRAINT fk_orders_postal_codes FOREIGN KEY (delivery_postal_code)
            REFERENCES postal_codes (code),
        DROP COLUMN delivery_city');
PREPARE migrate FROM @migration;
EXECUTE migrate;
DEALLOCATE PREPARE migrate;
