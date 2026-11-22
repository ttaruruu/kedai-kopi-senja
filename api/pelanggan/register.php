
<?php

// Izinkan Flutter Web mengakses API selama pengembangan
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Browser biasanya mengirim OPTIONS dulu sebelum POST
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Respons API berbentuk JSON
header("Content-Type: application/json");

// Ambil koneksi database
require_once "../../config/database.php";

// Pendaftaran cuma boleh lewat POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Metode tidak diizinkan."
    ]);
    exit;
}

// Ambil data JSON dari aplikasi
$data = json_decode(file_get_contents("php://input"), true);

// Masukkan data ke variabel
$nama = trim($data['nama'] ?? '');
$nomor_hp = trim($data['nomor_hp'] ?? '');
$password = $data['password'] ?? '';

// Cek data wajib
if ($nama === '' || $nomor_hp === '' || $password === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Semua data wajib diisi."
    ]);
    exit;
}

// Nomor HP harus 10–20 digit angka
if (!preg_match('/^[0-9]{10,20}$/', $nomor_hp)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Nomor HP harus berupa 10–20 digit angka."
    ]);
    exit;
}

// Password minimal 8 karakter
if (strlen($password) < 8) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Password minimal 8 karakter."
    ]);
    exit;
}

// Cek apakah nomor HP sudah terdaftar
$stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM pelanggan WHERE nomor_hp = ?"
);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal menyiapkan query."
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "s", $nomor_hp);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Kalau nomor sudah dipakai, hentikan pendaftaran
if (mysqli_num_rows($result) > 0) {
    http_response_code(409);
    echo json_encode([
        "success" => false,
        "message" => "Nomor HP sudah terdaftar."
    ]);
    mysqli_stmt_close($stmt);
    exit;
}

mysqli_stmt_close($stmt);

// Simpan password dalam bentuk hash
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Masukkan pelanggan baru ke database
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO pelanggan (nama, nomor_hp, password)
     VALUES (?, ?, ?)"
);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal menyiapkan penyimpanan."
    ]);
    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "sss",
    $nama,
    $nomor_hp,
    $password_hash
);

// Kirim hasil pendaftaran ke aplikasi
if (mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "success" => true,
        "message" => "Pendaftaran berhasil."
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Pendaftaran gagal."
    ]);
}

mysqli_stmt_close($stmt);
