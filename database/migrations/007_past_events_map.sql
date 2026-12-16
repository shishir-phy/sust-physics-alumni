-- 007: past-event write-ups and photo galleries, and a "show me on the member map" choice.
-- Run once in phpMyAdmin (SQL tab) on a database that already has migrations 001-006.

ALTER TABLE events ADD COLUMN recap MEDIUMTEXT NULL AFTER description;

CREATE TABLE IF NOT EXISTS event_photos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id    INT UNSIGNED NOT NULL,
    path        VARCHAR(255) NOT NULL,
    caption     VARCHAR(200) NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL,
    KEY idx_event_photos (event_id, sort_order),
    CONSTRAINT fk_event_photos_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE users ADD COLUMN show_on_map TINYINT(1) NOT NULL DEFAULT 1 AFTER show_email;
