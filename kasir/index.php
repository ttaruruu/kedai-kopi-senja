
<?php
session_start();

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Kasir') {
    header("Location: ../login.php");
    exit;
}

$page_title = "Daftar Pesanan";
$active_page = "pesanan";

include '../includes/head.php';
?>

<div class="kasir-layout">

    <?php include '../includes/sidebar-kasir.php'; ?>

    <main class="kasir-main">

        <header class="kasir-topbar">
            <h1>Daftar Pesanan</h1>
            <span class="kasir-role">Kasir</span>
        </header>

        <section class="kasir-order-content">

            <div class="kasir-search">
                <label for="cariPesanan">Cari pesanan</label>

                <input
                    type="text"
                    id="cariPesanan"
                    placeholder="Nomor pesanan / meja..."
                >
            </div>

            <div class="kasir-order-table-wrapper">

                <table class="kasir-order-table">

                    <thead>
                        <tr>
                            <th>Nomor Pesanan</th>
                            <th>Meja</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="daftarPesanan">
                        <!-- Data pesanan akan ditampilkan dari database -->
                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<script>
const inputCari = document.getElementById('cariPesanan');

inputCari.addEventListener('input', function () {
    const kataKunci = this.value.toLowerCase();
    const barisPesanan = document.querySelectorAll('#daftarPesanan tr');

    barisPesanan.forEach(function (baris) {
        const isiBaris = baris.textContent.toLowerCase();

        baris.style.display = isiBaris.includes(kataKunci)
            ? ''
            : 'none';
    });
});
</script>

<?php include '../includes/footer.php'; ?>
