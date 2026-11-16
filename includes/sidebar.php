
<aside class="sidebar">

    <div class="sidebar-brand">
        <div class="sidebar-logo">KS</div>
        <h2>KEDAI KOPI<br>SENJA</h2>
    </div>

    <p class="sidebar-label">MENU UTAMA</p>

    <nav class="sidebar-menu">

        <a href="/kedai-kopi-senja/manajer.php"
           class="<?= ($active_page ?? '') == 'dashboard' ? 'active' : ''; ?>">
            Dashboard
        </a>

        <a href="/kedai-kopi-senja/bahan/index.php"
           class="<?= ($active_page ?? '') == 'bahan' ? 'active' : ''; ?>">
            Data Bahan
        </a>

        <a href="/kedai-kopi-senja/menu/index.php"
           class="<?= ($active_page ?? '') == 'menu' ? 'active' : ''; ?>">
            Data Menu
        </a>

        <a href="/kedai-kopi-senja/resep/index.php"
           class="<?= ($active_page ?? '') == 'resep' ? 'active' : ''; ?>">
            Data Resep
        </a>

        <a href="/kedai-kopi-senja/stok-masuk/index.php"
           class="<?= ($active_page ?? '') == 'stok' ? 'active' : ''; ?>">
            Stok Masuk
        </a>

        <a href="/kedai-kopi-senja/laporan/index.php"
           class="<?= ($active_page ?? '') == 'laporan' ? 'active' : ''; ?>">
            Laporan
        </a>

        <a href="/kedai-kopi-senja/pengaturan/index.php"
           class="<?= ($active_page ?? '') == 'pengaturan' ? 'active' : ''; ?>">
            Pengaturan
        </a>

    </nav>

    <div class="sidebar-bottom">
        <p><?= htmlspecialchars($_SESSION['nama']); ?></p>
        <span>Manajer</span>
        <a href="/kedai-kopi-senja/logout.php">Keluar</a>
    </div>

</aside>
