
<?php

// Biar aplikasi mobile menerima jawaban dalam bentuk JSON
header("Content-Type: application/json");

// Ambil koneksi database
require_once "../../config/database.php";


// Daftar menu cukup diambil lewat GET
// Karena aplikasi hanya perlu membaca data, bukan mengubahnya
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Metode tidak diizinkan."
    ]);
    exit;
}


// Ambil menu yang masih aktif untuk ditampilkan ke pelanggan
$query = "
    SELECT id, nama_menu, kategori, deskripsi, harga
    FROM menu
    WHERE status = 'Aktif'
    ORDER BY nama_menu ASC
";

$result = mysqli_query($conn, $query);


// Kalau query gagal, kasih tahu aplikasi
if (!$result) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal mengambil daftar menu."
    ]);
    exit;
}


// Masukkan semua menu ke dalam array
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


// Kirim daftar menu ke aplikasi mobile
echo json_encode([
    "success" => true,
    "message" => "Daftar menu berhasil diambil.",
    "jumlah" => count($daftar_menu),
    "data" => $daftar_menu
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
