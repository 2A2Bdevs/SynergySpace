-- Phase 5B: normal weekly opening hours. Run once in phpMyAdmin.
-- This does not change or delete existing workspace or availability records.
USE synergyspace;

CREATE TABLE IF NOT EXISTS workspace_opening_hours (
    opening_hour_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT UNSIGNED NOT NULL,
    day_of_week TINYINT UNSIGNED NOT NULL COMMENT 'ISO weekday: Monday=1, Sunday=7',
    effective_from DATE NOT NULL COMMENT 'First date this weekly schedule applies',
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    CONSTRAINT uq_workspace_weekday UNIQUE (workspace_id, day_of_week),
    CONSTRAINT chk_opening_weekday CHECK (day_of_week BETWEEN 1 AND 7),
    CONSTRAINT chk_opening_time CHECK (start_time >= '00:00:00' AND start_time < end_time AND end_time <= '24:00:00'),
    CONSTRAINT fk_workspace_opening_hours_workspace
        FOREIGN KEY (workspace_id) REFERENCES workspaces(workspace_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Confirm the new foreign key and columns.
SHOW CREATE TABLE workspace_opening_hours;
