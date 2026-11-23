<?php
session_start();

// Ambil koneksi database dari folder utama.
include '../config/database.php';

// Cek login dan pastikan role yang masuk adalah Manajer.
if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SESSION['role'] != 'Manajer') {
    header("Location: ../index.php");
    exit;
}

$page_title = "Dashboard Manajer - Kedai Kopi Senja";

// Format angka jadi rupiah.
function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

// =====================================
// RINGKASAN PENJUALAN BULAN INI
// =====================================

// Ambil total penjualan, jumlah pesanan, dan rata-rata transaksi
// dari pesanan yang sudah selesai pada bulan ini.
$query_ringkasan = mysqli_query($conn, "
    SELECT
        COALESCE(SUM(total), 0) AS total_penjualan,
        COUNT(*) AS jumlah_pesanan,
        COALESCE(AVG(total), 0) AS rata_rata
    FROM pesanan
    WHERE status = 'Selesai'
    AND MONTH(tanggal_pesanan) = MONTH(CURDATE())
    AND YEAR(tanggal_pesanan) = YEAR(CURDATE())
");

$ringkasan = mysqli_fetch_assoc($query_ringkasan);

$total_penjualan = $ringkasan['total_penjualan'];
$jumlah_pesanan = $ringkasan['jumlah_pesanan'];
$rata_rata = $ringkasan['rata_rata'];

// =====================================
// GRAFIK PENJUALAN 7 HARI TERAKHIR
// =====================================

// Jumlahkan penjualan setiap tanggal untuk ditampilkan di grafik.
$query_grafik = mysqli_query($conn, "
    SELECT
        DATE(tanggal_pesanan) AS tanggal,
        SUM(total) AS penjualan
    FROM pesanan
    WHERE status = 'Selesai'
    AND tanggal_pesanan >= CURDATE() - INTERVAL 6 DAY
    AND tanggal_pesanan < CURDATE() + INTERVAL 1 DAY
    GROUP BY DATE(tanggal_pesanan)
    ORDER BY tanggal ASC
");

$data_grafik = [];

while ($row = mysqli_fetch_assoc($query_grafik)) {
    $data_grafik[$row['tanggal']] = $row['penjualan'];
}

// Ganti nama hari ke bahasa Indonesia.
$nama_hari = [
    'Sun' => 'Min',
    'Mon' => 'Sen',
    'Tue' => 'Sel',
    'Wed' => 'Rab',
    'Thu' => 'Kam',
    'Fri' => 'Jum',
    'Sat' => 'Sab'
];

$grafik = [];
$nilai_maksimum = 0;

// Siapkan data untuk 7 hari, termasuk hari yang belum ada penjualan.
for ($i = 6; $i >= 0; $i--) {
    $tanggal = date('Y-m-d', strtotime("-$i days"));

    $penjualan = $data_grafik[$tanggal] ?? 0;

    $grafik[] = [
        'hari' => $nama_hari[date('D', strtotime($tanggal))],
        'penjualan' => $penjualan
    ];

    // Cari penjualan tertinggi untuk menentukan tinggi batang grafik.
    if ($penjualan > $nilai_maksimum) {
        $nilai_maksimum = $penjualan;
    }
}

// =====================================
// MENU TERLARIS
// =====================================

// Ambil tiga menu dengan jumlah terjual paling banyak.
$query_terlaris = mysqli_query($conn, "
    SELECT
        detail_pesanan.nama_menu,
        SUM(detail_pesanan.jumlah) AS total_terjual
    FROM detail_pesanan
    INNER JOIN pesanan
        ON detail_pesanan.pesanan_id = pesanan.id
    WHERE pesanan.status = 'Selesai'
    GROUP BY detail_pesanan.menu_id, detail_pesanan.nama_menu
    ORDER BY total_terjual DESC
    LIMIT 3
");

// =====================================
// STOK MENIPIS
// =====================================

// Tampilkan bahan yang stoknya sudah mencapai atau kurang dari batas minimum.
$query_stok = mysqli_query($conn, "
    SELECT nama_bahan, stok, satuan_dasar, batas_minimum
    FROM bahan
    WHERE stok <= batas_minimum
    ORDER BY stok ASC
");

// Panggil file tampilan utama.
include '../includes/head.php';
?>

<div class="dashboard-page">

    <!-- SIDEBAR -->
    <?php
    $active_page = 'dashboard';
    include '../includes/sidebar.php';
    ?>

    <!-- KONTEN DASHBOARD -->
    <main class="dashboard-content">

        <header class="dashboard-header">
            <div>
                <h1>
                    Selamat Datang,
                    <?= htmlspecialchars($_SESSION['nama']); ?>!
                </h1>
            </div>

            <span class="role-badge">Manajer</span>
        </header>

        <!-- RINGKASAN PENJUALAN -->
        <section class="summary-section">

            <h2>Ringkasan Penjualan</h2>

            <div class="summary-grid">

                <div class="summary-card">
                    <p>Total Penjualan Bulan Ini</p>
                    <h3><?= rupiah($total_penjualan); ?></h3>
                    <span>Transaksi selesai bulan ini</span>
                </div>

                <div class="summary-card">
                    <p>Jumlah Pesanan</p>
                    <h3><?= number_format($jumlah_pesanan, 0, ',', '.'); ?></h3>
                    <span>Pesanan selesai bulan ini</span>
                </div>

                <div class="summary-card">
                    <p>Rata-rata Transaksi</p>
                    <h3><?= rupiah($rata_rata); ?></h3>
                    <span>Rata-rata nilai pesanan</span>
                </div>

            </div>
        </section>

        <!-- GRAFIK DAN MENU TERLARIS -->
        <section class="dashboard-grid">

            <!-- GRAFIK PENJUALAN -->
            <div class="dashboard-card sales-chart">

                <h2>Tren Penjualan</h2>
                <p>7 hari terakhir</p>

                <div class="chart">

                    <?php foreach ($grafik as $item): ?>

                        <?php
                        $tinggi = 0;

                        // Hitung tinggi batang berdasarkan penjualan tertinggi.
                        if ($nilai_maksimum > 0) {
                            $tinggi = ($item['penjualan'] / $nilai_maksimum) * 100;
                        }
                        ?>

                        <div class="chart-item">

                            <div
                                class="chart-bar"
                                style="height: <?= $tinggi; ?>%;"
                                title="<?= rupiah($item['penjualan']); ?>"
                            ></div>

                            <span><?= $item['hari']; ?></span>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

            <!-- MENU TERLARIS -->
            <div class="dashboard-card">

                <h2>Menu Terlaris</h2>

                <?php if (mysqli_num_rows($query_terlaris) > 0): ?>

                    <?php
                    $nomor = 1;

                    while ($menu = mysqli_fetch_assoc($query_terlaris)):
                    ?>

                        <div class="popular-item">

                            <span class="popular-number">
                                <?= $nomor++; ?>
                            </span>

                            <div>
                                <h3>
                                    <?= htmlspecialchars($menu['nama_menu']); ?>
                                </h3>

                                <p>
                                    <?= number_format($menu['total_terjual'], 0, ',', '.'); ?>
                                    terjual
                                </p>
                            </div>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p>Belum ada data penjualan.</p>

                <?php endif; ?>

            </div>

        </section>

        <!-- STOK MENIPIS -->
        <section class="dashboard-card stock-section">

            <h2>Stok Menipis</h2>

            <table>

                <thead>
                    <tr>
                        <th>Nama Bahan</th>
                        <th>Sisa Stok</th>
                        <th>Batas Minimum</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($query_stok) > 0): ?>

                        <?php while ($bahan = mysqli_fetch_assoc($query_stok)): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($bahan['nama_bahan']); ?>
                                </td>

                                <td>
                                    <?= number_format($bahan['stok'], 2, ',', '.'); ?>
                                    <?= htmlspecialchars($bahan['satuan_dasar']); ?>
                                </td>

                                <td>
                                    <?= number_format($bahan['batas_minimum'], 2, ',', '.'); ?>
                                    <?= htmlspecialchars($bahan['satuan_dasar']); ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3">
                                Tidak ada stok yang menipis.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

</div>

<?php
include '../includes/footer.php';
?>