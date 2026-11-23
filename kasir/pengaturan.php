<?php
session_start();

// Pastikan halaman hanya bisa dibuka oleh kasir yang sudah login
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Kasir') {
    header("Location: ../login.php");
    exit;
}

// Judul halaman dan menu aktif di sidebar
$page_title = "Pengaturan";
$active_page = "pengaturan";

include '../includes/head.php';
?>

<div class="kasir-layout">

    <?php include '../includes/sidebar-kasir.php'; ?>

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
                    </div>
                </div>

                <div class="staff-profile">

                    <div class="staff-avatar">
                        <?= strtoupper(substr($_SESSION['nama'], 0, 1)); ?>
                    </div>

                    <div class="staff-info">
                        <h4>
                            <?= htmlspecialchars($_SESSION['nama']); ?>
                        </h4>
                        <span>Kasir</span>
                    </div>

                </div>

                <div class="staff-detail">

                    <div>
                        <span>Nama Staff</span>
                        <strong>
                            <?= htmlspecialchars($_SESSION['nama']); ?>
                        </strong>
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
                    </div>
                </div>

                <div class="customer-search">

                    <label for="cariPelanggan">
                        Cari email pelanggan
                    </label>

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
