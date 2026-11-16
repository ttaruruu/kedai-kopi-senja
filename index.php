<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

$page_title = "Beranda - Kedai Kopi Senja";
include 'includes/head.php';
?>

<div class="dashboard">

    <h1>Selamat Datang di Kedai Kopi Senja</h1>

    <p>
        Halo, <?= htmlspecialchars($_SESSION['nama']); ?>!
    </p>

    <p>
        Peran: <?= htmlspecialchars($_SESSION['role']); ?>
    </p>

    <p>Login berhasil. Selamat bekerja!</p>

    <a href="logout.php">Keluar</a>

</div>

<?php include 'includes/footer.php'; ?>