-- Emails when a member's subscription status changes. Run once, after 012.
-- membership_notified_state = the status we last told the member about
-- (nonmember | active | grace | expired | life). NULL until the first daily check,
-- which records everyone's current status without emailing.

ALTER TABLE users
    ADD COLUMN membership_notified_state VARCHAR(16) NULL AFTER membership_since;
