-- 008: pre-launch security fixes. Run once in phpMyAdmin after 007.
-- Remembers which network each account was created from, to limit mass sign-ups.
ALTER TABLE users ADD COLUMN registered_ip VARCHAR(45) NULL AFTER profession;
ALTER TABLE users ADD KEY idx_users_registered_ip (registered_ip, created_at);
