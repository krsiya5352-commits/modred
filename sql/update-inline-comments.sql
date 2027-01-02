-- Inline comments: remembers which copy of the words was selected. Safe to run more than once.
USE modred;
ALTER TABLE comments ADD COLUMN IF NOT EXISTS quote_nth SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER is_gap;
