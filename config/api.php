<?php

// Ambil daftar harga bahan dari layanan supplier
function ambilHargaBahanSupplier()
{
    // Baca konfigurasi API dari file .env
    $config = parse_ini_file(
        dirname(__DIR__) . '/.env',
        false,
        INI_SCANNER_RAW
    );

    // Pastikan alamat layanan dan API key tersedia
    if (!$config || empty($config['LAYANAN_URL']) || empty($config['LAYANAN_API_KEY'])) {
        return [
            'success' => false,
            'data' => [],
            'diperbarui' => null,
            'error' => 'Konfigurasi API tidak ditemukan.'
        ];
    }

    // Gabungkan alamat layanan dengan endpoint harga bahan
    $url = rtrim($config['LAYANAN_URL'], '/') . '/harga-bahan';

    // Siapkan koneksi untuk mengirim permintaan ke API
    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'X-API-Key: ' . $config['LAYANAN_API_KEY'],
            'Accept: application/json'
        ],
        // Batasi waktu tunggu supaya proses tidak terlalu lama
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15
    ]);

    // Kirim permintaan dan ambil hasil respons dari API
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    curl_close($ch);

    // Periksa apakah permintaan berhasil mendapat respons HTTP 200
    if ($response === false || $httpCode != 200) {
        return [
            'success' => false,
            'data' => [],
            'diperbarui' => null,
            'error' => 'Layanan supplier sedang tidak tersedia.'
        ];
    }

    // Ubah respons JSON menjadi array PHP
    $hasil = json_decode($response, true);

    // Pastikan format data yang diterima sesuai
    if (
        !is_array($hasil) ||
        !isset($hasil['data']) ||
        !is_array($hasil['data'])
    ) {
        return [
            'success' => false,
            'data' => [],
            'diperbarui' => null,
            'error' => 'Format respons API tidak valid.'
        ];
    }

    // Kembalikan data harga yang berhasil diterima
    return [
        'success' => true,
        'data' => $hasil['data'],
        'diperbarui' => $hasil['diperbarui'] ?? null,
        'error' => null
    ];
}