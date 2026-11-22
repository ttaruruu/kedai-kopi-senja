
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

// Ambil koneksi database
require_once "../../config/database.php";

// Login hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Metode tidak diizinkan."
    ]);
    exit;
}

// Baca data JSON dari aplikasi
$data = json_decode(file_get_contents("php://input"), true);

$nomor_hp = trim($data['nomor_hp'] ?? '');
$password = $data['password'] ?? '';

// Pastikan kedua kolom sudah diisi
if ($nomor_hp === '' || $password === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Nomor HP dan password wajib diisi."
    ]);
    exit;
}

// Cari akun berdasarkan nomor HP
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, nama, nomor_hp, password, wajib_ganti_password
     FROM pelanggan
     WHERE nomor_hp = ?"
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
$pelanggan = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Cocokkan password dengan hash di database
if (!$pelanggan || !password_verify($password, $pelanggan['password'])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Nomor HP atau password salah."
    ]);
    exit;
}

// Buat token acak untuk sesi login
$token = bin2hex(random_bytes(32));

// Simpan token ke akun pelanggan
$stmt = mysqli_prepare(
    $conn,
    "UPDATE pelanggan SET token = ? WHERE id = ?"
);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal menyiapkan token."
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "si", $token, $pelanggan['id']);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal menyimpan token login."
    ]);
    exit;
}

mysqli_stmt_close($stmt);

// Kirim token dan data pelanggan ke aplikasi
echo json_encode([
    "success" => true,
    "message" => "Login berhasil.",
    "token" => $token,
    "pelanggan" => [
        "id" => (int) $pelanggan['id'],
        "nama" => $pelanggan['nama'],
        "nomor_hp" => $pelanggan['nomor_hp'],
        "wajib_ganti_password" => (int) $pelanggan['wajib_ganti_password']
    ]
]);
