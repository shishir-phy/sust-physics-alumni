-- Migration 006: colour themes and homepage photos.
-- Run once in phpMyAdmin (SQL tab) after 005. Fresh installs don't need it.

INSERT IGNORE INTO settings (`key`, `value`) VALUES ('theme', 'green');

-- Homepage slideshow photos. While this table is empty the site shows the built-in photos
-- in public/assets/img/home/; opening Admin -> Homepage photos copies them here so they can be edited.
CREATE TABLE IF NOT EXISTS home_slides (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    path        VARCHAR(255) NOT NULL COMMENT 'relative to public/uploads',
    caption     VARCHAR(200) NULL,
    focus_x     DECIMAL(5,2) NOT NULL DEFAULT 50.00,
    focus_y     DECIMAL(5,2) NOT NULL DEFAULT 50.00,
    sort_order  SMALLINT NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL,
    KEY idx_home_slides_sort (sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
