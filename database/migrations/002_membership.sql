-- Migration 002: membership subscriptions and simplified roles.
-- Run once on a database created from the step-1 schema (phpMyAdmin > SQL tab, or Import).
-- Fresh installs don't need this: database/schema.sql already includes it.

-- Roles: 'executive' is replaced by EC membership (linked from the committee page).
UPDATE users SET role = 'member' WHERE role = 'executive';
ALTER TABLE users MODIFY role ENUM('member','admin') NOT NULL DEFAULT 'member';

-- Subscriptions: none (guest), general (paid per calendar year), life.
ALTER TABLE users MODIFY membership_type ENUM('none','general','life') NOT NULL DEFAULT 'none';
UPDATE users SET membership_type = 'none' WHERE membership_type = 'general' AND membership_expires IS NULL;
ALTER TABLE users CHANGE membership_expires membership_paid_until DATE NULL COMMENT '31 Dec of the last paid year (General only)';
ALTER TABLE users ADD COLUMN membership_since DATE NULL AFTER membership_paid_until;
ALTER TABLE users ADD KEY idx_users_membership (membership_type, membership_paid_until);

-- Payments: no registration fee any more; annual fees can cover several years.
ALTER TABLE payments MODIFY purpose ENUM('annual_fee','life_membership','event','donation','other') NOT NULL;
ALTER TABLE payments ADD COLUMN years TINYINT UNSIGNED NULL AFTER reference_id;
ALTER TABLE payments ADD COLUMN covers_from SMALLINT UNSIGNED NULL AFTER years;
ALTER TABLE payments ADD COLUMN covers_to SMALLINT UNSIGNED NULL AFTER covers_from;

DELETE FROM settings WHERE `key` = 'registration_fee';
INSERT INTO settings (`key`, `value`) VALUES ('annual_fee', '1000'), ('life_membership_fee', '10000')
    ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT IGNORE INTO settings (`key`, `value`) VALUES
    ('grace_until', '01-31'),        -- General members keep access until this day (MM-DD) after their year ends
    ('next_year_from', '11-01');     -- annual payments made on/after this day (MM-DD) start with next year
