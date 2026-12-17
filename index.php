<?php
session_start();
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'operator') {
        header("Location: operator/index.php");
    } elseif ($_SESSION['role'] === 'walikelas') {
        header("Location: walikelas/index.php");
    } else {
        header("Location: siswa/index.php");
    }
    exit;
}
header("Location: login.php");
exit;
?>