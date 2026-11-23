<?php
session_start();
require_once '../../config/database.php';

// Pastikan hanya manajer yang bisa membuka halaman ini
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../../login.php");
    exit;
}

$page_title = "Data Menu";
$active_page = "menu";

// Ambil data menu beserta nama kategorinya
$query = mysqli_query($conn, "
    SELECT
        menu.*,
        master_kategori_menu.nama_kategori
    FROM menu
    LEFT JOIN master_kategori_menu
        ON menu.kode_kategori = master_kategori_menu.kode_kategori
    ORDER BY menu.id DESC
");

?>

<?php include '../../includes/head.php'; ?>

<div class="dashboard-page">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="main-content">

        <div class="page-header">
            <h1>Data Menu</h1>
            <span class="role-badge">Manajer</span>
        </div>

        <div class="content-card">

            <div class="table-header">
                <h2>Daftar Menu</h2>

                <a href="tambah.php" class="btn-primary">
                    + Tambah Menu
                </a>
            </div>

            <table>

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Menu</th>
                        <th>Kategori</th>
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

                                <td>
                                    <?= htmlspecialchars($menu['nama_menu']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($menu['nama_kategori'] ?? '-'); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($menu['deskripsi'] ?? '-'); ?>
                                </td>

                                <td>
                                    Rp <?= number_format($menu['harga'], 0, ',', '.'); ?>
                                </td>

                                <td>
                                    <span class="status-menu">
                                        <?= htmlspecialchars($menu['status']); ?>
                                    </span>
                                </td>

                                <td>
                                    <a href="edit.php?id=<?= $menu['id']; ?>">
                                        Edit
                                    </a>

                                    <a
                                        href="hapus.php?id=<?= $menu['id']; ?>"
                                        onclick="return confirm('Yakin ingin menghapus menu ini?')"
                                    >
                                        Hapus
                                    </a>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" style="text-align:center;">
                                Belum ada data menu.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </main>

</div>

<?php include '../../includes/footer.php'; ?>
