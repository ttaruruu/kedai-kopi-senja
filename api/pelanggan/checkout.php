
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

// Ambil koneksi database dan pengecekan login
require_once "../../config/database.php";
require_once "auth.php";

// Checkout hanya menerima request POST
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


// Baca data keranjang yang dikirim aplikasi
$data = json_decode(file_get_contents("php://input"), true);

$nomor_meja = (int) ($data['nomor_meja'] ?? 0);
$metode_pembayaran = $data['metode_pembayaran'] ?? '';
$items = $data['items'] ?? [];


// Periksa nomor meja yang dipilih
if ($nomor_meja < 1 || $nomor_meja > 10) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Nomor meja harus antara 1 sampai 10."
    ]);
    exit;
}


// Pastikan metode pembayaran sesuai pilihan di modul
if (!in_array($metode_pembayaran, ['Tunai', 'QRIS'], true)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Metode pembayaran tidak valid."
    ]);
    exit;
}


// Keranjang tidak boleh kosong
if (!is_array($items) || count($items) === 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Keranjang masih kosong."
    ]);
    exit;
}


// Gabungkan menu yang sama dan periksa jumlahnya
$keranjang = [];

foreach ($items as $item) {
    $menu_id = (int) ($item['menu_id'] ?? 0);
    $jumlah = (int) ($item['jumlah'] ?? 0);

    if ($menu_id <= 0 || $jumlah < 1 || $jumlah > 99) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Data menu atau jumlah tidak valid."
        ]);
        exit;
    }

    $keranjang[$menu_id] = ($keranjang[$menu_id] ?? 0) + $jumlah;

    if ($keranjang[$menu_id] > 99) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Jumlah setiap menu maksimal 99."
        ]);
        exit;
    }
}


// Siapkan variabel untuk menghitung pesanan
$daftar_menu = [];
$kebutuhan_bahan = [];
$subtotal = 0;


mysqli_begin_transaction($conn);

try {

    // Kunci akun pelanggan supaya dua checkout bersamaan tidak membuat
    // dua pesanan Baru untuk akun yang sama
    $kunci_pelanggan = mysqli_prepare(
        $conn,
        "SELECT id FROM pelanggan WHERE id = ? FOR UPDATE"
    );

    mysqli_stmt_bind_param(
        $kunci_pelanggan,
        "i",
        $pelanggan['id']
    );

    mysqli_stmt_execute($kunci_pelanggan);

    $akun = mysqli_stmt_get_result($kunci_pelanggan);
    $akun_ada = mysqli_fetch_assoc($akun);

    mysqli_stmt_close($kunci_pelanggan);

    if (!$akun_ada) {
        throw new Exception("Akun pelanggan tidak ditemukan.");
    }


    // Pelanggan hanya boleh punya satu pesanan berstatus Baru
    $cek_pesanan = mysqli_prepare(
        $conn,
        "SELECT id FROM pesanan
         WHERE pelanggan_id = ? AND status = 'Baru'
         LIMIT 1"
    );

    mysqli_stmt_bind_param(
        $cek_pesanan,
        "i",
        $pelanggan['id']
    );

    mysqli_stmt_execute($cek_pesanan);

    $pesanan_lama = mysqli_stmt_get_result($cek_pesanan);
    $sudah_punya_pesanan = mysqli_fetch_assoc($pesanan_lama);

    mysqli_stmt_close($cek_pesanan);

    if ($sudah_punya_pesanan) {
        throw new Exception(
            "Kamu masih memiliki pesanan yang belum diproses."
        );
    }


    // Ambil harga dan nama menu langsung dari database
    // Jadi harga dari aplikasi tidak bisa dimanipulasi
    foreach ($keranjang as $menu_id => $jumlah) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT nama_menu, harga
             FROM menu
             WHERE id = ? AND status = 'Aktif'
             FOR UPDATE"
        );

        mysqli_stmt_bind_param($stmt, "i", $menu_id);
        mysqli_stmt_execute($stmt);

        $hasil = mysqli_stmt_get_result($stmt);
        $menu = mysqli_fetch_assoc($hasil);

        mysqli_stmt_close($stmt);

        if (!$menu) {
            throw new Exception("Ada menu yang tidak tersedia.");
        }

        $harga = (float) $menu['harga'];
        $total_menu = $harga * $jumlah;

        $daftar_menu[] = [
            "menu_id" => $menu_id,
            "nama_menu" => $menu['nama_menu'],
            "harga" => $harga,
            "jumlah" => $jumlah,
            "subtotal" => $total_menu
        ];

        $subtotal += $total_menu;


        // Cari resep untuk mengetahui bahan yang dibutuhkan
        $stmt_resep = mysqli_prepare(
            $conn,
            "SELECT r.bahan_id, b.nama_bahan, r.jumlah
             FROM resep r
             JOIN bahan b ON r.bahan_id = b.id
             WHERE r.menu_id = ?
             ORDER BY r.bahan_id"
        );

        mysqli_stmt_bind_param($stmt_resep, "i", $menu_id);
        mysqli_stmt_execute($stmt_resep);

        $hasil_resep = mysqli_stmt_get_result($stmt_resep);
        $jumlah_resep = mysqli_num_rows($hasil_resep);

        if ($jumlah_resep === 0) {
            mysqli_stmt_close($stmt_resep);
            throw new Exception(
                "Resep bahan untuk {$menu['nama_menu']} belum tersedia."
            );
        }

        // Jumlah bahan dikalikan jumlah menu yang dipesan
        while ($resep = mysqli_fetch_assoc($hasil_resep)) {
            $bahan_id = (int) $resep['bahan_id'];

            $kebutuhan = (float) $resep['jumlah'] * $jumlah;

            if (!isset($kebutuhan_bahan[$bahan_id])) {
                $kebutuhan_bahan[$bahan_id] = [
                    "nama_bahan" => $resep['nama_bahan'],
                    "jumlah" => 0
                ];
            }

            $kebutuhan_bahan[$bahan_id]['jumlah'] += $kebutuhan;
        }

        mysqli_stmt_close($stmt_resep);
    }


    // Hitung biaya layanan dan pajak sesuai ketentuan modul
    $biaya_layanan = round($subtotal * 0.05, 2);
    $pajak = round(($subtotal + $biaya_layanan) * 0.10, 2);
    $total = $subtotal + $biaya_layanan + $pajak;


    // Kunci dan periksa stok semua bahan sebelum dikurangi
    ksort($kebutuhan_bahan);

    foreach ($kebutuhan_bahan as $bahan_id => $bahan) {

        $cek_stok = mysqli_prepare(
            $conn,
            "SELECT stok FROM bahan WHERE id = ? FOR UPDATE"
        );

        mysqli_stmt_bind_param($cek_stok, "i", $bahan_id);
        mysqli_stmt_execute($cek_stok);

        mysqli_stmt_bind_result($cek_stok, $stok_sekarang);
        $bahan_ada = mysqli_stmt_fetch($cek_stok);

        mysqli_stmt_close($cek_stok);

        if (!$bahan_ada || $stok_sekarang < $bahan['jumlah']) {
            throw new Exception(
                "Stok {$bahan['nama_bahan']} tidak mencukupi."
            );
        }
    }


    // Simpan pesanan utama
    // Stok ditandai sudah dikurangi karena dipotong saat checkout
    $stmt_pesanan = mysqli_prepare(
        $conn,
        "INSERT INTO pesanan (
            nomor_meja,
            pelanggan_id,
            subtotal,
            biaya_layanan,
            pajak,
            total,
            metode_pembayaran,
            status,
            stok_dikurangi
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'Baru', 1)"
    );

    mysqli_stmt_bind_param(
        $stmt_pesanan,
        "iidddds",
        $nomor_meja,
        $pelanggan['id'],
        $subtotal,
        $biaya_layanan,
        $pajak,
        $total,
        $metode_pembayaran
    );

    if (!mysqli_stmt_execute($stmt_pesanan)) {
        throw new Exception("Gagal menyimpan pesanan.");
    }

    $pesanan_id = mysqli_insert_id($conn);

    mysqli_stmt_close($stmt_pesanan);


    // Simpan setiap menu yang dipesan
    $stmt_detail = mysqli_prepare(
        $conn,
        "INSERT INTO detail_pesanan (
            pesanan_id,
            menu_id,
            nama_menu,
            harga,
            jumlah,
            subtotal
        ) VALUES (?, ?, ?, ?, ?, ?)"
    );

    foreach ($daftar_menu as $menu) {

        mysqli_stmt_bind_param(
            $stmt_detail,
            "iisdid",
            $pesanan_id,
            $menu['menu_id'],
            $menu['nama_menu'],
            $menu['harga'],
            $menu['jumlah'],
            $menu['subtotal']
        );

        if (!mysqli_stmt_execute($stmt_detail)) {
            throw new Exception("Gagal menyimpan detail pesanan.");
        }
    }

    mysqli_stmt_close($stmt_detail);


    // Kurangi stok setelah semua pesanan dan detail berhasil disimpan
    foreach ($kebutuhan_bahan as $bahan_id => $bahan) {

        $kurangi = mysqli_prepare(
            $conn,
            "UPDATE bahan
             SET stok = stok - ?
             WHERE id = ? AND stok >= ?"
        );

        mysqli_stmt_bind_param(
            $kurangi,
            "did",
            $bahan['jumlah'],
            $bahan_id,
            $bahan['jumlah']
        );

        mysqli_stmt_execute($kurangi);

        if (mysqli_stmt_affected_rows($kurangi) !== 1) {
            mysqli_stmt_close($kurangi);
            throw new Exception(
                "Gagal mengurangi stok {$bahan['nama_bahan']}."
            );
        }

        mysqli_stmt_close($kurangi);
    }


    // Kalau semua berhasil, simpan seluruh perubahan
    mysqli_commit($conn);

    echo json_encode([
        "success" => true,
        "message" => "Pesanan berhasil dibuat.",
        "pesanan" => [
            "id" => $pesanan_id,
            "nomor_meja" => $nomor_meja,
            "subtotal" => $subtotal,
            "biaya_layanan" => $biaya_layanan,
            "pajak" => $pajak,
            "total" => $total,
            "metode_pembayaran" => $metode_pembayaran,
            "status" => "Baru",
            "detail" => $daftar_menu
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    // Kalau ada satu proses gagal, batalkan semuanya
    mysqli_rollback($conn);

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
