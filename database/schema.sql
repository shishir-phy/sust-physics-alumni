-- SUST Physics Alumni Association: database schema (MySQL 5.7+ / MariaDB 10.3+)
-- Import through cPanel > phpMyAdmin > Import, into an empty database.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------
-- Members and accounts
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email              VARCHAR(190) NOT NULL UNIQUE,
    password_hash      VARCHAR(255) NOT NULL,
    full_name          VARCHAR(150) NOT NULL,
    phone              VARCHAR(30)  NULL,
    -- admin: runs the site. EC (executive committee) status comes from committee_members, not from this column.
    role               ENUM('member','admin') NOT NULL DEFAULT 'member',
    -- pending: waiting for admin approval; active: approved; rejected; suspended
    status             ENUM('pending','active','rejected','suspended') NOT NULL DEFAULT 'pending',
    email_verified_at  DATETIME NULL,

    -- Academic details
    student_id         VARCHAR(30)  NULL,            -- SUST registration number
    session            VARCHAR(20)  NOT NULL,        -- e.g. 2010-11
    degree             ENUM('BSc','MSc','MS','PhD') NOT NULL DEFAULT 'BSc',
    graduation_year    SMALLINT UNSIGNED NULL,

    -- Current details
    country            VARCHAR(80)  NULL,
    city               VARCHAR(80)  NULL,
    organization       VARCHAR(150) NULL,
    designation        VARCHAR(150) NULL,
    profession         VARCHAR(80)  NULL,            -- Academia, Industry, Government, ...
    registered_ip      VARCHAR(45)  NULL,            -- network the account was created from (sign-up limit)
    bio                TEXT NULL,
    photo              VARCHAR(255) NULL,
    linkedin_url       VARCHAR(255) NULL,

    -- Privacy (directory is members-only; these control what other members see)
    show_in_directory  TINYINT(1) NOT NULL DEFAULT 1,
    show_email         TINYINT(1) NOT NULL DEFAULT 0,
    show_on_map        TINYINT(1) NOT NULL DEFAULT 1,   -- city/country pin on the members-only map
    show_phone         TINYINT(1) NOT NULL DEFAULT 0,

    -- Subscription: none = guest; general = paid per calendar year; life = one-time
    membership_type       ENUM('none','general','life') NOT NULL DEFAULT 'none',
    membership_paid_until DATE NULL COMMENT '31 Dec of the last paid year (General only)',
    membership_since      DATE NULL,
    membership_notified_state VARCHAR(16) NULL COMMENT 'Status last emailed to the member (see 013)',
    member_id             VARCHAR(20) NULL COMMENT 'LM-YYYY-NNNN / GM-YYYY-NNNN, see member_ids',
    approved_by        INT UNSIGNED NULL,
    approved_at        DATETIME NULL,
    admin_note         VARCHAR(255) NULL,

    last_login_at      DATETIME NULL,
    created_at         DATETIME NOT NULL,
    updated_at         DATETIME NULL,

    KEY idx_users_status (status),
    KEY idx_users_session (session),
    KEY idx_users_country (country),
    KEY idx_users_membership (membership_type, membership_paid_until),
    KEY idx_users_registered_ip (registered_ip, created_at),
    UNIQUE KEY uq_users_member_id (member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_tokens (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    type        ENUM('verify','reset') NOT NULL,
    token_hash  CHAR(64) NOT NULL UNIQUE,
    expires_at  DATETIME NOT NULL,
    created_at  DATETIME NOT NULL,
    KEY idx_tokens_user (user_id, type),
    CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(190) NOT NULL,
    ip            VARCHAR(45)  NOT NULL,
    attempted_at  DATETIME NOT NULL,
    KEY idx_attempts (email, ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "Keep me logged in" tokens (hashed), one per device.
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

-- ---------------------------------------------------------------
-- Executive committee
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS committees (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    term        VARCHAR(20)  NOT NULL,              -- e.g. 2026-27
    slug        VARCHAR(40)  NOT NULL,              -- page address: /committee/2026-27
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

-- Advisers: standing list, separate from committees (no term, need not be alumni).
CREATE TABLE IF NOT EXISTS advisers (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL,
    name        VARCHAR(150) NOT NULL,
    title       VARCHAR(190) NULL,
    photo       VARCHAR(255) NULL,
    email       VARCHAR(190) NULL,
    phone       VARCHAR(30)  NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL,
    updated_at  DATETIME NULL,
    KEY idx_advisers_order (sort_order),
    CONSTRAINT fk_adviser_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The standard list of posts. Changing it never changes past committees.
CREATE TABLE IF NOT EXISTS committee_positions (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(100) NOT NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    is_ec       TINYINT(1) NOT NULL DEFAULT 1,      -- 0 = adviser / honorary: listed, no EC powers
    created_at  DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS committee_members (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    committee_id INT UNSIGNED NULL,
    user_id     INT UNSIGNED NULL,                   -- link to a member account, if any
    name        VARCHAR(150) NOT NULL,
    position    VARCHAR(100) NOT NULL,               -- President, General Secretary, ...
    is_ec       TINYINT(1) NOT NULL DEFAULT 1,       -- 0 = adviser / honorary post
    term        VARCHAR(20)  NOT NULL,               -- e.g. 2025-2027
    session     VARCHAR(20)  NULL,
    photo       VARCHAR(255) NULL,
    email       VARCHAR(190) NULL,
    phone       VARCHAR(30)  NULL,
    sort_order  INT NOT NULL DEFAULT 0,
    served_from DATE NULL,                           -- set for changes during the term
    served_until DATE NULL,                          -- set when someone leaves mid-term (kept in the record)
    left_note   VARCHAR(150) NULL,
    is_current  TINYINT(1) NOT NULL DEFAULT 0,       -- legacy, replaced by committees.status
    created_at  DATETIME NOT NULL,
    KEY idx_committee_current (is_current, sort_order),
    KEY idx_cm_committee (committee_id, sort_order),
    CONSTRAINT fk_cm_committee FOREIGN KEY (committee_id) REFERENCES committees(id) ON DELETE CASCADE,
    CONSTRAINT fk_committee_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- News
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS news (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title         VARCHAR(200) NOT NULL,
    slug          VARCHAR(220) NOT NULL UNIQUE,
    summary       VARCHAR(400) NULL,
    body          MEDIUMTEXT NOT NULL,
    cover_image   VARCHAR(255) NULL,
    author_id     INT UNSIGNED NULL,
    status        ENUM('draft','published') NOT NULL DEFAULT 'draft',
    published_at  DATETIME NULL,
    created_at    DATETIME NOT NULL,
    updated_at    DATETIME NULL,
    KEY idx_news_pub (status, published_at),
    CONSTRAINT fk_news_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Events and RSVPs
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS events (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title          VARCHAR(200) NOT NULL,
    slug           VARCHAR(220) NOT NULL UNIQUE,
    summary        VARCHAR(400) NULL,
    description    MEDIUMTEXT NOT NULL,
    recap          MEDIUMTEXT NULL,                    -- write-up after the event (Markdown)
    venue          VARCHAR(255) NULL,
    starts_at      DATETIME NOT NULL,
    ends_at        DATETIME NULL,
    -- Fees in BDT; 0 = free. Members = General/Life; non-members = no subscription or expired.
    member_fee         DECIMAL(10,2) NOT NULL DEFAULT 0,
    nonmember_fee      DECIMAL(10,2) NOT NULL DEFAULT 0,
    adult_guest_fee    DECIMAL(10,2) NOT NULL DEFAULT 0,   -- per accompanying adult (spouse, friend)
    child_guest_fee    DECIMAL(10,2) NOT NULL DEFAULT 0,   -- per accompanying child
    max_guests         TINYINT UNSIGNED NOT NULL DEFAULT 0, -- adults + children per registration
    capacity           INT UNSIGNED NULL,                  -- people incl. guests; NULL = unlimited
    rsvp_deadline      DATETIME NULL,
    open_to_nonmembers TINYINT(1) NOT NULL DEFAULT 0,
    status         ENUM('draft','published','cancelled') NOT NULL DEFAULT 'draft',
    created_by     INT UNSIGNED NULL,
    created_at     DATETIME NOT NULL,
    updated_at     DATETIME NULL,
    KEY idx_events_pub (status, starts_at),
    CONSTRAINT fk_events_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_registrations (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id    INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    attendee_type ENUM('member','nonmember') NOT NULL DEFAULT 'member',
    adult_guests  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    child_guests  TINYINT UNSIGNED NOT NULL DEFAULT 0,  -- over 5 years old, paid
    small_children TINYINT UNSIGNED NOT NULL DEFAULT 0,  -- 5 or under, free (headcount only)
    -- free events go straight to confirmed; paid ones wait for an approved payment
    status      ENUM('awaiting_payment','payment_submitted','confirmed','cancelled') NOT NULL,
    amount_due  DECIMAL(10,2) NOT NULL DEFAULT 0,
    note        VARCHAR(255) NULL,
    created_at  DATETIME NOT NULL,
    updated_at  DATETIME NULL,
    UNIQUE KEY uq_event_user (event_id, user_id),
    CONSTRAINT fk_reg_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    CONSTRAINT fk_reg_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- Photos from an event, shown in a gallery on the event page (mostly for past events)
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

-- ---------------------------------------------------------------
-- Job board
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS jobs (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    posted_by     INT UNSIGNED NULL,
    title         VARCHAR(200) NOT NULL,
    organization  VARCHAR(150) NOT NULL,
    location      VARCHAR(150) NULL,
    job_type      ENUM('Full-time','Part-time','Contract','Internship','PhD/Postdoc','Scholarship','Other') NOT NULL DEFAULT 'Full-time',
    description   MEDIUMTEXT NOT NULL,
    apply_url     VARCHAR(255) NULL,
    apply_email   VARCHAR(190) NULL,
    deadline      DATE NULL,
    -- member posts wait for approval; EC/admin posts go live directly
    status        ENUM('pending','approved','rejected','closed') NOT NULL DEFAULT 'pending',
    created_at    DATETIME NOT NULL,
    updated_at    DATETIME NULL,
    KEY idx_jobs_status (status, deadline),
    CONSTRAINT fk_jobs_user FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Payments (bank transfer + admin verification, used for every money flow)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bank_accounts (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bank_name       VARCHAR(120) NOT NULL,
    account_name    VARCHAR(150) NOT NULL,
    account_number  VARCHAR(60)  NOT NULL,
    branch          VARCHAR(120) NULL,
    routing_number  VARCHAR(30)  NULL,
    swift_code      VARCHAR(20)  NULL,
    instructions    VARCHAR(500) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    sort_order      INT NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NULL,
    -- what the money is for; reference_id points to e.g. the event_registrations row
    purpose          ENUM('annual_fee','life_membership','event','donation','other') NOT NULL,
    reference_id     INT UNSIGNED NULL,
    years            TINYINT UNSIGNED NULL,           -- annual_fee: how many years paid
    covers_from      SMALLINT UNSIGNED NULL,          -- annual_fee: years covered, set on approval
    covers_to        SMALLINT UNSIGNED NULL,
    amount           DECIMAL(12,2) NOT NULL,
    currency         CHAR(3) NOT NULL DEFAULT 'BDT',
    bank_account_id  INT UNSIGNED NULL,               -- which of our accounts it was sent to
    sender_name      VARCHAR(150) NOT NULL,
    payer_email      VARCHAR(190) NULL,               -- for donations from visitors without an account
    sender_bank      VARCHAR(120) NULL,
    sender_account   VARCHAR(60)  NULL,
    transaction_ref  VARCHAR(100) NOT NULL,
    transfer_date    DATE NOT NULL,
    receipt_path     VARCHAR(255) NULL,
    member_note      VARCHAR(500) NULL,
    -- donations only
    donor_display    ENUM('name','anonymous') NULL,
    status           ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    reviewed_by      INT UNSIGNED NULL,
    reviewed_at      DATETIME NULL,
    admin_note       VARCHAR(500) NULL,
    submitted_ip     VARCHAR(45) NULL,
    created_at       DATETIME NOT NULL,
    KEY idx_pay_status (status, created_at),
    KEY idx_pay_ip (submitted_ip, created_at),
    KEY idx_pay_user (user_id),
    KEY idx_pay_purpose (purpose, reference_id),
    CONSTRAINT fk_pay_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_pay_bank FOREIGN KEY (bank_account_id) REFERENCES bank_accounts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Member IDs (current and past; users.member_id is the current one)
-- ---------------------------------------------------------------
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

-- ---------------------------------------------------------------
-- Homepage slideshow photos (empty = built-in photos in public/assets/img/home/)
-- ---------------------------------------------------------------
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

-- ---------------------------------------------------------------
-- PDF attachments (news, events, jobs, feed posts); files in storage/attachments
-- ---------------------------------------------------------------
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

-- ---------------------------------------------------------------
-- Site settings (fees, contact details, etc.)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
    `key`    VARCHAR(80) PRIMARY KEY,
    `value`  TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (`key`, `value`) VALUES
    ('annual_fee',            '1000'),
    ('life_membership_fee',   '10000'),
    ('grace_until',           '01-31'),
    ('next_year_from',        '11-01'),
    ('theme',                 'green'),
    ('contact_email',         'info@sustphysicsalumni.org'),
    ('contact_phone',         ''),
    ('contact_address',       'Department of Physics, Shahjalal University of Science and Technology, Sylhet 3114, Bangladesh'),
    ('facebook_url',          ''),
    ('home_intro',            'A network of graduates of the Department of Physics, Shahjalal University of Science and Technology, connecting more than 1,200 alumni around the world.');

SET FOREIGN_KEY_CHECKS = 1;
