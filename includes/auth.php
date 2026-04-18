<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

function is_logged_in(): bool
{
    if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        return false;
    }

    $lastActivity = $_SESSION['last_activity'] ?? 0;

    if (time() - (int) $lastActivity > SESSION_TIMEOUT_SECONDS) {
        logout_admin();
        return false;
    }

    $_SESSION['last_activity'] = time();
    return true;
}

function login_admin(string $username, string $password): bool
{
    $cleanUsername = trim($username);

    if (!hash_equals(ADMIN_USERNAME, $cleanUsername)) {
        return false;
    }

    if (!password_verify($password, ADMIN_PASSWORD_HASH)) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_username'] = ADMIN_USERNAME;
    $_SESSION['last_activity'] = time();

    return true;
}

function logout_admin(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}

function require_auth(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}
