SET @participant_id_nullable := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'participant_registrations'
      AND COLUMN_NAME = 'participant_id'
      AND IS_NULLABLE = 'YES'
);
SET @participant_id_sql := IF(
    @participant_id_nullable = 0,
    'ALTER TABLE participant_registrations MODIFY COLUMN participant_id BIGINT UNSIGNED NULL',
    'SELECT 1'
);
PREPARE participant_id_stmt FROM @participant_id_sql;
EXECUTE participant_id_stmt;
DEALLOCATE PREPARE participant_id_stmt;

SET @biodata_submitted_nullable := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'participant_registrations'
      AND COLUMN_NAME = 'biodata_submitted_at'
      AND IS_NULLABLE = 'YES'
);
SET @biodata_submitted_sql := IF(
    @biodata_submitted_nullable = 0,
    'ALTER TABLE participant_registrations MODIFY COLUMN biodata_submitted_at DATETIME NULL DEFAULT NULL',
    'SELECT 1'
);
PREPARE biodata_submitted_stmt FROM @biodata_submitted_sql;
EXECUTE biodata_submitted_stmt;
DEALLOCATE PREPARE biodata_submitted_stmt;

SET @reservation_name_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'participant_registrations'
      AND COLUMN_NAME = 'reservation_name'
);
SET @reservation_name_sql := IF(
    @reservation_name_exists = 0,
    'ALTER TABLE participant_registrations ADD COLUMN reservation_name VARCHAR(200) NULL AFTER biodata_submitted_at',
    'SELECT 1'
);
PREPARE reservation_name_stmt FROM @reservation_name_sql;
EXECUTE reservation_name_stmt;
DEALLOCATE PREPARE reservation_name_stmt;

SET @reservation_instansi_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'participant_registrations'
      AND COLUMN_NAME = 'reservation_instansi'
);
SET @reservation_instansi_sql := IF(
    @reservation_instansi_exists = 0,
    'ALTER TABLE participant_registrations ADD COLUMN reservation_instansi VARCHAR(200) NULL AFTER reservation_name',
    'SELECT 1'
);
PREPARE reservation_instansi_stmt FROM @reservation_instansi_sql;
EXECUTE reservation_instansi_stmt;
DEALLOCATE PREPARE reservation_instansi_stmt;

SET @reservation_jabatan_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'participant_registrations'
      AND COLUMN_NAME = 'reservation_jabatan'
);
SET @reservation_jabatan_sql := IF(
    @reservation_jabatan_exists = 0,
    'ALTER TABLE participant_registrations ADD COLUMN reservation_jabatan VARCHAR(150) NULL AFTER reservation_instansi',
    'SELECT 1'
);
PREPARE reservation_jabatan_stmt FROM @reservation_jabatan_sql;
EXECUTE reservation_jabatan_stmt;
DEALLOCATE PREPARE reservation_jabatan_stmt;

SET @reservation_hp_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'participant_registrations'
      AND COLUMN_NAME = 'reservation_hp'
);
SET @reservation_hp_sql := IF(
    @reservation_hp_exists = 0,
    'ALTER TABLE participant_registrations ADD COLUMN reservation_hp VARCHAR(30) NULL AFTER reservation_jabatan',
    'SELECT 1'
);
PREPARE reservation_hp_stmt FROM @reservation_hp_sql;
EXECUTE reservation_hp_stmt;
DEALLOCATE PREPARE reservation_hp_stmt;

SET @reservation_signature_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'participant_registrations'
      AND COLUMN_NAME = 'reservation_signature_file'
);
SET @reservation_signature_sql := IF(
    @reservation_signature_exists = 0,
    'ALTER TABLE participant_registrations ADD COLUMN reservation_signature_file VARCHAR(255) NULL AFTER reservation_hp',
    'SELECT 1'
);
PREPARE reservation_signature_stmt FROM @reservation_signature_sql;
EXECUTE reservation_signature_stmt;
DEALLOCATE PREPARE reservation_signature_stmt;
