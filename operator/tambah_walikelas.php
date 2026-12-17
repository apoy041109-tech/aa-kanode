<?php
// Tampilkan error saat pengembangan
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/database.php';

// Pastikan hanya operator yang bisa mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'operator') {
    header("Location: ../login");
    exit;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $name = trim($_POST['name']);
    $class_handled = trim($_POST['class_handled']);
    
    // Validasi input tidak boleh kosong
    if(!empty($username) && !empty($password) && !empty($name) && !empty($class_handled)) {
        try {
            // 1. Cek apakah username sudah ada untuk mencegah duplikasi
            $stmt_check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt_check->execute([$username]);
            
            if($stmt_check->rowCount() > 0) {
                $error = 'Gagal: Username <strong>' . htmlspecialchars($username) . '</strong> sudah digunakan, pilih username lain!';
            } else {
                // Mulai transaksi database
                $pdo->beginTransaction();
                
                // 2. Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // 3. Masukkan ke tabel users dengan role walikelas
                $stmt_user = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'walikelas')");
                $stmt_user->execute([$username, $hashed_password]);
                
                // Ambil ID dari user yang baru dibuat
                $user_id = $pdo->lastInsertId();
                
                // 4. Masukkan ke tabel walikelas
                $stmt_wk = $pdo->prepare("INSERT INTO walikelas (user_id, name, class_handled) VALUES (?, ?, ?)");
                $stmt_wk->execute([$user_id, $name, $class_handled]);
                
                // Konfirmasi transaksi berhasil
                $pdo->commit();
                $success = 'Berhasil! Akun Wali Kelas untuk kelas <strong>' . htmlspecialchars($class_handled) . '</strong> atas nama <strong>' . htmlspecialchars($name) . '</strong> telah ditambahkan.';
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Database Error: ' . $e->getMessage();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Sistem Error: ' . $e->getMessage();
        }
    } else {
        $error = 'Perhatian: Semua kolom wajib diisi!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Wali Kelas - Operator Panel</title>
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
        .form-panel { background: white; padding: 35px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); max-width: 600px; }
        .form-panel h3 { font-size: 18px; font-weight: 700; margin-bottom: 25px; color: var(--dark); display: flex; align-items: center; gap: 10px; }
        .form-panel h3 i { color: var(--primary); }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: var(--gray); font-weight: 600; font-size: 14px; }
        .form-group input { width: 100%; padding: 12px 16px; border: 2px solid var(--border); border-radius: 10px; font-size: 15px; color: var(--dark-secondary); transition: all 0.3s ease; background: var(--bg-light); outline: none; }
        .form-group input:focus { border-color: var(--primary); background: white; box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1); }
        
        /* Button */
        .btn-save { padding: 14px 24px; background: var(--primary); color: white; border: none; border-radius: 10px; font-size: 15px; font-weight: 700; cursor: pointer; transition: all 0.2s ease; width: 100%; display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 10px; }
        .btn-save:hover { background: var(--primary-hover); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2); }
        
        /* Info Box */
        .info-box { background: var(--primary-light); padding: 15px; border-radius: 10px; margin-top: 20px; font-size: 13px; color: var(--primary-hover); display: flex; gap: 10px; align-items: flex-start; }
        .info-box i { font-size: 16px; margin-top: 2px; }

        /* Mobile Overlay */
        .sidebar-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 999; opacity: 0; transition: opacity 0.3s; }

        /* Responsif (Mobile & Tablet) */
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
            <li><a href="tambah_walikelas.php" class="active"><i class="fa-solid fa-chalkboard-user"></i> <span>Tambah Wali Kelas</span></a></li>
            <li><a href="tambah_siswa.php"><i class="fa-solid fa-address-card"></i> <span>Tambah Siswa</span></a></li>
            <li><a href="scan.php"><i class="fa-solid fa-camera"></i> <span>Scan QR Code</span></a></li>
            <li><a href="input_absen.php"><i class="fa-solid fa-clipboard-user"></i> <span>Input Manual</span></a></li>
            <li><a href="laporan.php"><i class="fa-solid fa-file-lines"></i> <span>Laporan Absensi</span></a></li>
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
                <h2>Manajemen Wali Kelas</h2>
            </div>
            <div class="user-profile">
                <i class="fa-solid fa-circle-user"></i>
                <span>Operator</span>
            </div>
        </div>

        <div class="form-panel">
            <h3><i class="fa-solid fa-chalkboard-user"></i> Buat Akun Wali Kelas Baru</h3>
            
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
                    <label for="name">Nama Guru / Wali Kelas</label>
                    <input type="text" id="name" name="name" placeholder="Contoh: Ali Supriadi, S.Pd" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="class_handled">Kelas yang Dipegang</label>
                    <input type="text" id="class_handled" name="class_handled" placeholder="Contoh: IX-J (Harus sama persis dengan data kelas)" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="username">Username Login</label>
                    <input type="text" id="username" name="username" placeholder="Contoh: guru_ips1" required autocomplete="off">
                </div>
                <div class="form-group">
                    <label for="password">Password Login</label>
                    <input type="password" id="password" name="password" placeholder="Masukkan password akun" required autocomplete="off">
                </div>
                
                <button type="submit" class="btn-save">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Data Wali Kelas
                </button>
                
                <div class="info-box">
                    <i class="fa-solid fa-circle-info"></i>
                    <p>Pastikan penulisan nama kelas yang dipegang (Contoh: <strong>IX-J</strong>) diketik persis sama dengan data kelas pada master data siswa agar sinkronisasi laporan berjalan lancar.</p>
                </div>
            </form>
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