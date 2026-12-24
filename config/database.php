<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "asisten_pemkab"; // Harus sama persis dengan yang diimpor di phpMyAdmin

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>