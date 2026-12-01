<?php
include __DIR__ . '/../auth/cek.php';
include __DIR__ . '/../config/koneksi.php';

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $list = getListMobil();
    $newList = [];
    $removedItem = null;

    foreach ($list as $item) {
        if ((int)($item['id'] ?? 0) === $id) {
            $removedItem = $item;
        } else {
            $newList[] = $item;
        }
    }

    if ($removedItem !== null) {
        saveListMobil($newList);
        // Push ke Stack (LIFO) agar bisa dikembalikan dengan tombol Undo
        pushToHistoryStack($removedItem, 'hapus');

        $_SESSION['flash'] = [
            'icon'  => 'info',
            'title' => 'Unit Dihapus',
            'text'  => ($removedItem['merek'] ?? 'Mobil') . ' masuk ke Riwayat Stack. Klik Undo jika ingin mengembalikan.',
        ];
    }
}

header("Location: ../dashboard.php");
exit;
