-- Migration 003: event banner slideshow, member / non-member / adult guest / child guest fees.
-- Run once in phpMyAdmin (SQL tab) after 002_membership.sql. Fresh installs don't need it.

-- Banner slideshow: several images per event, each with its own visible area.
CREATE TABLE IF NOT EXISTS event_images (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id    INT UNSIGNED NOT NULL,
    path        VARCHAR(255) NOT NULL,
    focus_x     DECIMAL(5,2) NOT NULL DEFAULT 50,     -- visible area: horizontal position, 0-100 %
    focus_y     DECIMAL(5,2) NOT NULL DEFAULT 50,     -- vertical position, 0-100 %
    zoom        DECIMAL(4,2) NOT NULL DEFAULT 1,      -- 1 = fill the banner, up to 3
    sort_order  INT NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL,
    KEY idx_event_images (event_id, sort_order),
    CONSTRAINT fk_event_images_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO event_images (event_id, path, sort_order, created_at)
    SELECT id, cover_image, 0, NOW() FROM events WHERE cover_image IS NOT NULL;
ALTER TABLE events DROP COLUMN cover_image;

-- Fees per event.
ALTER TABLE events CHANGE fee member_fee DECIMAL(10,2) NOT NULL DEFAULT 0;
ALTER TABLE events ADD COLUMN nonmember_fee DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER member_fee;
ALTER TABLE events CHANGE guest_fee adult_guest_fee DECIMAL(10,2) NOT NULL DEFAULT 0;
ALTER TABLE events ADD COLUMN child_guest_fee DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER adult_guest_fee;
ALTER TABLE events ADD COLUMN open_to_nonmembers TINYINT(1) NOT NULL DEFAULT 0 AFTER members_only;
UPDATE events SET open_to_nonmembers = 1 - members_only;
ALTER TABLE events DROP COLUMN members_only;

-- Registrations: who registered (member or non-member) and accompanying adults / children.
ALTER TABLE event_registrations ADD COLUMN attendee_type ENUM('member','nonmember') NOT NULL DEFAULT 'member' AFTER user_id;
ALTER TABLE event_registrations CHANGE guests adult_guests TINYINT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE event_registrations ADD COLUMN child_guests TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER adult_guests;
