
<?php

// Izinkan Flutter Web mengakses API selama pengembangan
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Layani pemeriksaan awal dari browser
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Respons API berbentuk JSON
header("Content-Type: application/json; charset=UTF-8");

// Ambil koneksi database dan fungsi pengecekan token
require_once '../../config/database.php';
require_once 'auth.php';

// Riwayat hanya bisa diakses lewat GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Metode tidak diizinkan."
    ]);
    exit;
}

// Pastikan pelanggan sudah login
$pelanggan = cekTokenPelanggan($conn);
$pelanggan_id = (int) $pelanggan['id'];

// Ambil pesanan milik pelanggan yang sedang login
$stmt = mysqli_prepare($conn, "
    SELECT
        p.id,
        p.nomor_meja,
        p.subtotal,
        p.biaya_layanan,
        p.pajak,
        p.total,
        p.metode_pembayaran,
        p.status,
        p.tanggal_pesanan,
        dp.menu_id,
        dp.nama_menu,
        dp.harga,
        dp.jumlah,
        dp.subtotal AS subtotal_menu
    FROM pesanan p
    LEFT JOIN detail_pesanan dp ON dp.pesanan_id = p.id
    WHERE p.pelanggan_id = ?
    ORDER BY p.tanggal_pesanan DESC, p.id DESC
");

// Periksa apakah query berhasil disiapkan
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal mengambil riwayat pesanan."
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $pelanggan_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$riwayat = [];

// Gabungkan beberapa baris detail ke dalam satu pesanan
while ($row = mysqli_fetch_assoc($result)) {
    $id = (int) $row['id'];

    // Data utama pesanan cukup dibuat sekali
    if (!isset($riwayat[$id])) {
        $riwayat[$id] = [
            "id" => $id,
            "nomor_meja" => (int) $row['nomor_meja'],
            "status" => $row['status'],
            "tanggal_pesanan" => $row['tanggal_pesanan'],
            "metode_pembayaran" => $row['metode_pembayaran'],
            "subtotal" => (float) $row['subtotal'],
            "biaya_layanan" => (float) $row['biaya_layanan'],
            "pajak" => (float) $row['pajak'],
            "total" => (float) $row['total'],
            "detail" => []
        ];
    }

    // Tambahkan menu kalau pesanan punya detail
    if ($row['menu_id'] !== null) {
        $riwayat[$id]['detail'][] = [
            "menu_id" => (int) $row['menu_id'],
            "nama_menu" => $row['nama_menu'],
            "harga" => (float) $row['harga'],
            "jumlah" => (int) $row['jumlah'],
            "subtotal" => (float) $row['subtotal_menu']
        ];
    }
}

mysqli_stmt_close($stmt);

// Ubah hasil menjadi array biasa supaya rapi dalam JSON
$riwayat = array_values($riwayat);

// Kirim riwayat ke aplikasi
echo json_encode([
    "success" => true,
    "message" => "Riwayat pesanan berhasil diambil.",
    "jumlah" => count($riwayat),
    "riwayat" => $riwayat
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

?>
