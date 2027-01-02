-- Comments between paragraphs. Safe to run more than once.
USE modred;
ALTER TABLE comments ADD COLUMN IF NOT EXISTS is_gap TINYINT(1) NOT NULL DEFAULT 0 AFTER quote;
