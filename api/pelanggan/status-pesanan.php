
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

// Status pesanan hanya diambil lewat GET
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

// Ambil ID pesanan yang ingin dipantau
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "ID pesanan tidak valid."
    ]);
    exit;
}

// Ambil status hanya jika pesanan milik pelanggan yang login
$stmt = mysqli_prepare($conn, "
    SELECT id, status, tanggal_pesanan
    FROM pesanan
    WHERE id = ? AND pelanggan_id = ?
    LIMIT 1
");

// Periksa apakah query berhasil disiapkan
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal mengambil status pesanan."
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "ii", $id, $pelanggan_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$pesanan = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Jangan sampai pelanggan bisa memantau pesanan akun lain
if (!$pesanan) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "Pesanan tidak ditemukan."
    ]);
    exit;
}

// Kirim status pesanan ke aplikasi
echo json_encode([
    "success" => true,
    "message" => "Status pesanan berhasil diambil.",
    "pesanan" => [
        "id" => (int) $pesanan['id'],
        "status" => $pesanan['status'],
        "tanggal_pesanan" => $pesanan['tanggal_pesanan']
    ]
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

?>
