<?php
require '../config/database.php';
date_default_timezone_set('Asia/Jakarta');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $qr_token = isset($_POST['qr_token']) ? trim($_POST['qr_token']) : '';
    $nis = isset($_POST['nis']) ? trim($_POST['nis']) : '';

    $student = null;

    if ($nis !== '') {
        // Cari siswa berdasarkan NIS
        $stmt = $pdo->prepare("SELECT id, name FROM students WHERE nis = ? LIMIT 1");
        $stmt->execute([$nis]);
        $student = $stmt->fetch();
    } elseif ($qr_token !== '') {
        // Cari siswa berdasarkan QR Token (atau NIS jika token ternyata berisi NIS)
        $stmt = $pdo->prepare("SELECT id, name FROM students WHERE qr_token = ? OR nis = ? LIMIT 1");
        $stmt->execute([$qr_token, $qr_token]);
        $student = $stmt->fetch();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Data QR Code atau NIS kosong.']);
        exit;
    }

    if ($student) {
        $student_id = $student['id'];
        $date = date('Y-m-d');
        $time = date('H:i:s');

        // Cek apakah sudah absen hari ini
        $cek_absen = $pdo->prepare("SELECT id FROM attendance WHERE student_id = ? AND date = ?");
        $cek_absen->execute([$student_id, $date]);

        if ($cek_absen->rowCount() > 0) {
            echo json_encode(['status' => 'error', 'message' => 'Siswa sudah melakukan absensi hari ini.']);
        } else {
            // Masukkan data absen
            $insert = $pdo->prepare("INSERT INTO attendance (student_id, date, time, status) VALUES (?, ?, ?, 'Hadir')");
            $insert->execute([$student_id, $date, $time]);
            echo json_encode(['status' => 'success', 'name' => $student['name']]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'QR Code / NIS tidak valid atau tidak ditemukan.']);
    }
}
?>