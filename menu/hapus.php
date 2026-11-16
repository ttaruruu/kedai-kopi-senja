
<?php
session_start();
include '../config/database.php';

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../login.php");
    exit;
}

$id = (int) ($_GET['id'] ?? 0);

$cek = mysqli_prepare($conn, "SELECT id FROM resep WHERE menu_id = ? LIMIT 1");
mysqli_stmt_bind_param($cek, "i", $id);
mysqli_stmt_execute($cek);
$result = mysqli_stmt_get_result($cek);

if (mysqli_num_rows($result) > 0) {
    $query = mysqli_prepare($conn,
        "UPDATE menu SET status = 'Nonaktif' WHERE id = ?"
    );
} else {
    $query = mysqli_prepare($conn,
        "DELETE FROM menu WHERE id = ?"
    );
}

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

header("Location: index.php");
exit;
?>
