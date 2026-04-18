USE smart_attendance;

INSERT INTO students (student_no, full_name, grade_level, section_name, rfid_uid)
VALUES
    ('2026-001', 'Maria Santos', 'Grade 10', 'Einstein', 'A1B2C3D4'),
    ('2026-002', 'Jose Reyes', 'Grade 10', 'Einstein', 'F5E6D7C8'),
    ('2026-003', 'Ana Cruz', 'Grade 11', 'Newton', '11223344')
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name),
    grade_level = VALUES(grade_level),
    section_name = VALUES(section_name),
    rfid_uid = VALUES(rfid_uid);
