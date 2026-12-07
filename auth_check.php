<?php
/* Member 2 - Shared security functions.
   Include after db_connect.php.
   Everyone uses the same session details.
   Guests are not logged in.
   Use require_login() for pages that need login.
   Use require_role('admin') for admin-only pages.
*/                                                

const SESSION_TIMEOUT = 1800; // 30 minutes of inactivity

function start_secure_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true,
        'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])
    ]);
    session_start();
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['timed_out'] = true;
    }
    $_SESSION['last_activity'] = time();
}

/* Output escaping against XSS: echo h($value); */
if (!function_exists('h')) {
    function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

function current_role(): string { return $_SESSION['role'] ?? 'guest'; }
function is_logged_in(): bool   { return isset($_SESSION['account_id']); }
function is_guest(): bool { return !is_logged_in(); }

function require_login(): void {
    if (!is_logged_in()) { header('Location: login.php'); exit; }
}
function require_role(string $role): void {
    require_login();
    if (current_role() !== $role) {
        http_response_code(403);
        exit('Access denied. You do not have permission to view this page.');
    }
}

/* CSRF protection for forms */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_verify(string $t): bool {
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}
