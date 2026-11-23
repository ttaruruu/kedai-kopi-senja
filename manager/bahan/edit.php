<?php
session_start();
include '../../config/database.php';

// Pastikan yang masuk sudah login sebagai Manajer.
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../../login.php");
    exit;
}

// Cek ID bahan yang mau diedit.
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = (int) $_GET['id'];
$error = "";


// AMBIL DATA BAHAN

// Ambil data bahan sesuai ID yang dipilih.
$query = mysqli_prepare($conn, "SELECT * FROM bahan WHERE id = ?");
mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$result = mysqli_stmt_get_result($query);
$bahan = mysqli_fetch_assoc($result);

// Kalau bahan tidak ditemukan, kembali ke daftar bahan.
if (!$bahan) {
    header("Location: index.php");
    exit;
}


// PROSES PERUBAHAN DATA

if (isset($_POST['simpan'])) {
    $nama_bahan = trim($_POST['nama_bahan']);
    $satuan_dasar = $_POST['satuan_dasar'];
    $stok = $_POST['stok'];
    $batas_minimum = $_POST['batas_minimum'];
    $harga_per_satuan = $_POST['harga_per_satuan'];

    $satuan_valid = ['g', 'ml', 'pcs'];

    // Pastikan data terisi dan nilainya tidak negatif.
    if (
        $nama_bahan == "" ||
        !in_array($satuan_dasar, $satuan_valid) ||
        !is_numeric($stok) ||
        !is_numeric($batas_minimum) ||
        !is_numeric($harga_per_satuan) ||
        $stok < 0 ||
        $batas_minimum < 0 ||
        $harga_per_satuan < 0
    ) {
        $error = "Periksa kembali data yang kamu masukkan.";
    } else {
        // Simpan perubahan data bahan ke database.
        $update = mysqli_prepare(
            $conn,
            "UPDATE bahan SET
                nama_bahan = ?,
                satuan_dasar = ?,
                stok = ?,
                batas_minimum = ?,
                harga_per_satuan = ?
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $update,
            "ssdddi",
            $nama_bahan,
            $satuan_dasar,
            $stok,
            $batas_minimum,
            $harga_per_satuan,
            $id
        );

        if (mysqli_stmt_execute($update)) {
            header("Location: index.php");
            exit;
        } else {
            $error = "Data bahan gagal diperbarui.";
        }
    }

    // Tampilkan lagi input terakhir kalau validasi gagal.
    $bahan['nama_bahan'] = $nama_bahan;
    $bahan['satuan_dasar'] = $satuan_dasar;
    $bahan['stok'] = $stok;
    $bahan['batas_minimum'] = $batas_minimum;
    $bahan['harga_per_satuan'] = $harga_per_satuan;
}

$page_title = "Edit Bahan - Kedai Kopi Senja";
$active_page = "bahan";

// Ambil bagian tampilan dari folder utama.
include '../../includes/head.php';
?>

<div class="dashboard-page">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="dashboard-content">

        <header class="dashboard-header">
            <div>
                <h1>Edit Bahan</h1>
            </div>
        </header>

        <section class="table-card">
            <div class="table-heading">
                <h2>Form Edit Bahan</h2>
            </div>

            <?php if ($error != ""): ?>
                <p class="form-error">
                    <?= htmlspecialchars($error); ?>
                </p>
            <?php endif; ?>

            <form method="POST" class="form-bahan">

                <div class="form-group">
                    <label>Nama Bahan</label>
                    <input
                        type="text"
                        name="nama_bahan"
                        value="<?= htmlspecialchars($bahan['nama_bahan']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Satuan Dasar</label>
                    <select name="satuan_dasar" required>
                        <option value="g" <?= $bahan['satuan_dasar'] == 'g' ? 'selected' : ''; ?>>Gram (g)</option>
                        <option value="ml" <?= $bahan['satuan_dasar'] == 'ml' ? 'selected' : ''; ?>>Mililiter (ml)</option>
                        <option value="pcs" <?= $bahan['satuan_dasar'] == 'pcs' ? 'selected' : ''; ?>>Pieces (pcs)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Stok</label>
                    <input
                        type="number"
                        name="stok"
                        min="0"
                        step="0.01"
                        value="<?= htmlspecialchars($bahan['stok']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Batas Minimum</label>
                    <input
                        type="number"
                        name="batas_minimum"
                        min="0"
                        step="0.01"
                        value="<?= htmlspecialchars($bahan['batas_minimum']); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Harga per Satuan (Rp)</label>
                    <input
                        type="number"
                        name="harga_per_satuan"
                        min="0"
                        step="0.01"
                        value="<?= htmlspecialchars($bahan['harga_per_satuan']); ?>"
                        required
                    >
                </div>

                <div class="form-action">
                    <a href="index.php" class="btn-secondary">Batal</a>
                    <button type="submit" name="simpan" class="btn-primary">
                        Simpan Perubahan
                    </button>
                </div>

            </form>
        </section>

    </main>
</div>

<?php include '../../includes/footer.php'; ?>
