-- Usernames and email verification. Safe to run more than once.
USE modred;
ALTER TABLE users ADD COLUMN IF NOT EXISTS username VARCHAR(30) NULL AFTER password_hash;
ALTER TABLE users ADD UNIQUE INDEX IF NOT EXISTS username (username);
-- Accounts that already exist count as verified (only when the column is first added).
ALTER TABLE users ADD COLUMN IF NOT EXISTS email_verified_at DATETIME NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE users MODIFY email_verified_at DATETIME NULL DEFAULT NULL;
-- Old accounts get a username made from their name: small letters, no spaces.
UPDATE IGNORE users SET username = LOWER(LEFT(REGEXP_REPLACE(pen_name, '[^A-Za-z0-9_]', ''), 30))
  WHERE username IS NULL AND CHAR_LENGTH(REGEXP_REPLACE(pen_name, '[^A-Za-z0-9_]', '')) >= 3 ORDER BY id;
UPDATE IGNORE users SET username = LOWER(CONCAT('user', id)) WHERE username IS NULL;
UPDATE IGNORE users SET username = CONCAT('member_', id, '_', FLOOR(RAND() * 100000)) WHERE username IS NULL;
CREATE TABLE IF NOT EXISTS tokens (
  token_hash CHAR(64) PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  purpose ENUM('verify','reset') NOT NULL,
  expires_at INT UNSIGNED NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
