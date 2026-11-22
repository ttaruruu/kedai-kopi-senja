
<?php

// Biar semua jawaban API dikirim dalam bentuk JSON
header("Content-Type: application/json");

// Kalau ada query yang gagal, biar langsung masuk ke catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Ambil koneksi database dan pengecekan login pelanggan
require_once "../../config/database.php";
require_once "auth.php";

// Biar format jawaban API nggak perlu ditulis berulang-ulang
function kirimJSON($kode, $data)
{
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Checkout hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirimJSON(405, [
        "success" => false,
        "message" => "Metode tidak diizinkan."
    ]);
}

// Pastikan pelanggan sudah login
$pelanggan = cekTokenPelanggan($conn);

// Baca data yang dikirim aplikasi
$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    kirimJSON(400, [
        "success" => false,
        "message" => "Data pesanan tidak valid."
    ]);
}

$nomor_meja = filter_var(
    $data['nomor_meja'] ?? null,
    FILTER_VALIDATE_INT
);

$metode = $data['metode_pembayaran'] ?? '';
$items = $data['items'] ?? [];

// Cek nomor meja dan metode pembayaran
if ($nomor_meja === false || $nomor_meja < 1 || $nomor_meja > 10) {
    kirimJSON(400, [
        "success" => false,
        "message" => "Nomor meja harus antara 1 sampai 10."
    ]);
}

if (!in_array($metode, ['Tunai', 'QRIS'], true)) {
    kirimJSON(400, [
        "success" => false,
        "message" => "Metode pembayaran tidak valid."
    ]);
}

// Pesanan harus punya minimal satu menu
if (!is_array($items) || count($items) === 0) {
    kirimJSON(400, [
        "success" => false,
        "message" => "Pilih minimal satu menu."
    ]);
}

// Rapikan daftar menu supaya ID yang sama tidak dihitung terpisah
$daftar_menu = [];

foreach ($items as $item) {
    $menu_id = filter_var(
        $item['menu_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $jumlah = filter_var(
        $item['jumlah'] ?? null,
        FILTER_VALIDATE_INT
    );

    if ($menu_id === false || $menu_id < 1 ||
        $jumlah === false || $jumlah < 1) {
        kirimJSON(400, [
            "success" => false,
            "message" => "Menu atau jumlah pesanan tidak valid."
        ]);
    }

    if (!isset($daftar_menu[$menu_id])) {
        $daftar_menu[$menu_id] = 0;
    }

    $daftar_menu[$menu_id] += $jumlah;
}

try {

    // Mulai transaksi supaya pesanan dan stok aman kalau terjadi error
    mysqli_begin_transaction($conn);

    // Kunci akun pelanggan agar checkout bersamaan tidak membuat dua pesanan Baru
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id FROM pelanggan WHERE id = ? FOR UPDATE"
    );

    mysqli_stmt_bind_param($stmt, "i", $pelanggan['id']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Pelanggan hanya boleh punya satu pesanan yang belum diproses
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id FROM pesanan
         WHERE pelanggan_id = ? AND status = 'Baru'
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "i", $pelanggan['id']);
    mysqli_stmt_execute($stmt);

    $pesanan_lama = mysqli_stmt_get_result($stmt);
    $ada_pesanan = mysqli_fetch_assoc($pesanan_lama);

    mysqli_stmt_close($stmt);

    if ($ada_pesanan) {
        throw new Exception(
            "Kamu masih punya pesanan yang belum diproses."
        );
    }

    $detail = [];
    $kebutuhan_bahan = [];
    $subtotal = 0;

    // Ambil nama dan harga menu dari database, bukan dari aplikasi
    foreach ($daftar_menu as $menu_id => $jumlah) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, nama_menu, harga
             FROM menu
             WHERE id = ? AND status = 'Aktif'
             FOR UPDATE"
        );

        mysqli_stmt_bind_param($stmt, "i", $menu_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $menu = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$menu) {
            throw new Exception("Ada menu yang tidak tersedia.");
        }

        $harga = (float) $menu['harga'];
        $total_menu = round($harga * $jumlah, 2);

        $detail[] = [
            "menu_id" => (int) $menu['id'],
            "nama_menu" => $menu['nama_menu'],
            "harga" => $harga,
            "jumlah" => $jumlah,
            "subtotal" => $total_menu
        ];

        $subtotal += $total_menu;

        // Ambil resep untuk menghitung bahan yang dibutuhkan
        $stmt = mysqli_prepare(
            $conn,
            "SELECT bahan_id, jumlah
             FROM resep
             WHERE menu_id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $menu_id);
        mysqli_stmt_execute($stmt);

        $result_resep = mysqli_stmt_get_result($stmt);
        $jumlah_resep = 0;

        while ($resep = mysqli_fetch_assoc($result_resep)) {

            $bahan_id = (int) $resep['bahan_id'];
            $kebutuhan = (float) $resep['jumlah'] * $jumlah;

            if (!isset($kebutuhan_bahan[$bahan_id])) {
                $kebutuhan_bahan[$bahan_id] = 0;
            }

            $kebutuhan_bahan[$bahan_id] += $kebutuhan;
            $jumlah_resep++;
        }

        mysqli_stmt_close($stmt);

        // Jangan izinkan pesanan menu yang belum punya resep
        if ($jumlah_resep === 0) {
            throw new Exception(
                "Resep untuk menu " . $menu['nama_menu'] . " belum tersedia."
            );
        }
    }

    // Hitung biaya tambahan sesuai aturan UKK
    $biaya_layanan = round($subtotal * 0.05, 2);
    $pajak = round(($subtotal + $biaya_layanan) * 0.10, 2);
    $total = round($subtotal + $biaya_layanan + $pajak, 2);

    // Cek dan kunci stok setiap bahan sebelum dikurangi
    foreach ($kebutuhan_bahan as $bahan_id => $kebutuhan) {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT nama_bahan, stok
             FROM bahan
             WHERE id = ?
             FOR UPDATE"
        );

        mysqli_stmt_bind_param($stmt, "i", $bahan_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $bahan = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$bahan) {
            throw new Exception("Data bahan tidak ditemukan.");
        }

        if ((float) $bahan['stok'] < $kebutuhan) {
            throw new Exception(
                "Stok " . $bahan['nama_bahan'] . " tidak mencukupi."
            );
        }
    }

    // Simpan pesanan, kasir_id dikosongkan karena pesanan berasal dari pelanggan
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO pesanan
        (nomor_meja, kasir_id, pelanggan_id, subtotal,
         biaya_layanan, pajak, total, metode_pembayaran,
         status, stok_dikurangi)
         VALUES (?, NULL, ?, ?, ?, ?, ?, ?, 'Baru', 1)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "iidddds",
        $nomor_meja,
        $pelanggan['id'],
        $subtotal,
        $biaya_layanan,
        $pajak,
        $total,
        $metode
    );

    mysqli_stmt_execute($stmt);
    $pesanan_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    // Simpan rincian setiap menu ke detail_pesanan
    $stmt_detail = mysqli_prepare(
        $conn,
        "INSERT INTO detail_pesanan
        (pesanan_id, menu_id, nama_menu, harga, jumlah, subtotal)
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    foreach ($detail as $item) {

        // Urutannya: id pesanan, id menu, nama, harga, jumlah, subtotal
mysqli_stmt_bind_param(
    $stmt_detail,
    "iisdid",
    $pesanan_id,
    $item['menu_id'],
    $item['nama_menu'],
    $item['harga'],
    $item['jumlah'],
    $item['subtotal']
);

        mysqli_stmt_execute($stmt_detail);
    }

    mysqli_stmt_close($stmt_detail);

    // Kurangi stok bahan sesuai total kebutuhan resep
    $stmt_stok = mysqli_prepare(
        $conn,
        "UPDATE bahan
         SET stok = stok - ?
         WHERE id = ? AND stok >= ?"
    );

    foreach ($kebutuhan_bahan as $bahan_id => $kebutuhan) {

        mysqli_stmt_bind_param(
            $stmt_stok,
            "did",
            $kebutuhan,
            $bahan_id,
            $kebutuhan
        );

        mysqli_stmt_execute($stmt_stok);

        if (mysqli_stmt_affected_rows($stmt_stok) !== 1) {
            throw new Exception("Gagal memperbarui stok bahan.");
        }
    }

    mysqli_stmt_close($stmt_stok);

    // Semua berhasil, baru simpan perubahan ke database
    mysqli_commit($conn);

    kirimJSON(201, [
        "success" => true,
        "message" => "Pesanan berhasil dibuat.",
        "pesanan" => [
            "id" => $pesanan_id,
            "nomor_meja" => $nomor_meja,
            "status" => "Baru",
            "detail" => $detail,
            "subtotal" => $subtotal,
            "biaya_layanan" => $biaya_layanan,
            "pajak" => $pajak,
            "total" => $total,
            "metode_pembayaran" => $metode
        ]
    ]);

} catch (Throwable $e) {

    // Kalau ada satu bagian gagal, batalkan seluruh perubahan
    mysqli_rollback($conn);

    kirimJSON(400, [
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
