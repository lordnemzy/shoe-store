-- ------------------------------------------------------------
-- schema.sql: creates the store's database and the products table,
-- then adds 4 starter shoes.
--
-- Run it ONCE in phpMyAdmin: http://localhost/phpmyadmin
--   -> "Import" tab -> choose this file -> "Import" (or "Go")
-- Running it again resets the products table to these 4 shoes.
-- ------------------------------------------------------------

CREATE DATABASE IF NOT EXISTS shoe_store
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE shoe_store;

DROP TABLE IF EXISTS products;

CREATE TABLE products (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,   -- unique number for each shoe, set automatically
    name        VARCHAR(150)  NOT NULL,                    -- e.g. "Air Jordan 1 Retro High"
    brand       VARCHAR(60)   NOT NULL,                    -- e.g. "Nike"
    size        DECIMAL(3,1)  NOT NULL,                    -- EU size, allows halves like 42.5
    `condition` ENUM('new', 'used-excellent', 'used-good') NOT NULL DEFAULT 'new',
    price       INT UNSIGNED  NOT NULL,                    -- in Naira, whole numbers
    stock       INT UNSIGNED  NOT NULL DEFAULT 1,          -- how many pairs you have
    image       VARCHAR(255)  NOT NULL DEFAULT 'assets/images/placeholder.svg',
    description TEXT          NULL,
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Lesson 4: store owners who can log in to /admin.
-- IF NOT EXISTS: re-running this file never deletes your admin account.
CREATE TABLE IF NOT EXISTS admins (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(50)  NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,              -- from password_hash(), never the real password
    failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,    -- wrong passwords in a row
    locked_until    DATETIME     NULL,                  -- set after too many wrong passwords
    last_login_at   DATETIME     NULL,
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO products (name, brand, size, `condition`, price, stock, description) VALUES
('Air Jordan 1 Retro High', 'Nike',        43, 'new',            185000, 1, 'Deadstock, original box and receipt.'),
('Yeezy Boost 350 V2',      'Adidas',      42, 'used-excellent', 140000, 1, 'Worn twice. No creases, clean soles.'),
('New Balance 550',         'New Balance', 44, 'new',             95000, 2, 'Brand new in box.'),
('Air Force 1 Low',         'Nike',        41, 'used-good',       55000, 1, 'Light wear, cleaned and ready to rock.');
