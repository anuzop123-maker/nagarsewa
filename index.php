<?php
/**
 * NagarSewa
 * Main Application Entry Point
 */

require_once __DIR__ . '/includes/auth.php';

if (
    !empty($_SESSION['user_id']) &&
    !empty($_SESSION['role'])
) {
    redirectByRole();
}

header('Location: ' . APP_URL . '/login.php');
exit;