
<?php
session_start();
include '../config/database.php';

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../login.php");
    exit;
}

$error = "";

if (isset($_POST['simpan'])) {

    $nama_menu = trim($_POST['nama_menu']);
    $deskripsi = trim($_POST['deskripsi']);
    $harga = $_POST['harga'];
    $status = $_POST['status'];

    if (
        $nama_menu == "" ||
        !is_numeric($harga) ||
        $harga <= 0 ||
        !in_array($status, ['Aktif', 'Nonaktif'])
    ) {
        $error = "Periksa kembali data menu yang dimasukkan.";
    } else {

        $query = mysqli_prepare(
            $conn,
            "INSERT INTO menu
            (nama_menu, deskripsi, harga, status)
            VALUES (?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $query,
            "ssds",
            $nama_menu,
            $deskripsi,
            $harga,
            $status
        );

        if (mysqli_stmt_execute($query)) {
            header("Location: index.php");
            exit;
        } else {
            $error = "Menu gagal ditambahkan.";
        }
    }
}

$nama_value = $_POST['nama_menu'] ?? '';
$deskripsi_value = $_POST['deskripsi'] ?? '';
$harga_value = $_POST['harga'] ?? '';
$status_value = $_POST['status'] ?? 'Aktif';

$page_title = "Tambah Menu - Kedai Kopi Senja";
$active_page = "menu";

include '../includes/head.php';
?>

<div class="dashboard-page">

    <?php include '../includes/sidebar.php'; ?>

    <main class="dashboard-content">

        <!-- HEADER -->
        <header class="dashboard-header">
            <div>
                <h1>Tambah Menu</h1>
            </div>

            <span class="role-badge">Manajer</span>
        </header>

        <!-- FORM TAMBAH MENU -->
        <section class="menu-edit-container">

            <div class="menu-edit-card">

                <h2>Detail Menu</h2>

                <?php if ($error != ""): ?>
                    <div class="menu-edit-error">
                        <?= htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">

                    <div class="menu-edit-grid">

                        <!-- NAMA MENU -->
                        <div class="menu-edit-group">
                            <label>Nama Menu</label>

                            <input
                                type="text"
                                name="nama_menu"
                                placeholder="Contoh: Kopi Susu Senja"
                                value="<?= htmlspecialchars($nama_value); ?>"
                                required
                            >
                        </div>

                        <!-- HARGA -->
                        <div class="menu-edit-group">
                            <label>Harga Jual (Rp)</label>

                            <input
                                type="number"
                                name="harga"
                                min="1"
                                step="1"
                                placeholder="Contoh: 28000"
                                value="<?= htmlspecialchars($harga_value); ?>"
                                required
                            >
                        </div>

                        <!-- STATUS -->
                        <div class="menu-edit-group">
                            <label>Status</label>

                            <select name="status" required>
                                <option value="Aktif"
                                    <?= $status_value == 'Aktif' ? 'selected' : ''; ?>>
                                    Aktif
                                </option>

                                <option value="Nonaktif"
                                    <?= $status_value == 'Nonaktif' ? 'selected' : ''; ?>>
                                    Nonaktif
                                </option>
                            </select>
                        </div>

                        <!-- DESKRIPSI -->
                        <div class="menu-edit-group">
                            <label>Deskripsi Menu</label>

                            <textarea
                                name="deskripsi"
                                rows="3"
                                placeholder="Masukkan deskripsi menu"
                            ><?= htmlspecialchars($deskripsi_value); ?></textarea>
                        </div>

                    </div>

                    <div class="menu-edit-info">
                        Lengkapi informasi menu sebelum menyimpan data.
                    </div>

                    <!-- TOMBOL -->
                    <div class="menu-edit-actions">

                        <a href="index.php" class="menu-btn-cancel">
                            Batal
                        </a>

                        <button
                            type="submit"
                            name="simpan"
                            class="menu-btn-save"
                        >
                            Simpan Menu
                        </button>

                    </div>

                </form>

            </div>

        </section>

    </main>

</div>

<?php include '../includes/footer.php'; ?>
