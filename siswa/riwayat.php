<?php
session_start();
require_once '../config/database.php';

// Pastikan hanya siswa yang bisa mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login");
    exit;
}

$user_id = $_SESSION['user_id'];
$stmt_student = $pdo->prepare("SELECT id, name FROM students WHERE user_id = ?");
$stmt_student->execute([$user_id]);
$student = $stmt_student->fetch();

if (!$student) {
    die("Data siswa tidak ditemukan.");
}

$student_id = $student['id'];

// Ambil Riwayat Kehadiran Pribadi Siswa
$stmt_attendance = $pdo->prepare("SELECT * FROM attendance WHERE student_id = ? ORDER BY date DESC, time DESC");
$stmt_attendance->execute([$student_id]);
$attendance_logs = $stmt_attendance->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Absensi - Portal Siswa</title>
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
        
        /* Data Panel & Table */
        .data-panel { background: white; padding: 30px; border-radius: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .panel-header { margin-bottom: 25px; border-bottom: 1px solid var(--border); padding-bottom: 15px; }
        .panel-header h3 { font-size: 18px; font-weight: 700; color: var(--dark); display: flex; align-items: center; gap: 10px; }
        .panel-header h3 i { color: var(--primary); }
        .panel-header p { font-size: 14px; color: var(--gray); margin-top: 5px; margin-left: 28px; }
        
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; white-space: nowrap; }
        th { padding: 16px; background: var(--bg-light); color: var(--gray); font-weight: 600; font-size: 14px; border-bottom: 2px solid var(--border); }
        td { padding: 16px; border-bottom: 1px solid var(--border); font-size: 15px; transition: background 0.2s; }
        tbody tr:hover td { background: var(--bg-light); }
        
        /* Badge Status (Premium UI) */
        .badge { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 30px; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .badge.hadir { background: var(--success-light); color: #065f46; }
        .badge.sakit { background: var(--warning-light); color: #92400e; }
        .badge.izin { background: #e0f2fe; color: #0369a1; }
        .badge.alpa { background: var(--danger-light); color: #991b1b; }

        /* Mobile Overlay */
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 999; opacity: 0; transition: opacity 0.3s; }

        /* Responsif (Mobile & Tablet) */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 20px; }
            .btn-menu { display: block; }
            .sidebar-overlay.active { display: block; opacity: 1; }
            .navbar h2 { font-size: 18px; }
            .user-profile span { display: none; } /* Sembunyikan teks nama di HP agar rapi */
        }
    </style>
</head>
<body>
    <!-- Mobile Overlay -->
    <div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <img src="../logo.jpg" alt="Logo" class="brand-logo-img"> <span>Portal Siswa</span>
        </div>
        <ul class="sidebar-menu">
            <li><a href="index.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a></li>
            <li><a href="riwayat.php" class="active"><i class="fa-solid fa-calendar-check"></i> <span>Riwayat Absen</span></a></li>
            <li><a href="pengaturan.php"><i class="fa-solid fa-gear"></i> <span>Pengaturan</span></a></li>
            <li style="margin-top: 20px;"><a href="../logout.php" style="color: #f87171;"><i class="fa-solid fa-right-from-bracket"></i> <span>Keluar</span></a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <div class="navbar">
            <div class="navbar-left">
                <button class="btn-menu" onclick="toggleSidebar()">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h2>Jurnal Absensi</h2>
            </div>
            <div class="user-profile">
                <i class="fa-solid fa-circle-user"></i>
                <span><?= htmlspecialchars($student['name']) ?></span>
            </div>
        </div>

        <div class="data-panel">
            <div class="panel-header">
                <h3><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Kehadiran Pribadi</h3>
                <p>Rekapitulasi seluruh aktivitas absensi Anda di sekolah.</p>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tanggal Kehadiran</th>
                            <th>Jam Absen Masuk</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($attendance_logs)): ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: var(--gray); padding: 40px 20px;">
                                    <i class="fa-solid fa-calendar-xmark" style="font-size: 36px; color: #cbd5e1; margin-bottom: 12px; display: block;"></i>
                                    Anda belum memiliki riwayat rekaman absensi di sistem.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach($attendance_logs as $log): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= date('d M Y', strtotime($log['date'])) ?></strong></td>
                                    <td><i class="fa-regular fa-clock" style="color: var(--gray); margin-right: 6px;"></i> <?= htmlspecialchars($log['time']) ?> WIB</td>
                                    <td>
                                        <span class="badge <?= strtolower($log['status']) ?>">
                                            <?php if($log['status'] == 'Hadir') echo '<i class="fa-solid fa-check"></i>'; ?>
                                            <?php if($log['status'] == 'Sakit') echo '<i class="fa-solid fa-pills"></i>'; ?>
                                            <?php if($log['status'] == 'Izin') echo '<i class="fa-solid fa-envelope"></i>'; ?>
                                            <?php if($log['status'] == 'Alpa') echo '<i class="fa-solid fa-xmark"></i>'; ?>
                                            <?= $log['status'] ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Script Interaksi Mobile -->
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }
    </script>
</body>
</html>