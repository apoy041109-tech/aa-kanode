<?php
// Tampilkan error saat pengembangan
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/database.php';

// Pastikan hanya siswa yang bisa mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit;
}

// Ambil nama siswa untuk ditampilkan di Navbar
$user_id = $_SESSION['user_id'];
$stmt_student = $pdo->prepare("SELECT name FROM students WHERE user_id = ?");
$stmt_student->execute([$user_id]);
$student = $stmt_student->fetch();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old_pass = trim($_POST['old_password']);
    $new_pass = trim($_POST['new_password']);
    
    if(!empty($old_pass) && !empty($new_pass)) {
        try {
            // Ambil data password user saat ini
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $current_hashed_pass = $stmt->fetchColumn();
            
            // Verifikasi password lama
            if(password_verify($old_pass, $current_hashed_pass)) {
                // Enkripsi password baru
                $new_hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
                
                // Update ke database
                $stmt_update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt_update->execute([$new_hashed_pass, $_SESSION['user_id']]);
                
                $success = "Password akun Anda berhasil diperbarui dengan aman!";
            } else {
                $error = "Gagal: Password lama yang Anda masukkan tidak cocok!";
            }
        } catch (PDOException $e) {
             $error = "Terjadi kesalahan pada database: " . $e->getMessage();
        }
    } else {
        $error = "Peringatan: Semua kolom password wajib diisi!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Akun - Portal Siswa</title>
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
        .form-panel { background: white; padding: 35px; border-radius: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); max-width: 500px; }
        .form-panel h3 { font-size: 18px; font-weight: 700; margin-bottom: 25px; color: var(--dark); display: flex; align-items: center; gap: 10px; }
        .form-panel h3 i { color: var(--primary); }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: var(--gray); font-weight: 600; font-size: 14px; }
        
        /* Input Group with Icon */
        .input-group { position: relative; display: flex; align-items: center; }
        .input-group i { position: absolute; left: 16px; color: var(--gray); font-size: 16px; }
        .input-group input { width: 100%; padding: 12px 16px 12px 45px; border: 2px solid var(--border); border-radius: 10px; font-size: 15px; color: var(--dark-secondary); transition: all 0.3s ease; background: var(--bg-light); outline: none; }
        .input-group input:focus { border-color: var(--primary); background: white; box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1); }
        .input-group input:focus + i, .input-group input:not(:placeholder-shown) + i { color: var(--primary); }
        
        /* Button */
        .btn-submit { padding: 14px 24px; background: var(--primary); color: white; border: none; border-radius: 10px; font-size: 15px; font-weight: 700; cursor: pointer; transition: all 0.2s ease; width: 100%; display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 10px; }
        .btn-submit:hover { background: var(--primary-hover); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2); }
        
        /* Info Box */
        .info-box { background: var(--primary-light); padding: 15px; border-radius: 10px; margin-bottom: 25px; font-size: 13px; color: var(--primary-hover); display: flex; gap: 10px; align-items: flex-start; line-height: 1.5; }
        .info-box i { font-size: 16px; margin-top: 2px; }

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
            .user-profile span { display: none; }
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
            <li><a href="riwayat.php"><i class="fa-solid fa-calendar-check"></i> <span>Riwayat Absen</span></a></li>
            <li><a href="pengaturan.php" class="active"><i class="fa-solid fa-gear"></i> <span>Pengaturan</span></a></li>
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
                <h2>Pengaturan Akun</h2>
            </div>
            <div class="user-profile">
                <i class="fa-solid fa-circle-user"></i>
                <span><?= htmlspecialchars($student['name'] ?? 'Siswa') ?></span>
            </div>
        </div>

        <div class="form-panel">
            <h3><i class="fa-solid fa-shield-halved"></i> Keamanan & Password</h3>
            
            <div class="info-box">
                <i class="fa-solid fa-circle-info"></i>
                <p>Ganti password default Anda (NIS) dengan password baru yang lebih kuat. Jangan berikan password Anda kepada siapa pun untuk menghindari penyalahgunaan absen.</p>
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
                    <label for="old_password">Password Saat Ini</label>
                    <div class="input-group">
                        <input type="password" id="old_password" name="old_password" required placeholder="Masukkan password lama">
                        <i class="fa-solid fa-lock"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="new_password">Password Baru</label>
                    <div class="input-group">
                        <input type="password" id="new_password" name="new_password" required placeholder="Buat password baru">
                        <i class="fa-solid fa-key"></i>
                    </div>
                </div>
                
                <button type="submit" class="btn-submit">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Password Baru
                </button>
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