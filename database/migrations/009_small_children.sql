-- Event registrations: count of free children aged 5 or under (headcount and capacity only).
ALTER TABLE event_registrations
    ADD COLUMN small_children TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER child_guests;
