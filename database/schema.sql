CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL CHECK (CHAR_LENGTH(TRIM(password_hash)) > 0),
    first_name VARCHAR(80) NOT NULL,
    last_name VARCHAR(80) NOT NULL,
    role ENUM('customer', 'seller', 'admin') NOT NULL,
    active BOOLEAN NOT NULL DEFAULT TRUE CHECK (active IN (0, 1)),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Vsi administratorji dobijo isti ključ 1. UNIQUE dovoli več vrednosti NULL.
CREATE UNIQUE INDEX one_admin ON users ((CASE WHEN role = 'admin' THEN 1 ELSE NULL END));

CREATE TABLE postal_codes (
    code VARCHAR(10) PRIMARY KEY,
    city VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE customers (
    user_id BIGINT UNSIGNED PRIMARY KEY,
    street VARCHAR(180) NOT NULL,
    house_number VARCHAR(20) NOT NULL,
    postal_code VARCHAR(10) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (postal_code) REFERENCES postal_codes (code)
) ENGINE=InnoDB;

CREATE TABLE certificates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    fingerprint_sha256 BINARY(32) NOT NULL UNIQUE,
    revoked_at DATETIME NULL,
    FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB;

CREATE TABLE coffees (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(120) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    origin VARCHAR(100) NOT NULL,
    roast VARCHAR(60) NOT NULL,
    weight_grams SMALLINT UNSIGNED NOT NULL CHECK (weight_grams > 0),
    price_eur DECIMAL(10, 2) NOT NULL CHECK (price_eur >= 0),
    active BOOLEAN NOT NULL DEFAULT TRUE CHECK (active IN (0, 1))
) ENGINE=InnoDB;

CREATE TABLE images (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    coffee_id BIGINT UNSIGNED NOT NULL,
    path VARCHAR(255) NOT NULL,
    alt_text VARCHAR(160) NOT NULL,
    position SMALLINT UNSIGNED NOT NULL,
    UNIQUE (coffee_id, position),
    FOREIGN KEY (coffee_id) REFERENCES coffees (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ratings (
    customer_id BIGINT UNSIGNED NOT NULL,
    coffee_id BIGINT UNSIGNED NOT NULL,
    score TINYINT UNSIGNED NOT NULL CHECK (score BETWEEN 1 AND 5),
    PRIMARY KEY (customer_id, coffee_id),
    FOREIGN KEY (customer_id) REFERENCES customers (user_id) ON DELETE CASCADE,
    FOREIGN KEY (coffee_id) REFERENCES coffees (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_items (
    customer_id BIGINT UNSIGNED NOT NULL,
    coffee_id BIGINT UNSIGNED NOT NULL,
    quantity SMALLINT UNSIGNED NOT NULL CHECK (quantity > 0),
    PRIMARY KEY (customer_id, coffee_id),
    FOREIGN KEY (customer_id) REFERENCES customers (user_id) ON DELETE CASCADE,
    FOREIGN KEY (coffee_id) REFERENCES coffees (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Naslov, ime kave in cena ostanejo takšni, kot so bili ob oddaji naročila.
CREATE TABLE orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id BIGINT UNSIGNED NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled', 'reversed') NOT NULL DEFAULT 'pending',
    delivery_name VARCHAR(161) NOT NULL,
    delivery_street VARCHAR(180) NOT NULL,
    delivery_house_number VARCHAR(20) NOT NULL,
    delivery_postal_code VARCHAR(10) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers (user_id),
    CONSTRAINT fk_orders_postal_codes FOREIGN KEY (delivery_postal_code) REFERENCES postal_codes (code)
) ENGINE=InnoDB;

CREATE TABLE order_items (
    order_id BIGINT UNSIGNED NOT NULL,
    coffee_id BIGINT UNSIGNED NOT NULL,
    coffee_name VARCHAR(120) NOT NULL,
    unit_price_eur DECIMAL(10, 2) NOT NULL CHECK (unit_price_eur >= 0),
    quantity SMALLINT UNSIGNED NOT NULL CHECK (quantity > 0),
    PRIMARY KEY (order_id, coffee_id),
    FOREIGN KEY (order_id) REFERENCES orders (id),
    FOREIGN KEY (coffee_id) REFERENCES coffees (id)
) ENGINE=InnoDB;
