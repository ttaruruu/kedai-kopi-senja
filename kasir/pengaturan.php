
<?php
session_start();

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Kasir') {
    header("Location: ../login.php");
    exit;
}

$page_title = "Pengaturan";
include '../includes/head.php';
?>

<div class="kasir-layout">

    <!-- SIDEBAR -->
    <aside class="kasir-sidebar">
        <div class="kasir-brand">
            <h2>KEDAI KOPI<br>SENJA</h2>
        </div>

        <nav class="kasir-navigation">
            <a href="index.php">Daftar Pesanan</a>
            <a href="buat-pesanan.php">Buat Pesanan</a>
            <a href="pengaturan.php" class="active">Pengaturan</a>
        </nav>
    </aside>

    <!-- KONTEN -->
    <main class="kasir-main">

        <header class="kasir-topbar">
            <h1>Pengaturan</h1>
            <span class="kasir-role">Kasir</span>
        </header>

        <section class="kasir-settings-content">

            <!-- PROFIL STAFF -->
            <div class="settings-card">

                <div class="settings-heading">
                    <div>
                        <h3>Profil Staff</h3>
                        <p>Informasi akun staff yang sedang digunakan.</p>
                    </div>
                </div>

                <div class="staff-profile">

                    <div class="staff-avatar">
                        <?= strtoupper(substr($_SESSION['nama'], 0, 1)); ?>
                    </div>

                    <div class="staff-info">
                        <h4><?= htmlspecialchars($_SESSION['nama']); ?></h4>
                        <span>Kasir</span>
                    </div>

                </div>

                <div class="staff-detail">
                    <div>
                        <span>Nama Staff</span>
                        <strong><?= htmlspecialchars($_SESSION['nama']); ?></strong>
                    </div>

                    <div>
                        <span>Jabatan</span>
                        <strong>Kasir</strong>
                    </div>
                </div>

            </div>

            <!-- RESET PASSWORD PELANGGAN -->
            <div class="settings-card customer-reset-card">

                <div class="settings-heading">
                    <div>
                        <h3>Reset Password Pelanggan</h3>
                        <p>Kelola permintaan reset password akun pelanggan.</p>
                    </div>
                </div>

                <div class="customer-search">
                    <label for="cariPelanggan">Cari email pelanggan</label>

                    <input
                        type="text"
                        id="cariPelanggan"
                        placeholder="Masukkan email pelanggan..."
                    >
                </div>

                <div class="customer-table-wrapper">
                    <table class="customer-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Email Pelanggan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody id="daftarPelanggan">
                            <tr>
                                <td colspan="3" class="customer-empty">
                                    Data pelanggan belum dihubungkan.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div>

        </section>

    </main>
</div>

<?php include '../includes/footer.php'; ?>
