-- Phase 6 (MariaDB/XAMPP). Back up the database first.
-- Existing bookings, amounts, status, IDs and relationships are preserved.
USE synergyspace;
ALTER TABLE bookings
    ADD COLUMN IF NOT EXISTS party_size INT UNSIGNED NOT NULL DEFAULT 1 CHECK (party_size > 0) AFTER end_time,
    ADD COLUMN IF NOT EXISTS booking_rate_type ENUM('hourly','daily') NULL DEFAULT NULL AFTER party_size;
-- Existing booking rows are counted as one place. NULL rate type means legacy.
-- The Phase 1 workspace/date and tenant/date indexes already support these queries.
