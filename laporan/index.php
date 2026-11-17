
<?php
session_start();

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../login.php");
    exit;
}

$page_title = "Laporan - Kedai Kopi Senja";
$active_page = "laporan";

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
            <div>
                <label for="periode">Periode Laporan</label>
                <select id="periode" name="periode">
                    <option value="hari">Hari Ini</option>
                    <option value="minggu">7 Hari Terakhir</option>
                    <option value="bulan">Bulan Ini</option>
                    <option value="tahun">Tahun Ini</option>
                </select>
            </div>
        </section>

        <!-- RINGKASAN -->
        <section class="report-summary">

            <div class="report-card">
                <span>Total Pendapatan</span>
                <h2>Rp 0</h2>
                <p>Seluruh penjualan</p>
            </div>

            <div class="report-card">
                <span>Total Transaksi</span>
                <h2>0</h2>
                <p>Transaksi berhasil</p>
            </div>

            <div class="report-card">
                <span>Rata-rata Transaksi</span>
                <h2>Rp 0</h2>
                <p>Nilai rata-rata pesanan</p>
            </div>

            <div class="report-card">
                <span>Total Menu Terjual</span>
                <h2>0</h2>
                <p>Jumlah seluruh porsi</p>
            </div>

        </section>

        <!-- GRAFIK DAN MENU TERLARIS -->
        <section class="report-grid">

            <div class="content-card report-chart">

                <div class="report-title">
                    <h2>Grafik Penjualan</h2>
                    <span>Ringkasan pendapatan harian</span>
                </div>

                <div class="chart-placeholder">
                    <div class="chart-bars">

                        <div class="chart-item">
                            <div class="chart-bar" style="height: 35%;"></div>
                            <span>Sen</span>
                        </div>

                        <div class="chart-item">
                            <div class="chart-bar" style="height: 55%;"></div>
                            <span>Sel</span>
                        </div>

                        <div class="chart-item">
                            <div class="chart-bar" style="height: 45%;"></div>
                            <span>Rab</span>
                        </div>

                        <div class="chart-item">
                            <div class="chart-bar" style="height: 75%;"></div>
                            <span>Kam</span>
                        </div>

                        <div class="chart-item">
                            <div class="chart-bar" style="height: 60%;"></div>
                            <span>Jum</span>
                        </div>

                        <div class="chart-item">
                            <div class="chart-bar" style="height: 90%;"></div>
                            <span>Sab</span>
                        </div>

                        <div class="chart-item">
                            <div class="chart-bar" style="height: 70%;"></div>
                            <span>Min</span>
                        </div>

                    </div>
                </div>

            </div>

            <div class="content-card report-best">

                <div class="report-title">
                    <h2>Menu Terlaris</h2>
                    <span>Menu dengan penjualan tertinggi</span>
                </div>

                <div class="report-empty">
                    Belum ada data penjualan.
                </div>

            </div>

        </section>

        <!-- RIWAYAT PENJUALAN -->
        <section class="content-card report-history">

            <div class="card-header">
                <div class="report-title">
                    <h2>Riwayat Penjualan</h2>
                    <span>Daftar transaksi berdasarkan periode</span>
                </div>

                <button type="button" class="btn-primary" onclick="window.print()">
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
                        <tr>
                            <td colspan="4" style="text-align: center;">
                                Belum ada data laporan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </section>

    </main>

</div>

<?php include '../includes/footer.php'; ?>
