-- Advisers: a standing list, separate from the executive committees (no term).
-- Advisers don't need to be alumni or have an account. Run once, after 010.

CREATE TABLE IF NOT EXISTS advisers (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL,                   -- optional link to an alumni account
    name        VARCHAR(150) NOT NULL,
    title       VARCHAR(190) NULL,                   -- e.g. Professor, Department of Physics, SUST
    photo       VARCHAR(255) NULL,
    email       VARCHAR(190) NULL,
    phone       VARCHAR(30)  NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL,
    updated_at  DATETIME NULL,
    KEY idx_advisers_order (sort_order),
    CONSTRAINT fk_adviser_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Anyone entered as an adviser inside a committee moves to the advisers list.
INSERT INTO advisers (user_id, name, title, photo, email, phone, sort_order, created_at)
SELECT m.user_id, m.name, NULL, m.photo, m.email, m.phone, m.sort_order, NOW()
FROM committee_members m
WHERE m.is_ec = 0 AND m.served_until IS NULL
  AND NOT EXISTS (SELECT 1 FROM advisers a WHERE a.name = m.name);
DELETE FROM committee_members WHERE is_ec = 0;
DELETE FROM committee_positions WHERE is_ec = 0;
