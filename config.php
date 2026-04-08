<?php
// config.php
$host = "localhost";
$user = "root";
$pass = ""; // Kosongkan untuk default XAMPP
$db   = "ecommerce_nur_enh";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Mulai session jika belum aktif
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>