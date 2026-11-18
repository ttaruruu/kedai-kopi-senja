
<?php
session_start();

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Kasir') {
    header("Location: ../login.php");
    exit;
}

include '../config/database.php';

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Ambil ID pesanan
$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    header("Location: index.php?pesanan=gagal");
    exit;
}

// Batalkan hanya pesanan yang masih berstatus Baru
$stmt = mysqli_prepare($conn, "
    UPDATE pesanan
    SET status = 'Dibatalkan'
    WHERE id = ? AND status = 'Baru'
");

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

if (mysqli_stmt_affected_rows($stmt) > 0) {
    header("Location: index.php?pesanan=dibatalkan");
} else {
    header("Location: index.php?pesanan=gagal");
}

mysqli_stmt_close($stmt);
exit;
?>
