<?php
session_start();
include '../config/database.php';

// Pastikan hanya kasir yang bisa membuat pesanan
if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Kasir') {
    header("Location: ../login.php");
    exit;
}

$page_title = "Buat Pesanan";
$active_page = "buat-pesanan";

$error_message = '';

// Buat token untuk memastikan form benar-benar dikirim dari halaman ini
if (empty($_SESSION['csrf_pesanan'])) {
    $_SESSION['csrf_pesanan'] = bin2hex(random_bytes(32));
}

/* =====================================
   PROSES SIMPAN PESANAN
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        // Periksa token supaya form tidak dikirim dari sumber yang tidak dikenal
        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_pesanan'], $_POST['csrf_token'])
        ) {
            throw new Exception("Permintaan tidak valid. Silakan muat ulang halaman.");
        }

        $nomor_meja_input = $_POST['nomor_meja'] ?? '';
        $metode_pembayaran = $_POST['metode_pembayaran'] ?? '';

        // Bawa pulang menggunakan nomor meja 0
        if ($nomor_meja_input === 'Bawa Pulang') {
            $nomor_meja = 0;
        } else {
            $nomor_meja = filter_var($nomor_meja_input, FILTER_VALIDATE_INT);

            // Pastikan nomor meja berada di antara 1 sampai 10
            if ($nomor_meja === false || $nomor_meja < 1 || $nomor_meja > 10) {
                throw new Exception("Nomor meja tidak valid.");
            }
        }

        // Batasi pilihan pembayaran yang boleh digunakan
        if (!in_array($metode_pembayaran, ['Tunai', 'QRIS'], true)) {
            throw new Exception("Metode pembayaran tidak valid.");
        }

        // Ambil data keranjang yang dikirim dari JavaScript
        $keranjang_post = json_decode($_POST['keranjang'] ?? '', true);

        if (!is_array($keranjang_post) || empty($keranjang_post)) {
            throw new Exception("Pilih minimal satu menu terlebih dahulu.");
        }

        // Mulai transaksi supaya data pesanan tersimpan secara bersamaan
        $conn->begin_transaction();

        $daftar_pesanan = [];
        $subtotal = 0;

        // Ambil harga asli dari database, bukan dari browser
        $stmt_menu = mysqli_prepare($conn, "
            SELECT m.id, m.nama_menu, m.harga
            FROM menu m
            WHERE m.id = ?
            AND m.status = 'Aktif'
            AND EXISTS (
                SELECT 1 FROM resep r
                WHERE r.menu_id = m.id
            )
        ");

        if (!$stmt_menu) {
            throw new Exception(mysqli_error($conn));
        }

        foreach ($keranjang_post as $id => $jumlah) {

            // Periksa ID menu dan jumlah yang dipesan
            $menu_id = filter_var($id, FILTER_VALIDATE_INT);
            $jumlah = filter_var($jumlah, FILTER_VALIDATE_INT);

            if (
                $menu_id === false ||
                $menu_id < 1 ||
                $jumlah === false ||
                $jumlah < 1 ||
                $jumlah > 99
            ) {
                throw new Exception("Data menu atau jumlah tidak valid.");
            }

            mysqli_stmt_bind_param($stmt_menu, "i", $menu_id);
            mysqli_stmt_execute($stmt_menu);

            $hasil_menu = mysqli_stmt_get_result($stmt_menu);
            $menu = mysqli_fetch_assoc($hasil_menu);

            // Pastikan menu masih aktif dan sudah memiliki resep
            if (!$menu) {
                throw new Exception("Ada menu yang tidak aktif atau belum memiliki resep.");
            }

            // Hitung subtotal berdasarkan harga dari database
            $harga = (float) $menu['harga'];
            $total_item = $harga * $jumlah;

            $subtotal += $total_item;

            // Masukkan menu yang valid ke daftar pesanan
            $daftar_pesanan[] = [
                'id' => (int) $menu['id'],
                'nama' => $menu['nama_menu'],
                'harga' => $harga,
                'jumlah' => $jumlah,
                'subtotal' => $total_item
            ];
        }

        mysqli_stmt_close($stmt_menu);

        if (empty($daftar_pesanan)) {
            throw new Exception("Keranjang pesanan masih kosong.");
        }

        // Hitung biaya layanan 5% dan pajak 10%
        $biaya_layanan = $subtotal * 0.05;
        $pajak = ($subtotal + $biaya_layanan) * 0.10;
        $total = $subtotal + $biaya_layanan + $pajak;

        // Ambil ID kasir yang sedang login
        $kasir_id = (int) $_SESSION['id'];

        // Simpan informasi utama pesanan ke database
        $stmt_pesanan = mysqli_prepare($conn, "
            INSERT INTO pesanan
            (nomor_meja, kasir_id, subtotal, biaya_layanan, pajak, total, metode_pembayaran)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        if (!$stmt_pesanan) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmt_pesanan,
            "iidddds",
            $nomor_meja,
            $kasir_id,
            $subtotal,
            $biaya_layanan,
            $pajak,
            $total,
            $metode_pembayaran
        );

        if (!mysqli_stmt_execute($stmt_pesanan)) {
            throw new Exception(mysqli_stmt_error($stmt_pesanan));
        }

        // Ambil ID pesanan untuk menghubungkannya dengan detail
        $pesanan_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt_pesanan);

        // Siapkan query untuk menyimpan setiap menu yang dipesan
        $stmt_detail = mysqli_prepare($conn, "
            INSERT INTO detail_pesanan
            (pesanan_id, menu_id, nama_menu, harga, jumlah, subtotal)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        if (!$stmt_detail) {
            throw new Exception(mysqli_error($conn));
        }

        foreach ($daftar_pesanan as $item) {

            $menu_id = $item['id'];
            $nama_menu = $item['nama'];
            $harga = $item['harga'];
            $jumlah = $item['jumlah'];
            $subtotal_item = $item['subtotal'];

            // Simpan rincian setiap menu ke pesanan yang sama
            mysqli_stmt_bind_param(
                $stmt_detail,
                "iisdid",
                $pesanan_id,
                $menu_id,
                $nama_menu,
                $harga,
                $jumlah,
                $subtotal_item
            );

            if (!mysqli_stmt_execute($stmt_detail)) {
                throw new Exception(mysqli_stmt_error($stmt_detail));
            }
        }

        mysqli_stmt_close($stmt_detail);

        // Selesaikan transaksi kalau semua data berhasil disimpan
        $conn->commit();

        // Token lama dihapus supaya dibuat ulang saat halaman dibuka lagi
        unset($_SESSION['csrf_pesanan']);

        header("Location: index.php?pesanan=berhasil");
        exit;

    } catch (Throwable $e) {

        // Batalkan seluruh perubahan kalau ada proses yang gagal
        $conn->rollback();
        $error_message = $e->getMessage();
    }
}

/* =====================================
   AMBIL MENU AKTIF YANG MEMILIKI RESEP
===================================== */

// Tampilkan hanya menu aktif yang sudah mempunyai resep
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

// Simpan semua menu hasil query ke dalam array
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

        <form method="POST" id="formPesanan">

            <!-- Token ini ikut dikirim saat form disubmit -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_pesanan']); ?>"
            >

            <!-- Keranjang JavaScript dikirim ke PHP lewat input ini -->
            <input
                type="hidden"
                name="keranjang"
                id="inputKeranjang"
            >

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

                    <!-- MEJA DAN PEMBAYARAN -->
                    <div class="kasir-order-options">

                        <div class="option-group">

                            <label for="pilihMeja">Pilih Meja</label>

                            <select id="pilihMeja" name="nomor_meja">

                                <?php for ($i = 1; $i <= 10; $i++): ?>

                                    <option value="<?= $i; ?>">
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

                            <!-- Nilai pembayaran yang akan dikirim ke PHP -->
                            <input
                                type="hidden"
                                name="metode_pembayaran"
                                id="inputPembayaran"
                                value="Tunai"
                            >

                        </div>

                    </div>

                </div>

                <!-- RINGKASAN -->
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
                        type="submit"
                        class="btn-simpan-pesanan"
                        id="btnSimpan"
                        disabled
                    >
                        Simpan Pesanan
                    </button>

                    <a href="index.php" class="btn-batal-pesanan">
                        Batal
                    </a>

                    <small class="save-note">
                        Pilih menu terlebih dahulu untuk menyimpan pesanan.
                    </small>

                </div>

            </section>

        </form>

        <?php if ($error_message): ?>
            <div class="supplier-alert error">
                <?= htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

    </main>

</div>

<script>
// Simpan menu yang dipilih sementara sebelum dikirim ke PHP
const keranjang = {};
let metodePembayaran = "Tunai";

// Ubah angka menjadi format Rupiah
function formatRupiah(angka) {
    return "Rp " + Math.round(angka).toLocaleString("id-ID");
}

// Amankan teks menu sebelum dimasukkan ke dalam HTML
function escapeHTML(teks) {
    return String(teks).replace(/[&<>"']/g, function(karakter) {
        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[karakter];
    });
}

/* TAMBAH MENU */

// Tambahkan jumlah menu saat tombol plus ditekan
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

        // Batasi jumlah maksimal satu menu sebanyak 99
        if (keranjang[id].jumlah < 99) {
            keranjang[id].jumlah++;
        }

        perbaruiPesanan();
    });
});

/* KURANGI MENU */

// Kurangi jumlah menu atau hapus dari keranjang jika sudah nol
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

/* PILIH PEMBAYARAN */

// Ganti metode pembayaran dan tandai tombol yang sedang dipilih
document.querySelectorAll(".payment-btn").forEach(function(button) {

    button.addEventListener("click", function() {

        document.querySelectorAll(".payment-btn").forEach(function(btn) {
            btn.classList.remove("active");
        });

        this.classList.add("active");

        metodePembayaran = this.dataset.payment;

        document.getElementById("inputPembayaran").value =
            metodePembayaran;
    });
});

/* HITUNG PESANAN */

// Perbarui daftar menu, jumlah, dan seluruh perhitungan biaya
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
                <span>${escapeHTML(item.nama)} x ${item.jumlah}</span>
                <strong>
                    ${formatRupiah(item.harga * item.jumlah)}
                </strong>
            </div>
        `;
    }

    // Tampilkan angka nol untuk menu yang tidak ada di keranjang
    document.querySelectorAll(".btn-plus").forEach(function(button) {

        const id = button.dataset.id;

        if (!keranjang[id]) {
            document.getElementById("jumlah-" + id).textContent = 0;
        }
    });

    if (html === "") {
        html = "<p>Belum ada menu dipilih.</p>";
    }

    // Hitung biaya layanan, pajak, dan total pembayaran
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

    // Siapkan data keranjang dalam format JSON untuk dikirim ke PHP
    const dataKeranjang = {};

    for (const id in keranjang) {
        dataKeranjang[id] = keranjang[id].jumlah;
    }

    document.getElementById("inputKeranjang").value =
        JSON.stringify(dataKeranjang);

    // Aktifkan tombol simpan hanya jika ada menu yang dipilih
    document.getElementById("btnSimpan").disabled =
        Object.keys(keranjang).length === 0;
}

/* CEGAH KIRIM PESANAN KOSONG */

// Periksa lagi keranjang sebelum form dikirim
document.getElementById("formPesanan").addEventListener("submit", function(e) {

    if (Object.keys(keranjang).length === 0) {
        e.preventDefault();
        alert("Pilih minimal satu menu terlebih dahulu.");
    }
});
</script>

<?php include '../includes/footer.php'; ?>