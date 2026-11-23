<?php
session_start();
require_once '../../config/database.php';

// Pastikan hanya manajer yang bisa membuka halaman resep
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../../login.php");
    exit;
}

$page_title = "Data Resep";
$active_page = "resep";

// Ambil semua menu untuk pilihan dropdown
$menu_query = mysqli_query($conn, "
    SELECT id, nama_menu
    FROM menu
    ORDER BY nama_menu ASC
");

// Ambil menu yang dipilih
$menu_id = (int) ($_GET['menu_id'] ?? 0);

if ($menu_id == 0) {
    $first_menu = mysqli_fetch_assoc($menu_query);

    if ($first_menu) {
        $menu_id = (int) $first_menu['id'];
    }
}

// Ambil detail menu yang sedang dipilih
$menu = null;

if ($menu_id > 0) {
    $stmt_menu = mysqli_prepare($conn, "
        SELECT id, nama_menu, harga
        FROM menu
        WHERE id = ?
    ");

    mysqli_stmt_bind_param($stmt_menu, "i", $menu_id);
    mysqli_stmt_execute($stmt_menu);

    $menu_result = mysqli_stmt_get_result($stmt_menu);
    $menu = mysqli_fetch_assoc($menu_result);
}

// Ambil bahan resep sekaligus hitung estimasi HPP
$resep_data = [];
$total_hpp = 0;

if ($menu) {
    $stmt = mysqli_prepare($conn, "
        SELECT
            resep.id,
            resep.jumlah,
            bahan.nama_bahan,
            bahan.satuan_dasar,
            bahan.harga_per_satuan
        FROM resep
        JOIN bahan ON resep.bahan_id = bahan.id
        WHERE resep.menu_id = ?
        ORDER BY bahan.nama_bahan ASC
    ");

    mysqli_stmt_bind_param($stmt, "i", $menu_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {

        // Hitung biaya bahan berdasarkan jumlah per porsi
        $biaya = (float) $row['jumlah'] *
                 (float) $row['harga_per_satuan'];

        $row['estimasi_biaya'] = $biaya;

        $total_hpp += $biaya;

        $resep_data[] = $row;
    }
}

include '../../includes/head.php';
?>

<div class="dashboard-page">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="main-content resep-page">

        <!-- HEADER -->
        <div class="page-header">
            <h1>Data Resep</h1>
            <span class="role-badge">Manajer</span>
        </div>

        <!-- CARD RESEP -->
        <div class="content-card resep-card">

            <!-- PILIH MENU DAN TAMBAH BAHAN -->
            <div class="table-header">

                <div class="recipe-select">
                    <label for="menu_id">Nama Menu</label>

                    <form method="GET">
                        <select
                            name="menu_id"
                            id="menu_id"
                            onchange="this.form.submit()"
                        >

                            <?php
                            mysqli_data_seek($menu_query, 0);

                            while ($item = mysqli_fetch_assoc($menu_query)):
                            ?>

                                <option
                                    value="<?= $item['id']; ?>"
                                    <?= $menu_id == $item['id'] ? 'selected' : ''; ?>
                                >
                                    <?= htmlspecialchars($item['nama_menu']); ?>
                                </option>

                            <?php endwhile; ?>

                        </select>
                    </form>
                </div>

                <?php if ($menu): ?>
                    <a
                        href="tambah.php?menu_id=<?= $menu_id; ?>"
                        class="btn-primary"
                    >
                        + Tambah Bahan Resep
                    </a>
                <?php endif; ?>

            </div>

            <!-- TABEL BAHAN -->
            <?php if ($menu): ?>

                <div class="table-wrapper">

                    <table>
                        <thead>
                            <tr>
                                <th>Bahan</th>
                                <th>Jumlah per Porsi</th>
                                <th>Estimasi Biaya</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (count($resep_data) > 0): ?>

                                <?php foreach ($resep_data as $resep): ?>

                                    <tr>
                                        <td>
                                            <?= htmlspecialchars($resep['nama_bahan']); ?>
                                        </td>

                                        <td>
                                            <?= number_format(
                                                (float) $resep['jumlah'],
                                                2,
                                                ',',
                                                '.'
                                            ); ?>

                                            <?= htmlspecialchars($resep['satuan_dasar']); ?>
                                        </td>

                                        <td>
                                            Rp <?= number_format(
                                                $resep['estimasi_biaya'],
                                                0,
                                                ',',
                                                '.'
                                            ); ?>
                                        </td>

                                        <td>
                                            <a href="edit.php?id=<?= $resep['id']; ?>">
                                                Edit
                                            </a>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="4" class="empty-data">
                                        Belum ada bahan untuk menu ini.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>

                <!-- TOTAL HPP -->
                <div class="total-hpp">

                    HPP bahan terhitung:
                    Rp <?= number_format($total_hpp, 0, ',', '.'); ?>

                </div>

            <?php else: ?>

                <p class="empty-data">
                    Belum ada menu. Tambahkan menu terlebih dahulu.
                </p>

            <?php endif; ?>

        </div>

    </main>

</div>

<?php include '../../includes/footer.php'; ?>
