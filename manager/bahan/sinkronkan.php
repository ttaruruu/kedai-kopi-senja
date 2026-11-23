<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/api.php';

// Pastikan yang masuk sudah login sebagai Manajer.
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../../login.php");
    exit;
}


// AMBIL DATA DARI SUPPLIER

$hasil = ambilHargaBahanSupplier();

if (!$hasil['success']) {
    $_SESSION['pesan_supplier'] = 'Gagal menghubungi supplier. Harga lama tetap digunakan.';
    $_SESSION['tipe_supplier'] = 'error';

    header("Location: index.php");
    exit;
}


// VALIDASI TANGGAL SUPPLIER

$tanggal = $hasil['diperbarui'] ?? '';

$date = DateTime::createFromFormat('!Y-m-d', $tanggal);

if (!$date || $date->format('Y-m-d') !== $tanggal) {
    $_SESSION['pesan_supplier'] = 'Format tanggal dari supplier tidak valid.';
    $_SESSION['tipe_supplier'] = 'error';

    header("Location: index.php");
    exit;
}

$tanggalUpdate = $date->format('Y-m-d') . ' 00:00:00';

$berhasil = 0;
$gagal = 0;


try {
    mysqli_begin_transaction($conn);

    // Cek dulu apakah kode bahan dan satuannya ada di database.
    $cek = mysqli_prepare(
        $conn,
        "SELECT id FROM bahan
         WHERE kode = ? AND satuan_dasar = ?
         LIMIT 1"
    );

    // Update harga bahan yang cocok dengan data supplier.
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE bahan
         SET harga_per_satuan = ?, tanggal_update_harga = ?
         WHERE kode = ? AND satuan_dasar = ?"
    );

    foreach ($hasil['data'] as $bahan) {

        $kode = $bahan['kode'] ?? '';
        $satuan = $bahan['satuan_dasar'] ?? '';
        $harga = $bahan['harga_per_satuan'] ?? null;

        // Pastikan data supplier lengkap dan nilainya valid.
        if (
            $kode === '' ||
            !in_array($satuan, ['g', 'ml', 'pcs'], true) ||
            !is_numeric($harga) ||
            $harga < 0
        ) {
            $gagal++;
            continue;
        }

        // Lewati data kalau bahan tidak ditemukan atau satuannya berbeda.
        mysqli_stmt_bind_param($cek, "ss", $kode, $satuan);
        mysqli_stmt_execute($cek);

        $dataBahan = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($dataBahan) == 0) {
            $gagal++;
            continue;
        }

        $harga = (float) $harga;

        mysqli_stmt_bind_param(
            $stmt,
            "dsss",
            $harga,
            $tanggalUpdate,
            $kode,
            $satuan
        );

        mysqli_stmt_execute($stmt);
        $berhasil++;
    }

    mysqli_stmt_close($cek);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    $_SESSION['pesan_supplier'] =
        "Sinkronisasi selesai. $berhasil data bahan cocok diproses, $gagal data dilewati.";

    $_SESSION['tipe_supplier'] = 'success';

} catch (Throwable $e) {

    // Batalkan semua perubahan kalau ada proses yang gagal.
    mysqli_rollback($conn);

    $_SESSION['pesan_supplier'] =
        'Sinkronisasi gagal. Harga sebelumnya tetap digunakan.';

    $_SESSION['tipe_supplier'] = 'error';
}

header("Location: index.php");
exit;
