
<?php
session_start();

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../login.php");
    exit;
}

$page_title = "Stok Masuk";
$active_page = "stok";

include '../includes/head.php';
?>

<div class="dashboard-page">

    <?php include '../includes/sidebar.php'; ?>

    <main class="main-content">

        <div class="page-header">
            <div>
                <h1>Stok Masuk</h1>
                <p>Catat dan pantau penambahan persediaan bahan.</p>
            </div>
        </div>

        <div class="stock-info">
            <div class="stock-info-text">
                <span>INFORMASI PEMBARUAN HARGA</span>
                <h3>Data Harga Bahan dari Supplier</h3>
                <p>
                    Harga bahan dapat diperbarui melalui layanan supplier.
                    Jika layanan tidak tersedia, gunakan harga terakhir yang tersimpan.
                </p>
            </div>
            <div class="stock-info-status">
                <span class="stock-dot"></span>
                Menunggu integrasi API
            </div>
        </div>

        <div class="content-card stock-form-card">

            <div class="stock-section-title">
                <div>
                    <h2>Tambah Stok Masuk</h2>
                    <p>Masukkan informasi pembelian bahan.</p>
                </div>
            </div>

            <form action="proses.php" method="POST">

                <div class="stock-form-grid">

                    <div class="form-group">
                        <label>Tanggal Masuk</label>
                        <input type="date" name="tanggal" required>
                    </div>

                    <div class="form-group">
                        <label>Nama Bahan</label>
                        <select name="bahan_id" required>
                            <option value="">Pilih bahan</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Jumlah Masuk</label>
                        <input type="number" name="jumlah"
                               min="0.01" step="0.01"
                               placeholder="Contoh: 1000" required>
                    </div>

                    <div class="form-group">
                        <label>Satuan</label>
                        <input type="text" placeholder="Otomatis mengikuti bahan"
                               disabled>
                    </div>

                    <div class="form-group">
                        <label>Harga Beli per Satuan Dasar</label>
                        <input type="number" name="harga"
                               min="0" step="0.01"
                               placeholder="Contoh: 15" required>
                    </div>

                </div>

                <div class="stock-form-actions">
                    <button type="reset" class="btn-secondary">
                        Reset
                    </button>

                    <button type="submit" name="simpan" class="btn-primary">
                        Simpan Stok Masuk
                    </button>
                </div>

            </form>

        </div>

        <div class="content-card">

            <div class="stock-section-title">
                <div>
                    <h2>Riwayat Stok Masuk</h2>
                    <p>Daftar transaksi penambahan persediaan bahan.</p>
                </div>
            </div>

            <div class="stock-empty">
                <h3>Belum Ada Riwayat</h3>
                <p>Riwayat stok masuk akan muncul setelah transaksi berhasil disimpan.</p>
            </div>

        </div>

    </main>

</div>

<?php include '../includes/footer.php'; ?>
