
<?php
die("PROSES.PHP BARU TERBACA");
session_start();

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../login.php");
    exit;
}

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['simpan'])) {
    header("Location: index.php");
    exit;
}

$tanggal = $_POST['tanggal'] ?? '';
$bahan_id = (int) ($_POST['bahan_id'] ?? 0);
$jumlah_input = $_POST['jumlah'] ?? '';
$harga_input = $_POST['harga'] ?? '';

if (
    $tanggal === '' ||
    $bahan_id <= 0 ||
    !is_numeric($jumlah_input) ||
    !is_numeric($harga_input) ||
    (float)$jumlah_input <= 0 ||
    (float)$harga_input < 0
) {
    $_SESSION['pesan_stok'] = "Data stok masuk tidak valid.";
    $_SESSION['tipe_stok'] = "error";
    header("Location: index.php");
    exit;
}

$jumlah = (float)$jumlah_input;
$harga = (float)$harga_input;

try {
    mysqli_begin_transaction($conn);

    // Periksa bahan
    $cek = mysqli_query(
        $conn,
        "SELECT id FROM bahan WHERE id = $bahan_id FOR UPDATE"
    );

    if (!$cek) {
        throw new Exception("Cek bahan: " . mysqli_error($conn));
    }

    if (mysqli_num_rows($cek) == 0) {
        throw new Exception("Bahan tidak ditemukan.");
    }

    // Tambahkan stok dan perbarui harga
    $update = mysqli_query(
        $conn,
        "UPDATE bahan
         SET stok = stok + $jumlah,
             harga_per_satuan = $harga
         WHERE id = $bahan_id"
    );

    if (!$update) {
        throw new Exception("Update stok: " . mysqli_error($conn));
    }

    // Simpan riwayat
    $tanggal_masuk = mysqli_real_escape_string(
        $conn,
        $tanggal . " 00:00:00"
    );

    $keterangan = mysqli_real_escape_string(
        $conn,
        "Penambahan stok"
    );

    $insert = mysqli_query(
        $conn,
        "INSERT INTO stok_masuk
        (bahan_id, jumlah, keterangan, tanggal_masuk)
        VALUES
        ($bahan_id, $jumlah, '$keterangan', '$tanggal_masuk')"
    );

    if (!$insert) {
        throw new Exception("Simpan riwayat: " . mysqli_error($conn));
    }

    mysqli_commit($conn);

    $_SESSION['pesan_stok'] = "Stok berhasil ditambahkan!";
    $_SESSION['tipe_stok'] = "success";

} catch (Throwable $e) {
    mysqli_rollback($conn);

    $_SESSION['pesan_stok'] = "Gagal: " . $e->getMessage();
    $_SESSION['tipe_stok'] = "error";
}

header("Location: index.php");
exit;