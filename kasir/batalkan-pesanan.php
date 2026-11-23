<?php
session_start();

// Pastikan hanya kasir yang bisa membatalkan pesanan
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Kasir') {
    header("Location: ../login.php");
    exit;
}

include '../config/database.php';

// Biar kalau ada query gagal, transaksi bisa langsung dibatalkan
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Ambil ID pesanan dari form
$id = (int) ($_POST['id'] ?? 0);

// Pastikan ID pesanan valid
if ($id <= 0) {
    header("Location: index.php?pesanan=gagal");
    exit;
}

try {
    mysqli_begin_transaction($conn);

    // Kunci pesanan supaya tidak dibatalkan dua kali bersamaan
    $stmt = mysqli_prepare($conn, "
        SELECT id, status, stok_dikurangi
        FROM pesanan
        WHERE id = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $pesanan = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    // Pesanan yang sudah bukan Baru tidak boleh dibatalkan lagi
    if (!$pesanan || $pesanan['status'] !== 'Baru') {
        throw new Exception("Pesanan tidak bisa dibatalkan.");
    }

    // Kalau stok pernah dipotong, berarti ini pesanan dari pelanggan
    if ((int) $pesanan['stok_dikurangi'] === 1) {

        // Hitung kembali kebutuhan bahan dari setiap menu pesanan
        $stmt = mysqli_prepare($conn, "
            SELECT
                r.bahan_id,
                SUM(r.jumlah * dp.jumlah) AS jumlah_bahan
            FROM detail_pesanan dp
            JOIN resep r ON r.menu_id = dp.menu_id
            WHERE dp.pesanan_id = ?
            GROUP BY r.bahan_id
        ");

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        // Kembalikan bahan yang sebelumnya terpakai
        while ($bahan = mysqli_fetch_assoc($result)) {
            $update = mysqli_prepare($conn, "
                UPDATE bahan
                SET stok = stok + ?
                WHERE id = ?
            ");

            mysqli_stmt_bind_param(
                $update,
                "di",
                $bahan['jumlah_bahan'],
                $bahan['bahan_id']
            );

            mysqli_stmt_execute($update);
            mysqli_stmt_close($update);
        }

        mysqli_stmt_close($stmt);
    }

    // Ubah status pesanan dan reset penanda stok
    $stmt = mysqli_prepare($conn, "
        UPDATE pesanan
        SET status = 'Dibatalkan',
            stok_dikurangi = 0
        WHERE id = ? AND status = 'Baru'
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    // Pastikan perubahan status berhasil
    if (mysqli_stmt_affected_rows($stmt) <= 0) {
        throw new Exception("Gagal membatalkan pesanan.");
    }

    mysqli_stmt_close($stmt);

    // Simpan perubahan stok dan status sekaligus
    mysqli_commit($conn);

    header("Location: index.php?pesanan=dibatalkan");
    exit;

} catch (Throwable $e) {
    // Kalau ada yang gagal, stok dan status dikembalikan seperti semula
    mysqli_rollback($conn);

    header("Location: index.php?pesanan=gagal");
    exit;
}
?>
