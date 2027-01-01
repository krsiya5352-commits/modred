-- Only for a database that was imported before selected-word comments were added.
USE modred;
ALTER TABLE comments ADD COLUMN IF NOT EXISTS quote VARCHAR(300) NULL AFTER text;
