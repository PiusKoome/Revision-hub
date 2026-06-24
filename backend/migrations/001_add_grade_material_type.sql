-- Safe, idempotent migration for existing databases.
-- Adds grade/material_type only if they are missing.

SET @has_grade := (
  SELECT COUNT(*)
  FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'materials'
    AND column_name = 'grade'
);
SET @sql := IF(@has_grade = 0,
  'ALTER TABLE materials ADD COLUMN grade VARCHAR(40) NOT NULL DEFAULT ''Grade 1''',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_material_type := (
  SELECT COUNT(*)
  FROM information_schema.columns
  WHERE table_schema = DATABASE()
    AND table_name = 'materials'
    AND column_name = 'material_type'
);
SET @sql := IF(@has_material_type = 0,
  'ALTER TABLE materials ADD COLUMN material_type ENUM(''Notes'',''PastPapers'') NOT NULL DEFAULT ''Notes''',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Optional: enforce the fixed subject list (will fail if existing values don't match).
-- ALTER TABLE materials
--   MODIFY subject ENUM('Mathematics','English','Kiswahili','Science','Agriculture','Music') NOT NULL;
