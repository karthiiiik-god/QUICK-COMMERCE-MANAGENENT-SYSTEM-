<?php
// XAMPP defaults. Environment variables can override these for another installation.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(
    getenv('QC_DB_HOST') ?: '127.0.0.1',
    getenv('QC_DB_USER') ?: 'root',
    getenv('QC_DB_PASSWORD') ?: '',
    getenv('QC_DB_NAME') ?: 'quickcommerce',
    (int) (getenv('QC_DB_PORT') ?: 3306)
);
$db->set_charset('utf8mb4');
