<?php
/**
 * NagarSewa
 * Database Connection
 */

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'nagarsewa_db');

try {
    $conn = new mysqli(
        DB_HOST,
        DB_USER,
        DB_PASS,
        DB_NAME
    );

    $conn->set_charset('utf8mb4');

} catch (mysqli_sql_exception $e) {

    error_log('NagarSewa Database Error: ' . $e->getMessage());

    http_response_code(500);

    exit('Unable to connect to the database. Please check the configuration.');
}