<?php
$host = 'sql307.infinityfree.com'; // seuaikan dengan nama host
$dbname = 'if0_43676139_db_absen'; // Sesuaikan dengan nama database
$user = 'if0_43676139';         // Sesuaikan dengan user
$pass = 'BaksoMamah';             // Sesuaikan dengan password 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}
?>