<?php
/**
 * NagarSewa
 * Application Configuration
 */

define('APP_NAME', 'NagarSewa');
define('APP_URL', 'http://localhost/NagarSewa');
define('APP_VERSION', '1.0.0');

define('MUNICIPALITY_NAME', 'Godawari Municipality');
define('MUNICIPALITY_DISTRICT', 'Lalitpur');
define('MUNICIPALITY_PROVINCE', 'Bagmati Province');
define('MUNICIPALITY_COUNTRY', 'Nepal');

date_default_timezone_set('Asia/Kathmandu');

if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/NagarSewa',
        'domain' => '',
        'secure' => !empty($_SERVER['HTTPS']) &&
                    $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}