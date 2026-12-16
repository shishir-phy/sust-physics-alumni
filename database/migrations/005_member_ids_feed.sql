-- Migration 005: member IDs and the community feed.
-- Run once in phpMyAdmin (SQL tab) after 004. Fresh installs don't need it.

-- ---------------------------------------------------------------
-- Member IDs: LM-YYYY-NNNN (Life), GM-YYYY-NNNN (General)
-- ---------------------------------------------------------------
ALTER TABLE users ADD COLUMN member_id VARCHAR(20) NULL AFTER membership_since;
ALTER TABLE users ADD UNIQUE KEY uq_users_member_id (member_id);

CREATE TABLE IF NOT EXISTS member_ids (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    member_id    VARCHAR(20) NOT NULL,
    member_type  ENUM('general','life') NOT NULL,
    year         SMALLINT UNSIGNED NOT NULL,
    seq          INT UNSIGNED NOT NULL,
    assigned_by  INT UNSIGNED NULL,
    assigned_at  DATETIME NOT NULL,
    ended_at     DATETIME NULL COMMENT 'set when replaced, e.g. General -> Life',
    UNIQUE KEY uq_member_id (member_id),
    KEY idx_mid_user (user_id),
    KEY idx_mid_year (member_type, year, seq),
    CONSTRAINT fk_mid_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Community feed (subscribed members only)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS feed_posts (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    body             TEXT NULL,
    link_url         VARCHAR(2000) NULL,
    link_title       VARCHAR(300) NULL,
    link_description VARCHAR(500) NULL,
    link_image       VARCHAR(255) NULL COMMENT 'local copy under public/uploads/feed',
    link_site        VARCHAR(120) NULL,
    status           ENUM('visible','hidden') NOT NULL DEFAULT 'visible',
    hidden_by        INT UNSIGNED NULL,
    hidden_at        DATETIME NULL,
    like_count       INT UNSIGNED NOT NULL DEFAULT 0,
    comment_count    INT UNSIGNED NOT NULL DEFAULT 0,
    created_at       DATETIME NOT NULL,
    updated_at       DATETIME NULL,
    KEY idx_feed_status (status, created_at),
    KEY idx_feed_user (user_id),
    CONSTRAINT fk_feed_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS feed_images (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id    INT UNSIGNED NOT NULL,
    path       VARCHAR(255) NOT NULL,
    width      SMALLINT UNSIGNED NULL,
    height     SMALLINT UNSIGNED NULL,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
    KEY idx_fimg_post (post_id, sort_order),
    CONSTRAINT fk_fimg_post FOREIGN KEY (post_id) REFERENCES feed_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS feed_polls (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id    INT UNSIGNED NOT NULL,
    question   VARCHAR(300) NOT NULL,
    multiple   TINYINT(1) NOT NULL DEFAULT 0,
    closes_at  DATETIME NULL,
    UNIQUE KEY uq_poll_post (post_id),
    CONSTRAINT fk_poll_post FOREIGN KEY (post_id) REFERENCES feed_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS feed_poll_options (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    poll_id    INT UNSIGNED NOT NULL,
    label      VARCHAR(150) NOT NULL,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
    KEY idx_popt_poll (poll_id, sort_order),
    CONSTRAINT fk_popt_poll FOREIGN KEY (poll_id) REFERENCES feed_polls(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS feed_poll_votes (
    poll_id    INT UNSIGNED NOT NULL,
    option_id  INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (option_id, user_id),
    KEY idx_pvote_poll_user (poll_id, user_id),
    CONSTRAINT fk_pvote_poll FOREIGN KEY (poll_id) REFERENCES feed_polls(id) ON DELETE CASCADE,
    CONSTRAINT fk_pvote_option FOREIGN KEY (option_id) REFERENCES feed_poll_options(id) ON DELETE CASCADE,
    CONSTRAINT fk_pvote_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS feed_likes (
    post_id    INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (post_id, user_id),
    KEY idx_like_user (user_id),
    CONSTRAINT fk_like_post FOREIGN KEY (post_id) REFERENCES feed_posts(id) ON DELETE CASCADE,
    CONSTRAINT fk_like_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS feed_comments (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id    INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NOT NULL,
    body       TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_fcom_post (post_id, created_at),
    CONSTRAINT fk_fcom_post FOREIGN KEY (post_id) REFERENCES feed_posts(id) ON DELETE CASCADE,
    CONSTRAINT fk_fcom_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS feed_reports (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id     INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    reason      VARCHAR(500) NULL,
    status      ENUM('open','dismissed','actioned') NOT NULL DEFAULT 'open',
    resolved_by INT UNSIGNED NULL,
    resolved_at DATETIME NULL,
    created_at  DATETIME NOT NULL,
    UNIQUE KEY uq_report (post_id, user_id),
    KEY idx_report_status (status, created_at),
    CONSTRAINT fk_report_post FOREIGN KEY (post_id) REFERENCES feed_posts(id) ON DELETE CASCADE,
    CONSTRAINT fk_report_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- On-site alerts (e.g. someone commented on your post). No email for now.
CREATE TABLE IF NOT EXISTS notifications (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    type        VARCHAR(30) NOT NULL,
    actor_id    INT UNSIGNED NULL,
    post_id     INT UNSIGNED NULL,
    comment_id  INT UNSIGNED NULL,
    read_at     DATETIME NULL,
    created_at  DATETIME NOT NULL,
    KEY idx_notif_user (user_id, read_at, created_at),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notif_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notif_post FOREIGN KEY (post_id) REFERENCES feed_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
