
<?php
session_start();
include '../config/database.php';

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = (int) $_GET['id'];

// Periksa apakah bahan digunakan dalam resep
$cek = mysqli_prepare(
    $conn,
    "SELECT id FROM resep WHERE bahan_id = ? LIMIT 1"
);
mysqli_stmt_bind_param($cek, "i", $id);
mysqli_stmt_execute($cek);

$hasil = mysqli_stmt_get_result($cek);

if (mysqli_num_rows($hasil) > 0) {
    header("Location: index.php?error=digunakan");
    exit;
}

// Hapus bahan
$query = mysqli_prepare($conn, "DELETE FROM bahan WHERE id = ?");
mysqli_stmt_bind_param($query, "i", $id);

if (mysqli_stmt_execute($query)) {
    header("Location: index.php?pesan=dihapus");
    exit;
} else {
    header("Location: index.php?error=gagal");
    exit;
}