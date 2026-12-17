<?php
session_start();
require_once '../config/database.php';

// Pastikan hanya Operator yang bisa mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'operator') {
    header("Location: ../login.php");
    exit;
}

$success = '';
$error = '';

// Proses Hapus Siswa
if(isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id_hapus = intval($_GET['id']);
    try {
        // Cari user_id terlebih dahulu agar bisa menghapus relasi akun di tabel users
        $stmt_find = $pdo->prepare("SELECT user_id, name FROM students WHERE id = ?");
        $stmt_find->execute([$id_hapus]);
        $student_data = $stmt_find->fetch();
        
        if($student_data) {
            // Karena Foreign Key ON DELETE CASCADE, menghapus user otomatis menghapus student & attendance
            $stmt_del = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt_del->execute([$student_data['user_id']]);
            $success = "Data siswa <strong>" . htmlspecialchars($student_data['name']) . "</strong> beserta seluruh riwayat absensinya berhasil dihapus permanen.";
        } else {
            $error = "Data siswa tidak ditemukan di sistem.";
        }
    } catch (PDOException $e) {
        $error = "Gagal menghapus data: " . $e->getMessage();
    }
}

// Tangkap keyword pencarian jika ada
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if ($search !== '') {
    // Query dengan filter pencarian berdasarkan NIS, Nama, atau Kelas
    $stmt = $pdo->prepare("SELECT * FROM students WHERE nis LIKE ? OR name LIKE ? OR class LIKE ? ORDER BY class ASC, name ASC");
    $searchTerm = "%" . $search . "%";
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
} else {
    // Ambil Seluruh Data Siswa jika tidak ada pencarian
    $stmt = $pdo->query("SELECT * FROM students ORDER BY class ASC, name ASC");
}
$students = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Data Siswa - Operator Panel</title>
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
        .alert { padding: 16px; border-radius: 12px; font-size: 14px; margin-bottom: 24px; font-weight: 500; border-left: 4px solid; display: flex; align-items: center; gap: 10px; }
        .alert.success { background: var(--success-light); border-left-color: var(--success); color: #065f46; }
        .alert.danger { background: var(--danger-light); border-left-color: var(--danger); color: #991b1b; }
        
        /* Data Panel & Controls */
        .data-panel { background: white; padding: 30px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .panel-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .panel-header h3 { font-size: 18px; font-weight: 700; color: var(--dark); }
        
        .panel-actions { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
        
        /* Search Bar Styles */
        .search-form { display: flex; gap: 8px; width: 100%; max-width: 350px; }
        .search-input { flex: 1; padding: 10px 14px; border: 1.5px solid var(--border); border-radius: 8px; font-size: 14px; outline: none; transition: border-color 0.2s; }
        .search-input:focus { border-color: var(--primary); }
        .btn-search { background: var(--dark); color: white; border: none; padding: 10px 16px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: background 0.2s; }
        .btn-search:hover { background: var(--dark-secondary); }
        .btn-reset { background: var(--border); color: var(--dark-secondary); border: none; padding: 10px 14px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; }
        .btn-reset:hover { background: #cbd5e1; }

        .btn-add { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: var(--primary); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 14px; transition: background 0.2s; }
        .btn-add:hover { background: var(--primary-hover); }
        
        /* Table Styles */
        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; white-space: nowrap; }
        th { padding: 16px; background: var(--bg-light); color: var(--gray); font-weight: 600; font-size: 14px; border-bottom: 2px solid var(--border); }
        td { padding: 16px; border-bottom: 1px solid var(--border); font-size: 15px; transition: background 0.2s; }
        tbody tr:hover td { background: var(--bg-light); }
        
        /* Action Buttons in Table */
        .btn-action { display: inline-flex; align-items: center; gap: 6px; padding: 8px 12px; border-radius: 6px; font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; transition: all 0.2s ease; margin-right: 4px; border: 1px solid transparent; }
        .btn-action.qr { background: var(--primary-light); color: var(--primary); }
        .btn-action.qr:hover { border-color: var(--primary); background: white; }
        .btn-action.delete { background: var(--danger-light); color: var(--danger); }
        .btn-action.delete:hover { border-color: var(--danger); background: white; }
        .btn-action.edit { background: var(--warning-light); color: #92400e; }
        .btn-action.edit:hover { border-color: var(--warning); background: white; }
        
        /* Modal Style for QR Display */
        .modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); justify-content: center; align-items: center; }
        .modal-content { background-color: white; padding: 35px; border-radius: 20px; text-align: center; max-width: 380px; width: 90%; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); position: relative; animation: modalFadeIn 0.3s ease; }
        @keyframes modalFadeIn { from { opacity: 0; transform: translateY(-20px); scale: 0.95; } to { opacity: 1; transform: translateY(0); scale: 1; } }
        
        .close-modal { position: absolute; top: 15px; right: 20px; font-size: 24px; cursor: pointer; color: var(--gray); font-weight: bold; transition: color 0.2s; }
        .close-modal:hover { color: var(--dark); }
        .modal-content img { width: 220px; height: 220px; margin: 25px 0; border: 2px solid var(--border); padding: 10px; border-radius: 12px; background: white; }
        .btn-print-qr { width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; padding: 14px; background: var(--success); color: white; border: none; border-radius: 10px; font-weight: 700; cursor: pointer; font-size: 15px; transition: background 0.2s; }
        .btn-print-qr:hover { background: #059669; }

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
            .panel-actions { flex-direction: column; align-items: stretch; }
            .search-form { max-width: 100%; }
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
            <li><a href="data_siswa.php" class="active"><i class="fa-solid fa-users"></i> <span>Data Siswa</span></a></li>
            <li><a href="tambah_walikelas.php"><i class="fa-solid fa-chalkboard-user"></i> Tambah Wali Kelas</a></li>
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
                <h2>Manajemen Data Siswa</h2>
            </div>
            <div class="user-profile">
                <i class="fa-solid fa-circle-user"></i>
                <span>Operator</span>
            </div>
        </div>

        <div class="data-panel">
            <!-- Notifikasi Pesan -->
            <?php if(!empty($success)): ?>
                <div class="alert success">
                    <i class="fa-solid fa-circle-check"></i>
                    <div><?= $success ?></div>
                </div>
            <?php endif; ?>
            
            <?php if(!empty($error)): ?>
                <div class="alert danger">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <div><?= $error ?></div>
                </div>
            <?php endif; ?>

            <div class="panel-header">
                <h3><i class="fa-solid fa-list" style="color: var(--primary); margin-right: 8px;"></i> Daftar Seluruh Siswa</h3>
            </div>

            <!-- Bagian Search Bar & Tombol Tambah -->
            <div class="panel-actions">
                <form method="GET" class="search-form">
                    <input type="text" name="search" class="search-input" placeholder="Cari NIS, Nama, atau Kelas..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn-search"><i class="fa-solid fa-magnifying-glass"></i></button>
                    <?php if($search !== ''): ?>
                        <a href="data_siswa.php" class="btn-reset" title="Reset Pencarian"><i class="fa-solid fa-rotate-left"></i></a>
                    <?php endif; ?>
                </form>
                <a href="tambah_siswa.php" class="btn-add"><i class="fa-solid fa-plus"></i> Tambah Siswa Baru</a>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>NIS (Username)</th>
                            <th>Nama Lengkap</th>
                            <th>Kelas</th>
                            <th>Aksi Operasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($students)): ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: var(--gray); padding: 30px;">
                                    <i class="fa-solid fa-users-slash" style="font-size: 32px; color: #cbd5e1; margin-bottom: 10px; display: block;"></i>
                                    <?= $search !== '' ? 'Tidak ada siswa yang cocok dengan pencarian "<strong>' . htmlspecialchars($search) . '</strong>".' : 'Sistem belum memiliki data siswa terdaftar.' ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($students as $student): ?>
                                <tr>
                                    <td><span style="font-family: monospace; font-weight: 600; color: var(--gray);"><?= htmlspecialchars($student['nis']) ?></span></td>
                                    <td><strong><?= htmlspecialchars($student['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($student['class']) ?></td>
                                    <td>
                                        <button class="btn-action qr" onclick="showQR('<?= $student['qr_token'] ?>', '<?= htmlspecialchars(addslashes($student['name'])) ?>', '<?= htmlspecialchars($student['nis']) ?>')">
                                            <i class="fa-solid fa-magnifying-glass"></i> Lihat QR
                                        </button>
                                        <a href="edit_siswa.php?id=<?= (int)$student['id'] ?>" class="btn-action edit">
                                            <i class="fa-solid fa-pen-to-square"></i> Edit
                                        </a>
                                        <a href="data_siswa.php?action=delete&id=<?= $student['id'] ?>" class="btn-action delete" onclick="return confirm('Peringatan: Menghapus data <?= htmlspecialchars(addslashes($student['name'])) ?> juga akan menghapus akun login dan seluruh riwayat absensinya. Anda yakin?')">
                                            <i class="fa-solid fa-trash-can"></i> Hapus
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- QR Code Preview Modal -->
    <div id="qrModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeQR()"><i class="fa-solid fa-xmark"></i></span>
            <h3 id="modalName" style="margin-bottom: 6px; color: var(--dark); font-size: 20px;">Nama Siswa</h3>
            <p id="modalNis" style="color: var(--gray); font-size: 14px; font-weight: 600;">NIS</p>
            <div id="printArea">
                <!-- API pembuat QR Code -->
                <img id="qrImage" src="" alt="QR Code">
            </div>
            <button class="btn-print-qr" onclick="printQR()">
                <i class="fa-solid fa-print"></i> Cetak Kartu QR Code
            </button>
        </div>
    </div>

    <script>
        // Interaksi Mobile Menu
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('overlay').classList.toggle('active');
        }

        // Interaksi Modal QR Code
        const modal = document.getElementById('qrModal');
        const qrImage = document.getElementById('qrImage');
        const modalName = document.getElementById('modalName');
        const modalNis = document.getElementById('modalNis');

        function showQR(token, name, nis) {
            modalName.innerText = name;
            modalNis.innerText = "NIS: " + nis;
            qrImage.src = `https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=${encodeURIComponent(token)}`;
            modal.style.display = 'flex';
        }

        function closeQR() {
            modal.style.display = 'none';
        }

        function printQR() {
            const win = window.open('', '_blank');
            win.document.write(`
                <html>
                <head>
                    <title>Cetak QR Code - ${modalName.innerText}</title>
                    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
                    <style>
                        body { font-family: 'Inter', sans-serif; text-align: center; padding: 40px; background: #fff; }
                        .card { border: 2px solid #1e293b; padding: 30px; display: inline-block; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
                        h2 { margin: 0 0 5px 0; color: #0f172a; font-size: 22px; text-transform: uppercase; letter-spacing: 1px; }
                        p { margin: 0 0 20px 0; color: #475569; font-weight: 600; font-size: 16px; }
                        img { width: 220px; height: 220px; border: 1px solid #e2e8f0; padding: 10px; border-radius: 12px; }
                        .footer { margin-top: 20px; font-size: 12px; color: #94a3b8; font-weight: 600; }
                    </style>
                </head>
                <body>
                    <div class="card">
                        <h2>${modalName.innerText}</h2>
                        <p>${modalNis.innerText}</p>
                        <img src="${qrImage.src}" alt="QR Code">
                        <div class="footer">KARTU ABSENSI RESMI</div>
                    </div>
                    <script>
                        window.onload = function() { 
                            setTimeout(function() {
                                window.print(); 
                                setTimeout(function() { window.close(); }, 500);
                            }, 500);
                        }
                    <\/script>
                </body>
                </html>
            `);
            win.document.close();
        }

        // Tutup modal jika user mengklik area abu-abu di luar kotak putih
        window.onclick = function(event) {
            if (event.target == modal) {
                closeQR();
            }
        }
    </script>
</body>
</html>