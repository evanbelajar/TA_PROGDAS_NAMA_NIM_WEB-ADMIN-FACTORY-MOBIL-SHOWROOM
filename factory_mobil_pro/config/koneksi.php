<?php
/**
 * Konfigurasi Database Berbasis List (JSON Flat-File)
 * Tidak memerlukan MySQL / XAMPP database server!
 */

$mobilDbPath = __DIR__ . '/../data/mobil.json';
$adminDbPath = __DIR__ . '/../data/admin.json';


/**
 * Mengambil semua data list mobil
 */
function getListMobil() {
    global $mobilDbPath;
    if (!file_exists($mobilDbPath)) {
        return [];
    }
    $json = file_get_contents($mobilDbPath);
    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

/**
 * Menyimpan data list mobil ke file JSON
 */
function saveListMobil($list) {
    global $mobilDbPath;
    $dir = dirname($mobilDbPath);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    return file_put_contents($mobilDbPath, json_encode(array_values($list), JSON_PRETTY_PRINT));
}

/**
 * Mengambil satu mobil berdasarkan ID
 */
function getMobilById($id) {
    $list = getListMobil();
    foreach ($list as $item) {
        if ((int)($item['id'] ?? 0) === (int)$id) {
            return $item;
        }
    }
    return null;
}

/**

/**
 * Mengambil semua akun admin
 */
function getListAdmin() {
    global $adminDbPath;
    if (!file_exists($adminDbPath)) {
        // Fallback default jika file belum dibuat
        return [
            ['id' => 1, 'username' => 'admin', 'password' => md5('admin123')],
            ['id' => 2, 'username' => 'evan', 'password' => md5('evan1234')]
        ];
    }
    $json = file_get_contents($adminDbPath);
    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

/**
 * Menyimpan list akun admin
 */
function saveListAdmin($list) {
    global $adminDbPath;
    $dir = dirname($adminDbPath);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    return file_put_contents($adminDbPath, json_encode(array_values($list), JSON_PRETTY_PRINT));
}

if (!function_exists('getHexColor')) {
    /**
     * Konversi nama warna umum atau kode warna ke format hex CSS
     */
    function getHexColor($warna) {
        $map = [
            'hitam'   => '#000000',
            'putih'   => '#ffffff',
            'merah'   => '#dc2626',
            'biru'    => '#2563eb',
            'silver'  => '#a8a29e',
            'abu-abu' => '#4b5563',
            'abu'     => '#4b5563',
            'hijau'   => '#16a34a',
            'kuning'  => '#facc15',
            'oranye'  => '#ea580c',
            'orange'  => '#ea580c',
            'cokelat' => '#78350f',
            'coklat'  => '#78350f',
            'emas'    => '#d97706',
        ];
        $clean = strtolower(trim((string)$warna));
        if (isset($map[$clean])) {
            return $map[$clean];
        }
        if (preg_match('/^#([a-f0-9]{3}|[a-f0-9]{6})$/i', (string)$warna)) {
            return $warna;
        }
        return '#64748b'; // Fallback warna netral
    }
}

if (!function_exists('formatRupiah')) {
    /**
     * Format angka integer ke tampilan Rupiah
     */
    function formatRupiah($angka) {
        if ($angka <= 0) return '-';
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }
}
