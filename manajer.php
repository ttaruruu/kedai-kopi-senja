
<?php
session_start();

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] != 'Manajer') {
    header("Location: index.php");
    exit;
}

$page_title = "Dashboard Manajer - Kedai Kopi Senja";
include 'includes/head.php';
?>

<div class="dashboard-page">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-logo">KS</div>
            <h2>KEDAI KOPI<br>SENJA</h2>
        </div>

        <p class="sidebar-label">MENU UTAMA</p>

        <nav class="sidebar-menu">
            <a href="manajer.php" class="active">Dashboard</a>
            <a href="#">Data Bahan</a>
            <a href="#">Data Menu</a>
            <a href="#">Data Resep</a>
            <a href="#">Stok Masuk</a>
            <a href="#">Laporan</a>
            <a href="#">Pengaturan</a>
        </nav>

        <div class="sidebar-bottom">
            <p><?= htmlspecialchars($_SESSION['nama']); ?></p>
            <span>Manajer</span>
            <a href="logout.php">Keluar</a>
        </div>
    </aside>

    <!-- KONTEN DASHBOARD -->
    <main class="dashboard-content">

        <header class="dashboard-header">
            <div>
                <p>Dashboard</p>
                <h1>Selamat Datang, <?= htmlspecialchars($_SESSION['nama']); ?>!</h1>
            </div>

            <span class="role-badge">Manajer</span>
        </header>

        <!-- RINGKASAN -->
        <section class="summary-section">
            <h2>Ringkasan Penjualan</h2>

            <div class="summary-grid">

                <div class="summary-card">
                    <p>Ringkasan Penjualan</p>
                    <h3>Rp 18.750.000</h3>
                    <span>+12,4% bulan ini</span>
                </div>

                <div class="summary-card">
                    <p>Jumlah Pesanan</p>
                    <h3>486</h3>
                    <span>38 pesanan hari ini</span>
                </div>

                <div class="summary-card">
                    <p>Rata-rata Transaksi</p>
                    <h3>Rp 38.580</h3>
                    <span>Naik Rp 2.450</span>
                </div>

            </div>
        </section>

        <!-- GRAFIK DAN MENU TERLARIS -->
        <section class="dashboard-grid">

            <div class="dashboard-card sales-chart">
                <h2>Tren Penjualan</h2>
                <p>7 hari terakhir</p>

                <div class="chart">
                    <div class="chart-item">
                        <div class="chart-bar" style="height: 45%;"></div>
                        <span>Sen</span>
                    </div>

                    <div class="chart-item">
                        <div class="chart-bar" style="height: 65%;"></div>
                        <span>Sel</span>
                    </div>

                    <div class="chart-item">
                        <div class="chart-bar" style="height: 55%;"></div>
                        <span>Rab</span>
                    </div>

                    <div class="chart-item">
                        <div class="chart-bar" style="height: 80%;"></div>
                        <span>Kam</span>
                    </div>

                    <div class="chart-item">
                        <div class="chart-bar" style="height: 60%;"></div>
                        <span>Jum</span>
                    </div>

                    <div class="chart-item">
                        <div class="chart-bar" style="height: 95%;"></div>
                        <span>Sab</span>
                    </div>

                    <div class="chart-item">
                        <div class="chart-bar" style="height: 75%;"></div>
                        <span>Min</span>
                    </div>
                </div>
            </div>

            <div class="dashboard-card">
                <h2>Menu Terlaris</h2>

                <div class="popular-item">
                    <span class="popular-number">1</span>
                    <div>
                        <h3>Kopi Susu Senja</h3>
                        <p>128 terjual</p>
                    </div>
                </div>

                <div class="popular-item">
                    <span class="popular-number">2</span>
                    <div>
                        <h3>Es Kopi Gula Aren</h3>
                        <p>96 terjual</p>
                    </div>
                </div>

                <div class="popular-item">
                    <span class="popular-number">3</span>
                    <div>
                        <h3>Cappuccino</h3>
                        <p>74 terjual</p>
                    </div>
                </div>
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
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td>Susu Segar</td>
                        <td>1.200 ml</td>
                    </tr>

                    <tr>
                        <td>Gula Aren</td>
                        <td>850 g</td>
                    </tr>

                    <tr>
                        <td>Cup 12 oz</td>
                        <td>24 pcs</td>
                    </tr>
                </tbody>
            </table>
        </section>

    </main>
</div>

<?php include 'includes/footer.php'; ?>