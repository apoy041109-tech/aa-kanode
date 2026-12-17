<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'operator') {
    header("Location: ../login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: data_siswa.php");
    exit;
}

// Ambil data siswa
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    header("Location: data_siswa.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nis   = trim($_POST['nis'] ?? '');
    $name  = trim($_POST['name'] ?? '');
    $class = trim($_POST['class'] ?? '');

    if ($nis === '' || $name === '' || $class === '') {
        $error = 'NIS, Nama Lengkap, dan Kelas wajib diisi.';
    } else {
        // UPDATE biodata sekaligus menyamakan qr_token dengan NIS baru
        $update = $pdo->prepare("UPDATE students SET nis = ?, qr_token = ?, name = ?, class = ? WHERE id = ?");
        $update->execute([$nis, $nis, $name, $class, $id]);

        header("Location: data_siswa.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Biodata Siswa</title>
    <link rel="icon" type="image/jpg" href="../logo.jpg">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        body { background: #f8fafc; color: #1e293b; padding: 32px 16px; display: flex; justify-content: center; }
        .card { background: #fff; width: 100%; max-width: 520px; padding: 28px; border-radius: 14px; box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
        h2 { font-size: 20px; margin-bottom: 6px; color: #0f172a; }
        .sub { font-size: 13px; color: #64748b; margin-bottom: 20px; }
        .alert { background: #fee2e2; color: #991b1b; padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .form-group { margin-bottom: 16px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #334155; }
        input { width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 14px; }
        input:focus { outline: none; border-color: #3b82f6; }
        .actions { display: flex; gap: 10px; margin-top: 20px; }
        .btn-save { background: #2563eb; color: #fff; border: none; padding: 11px 18px; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .btn-save:hover { background: #1d4ed8; }
        .btn-cancel { background: #e2e8f0; color: #334155; text-decoration: none; padding: 11px 16px; border-radius: 8px; font-weight: 600; display: inline-flex; align-items: center; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Edit Biodata Siswa</h2>
        <p class="sub">Data QR Code siswa akan diperbarui mengikuti NIS baru.</p>

        <?php if ($error !== ''): ?>
            <div class="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="nis">NIS (Username)</label>
                <input type="text" id="nis" name="nis" value="<?= htmlspecialchars($_POST['nis'] ?? $student['nis']) ?>" required>
            </div>
            <div class="form-group">
                <label for="name">Nama Lengkap</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($_POST['name'] ?? $student['name']) ?>" required>
            </div>
            <div class="form-group">
                <label for="class">Kelas</label>
                <input type="text" id="class" name="class" value="<?= htmlspecialchars($_POST['class'] ?? $student['class']) ?>" required>
            </div>
            <div class="actions">
                <button type="submit" class="btn-save">Simpan Perubahan</button>
                <a href="data_siswa.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </div>
</body>
</html>