-- "Keep me logged in": long-lived login tokens, one per device.
-- Only a SHA-256 hash of each token is stored. Safe to run more than once.

CREATE TABLE IF NOT EXISTS remember_tokens (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    selector       CHAR(24) NOT NULL,          -- public part of the cookie, used to find the row
    validator_hash CHAR(64) NOT NULL,          -- SHA-256 of the secret part
    prev_hash      CHAR(64) NULL,              -- previous secret, accepted briefly after it was replaced
    rotated_at     DATETIME NULL,
    user_agent     VARCHAR(255) NULL,
    created_at     DATETIME NOT NULL,
    last_used_at   DATETIME NULL,
    expires_at     DATETIME NOT NULL,
    UNIQUE KEY uq_remember_selector (selector),
    KEY idx_remember_user (user_id),
    KEY idx_remember_expires (expires_at),
    CONSTRAINT fk_remember_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
