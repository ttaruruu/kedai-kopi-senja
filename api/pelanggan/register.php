
<?php

// Biar aplikasi mobile tahu kalau respons dari API ini berbentuk JSON
header("Content-Type: application/json");

// Ambil koneksi database dari folder config
require_once "../../config/database.php";


// Pendaftaran cuma boleh dilakukan lewat POST
// Soalnya data pelanggan dikirim lewat request, bukan dari URL
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Metode tidak diizinkan."
    ]);
    exit;
}


// Ambil data JSON yang dikirim aplikasi mobile
$data = json_decode(file_get_contents("php://input"), true);

// Masukkan data ke variabel supaya lebih gampang dipakai
$nama = trim($data['nama'] ?? '');
$nomor_hp = trim($data['nomor_hp'] ?? '');
$password = $data['password'] ?? '';


// Cek dulu, siapa tahu ada data yang belum diisi
if ($nama === '' || $nomor_hp === '' || $password === '') {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Semua data wajib diisi."
    ]);
    exit;
}


// Nomor HP harus angka dan minimal 10 digit
if (!preg_match('/^[0-9]{10,20}$/', $nomor_hp)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Nomor HP harus berupa 10–20 digit angka."
    ]);
    exit;
}


// Sesuai aturan modul, password minimal 8 karakter
if (strlen($password) < 8) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Password minimal 8 karakter."
    ]);
    exit;
}


// Cek apakah nomor HP sudah pernah dipakai akun lain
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


// Kalau nomor HP sudah ada, pendaftaran dihentikan
if (mysqli_num_rows($result) > 0) {
    http_response_code(409);
    echo json_encode([
        "success" => false,
        "message" => "Nomor HP sudah terdaftar."
    ]);
    exit;
}

mysqli_stmt_close($stmt);


// Password jangan disimpan dalam bentuk asli
// password_hash() mengubahnya jadi hash supaya lebih aman
$password_hash = password_hash($password, PASSWORD_DEFAULT);


// Simpan data pelanggan baru ke database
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


// Kirim hasil pendaftaran ke aplikasi mobile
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
