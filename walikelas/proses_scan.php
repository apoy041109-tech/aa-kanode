<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

date_default_timezone_set('Asia/Jakarta');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['qr_token'])) {
    $qr_token = trim($_POST['qr_token']);
    $user_id = $_SESSION['user_id'];
    
    // 1. Ambil data kelas yang dipegang oleh Wali Kelas ini
    $stmt_wk = $pdo->prepare("SELECT class_handled FROM walikelas WHERE user_id = ?");
    $stmt_wk->execute([$user_id]);
    $wk = $stmt_wk->fetch();
    $class_handled = $wk['class_handled'];
    
    // 2. Cari data siswa berdasarkan QR Code
    $stmt_student = $pdo->prepare("SELECT id, name, class FROM students WHERE qr_token = ?");
    $stmt_student->execute([$qr_token]);
    $student = $stmt_student->fetch();
    
    if ($student) {
        // FITUR CERDAS: Tolak jika siswa bukan dari kelas yang dipegang Wali Kelas ini
        if ($student['class'] !== $class_handled) {
            echo json_encode([
                'status' => 'cross_class',
                'message' => "Siswa ini dari kelas {$student['class']}, bukan anak didik Anda (Kelas $class_handled)."
            ]);
            exit;
        }

        $student_id = $student['id'];
        $today = date('Y-m-d');
        $current_time = date('H:i:s');
        
        // Cek absen ganda
        $stmt_check = $pdo->prepare("SELECT id FROM attendance WHERE student_id = ? AND date = ?");
        $stmt_check->execute([$student_id, $today]);
        
        if ($stmt_check->rowCount() > 0) {
            echo json_encode([
                'status' => 'already',
                'name' => $student['name'],
                'class' => $student['class']
            ]);
        } else {
            // Masukkan absen
            $stmt_insert = $pdo->prepare("INSERT INTO attendance (student_id, date, time, status) VALUES (?, ?, ?, 'Hadir')");
            $stmt_insert->execute([$student_id, $today, $current_time]);
            
            echo json_encode([
                'status' => 'success',
                'name' => $student['name'],
                'class' => $student['class']
            ]);
        }
    } else {
        echo json_encode([
            'status' => 'invalid',
            'message' => 'Kode QR tidak dikenali atau siswa tidak terdaftar.'
        ]);
    }
}
?>