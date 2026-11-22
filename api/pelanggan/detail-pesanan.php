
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

// Ambil koneksi database dan pengecekan login
require_once "../../config/database.php";
require_once "auth.php";

// Detail pesanan hanya bisa diambil lewat GET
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

// Ambil ID pesanan dari URL
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "ID pesanan tidak valid."
    ]);
    exit;
}

// Pastikan pesanan milik pelanggan yang sedang login
$stmt = mysqli_prepare($conn, "
    SELECT
        id,
        nomor_meja,
        subtotal,
        biaya_layanan,
        pajak,
        total,
        metode_pembayaran,
        status,
        tanggal_pesanan
    FROM pesanan
    WHERE id = ? AND pelanggan_id = ?
    LIMIT 1
");

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal mengambil data pesanan."
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "ii", $id, $pelanggan_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$pesanan = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Jangan tampilkan pesanan milik akun lain
if (!$pesanan) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "Pesanan tidak ditemukan."
    ]);
    exit;
}

// Ambil rincian menu dalam pesanan
$stmt = mysqli_prepare($conn, "
    SELECT
        menu_id,
        nama_menu,
        harga,
        jumlah,
        subtotal
    FROM detail_pesanan
    WHERE pesanan_id = ?
");

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal mengambil detail pesanan."
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$detail = [];

// Susun rincian menu agar mudah dibaca aplikasi
while ($row = mysqli_fetch_assoc($result)) {
    $detail[] = [
        "menu_id" => (int) $row['menu_id'],
        "nama_menu" => $row['nama_menu'],
        "harga" => (float) $row['harga'],
        "jumlah" => (int) $row['jumlah'],
        "subtotal" => (float) $row['subtotal']
    ];
}

mysqli_stmt_close($stmt);

// Gabungkan informasi pesanan dan detail menunya
echo json_encode([
    "success" => true,
    "message" => "Detail pesanan berhasil diambil.",
    "pesanan" => [
        "id" => (int) $pesanan['id'],
        "nomor_meja" => (int) $pesanan['nomor_meja'],
        "status" => $pesanan['status'],
        "tanggal_pesanan" => $pesanan['tanggal_pesanan'],
        "metode_pembayaran" => $pesanan['metode_pembayaran'],
        "subtotal" => (float) $pesanan['subtotal'],
        "biaya_layanan" => (float) $pesanan['biaya_layanan'],
        "pajak" => (float) $pesanan['pajak'],
        "total" => (float) $pesanan['total'],
        "detail" => $detail
    ]
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
