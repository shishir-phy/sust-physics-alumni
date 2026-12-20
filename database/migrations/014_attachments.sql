-- PDF attachments on news posts, events, job posts and Community feed posts. Run once, after 013.
-- The files themselves live in storage/attachments/ (outside the web root) and are served
-- through /attachments/{id} with the same access rules as the page they belong to.

CREATE TABLE IF NOT EXISTS attachments (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_type    ENUM('news','event','job','post') NOT NULL COMMENT 'post = Community feed post',
    owner_id      INT UNSIGNED NOT NULL,
    path          VARCHAR(255) NOT NULL COMMENT 'relative to storage/attachments',
    original_name VARCHAR(190) NOT NULL,
    size_bytes    INT UNSIGNED NOT NULL DEFAULT 0,
    uploaded_by   INT UNSIGNED NULL,
    sort_order    SMALLINT NOT NULL DEFAULT 0,
    created_at    DATETIME NOT NULL,
    KEY idx_attachments_owner (owner_type, owner_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
