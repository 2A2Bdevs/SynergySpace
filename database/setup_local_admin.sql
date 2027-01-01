-- Run in phpMyAdmin after creating and locally verifying a SEPARATE admin account.
-- Replace the example address with the email of YOUR chosen administrator.
USE synergyspace;
SET @admin_email = 'abdulmajeedyahya026@gmail.com';

-- The role usually exists from Phase 1; this statement is safe to repeat.
INSERT IGNORE INTO roles (role_name, description)
VALUES ('admin', 'Platform administrator');

-- Grant only to an existing active, verified account. No new user or password is created.
INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT u.user_id, r.role_id
FROM users u CROSS JOIN roles r
WHERE u.email = @admin_email
  AND u.account_status = 'active'
  AND u.email_verified_at IS NOT NULL
  AND u.email_verification_method IN ('local','smtp')
  AND r.role_name = 'admin';

-- Verify that the intended account now has the admin role.
SELECT u.user_id, u.email, u.account_status, r.role_name
FROM users u JOIN user_roles ur ON ur.user_id = u.user_id
JOIN roles r ON r.role_id = ur.role_id
WHERE u.email = @admin_email;
