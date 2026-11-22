
<?php

// Biar aplikasi menerima jawaban dalam bentuk JSON
header("Content-Type: application/json");

// Ambil koneksi database
require_once "../../config/database.php";

// Ambil fungsi pengecekan token
require_once "auth.php";


// Logout hanya menerima request POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Metode tidak diizinkan."
    ]);
    exit;
}


// Pastikan token benar-benar milik pelanggan yang login
$pelanggan = cekTokenPelanggan($conn);


// Hapus token supaya sesi login sebelumnya tidak bisa dipakai lagi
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