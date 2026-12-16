-- Executive committees as their own records (2-year terms such as 2026-27),
-- an editable list of posts, and service dates for mid-term changes.
-- Run once, after 009.

CREATE TABLE IF NOT EXISTS committees (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    term        VARCHAR(20)  NOT NULL,              -- e.g. 2026-27
    slug        VARCHAR(40)  NOT NULL,              -- used in the page address: /committee/2026-27
    status      ENUM('draft','current','past') NOT NULL DEFAULT 'draft',
    starts_on   DATE NULL,
    ends_on     DATE NULL,
    photo       VARCHAR(255) NULL,                  -- group photo or banner
    notes       TEXT NULL,
    created_at  DATETIME NOT NULL,
    updated_at  DATETIME NULL,
    UNIQUE KEY uq_committee_term (term),
    UNIQUE KEY uq_committee_slug (slug),
    KEY idx_committee_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The standard list of posts. Changing it never changes past committees.
CREATE TABLE IF NOT EXISTS committee_positions (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(100) NOT NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    is_ec       TINYINT(1) NOT NULL DEFAULT 1,      -- 0 = adviser / honorary: listed, no EC powers
    created_at  DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE committee_members
    ADD COLUMN committee_id INT UNSIGNED NULL AFTER id,
    ADD COLUMN is_ec        TINYINT(1) NOT NULL DEFAULT 1 AFTER position,
    ADD COLUMN served_from  DATE NULL AFTER sort_order,
    ADD COLUMN served_until DATE NULL AFTER served_from,
    ADD COLUMN left_note    VARCHAR(150) NULL AFTER served_until,
    ADD KEY idx_cm_committee (committee_id, sort_order),
    ADD CONSTRAINT fk_cm_committee FOREIGN KEY (committee_id) REFERENCES committees(id) ON DELETE CASCADE;

-- Turn the terms already entered into committees.
INSERT IGNORE INTO committees (term, slug, status, created_at)
SELECT term,
       LOWER(REPLACE(REPLACE(REPLACE(TRIM(term), ' ', '-'), '/', '-'), '--', '-')),
       IF(MAX(is_current) = 1, 'current', 'past'),
       NOW()
FROM committee_members GROUP BY term;

UPDATE committee_members m JOIN committees c ON c.term = m.term SET m.committee_id = c.id;

INSERT INTO committee_positions (title, sort_order, is_ec, created_at)
SELECT * FROM (
    SELECT 'President' AS t, 10 AS o, 1 AS e, NOW() AS c UNION ALL
    SELECT 'Vice President', 20, 1, NOW() UNION ALL
    SELECT 'General Secretary', 30, 1, NOW() UNION ALL
    SELECT 'Joint Secretary', 40, 1, NOW() UNION ALL
    SELECT 'Treasurer', 50, 1, NOW() UNION ALL
    SELECT 'Organising Secretary', 60, 1, NOW() UNION ALL
    SELECT 'Executive Member', 70, 1, NOW() UNION ALL
    SELECT 'Adviser', 100, 0, NOW()
) seed WHERE NOT EXISTS (SELECT 1 FROM committee_positions);
