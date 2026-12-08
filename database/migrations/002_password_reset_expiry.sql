ALTER TABLE users
  ADD COLUMN reset_expires_at DATETIME NULL AFTER reset_code;
