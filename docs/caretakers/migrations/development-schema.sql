-- SAF Caretakers: DEVELOPMENT ONLY. Review before manual execution.
-- No existing website tables are modified. Run once; existing names cause an error.
-- DDL implicitly commits in MySQL. Back up first; do not use a continue-on-error option.
SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE `dev_caretaker_waiver_versions` (
  id INT NOT NULL AUTO_INCREMENT,
  version VARCHAR(20) NOT NULL,
  title VARCHAR(255) NOT NULL,
  content TEXT NOT NULL,
  effective_date DATE NOT NULL,
  is_current BOOLEAN NOT NULL,
  created_at DATETIME NOT NULL,
  -- Nullable generated key permits historical rows but at most one current row.
  current_slot TINYINT GENERATED ALWAYS AS (CASE WHEN is_current = 1 THEN 1 ELSE NULL END) STORED,
  PRIMARY KEY (id),
  UNIQUE KEY uq_version (version),
  UNIQUE KEY uq_current_version (current_slot)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `dev_caretaker_waivers` (
  id INT NOT NULL AUTO_INCREMENT,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  phone VARCHAR(25) NOT NULL,
  email VARCHAR(255) NULL,
  is_adult BOOLEAN NOT NULL,
  emergency_contact_name VARCHAR(200) NOT NULL,
  emergency_contact_phone VARCHAR(25) NOT NULL,
  emergency_contact_relationship VARCHAR(100) NULL,
  waiver_version_id INT NOT NULL,
  waiver_accepted BOOLEAN NOT NULL,
  acknowledgment_text TEXT NOT NULL,
  signature VARCHAR(200) NOT NULL,
  signed_at DATETIME NOT NULL,
  is_expired BOOLEAN NOT NULL DEFAULT FALSE,
  expired_at DATETIME NULL,
  expired_by VARCHAR(100) NULL,
  submission_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_submission_token (submission_token),
  KEY idx_name (last_name, first_name),
  KEY idx_signed_at (signed_at),
  KEY idx_is_expired (is_expired),
  KEY idx_waiver_version (waiver_version_id),
  CONSTRAINT `dev_ct_waiver_version_fk` FOREIGN KEY (waiver_version_id) REFERENCES `dev_caretaker_waiver_versions` (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `dev_caretaker_audit_log` (
  id INT NOT NULL AUTO_INCREMENT,
  waiver_id INT NOT NULL,
  action ENUM('expire','restore') NOT NULL,
  admin_username VARCHAR(100) NOT NULL,
  occurred_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_waiver_id (waiver_id),
  KEY idx_occurred_at (occurred_at),
  CONSTRAINT `dev_ct_audit_waiver_fk` FOREIGN KEY (waiver_id) REFERENCES `dev_caretaker_waivers` (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
