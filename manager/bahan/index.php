<?php
session_start();
include '../../config/database.php';

// Pastikan yang masuk sudah login sebagai Manajer.
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../../login.php");
    exit;
}

$page_title = "Data Bahan - Kedai Kopi Senja";
$active_page = "bahan";

// Ambil semua data bahan, urut dari yang terbaru.
$query = mysqli_query($conn, "SELECT * FROM bahan ORDER BY id DESC");
?>

<?php include '../../includes/head.php'; ?>

<div class="dashboard-page">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="dashboard-content">

        <?php if (isset($_SESSION['pesan_supplier'])): ?>
            <div class="supplier-alert <?= $_SESSION['tipe_supplier'] == 'success' ? 'success' : 'error'; ?>">
                <?= htmlspecialchars($_SESSION['pesan_supplier']); ?>
            </div>

            <?php
            // Hapus pesan supaya tidak muncul lagi saat halaman dibuka ulang.
            unset($_SESSION['pesan_supplier']);
            unset($_SESSION['tipe_supplier']);
            ?>
        <?php endif; ?>

        <header class="dashboard-header">
            <h1>Data Bahan</h1>
            <span class="role-badge">Manajer</span>
        </header>

        <section class="content-card">

            <div class="card-header">
                <h2>Daftar Bahan</h2>

                <div class="header-actions">
                    <a href="sinkronkan.php" class="btn-secondary"
                       onclick="return confirm('Sinkronkan harga semua bahan dari supplier?')">
                        Sinkronkan Harga
                    </a>

                    <a href="tambah.php" class="btn-primary">
                        + Tambah Bahan
                    </a>
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Bahan</th>
                            <th>Stok</th>
                            <th>Satuan</th>
                            <th>Harga per Satuan</th>
                            <th>Batas Minimum</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php
                        $no = 1;

                        if (mysqli_num_rows($query) > 0):
                            while ($bahan = mysqli_fetch_assoc($query)):
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($bahan['nama_bahan']); ?></td>
                                <td><?= number_format($bahan['stok'], 2, ',', '.'); ?></td>
                                <td><?= htmlspecialchars($bahan['satuan_dasar']); ?></td>
                                <td>
                                    Rp <?= number_format($bahan['harga_per_satuan'], 0, ',', '.'); ?>
                                </td>
                                <td>
                                    <?= number_format($bahan['batas_minimum'], 2, ',', '.'); ?>
                                </td>
                                <td>
                                    <a href="edit.php?id=<?= $bahan['id']; ?>">Edit</a>
                                    |
                                    <a href="hapus.php?id=<?= $bahan['id']; ?>"
                                       onclick="return confirm('Yakin ingin menghapus bahan ini?')">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php
                            endwhile;
                        else:
                        ?>
                            <tr>
                                <td colspan="7">Belum ada data bahan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </section>

    </main>
</div>

<?php include '../../includes/footer.php'; ?>
