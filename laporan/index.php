
<?php
session_start();

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../login.php");
    exit;
}

require_once '../config/database.php';

$page_title = "Laporan - Kedai Kopi Senja";
$active_page = "laporan";

// FORMAT RUPIAH
function rupiah($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// FILTER PERIODE
$periode = $_GET['periode'] ?? 'bulan';

switch ($periode) {
    case 'hari':
        $tanggalMulai = date('Y-m-d');
        $tanggalAkhir = date('Y-m-d');
        $labelPeriode = 'Hari Ini';
        break;

    case 'minggu':
        $tanggalMulai = date('Y-m-d', strtotime('-6 days'));
        $tanggalAkhir = date('Y-m-d');
        $labelPeriode = '7 Hari Terakhir';
        break;

    case 'tahun':
        $tanggalMulai = date('Y-01-01');
        $tanggalAkhir = date('Y-12-31');
        $labelPeriode = 'Tahun Ini';
        break;

    default:
        $periode = 'bulan';
        $tanggalMulai = date('Y-m-01');
        $tanggalAkhir = date('Y-m-t');
        $labelPeriode = 'Bulan Ini';
        break;
}

$mulai = $tanggalMulai . ' 00:00:00';
$akhir = $tanggalAkhir . ' 23:59:59';


// ==========================================
// 1. RINGKASAN PENJUALAN
// ==========================================

$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(total), 0) AS total_pendapatan,
        COALESCE(AVG(total), 0) AS rata_rata
    FROM pesanan
    WHERE status = 'Selesai'
    AND tanggal_pesanan BETWEEN ? AND ?
");

$stmt->bind_param("ss", $mulai, $akhir);
$stmt->execute();

$ringkasan = $stmt->get_result()->fetch_assoc();
$stmt->close();


// ==========================================
// 2. TOTAL MENU TERJUAL
// ==========================================

$stmt = $conn->prepare("
    SELECT COALESCE(SUM(dp.jumlah), 0) AS total_menu
    FROM detail_pesanan dp
    JOIN pesanan p ON dp.pesanan_id = p.id
    WHERE p.status = 'Selesai'
    AND p.tanggal_pesanan BETWEEN ? AND ?
");

$stmt->bind_param("ss", $mulai, $akhir);
$stmt->execute();

$totalMenu = $stmt->get_result()->fetch_assoc()['total_menu'];
$stmt->close();


// ==========================================
// 3. PENJUALAN PER MENU
// ==========================================

$stmt = $conn->prepare("
    SELECT
        dp.menu_id,
        dp.nama_menu,
        SUM(dp.jumlah) AS jumlah_terjual,
        SUM(dp.subtotal) AS pendapatan
    FROM detail_pesanan dp
    JOIN pesanan p ON dp.pesanan_id = p.id
    WHERE p.status = 'Selesai'
    AND p.tanggal_pesanan BETWEEN ? AND ?
    GROUP BY dp.menu_id, dp.nama_menu
    ORDER BY jumlah_terjual DESC
");

$stmt->bind_param("ss", $mulai, $akhir);
$stmt->execute();

$hasilMenu = $stmt->get_result();
$daftarMenu = [];

while ($row = $hasilMenu->fetch_assoc()) {
    $daftarMenu[] = $row;
}

$stmt->close();


// ==========================================
// 4. HITUNG HPP DAN MARGIN
// ==========================================

foreach ($daftarMenu as &$menu) {

    $menuId = $menu['menu_id'];

    $stmtHpp = $conn->prepare("
        SELECT COALESCE(
            SUM(r.jumlah * b.harga_per_satuan), 0
        ) AS hpp
        FROM resep r
        JOIN bahan b ON r.bahan_id = b.id
        WHERE r.menu_id = ?
    ");

    $stmtHpp->bind_param("i", $menuId);
    $stmtHpp->execute();

    $hpp = $stmtHpp->get_result()->fetch_assoc()['hpp'];
    $stmtHpp->close();

    $menu['hpp_per_porsi'] = (float)$hpp;

    $menu['total_hpp'] =
        $menu['hpp_per_porsi'] * $menu['jumlah_terjual'];

    $menu['margin'] =
        $menu['pendapatan'] - $menu['total_hpp'];
}

unset($menu);


// ==========================================
// 5. GRAFIK PENJUALAN
// ==========================================

$stmt = $conn->prepare("
    SELECT
        DATE(tanggal_pesanan) AS tanggal,
        SUM(total) AS pendapatan
    FROM pesanan
    WHERE status = 'Selesai'
    AND tanggal_pesanan BETWEEN ? AND ?
    GROUP BY DATE(tanggal_pesanan)
    ORDER BY tanggal ASC
");

$stmt->bind_param("ss", $mulai, $akhir);
$stmt->execute();

$hasilGrafik = $stmt->get_result();
$dataGrafik = [];

while ($row = $hasilGrafik->fetch_assoc()) {
    $dataGrafik[] = $row;
}

$stmt->close();

$pendapatanMaks = 0;

foreach ($dataGrafik as $data) {
    $pendapatanMaks = max(
        $pendapatanMaks,
        (float)$data['pendapatan']
    );
}


// ==========================================
// 6. RIWAYAT PENJUALAN
// ==========================================

$stmt = $conn->prepare("
    SELECT
        DATE(tanggal_pesanan) AS tanggal,
        COUNT(*) AS jumlah_transaksi,
        SUM(total) AS pendapatan
    FROM pesanan
    WHERE status = 'Selesai'
    AND tanggal_pesanan BETWEEN ? AND ?
    GROUP BY DATE(tanggal_pesanan)
    ORDER BY tanggal DESC
");

$stmt->bind_param("ss", $mulai, $akhir);
$stmt->execute();

$riwayat = $stmt->get_result();


// ==========================================
// 7. BAHAN MENIPIS
// ==========================================

$bahanMenipis = $conn->query("
    SELECT
        nama_bahan,
        stok,
        batas_minimum,
        satuan_dasar
    FROM bahan
    WHERE stok <= batas_minimum
    ORDER BY stok ASC
");


// ==========================================
// 8. TAMPILAN
// ==========================================

include '../includes/head.php';
?>

<div class="dashboard-page">

    <?php include '../includes/sidebar.php'; ?>

    <main class="dashboard-content">

        <!-- HEADER -->
        <header class="dashboard-header">
            <h1>Laporan Penjualan</h1>
            <span class="role-badge">Manajer</span>
        </header>


        <!-- FILTER PERIODE -->
        <section class="report-filter">

            <form method="GET">
                <div>
                    <label for="periode">Periode Laporan</label>

                    <select
                        id="periode"
                        name="periode"
                        onchange="this.form.submit()"
                    >
                        <option value="hari" <?= $periode == 'hari' ? 'selected' : '' ?>>
                            Hari Ini
                        </option>

                        <option value="minggu" <?= $periode == 'minggu' ? 'selected' : '' ?>>
                            7 Hari Terakhir
                        </option>

                        <option value="bulan" <?= $periode == 'bulan' ? 'selected' : '' ?>>
                            Bulan Ini
                        </option>

                        <option value="tahun" <?= $periode == 'tahun' ? 'selected' : '' ?>>
                            Tahun Ini
                        </option>
                    </select>
                </div>
            </form>

        </section>


        <!-- RINGKASAN -->
        <section class="report-summary">

            <div class="report-card">
                <span>Total Pendapatan</span>
                <h2><?= rupiah($ringkasan['total_pendapatan']) ?></h2>
                <p><?= $labelPeriode ?></p>
            </div>

            <div class="report-card">
                <span>Total Transaksi</span>
                <h2><?= number_format($ringkasan['total_transaksi']) ?></h2>
                <p>Pesanan selesai</p>
            </div>

            <div class="report-card">
                <span>Rata-rata Transaksi</span>
                <h2><?= rupiah($ringkasan['rata_rata']) ?></h2>
                <p>Rata-rata per pesanan</p>
            </div>

            <div class="report-card">
                <span>Total Menu Terjual</span>
                <h2><?= number_format($totalMenu) ?></h2>
                <p>Jumlah seluruh porsi</p>
            </div>

        </section>


        <!-- GRAFIK DAN MENU TERLARIS -->
        <section class="report-grid">

            <!-- GRAFIK -->
            <div class="content-card report-chart">

                <div class="report-title">
                    <h2>Grafik Penjualan</h2>
                    <span>Pendapatan harian · <?= $labelPeriode ?></span>
                </div>

                <div class="chart-placeholder">

                    <?php if (count($dataGrafik) > 0): ?>

                        <div class="chart-bars">

                            <?php foreach ($dataGrafik as $data): ?>

                                <?php
                                $tinggi = $pendapatanMaks > 0
                                    ? ($data['pendapatan'] / $pendapatanMaks) * 100
                                    : 0;
                                ?>

                                <div class="chart-item">

                                    <div
                                        class="chart-bar"
                                        style="height: <?= max(5, $tinggi) ?>%;"
                                        title="<?= rupiah($data['pendapatan']) ?>"
                                    ></div>

                                    <span>
                                        <?= date('d/m', strtotime($data['tanggal'])) ?>
                                    </span>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="report-empty">
                            Belum ada penjualan pada periode ini.
                        </div>

                    <?php endif; ?>

                </div>

            </div>


            <!-- MENU TERLARIS -->
            <div class="content-card report-best">

                <div class="report-title">
                    <h2>Menu Terlaris</h2>
                    <span>5 menu dengan penjualan tertinggi</span>
                </div>

                <?php if (count($daftarMenu) > 0): ?>

                    <?php foreach (array_slice($daftarMenu, 0, 5) as $index => $menu): ?>

                        <div style="
                            display:flex;
                            justify-content:space-between;
                            align-items:center;
                            gap:10px;
                            padding:12px 0;
                            border-bottom:1px solid #eee6dd;
                        ">

                            <div>
                                <strong>
                                    <?= ($index + 1) ?>.
                                    <?= htmlspecialchars($menu['nama_menu']) ?>
                                </strong>

                                <p style="font-size:11px;color:#a18c79;margin-top:5px;">
                                    <?= number_format($menu['jumlah_terjual']) ?> porsi terjual
                                </p>
                            </div>

                            <strong style="font-size:12px;">
                                <?= rupiah($menu['pendapatan']) ?>
                            </strong>

                        </div>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="report-empty">
                        Belum ada data penjualan.
                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- ANALISIS PENJUALAN MENU -->
        <section class="content-card report-history">

            <div class="report-title">
                <h2>Analisis Penjualan Menu</h2>
                <span>Pendapatan, HPP, dan margin setiap menu</span>
            </div>

            <div class="table-wrapper">

                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Menu</th>
                            <th>Terjual</th>
                            <th>Pendapatan</th>
                            <th>Total HPP</th>
                            <th>Margin</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($daftarMenu) > 0): ?>

                            <?php foreach ($daftarMenu as $index => $menu): ?>

                                <tr>
                                    <td><?= $index + 1 ?></td>

                                    <td>
                                        <?= htmlspecialchars($menu['nama_menu']) ?>
                                    </td>

                                    <td>
                                        <?= number_format($menu['jumlah_terjual']) ?>
                                    </td>

                                    <td>
                                        <?= rupiah($menu['pendapatan']) ?>
                                    </td>

                                    <td>
                                        <?= rupiah($menu['total_hpp']) ?>
                                    </td>

                                    <td>
                                        <?= rupiah($menu['margin']) ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" style="text-align:center;">
                                    Belum ada data penjualan.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>
                </table>

            </div>

            <p style="font-size:11px;color:#a18c79;margin-top:12px;">
                * HPP dan margin merupakan estimasi berdasarkan harga bahan saat ini.
            </p>

        </section>


        <!-- BAHAN MENIPIS -->
        <section class="content-card report-history">

            <div class="report-title">
                <h2>Peringatan Stok Bahan</h2>
                <span>Bahan yang stoknya mencapai batas minimum</span>
            </div>

            <div class="table-wrapper">

                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Bahan</th>
                            <th>Stok Saat Ini</th>
                            <th>Batas Minimum</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($bahanMenipis && $bahanMenipis->num_rows > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($bahan = $bahanMenipis->fetch_assoc()): ?>

                                <tr>
                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= htmlspecialchars($bahan['nama_bahan']) ?>
                                    </td>

                                    <td>
                                        <?= number_format($bahan['stok'], 2, ',', '.') ?>
                                        <?= $bahan['satuan_dasar'] ?>
                                    </td>

                                    <td>
                                        <?= number_format($bahan['batas_minimum'], 2, ',', '.') ?>
                                        <?= $bahan['satuan_dasar'] ?>
                                    </td>

                                    <td>Perlu restok</td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5" style="text-align:center;">
                                    Semua stok bahan masih mencukupi.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>
                </table>

            </div>

        </section>


        <!-- RIWAYAT PENJUALAN -->
        <section class="content-card report-history">

            <div class="card-header">

                <div class="report-title">
                    <h2>Riwayat Penjualan</h2>
                    <span>Ringkasan transaksi berdasarkan tanggal</span>
                </div>

                <button
                    type="button"
                    class="btn-primary"
                    onclick="window.print()"
                >
                    Cetak Laporan
                </button>

            </div>

            <div class="table-wrapper">

                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Jumlah Transaksi</th>
                            <th>Total Pendapatan</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($riwayat->num_rows > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($row = $riwayat->fetch_assoc()): ?>

                                <tr>
                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= date('d-m-Y', strtotime($row['tanggal'])) ?>
                                    </td>

                                    <td>
                                        <?= number_format($row['jumlah_transaksi']) ?>
                                    </td>

                                    <td>
                                        <?= rupiah($row['pendapatan']) ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" style="text-align:center;">
                                    Belum ada data laporan.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>
                </table>

            </div>

        </section>

    </main>

</div>

<?php include '../includes/footer.php'; ?>
