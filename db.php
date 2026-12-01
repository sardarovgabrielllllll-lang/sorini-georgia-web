<?php
$host = "localhost";
$user = "root";
$pass = "mysql";
$db   = "sorini_shop";

try {
    $conn = new mysqli($host, $user, $pass, $db);
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1049) {
        // Database does not exist yet; auto-create database & tables
        require_once __DIR__ . '/setup-db.php';
        $conn = new mysqli($host, $user, $pass, $db);
    } else {
        die("Connection failed: " . $e->getMessage());
    }
}

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

define('ADMIN_EMAIL', 'sardarovgabriell@gmail.com');

define('SMTP_USER', 'sardarovgabriell@gmail.com'); // your Gmail address
define('SMTP_PASS', 'ixwm ixjr nymd vxef');         // ← Gmail App Password (16 chars)
?>