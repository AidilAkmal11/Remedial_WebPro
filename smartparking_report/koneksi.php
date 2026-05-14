<?php
// koneksi.php - Koneksi database MySQL

$host     = 'localhost';
$port     =  '3307';
$dbname   = 'smartparking_report';
$username = 'root';
$password = '';

$conn = new mysqli($host, $username, $password, $dbname, $port);

if ($conn->connect_error) {
    die("<div style='color:red;padding:20px;'>Koneksi database gagal: " . $conn->connect_error . "</div>");
}

$conn->set_charset('utf8mb4');
?>
