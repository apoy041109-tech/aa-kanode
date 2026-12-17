<?php
session_start();
require_once '../config/database.php';

// Pastikan hanya operator yang bisa mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'operator') {
    header("Location: ../login.php");
    exit;
}

// Inisialisasi Filter Pencarian & Kategori
$search_name = isset($_GET['search_name']) ? trim($_GET['search_name']) : '';
$filter_class = isset($_GET['filter_class']) ? trim($_GET['filter_class']) : '';
$filter_month = isset($_GET['filter_month']) ? trim($_GET['filter_month']) : '';
$filter_date = isset($_GET['filter_date']) ? trim($_GET['filter_date']) : '';

// Susun Query SQL dinamis berdasarkan input filter dari operator
$query_sql = "SELECT a.*, s.name, s.class, s.nis FROM attendance a JOIN students s ON a.student_id = s.id WHERE 1=1";
$params = [];

if (!empty($search_name)) {
    $query_sql .= " AND s.name LIKE ?";
    $params[] = '%' . $search_name . '%';
}
if (!empty($filter_class)) {
    $query_sql .= " AND s.class = ?";
    $params[] = $filter_class;
}
if (!empty($filter_date)) {
    $query_sql .= " AND a.date = ?";
    $params[] = $filter_date;
} elseif (!empty($filter_month) && preg_match('/^\d{4}-\d{2}$/', $filter_month)) {
    $query_sql .= " AND a.date LIKE ?";
    $params[] = $filter_month . '%';
}

// Urutkan dari absensi terbaru
$query_sql .= " ORDER BY a.date DESC, a.time DESC";
$stmt = $pdo->prepare($query_sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

// Ambil list unik nama kelas dari database untuk opsi dropdown
$classes = $pdo->query("SELECT DISTINCT class FROM students ORDER BY class ASC")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Absensi - Operator Panel</title>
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
        
        /* Sidebar Styles (Sama dengan Index) */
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
        
        /* Filter Panel */
        .filter-panel { background: white; padding: 24px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 30px; }
        .filter-panel h3 { font-size: 16px; margin-bottom: 15px; color: var(--dark); }
        .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 16px; align-items: flex-end; }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group label { font-size: 13px; font-weight: 600; color: var(--gray); }
        .form-group input, .form-group select { padding: 10px 14px; border: 2px solid var(--border); border-radius: 8px; font-size: 14px; color: var(--dark-secondary); outline: none; transition: border-color 0.2s; background: var(--bg-light); }
        .form-group input:focus, .form-group select:focus { border-color: var(--primary); background: #fff; }
        
        /* Buttons */
        .btn-filter { padding: 11px 20px; background: var(--primary); color: white; border: none; border-radius: 8px; font-weight: 700; cursor: pointer; font-size: 14px; transition: background 0.2s; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-filter:hover { background: var(--primary-hover); }
        .btn-print { padding: 11px 20px; background: var(--success); color: white; border: none; border-radius: 8px; font-weight: 700; cursor: pointer; font-size: 14px; transition: background 0.2s; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-print:hover { background: #059669; }
        
        /* Data Panel & Table */
        .data-panel { background: white; padding: 30px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .print-header { display: none; text-align: center; margin-bottom: 20px; }
        .print-header h1 { font-size: 24px; margin-bottom: 5px; text-transform: uppercase; }
        .print-header p { font-size: 14px; color: var(--gray); }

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
        }

        /* PERATURAN KHUSUS UNTUK PRINT (Mencetak PDF/Kertas) */
        @media print {
            .sidebar, .filter-panel, .navbar, .sidebar-overlay { display: none !important; }
            .main-content { margin-left: 0 !important; width: 100% !important; padding: 0 !important; }
            body { background: white; }
            .print-header { display: block !important; }
            .data-panel { box-shadow: none !important; padding: 0 !important; }
            th, td { padding: 12px !important; font-size: 12px !important; border-bottom: 1px solid #000 !important; white-space: normal; }
            th { background: #f0f0f0 !important; color: #000 !important; -webkit-print-color-adjust: exact; }
            .badge { border: 1px solid #000; background: transparent !important; color: #000 !important; padding: 2px 6px; border-radius: 4px; }
            .badge i { display: none; }
        }
    </style>
</head>
<body>
    <!-- Mobile Overlay -->
    <div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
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
            <li><a href="input_absen.php"><i class="fa-solid fa-clipboard-user"></i> <span>Input Manual</span></a></li>
            <li><a href="laporan.php" class="active"><i class="fa-solid fa-file-lines"></i> <span>Laporan Absensi</span></a></li>
            <li style="margin-top: 20px;"><a href="../logout.php" style="color: #f87171;"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a></li>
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
                <h2>Rekapitulasi Absensi</h2>
            </div>
            <div class="user-profile">
                <i class="fa-solid fa-circle-user"></i>
                <span>Operator</span>
            </div>
        </div>

        <!-- Filter Panel -->
        <div class="filter-panel">
            <h3><i class="fa-solid fa-filter" style="color: var(--primary); margin-right: 8px;"></i> Saring Data Laporan</h3>
            <form method="GET" action="">
                <div class="filter-grid">
                    <div class="form-group">
                        <label for="search_name">Pencarian Nama</label>
                        <input type="text" id="search_name" name="search_name" value="<?= htmlspecialchars($search_name) ?>" placeholder="Ketik nama siswa...">
                    </div>
                    <div class="form-group">
                        <label for="filter_class">Berdasarkan Kelas</label>
                        <select id="filter_class" name="filter_class">
                            <option value="">-- Semua Kelas --</option>
                            <?php foreach($classes as $c): ?>
                                <option value="<?= htmlspecialchars($c) ?>" <?= $filter_class === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="filter_month">Berdasarkan Bulan</label>
                        <input type="month" id="filter_month" name="filter_month" value="<?= htmlspecialchars($filter_month) ?>">
                    </div>
                    <div class="form-group">
                        <label for="filter_date">Tanggal Spesifik</label>
                        <input type="date" id="filter_date" name="filter_date" value="<?= htmlspecialchars($filter_date) ?>">
                    </div>
                    <button type="submit" class="btn-filter"><i class="fa-solid fa-magnifying-glass"></i> Terapkan Filter</button>
                    <!-- Tombol Print PDF -->
                    <button type="button" class="btn-print" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak / PDF</button>
                </div>
            </form>
        </div>

        <!-- Data Panel -->
        <div class="data-panel">
            <!-- Header khusus saat di-print (Print Mode) -->
            <div class="print-header">
                <h1>Laporan Kehadiran Siswa</h1>
                <p>
                    Dicetak pada: <?= date('d M Y, H:i') ?> | 
                    Parameter: <?= empty($filter_class) && empty($filter_month) && empty($filter_date) ? 'Semua Data Keseluruhan' : 'Data Tersaring' ?>
                </p>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>NIS</th>
                            <th>Nama Lengkap</th>
                            <th>Kelas</th>
                            <th>Tanggal Kehadiran</th>
                            <th>Jam Masuk</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($reports)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: var(--gray); padding: 30px;">
                                    <i class="fa-solid fa-folder-open" style="font-size: 32px; color: #cbd5e1; margin-bottom: 10px; display: block;"></i>
                                    Tidak ditemukan data absensi yang sesuai dengan filter Anda.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach($reports as $row): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><span style="font-family: monospace; font-weight: 600; color: var(--gray);"><?= htmlspecialchars($row['nis']) ?></span></td>
                                    <td><strong><?= htmlspecialchars($row['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($row['class']) ?></td>
                                    <td><?= date('d M Y', strtotime($row['date'])) ?></td>
                                    <td><i class="fa-regular fa-clock" style="color: var(--gray); margin-right: 4px;"></i> <?= htmlspecialchars($row['time']) ?></td>
                                    <td>
                                        <span class="badge <?= strtolower(htmlspecialchars($row['status'])) ?>">
                                            <?php if($row['status'] == 'Hadir') echo '<i class="fa-solid fa-check"></i>'; ?>
                                            <?php if($row['status'] == 'Sakit') echo '<i class="fa-solid fa-pills"></i>'; ?>
                                            <?php if($row['status'] == 'Izin') echo '<i class="fa-solid fa-envelope"></i>'; ?>
                                            <?= htmlspecialchars($row['status']) ?>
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