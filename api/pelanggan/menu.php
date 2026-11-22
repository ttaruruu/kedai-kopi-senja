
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
header("Content-Type: application/json");

// Ambil koneksi database
require_once "../../config/database.php";

// Daftar menu hanya boleh diambil lewat GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Metode tidak diizinkan."
    ]);
    exit;
}

// Ambil menu yang masih aktif
$query = "
    SELECT id, nama_menu, kategori, deskripsi, harga
    FROM menu
    WHERE status = 'Aktif'
    ORDER BY nama_menu ASC
";

$result = mysqli_query($conn, $query);

// Cek apakah query berhasil
if (!$result) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal mengambil daftar menu."
    ]);
    exit;
}

// Masukkan semua menu ke array
$daftar_menu = [];

while ($menu = mysqli_fetch_assoc($result)) {
    $daftar_menu[] = [
        "id" => (int) $menu['id'],
        "nama_menu" => $menu['nama_menu'],
        "kategori" => $menu['kategori'],
        "deskripsi" => $menu['deskripsi'],
        "harga" => (float) $menu['harga']
    ];
}

// Kirim daftar menu ke aplikasi
echo json_encode([
    "success" => true,
    "message" => "Daftar menu berhasil diambil.",
    "jumlah" => count($daftar_menu),
    "data" => $daftar_menu
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
