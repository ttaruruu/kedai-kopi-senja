
<?php

// Izinkan Flutter Web mengakses API selama pengembangan
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Layani pemeriksaan awal dari browser
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Respons API berbentuk JSON
header("Content-Type: application/json");

// Ambil koneksi database dan fungsi pengecekan token
require_once "../../config/database.php";
require_once "auth.php";

// Logout hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Metode tidak diizinkan."
    ]);
    exit;
}

// Pastikan token benar-benar milik pelanggan
$pelanggan = cekTokenPelanggan($conn);

// Hapus token agar sesi sebelumnya tidak bisa digunakan lagi
$stmt = mysqli_prepare(
    $conn,
    "UPDATE pelanggan SET token = NULL WHERE id = ?"
);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal menyiapkan proses logout."
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $pelanggan['id']);

// Kirim hasil logout ke aplikasi
if (mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "success" => true,
        "message" => "Logout berhasil."
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Logout gagal."
    ]);
}

mysqli_stmt_close($stmt);
