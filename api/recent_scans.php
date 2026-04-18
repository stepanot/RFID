<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_logged_in()) {
    json_response([
        'ok' => false,
        'message' => 'Unauthorized access.'
    ], 401);
}

$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 12;
$scans = get_recent_scans($limit);

json_response([
    'ok' => true,
    'scans' => $scans,
    'generated_at' => date('Y-m-d H:i:s'),
]);
