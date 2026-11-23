<?php
session_start();

// Pastikan halaman hanya bisa dibuka oleh kasir yang sudah login
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Kasir') {
    header("Location: ../login.php");
    exit;
}

include '../config/database.php';

$page_title = "Detail Struk Transaksi";
$active_page = "pesanan";

// Ambil ID pesanan dari URL
$id = (int) ($_GET['id'] ?? 0);

// Kalau ID tidak valid, kembali ke daftar pesanan
if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Ambil data utama pesanan berdasarkan ID
$stmt = mysqli_prepare($conn, "
    SELECT *
    FROM pesanan
    WHERE id = ?
");

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$pesanan = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Hentikan halaman kalau pesanan tidak ditemukan
if (!$pesanan) {
    echo "Pesanan tidak ditemukan.";
    exit;
}

// Ambil daftar menu yang ada di dalam pesanan
$stmt_detail = mysqli_prepare($conn, "
    SELECT nama_menu, harga, jumlah, subtotal
    FROM detail_pesanan
    WHERE pesanan_id = ?
    ORDER BY id ASC
");

mysqli_stmt_bind_param($stmt_detail, "i", $id);
mysqli_stmt_execute($stmt_detail);

$detail = mysqli_stmt_get_result($stmt_detail);

// Buat nomor transaksi dari tanggal dan ID pesanan
$nomor_transaksi = 'TRX-' .
    date('ymd', strtotime($pesanan['tanggal_pesanan'])) .
    '-' .
    str_pad($pesanan['id'], 3, '0', STR_PAD_LEFT);

// Ubah nomor meja ke format dua digit
$nomor_meja = 'Meja ' . sprintf('%02d', $pesanan['nomor_meja']);

// Ubah format tanggal agar lebih mudah dibaca
$tanggal = date(
    'd M Y, H.i',
    strtotime($pesanan['tanggal_pesanan'])
) . ' WIB';

// Biar semua nominal uang tampil dalam format rupiah
function rupiah($angka) {
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

include '../includes/head.php';
?>

<style>
/* HALAMAN STRUK */
.receipt-page {
    min-height: calc(100vh - 70px);
    padding: 35px 25px;
    background: #f4e9d8;
    box-sizing: border-box;
}

/* KARTU STRUK */
.receipt-card {
    width: 100%;
    max-width: 650px;
    margin: 0 auto;
    padding: 35px 30px 30px;
    background: #ffffff;
    border-radius: 12px;
    box-sizing: border-box;
}

/* HEADER STRUK */
.receipt-header {
    text-align: center;
    margin-bottom: 35px;
}

.receipt-header h2 {
    margin: 0 0 10px;
    color: #3d2419;
    font-size: 20px;
}

.receipt-header p {
    margin: 0;
    color: #888;
    font-size: 12px;
}

/* STATUS */
.receipt-badge {
    display: inline-block;
    margin-top: 15px;
    padding: 6px 13px;
    background: #31845f;
    color: white;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

/* TABEL MENU */
.receipt-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 35px;
    font-size: 12px;
}

.receipt-table th {
    padding: 10px 8px;
    background: #fff2e6;
    color: #75472e;
    text-align: left;
    font-weight: bold;
}

.receipt-table td {
    padding: 9px 8px;
    color: #3d2419;
    border-bottom: 1px solid #f3eee8;
}

.receipt-table th:nth-child(2),
.receipt-table td:nth-child(2) {
    text-align: center;
    width: 55px;
}

.receipt-table th:nth-child(3),
.receipt-table td:nth-child(3),
.receipt-table th:nth-child(4),
.receipt-table td:nth-child(4) {
    text-align: right;
    white-space: nowrap;
}

/* RINGKASAN BIAYA */
.receipt-summary {
    width: 62%;
    margin-left: auto;
}

.receipt-summary-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 15px;
    color: #4a3023;
    font-size: 13px;
}

.receipt-summary-row strong {
    white-space: nowrap;
}

.receipt-total {
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid #ddd;
    font-size: 16px;
    font-weight: bold;
}

.receipt-total strong {
    color: #f0782b;
    font-size: 19px;
}

/* TOMBOL */
.receipt-buttons {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-top: 30px;
}

.btn-print-receipt,
.btn-back-receipt {
    display: inline-block;
    min-width: 150px;
    padding: 11px 20px;
    border: none;
    border-radius: 6px;
    text-align: center;
    text-decoration: none;
    font-size: 13px;
    font-weight: bold;
    cursor: pointer;
}

.btn-print-receipt {
    background: #ef792d;
    color: white;
}

.btn-print-receipt:hover {
    background: #d96520;
}

.btn-back-receipt {
    background: #f2e8dd;
    color: #593724;
}

/* RESPONSIVE */
@media (max-width: 600px) {
    .receipt-page {
        padding: 18px 10px;
    }

    .receipt-card {
        padding: 25px 15px;
    }

    .receipt-table {
        font-size: 10px;
    }

    .receipt-table th,
    .receipt-table td {
        padding: 8px 4px;
    }

    .receipt-summary {
        width: 100%;
    }
}

/* CETAK STRUK */
@media print {
    body {
        background: white !important;
    }

    /* Sembunyikan bagian navigasi dan tombol saat dicetak */
    .kasir-sidebar,
    .kasir-topbar,
    .receipt-buttons,
    .kasir-role {
        display: none !important;
    }

    /* Atur halaman supaya struk memenuhi area cetak */
    .kasir-layout,
    .kasir-main,
    .receipt-page {
        display: block !important;
        width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: visible !important;
        background: white !important;
    }

    .receipt-card {
        max-width: 100%;
        margin: 0 auto;
        padding: 20px;
        border-radius: 0;
        box-shadow: none;
    }
}
</style>

<div class="kasir-layout">

    <?php include '../includes/sidebar-kasir.php'; ?>

    <main class="kasir-main">

        <header class="kasir-topbar">
            <h1>Detail Struk Transaksi</h1>
            <span class="kasir-role">Kasir</span>
        </header>

        <section class="receipt-page">

            <div class="receipt-card">

                <!-- HEADER STRUK -->
                <div class="receipt-header">

                    <h2>KEDAI KOPI SENJA</h2>

                    <p>
                        <?= htmlspecialchars($nomor_transaksi); ?>
                        &nbsp; • &nbsp;
                        <?= htmlspecialchars($tanggal); ?>
                    </p>

                    <span class="receipt-badge">
                        Harga transaksi tersimpan
                    </span>

                </div>

                <!-- DAFTAR MENU -->
                <table class="receipt-table">

                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Jml</th>
                            <th>Harga</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($detail) > 0): ?>

                            <?php while ($item = mysqli_fetch_assoc($detail)): ?>

                                <tr>
                                    <td>
                                        <?= htmlspecialchars($item['nama_menu']); ?>
                                    </td>

                                    <td>
                                        <?= (int) $item['jumlah']; ?>
                                    </td>

                                    <td>
                                        <?= rupiah($item['harga']); ?>
                                    </td>

                                    <td>
                                        <?= rupiah($item['subtotal']); ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

                <!-- RINGKASAN -->
                <div class="receipt-summary">

                    <div class="receipt-summary-row">
                        <span>Subtotal</span>
                        <strong><?= rupiah($pesanan['subtotal']); ?></strong>
                    </div>

                    <div class="receipt-summary-row">
                        <span>Layanan 5%</span>
                        <strong><?= rupiah($pesanan['biaya_layanan']); ?></strong>
                    </div>

                    <div class="receipt-summary-row">
                        <span>Pajak 10%</span>
                        <strong><?= rupiah($pesanan['pajak']); ?></strong>
                    </div>

                    <div class="receipt-summary-row receipt-total">
                        <span>TOTAL</span>
                        <strong><?= rupiah($pesanan['total']); ?></strong>
                    </div>

                    <div class="receipt-summary-row">
                        <span>Metode Pembayaran</span>
                        <strong>
                            <?= htmlspecialchars($pesanan['metode_pembayaran']); ?>
                        </strong>
                    </div>

                    <div class="receipt-summary-row">
                        <span><?= htmlspecialchars($nomor_meja); ?></span>
                    </div>

                </div>

                <!-- TOMBOL -->
                <div class="receipt-buttons">

                    <button
                        type="button"
                        class="btn-print-receipt"
                        onclick="window.print()"
                    >
                        Cetak Struk
                    </button>

                    <a href="index.php" class="btn-back-receipt">
                        Kembali
                    </a>

                </div>

            </div>

        </section>

    </main>

</div>

<?php
// Tutup statement detail setelah data selesai ditampilkan
mysqli_stmt_close($stmt_detail);
include '../includes/footer.php';
?>
