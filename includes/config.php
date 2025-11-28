<?php
// includes/config.php - BACK TO SHALOM USER

define('DB_HOST', 'localhost');
define('DB_NAME', 'qr_attendance_system');
define('DB_USER', 'shalom');
define('DB_PASS', 'G(4xfi[EhySj)@Mi');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("ERROR: Could not connect. " . $e->getMessage());
}
?>