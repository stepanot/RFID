<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

function request_remote_ip(): string
{
    $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));

    return $ip === '' ? 'UNKNOWN' : $ip;
}

function is_private_network_ip(string $ip): bool
{
    if ($ip === '' || strtoupper($ip) === 'UNKNOWN') {
        return false;
    }

    if ($ip === '127.0.0.1' || $ip === '::1') {
        return true;
    }

    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $parts = explode('.', $ip);

        if (count($parts) !== 4) {
            return false;
        }

        $first = (int) $parts[0];
        $second = (int) $parts[1];

        if ($first === 10) {
            return true;
        }

        if ($first === 172 && $second >= 16 && $second <= 31) {
            return true;
        }

        if ($first === 192 && $second === 168) {
            return true;
        }

        if ($first === 100 && $second >= 64 && $second <= 127) {
            return true;
        }

        return false;
    }

    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $lowerIp = strtolower($ip);

        return str_starts_with($lowerIp, 'fc')
            || str_starts_with($lowerIp, 'fd')
            || str_starts_with($lowerIp, 'fe8')
            || str_starts_with($lowerIp, 'fe9')
            || str_starts_with($lowerIp, 'fea')
            || str_starts_with($lowerIp, 'feb');
    }

    return false;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response([
        'ok' => false,
        'result' => 'DENIED',
        'message' => 'Only POST is allowed.'
    ], 405);
}

$payload = request_json_body();
$isEsp32Payload = array_key_exists('rfid', $payload) || isset($_POST['rfid']);

$uid = (string) ($payload['uid'] ?? $payload['rfid'] ?? $_POST['uid'] ?? $_POST['rfid'] ?? '');
$source = (string) ($payload['source'] ?? $_POST['source'] ?? ($isEsp32Payload ? 'ESP32_RFID' : 'RFID_DEVICE'));
$deviceToken = (string) ($payload['device_token'] ?? $_POST['device_token'] ?? '');
$csrf = (string) ($payload['csrf_token'] ?? $_POST['csrf_token'] ?? '');
$remoteIp = request_remote_ip();

$authorizedBySession = false;

if (is_logged_in()) {
    if (!csrf_check($csrf)) {
        json_response([
            'ok' => false,
            'result' => 'DENIED',
            'message' => 'CSRF validation failed.'
        ], 419);
    }

    $authorizedBySession = true;
}

$authorizedByDevice = $deviceToken !== '' && hash_equals(RFID_DEVICE_TOKEN, $deviceToken);
$authorizedByPrivateEsp32 = $isEsp32Payload
    && ALLOW_PRIVATE_ESP32_NO_TOKEN
    && is_private_network_ip($remoteIp);

if (!$authorizedBySession && !$authorizedByDevice && !$authorizedByPrivateEsp32) {
    $deniedReason = 'Unauthorized scan attempt from IP ' . $remoteIp . '.';

    if ($isEsp32Payload && !ALLOW_PRIVATE_ESP32_NO_TOKEN) {
        $deniedReason .= ' Enable ALLOW_PRIVATE_ESP32_NO_TOKEN or send device_token.';
    }

    log_scan_event(null, trim($uid), normalize_uid($uid), 'DENIED', sanitize_source($source), $deniedReason);

    json_response([
        'ok' => false,
        'result' => 'DENIED',
        'message' => 'Unauthorized scanner request.'
    ], 401);
}

$response = record_scan($uid, $source);
$statusCode = $response['ok'] ? 200 : 422;

if (($response['result'] ?? '') === 'DUPLICATE') {
    $statusCode = 200;
}

if ($isEsp32Payload) {
    $response['compat'] = [
        'mode' => 'esp32_payload',
        'accepted_via' => $authorizedByDevice
            ? 'device_token'
            : ($authorizedBySession ? 'session' : 'private_network'),
        'device_timestamp' => (string) ($payload['timestamp'] ?? $_POST['timestamp'] ?? ''),
        'device_status' => (string) ($payload['status'] ?? $_POST['status'] ?? ''),
        'device_minutes_late' => (int) ($payload['minutes_late'] ?? $_POST['minutes_late'] ?? 0),
        'device_subject' => (string) ($payload['subject'] ?? $_POST['subject'] ?? ''),
    ];
}

json_response($response, $statusCode);
