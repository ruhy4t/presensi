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

SET @perlu_reservasi_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'kegiatan'
      AND COLUMN_NAME = 'perlu_reservasi'
);
SET @perlu_reservasi_sql := IF(
    @perlu_reservasi_exists = 0,
    'ALTER TABLE kegiatan ADD COLUMN perlu_reservasi ENUM(''Ya'',''Tidak'') NOT NULL DEFAULT ''Ya'' AFTER perlu_biodata',
    'SELECT 1'
);
PREPARE perlu_reservasi_stmt FROM @perlu_reservasi_sql;
EXECUTE perlu_reservasi_stmt;
DEALLOCATE PREPARE perlu_reservasi_stmt;

SET @reservation_closes_at_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'kegiatan'
      AND COLUMN_NAME = 'reservation_closes_at'
);
SET @reservation_closes_at_sql := IF(
    @reservation_closes_at_exists = 0,
    'ALTER TABLE kegiatan ADD COLUMN reservation_closes_at DATETIME NULL AFTER waktu_pelaksanaan',
    'SELECT 1'
);
PREPARE reservation_closes_at_stmt FROM @reservation_closes_at_sql;
EXECUTE reservation_closes_at_stmt;
DEALLOCATE PREPARE reservation_closes_at_stmt;

UPDATE kegiatan
SET reservation_closes_at = CASE
    WHEN tanggal_pelaksanaan IS NULL THEN NULL
    WHEN waktu_pelaksanaan REGEXP '(^|[^0-9])([01]?[0-9]|2[0-3]):[0-5][0-9]([^0-9]|$)' THEN
        TIMESTAMP(DATE(tanggal_pelaksanaan), TIME(CONCAT(
            LPAD(REGEXP_SUBSTR(waktu_pelaksanaan, '([01]?[0-9]|2[0-3]):[0-5][0-9]'), 5, '0'),
            ':00'
        )) - INTERVAL 90 MINUTE)
    ELSE TIMESTAMP(DATE(tanggal_pelaksanaan), TIME('00:00:00')) - INTERVAL 90 MINUTE
END
WHERE reservation_closes_at IS NULL
  AND perlu_reservasi = 'Ya';

DROP TABLE IF EXISTS reservation_deduplication;

CREATE TABLE reservation_deduplication (
    kegiatan_id INT NOT NULL,
    reservation_name VARCHAR(200) NOT NULL,
    reservation_hp VARCHAR(30) NOT NULL,
    keep_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (kegiatan_id, reservation_name, reservation_hp),
    KEY idx_dedup_keep_id (keep_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

TRUNCATE TABLE reservation_deduplication;

CREATE TABLE IF NOT EXISTS participant_registration_token_aliases (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kegiatan_id INT NOT NULL,
    registration_id BIGINT UNSIGNED NOT NULL,
    token_code VARCHAR(20) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_registration_token_alias (kegiatan_id, token_code),
    KEY idx_registration_token_alias_registration (registration_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO reservation_deduplication (kegiatan_id, reservation_name, reservation_hp, keep_id)
SELECT
    kegiatan_id,
    reservation_name,
    reservation_hp,
    MIN(id)
FROM participant_registrations
WHERE participant_id IS NULL
  AND reservation_name IS NOT NULL
  AND reservation_hp IS NOT NULL
GROUP BY kegiatan_id, reservation_name, reservation_hp
HAVING COUNT(*) > 1;

INSERT INTO participant_registration_token_aliases (kegiatan_id, registration_id, token_code)
SELECT duplicate_registration.kegiatan_id,
       dedup.keep_id,
       duplicate_registration.token_code
FROM participant_registrations duplicate_registration
INNER JOIN reservation_deduplication dedup
    ON dedup.kegiatan_id = duplicate_registration.kegiatan_id
   AND dedup.reservation_name = duplicate_registration.reservation_name
   AND dedup.reservation_hp = duplicate_registration.reservation_hp
WHERE duplicate_registration.id <> dedup.keep_id
ON DUPLICATE KEY UPDATE registration_id = VALUES(registration_id);

UPDATE participant_registrations kept
INNER JOIN reservation_deduplication dedup ON dedup.keep_id = kept.id
INNER JOIN (
    SELECT
        kegiatan_id,
        reservation_name,
        reservation_hp,
        MAX(status = 'attended') AS has_attendance,
        MAX(status = 'cancelled') AS has_cancellation,
        MAX(attendance_confirmed_at) AS attendance_confirmed_at,
        MAX(token_used_at) AS token_used_at
    FROM participant_registrations
    WHERE participant_id IS NULL
      AND reservation_name IS NOT NULL
      AND reservation_hp IS NOT NULL
    GROUP BY kegiatan_id, reservation_name, reservation_hp
) duplicate_summary
    ON duplicate_summary.kegiatan_id = dedup.kegiatan_id
   AND duplicate_summary.reservation_name = dedup.reservation_name
   AND duplicate_summary.reservation_hp = dedup.reservation_hp
SET kept.status = CASE
        WHEN duplicate_summary.has_attendance = 1 THEN 'attended'
        WHEN duplicate_summary.has_cancellation = 1 THEN 'cancelled'
        ELSE 'registered'
    END,
    kept.attendance_confirmed_at = COALESCE(
        kept.attendance_confirmed_at,
        duplicate_summary.attendance_confirmed_at
    ),
    kept.token_used_at = COALESCE(kept.token_used_at, duplicate_summary.token_used_at);

SET @attendance_registration_column_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'attendances'
      AND COLUMN_NAME = 'registration_id'
);
SET @remap_attendance_sql := IF(
    @attendance_registration_column_exists = 1,
    'UPDATE attendances attendance
     INNER JOIN participant_registrations duplicate_registration
        ON duplicate_registration.id = attendance.registration_id
     INNER JOIN reservation_deduplication dedup
        ON dedup.kegiatan_id = duplicate_registration.kegiatan_id
       AND dedup.reservation_name = duplicate_registration.reservation_name
       AND dedup.reservation_hp = duplicate_registration.reservation_hp
     SET attendance.registration_id = dedup.keep_id
     WHERE duplicate_registration.id <> dedup.keep_id',
    'SELECT 1'
);
PREPARE remap_attendance_stmt FROM @remap_attendance_sql;
EXECUTE remap_attendance_stmt;
DEALLOCATE PREPARE remap_attendance_stmt;

SET @attendance_adjustments_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'attendance_adjustments'
);
SET @remap_adjustment_sql := IF(
    @attendance_adjustments_exists = 1,
    'UPDATE attendance_adjustments adjustment
     INNER JOIN participant_registrations duplicate_registration
        ON duplicate_registration.id = adjustment.registration_id
     INNER JOIN reservation_deduplication dedup
        ON dedup.kegiatan_id = duplicate_registration.kegiatan_id
       AND dedup.reservation_name = duplicate_registration.reservation_name
       AND dedup.reservation_hp = duplicate_registration.reservation_hp
     SET adjustment.registration_id = dedup.keep_id
     WHERE duplicate_registration.id <> dedup.keep_id',
    'SELECT 1'
);
PREPARE remap_adjustment_stmt FROM @remap_adjustment_sql;
EXECUTE remap_adjustment_stmt;
DEALLOCATE PREPARE remap_adjustment_stmt;

DELETE duplicate_registration
FROM participant_registrations duplicate_registration
INNER JOIN reservation_deduplication dedup
    ON dedup.kegiatan_id = duplicate_registration.kegiatan_id
   AND dedup.reservation_name = duplicate_registration.reservation_name
   AND dedup.reservation_hp = duplicate_registration.reservation_hp
WHERE duplicate_registration.id <> dedup.keep_id;

DROP TABLE IF EXISTS reservation_deduplication;

SET @attendance_registration_column_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'attendances'
      AND COLUMN_NAME = 'registration_id'
);
SET @link_legacy_attendance_sql := IF(
    @attendance_registration_column_exists = 1,
    'UPDATE attendances legacy_attendance
     INNER JOIN participant_registrations registration
        ON registration.kegiatan_id = legacy_attendance.kegiatan_id
       AND registration.participant_id IS NULL
       AND CONVERT(TRIM(registration.reservation_name) USING utf8mb4)
           = CONVERT(TRIM(legacy_attendance.nama) USING utf8mb4)
       AND CONVERT(TRIM(registration.reservation_hp) USING utf8mb4)
           = CONVERT(TRIM(legacy_attendance.hp) USING utf8mb4)
     SET legacy_attendance.registration_id = registration.id
     WHERE legacy_attendance.registration_id IS NULL
       AND legacy_attendance.record_status = ''active''',
    'SELECT 1'
);
PREPARE link_legacy_attendance_stmt FROM @link_legacy_attendance_sql;
EXECUTE link_legacy_attendance_stmt;
DEALLOCATE PREPARE link_legacy_attendance_stmt;

SET @link_legacy_attendance_sql := IF(
    @attendance_registration_column_exists = 1,
    'UPDATE participant_registrations registration
     INNER JOIN attendances legacy_attendance
        ON legacy_attendance.registration_id = registration.id
       AND legacy_attendance.record_status = ''active''
     SET registration.status = ''attended'',
         registration.attendance_confirmed_at = COALESCE(
             registration.attendance_confirmed_at,
             legacy_attendance.created_at
         ),
         registration.attendance_latitude = COALESCE(
             registration.attendance_latitude,
             legacy_attendance.latitude
         ),
         registration.attendance_longitude = COALESCE(
             registration.attendance_longitude,
             legacy_attendance.longitude
         ),
         registration.attendance_accuracy_meters = COALESCE(
             registration.attendance_accuracy_meters,
             legacy_attendance.accuracy_meters
         ),
         registration.attendance_distance_meters = COALESCE(
             registration.attendance_distance_meters,
             legacy_attendance.distance_meters
         ),
         registration.confirmation_source = COALESCE(
             registration.confirmation_source,
             legacy_attendance.confirmation_source
         )
     WHERE registration.status <> ''attended''',
    'SELECT 1'
);
PREPARE link_legacy_attendance_stmt FROM @link_legacy_attendance_sql;
EXECUTE link_legacy_attendance_stmt;
DEALLOCATE PREPARE link_legacy_attendance_stmt;

SET @reservation_unique_exists := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'participant_registrations'
      AND INDEX_NAME = 'uq_registration_kegiatan_reservation'
);
SET @reservation_unique_sql := IF(
    @reservation_unique_exists = 0,
    'ALTER TABLE participant_registrations ADD UNIQUE KEY uq_registration_kegiatan_reservation (kegiatan_id, reservation_name, reservation_hp)',
    'SELECT 1'
);
PREPARE reservation_unique_stmt FROM @reservation_unique_sql;
EXECUTE reservation_unique_stmt;
DEALLOCATE PREPARE reservation_unique_stmt;
