<?php
session_start();
include '../../config/database.php';

// Pastikan yang masuk sudah login sebagai Manajer.
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../../login.php");
    exit;
}

// Cek ID bahan yang mau dihapus.
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = (int) $_GET['id'];


// CEK PENGGUNAAN BAHAN DALAM RESEP

// Bahan tidak boleh dihapus kalau masih dipakai dalam resep.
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


// HAPUS DATA BAHAN

$query = mysqli_prepare($conn, "DELETE FROM bahan WHERE id = ?");
mysqli_stmt_bind_param($query, "i", $id);

if (mysqli_stmt_execute($query)) {
    header("Location: index.php?pesan=dihapus");
    exit;
} else {
    header("Location: index.php?error=gagal");
    exit;
}
