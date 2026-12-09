-- ------------------------------------------------------------
-- lesson-04-admins.sql: adds the admins table for Lesson 4.
--
-- Import it ONCE in phpMyAdmin: http://localhost/phpmyadmin
--   -> click "shoe_store" on the left -> "Import" tab
--   -> choose this file -> "Import" (or "Go")
-- It does not touch your products, and it's safe to run again.
-- ------------------------------------------------------------

USE shoe_store;

CREATE TABLE IF NOT EXISTS admins (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(50)  NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,              -- from password_hash(), never the real password
    failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,    -- wrong passwords in a row
    locked_until    DATETIME     NULL,                  -- set after too many wrong passwords
    last_login_at   DATETIME     NULL,
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);
