<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect_to(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function normalize_uid(string $uid): string
{
    $clean = strtoupper(trim($uid));
    $clean = preg_replace('/[^A-F0-9]/', '', $clean);

    return $clean ?? '';
}

function sanitize_source(string $source): string
{
    $sanitized = strtoupper(trim($source));
    $sanitized = preg_replace('/[^A-Z0-9_\-]/', '', $sanitized);
    $sanitized = $sanitized ?? '';

    if ($sanitized === '') {
        return 'RFID_DEVICE';
    }

    return substr($sanitized, 0, 40);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

function csrf_check(?string $submittedToken): bool
{
    if (!is_string($submittedToken) || $submittedToken === '') {
        return false;
    }

    if (empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals((string) $_SESSION['csrf_token'], $submittedToken);
}

function flash_set(string $key, string $message, string $type = 'info'): void
{
    $_SESSION['flash'][$key] = [
        'message' => $message,
        'type' => $type,
    ];
}

function flash_get(string $key): ?array
{
    if (empty($_SESSION['flash'][$key])) {
        return null;
    }

    $flash = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);

    return $flash;
}

function json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode($payload);
    exit;
}

function request_json_body(): array
{
    $raw = file_get_contents('php://input');

    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);

    return is_array($decoded) ? $decoded : [];
}

function create_student(array $input, string &$error): bool
{
    $studentNo = substr(trim((string) ($input['student_no'] ?? '')), 0, 30);
    $fullName = substr(trim((string) ($input['full_name'] ?? '')), 0, 120);
    $gradeLevel = substr(trim((string) ($input['grade_level'] ?? '')), 0, 30);
    $sectionName = substr(trim((string) ($input['section_name'] ?? '')), 0, 30);
    $uid = normalize_uid((string) ($input['rfid_uid'] ?? ''));

    if ($studentNo === '' || $fullName === '' || $gradeLevel === '' || $sectionName === '' || $uid === '') {
        $error = 'All fields are required.';
        return false;
    }

    if (strlen($uid) < 8) {
        $error = 'RFID UID must be at least 8 hex characters.';
        return false;
    }

    $conn = db();
    $sql = 'INSERT INTO students (student_no, full_name, grade_level, section_name, rfid_uid) VALUES (?, ?, ?, ?, ?)';
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt === false) {
        $error = 'Unable to prepare student insert query.';
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'sssss', $studentNo, $fullName, $gradeLevel, $sectionName, $uid);

    if (!mysqli_stmt_execute($stmt)) {
        $errno = mysqli_stmt_errno($stmt);

        if ($errno === 1062) {
            $error = 'Student number or RFID UID already exists.';
        } else {
            $error = 'Unable to save student data right now.';
        }

        mysqli_stmt_close($stmt);
        return false;
    }

    mysqli_stmt_close($stmt);
    return true;
}

function set_student_active_status(int $studentId, int $isActive): bool
{
    $conn = db();
    $sql = 'UPDATE students SET is_active = ? WHERE id = ?';
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt === false) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'ii', $isActive, $studentId);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}

function get_all_students(): array
{
    $conn = db();
    $sql = 'SELECT id, student_no, full_name, grade_level, section_name, rfid_uid, is_active, created_at FROM students ORDER BY full_name ASC';
    $result = mysqli_query($conn, $sql);

    if ($result === false) {
        return [];
    }

    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_free_result($result);

    return $rows;
}

function fetch_student_by_uid(string $uid): ?array
{
    $conn = db();
    $sql = 'SELECT id, student_no, full_name, grade_level, section_name, rfid_uid, is_active FROM students WHERE rfid_uid = ? LIMIT 1';
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt === false) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, 's', $uid);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $student = $result ? mysqli_fetch_assoc($result) : null;

    if ($result) {
        mysqli_free_result($result);
    }

    mysqli_stmt_close($stmt);
    return $student ?: null;
}

function log_scan_event(?int $studentId, string $rawUid, string $normalizedUid, string $scanResult, string $source, string $note = ''): void
{
    $conn = db();

    if ($studentId === null) {
        $sql = 'INSERT INTO scan_logs (student_id, raw_uid, normalized_uid, scan_result, source, note) VALUES (NULL, ?, ?, ?, ?, ?)';
        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt === false) {
            return;
        }

        mysqli_stmt_bind_param($stmt, 'sssss', $rawUid, $normalizedUid, $scanResult, $source, $note);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return;
    }

    $sql = 'INSERT INTO scan_logs (student_id, raw_uid, normalized_uid, scan_result, source, note) VALUES (?, ?, ?, ?, ?, ?)';
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt === false) {
        return;
    }

    mysqli_stmt_bind_param($stmt, 'isssss', $studentId, $rawUid, $normalizedUid, $scanResult, $source, $note);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function record_scan(string $rawUid, string $source = 'RFID_DEVICE'): array
{
    $source = sanitize_source($source);
    $rawUid = trim($rawUid);
    $normalizedUid = normalize_uid($rawUid);

    if ($normalizedUid === '') {
        log_scan_event(null, $rawUid, '', 'UNKNOWN', $source, 'UID format is invalid.');

        return [
            'ok' => false,
            'result' => 'UNKNOWN',
            'message' => 'Invalid UID format.',
            'student' => null,
            'timestamp' => date('Y-m-d H:i:s'),
        ];
    }

    $student = fetch_student_by_uid($normalizedUid);

    if ($student === null) {
        log_scan_event(null, $rawUid, $normalizedUid, 'UNKNOWN', $source, 'RFID card is not registered.');

        return [
            'ok' => false,
            'result' => 'UNKNOWN',
            'message' => 'RFID card is not registered.',
            'student' => null,
            'timestamp' => date('Y-m-d H:i:s'),
        ];
    }

    if ((int) $student['is_active'] !== 1) {
        log_scan_event((int) $student['id'], $rawUid, $normalizedUid, 'DENIED', $source, 'Student card is inactive.');

        return [
            'ok' => false,
            'result' => 'DENIED',
            'message' => 'Student is inactive. Please contact administrator.',
            'student' => [
                'student_no' => $student['student_no'],
                'full_name' => $student['full_name'],
            ],
            'timestamp' => date('Y-m-d H:i:s'),
        ];
    }

    $conn = db();
    $today = date('Y-m-d');
    $now = date('Y-m-d H:i:s');

    $selectSql = 'SELECT id, check_in, check_out FROM attendance_records WHERE student_id = ? AND attendance_date = ? LIMIT 1';
    $selectStmt = mysqli_prepare($conn, $selectSql);

    if ($selectStmt === false) {
        log_scan_event((int) $student['id'], $rawUid, $normalizedUid, 'DENIED', $source, 'Failed to read attendance record.');

        return [
            'ok' => false,
            'result' => 'DENIED',
            'message' => 'Unable to process attendance right now.',
            'student' => null,
            'timestamp' => $now,
        ];
    }

    $studentId = (int) $student['id'];
    mysqli_stmt_bind_param($selectStmt, 'is', $studentId, $today);
    mysqli_stmt_execute($selectStmt);
    $result = mysqli_stmt_get_result($selectStmt);
    $record = $result ? mysqli_fetch_assoc($result) : null;

    if ($result) {
        mysqli_free_result($result);
    }

    mysqli_stmt_close($selectStmt);

    $scanResult = 'IN';
    $message = 'Time-in recorded successfully.';

    if ($record === null) {
        $insertSql = 'INSERT INTO attendance_records (student_id, attendance_date, check_in, created_by_source) VALUES (?, ?, ?, ?)';
        $insertStmt = mysqli_prepare($conn, $insertSql);

        if ($insertStmt === false) {
            log_scan_event($studentId, $rawUid, $normalizedUid, 'DENIED', $source, 'Failed to insert attendance time-in.');

            return [
                'ok' => false,
                'result' => 'DENIED',
                'message' => 'Unable to save time-in data.',
                'student' => null,
                'timestamp' => $now,
            ];
        }

        mysqli_stmt_bind_param($insertStmt, 'isss', $studentId, $today, $now, $source);
        mysqli_stmt_execute($insertStmt);
        mysqli_stmt_close($insertStmt);
    } elseif (empty($record['check_out'])) {
        $scanResult = 'OUT';
        $message = 'Time-out recorded successfully.';

        $recordId = (int) $record['id'];
        $updateSql = 'UPDATE attendance_records SET check_out = ? WHERE id = ?';
        $updateStmt = mysqli_prepare($conn, $updateSql);

        if ($updateStmt === false) {
            log_scan_event($studentId, $rawUid, $normalizedUid, 'DENIED', $source, 'Failed to update attendance time-out.');

            return [
                'ok' => false,
                'result' => 'DENIED',
                'message' => 'Unable to save time-out data.',
                'student' => null,
                'timestamp' => $now,
            ];
        }

        mysqli_stmt_bind_param($updateStmt, 'si', $now, $recordId);
        mysqli_stmt_execute($updateStmt);
        mysqli_stmt_close($updateStmt);
    } else {
        $scanResult = 'DUPLICATE';
        $message = 'Attendance already complete for today.';
    }

    log_scan_event($studentId, $rawUid, $normalizedUid, $scanResult, $source, $message);

    return [
        'ok' => $scanResult === 'IN' || $scanResult === 'OUT',
        'result' => $scanResult,
        'message' => $message,
        'student' => [
            'student_no' => $student['student_no'],
            'full_name' => $student['full_name'],
        ],
        'timestamp' => $now,
    ];
}

function get_dashboard_stats(): array
{
    $conn = db();

    $stats = [
        'active_students' => 0,
        'present_today' => 0,
        'checked_out_today' => 0,
        'unknown_scans_today' => 0,
        'manual_seconds' => MANUAL_ENTRY_SECONDS,
        'rfid_seconds' => RFID_ENTRY_SECONDS,
        'time_reduction_percent' => 0,
    ];

    $queries = [
        'active_students' => 'SELECT COUNT(*) AS total FROM students WHERE is_active = 1',
        'present_today' => "SELECT COUNT(*) AS total FROM attendance_records WHERE attendance_date = CURDATE() AND check_in IS NOT NULL",
        'checked_out_today' => "SELECT COUNT(*) AS total FROM attendance_records WHERE attendance_date = CURDATE() AND check_out IS NOT NULL",
        'unknown_scans_today' => "SELECT COUNT(*) AS total FROM scan_logs WHERE DATE(scan_time) = CURDATE() AND scan_result IN ('UNKNOWN', 'DENIED')",
    ];

    foreach ($queries as $key => $sql) {
        $result = mysqli_query($conn, $sql);

        if ($result !== false) {
            $row = mysqli_fetch_assoc($result);
            $stats[$key] = (int) ($row['total'] ?? 0);
            mysqli_free_result($result);
        }
    }

    if (MANUAL_ENTRY_SECONDS > 0) {
        $stats['time_reduction_percent'] = (int) round(((MANUAL_ENTRY_SECONDS - RFID_ENTRY_SECONDS) / MANUAL_ENTRY_SECONDS) * 100);
    }

    return $stats;
}

function get_recent_scans(int $limit = 15): array
{
    $conn = db();
    $safeLimit = max(1, min($limit, 100));

    $sql = "SELECT
                sl.scan_time,
                sl.scan_result,
                sl.normalized_uid,
                sl.note,
                s.student_no,
                s.full_name
            FROM scan_logs sl
            LEFT JOIN students s ON s.id = sl.student_id
            ORDER BY sl.scan_time DESC
            LIMIT ?";

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt === false) {
        return [];
    }

    mysqli_stmt_bind_param($stmt, 'i', $safeLimit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];

    if ($result) {
        mysqli_free_result($result);
    }

    mysqli_stmt_close($stmt);

    return $rows;
}

function get_attendance_report(string $fromDate, string $toDate, string $search = '', string $lateCutoff = LATE_CUTOFF_TIME): array
{
    $conn = db();
    $search = trim($search);
    $like = '%' . $search . '%';

    $sql = "SELECT
                CASE
                    WHEN ar.check_in IS NULL THEN 'ABSENT'
                    WHEN TIME(ar.check_in) > ? THEN 'LATE'
                    ELSE 'PRESENT'
                END AS attendance_tag,
                ar.attendance_date,
                s.student_no,
                s.full_name,
                s.grade_level,
                s.section_name,
                ar.check_in,
                ar.check_out,
                IF(
                    ar.check_in IS NOT NULL AND ar.check_out IS NOT NULL,
                    TIMESTAMPDIFF(MINUTE, ar.check_in, ar.check_out),
                    NULL
                ) AS minutes_in_school
            FROM attendance_records ar
            INNER JOIN students s ON s.id = ar.student_id
            WHERE ar.attendance_date BETWEEN ? AND ?
              AND (? = '' OR s.full_name LIKE ? OR s.student_no LIKE ? OR s.section_name LIKE ?)
            ORDER BY ar.attendance_date DESC, s.full_name ASC";

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt === false) {
        return [];
    }

    mysqli_stmt_bind_param($stmt, 'sssssss', $lateCutoff, $fromDate, $toDate, $search, $like, $like, $like);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];

    if ($result) {
        mysqli_free_result($result);
    }

    mysqli_stmt_close($stmt);

    return $rows;
}

function get_daily_attendance_summary(string $attendanceDate, string $lateCutoff = LATE_CUTOFF_TIME): array
{
    $conn = db();

    $sql = "SELECT
                s.student_no,
                s.full_name,
                s.grade_level,
                s.section_name,
                ar.check_in,
                ar.check_out,
                IF(
                    ar.check_in IS NOT NULL AND ar.check_out IS NOT NULL,
                    TIMESTAMPDIFF(MINUTE, ar.check_in, ar.check_out),
                    NULL
                ) AS minutes_in_school,
                CASE
                    WHEN ar.check_in IS NULL THEN 'ABSENT'
                    WHEN TIME(ar.check_in) > ? THEN 'LATE'
                    ELSE 'PRESENT'
                END AS attendance_tag
            FROM students s
            LEFT JOIN attendance_records ar ON ar.student_id = s.id AND ar.attendance_date = ?
            WHERE s.is_active = 1
            ORDER BY s.full_name ASC";

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt === false) {
        return [];
    }

    mysqli_stmt_bind_param($stmt, 'ss', $lateCutoff, $attendanceDate);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];

    if ($result) {
        mysqli_free_result($result);
    }

    mysqli_stmt_close($stmt);

    return $rows;
}

function get_daily_attendance_totals(array $rows): array
{
    $totals = [
        'total' => count($rows),
        'present' => 0,
        'late' => 0,
        'absent' => 0,
    ];

    foreach ($rows as $row) {
        $tag = strtoupper((string) ($row['attendance_tag'] ?? 'ABSENT'));

        if ($tag === 'LATE') {
            $totals['late']++;
            continue;
        }

        if ($tag === 'PRESENT') {
            $totals['present']++;
            continue;
        }

        $totals['absent']++;
    }

    return $totals;
}
