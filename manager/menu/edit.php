<?php
session_start();
require_once '../../config/database.php';

// Pastikan yang masuk memang manajer
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../../login.php");
    exit;
}

$id = (int) ($_GET['id'] ?? 0);

// Ambil data menu yang mau diedit
$query = mysqli_prepare($conn, "SELECT * FROM menu WHERE id = ?");
mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$result = mysqli_stmt_get_result($query);
$menu = mysqli_fetch_assoc($result);

if (!$menu) {
    header("Location: index.php");
    exit;
}

$error = "";

// Ambil daftar kategori untuk pilihan dropdown
$query_kategori = mysqli_query($conn, "
    SELECT * FROM master_kategori_menu
    ORDER BY nama_kategori ASC
");

$kategori_list = [];

while ($row = mysqli_fetch_assoc($query_kategori)) {
    $kategori_list[] = $row;
}

if (isset($_POST['simpan'])) {

    $nama_menu = trim($_POST['nama_menu'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $harga = $_POST['harga'] ?? '';
    $status = $_POST['status'] ?? '';
    $kode_kategori = $_POST['kode_kategori'] ?? '';

    // Pastikan kategori yang dipilih memang tersedia
    $cek_kategori = mysqli_prepare(
        $conn,
        "SELECT nama_kategori FROM master_kategori_menu WHERE kode_kategori = ?"
    );

    mysqli_stmt_bind_param($cek_kategori, "s", $kode_kategori);
    mysqli_stmt_execute($cek_kategori);

    $hasil_kategori = mysqli_stmt_get_result($cek_kategori);
    $kategori = mysqli_fetch_assoc($hasil_kategori);

    if (
        $nama_menu == "" ||
        !is_numeric($harga) ||
        $harga <= 0 ||
        !in_array($status, ['Aktif', 'Nonaktif']) ||
        !$kategori
    ) {
        $error = "Periksa kembali data menu yang dimasukkan.";
    } else {

        // Simpan perubahan data menu
        $update = mysqli_prepare(
            $conn,
            "UPDATE menu
             SET nama_menu = ?,
                 kategori = ?,
                 kode_kategori = ?,
                 deskripsi = ?,
                 harga = ?,
                 status = ?
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $update,
            "ssssdsi",
            $nama_menu,
            $kategori['nama_kategori'],
            $kode_kategori,
            $deskripsi,
            $harga,
            $status,
            $id
        );

        if (mysqli_stmt_execute($update)) {
            header("Location: index.php");
            exit;
        } else {
            $error = "Menu gagal diperbarui.";
        }
    }
}

// Kalau validasi gagal, tampilkan lagi data yang tadi diisi
$nama_value = $_POST['nama_menu'] ?? $menu['nama_menu'];
$deskripsi_value = $_POST['deskripsi'] ?? $menu['deskripsi'];
$harga_value = $_POST['harga'] ?? $menu['harga'];
$status_value = $_POST['status'] ?? $menu['status'];
$kategori_value = $_POST['kode_kategori'] ?? $menu['kode_kategori'];

$page_title = "Edit Menu - Kedai Kopi Senja";
$active_page = "menu";

include '../../includes/head.php';
?>

<div class="dashboard-page">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="dashboard-content">

        <header class="dashboard-header">
            <div>
                <h1>Edit Menu</h1>
            </div>

            <span class="role-badge">Manajer</span>
        </header>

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

                        <div class="menu-edit-group">
                            <label>Nama Menu</label>

                            <input
                                type="text"
                                name="nama_menu"
                                value="<?= htmlspecialchars($nama_value); ?>"
                                placeholder="Masukkan nama menu"
                                required
                            >
                        </div>

                        <div class="menu-edit-group">
                            <label>Kategori Menu</label>

                            <select name="kode_kategori" required>
                                <option value="">Pilih Kategori</option>

                                <?php foreach ($kategori_list as $item): ?>
                                    <option
                                        value="<?= htmlspecialchars($item['kode_kategori']); ?>"
                                        <?= $kategori_value == $item['kode_kategori'] ? 'selected' : ''; ?>
                                    >
                                        <?= htmlspecialchars($item['nama_kategori']); ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="menu-edit-group">
                            <label>Harga Jual (Rp)</label>

                            <input
                                type="number"
                                name="harga"
                                min="1"
                                step="1"
                                value="<?= htmlspecialchars($harga_value); ?>"
                                placeholder="Masukkan harga"
                                required
                            >
                        </div>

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
                        Informasi HPP dan margin dapat dihitung berdasarkan data resep menu.
                    </div>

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

<?php include '../../includes/footer.php'; ?>
