<?php
declare(strict_types=1);

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_out(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
    }
}

function get_client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return is_string($ip) ? $ip : '';
}

function admin_cookie_value(array $config): string
{
    $admin = $config['admin'] ?? [];
    $pwd = (string)($admin['password'] ?? '');
    // Cookie token is a deterministic HMAC of the password so we don't store plaintext.
    return hash_hmac('sha256', 'dingo_admin_v1', $pwd);
}

function is_admin(array $config): bool
{
    $admin = $config['admin'] ?? [];
    $cookieName = (string)($admin['cookie_name'] ?? 'dingo_admin');
    $cookie = $_COOKIE[$cookieName] ?? '';
    if (!is_string($cookie) || $cookie === '') return false;
    return hash_equals(admin_cookie_value($config), $cookie);
}

function admin_login(array $config, string $password): bool
{
    $admin = $config['admin'] ?? [];
    $expected = (string)($admin['password'] ?? '');
    if (!hash_equals($expected, $password)) {
        return false;
    }
    $cookieName = (string)($admin['cookie_name'] ?? 'dingo_admin');
    $ttl = (int)($admin['session_ttl_seconds'] ?? 28800);
    setcookie($cookieName, admin_cookie_value($config), [
        'expires' => time() + max(60, $ttl),
        'path' => '/pro',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => false, // set true when using HTTPS
    ]);
    return true;
}

function admin_logout(array $config): void
{
    $admin = $config['admin'] ?? [];
    $cookieName = (string)($admin['cookie_name'] ?? 'dingo_admin');
    setcookie($cookieName, '', [
        'expires' => time() - 3600,
        'path' => '/pro',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => false,
    ]);
}

