-- MariaDB/XAMPP; run after Phase 6C. Backup first.
USE synergyspace;
ALTER TABLE workspaces
 ADD COLUMN IF NOT EXISTS verification_status ENUM('pending','verified','held','rejected') NOT NULL DEFAULT 'pending',
 ADD COLUMN IF NOT EXISTS verification_note VARCHAR(1000) NULL,
 ADD COLUMN IF NOT EXISTS verification_reviewed_at DATETIME NULL;
-- Existing published workspaces are pending review; no existing bookings are deleted.

CREATE TABLE IF NOT EXISTS moderation_cases (
 case_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reporter_id INT UNSIGNED NOT NULL,
 target_id INT UNSIGNED NOT NULL,
 workspace_id INT UNSIGNED NULL,
 booking_id INT UNSIGNED NULL,
 category ENUM('fake_listing','fraud','harassment','spam','no_show','other') NOT NULL,
 evidence VARCHAR(2000) NOT NULL,
 state ENUM('open','confirmed','dismissed') NOT NULL DEFAULT 'open',
 reviewed_by INT UNSIGNED NULL,
 decision_note VARCHAR(2000) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reviewed_at DATETIME NULL,
 INDEX (state,case_id), INDEX(target_id,category,reviewed_at),
 FOREIGN KEY (reporter_id) REFERENCES users(user_id) ON DELETE CASCADE,
 FOREIGN KEY (target_id) REFERENCES users(user_id) ON DELETE CASCADE,
 FOREIGN KEY (workspace_id) REFERENCES workspaces(workspace_id) ON DELETE CASCADE,
 FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE,
 FOREIGN KEY (reviewed_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS moderation_restrictions (
 restriction_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 actor_id INT UNSIGNED NULL,
 case_id INT UNSIGNED NULL,
 kind ENUM('suspended','deactivated') NOT NULL,
 reason VARCHAR(1000) NOT NULL,
 started_epoch BIGINT UNSIGNED NOT NULL,
 ends_epoch BIGINT UNSIGNED NULL,
 closed_epoch BIGINT UNSIGNED NULL,
 closed_by INT UNSIGNED NULL,
 closure_note VARCHAR(1000) NULL,
 appeal_text VARCHAR(2000) NULL,
 appeal_epoch BIGINT UNSIGNED NULL,
 appeal_state ENUM('pending','accepted','denied','closed') NULL,
 appeal_note VARCHAR(1000) NULL,
 INDEX(user_id,closed_epoch),
 INDEX(ends_epoch,closed_epoch),
 FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
 FOREIGN KEY (actor_id) REFERENCES users(user_id) ON DELETE SET NULL,
 FOREIGN KEY (closed_by) REFERENCES users(user_id) ON DELETE SET NULL,
 FOREIGN KEY (case_id) REFERENCES moderation_cases(case_id) ON DELETE SET NULL
) ENGINE=InnoDB;
