-- Safe, idempotent migration for existing databases.
-- Adds email column and unique index only if missing.

SET @has_email := (
  SELECT COUNT(*)
  FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'users'
    AND column_name = 'email'
);
SET @sql := IF(@has_email = 0,
  'ALTER TABLE users ADD COLUMN email VARCHAR(160) NULL',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_email := (
  SELECT COUNT(*)
  FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'users'
    AND column_name = 'email'
);
SET @sql := IF(@has_email > 0,
  'UPDATE users SET email = CONCAT(''user'', id, ''@local.test'') WHERE email IS NULL OR email = ''''',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(@has_email > 0,
  'ALTER TABLE users MODIFY email VARCHAR(160) NOT NULL',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_unique := (
  SELECT COUNT(*)
  FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'users'
    AND column_name = 'email'
    AND non_unique = 0
);
SET @sql := IF(@has_unique = 0,
  'ALTER TABLE users ADD UNIQUE (email)',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
