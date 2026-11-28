<?php
include __DIR__ . '/../config/koneksi.php';

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $list = getListMobil();
    $newList = [];
    foreach ($list as $item) {
        if ((int)($item['id'] ?? 0) === $id) {
            // Hapus file foto dari assets/upload jika ada
            if (!empty($item['foto'])) {
                $filePath = __DIR__ . "/../assets/upload/" . $item['foto'];
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }
        } else {
            $newList[] = $item;
        }
    }
    saveListMobil($newList);
}

header("Location: ../dashboard.php");
exit;
