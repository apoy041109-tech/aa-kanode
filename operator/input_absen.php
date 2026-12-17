<?php
// Tampilkan error saat pengembangan
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/database.php';

// Pastikan hanya operator yang bisa mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'operator') {
    header("Location: ../login.php");
    exit;
}

$success = '';
$error = '';

// Jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_POST['student_id'];
    $date = $_POST['date'];
    $status = $_POST['status'];
    $time = date('H:i:s'); // Jam saat input dilakukan

    if (!empty($student_id) && !empty($date) && !empty($status)) {
        try {
            // Cek apakah siswa sudah memiliki data absensi di tanggal tersebut
            $stmt_check = $pdo->prepare("SELECT id FROM attendance WHERE student_id = ? AND date = ?");
            $stmt_check->execute([$student_id, $date]);
            
            if ($stmt_check->rowCount() > 0) {
                // Jika sudah ada (misal: meralat dari Alpa jadi Sakit), lakukan UPDATE
                $stmt_update = $pdo->prepare("UPDATE attendance SET status = ?, time = ? WHERE student_id = ? AND date = ?");
                $stmt_update->execute([$status, $time, $student_id, $date]);
                $success = "Status absensi berhasil <strong>diperbarui</strong> menjadi $status.";
            } else {
                // Jika belum ada, lakukan INSERT baru
                $stmt_insert = $pdo->prepare("INSERT INTO attendance (student_id, date, time, status) VALUES (?, ?, ?, ?)");
                $stmt_insert->execute([$student_id, $date, $time, $status]);
                $success = "Data absensi manual berhasil <strong>ditambahkan</strong> dengan status $status.";
            }
        } catch (PDOException $e) {
            $error = "Terjadi kesalahan database: " . $e->getMessage();
        }
    } else {
        $error = "Semua kolom formulir wajib diisi!";
    }
}

// Ambil data siswa untuk dropdown (Pilihan)
$students = $pdo->query("SELECT id, nis, name, class FROM students ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Absensi Manual - Operator Panel</title>
    <link rel="icon" type="image/jpg" href="../logo.jpg">
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome 6 CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* CSS Reset & Variabel Konsisten */
        :root {
            --primary: #3b82f6; --primary-hover: #2563eb; --primary-light: #eff6ff;
            --success: #10b981; --success-light: #d1fae5;
            --warning: #f59e0b; --warning-light: #fef3c7;
            --danger: #ef4444; --danger-light: #fee2e2;
            --dark: #0f172a; --dark-secondary: #1e293b;
            --gray: #64748b; --bg-light: #f8fafc; --border: #e2e8f0;
        }
        
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        body { background: var(--bg-light); color: var(--dark-secondary); overflow-x: hidden; }
        
        /* Sidebar Styles */
        .sidebar { width: 260px; background: var(--dark); color: #94a3b8; padding: 24px 20px; position: fixed; height: 100vh; top: 0; left: 0; z-index: 1000; transition: transform 0.3s ease; }
        .sidebar-brand { color: white; font-size: 20px; font-weight: 800; margin-bottom: 40px; display: flex; align-items: center; gap: 12px; padding-left: 10px; }
        .sidebar-brand i { color: var(--primary); font-size: 24px; }
        .brand-logo-img { width: 48px; height: 48px; object-fit: cover; border-radius: 6px; }
        .sidebar-menu { list-style: none; }
        .sidebar-menu li { margin-bottom: 8px; }
        .sidebar-menu a { display: flex; align-items: center; gap: 14px; padding: 12px 16px; color: #94a3b8; text-decoration: none; border-radius: 10px; font-weight: 500; transition: all 0.2s ease; }
        .sidebar-menu a i { font-size: 18px; width: 24px; text-align: center; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: var(--dark-secondary); color: white; }
        
        /* Main Content */
        .main-content { margin-left: 260px; padding: 30px 40px; min-height: 100vh; transition: margin-left 0.3s ease; }
        
        /* Navbar */
        .navbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; background: white; padding: 16px 24px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .navbar-left { display: flex; align-items: center; gap: 16px; }
        .navbar h2 { font-size: 20px; font-weight: 700; color: var(--dark); }
        .btn-menu { display: none; background: none; border: none; font-size: 24px; color: var(--dark); cursor: pointer; }
        .user-profile { display: flex; align-items: center; gap: 12px; font-weight: 600; background: var(--bg-light); padding: 8px 16px; border-radius: 30px; }
        .user-profile i { color: var(--primary); font-size: 20px; }
        
        /* Alert Message */
        .alert { padding: 16px; border-radius: 12px; font-size: 14px; margin-bottom: 24px; font-weight: 500; border-left: 4px solid; display: flex; align-items: flex-start; gap: 12px; line-height: 1.5; }
        .alert i { font-size: 18px; margin-top: 2px; }
        .alert.success { background: var(--success-light); border-left-color: var(--success); color: #065f46; }
        .alert.danger { background: var(--danger-light); border-left-color: var(--danger); color: #991b1b; }
        
        /* Form Panel */
        .form-panel { background: white; padding: 35px; border-radius: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); max-width: 600px; }
        .form-panel h3 { font-size: 18px; font-weight: 700; margin-bottom: 25px; color: var(--dark); display: flex; align-items: center; gap: 10px; }
        .form-panel h3 i { color: var(--warning); }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: var(--gray); font-weight: 600; font-size: 14px; }
        .form-group input, .form-group select { width: 100%; padding: 12px 16px; border: 2px solid var(--border); border-radius: 10px; font-size: 15px; color: var(--dark-secondary); transition: all 0.3s ease; background: var(--bg-light); outline: none; }
        .form-group input:focus, .form-group select:focus { border-color: var(--primary); background: white; box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1); }
        
        /* Button */
        .btn-submit { padding: 14px 24px; background: var(--primary); color: white; border: none; border-radius: 10px; font-size: 15px; font-weight: 700; cursor: pointer; transition: all 0.2s ease; width: 100%; display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 10px; }
        .btn-submit:hover { background: var(--primary-hover); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2); }

        /* Info Box */
        .info-box { background: var(--warning-light); padding: 15px; border-radius: 10px; margin-bottom: 25px; font-size: 13px; color: #92400e; display: flex; gap: 10px; align-items: flex-start; line-height: 1.5; }
        .info-box i { font-size: 16px; margin-top: 2px; }

        /* Mobile Overlay */
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 999; opacity: 0; transition: opacity 0.3s; }

        @media(max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 20px; }
            .btn-menu { display: block; }
            .sidebar-overlay.active { display: block; opacity: 1; }
            .navbar h2 { font-size: 18px; }
        }
    </style>
</head>
<body>
    <div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <img src="../logo.jpg" alt="Logo" class="brand-logo-img"> <span>AA KANODE SPENTU</span>
        </div>
        <ul class="sidebar-menu">
            <li><a href="index.php"><i class="fa-solid fa-chart-pie"></i> <span>Dashboard</span></a></li>
            <li><a href="data_siswa.php"><i class="fa-solid fa-users"></i> <span>Data Siswa</span></a></li>
            <li><a href="tambah_walikelas.php"><i class="fa-solid fa-chalkboard-user"></i> Tambah Wali Kelas</a></li>
            <li><a href="tambah_siswa.php"><i class="fa-solid fa-address-card"></i> <span>Tambah Siswa</span></a></li>
            <li><a href="scan.php"><i class="fa-solid fa-camera"></i> <span>Scan QR Code</span></a></li>
            <li><a href="input_absen.php" class="active"><i class="fa-solid fa-clipboard-user"></i> <span>Input Manual</span></a></li>
            <li><a href="laporan.php"><i class="fa-solid fa-file-lines"></i> <span>Laporan Absensi</span></a></li>
            <li style="margin-top: 20px;"><a href="../logout.php" style="color: #f87171;"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="navbar">
            <div class="navbar-left">
                <button class="btn-menu" onclick="toggleSidebar()">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h2>Input Absensi Manual</h2>
            </div>
            <div class="user-profile">
                <i class="fa-solid fa-circle-user"></i>
                <span>Operator</span>
            </div>
        </div>

        <div class="form-panel">
            <h3><i class="fa-solid fa-clipboard-list"></i> Form Ketidakhadiran & Ralat</h3>
            
            <div class="info-box">
                <i class="fa-solid fa-circle-info"></i>
                <p>Gunakan formulir ini untuk mencatat siswa yang tidak dapat hadir (Sakit/Izin/Alpa). Jika siswa sebelumnya sudah tercatat hadir, statusnya akan tertimpa (diralat) dengan inputan baru ini.</p>
            </div>

            <?php if(!empty($success)): ?>
                <div class="alert success">
                    <i class="fa-solid fa-circle-check"></i>
                    <div><?= $success ?></div>
                </div>
            <?php endif; ?>
            
            <?php if(!empty($error)): ?>
                <div class="alert danger">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <div><?= $error ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="student_id">Pilih Siswa</label>
                    <select id="student_id" name="student_id" required>
                        <option value="">-- Pilih Siswa --</option>
                        <?php foreach($students as $s): ?>
                            <option value="<?= $s['id'] ?>">
                                <?= htmlspecialchars($s['name']) ?> - <?= htmlspecialchars($s['class']) ?> (NIS: <?= htmlspecialchars($s['nis']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="date">Tanggal Absensi</label>
                    <input type="date" id="date" name="date" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label for="status">Status Kehadiran</label>
                    <select id="status" name="status" required>
                        <option value="Sakit">Sakit</option>
                        <option value="Izin">Izin</option>
                        <option value="Alpa">Alpa (Tanpa Keterangan)</option>
                        <option value="Hadir">Hadir (Ralat Status)</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-submit">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Status Absensi
                </button>
            </form>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }
    </script>
</body>
</html>