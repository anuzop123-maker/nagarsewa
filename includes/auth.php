<?php
/**
 * NagarSewa
 * Authentication and Security Helpers
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';


/**
 * Safely display HTML values.
 */
function e($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}


/**
 * Generate CSRF security token.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}


/**
 * Verify submitted CSRF token.
 */
function verifyCsrfToken($submittedToken): bool
{
    if (
        !is_string($submittedToken) ||
        empty($_SESSION['csrf_token']) ||
        !is_string($_SESSION['csrf_token'])
    ) {
        return false;
    }

    return hash_equals(
        $_SESSION['csrf_token'],
        $submittedToken
    );
}


/**
 * Clear the current user session.
 */
function clearUserSession(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $cookieParams = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $cookieParams['path'],
                'domain' => $cookieParams['domain'],
                'secure' => $cookieParams['secure'],
                'httponly' => $cookieParams['httponly'],
                'samesite' => $cookieParams['samesite'] ?? 'Lax'
            ]
        );
    }

    session_destroy();
}


/**
 * Require an authenticated and active account.
 */
function requireLogin(): void
{
    global $conn;

    $userId = filter_var(
        $_SESSION['user_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $sessionRole = $_SESSION['role'] ?? '';

    $allowedRoles = [
        'citizen',
        'admin',
        'ward_officer',
        'department_staff'
    ];

    if (
        !$userId ||
        !in_array($sessionRole, $allowedRoles, true)
    ) {
        clearUserSession();

        header('Location: ' . APP_URL . '/login.php');
        exit;
    }

    $stmt = $conn->prepare(
        "SELECT role, status
         FROM users
         WHERE id = ?
         LIMIT 1"
    );

    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $account = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (
        !$account ||
        $account['status'] !== 'active' ||
        $account['role'] !== $sessionRole
    ) {
        clearUserSession();

        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}


/**
 * Restrict access to a specific role.
 */
function requireRole(string $role): void
{
    requireLogin();

    if (($_SESSION['role'] ?? '') !== $role) {
        http_response_code(403);
        exit('Access denied.');
    }
}


/**
 * Redirect users to their respective dashboards.
 */
function redirectByRole(): void
{
    $role = $_SESSION['role'] ?? '';

    $dashboards = [
        'admin' => '/admin/dashboard.php',
        'citizen' => '/citizen/dashboard.php',
        'ward_officer' => '/ward/dashboard.php',
        'department_staff' => '/department/dashboard.php'
    ];

    if (isset($dashboards[$role])) {
        header('Location: ' . APP_URL . $dashboards[$role]);
        exit;
    }

    header('Location: ' . APP_URL . '/login.php');
    exit;
}


/**
 * Record important activities in the audit log.
 */
function logAudit(
    string $action,
    ?string $entityType = null,
    ?int $entityId = null,
    ?string $details = null
): void {
    global $conn;

    $actorId = $_SESSION['user_id'] ?? null;
    $actorId = $actorId ? (int) $actorId : null;

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

    $stmt = $conn->prepare(
        "INSERT INTO audit_logs
        (
            actor_user_id,
            action,
            entity_type,
            entity_id,
            details,
            ip_address
        )
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        'ississ',
        $actorId,
        $action,
        $entityType,
        $entityId,
        $details,
        $ipAddress
    );

    $stmt->execute();
    $stmt->close();
}


/**
 * Send an in-system notification.
 */
function createNotification(
    int $userId,
    string $title,
    string $message
): void {
    global $conn;

    $stmt = $conn->prepare(
        "INSERT INTO notifications
        (user_id, title, message)
        VALUES (?, ?, ?)"
    );

    $stmt->bind_param(
        'iss',
        $userId,
        $title,
        $message
    );

    $stmt->execute();
    $stmt->close();
}