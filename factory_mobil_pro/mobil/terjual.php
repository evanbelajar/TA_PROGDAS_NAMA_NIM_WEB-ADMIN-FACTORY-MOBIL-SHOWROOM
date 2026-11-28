<?php
include __DIR__ . '/../auth/cek.php';
include __DIR__ . '/../config/koneksi.php';

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$mobil = getMobilById($id);

// Jika ID tidak ada atau data mobil tidak ditemukan, kembalikan ke dashboard
if (!$mobil && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ../dashboard.php');
    exit;
}

// Handle proses penjualan via POST / AJAX
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'confirm' && $mobil) {
        $list = getListMobil();
        $newList = [];
        
        foreach ($list as $item) {
            if ((int)($item['id'] ?? 0) === $id) {
                // Hapus file foto dari assets/upload jika ada
                if (!empty($item['foto'])) {
                    $filePath = __DIR__ . "/../assets/upload/" . $item['foto'];
                    if (file_exists($filePath)) {
                        @unlink($filePath);
                    }
                }
            } else {
                $newList[] = $item;
            }
        }
        
        saveListMobil($newList);
        
        // Response JSON untuk animasi frontend
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success',
            'message' => 'Mobil telah terjual'
        ]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Penjualan Mobil — Factory Mobil Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }

        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 16px;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #e2e8f0;
            position: relative;
            overflow-x: hidden;
        }

        /* ─── Glowing Ambient Background ─── */
        .bg-grid {
            position: fixed;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 28px 28px;
            pointer-events: none;
            z-index: 0;
        }
        .orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(100px);
            opacity: 0.35;
            pointer-events: none;
            z-index: 0;
        }
        .orb-1 {
            width: 380px; height: 380px;
            background: #10b981;
            top: -100px; left: -80px;
        }
        .orb-2 {
            width: 320px; height: 320px;
            background: #3b82f6;
            bottom: -90px; right: -60px;
        }

        /* ─── Card Container ─── */
        .confirm-wrap {
            width: 100%;
            max-width: 580px;
            position: relative;
            z-index: 1;
            animation: fadeIn .4s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .confirm-card {
            background: rgba(15, 23, 42, 0.72);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 22px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.55);
            overflow: hidden;
            position: relative;
        }

        .confirm-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, #10b981, #06b6d4, #3b82f6);
        }

        /* ─── Header ─── */
        .card-top {
            padding: 24px 28px 18px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.07);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .badge-status {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #34d399;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.6px;
            padding: 4px 12px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-close-corner {
            color: #94a3b8;
            font-size: 1.25rem;
            text-decoration: none;
            transition: color 0.2s;
        }
        .btn-close-corner:hover {
            color: #fff;
        }

        .card-body-content {
            padding: 24px 28px;
        }

        /* ─── Car Detail Preview ─── */
        .car-preview-box {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 22px;
        }
        .car-photo-wrap {
            width: 100%;
            height: 220px;
            background: rgba(2, 6, 23, 0.65);
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        .car-photo-img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        .car-info-pad {
            padding: 16px 20px;
        }
        .car-merek {
            font-size: 1.35rem;
            font-weight: 800;
            color: #f1f5f9;
            margin-bottom: 4px;
        }
        .car-price-tag {
            font-size: 1.4rem;
            font-weight: 800;
            background: linear-gradient(90deg, #34d399, #22d3ee);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }
        .car-meta-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 0.8rem;
            color: #94a3b8;
        }
        .meta-pill {
            background: rgba(255, 255, 255, 0.05);
            padding: 3px 10px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .color-dot {
            width: 12px; height: 12px;
            border-radius: 50%;
            border: 2px solid rgba(255,255,255,0.25);
            display: inline-block;
        }

        /* ─── Question Notice ─── */
        .notice-box {
            background: rgba(245, 158, 11, 0.08);
            border: 1px solid rgba(245, 158, 11, 0.25);
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 0.88rem;
            color: #fde68a;
            display: flex;
            gap: 12px;
            align-items: flex-start;
            margin-bottom: 24px;
        }
        .notice-icon {
            font-size: 1.25rem;
            color: #f59e0b;
            flex-shrink: 0;
            margin-top: 1px;
        }

        /* ─── Buttons ─── */
        .action-grid {
            display: flex;
            gap: 12px;
        }
        .btn-cancel {
            flex: 1;
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: #cbd5e1;
            padding: 12px 18px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.94rem;
            text-align: center;
            text-decoration: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .btn-cancel:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
            transform: translateY(-1px);
        }
        .btn-sold-action {
            flex: 1.2;
            background: linear-gradient(135deg, #10b981, #06b6d4);
            border: none;
            color: #fff;
            padding: 12px 18px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.94rem;
            cursor: pointer;
            transition: all 0.25s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            box-shadow: 0 8px 24px rgba(16, 185, 129, 0.35);
        }
        .btn-sold-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(6, 182, 212, 0.45);
            filter: brightness(1.08);
            color: #fff;
        }
        .btn-sold-action:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* ════════ ANIMASI CENTANG SUKSES ════════ */
        .success-overlay {
            display: none;
            padding: 44px 24px 38px;
            text-align: center;
            animation: zoomFade 0.45s cubic-bezier(0.4, 0, 0.2, 1);
        }
        @keyframes zoomFade {
            from { opacity: 0; transform: scale(0.92); }
            to { opacity: 1; transform: scale(1); }
        }

        .checkmark-wrap {
            width: 100px;
            height: 100px;
            margin: 0 auto 24px;
            position: relative;
        }
        .checkmark-svg {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: block;
            stroke-width: 3.5;
            stroke: #10b981;
            stroke-miterlimit: 10;
            box-shadow: 0 0 45px rgba(16, 185, 129, 0.45);
            animation: fillCircle .4s ease-in-out .4s forwards, scaleCheck .3s ease-in-out .8s both;
        }
        .checkmark-circle {
            stroke-dasharray: 166;
            stroke-dashoffset: 166;
            stroke-width: 3.5;
            stroke-miterlimit: 10;
            stroke: #10b981;
            fill: none;
            animation: strokeCircle .6s cubic-bezier(0.65, 0, 0.45, 1) forwards;
        }
        .checkmark-check {
            transform-origin: 50% 50%;
            stroke-dasharray: 48;
            stroke-dashoffset: 48;
            stroke: #10b981;
            stroke-width: 4;
            animation: strokeCheck .35s cubic-bezier(0.65, 0, 0.45, 1) .55s forwards;
        }
        @keyframes strokeCircle {
            100% { stroke-dashoffset: 0; }
        }
        @keyframes strokeCheck {
            100% { stroke-dashoffset: 0; }
        }
        @keyframes scaleCheck {
            0%, 100% { transform: none; }
            50% { transform: scale3d(1.15, 1.15, 1); }
        }
        @keyframes fillCircle {
            100% { box-shadow: 0 0 55px rgba(16, 185, 129, 0.65); }
        }

        .sold-title {
            font-size: 1.85rem;
            font-weight: 800;
            background: linear-gradient(90deg, #34d399, #22d3ee, #60a5fa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }
        .sold-sub {
            font-size: 0.95rem;
            color: #94a3b8;
            line-height: 1.6;
            max-width: 440px;
            margin: 0 auto 20px;
        }
        .redirect-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #cbd5e1;
            font-size: 0.8rem;
            padding: 6px 16px;
            border-radius: 999px;
        }
        .spinner-mini {
            width: 14px; height: 14px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-top-color: #34d399;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>

    <div class="bg-grid"></div>
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>

    <div class="confirm-wrap">
        <div class="confirm-card">
            
            <!-- ─── TAHAP 1: KONFIRMASI ─── -->
            <div id="confirmState">
                <div class="card-top">
                    <div class="badge-status">
                        <i class="bi bi-tag-fill"></i>
                        <span>KONFIRMASI PENJUALAN</span>
                    </div>
                    <a href="../dashboard.php" class="btn-close-corner" title="Batal & Kembali">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>

                <div class="card-body-content">
                    <!-- Preview Mobil yang Akan Dijual -->
                    <div class="car-preview-box">
                        <div class="car-photo-wrap">
                            <?php if (!empty($mobil['foto']) && file_exists(__DIR__ . "/../assets/upload/" . $mobil['foto'])): ?>
                                <img src="../assets/upload/<?= htmlspecialchars($mobil['foto']) ?>" class="car-photo-img" alt="<?= htmlspecialchars($mobil['merek']) ?>">
                            <?php else: ?>
                                <i class="bi bi-car-front text-secondary" style="font-size: 3.5rem;"></i>
                            <?php endif; ?>
                        </div>
                        <div class="car-info-pad">
                            <div class="car-merek"><?= htmlspecialchars($mobil['merek'] ?? 'Unit Mobil') ?></div>
                            <div class="car-price-tag">
                                <?= (!empty($mobil['harga']) && (int)$mobil['harga'] > 0) ? formatRupiah($mobil['harga']) : 'Hubungi Kami' ?>
                            </div>
                            <div class="car-meta-bar">
                                <span class="meta-pill">
                                    <span class="color-dot" style="background-color: <?= htmlspecialchars(getHexColor($mobil['warna'] ?? '')) ?>;"></span>
                                    <span><?= htmlspecialchars($mobil['warna'] ?? '-') ?></span>
                                </span>
                                <span class="meta-pill">
                                    <i class="bi bi-upc-scan"></i>
                                    <span>#MBL-<?= str_pad($mobil['id'] ?? 0, 3, '0', STR_PAD_LEFT) ?></span>
                                </span>
                                <span class="meta-pill">
                                    <i class="bi bi-calendar3"></i>
                                    <span><?= date('d M Y', strtotime($mobil['created_at'] ?? 'now')) ?></span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Notifikasi Peringatan -->
                    <div class="notice-box">
                        <i class="bi bi-question-circle-fill notice-icon"></i>
                        <div>
                            <strong>Apakah Anda yakin ingin menjual mobil ini?</strong>
                            <div class="text-white-50 mt-1 small">
                                Jika dikonfirmasi, unit mobil ini akan ditandai sebagai <strong>TERJUAL</strong> dan otomatis dihapus dari daftar showroom.
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi: Batal / Jual -->
                    <div class="action-grid">
                        <a href="../dashboard.php" class="btn-cancel">
                            <i class="bi bi-arrow-left"></i>
                            <span>Batal, Kembali</span>
                        </a>
                        <button type="button" id="btnConfirmSold" class="btn-sold-action">
                            <i class="bi bi-check2-circle"></i>
                            <span>Ya, Tandai Terjual!</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ─── TAHAP 2: ANIMASI CENTANG & SUKSES ─── -->
            <div id="successState" class="success-overlay">
                <div class="checkmark-wrap">
                    <svg class="checkmark-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                        <circle class="checkmark-circle" cx="26" cy="26" r="25" fill="none"/>
                        <path class="checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                    </svg>
                </div>
                <h2 class="sold-title">MOBIL TELAH TERJUAL!</h2>
                <p class="sold-sub">
                    Unit <strong><?= htmlspecialchars($mobil['merek'] ?? 'Mobil') ?></strong> berhasil diproses dan resmi terjual.<br>
                    Data telah dihapus dari showroom aktif.
                </p>
                <div class="redirect-badge">
                    <span class="spinner-mini"></span>
                    <span>Mengalihkan kembali ke showroom...</span>
                </div>
            </div>

        </div>
    </div>

    <script>
        const btnConfirm = document.getElementById('btnConfirmSold');
        const confirmState = document.getElementById('confirmState');
        const successState = document.getElementById('successState');
        const carId = <?= json_encode($id) ?>;

        if (btnConfirm) {
            btnConfirm.addEventListener('click', function() {
                // Nonaktifkan tombol agar tidak double click
                btnConfirm.disabled = true;
                btnConfirm.innerHTML = '<span class="spinner-mini me-2"></span> Memproses...';

                // Kirim request penghapusan/penjualan via Fetch POST
                const formData = new FormData();
                formData.append('id', carId);
                formData.append('action', 'confirm');

                fetch('terjual.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        // Tampilkan Animasi Centang & Tulisan Mobil Terjual
                        confirmState.style.display = 'none';
                        successState.style.display = 'block';

                        // Redirect kembali ke dashboard setelah 2.4 detik animasi
                        setTimeout(() => {
                            window.location.href = '../dashboard.php';
                        }, 2400);
                    } else {
                        alert('Gagal memproses penjualan.');
                        btnConfirm.disabled = false;
                        btnConfirm.innerHTML = '<i class="bi bi-check2-circle"></i> Ya, Tandai Terjual!';
                    }
                })
                .catch(err => {
                    console.error(err);
                    // Fallback jika fetch error, redirect langsung
                    window.location.href = '../dashboard.php';
                });
            });
        }
    </script>
</body>
</html>
