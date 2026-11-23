<?php
session_start();

// Pastikan hanya manajer yang bisa membuka pengaturan
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../../login.php");
    exit;
}

$page_title = "Pengaturan";
$active_page = "pengaturan";

include '../../includes/head.php';
?>

<div class="dashboard-page">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="main-content">

        <div class="page-header">
            <div>
                <h1>Pengaturan</h1>
            </div>
        </div>

        <!-- INFORMASI AKUN -->

        <div class="content-card setting-card">

            <div class="setting-heading">
                <div>
                    <h2>Informasi Akun</h2>
                </div>
            </div>

            <div class="profile-section">

                <div class="profile-avatar">
                    <?= strtoupper(substr($_SESSION['nama'] ?? 'M', 0, 1)); ?>
                </div>

                <div class="profile-info">
                    <h3><?= htmlspecialchars($_SESSION['nama'] ?? 'Manajer'); ?></h3>
                    <span>Manajer</span>
                </div>

            </div>

            <div class="setting-divider"></div>

            <div class="setting-detail">
                <div>
                    <span>Nama Pengguna</span>
                    <strong><?= htmlspecialchars($_SESSION['nama'] ?? 'Manajer'); ?></strong>
                </div>

                <div>
                    <span>Peran Akun</span>
                    <strong>Manajer</strong>
                </div>
            </div>

        </div>

        <!-- UBAH PASSWORD -->

        <div class="content-card setting-card">

            <div class="setting-heading">
                <div>
                    <h2>Keamanan Akun</h2>
                </div>
            </div>

            <form action="ubah-password.php" method="POST">

                <div class="setting-form">
                    <label>Password Lama</label>
                    <input
                        type="password"
                        name="password_lama"
                        placeholder="Masukkan password lama"
                        required
                    >

                    <label>Password Baru</label>
                    <input
                        type="password"
                        name="password_baru"
                        placeholder="Masukkan password baru"
                        required
                    >

                    <label>Konfirmasi Password Baru</label>
                    <input
                        type="password"
                        name="konfirmasi_password"
                        placeholder="Ulangi password baru"
                        required
                    >
                </div>

                <div class="setting-actions">
                    <button type="submit" name="ubah_password" class="btn-primary">
                        Ubah Password
                    </button>
                </div>

            </form>

        </div>

    </main>

</div>

<?php include '../../includes/footer.php'; ?>
