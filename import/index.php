
<?php
session_start();

if (!isset($_SESSION['id']) || $_SESSION['role'] != 'Manajer') {
    header("Location: ../login.php");
    exit;
}

include '../config/database.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$pesan = "";
$hasil = [];

function bacaCSV($file) {
    $handle = fopen($file, 'r');

    if (!$handle) {
        throw new Exception("File CSV tidak bisa dibaca.");
    }

    $header = fgetcsv($handle);

    // Hilangkan BOM jika ada
    if (isset($header[0])) {
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
    }

    $data = [];

    while (($baris = fgetcsv($handle)) !== false) {
        if (count($baris) == count($header)) {
            $data[] = array_combine($header, $baris);
        }
    }

    fclose($handle);

    return $data;
}

function angka($nilai) {
    return (float) str_replace(',', '.', trim($nilai));
}

if (isset($_POST['import'])) {

    $fileBahan = $_FILES['csv_bahan'] ?? null;
    $fileMenu = $_FILES['csv_menu'] ?? null;
    $fileResep = $_FILES['csv_resep'] ?? null;

    if (
        !$fileBahan || $fileBahan['error'] !== UPLOAD_ERR_OK ||
        !$fileMenu || $fileMenu['error'] !== UPLOAD_ERR_OK ||
        !$fileResep || $fileResep['error'] !== UPLOAD_ERR_OK
    ) {
        $pesan = "Pilih ketiga file CSV terlebih dahulu.";
    } else {

        try {
            $dataBahan = bacaCSV($fileBahan['tmp_name']);
            $dataMenu = bacaCSV($fileMenu['tmp_name']);
            $dataResep = bacaCSV($fileResep['tmp_name']);

            mysqli_begin_transaction($conn);

            $jumlahBahan = 0;
            $jumlahMenu = 0;
            $jumlahResep = 0;
            $masalah = [];

            // ==================================
            // IMPORT BAHAN
            // ==================================

            foreach ($dataBahan as $b) {

                $kode = trim($b['kode']);
                $nama = trim($b['nama_bahan']);
                $stok = angka($b['stok_awal']);
                $satuan = strtolower(trim($b['satuan']));
                $harga = angka($b['harga_per_satuan']);

                if ($satuan == 'kg') {
                    $stok *= 1000;
                    $harga /= 1000;
                    $satuan = 'g';
                } elseif ($satuan == 'liter' || $satuan == 'l') {
                    $stok *= 1000;
                    $harga /= 1000;
                    $satuan = 'ml';
                }

                if (
                    !in_array($satuan, ['g', 'ml', 'pcs']) ||
                    $stok < 0 || $harga < 0
                ) {
                    $masalah[] = "Satuan atau angka bahan tidak valid: $nama";
                    continue;
                }

                $cek = mysqli_prepare(
                    $conn,
                    "SELECT id FROM bahan
                     WHERE kode = ? OR nama_bahan = ?
                     LIMIT 1"
                );

                mysqli_stmt_bind_param($cek, "ss", $kode, $nama);
                mysqli_stmt_execute($cek);

                $lama = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($cek)
                );

                if ($lama) {
                    $query = mysqli_prepare(
                        $conn,
                        "UPDATE bahan SET
                            kode = ?,
                            nama_bahan = ?,
                            satuan_dasar = ?,
                            stok = ?,
                            harga_per_satuan = ?,
                            tanggal_update_harga = NOW()
                         WHERE id = ?"
                    );

                    mysqli_stmt_bind_param(
                        $query, "sssddi",
                        $kode, $nama, $satuan,
                        $stok, $harga, $lama['id']
                    );
                } else {
                    $query = mysqli_prepare(
                        $conn,
                        "INSERT INTO bahan
                        (kode, nama_bahan, satuan_dasar,
                         stok, batas_minimum, harga_per_satuan,
                         tanggal_update_harga)
                        VALUES (?, ?, ?, ?, 0, ?, NOW())"
                    );

                    mysqli_stmt_bind_param(
                        $query, "sssdd",
                        $kode, $nama, $satuan, $stok, $harga
                    );
                }

                mysqli_stmt_execute($query);
                $jumlahBahan++;
            }

            // ==================================
            // IMPORT MENU
            // ==================================

            foreach ($dataMenu as $m) {

                $kode = trim($m['kode']);
                $nama = trim($m['nama_menu']);
                $kategori = trim($m['kategori']);
                $harga = angka($m['harga_jual']);

                $cek = mysqli_prepare(
                    $conn,
                    "SELECT id FROM menu
                     WHERE kode = ? OR nama_menu = ?
                     LIMIT 1"
                );

                mysqli_stmt_bind_param($cek, "ss", $kode, $nama);
                mysqli_stmt_execute($cek);

                $lama = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($cek)
                );

                if ($lama) {
                    $query = mysqli_prepare(
                        $conn,
                        "UPDATE menu SET
                            kode = ?,
                            nama_menu = ?,
                            kategori = ?,
                            harga = ?
                         WHERE id = ?"
                    );

                    mysqli_stmt_bind_param(
                        $query, "sssdi",
                        $kode, $nama, $kategori,
                        $harga, $lama['id']
                    );
                } else {
                    $query = mysqli_prepare(
                        $conn,
                        "INSERT INTO menu
                        (kode, nama_menu, kategori, harga, status)
                        VALUES (?, ?, ?, ?, 'Aktif')"
                    );

                    mysqli_stmt_bind_param(
                        $query, "sssd",
                        $kode, $nama, $kategori, $harga
                    );
                }

                mysqli_stmt_execute($query);
                $jumlahMenu++;
            }

            // ==================================
            // IMPORT RESEP
            // ==================================

            foreach ($dataResep as $r) {

                $kodeMenu = trim($r['kode_menu']);
                $namaBahan = trim($r['nama_bahan']);
                $takaran = angka($r['takaran']);
                $satuan = strtolower(trim($r['satuan']));

                // Samakan variasi penulisan nama
                if (strtolower($namaBahan) == 'biji kopi arabica') {
                    $namaBahan = 'Biji kopi arabika';
                }

                $cekMenu = mysqli_prepare(
                    $conn,
                    "SELECT id FROM menu WHERE kode = ? LIMIT 1"
                );

                mysqli_stmt_bind_param($cekMenu, "s", $kodeMenu);
                mysqli_stmt_execute($cekMenu);

                $menu = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($cekMenu)
                );

                $cekBahan = mysqli_prepare(
                    $conn,
                    "SELECT id, satuan_dasar FROM bahan
                     WHERE nama_bahan = ? LIMIT 1"
                );

                mysqli_stmt_bind_param($cekBahan, "s", $namaBahan);
                mysqli_stmt_execute($cekBahan);

                $bahan = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($cekBahan)
                );

                if (!$menu || !$bahan) {
                    $masalah[] = "$kodeMenu - $namaBahan: menu atau bahan tidak ditemukan.";
                    continue;
                }

                if ($satuan != $bahan['satuan_dasar']) {
                    $masalah[] = "$namaBahan: satuan resep tidak cocok.";
                    continue;
                }

                $cekResep = mysqli_prepare(
                    $conn,
                    "SELECT id FROM resep
                     WHERE menu_id = ? AND bahan_id = ?
                     LIMIT 1"
                );

                mysqli_stmt_bind_param(
                    $cekResep, "ii",
                    $menu['id'], $bahan['id']
                );

                mysqli_stmt_execute($cekResep);

                $lama = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($cekResep)
                );

                if ($lama) {
                    $query = mysqli_prepare(
                        $conn,
                        "UPDATE resep SET jumlah = ? WHERE id = ?"
                    );

                    mysqli_stmt_bind_param(
                        $query, "di", $takaran, $lama['id']
                    );
                } else {
                    $query = mysqli_prepare(
                        $conn,
                        "INSERT INTO resep (menu_id, bahan_id, jumlah)
                         VALUES (?, ?, ?)"
                    );

                    mysqli_stmt_bind_param(
                        $query, "iid",
                        $menu['id'], $bahan['id'], $takaran
                    );
                }

                mysqli_stmt_execute($query);
                $jumlahResep++;
            }

            mysqli_commit($conn);

            $hasil = [
                'Bahan' => $jumlahBahan,
                'Menu' => $jumlahMenu,
                'Resep' => $jumlahResep
            ];

            $pesan = "Import berhasil diproses.";

        } catch (Throwable $e) {

            mysqli_rollback($conn);
            $pesan = "Import gagal: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Data</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div style="max-width:700px; margin:40px auto; padding:25px;">

    <h1>Import Data Awal</h1>
    <p>Unggah ketiga file CSV untuk memasukkan data bahan, menu, dan resep.</p>

    <?php if ($pesan): ?>
        <p><?= htmlspecialchars($pesan); ?></p>
    <?php endif; ?>

    <?php if ($hasil): ?>
        <h3>Hasil Import</h3>
        <ul>
            <?php foreach ($hasil as $nama => $jumlah): ?>
                <li><?= $nama; ?>: <?= $jumlah; ?> baris diproses</li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <p>
            <label>CSV Bahan</label><br>
            <input type="file" name="csv_bahan" accept=".csv" required>
        </p>

        <p>
            <label>CSV Menu</label><br>
            <input type="file" name="csv_menu" accept=".csv" required>
        </p>

        <p>
            <label>CSV Resep</label><br>
            <input type="file" name="csv_resep" accept=".csv" required>
        </p>

        <button type="submit" name="import">
            Import Semua Data
        </button>

    </form>

    <br>
    <a href="../index.php">Kembali ke Dashboard</a>

    <?php if ($masalah): ?>
        <hr>
        <h3>Data yang perlu diperiksa</h3>
        <ul>
            <?php foreach ($masalah as $item): ?>
                <li><?= htmlspecialchars($item); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

</div>

</body>
</html>
