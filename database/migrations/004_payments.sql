-- Migration 004: bank-transfer payments (step 3).
-- Run once in phpMyAdmin (SQL tab) after 003. Fresh installs don't need it.

-- Donations can come from visitors without an account: keep their email, and the IP for spam limits.
ALTER TABLE payments ADD COLUMN payer_email VARCHAR(190) NULL AFTER sender_name;
ALTER TABLE payments ADD COLUMN submitted_ip VARCHAR(45) NULL AFTER admin_note;
ALTER TABLE payments ADD KEY idx_pay_ip (submitted_ip, created_at);
