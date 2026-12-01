<?php
include __DIR__ . '/auth/cek.php';
include __DIR__ . '/config/koneksi.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$allCars = getListMobil();
// Urutkan id DESC (terbaru di atas)
usort($allCars, function ($a, $b) {
    return ($b['id'] ?? 0) <=> ($a['id'] ?? 0);
});
$total = count($allCars);



// Data chart (dihitung langsung dari List Mobil)
$colorStats = [];
foreach ($allCars as $c) {
    $w = trim($c['warna'] ?? 'Lainnya');
    $colorStats[$w] = ($colorStats[$w] ?? 0) + 1;
}
$chartLabels = array_keys($colorStats);
$chartData   = array_values($colorStats);
$chartColors = array_map('getHexColor', $chartLabels);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Showroom IGNTR — Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --bg-gradient: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);
            --accent: #3b82f6;
            --accent-hover: #2563eb;
            --accent-glow: rgba(59, 130, 246, 0.25);
            --card-bg: rgba(255, 255, 255, 0.06);
            --card-border: rgba(255, 255, 255, 0.08);
            --glass: rgba(255, 255, 255, 0.04);
            --success: #22c55e;
            --danger: #ef4444;
            --warning: #f59e0b;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background: var(--bg-gradient);
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: #e2e8f0;
        }

        /* ─── Navbar ─── */
        .top-nav {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            padding: 14px 0;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .brand-text {
            font-size: 1.3rem;
            font-weight: 800;
            background: linear-gradient(90deg, #60a5fa, #a78bfa, #f472b6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        .nav-user {
            font-size: 0.88rem;
            color: #94a3b8;
        }

        .btn-logout {
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.25);
            font-size: 0.82rem;
            border-radius: 8px;
            padding: 5px 14px;
            transition: all 0.2s;
        }

        .btn-logout:hover {
            background: rgba(239, 68, 68, 0.3);
            color: #fff;
        }

        /* ─── Stat Cards ─── */
        .stat-card {
            background: var(--card-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 20px 24px;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            border-color: rgba(255, 255, 255, 0.15);
        }

        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: 800;
            line-height: 1.1;
        }

        .stat-label {
            font-size: 0.82rem;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        /* ─── Section Headers ─── */
        .section-title {
            font-size: 1.4rem;
            font-weight: 700;
        }

        .section-title .gradient-text {
            background: linear-gradient(90deg, #60a5fa, #a78bfa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* ─── Form Card ─── */
        .form-glass {
            background: rgba(255, 255, 255, 0.04);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 24px 28px;
        }

        .form-glass .form-control,
        .form-glass .form-select {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #e2e8f0;
            border-radius: 10px;
        }

        .form-glass .form-control:focus,
        .form-glass .form-select:focus {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-glow);
            color: #f1f5f9;
        }

        .form-glass .form-control::placeholder {
            color: #64748b;
        }

        .form-glass .form-label {
            color: #94a3b8;
            font-size: 0.82rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }

        .form-glass textarea.form-control {
            min-height: 70px;
        }

        .btn-add-car {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            border: none;
            color: #fff;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .btn-add-car:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
            color: #fff;
        }

        /* ─── Swatch Buttons ─── */
        .swatch-btn {
            width: 22px;
            height: 22px;
            padding: 0;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.15) !important;
            cursor: pointer;
            transition: all 0.2s;
        }

        .swatch-btn:hover {
            transform: scale(1.25);
            border-color: rgba(255, 255, 255, 0.5) !important;
        }

        /* ─── Car Card Grid & Expand ─── */
        .car-col {
            transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .car-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            cursor: pointer;
        }

        .car-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.4);
            border-color: rgba(255, 255, 255, 0.18);
        }

        .car-card.expanded {
            cursor: default;
            transform: none;
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(96, 165, 250, 0.45);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(96, 165, 250, 0.2);
        }

        .car-card-main {
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .car-media-wrap {
            width: 100%;
            background: rgba(15, 23, 42, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        .car-card-img {
            width: 100%;
            height: 220px;
            object-fit: contain;
            display: block;
            transition: all 0.35s ease;
        }

        .car-card-body {
            padding: 18px 20px;
        }

        .car-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #f1f5f9;
            margin-bottom: 4px;
        }

        .car-card.expanded .car-title {
            font-size: 1.5rem;
        }

        .car-price {
            font-size: 1.25rem;
            font-weight: 800;
            background: linear-gradient(90deg, #34d399, #22d3ee);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .car-card.expanded .car-price {
            font-size: 1.55rem;
        }

        .car-desc {
            font-size: 0.85rem;
            color: #94a3b8;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .car-card.expanded .car-desc {
            -webkit-line-clamp: unset;
            overflow: visible;
            color: #cbd5e1;
            font-size: 0.92rem;
            line-height: 1.65;
        }

        .car-spec-panel {
            display: none;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            animation: fadeInSpec 0.3s ease;
        }

        .car-card.expanded .car-spec-panel {
            display: block;
        }

        @keyframes fadeInSpec {
            from {
                opacity: 0;
                transform: translateY(8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .spec-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 10px;
        }

        .spec-box {
            background: rgba(15, 23, 42, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            padding: 10px 14px;
        }

        .spec-box-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #64748b;
            margin-bottom: 3px;
        }

        .spec-box-val {
            font-size: 0.9rem;
            font-weight: 600;
            color: #f1f5f9;
        }

        .car-click-hint {
            font-size: 0.74rem;
            color: #60a5fa;
            opacity: 0;
            transition: opacity 0.2s;
            white-space: nowrap;
        }

        .car-card:hover .car-click-hint {
            opacity: 1;
        }

        .car-card.expanded .car-click-hint {
            display: none;
        }

        .btn-close-expand {
            position: absolute;
            top: 12px;
            left: 12px;
            z-index: 5;
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(6px);
            color: #e2e8f0;
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 999px;
            padding: 4px 12px;
            font-size: 0.76rem;
            font-weight: 600;
            display: none;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-close-expand:hover {
            background: rgba(59, 130, 246, 0.45);
            color: #fff;
        }

        .car-card.expanded .btn-close-expand {
            display: inline-flex;
        }

        .car-card.expanded .car-media-wrap {
            width: 100%;
            background: rgba(15, 23, 42, 0.78);
        }

        .car-card.expanded .car-card-img {
            width: 100%;
            height: auto;
            max-height: 480px;
            object-fit: contain;
        }

        .car-card.expanded .car-content-wrap {
            width: 100%;
            display: flex;
            flex-direction: column;
        }

        .car-meta {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .car-meta-item {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.78rem;
            color: #64748b;
            background: rgba(255, 255, 255, 0.05);
            padding: 3px 10px;
            border-radius: 999px;
        }

        .color-dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.2);
            display: inline-block;
            flex-shrink: 0;
        }

        .car-actions {
            display: flex;
            gap: 6px;
            padding: 0 20px 16px;
        }

        .btn-car-edit {
            background: rgba(245, 158, 11, 0.15);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.2);
            border-radius: 8px;
            font-size: 0.82rem;
            padding: 5px 12px;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-car-edit:hover {
            background: rgba(245, 158, 11, 0.3);
            color: #fde68a;
        }

        .btn-car-delete {
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: 8px;
            font-size: 0.82rem;
            padding: 5px 12px;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-car-delete:hover {
            background: rgba(239, 68, 68, 0.3);
            color: #fecaca;
        }

        .car-actions form {
            display: flex;
            flex: 1;
        }

        .car-card.expanded .car-actions .btn-car-sold {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            flex: 1;
        }

        .btn-car-sold {
            width: 100%;
            background: linear-gradient(135deg, #10b981, #06b6d4);
            color: #fff;
            border: 1px solid rgba(45, 212, 191, 0.35);
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 5px 12px;
            transition: all 0.2s;
        }

        .btn-car-sold:hover {
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(6, 182, 212, 0.3);
            filter: brightness(1.08);
        }

        /* ─── Badge "NEW" ─── */
        .badge-new {
            position: absolute;
            top: 12px;
            right: 12px;
            background: linear-gradient(135deg, #f43f5e, #ec4899);
            color: #fff;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 999px;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 12px rgba(244, 63, 94, 0.4);
        }

        /* ─── Stack Undo & History ─── */
     

   

        /* ─── Chart Card ─── */
        .chart-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 24px;
        }

        /* ─── Empty State ─── */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #64748b;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 12px;
            color: #475569;
        }

        /* ─── Responsive ─── */
        @media (max-width: 768px) {
            .car-card-img {
                height: 160px;
            }
        }
    </style>
</head>

<body>

    <!-- ══════ Navbar ══════ -->
    <nav class="top-nav">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="brand-text"><i class="bi bi-car-front-fill me-2"></i>Showroom IGNTR</div>
            <div class="d-flex align-items-center gap-3">
                <span class="nav-user d-none d-md-inline">
                    <i class="bi bi-person-circle me-1"></i>
                    <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?>
                </span>
                <a href="auth/logout.php" class="btn-logout text-decoration-none">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">

        <!-- ══════ Stat Cards ══════ -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background: rgba(59,130,246,0.15); color: #60a5fa;">
                        <i class="bi bi-car-front"></i>
                    </div>
                    <div>
                        <div class="stat-number"><?= $total ?></div>
                        <div class="stat-label">Total Mobil</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background: rgba(34,197,94,0.15); color: #4ade80;">
                        <i class="bi bi-broadcast"></i>
                    </div>
                    <div>
                        <div class="stat-number" style="color: #4ade80;">Online</div>
                        <div class="stat-label">Status Server</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background: rgba(168,85,247,0.15); color: #c084fc;">
                        <i class="bi bi-database-fill"></i>
                    </div>
                    <div>
                        <div class="stat-number" style="color: #c084fc; font-size: 1.5rem;">List (JSON)</div>
                        <div class="stat-label">Database Engine</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══════ Form Tambah Mobil ══════ -->
        <div class="mb-4">
            <h4 class="section-title mb-3"><span class="gradient-text"><i class="bi bi-plus-circle-fill me-2"></i>Tambah Mobil Baru</span></h4>
            <form id="formTambahMobil" action="mobil/tambah.php" method="POST" enctype="multipart/form-data" class="form-glass">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Merek / Nama Mobil</label>
                        <input type="text" name="merek" class="form-control" placeholder="Contoh: Toyota Avanza 2024" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Warna (Palet / Hex)</label>
                        <div class="input-group">
                            <input type="color" id="colorPickerTambah" class="form-control form-control-color" value="#000000" style="width: 44px; flex: none; cursor: pointer;">
                            <input type="text" id="colorInputTambah" name="warna" class="form-control font-monospace" placeholder="#000000" value="#000000" required>
                        </div>
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            <button type="button" class="btn swatch-btn" style="background:#000000;" data-color="#000000" title="Hitam"></button>
                            <button type="button" class="btn swatch-btn" style="background:#FFFFFF;" data-color="#FFFFFF" title="Putih"></button>
                            <button type="button" class="btn swatch-btn" style="background:#A8A29E;" data-color="#A8A29E" title="Silver"></button>
                            <button type="button" class="btn swatch-btn" style="background:#DC2626;" data-color="#DC2626" title="Merah"></button>
                            <button type="button" class="btn swatch-btn" style="background:#2563EB;" data-color="#2563EB" title="Biru"></button>
                            <button type="button" class="btn swatch-btn" style="background:#16A34A;" data-color="#16A34A" title="Hijau"></button>
                            <button type="button" class="btn swatch-btn" style="background:#FACC15;" data-color="#FACC15" title="Kuning"></button>
                            <button type="button" class="btn swatch-btn" style="background:#EA580C;" data-color="#EA580C" title="Oranye"></button>
                            <button type="button" class="btn swatch-btn" style="background:#78350F;" data-color="#78350F" title="Cokelat"></button>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Harga (Opsional, dalam Rupiah)</label>
                        <div class="input-group">
                            <span class="input-group-text" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12);color:#94a3b8;">Rp</span>
                            <input type="number" name="harga" class="form-control" placeholder="250000000" min="0">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Deskripsi Mobil</label>
                        <textarea name="deskripsi" class="form-control" rows="2" placeholder="Contoh: Mobil keluarga 7 penumpang, mesin 1.5L, transmisi CVT..."></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Foto Mobil <span style="color:#f87171;">*wajib</span></label>
                        <input type="file" name="foto" class="form-control" accept="image/*" required>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-add-car w-100">
                            <i class="bi bi-plus-lg me-1"></i>Tambah
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- ══════ Car Marketplace Grid ══════ -->
        <div class="mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h4 class="section-title mb-0"><span class="gradient-text"><i class="bi bi-grid-3x3-gap-fill me-2"></i>Showroom Mobil</span></h4>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form action="mobil/undo.php" method="POST" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="pop">
  
                               
                        </button>
                    </form>
                    <span class="badge bg-primary bg-opacity-25 text-info px-3 py-2 rounded-pill"><?= count($allCars) ?> unit tersedia</span>
                </div>
            </div>

            <?php if (empty($allCars)): ?>
                <div class="empty-state">
                    <i class="bi bi-car-front d-block"></i>
                    <h5 class="text-secondary">Belum ada mobil</h5>
                    <p>Tambahkan mobil pertama menggunakan form di atas.</p>
                </div>
            <?php else: ?>
                <div class="row g-3" id="showroomGrid">
                    <?php foreach ($allCars as $i => $d): ?>
                        <div class="col-md-6 col-lg-4 car-col">
                            <div class="car-card h-100 d-flex flex-column">
                                <button type="button" class="btn-close-expand" title="Perkecil kartu">
                                    <i class="bi bi-arrows-angle-contract"></i> Perkecil
                                </button>

                                <?php if ($i === 0): ?>
                                    <span class="badge-new">NEW</span>
                                <?php endif; ?>

                                <div class="car-card-main">
                                    <div class="car-media-wrap">
                                        <?php if (!empty($d['foto']) && file_exists("assets/upload/" . $d['foto'])): ?>
                                            <img src="assets/upload/<?= htmlspecialchars($d['foto']) ?>" class="car-card-img" alt="<?= htmlspecialchars($d['merek']) ?>">
                                        <?php else: ?>
                                            <div class="car-card-img d-flex align-items-center justify-content-center" style="background: rgba(255,255,255,0.03);">
                                                <i class="bi bi-image text-secondary" style="font-size: 3rem;"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="car-content-wrap flex-grow-1 d-flex flex-column">
                                        <div class="car-card-body flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start gap-2">
                                                <div class="car-title"><?= htmlspecialchars($d['merek']) ?></div>
                                                <span class="car-click-hint"><i class="bi bi-arrows-angle-expand me-1"></i>Lihat Spek</span>
                                            </div>

                                            <?php if (!empty($d['harga']) && $d['harga'] > 0): ?>
                                                <div class="car-price mb-2"><?= formatRupiah($d['harga']) ?></div>
                                            <?php else: ?>
                                                <div class="mb-2" style="font-size: 0.88rem; color: #64748b; font-style: italic;">Hubungi untuk harga</div>
                                            <?php endif; ?>

                                            <?php if (!empty($d['deskripsi'])): ?>
                                                <p class="car-desc mb-2"><?= nl2br(htmlspecialchars($d['deskripsi'])) ?></p>
                                            <?php else: ?>
                                                <p class="car-desc mb-2 fst-italic">Belum ada deskripsi spesifikasi untuk unit ini.</p>
                                            <?php endif; ?>

                                            <div class="car-meta mt-auto">
                                                <span class="car-meta-item">
                                                    <span class="color-dot" style="background-color: <?= htmlspecialchars(getHexColor($d['warna'])) ?>;"></span>
                                                    <?= htmlspecialchars($d['warna']) ?>
                                                </span>
                                                <span class="car-meta-item">
                                                    <i class="bi bi-calendar3"></i>
                                                    <?= date('d M Y', strtotime($d['created_at'])) ?>
                                                </span>
                                            </div>

                                            <!-- Panel Spesifikasi Detail (Muncul saat card diklik & melebar) -->
                                            <div class="car-spec-panel">
                                                <div class="fw-bold small text-info text-uppercase mb-2" style="letter-spacing: 0.8px;">
                                                    <i class="bi bi-card-checklist me-1"></i>Spesifikasi Unit
                                                </div>
                                                <div class="spec-grid">
                                                    <div class="spec-box">
                                                        <div class="spec-box-label">Merek / Model</div>
                                                        <div class="spec-box-val"><?= htmlspecialchars($d['merek']) ?></div>
                                                    </div>
                                                    <div class="spec-box">
                                                        <div class="spec-box-label">Warna Eksterior</div>
                                                        <div class="spec-box-val d-flex align-items-center gap-2">
                                                            <span class="color-dot" style="background-color: <?= htmlspecialchars(getHexColor($d['warna'])) ?>;"></span>
                                                            <span><?= htmlspecialchars($d['warna']) ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="spec-box">
                                                        <div class="spec-box-label">Harga Penawaran</div>
                                                        <div class="spec-box-val" style="color: #34d399;">
                                                            <?= (!empty($d['harga']) && $d['harga'] > 0) ? formatRupiah($d['harga']) : 'Negosiasi / Hubungi Kami' ?>
                                                        </div>
                                                    </div>
                                                    <div class="spec-box">
                                                        <div class="spec-box-label">Kode Unit &amp; Status</div>
                                                        <div class="spec-box-val">
                                                            #MBL-<?= str_pad($d['id'], 3, '0', STR_PAD_LEFT) ?>
                                                            <span class="badge bg-success bg-opacity-25 text-success ms-1" style="font-size: 0.7rem;">Ready Stock</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="car-actions">
                                            <a href="mobil/terjual.php?id=<?= $d['id'] ?>" class="btn-car-sold d-none text-decoration-none">
                                                <i class="bi bi-check2-circle me-1"></i>Terjual
                                            </a>
                                            <a href="mobil/edit.php?id=<?= $d['id'] ?>" class="btn-car-edit flex-fill text-center">
                                                <i class="bi bi-pencil-square me-1"></i>Edit
                                            </a>
                                            <a href="mobil/hapus.php?id=<?= $d['id'] ?>" onclick="return confirm('Hapus mobil <?= htmlspecialchars(addslashes($d['merek'])) ?>?')" class="btn-car-delete flex-fill text-center">
                                                <i class="bi bi-trash3 me-1"></i>Hapus
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    

    <!-- ══════ Scripts ══════ -->
    <script>
        // ── Color Picker sync ──
        (function() {
            const picker = document.getElementById('colorPickerTambah');
            const input = document.getElementById('colorInputTambah');
            const form = document.getElementById('formTambahMobil');

            if (picker && input) {
                picker.addEventListener('input', () => input.value = picker.value.toUpperCase());
                input.addEventListener('input', () => {
                    if (/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/.test(input.value.trim()))
                        picker.value = input.value.trim();
                });
                if (form) {
                    form.querySelectorAll('.swatch-btn').forEach(btn => {
                        btn.addEventListener('click', () => {
                            const c = btn.dataset.color;
                            picker.value = c;
                            input.value = c.toUpperCase();
                        });
                    });
                }
            }
        })();

        // ── Expand Car Card on Click ──
        (function() {
            const grid = document.getElementById('showroomGrid');
            if (!grid) return;

            function collapseAll() {
                grid.querySelectorAll('.car-col').forEach(col => {
                    col.classList.remove('col-12');
                    col.classList.add('col-md-6', 'col-lg-4');
                    const card = col.querySelector('.car-card');
                    if (card) card.classList.remove('expanded');
                });
            }

            grid.querySelectorAll('.car-card').forEach(card => {
                card.addEventListener('click', function(e) {
                    // Abaikan klik pada tombol aksi atau tombol Perkecil
                    if (e.target.closest('.car-actions, .btn-close-expand')) return;

                    if (card.classList.contains('expanded')) return;

                    collapseAll();

                    const col = card.closest('.car-col');
                    if (col) {
                        col.classList.remove('col-md-6', 'col-lg-4');
                        col.classList.add('col-12');
                    }
                    card.classList.add('expanded');

                    setTimeout(() => {
                        card.scrollIntoView({
                            behavior: 'smooth',
                            block: 'nearest'
                        });
                    }, 100);
                });

                const closeBtn = card.querySelector('.btn-close-expand');
                if (closeBtn) {
                    closeBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        collapseAll();
                    });
                }

            });
        })();

        <?php if ($flash): ?>
            Swal.fire({
                title: <?= json_encode($flash['title'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
                text: <?= json_encode($flash['text'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
                icon: <?= json_encode($flash['icon'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
                background: '#1e293b',
                color: '#f1f5f9',
                confirmButtonColor: '#10b981',
                confirmButtonText: 'Oke',
                backdrop: 'rgba(2, 6, 23, 0.75)',
                customClass: {
                    popup: 'border border-light border-opacity-10 rounded-4 shadow-lg'
                }
            });
        <?php endif; ?>

        // ── Chart.js ──
        <?php if (!empty($chartLabels)): ?>
            new Chart(document.getElementById('chartMobil'), {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode($chartLabels) ?>,
                    datasets: [{
                        data: <?= json_encode($chartData) ?>,
                        backgroundColor: <?= json_encode($chartColors) ?>,
                        borderColor: '#1e293b',
                        borderWidth: 3,
                        hoverOffset: 10
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: '#94a3b8',
                                padding: 16,
                                font: {
                                    size: 13
                                }
                            }
                        }
                    }
                }
            });
        <?php endif; ?>
    </script>

</body>

</html>