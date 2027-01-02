-- Phase 6C, MariaDB/XAMPP. Existing bookings retain pay-at-venue behavior.
USE synergyspace;
ALTER TABLE bookings
    ADD COLUMN IF NOT EXISTS payment_choice ENUM('venue','online_demo') NOT NULL DEFAULT 'venue',
    ADD COLUMN IF NOT EXISTS payment_due_epoch BIGINT UNSIGNED NULL DEFAULT NULL;
