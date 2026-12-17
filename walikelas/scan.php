<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'walikelas') {
    header("Location: ../login.php"); exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kamera Absensi - Wali Kelas</title>
    <link rel="icon" type="image/jpg" href="../logo.jpg">
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Scanner & SweetAlert -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        body { background: #0f172a; min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 20px; color: white; }
        
        .scanner-container { background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); padding: 30px; border-radius: 24px; width: 100%; max-width: 550px; text-align: center; backdrop-filter: blur(10px); box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); }
        .scanner-container h2 { font-size: 24px; font-weight: 800; margin-bottom: 8px; letter-spacing: -0.5px; }
        .scanner-container p { color: #94a3b8; font-size: 14px; margin-bottom: 25px; line-height: 1.5; }
        
        #reader { width: 100%; border-radius: 16px; overflow: hidden; border: none !important; background: black; }
        #reader button { padding: 10px 20px; background: #3b82f6; color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; margin-top: 10px; transition: background 0.2s; }
        #reader button:hover { background: #2563eb; }
        #reader select { padding: 8px; margin-top: 10px; border-radius: 6px; background: #1e293b; color: white; border: 1px solid #475569; }
        
        .btn-back { display: inline-flex; align-items: center; gap: 8px; margin-top: 25px; color: #94a3b8; text-decoration: none; font-size: 14px; font-weight: 600; transition: color 0.2s; padding: 10px 20px; border-radius: 30px; background: rgba(255,255,255,0.1); }
        .btn-back:hover { color: white; background: rgba(255,255,255,0.2); }
    </style>
</head>
<body>
    <div class="scanner-container">
        <h2><i class="fa-solid fa-camera"></i> Scanner Wali Kelas</h2>
        <p>Arahkan QR Code siswa ke kamera. Sistem hanya akan menerima absensi dari anak didik kelas Anda.</p>
        
        <div id="reader"></div>
        
        <a href="index.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard</a>
    </div>

    <script>
        let isScanning = true;

        function onScanSuccess(decodedText, decodedResult) {
            if (!isScanning) return;
            isScanning = false;

            // Suara Beep
            let audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2568/2568-84.wav');
            audio.play().catch(e => console.log("Audio muted by browser"));

            fetch('proses_scan.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'qr_token=' + encodeURIComponent(decodedText)
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({ title: '✅ Hadir', text: `${data.name} berhasil absen.`, icon: 'success', timer: 2000, showConfirmButton: false });
                } else if (data.status === 'already') {
                    Swal.fire({ title: '⚠️ Sudah Absen', text: `${data.name} sudah absen hari ini.`, icon: 'warning', timer: 2500, showConfirmButton: false });
                } else if (data.status === 'cross_class') {
                    // Notifikasi khusus jika siswa dari kelas lain
                    Swal.fire({ title: '❌ Beda Kelas!', text: data.message, icon: 'error', timer: 4000, showConfirmButton: true });
                } else {
                    Swal.fire({ title: '❌ Gagal', text: data.message, icon: 'error', timer: 2500, showConfirmButton: false });
                }
                setTimeout(() => { isScanning = true; }, 3000);
            }).catch(error => {
                Swal.fire('Error', 'Kesalahan koneksi jaringan!', 'error');
                setTimeout(() => { isScanning = true; }, 3000);
            });
        }
        let html5QrcodeScanner = new Html5QrcodeScanner("reader", { fps: 15, qrbox: { width: 260, height: 260 } }, false);
        html5QrcodeScanner.render(onScanSuccess);
    </script>
</body>
</html>