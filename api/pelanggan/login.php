
<?php

// Biar aplikasi menerima jawaban dalam bentuk JSON
header("Content-Type: application/json");

// Ambil koneksi database
require_once "../../config/database.php";

// Login hanya menerima data lewat POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Metode tidak diizinkan."
    ]);
    exit;
}

// Baca data yang dikirim aplikasi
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

// Cek akun dan cocokkan password dengan hash di database
if (!$pelanggan || !password_verify($password, $pelanggan['password'])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Nomor HP atau password salah."
    ]);
    exit;
}

// Kirim data pelanggan yang berhasil login
echo json_encode([
    "success" => true,
    "message" => "Login berhasil.",
    "pelanggan" => [
        "id" => $pelanggan['id'],
        "nama" => $pelanggan['nama'],
        "nomor_hp" => $pelanggan['nomor_hp'],
        "wajib_ganti_password" => (int) $pelanggan['wajib_ganti_password']
    ]
]);
