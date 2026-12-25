<?php
session_start();
define('ROOT', dirname(__DIR__));
$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$baseDirectory = basename($scriptDirectory) === 'pages' ? dirname($scriptDirectory) : $scriptDirectory;
define('BASE', rtrim(str_replace('\\', '/', $baseDirectory), '/.'));
require_once ROOT . '/includes/functions.php';
try {
    require_once ROOT . '/config/db.php';
} catch (mysqli_sql_exception $e) {
    http_response_code(503);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Database unavailable</title>';
    echo '<h1>Database unavailable</h1><p>Start MySQL in XAMPP and import database/quickcommerce.sql. ';
    echo 'Check the settings in config/db.php if your installation uses different credentials.</p></html>';
    exit;
}
require_once ROOT . '/includes/modules.php';
require_once ROOT . '/includes/orders.php';
