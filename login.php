<?php
session_start();
require_once 'config/database.php';

// Cek apakah user sudah memiliki sesi (sudah login)
// Jika sudah, lempar ke file index.php (Router) agar diarahkan sesuai jabatannya
if (isset($_SESSION['role'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        // Cari user berdasarkan username
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Verifikasi kecocokan password dengan hash di database
        if ($user && password_verify($password, $user['password'])) {
            
            // Set Sesi Login
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Redirect (Arahkan) sesuai Role/Jabatan
            if ($user['role'] === 'operator') {
                header("Location: operator/index.php");
            } elseif ($user['role'] === 'walikelas') {
                header("Location: walikelas/index.php");
            } else {
                header("Location: siswa/index.php");
            }
            exit;
            
        } else {
            $error = 'Username atau password yang Anda masukkan salah!';
        }
    } else {
        $error = 'Perhatian: Username dan password wajib diisi!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AA KANODE SPENTU</title>
    <link rel="icon" type="image/jpg" href="logo.jpg">
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome 6 CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* CSS Reset & Font */
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        
        /* Background Premium (Gradient Gelap Mewah) */
        body { 
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); 
            display: flex; justify-content: center; align-items: center; 
            min-height: 100vh; padding: 20px; 
        }
        
        /* Kotak Login */
        .login-container { 
            background: rgba(255, 255, 255, 0.98); 
            padding: 40px; 
            border-radius: 24px; 
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); 
            width: 100%; max-width: 420px; 
            transition: transform 0.3s ease; 
        }
        .login-container:hover { transform: translateY(-5px); }
        
        /* Header Logo & Judul */
        .brand-header { text-align: center; margin-bottom: 35px; }
        .icon-logo { width: 114px; height: 114px; object-fit: contain; }
        /*.icon-logo { font-size: 48px; color: #3b82f6; margin-bottom: 15px; }*/
        .brand-header h1 { color: #0f172a; font-size: 24px; font-weight: 800; margin-bottom: 8px; letter-spacing: -0.5px; }
        .brand-header p { color: #64748b; font-size: 14px; font-weight: 500; }
        
        /* Input Grup dengan Ikon di dalam */
        .form-group { margin-bottom: 22px; }
        .form-group label { display: block; margin-bottom: 8px; color: #475569; font-weight: 700; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; }
        
        .input-wrapper { position: relative; display: flex; align-items: center; }
        .input-wrapper i { position: absolute; left: 16px; color: #94a3b8; font-size: 16px; transition: color 0.3s; }
        
        .input-wrapper input { 
            width: 100%; padding: 14px 16px 14px 45px; 
            border: 2px solid #e2e8f0; border-radius: 12px; 
            font-size: 15px; color: #1e293b; background: #f8fafc; 
            transition: all 0.3s ease; outline: none; 
        }
        .input-wrapper input:focus { border-color: #3b82f6; background: #fff; box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15); }
        .input-wrapper input:focus + i, .input-wrapper input:not(:placeholder-shown) + i { color: #3b82f6; }
        
        /* Tombol Login */
        .btn-submit { 
            width: 100%; padding: 15px; background: #3b82f6; color: white; 
            border: none; border-radius: 12px; font-size: 16px; font-weight: 700; 
            cursor: pointer; transition: all 0.3s ease; margin-top: 10px; 
            display: flex; align-items: center; justify-content: center; gap: 10px;
        }
        .btn-submit:hover { background: #2563eb; transform: translateY(-2px); box-shadow: 0 8px 15px rgba(59, 130, 246, 0.3); }
        
        /* Pesan Error */
        .alert { 
            background: #fee2e2; color: #991b1b; padding: 14px 16px; 
            border-radius: 10px; font-size: 14px; margin-bottom: 25px; 
            font-weight: 600; display: flex; align-items: center; gap: 10px; 
            border-left: 4px solid #ef4444; 
        }

        /* Teks Info di Bawah */
        .login-footer { margin-top: 30px; text-align: center; color: #64748b; font-size: 13px; }
    </style>
</head>
<body>

    <div class="login-container">
        <div class="brand-header">
            <img src="logo.jpg" alt="Logo AA KANODE SPENTU" class="icon-logo">
            <!--<i class="fa-solid fa-qrcode icon-logo"></i>-->
            <h1>Portal Login </br>AA KANODE SPENTU</h1>
            <p>Silakan masuk menggunakan akun Anda</p>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username / NIS</label>
                <div class="input-wrapper">
                    <input type="text" id="username" name="username" placeholder="Masukkan Username / NIS" required autocomplete="off">
                    <i class="fa-solid fa-user"></i>
                </div>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" placeholder="Masukkan Password Anda" required>
                    <i class="fa-solid fa-lock"></i>
                </div>
            </div>
            
            <button type="submit" class="btn-submit">
                Masuk Ke Sistem <i class="fa-solid fa-arrow-right-to-bracket"></i>
            </button>
        </form>
        
        <div class="login-footer">
            Sistem Informasi Absensi Sekolah &copy; <?= date('Y') ?>
        </div>
    </div>

</body>
</html>