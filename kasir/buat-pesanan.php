
<?php
session_start();

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Kasir') {
    header("Location: ../login.php");
    exit;
}

include '../config/database.php';

$page_title = "Buat Pesanan";
$active_page = "buat-pesanan";

// Ambil menu aktif yang sudah memiliki resep
$query = mysqli_query($conn, "
    SELECT m.id, m.nama_menu, m.harga
    FROM menu m
    WHERE m.status = 'Aktif'
    AND EXISTS (
        SELECT 1 FROM resep r
        WHERE r.menu_id = m.id
    )
    ORDER BY m.nama_menu ASC
");

$daftar_menu = [];

while ($menu = mysqli_fetch_assoc($query)) {
    $daftar_menu[] = $menu;
}

include '../includes/head.php';
?>

<div class="kasir-layout">

    <?php include '../includes/sidebar-kasir.php'; ?>

    <main class="kasir-main">

        <header class="kasir-topbar">
            <h1>Buat Pesanan</h1>
            <span class="kasir-role">Kasir</span>
        </header>

        <section class="kasir-create-content">

            <!-- PILIH MENU -->
            <div class="kasir-menu-card">

                <h3>Pilih menu</h3>

                <div class="kasir-menu-list">

                    <?php if (count($daftar_menu) > 0): ?>

                        <?php foreach ($daftar_menu as $menu): ?>

                            <div class="kasir-menu-item">

                                <strong>
                                    <?= htmlspecialchars($menu['nama_menu']); ?>
                                </strong>

                                <span class="menu-price">
                                    Rp <?= number_format($menu['harga'], 0, ',', '.'); ?>
                                </span>

                                <div class="menu-quantity">

                                    <button
                                        type="button"
                                        class="btn-minus"
                                        data-id="<?= $menu['id']; ?>"
                                    >-</button>

                                    <span id="jumlah-<?= $menu['id']; ?>">0</span>

                                    <button
                                        type="button"
                                        class="btn-plus"
                                        data-id="<?= $menu['id']; ?>"
                                        data-nama="<?= htmlspecialchars($menu['nama_menu'], ENT_QUOTES); ?>"
                                        data-harga="<?= $menu['harga']; ?>"
                                    >+</button>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="menu-empty">
                            Belum ada menu aktif yang memiliki resep.
                        </div>

                    <?php endif; ?>

                </div>

                <!-- PILIH MEJA DAN PEMBAYARAN -->
                <div class="kasir-order-options">

                    <div class="option-group">

                        <label for="pilihMeja">Pilih Meja</label>

                        <select id="pilihMeja">

                            <?php for ($i = 1; $i <= 10; $i++): ?>

                                <option value="Meja <?= sprintf('%02d', $i); ?>">
                                    Meja <?= sprintf('%02d', $i); ?>
                                </option>

                            <?php endfor; ?>

                            <option value="Bawa Pulang">
                                Bawa Pulang
                            </option>

                        </select>

                    </div>

                    <div class="option-group">

                        <label>Metode Pembayaran</label>

                        <div class="payment-options">

                            <button
                                type="button"
                                class="payment-btn active"
                                data-payment="Tunai"
                            >
                                Cash
                            </button>

                            <button
                                type="button"
                                class="payment-btn"
                                data-payment="QRIS"
                            >
                                QRIS
                            </button>

                        </div>

                    </div>

                </div>

            </div>

            <!-- RINGKASAN BIAYA -->
            <div class="kasir-summary-card-dark">

                <h3>Ringkasan biaya</h3>

                <div id="ringkasanItem" class="ringkasan-item">
                    <p>Belum ada menu dipilih.</p>
                </div>

                <div class="summary-line">
                    <span>Subtotal</span>
                    <strong id="subtotal">Rp 0</strong>
                </div>

                <div class="summary-line">
                    <span>Biaya Layanan 5%</span>
                    <strong id="layanan">Rp 0</strong>
                </div>

                <div class="summary-line">
                    <span>Pajak 10%</span>
                    <strong id="pajak">Rp 0</strong>
                </div>

                <div class="summary-divider"></div>

                <div class="summary-total">
                    <span>Total</span>
                    <strong id="total">Rp 0</strong>
                </div>

                <button
                    type="button"
                    class="btn-simpan-pesanan"
                    disabled
                >
                    Simpan Pesanan
                </button>

                <a href="index.php" class="btn-batal-pesanan">
                    Batal
                </a>

                <small class="save-note">
                    Penyimpanan akan diaktifkan setelah proses pesanan
                    disambungkan ke database.
                </small>

            </div>

        </section>

    </main>

</div>

<script>
const keranjang = {};
let metodePembayaran = "Tunai";

function formatRupiah(angka) {
    return "Rp " + Math.round(angka).toLocaleString("id-ID");
}

// Tambah jumlah menu
document.querySelectorAll(".btn-plus").forEach(function(button) {

    button.addEventListener("click", function() {

        const id = this.dataset.id;
        const nama = this.dataset.nama;
        const harga = Number(this.dataset.harga);

        if (!keranjang[id]) {
            keranjang[id] = {
                nama: nama,
                harga: harga,
                jumlah: 0
            };
        }

        keranjang[id].jumlah++;

        perbaruiPesanan();

    });

});

// Kurangi jumlah menu
document.querySelectorAll(".btn-minus").forEach(function(button) {

    button.addEventListener("click", function() {

        const id = this.dataset.id;

        if (keranjang[id] && keranjang[id].jumlah > 0) {

            keranjang[id].jumlah--;

            if (keranjang[id].jumlah === 0) {
                delete keranjang[id];
            }

        }

        perbaruiPesanan();

    });

});

// Pilih pembayaran
document.querySelectorAll(".payment-btn").forEach(function(button) {

    button.addEventListener("click", function() {

        document.querySelectorAll(".payment-btn").forEach(function(btn) {
            btn.classList.remove("active");
        });

        this.classList.add("active");

        metodePembayaran = this.dataset.payment;

    });

});

// Hitung biaya
function perbaruiPesanan() {

    let subtotal = 0;
    let html = "";

    for (const id in keranjang) {

        const item = keranjang[id];

        subtotal += item.harga * item.jumlah;

        document.getElementById("jumlah-" + id).textContent =
            item.jumlah;

        html += `
            <div class="ringkasan-row">
                <span>${item.nama} x ${item.jumlah}</span>
                <strong>
                    ${formatRupiah(item.harga * item.jumlah)}
                </strong>
            </div>
        `;

    }

    // Reset jumlah menu yang sudah tidak dipilih
    document.querySelectorAll(".btn-plus").forEach(function(button) {

        const id = button.dataset.id;

        if (!keranjang[id]) {
            document.getElementById("jumlah-" + id).textContent = 0;
        }

    });

    if (html === "") {
        html = "<p>Belum ada menu dipilih.</p>";
    }

    const biayaLayanan = subtotal * 0.05;
    const pajak = (subtotal + biayaLayanan) * 0.10;
    const total = subtotal + biayaLayanan + pajak;

    document.getElementById("ringkasanItem").innerHTML = html;

    document.getElementById("subtotal").textContent =
        formatRupiah(subtotal);

    document.getElementById("layanan").textContent =
        formatRupiah(biayaLayanan);

    document.getElementById("pajak").textContent =
        formatRupiah(pajak);

    document.getElementById("total").textContent =
        formatRupiah(total);

}
</script>

<?php include '../includes/footer.php'; ?>
