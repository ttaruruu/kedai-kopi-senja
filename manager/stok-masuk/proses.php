<?php
session_start();

// Pastikan hanya manajer yang bisa memproses stok masuk
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config/database.php';

// Pastikan data dikirim melalui form POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['simpan'])) {
    header("Location: index.php");
    exit;
}

$tanggal = $_POST['tanggal'] ?? '';
$bahan_id = (int) ($_POST['bahan_id'] ?? 0);
$jumlah_input = $_POST['jumlah'] ?? '';
$harga_input = $_POST['harga'] ?? '';

// Validasi data sebelum diproses
$tanggal_obj = DateTime::createFromFormat('!Y-m-d', $tanggal);

if (
    !$tanggal_obj ||
    $tanggal_obj->format('Y-m-d') !== $tanggal ||
    $bahan_id <= 0 ||
    !is_numeric($jumlah_input) ||
    !is_numeric($harga_input) ||
    (float) $jumlah_input <= 0 ||
    (float) $harga_input < 0
) {
    $_SESSION['pesan_stok'] = "Data stok masuk tidak valid.";
    $_SESSION['tipe_stok'] = "error";
    header("Location: index.php");
    exit;
}

$jumlah = (float) $jumlah_input;
$harga = (float) $harga_input;
$total = $jumlah * $harga;
$tanggal_masuk = $tanggal . " 00:00:00";

try {

    mysqli_begin_transaction($conn);

    // Kunci data bahan agar stok tidak berubah bersamaan
    $cek = mysqli_prepare(
        $conn,
        "SELECT id FROM bahan WHERE id = ? FOR UPDATE"
    );

    if (!$cek) {
        throw new Exception("Cek bahan: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($cek, "i", $bahan_id);
    mysqli_stmt_execute($cek);
    mysqli_stmt_store_result($cek);

    if (mysqli_stmt_num_rows($cek) == 0) {
        throw new Exception("Bahan tidak ditemukan.");
    }

    mysqli_stmt_close($cek);

    // Tambahkan stok dan perbarui harga bahan
    $update = mysqli_prepare(
        $conn,
        "UPDATE bahan
         SET stok = stok + ?, harga_per_satuan = ?
         WHERE id = ?"
    );

    if (!$update) {
        throw new Exception("Update stok: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $update,
        "ddi",
        $jumlah,
        $harga,
        $bahan_id
    );

    if (!mysqli_stmt_execute($update)) {
        throw new Exception("Update stok: " . mysqli_stmt_error($update));
    }

    mysqli_stmt_close($update);

    // Simpan transaksi ke riwayat stok masuk
    $keterangan = "Penambahan stok";

    $insert = mysqli_prepare(
        $conn,
        "INSERT INTO stok_masuk
         (bahan_id, jumlah, keterangan, tanggal_masuk, harga, total)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    if (!$insert) {
        throw new Exception("Simpan riwayat: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $insert,
        "idssdd",
        $bahan_id,
        $jumlah,
        $keterangan,
        $tanggal_masuk,
        $harga,
        $total
    );

    if (!mysqli_stmt_execute($insert)) {
        throw new Exception("Simpan riwayat: " . mysqli_stmt_error($insert));
    }

    mysqli_stmt_close($insert);

    // Simpan perubahan stok dan riwayat sekaligus
    mysqli_commit($conn);

    $_SESSION['pesan_stok'] = "Stok berhasil ditambahkan!";
    $_SESSION['tipe_stok'] = "success";

} catch (Throwable $e) {

    // Batalkan semua perubahan kalau ada proses yang gagal
    mysqli_rollback($conn);

    $_SESSION['pesan_stok'] = "Gagal: " . $e->getMessage();
    $_SESSION['tipe_stok'] = "error";
}

header("Location: index.php");
exit;
