<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Local XAMPP configuration (replace with hosting provider credentials upon deployment)
$host     = 'localhost';
$username = 'root';
$password = '';
$dbname   = 'ebook_store_db';

try {
    $conn = new mysqli($host, $username, $password, $dbname);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+08:00'");
} catch (mysqli_sql_exception $e) {
    die("Database connection failed. Please try again later.");
}
?>