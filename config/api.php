
<?php

function ambilHargaBahanSupplier()
{
    $config = parse_ini_file(
        dirname(__DIR__) . '/.env',
        false,
        INI_SCANNER_RAW
    );

    if (!$config || empty($config['LAYANAN_URL']) || empty($config['LAYANAN_API_KEY'])) {
        return [
            'success' => false,
            'data' => [],
            'diperbarui' => null,
            'error' => 'Konfigurasi API tidak ditemukan.'
        ];
    }

    $url = rtrim($config['LAYANAN_URL'], '/') . '/harga-bahan';

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'X-API-Key: ' . $config['LAYANAN_API_KEY'],
            'Accept: application/json'
        ],
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    curl_close($ch);

    if ($response === false || $httpCode != 200) {
        return [
            'success' => false,
            'data' => [],
            'diperbarui' => null,
            'error' => 'Layanan supplier sedang tidak tersedia.'
        ];
    }

    $hasil = json_decode($response, true);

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

    return [
        'success' => true,
        'data' => $hasil['data'],
        'diperbarui' => $hasil['diperbarui'] ?? null,
        'error' => null
    ];
}
