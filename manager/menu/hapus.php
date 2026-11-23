<?php
session_start();
require_once '../../config/database.php';

// Pastikan hanya manajer yang bisa menghapus menu
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../../login.php");
    exit;
}

$id = (int) ($_GET['id'] ?? 0);

// Cek apakah menu sudah digunakan dalam resep
$cek = mysqli_prepare(
    $conn,
    "SELECT id FROM resep WHERE menu_id = ? LIMIT 1"
);

mysqli_stmt_bind_param($cek, "i", $id);
mysqli_stmt_execute($cek);

$result = mysqli_stmt_get_result($cek);

if (mysqli_num_rows($result) > 0) {

    // Menu yang sudah punya resep cukup dinonaktifkan
    $query = mysqli_prepare(
        $conn,
        "UPDATE menu SET status = 'Nonaktif' WHERE id = ?"
    );

} else {

    // Menu yang belum punya resep boleh dihapus
    $query = mysqli_prepare(
        $conn,
        "DELETE FROM menu WHERE id = ?"
    );
}

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

header("Location: index.php");
exit;
?>
