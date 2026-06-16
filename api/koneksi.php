<?php
// api/koneksi.php

$host = 'localhost';
$user = 'root';
$pass = ''; // Default XAMPP password is empty
$db   = 'db_digital_sanctuary';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die(json_encode([
        'status' => 'error',
        'message' => 'Koneksi database gagal: ' . $conn->connect_error
    ]));
}

// Set charset to utf8
$conn->set_charset("utf8");
?>
