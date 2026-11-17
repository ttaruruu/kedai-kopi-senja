
<?php

require_once 'config/api.php';

$hasil = ambilHargaBahanSupplier();

echo '<h2>Tes API Supplier Kedai Kopi Senja</h2>';

if ($hasil['success']) {
    echo '<p>API berhasil terhubung!</p>';
    echo '<p>Diperbarui: ' . htmlspecialchars($hasil['diperbarui'] ?? '-') . '</p>';

    echo '<pre>';
    print_r($hasil['data']);
    echo '</pre>';
} else {
    echo '<p>API gagal: ' . htmlspecialchars($hasil['error']) . '</p>';
}
