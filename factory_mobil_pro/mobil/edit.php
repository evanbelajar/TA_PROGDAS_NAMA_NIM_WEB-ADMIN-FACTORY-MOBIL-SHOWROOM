<?php
include __DIR__ . '/../auth/cek.php';
include __DIR__ . '/../config/koneksi.php';

$id = (int) ($_GET['id'] ?? 0);
$data = getMobilById($id);

if (!$data) {
    header("Location: ../dashboard.php");
    exit;
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $merek     = trim($_POST['merek'] ?? '');
    $warna     = trim($_POST['warna'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $harga     = (int) ($_POST['harga'] ?? 0);
    $namaFoto  = $data['foto'] ?? '';

    // Jika user mengupload foto baru
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $targetDir = __DIR__ . "/../assets/upload/";
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $namaFotoBaru = time() . '_' . uniqid() . '.' . $ext;

        if (move_uploaded_file($_FILES['foto']['tmp_name'], $targetDir . $namaFotoBaru)) {
            if (!empty($namaFoto) && file_exists($targetDir . $namaFoto)) {
                unlink($targetDir . $namaFoto);
            }
            $namaFoto = $namaFotoBaru;
        }
    }

    if ($merek === '' || $warna === '') {
        $error = 'Merek dan warna tidak boleh kosong!';
    } else {
        $list = getListMobil();
        foreach ($list as &$item) {
            if ((int)($item['id'] ?? 0) === $id) {
                $item['merek']     = $merek;
                $item['warna']     = $warna;
                $item['deskripsi'] = $deskripsi;
                $item['harga']     = $harga;
                $item['foto']      = $namaFoto;
                break;
            }
        }
        unset($item);
        saveListMobil($list);
        header("Location: ../dashboard.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Mobil — Factory Mobil Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%);
            min-height: 100vh;
            color: #e2e8f0;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        .edit-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            overflow: hidden;
        }

        .edit-header {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            padding: 18px 24px;
            color: #fff;
        }

        .edit-body {
            padding: 28px;
        }

        .form-control,
        .form-select {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #e2e8f0;
            border-radius: 10px;
        }

        .form-control:focus,
        .form-select:focus {
            background: rgba(255, 255, 255, 0.1);
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);
            color: #f1f5f9;
        }

        .form-control::placeholder {
            color: #64748b;
        }

        .form-label {
            color: #94a3b8;
            font-size: 0.82rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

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

        .btn-save {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            border: none;
            color: #fff;
            border-radius: 10px;
            padding: 10px 24px;
            font-weight: 600;
        }

        .btn-save:hover {
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
            color: #fff;
        }

        .btn-back {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #94a3b8;
            border-radius: 10px;
            padding: 10px 24px;
        }

        .btn-back:hover {
            background: rgba(255, 255, 255, 0.12);
            color: #e2e8f0;
        }

        .current-foto {
            border-radius: 12px;
            border: 2px solid rgba(255, 255, 255, 0.1);
        }

        .input-group-text {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #94a3b8;
        }
    </style>
</head>

<body>
    <div class="container py-5" style="max-width: 650px;">
        <div class="edit-card">
            <div class="edit-header">
                <h4 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Data Mobil</h4>
            </div>
            <div class="edit-body">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger border-0" style="background:rgba(239,68,68,0.15);color:#fca5a5;"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Merek / Nama Mobil</label>
                        <input type="text" name="merek" class="form-control" value="<?= htmlspecialchars($data['merek']) ?>" required>
                    </div>

                    <div class="mb-3" id="editColorContainer">
                        <label class="form-label">Warna (Palet / Hex)</label>
                        <div class="input-group">
                            <input type="color" id="colorPickerEdit" class="form-control form-control-color" value="<?= htmlspecialchars(getHexColor($data['warna'])) ?>" style="width: 44px; flex: none; cursor: pointer;">
                            <input type="text" id="colorInputEdit" name="warna" class="form-control font-monospace" value="<?= htmlspecialchars($data['warna']) ?>" required>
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

                    <div class="mb-3">
                        <label class="form-label">Harga (Opsional, dalam Rupiah)</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" name="harga" class="form-control" value="<?= (int)$data['harga'] ?>" min="0">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Deskripsi Mobil</label>
                        <textarea name="deskripsi" class="form-control" rows="3" placeholder="Deskripsi singkat mobil..."><?= htmlspecialchars($data['deskripsi'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Foto Saat Ini</label>
                        <div class="mb-2">
                            <?php if (!empty($data['foto']) && file_exists(__DIR__ . "/../assets/upload/" . $data['foto'])): ?>
                                <img src="../assets/upload/<?= htmlspecialchars($data['foto']) ?>" width="180" class="current-foto">
                            <?php else: ?>
                                <span class="badge bg-secondary">Tidak ada foto</span>
                            <?php endif; ?>
                        </div>
                        <label class="form-label">Ganti Foto (Opsional)</label>
                        <input type="file" name="foto" class="form-control" accept="image/*">
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-save"><i class="bi bi-check-lg me-1"></i>Simpan Perubahan</button>
                        <a href="../dashboard.php" class="btn btn-back"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const picker = document.getElementById('colorPickerEdit');
            const input = document.getElementById('colorInputEdit');
            const container = document.getElementById('editColorContainer');
            if (picker && input) {
                picker.addEventListener('input', () => input.value = picker.value.toUpperCase());
                input.addEventListener('input', () => {
                    if (/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/.test(input.value.trim()))
                        picker.value = input.value.trim();
                });
                if (container) {
                    container.querySelectorAll('.swatch-btn').forEach(btn => {
                        btn.addEventListener('click', () => {
                            const c = btn.dataset.color;
                            picker.value = c;
                            input.value = c.toUpperCase();
                        });
                    });
                }
            }
        })();
    </script>
</body>

</html>