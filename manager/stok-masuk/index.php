<?php
session_start();

// Pastikan hanya manajer yang bisa membuka halaman ini
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../../login.php");
    exit;
}

require_once '../../config/database.php';

// Buat tabel riwayat jika belum tersedia
$buat_tabel = mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS stok_masuk (
        id INT AUTO_INCREMENT PRIMARY KEY,
        bahan_id INT NOT NULL,
        jumlah DECIMAL(12,2) NOT NULL,
        keterangan VARCHAR(255) NOT NULL,
        tanggal_masuk DATETIME NOT NULL,
        harga DECIMAL(12,2) NOT NULL,
        total DECIMAL(15,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB
");

if (!$buat_tabel) {
    die("Gagal membuat tabel riwayat: " . mysqli_error($conn));
}

// Proses penyimpanan stok masuk
if (isset($_POST['simpan'])) {

    $tanggal = $_POST['tanggal'] ?? '';
    $bahan_id = (int) ($_POST['bahan_id'] ?? 0);
    $jumlah_input = $_POST['jumlah'] ?? '';
    $harga_input = $_POST['harga'] ?? '';

    if (
        !$tanggal ||
        $bahan_id <= 0 ||
        !is_numeric($jumlah_input) ||
        !is_numeric($harga_input) ||
        (float) $jumlah_input <= 0 ||
        (float) $harga_input < 0
    ) {
        $_SESSION['pesan_stok'] = "Data stok masuk tidak valid.";
        $_SESSION['tipe_stok'] = "error";
        header("Location: index.php");
        exit;
    }

    // Hitung jumlah dan total pembelian
    $jumlah = (float) $jumlah_input;
    $harga = (float) $harga_input;
    $total = $jumlah * $harga;

    try {

        mysqli_begin_transaction($conn);

        // Pastikan bahan tersedia sebelum stok ditambahkan
        $cek = mysqli_prepare(
            $conn,
            "SELECT id FROM bahan WHERE id = ? FOR UPDATE"
        );

        if (!$cek) {
            throw new Exception("Cek bahan: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($cek, "i", $bahan_id);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) == 0) {
            throw new Exception("Bahan tidak ditemukan.");
        }

        mysqli_stmt_close($cek);

        // Tambahkan stok dan perbarui harga bahan
        $update = mysqli_prepare(
            $conn,
            "UPDATE bahan
             SET stok = stok + ?, harga_per_satuan = ?
             WHERE id = ?"
        );

        if (!$update) {
            throw new Exception("Update bahan: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $update,
            "ddi",
            $jumlah,
            $harga,
            $bahan_id
        );

        if (!mysqli_stmt_execute($update)) {
            throw new Exception(mysqli_stmt_error($update));
        }

        mysqli_stmt_close($update);

        // Simpan transaksi ke riwayat stok masuk
        $keterangan = "Penambahan stok";
        $tanggal_masuk = $tanggal . " 00:00:00";

        $insert = mysqli_prepare(
            $conn,
            "INSERT INTO stok_masuk
             (bahan_id, jumlah, keterangan, tanggal_masuk, harga, total)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        if (!$insert) {
            throw new Exception("Insert riwayat: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $insert,
            "idssdd",
            $bahan_id,
            $jumlah,
            $keterangan,
            $tanggal_masuk,
            $harga,
            $total
        );

        if (!mysqli_stmt_execute($insert)) {
            throw new Exception("Simpan riwayat: " . mysqli_stmt_error($insert));
        }

        mysqli_stmt_close($insert);

        // Simpan semua perubahan sekaligus
        mysqli_commit($conn);

        $_SESSION['pesan_stok'] = "Stok berhasil ditambahkan dan riwayat tersimpan.";
        $_SESSION['tipe_stok'] = "success";

    } catch (Throwable $e) {

        // Batalkan perubahan kalau ada proses yang gagal
        mysqli_rollback($conn);

        $_SESSION['pesan_stok'] = "Gagal: " . $e->getMessage();
        $_SESSION['tipe_stok'] = "error";
    }

    header("Location: index.php");
    exit;
}

// Ambil daftar bahan untuk pilihan dropdown
$query_bahan = mysqli_query(
    $conn,
    "SELECT id, nama_bahan, satuan_dasar, harga_per_satuan
     FROM bahan
     ORDER BY nama_bahan ASC"
);

if (!$query_bahan) {
    die("Gagal mengambil data bahan: " . mysqli_error($conn));
}

// Ambil riwayat stok masuk
$query_riwayat = mysqli_query(
    $conn,
    "SELECT sm.*, b.nama_bahan, b.satuan_dasar
     FROM stok_masuk sm
     JOIN bahan b ON sm.bahan_id = b.id
     ORDER BY sm.id DESC"
);

if (!$query_riwayat) {
    die("Gagal mengambil riwayat: " . mysqli_error($conn));
}

$page_title = "Stok Masuk";
$active_page = "stok";

include '../../includes/head.php';
?>

<div class="dashboard-page">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="main-content">

        <div class="page-header">
            <h1>Stok Masuk</h1>
            <span class="role-badge">Manajer</span>
        </div>

        <?php if (isset($_SESSION['pesan_stok'])) : ?>
            <div class="supplier-alert <?= $_SESSION['tipe_stok'] == 'success' ? 'success' : 'error'; ?>">
                <?= htmlspecialchars($_SESSION['pesan_stok']); ?>
            </div>

            <?php
            unset($_SESSION['pesan_stok']);
            unset($_SESSION['tipe_stok']);
            ?>
        <?php endif; ?>

        <!-- FORM STOK MASUK -->
        <div class="content-card stock-form-card">

            <div class="stock-section-title">
                <div>
                    <h2>Tambah Stok Masuk</h2>
                    <p>Catat penambahan persediaan bahan dari supplier.</p>
                </div>
            </div>

            <form action="" method="POST">

                <div class="stock-form-grid">

                    <div class="form-group">
                        <label for="tanggal">Tanggal Masuk</label>
                        <input
                            type="date"
                            id="tanggal"
                            name="tanggal"
                            value="<?= date('Y-m-d'); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="bahan_id">Nama Bahan</label>

                        <select name="bahan_id" id="bahan_id" required>
                            <option value="">Pilih bahan</option>

                            <?php while ($bahan = mysqli_fetch_assoc($query_bahan)) : ?>
                                <option
                                    value="<?= (int) $bahan['id']; ?>"
                                    data-satuan="<?= htmlspecialchars($bahan['satuan_dasar']); ?>"
                                    data-harga="<?= htmlspecialchars($bahan['harga_per_satuan']); ?>"
                                >
                                    <?= htmlspecialchars($bahan['nama_bahan']); ?>
                                </option>
                            <?php endwhile; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label for="jumlah">Jumlah Masuk</label>
                        <input
                            type="number"
                            name="jumlah"
                            id="jumlah"
                            min="0.01"
                            step="0.01"
                            placeholder="Contoh: 1000"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="satuan">Satuan</label>
                        <input
                            type="text"
                            id="satuan"
                            placeholder="Otomatis mengikuti bahan"
                            readonly
                        >
                    </div>

                    <div class="form-group">
                        <label for="harga">Harga Beli per Satuan Dasar</label>
                        <input
                            type="number"
                            name="harga"
                            id="harga"
                            min="0"
                            step="0.01"
                            placeholder="Contoh: 15"
                            required
                        >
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

        <!-- RIWAYAT STOK MASUK -->
        <div class="content-card">

            <div class="stock-section-title">
                <div>
                    <h2>Riwayat Stok Masuk</h2>
                    <p>Daftar transaksi penambahan persediaan bahan.</p>
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Nama Bahan</th>
                            <th>Jumlah</th>
                            <th>Harga per Satuan</th>
                            <th>Total</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (mysqli_num_rows($query_riwayat) > 0) : ?>

                            <?php $no = 1; ?>

                            <?php while ($riwayat = mysqli_fetch_assoc($query_riwayat)) : ?>
                                <tr>
                                    <td><?= $no++; ?></td>

                                    <td>
                                        <?= date('d-m-Y', strtotime($riwayat['tanggal_masuk'])); ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($riwayat['nama_bahan']); ?>
                                    </td>

                                    <td>
                                        <?= number_format($riwayat['jumlah'], 2, ',', '.'); ?>
                                        <?= htmlspecialchars($riwayat['satuan_dasar']); ?>
                                    </td>

                                    <td>
                                        Rp <?= number_format($riwayat['harga'], 0, ',', '.'); ?>
                                    </td>

                                    <td>
                                        Rp <?= number_format($riwayat['total'], 0, ',', '.'); ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>

                        <?php else : ?>

                            <tr>
                                <td colspan="6" style="text-align:center;">
                                    Belum ada riwayat stok masuk.
                                </td>
                            </tr>

                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </main>

</div>

<script>
// Isi satuan dan harga otomatis saat bahan dipilih
const bahanSelect = document.getElementById('bahan_id');
const satuanInput = document.getElementById('satuan');
const hargaInput = document.getElementById('harga');

bahanSelect.addEventListener('change', function () {
    const option = this.options[this.selectedIndex];

    satuanInput.value = option.dataset.satuan || '';
    hargaInput.value = option.dataset.harga || '';
});

// Kosongkan satuan saat form di-reset
document.querySelector('form').addEventListener('reset', function () {
    setTimeout(function () {
        satuanInput.value = '';
    }, 0);
});
</script>

<?php include '../../includes/footer.php'; ?>
