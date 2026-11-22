
<?php

// File ini dipakai API lain untuk mengecek login pelanggan

function cekTokenPelanggan($conn)
{
    // Ambil header yang dikirim aplikasi
    $headers = function_exists('getallheaders')
        ? getallheaders()
        : [];

    // Ambil token dari header Authorization
    $authorization = $headers['Authorization']
        ?? $headers['authorization']
        ?? $_SERVER['HTTP_AUTHORIZATION']
        ?? '';

    // Pastikan formatnya Bearer token
    if (!preg_match('/^Bearer\s+(.+)$/i', $authorization, $cocok)) {
        http_response_code(401);
        echo json_encode([
            "success" => false,
            "message" => "Token login tidak ditemukan."
        ]);
        exit;
    }

    $token = trim($cocok[1]);

    // Cari pelanggan berdasarkan token
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, nama, nomor_hp, wajib_ganti_password
         FROM pelanggan
         WHERE token = ?
         LIMIT 1"
    );

    if (!$stmt) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Gagal memeriksa token."
        ]);
        exit;
    }

    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $pelanggan = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    // Tolak akses kalau token tidak cocok
    if (!$pelanggan) {
        http_response_code(401);
        echo json_encode([
            "success" => false,
            "message" => "Token tidak valid. Silakan login kembali."
        ]);
        exit;
    }

    // Kembalikan data pelanggan untuk dipakai API lain
    return $pelanggan;
}
