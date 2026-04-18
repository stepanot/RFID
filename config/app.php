<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Manila');

define('APP_NAME', 'Smart RFID Attendance');
define('APP_URL', 'http://localhost/Smart');

define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'smart_attendance');

define('RFID_DEVICE_TOKEN', 'CHANGE_THIS_TO_A_LONG_RANDOM_DEVICE_TOKEN');
define('ALLOW_PRIVATE_ESP32_NO_TOKEN', true);
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD_HASH', '$2y$10$sAP823k1NV9eBy8xF31MO.T.NWulwcZdukAhftrlv9/H2FJi06Z/.');
define('SESSION_TIMEOUT_SECONDS', 60 * 60 * 8);

define('MANUAL_ENTRY_SECONDS', 25);
define('RFID_ENTRY_SECONDS', 4);
define('LATE_CUTOFF_TIME', '08:15:00');
