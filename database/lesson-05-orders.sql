-- ------------------------------------------------------------
-- lesson-05-orders.sql: adds the orders tables for Lesson 5.
--
-- Import it ONCE in phpMyAdmin: http://localhost/phpmyadmin
--   -> click "shoe_store" on the left -> "Import" tab
--   -> choose this file -> "Import" (or "Go")
-- It only ADDS tables. Your shoes and admin account are not touched,
-- and it's safe to run again.
-- ------------------------------------------------------------

USE shoe_store;

-- One row per order: who bought, where it goes, how they pay, the totals.
CREATE TABLE IF NOT EXISTS orders (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference      CHAR(9)       NOT NULL UNIQUE,          -- e.g. SS-7KQ4MZ, what the customer sees
    customer_name  VARCHAR(100)  NOT NULL,
    email          VARCHAR(150)  NOT NULL,
    phone          VARCHAR(20)   NOT NULL,
    address        VARCHAR(255)  NOT NULL,
    city           VARCHAR(80)   NOT NULL,
    state          VARCHAR(40)   NOT NULL,
    notes          VARCHAR(500)  NULL,                     -- delivery notes from the customer
    payment_method ENUM('bank_transfer', 'pay_on_delivery') NOT NULL,
    subtotal       INT UNSIGNED  NOT NULL,                 -- shoes only, in Naira
    delivery_fee   INT UNSIGNED  NOT NULL,
    total          INT UNSIGNED  NOT NULL,                 -- subtotal + delivery_fee
    status         ENUM('pending', 'paid', 'shipped', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- One row per shoe in an order. Name, size and price are COPIED here
-- (a snapshot), so old orders stay correct even if you later edit or
-- delete the product.
CREATE TABLE IF NOT EXISTS order_items (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id      INT UNSIGNED  NOT NULL,
    product_id    INT UNSIGNED  NULL,                      -- becomes NULL if the product is deleted later
    product_name  VARCHAR(150)  NOT NULL,
    size          DECIMAL(3,1)  NOT NULL,
    unit_price    INT UNSIGNED  NOT NULL,
    quantity      INT UNSIGNED  NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);
