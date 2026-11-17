
<aside class="kasir-sidebar">

    <div class="kasir-brand">
        <h2>KEDAI KOPI<br>SENJA</h2>
    </div>

    <p class="kasir-label">MENU UTAMA</p>

    <nav class="kasir-navigation">

        <a href="/kedai-kopi-senja/kasir/index.php"
           class="<?= ($active_page ?? '') == 'pesanan' ? 'active' : ''; ?>">
            Daftar Pesanan
        </a>

        <a href="/kedai-kopi-senja/kasir/buat-pesanan.php"
           class="<?= ($active_page ?? '') == 'buat-pesanan' ? 'active' : ''; ?>">
            Buat Pesanan
        </a>

        <a href="/kedai-kopi-senja/kasir/pengaturan.php"
           class="<?= ($active_page ?? '') == 'pengaturan' ? 'active' : ''; ?>">
            Pengaturan
        </a>

    </nav>

<div class="sidebar-bottom">
    <p><?= htmlspecialchars($_SESSION['nama']); ?></p>
    <span>Kasir</span>

    <a href="/kedai-kopi-senja/logout.php">Keluar</a>
</div>

</aside>