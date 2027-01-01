<?php
/**
 * NagarSewa
 * Secure User Logout
 */

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid security token. Please refresh and try again.');
}

clearUserSession();

header('Location: ' . APP_URL . '/login.php');
exit;