
<?php
session_start();

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Kasir') {
    header("Location: ../login.php");
    exit;
}

include '../config/database.php';

$page_title = "Daftar Pesanan";
$active_page = "pesanan";

// PROSES AKSI PESANAN

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if ($id > 0 && $aksi === 'proses') {

        mysqli_begin_transaction($conn);

        try {
            // Ambil pesanan dan kunci datanya
            $cek = mysqli_prepare(
                $conn,
                "SELECT status, stok_dikurangi
                 FROM pesanan
                 WHERE id = ?
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param($cek, "i", $id);
            mysqli_stmt_execute($cek);
            mysqli_stmt_bind_result($cek, $status, $stok_dikurangi);

            $pesanan_ada = mysqli_stmt_fetch($cek);
            mysqli_stmt_close($cek);

            if (!$pesanan_ada || $status !== 'Baru' || $stok_dikurangi == 1) {
                throw new Exception("Pesanan tidak bisa diproses.");
            }

            // Hitung kebutuhan bahan berdasarkan jumlah pesanan
            $query = mysqli_prepare(
                $conn,
                "SELECT
                    b.id,
                    b.nama_bahan,
                    SUM(r.jumlah * dp.jumlah) AS total_kebutuhan
                 FROM detail_pesanan dp
                 JOIN resep r ON dp.menu_id = r.menu_id
                 JOIN bahan b ON r.bahan_id = b.id
                 WHERE dp.pesanan_id = ?
                 GROUP BY b.id, b.nama_bahan"
            );

            mysqli_stmt_bind_param($query, "i", $id);
            mysqli_stmt_execute($query);
            $hasil = mysqli_stmt_get_result($query);

            if (mysqli_num_rows($hasil) === 0) {
                throw new Exception("Resep bahan untuk pesanan ini tidak ditemukan.");
            }

            // Periksa dan kurangi stok setiap bahan
            while ($bahan = mysqli_fetch_assoc($hasil)) {
                $bahan_id = (int) $bahan['id'];
                $kebutuhan = (float) $bahan['total_kebutuhan'];
                $nama_bahan = $bahan['nama_bahan'];

                // Kunci stok bahan
                $cek_stok = mysqli_prepare(
                    $conn,
                    "SELECT stok FROM bahan WHERE id = ? FOR UPDATE"
                );

                mysqli_stmt_bind_param($cek_stok, "i", $bahan_id);
                mysqli_stmt_execute($cek_stok);
                mysqli_stmt_bind_result($cek_stok, $stok_sekarang);

                $bahan_ada = mysqli_stmt_fetch($cek_stok);
                mysqli_stmt_close($cek_stok);

                if (!$bahan_ada || $stok_sekarang < $kebutuhan) {
                    throw new Exception(
                        "Stok $nama_bahan tidak mencukupi."
                    );
                }

                // Kurangi stok
                $kurangi = mysqli_prepare(
                    $conn,
                    "UPDATE bahan
                     SET stok = stok - ?
                     WHERE id = ? AND stok >= ?"
                );

                mysqli_stmt_bind_param(
                    $kurangi,
                    "did",
                    $kebutuhan,
                    $bahan_id,
                    $kebutuhan
                );

                mysqli_stmt_execute($kurangi);

                if (mysqli_stmt_affected_rows($kurangi) !== 1) {
                    mysqli_stmt_close($kurangi);
                    throw new Exception(
                        "Gagal mengurangi stok $nama_bahan."
                    );
                }

                mysqli_stmt_close($kurangi);
            }

            mysqli_stmt_close($query);

            // Ubah status dan tandai stok sudah dikurangi
            $update = mysqli_prepare(
                $conn,
                "UPDATE pesanan
                 SET status = 'Diproses',
                     stok_dikurangi = 1
                 WHERE id = ? AND status = 'Baru'
                   AND stok_dikurangi = 0"
            );

            mysqli_stmt_bind_param($update, "i", $id);
            mysqli_stmt_execute($update);

            if (mysqli_stmt_affected_rows($update) !== 1) {
                mysqli_stmt_close($update);
                throw new Exception("Gagal memperbarui status pesanan.");
            }

            mysqli_stmt_close($update);

            mysqli_commit($conn);
            $_SESSION['pesan_sukses'] = "Pesanan berhasil diproses.";

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $_SESSION['pesan_error'] = $e->getMessage();
        }

    } elseif ($id > 0 && ($aksi === 'batalkan' || $aksi === 'selesai')) {

        if ($aksi === 'batalkan') {
            $status_baru = 'Dibatalkan';
            $status_lama = 'Baru';
        } else {
            $status_baru = 'Selesai';
            $status_lama = 'Diproses';
        }

        $update = mysqli_prepare(
            $conn,
            "UPDATE pesanan
             SET status = ?
             WHERE id = ? AND status = ?"
        );

        mysqli_stmt_bind_param(
            $update,
            "sis",
            $status_baru,
            $id,
            $status_lama
        );

        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
    }

    header("Location: index.php");
    exit;
}

// AMBIL DATA DARI DATABASE
$query = mysqli_query($conn, "
    SELECT
        id,
        nomor_meja,
        subtotal,
        biaya_layanan,
        pajak,
        total,
        metode_pembayaran,
        status,
        tanggal_pesanan
    FROM pesanan
    ORDER BY tanggal_pesanan DESC, id DESC
");

include '../includes/head.php';
?>

<div class="kasir-layout">

    <?php include '../includes/sidebar-kasir.php'; ?>

    <main class="kasir-main kasir-orders-page">

        <header class="kasir-topbar">
            <h1>Daftar Pesanan</h1>
            <span class="kasir-role">Kasir</span>
        </header>

        <section class="kasir-order-content">

            <div class="orders-search">
                <label for="cariPesanan">Cari pesanan</label>

                <input
                    type="text"
                    id="cariPesanan"
                    placeholder="Nomor pesanan / meja..."
                >
            </div>

            <div class="orders-table-wrapper">

                <table class="orders-table">

                    <thead>
                        <tr>
                            <th>Nomor Pesanan</th>
                            <th>Tanggal</th>
                            <th>Meja</th>
                            <th>Total</th>
                            <th>Pembayaran</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="daftarPesanan">

                        <?php if ($query && mysqli_num_rows($query) > 0): ?>

                            <?php while ($pesanan = mysqli_fetch_assoc($query)): ?>

                                <?php
                                $nomor_pesanan = 'ORD-' .
                                    date('ymd', strtotime($pesanan['tanggal_pesanan'])) .
                                    '-' .
                                    str_pad($pesanan['id'], 3, '0', STR_PAD_LEFT);

                                $meja = 'Meja ' . sprintf('%02d', $pesanan['nomor_meja']);
                                ?>

                                <tr>
                                    <td class="order-number">
                                        <?= htmlspecialchars($nomor_pesanan); ?>
                                    </td>

                                    <td>
                                        <?= date('d-m-Y H:i', strtotime($pesanan['tanggal_pesanan'])); ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($meja); ?>
                                    </td>

                                    <td class="order-total">
                                        Rp <?= number_format($pesanan['total'], 0, ',', '.'); ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($pesanan['metode_pembayaran']); ?>
                                    </td>

                                    <td>
                                        <span class="order-status status-<?= strtolower($pesanan['status']); ?>">
                                            <?= htmlspecialchars($pesanan['status']); ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="order-actions">

                                            <?php if ($pesanan['status'] === 'Baru'): ?>

                                                <form method="POST">
                                                    <input type="hidden" name="id" value="<?= $pesanan['id']; ?>">
                                                    <input type="hidden" name="aksi" value="proses">
                                                    <button type="submit" class="action-link">
                                                        Proses
                                                    </button>
                                                </form>

                                                <span>•</span>

                                                <form action="batalkan-pesanan.php" method="POST"
      onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?')">

    <input type="hidden" name="id" value="<?= $pesanan['id']; ?>">

    <button type="submit" class="action-link">
        Batalkan
    </button>

</form>

                                            <?php elseif ($pesanan['status'] === 'Diproses'): ?>

                                                <form method="POST">
                                                    <input type="hidden" name="id" value="<?= $pesanan['id']; ?>">
                                                    <input type="hidden" name="aksi" value="selesai">
                                                    <button type="submit" class="action-link">
                                                        Selesai
                                                    </button>
                                                </form>

                                            <?php elseif ($pesanan['status'] === 'Selesai'): ?>

    <a href="struk.php?id=<?= $pesanan['id']; ?>" class="action-link">
        Lihat Struk
    </a>

                                            <?php endif; ?>

                                        </div>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="empty-orders">
                                    Belum ada pesanan.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<script>
document.getElementById('cariPesanan').addEventListener('input', function () {
    const kataKunci = this.value.toLowerCase();

    document.querySelectorAll('#daftarPesanan tr').forEach(function (baris) {
        baris.style.display = baris.textContent.toLowerCase().includes(kataKunci)
            ? ''
            : 'none';
    });
});
</script>

<?php include '../includes/footer.php'; ?>
