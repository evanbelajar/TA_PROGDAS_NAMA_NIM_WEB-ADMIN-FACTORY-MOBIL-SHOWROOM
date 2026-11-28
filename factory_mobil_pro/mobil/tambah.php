<?php
include __DIR__ . '/../config/koneksi.php';

// Foto WAJIB
if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
    header("Location: ../dashboard.php?error=foto");
    exit;
}

$targetDir = __DIR__ . "/../assets/upload/";
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0777, true);
}

$ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
$namaFoto = time() . '_' . uniqid() . '.' . $ext;

move_uploaded_file(
    $_FILES['foto']['tmp_name'],
    $targetDir . $namaFoto
);

$merek     = trim($_POST['merek'] ?? '');
$warna     = trim($_POST['warna'] ?? '#000000');
$deskripsi = trim($_POST['deskripsi'] ?? '');
$harga     = (int) ($_POST['harga'] ?? 0);

if ($merek !== '' && $warna !== '') {
    $list = getListMobil();

    // Hitung ID baru (auto increment)
    $maxId = 0;
    foreach ($list as $item) {
        if ((int)($item['id'] ?? 0) > $maxId) {
            $maxId = (int)$item['id'];
        }
    }
    $newId = $maxId + 1;

    $list[] = [
        'id'         => $newId,
        'merek'      => $merek,
        'warna'      => $warna,
        'deskripsi'  => $deskripsi,
        'harga'      => $harga,
        'foto'       => $namaFoto,
        'created_at' => date('Y-m-d H:i:s')
    ];

    saveListMobil($list);
}

header("Location: ../dashboard.php");
exit;
