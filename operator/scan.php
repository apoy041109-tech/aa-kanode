<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'operator') {
    header("Location: ../login.php"); exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Scan QR Code</title>
    <link rel="icon" type="image/jpg" href="../logo.jpg">
    <!-- Library Kamera (Tanpa Composer) -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <!-- SweetAlert untuk Notifikasi Premium -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f8f9fa;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 50px 20px;
            margin: 0;
        }
        .back-btn {
            margin-bottom: 20px;
            padding: 10px 20px;
            background: #2c3e50;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }
        h2 {
            margin-top: 0;
            margin-bottom: 24px;
            color: #1e293b;
        }
        .scan-wrapper {
            display: flex;
            flex-wrap: wrap;
            gap: 24px;
            align-items: flex-start;
            justify-content: center;
            width: 100%;
            max-width: 960px;
        }
        #reader {
            flex: 1 1 480px;
            max-width: 600px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            background: white;
            padding: 20px;
            box-sizing: border-box;
        }
        .nis-panel {
            flex: 1 1 280px;
            max-width: 340px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 24px;
            box-sizing: border-box;
        }
        .nis-panel h3 {
            margin-top: 0;
            margin-bottom: 8px;
            font-size: 18px;
            color: #1e293b;
        }
        .nis-panel p {
            margin-top: 0;
            margin-bottom: 16px;
            font-size: 13px;
            color: #64748b;
        }
        .form-group {
            margin-bottom: 14px;
        }
        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 6px;
            color: #334155;
        }
        .form-group input[type="text"] {
            width: 100%;
            padding: 11px 12px;
            font-size: 15px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            box-sizing: border-box;
        }
        .form-group input[type="text"]:focus {
            outline: none;
            border-color: #2563eb;
        }
        .btn-submit {
            width: 100%;
            padding: 11px 16px;
            font-size: 15px;
            font-weight: 600;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }
        .btn-submit:hover {
            background: #1d4ed8;
        }
    </style>
</head>
<body>
    <a href="index.php" class="back-btn">Kembali ke Dashboard</a>
    <h2>Scan QR Code Siswa</h2>

    <div class="scan-wrapper">
        <div id="reader"></div>

        <div class="nis-panel">
            <h3>Input NIS Manual / Laser</h3>
            <p>Ketik NIS siswa atau arahkan scanner laser ke kolom di bawah ini.</p>
            <form id="form-nis">
                <div class="form-group">
                    <label for="input-nis">NIS Siswa</label>
                    <input type="text" id="input-nis" name="nis" placeholder="Contoh: 242510063019" autocomplete="off" required>
                </div>
                <button type="submit" class="btn-submit">Absenkan NIS</button>
            </form>
        </div>
    </div>

    <script>
        let isScanning = true;
        let isSubmitting = false;

        function kirimAbsensi(kodeToken, sumberInput = 'qr') {
            let audio = new Audio('https://www.soundjay.com/button/beep-07.wav');
            audio.play().catch(() => {});

            fetch('proses_scan.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'qr_token=' + encodeURIComponent(kodeToken)
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire('Berhasil!', 'Hadir: ' + data.name, 'success');
                } else {
                    Swal.fire('Gagal!', data.message, 'error');
                }

                if (sumberInput === 'nis') {
                    const nisInput = document.getElementById('input-nis');
                    nisInput.value = '';
                    nisInput.focus();
                    isSubmitting = false;
                } else {
                    setTimeout(() => { isScanning = true; }, 3000);
                }
            })
            .catch(() => {
                Swal.fire('Error', 'Gagal menghubungi server.', 'error');
                if (sumberInput === 'nis') {
                    isSubmitting = false;
                } else {
                    setTimeout(() => { isScanning = true; }, 3000);
                }
            });
        }

        function onScanSuccess(decodedText, decodedResult) {
            if (!isScanning) return;
            isScanning = false;
            kirimAbsensi(decodedText, 'qr');
        }

        document.getElementById('form-nis').addEventListener('submit', function(e) {
            e.preventDefault();
            if (isSubmitting) return;

            const nisInput = document.getElementById('input-nis');
            const nisValue = nisInput.value.trim();
            if (!nisValue) return;

            isSubmitting = true;
            kirimAbsensi(nisValue, 'nis');
        });

        let html5QrcodeScanner = new Html5QrcodeScanner("reader", { fps: 10, qrbox: {width: 250, height: 250} }, false);
        html5QrcodeScanner.render(onScanSuccess);
    </script>
</body>
</html>