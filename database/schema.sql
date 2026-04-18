CREATE DATABASE IF NOT EXISTS smart_attendance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_attendance;

CREATE TABLE IF NOT EXISTS students (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_no VARCHAR(30) NOT NULL UNIQUE,
    full_name VARCHAR(120) NOT NULL,
    grade_level VARCHAR(30) NOT NULL,
    section_name VARCHAR(30) NOT NULL,
    rfid_uid VARCHAR(40) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS attendance_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    attendance_date DATE NOT NULL,
    check_in DATETIME NULL,
    check_out DATETIME NULL,
    created_by_source VARCHAR(40) NOT NULL DEFAULT 'RFID_DEVICE',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_attendance_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY uq_student_day (student_id, attendance_date),
    INDEX idx_attendance_date (attendance_date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS scan_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NULL,
    raw_uid VARCHAR(40) NOT NULL,
    normalized_uid VARCHAR(40) NOT NULL,
    scan_result ENUM('IN', 'OUT', 'DUPLICATE', 'UNKNOWN', 'DENIED') NOT NULL,
    source VARCHAR(40) NOT NULL DEFAULT 'RFID_DEVICE',
    note VARCHAR(255) NULL,
    scan_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_scanlog_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE SET NULL,
    INDEX idx_scan_time (scan_time),
    INDEX idx_scan_result (scan_result)
) ENGINE=InnoDB;
