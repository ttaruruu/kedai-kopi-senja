
<?php
session_start();
include '../config/database.php';

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../login.php");
    exit;
}

$page_title = "Data Menu";
$active_page = "menu";

$query = mysqli_query($conn, "SELECT * FROM menu ORDER BY id DESC");
?>

<?php include '../includes/head.php'; ?>

<div class="dashboard-page">

    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">

        <div class="page-header">
            <div>
                <h1>Data Menu</h1>
                <p>Kelola daftar menu Kedai Kopi Senja.</p>
            </div>

            <a href="tambah.php" class="btn-primary">
                + Tambah Menu
            </a>
        </div>

        <div class="content-card">

            <div class="table-header">
                <h2>Daftar Menu</h2>
                <span>Menu Kedai Kopi Senja</span>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Menu</th>
                        <th>Deskripsi</th>
                        <th>Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($query) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($menu = mysqli_fetch_assoc($query)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($menu['nama_menu']); ?></td>
                                <td><?= htmlspecialchars($menu['deskripsi'] ?? '-'); ?></td>
                                <td>Rp <?= number_format($menu['harga'], 0, ',', '.'); ?></td>
                                <td>
                                    <span class="status-menu">
                                        <?= htmlspecialchars($menu['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="edit.php?id=<?= $menu['id']; ?>">Edit</a>
                                    <a href="hapus.php?id=<?= $menu['id']; ?>"
                                       onclick="return confirm('Yakin ingin menghapus menu ini?')">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align:center;">
                                Belum ada data menu.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        </div>

    </main>
</div>

<?php include '../includes/footer.php'; ?>
