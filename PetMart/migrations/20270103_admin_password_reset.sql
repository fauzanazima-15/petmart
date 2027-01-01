-- Adds login lockout and admin-approved password reset for existing installations.
ALTER TABLE users
  ADD COLUMN failed_login_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER active,
  ADD COLUMN login_locked_at DATETIME NULL AFTER failed_login_attempts,
  ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER login_locked_at;
