
<?php
session_start();
include '../config/database.php';

// CEK LOGIN MANAJER
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../login.php");
    exit;
}

$error = "";

// PROSES SIMPAN BAHAN
if (isset($_POST['simpan'])) {

    $nama_bahan = trim($_POST['nama_bahan'] ?? '');
    $satuan_dasar = trim($_POST['satuan_dasar'] ?? '');
    $stok = $_POST['stok'] ?? '';
    $batas_minimum = $_POST['batas_minimum'] ?? '';
    $harga_per_satuan = $_POST['harga_per_satuan'] ?? '';

    // VALIDASI
    if (
        $nama_bahan == "" ||
        $satuan_dasar == "" ||
        !is_numeric($stok) ||
        !is_numeric($batas_minimum) ||
        !is_numeric($harga_per_satuan) ||
        $stok < 0 ||
        $batas_minimum < 0 ||
        $harga_per_satuan < 0 ||
        !in_array($satuan_dasar, ['g', 'ml', 'pcs'])
    ) {

        $error = "Semua data harus diisi dengan benar.";

    } else {

        // SIMPAN KE DATABASE
        $query = mysqli_prepare(
            $conn,
            "INSERT INTO bahan
            (nama_bahan, satuan_dasar, stok, batas_minimum, harga_per_satuan)
            VALUES (?, ?, ?, ?, ?)"
        );

        if ($query) {

            mysqli_stmt_bind_param(
                $query,
                "ssddd",
                $nama_bahan,
                $satuan_dasar,
                $stok,
                $batas_minimum,
                $harga_per_satuan
            );

            if (mysqli_stmt_execute($query)) {

                mysqli_stmt_close($query);

                header("Location: index.php");
                exit;

            } else {

                $error = "Bahan gagal ditambahkan.";

            }

            mysqli_stmt_close($query);

        } else {

            $error = "Terjadi kesalahan saat menyiapkan penyimpanan data.";

        }
    }
}

// INFORMASI HALAMAN
$page_title = "Tambah Bahan - Kedai Kopi Senja";
$active_page = "bahan";

include '../includes/head.php';
?>

<div class="dashboard-page">

    <?php include '../includes/sidebar.php'; ?>

    <main class="dashboard-content">

        <!-- HEADER -->
        <header class="dashboard-header">

            <div>
                <h1>Tambah Bahan</h1>
            </div>

            <span class="role-badge">Manajer</span>

        </header>


        <!-- KONTEN FORM -->
        <section class="form-card">

            <div class="table-heading">
                <h2>Informasi Bahan</h2>
            </div>


            <!-- PESAN ERROR -->
            <?php if ($error != ""): ?>

                <div class="form-error">
                    <?= htmlspecialchars($error); ?>
                </div>

            <?php endif; ?>


            <!-- FORM TAMBAH BAHAN -->
            <form method="POST" class="form-bahan">

                <!-- NAMA BAHAN -->
                <div class="form-group">

                    <label for="nama_bahan">Nama Bahan</label>

                    <input
                        type="text"
                        id="nama_bahan"
                        name="nama_bahan"
                        placeholder="Contoh: Kopi Arabika"
                        value="<?= htmlspecialchars($_POST['nama_bahan'] ?? ''); ?>"
                        required
                    >

                </div>


                <!-- STOK -->
                <div class="form-group">

                    <label for="stok">Stok</label>

                    <input
                        type="number"
                        id="stok"
                        name="stok"
                        min="0"
                        step="0.01"
                        placeholder="Masukkan stok"
                        value="<?= htmlspecialchars($_POST['stok'] ?? ''); ?>"
                        required
                    >

                    <small>Gunakan angka tanpa pemisah.</small>

                </div>


                <!-- SATUAN -->
                <div class="form-group">

                    <label for="satuan_dasar">Satuan</label>

                    <select
                        id="satuan_dasar"
                        name="satuan_dasar"
                        required
                    >

                        <option value="">Pilih satuan</option>

                        <option value="g"
                            <?= ($_POST['satuan_dasar'] ?? '') == 'g' ? 'selected' : ''; ?>>
                            Gram (g)
                        </option>

                        <option value="ml"
                            <?= ($_POST['satuan_dasar'] ?? '') == 'ml' ? 'selected' : ''; ?>>
                            Mililiter (ml)
                        </option>

                        <option value="pcs"
                            <?= ($_POST['satuan_dasar'] ?? '') == 'pcs' ? 'selected' : ''; ?>>
                            Pieces (pcs)
                        </option>

                    </select>

                </div>


                <!-- HARGA SUPPLIER -->
                <div class="form-group">

                    <label for="harga_per_satuan">Harga Supplier (Rp)</label>

                    <input
                        type="number"
                        id="harga_per_satuan"
                        name="harga_per_satuan"
                        min="0"
                        step="0.01"
                        placeholder="Masukkan harga"
                        value="<?= htmlspecialchars($_POST['harga_per_satuan'] ?? ''); ?>"
                        required
                    >

                    <small>Nilai harus lebih dari Rp0.</small>

                </div>


                <!-- BATAS MINIMUM -->
                <div class="form-group">

                    <label for="batas_minimum">Stok Minimum</label>

                    <input
                        type="number"
                        id="batas_minimum"
                        name="batas_minimum"
                        min="0"
                        step="0.01"
                        placeholder="Masukkan batas minimum"
                        value="<?= htmlspecialchars($_POST['batas_minimum'] ?? ''); ?>"
                        required
                    >

                    <small>Notifikasi muncul saat stok di bawah nilai ini.</small>

                </div>


                <!-- TOMBOL -->
                <div class="form-action">

                    <a href="index.php" class="btn-secondary">
                        Batal
                    </a>

                    <button
                        type="submit"
                        name="simpan"
                        class="btn-primary"
                    >
                        Simpan Bahan
                    </button>

                </div>

            </form>

        </section>

    </main>

</div>

<?php include '../includes/footer.php'; ?>
