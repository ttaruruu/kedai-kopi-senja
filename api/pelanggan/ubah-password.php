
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
header("Content-Type: application/json; charset=UTF-8");

// Ambil koneksi database dan fungsi pengecekan token
require_once "../../config/database.php";
require_once "auth.php";

// Ubah password hanya boleh lewat POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Metode tidak diizinkan."
    ]);
    exit;
}

// Pastikan pelanggan sudah login
$pelanggan = cekTokenPelanggan($conn);

// Baca password yang dikirim aplikasi
$data = json_decode(file_get_contents("php://input"), true);

$password_lama = $data['password_lama'] ?? '';
$password_baru = $data['password_baru'] ?? '';

// Kedua password wajib diisi
if ($password_lama === '' || $password_baru === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Password lama dan password baru wajib diisi."
    ]);
    exit;
}

// Password baru minimal 8 karakter
if (strlen($password_baru) < 8) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Password baru minimal 8 karakter."
    ]);
    exit;
}

// Ambil password lama yang tersimpan di database
$stmt = mysqli_prepare(
    $conn,
    "SELECT password FROM pelanggan WHERE id = ?"
);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal memeriksa password."
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $pelanggan['id']);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data_akun = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Pastikan password lama yang dimasukkan benar
if (!$data_akun || !password_verify($password_lama, $data_akun['password'])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Password lama tidak sesuai."
    ]);
    exit;
}

// Ubah password baru menjadi hash sebelum disimpan
$password_hash = password_hash($password_baru, PASSWORD_DEFAULT);

// Simpan password baru dan tandai bahwa pelanggan tidak wajib mengganti lagi
$stmt = mysqli_prepare(
    $conn,
    "UPDATE pelanggan
     SET password = ?, wajib_ganti_password = 0
     WHERE id = ?"
);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Gagal menyiapkan perubahan password."
    ]);
    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "si",
    $password_hash,
    $pelanggan['id']
);

// Kirim hasil perubahan ke aplikasi
if (mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "success" => true,
        "message" => "Password berhasil diubah."
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Password gagal diubah."
    ]);
}

mysqli_stmt_close($stmt);

?>
