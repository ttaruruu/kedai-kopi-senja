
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

// Profil hanya bisa dibuka lewat GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Metode tidak diizinkan."
    ]);
    exit;
}

// Ambil identitas pelanggan dari token yang dikirim aplikasi
$pelanggan = cekTokenPelanggan($conn);

// Kirim data profil pelanggan
echo json_encode([
    "success" => true,
    "message" => "Profil berhasil diambil.",
    "pelanggan" => [
        "id" => (int) $pelanggan['id'],
        "nama" => $pelanggan['nama'],
        "nomor_hp" => $pelanggan['nomor_hp'],
        "wajib_ganti_password" => (int) $pelanggan['wajib_ganti_password']
    ]
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
