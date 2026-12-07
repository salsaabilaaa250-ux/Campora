<?php

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/PenjualanFunction.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'status' => 'error',
        'pesan' => 'Metode permintaan tidak diizinkan.'
    ]);

    exit;
}

// Membaca data JSON dari POS
$data = json_decode(file_get_contents('php://input'), true);

if (!is_array($data)) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'pesan' => 'Data transaksi tidak valid.'
    ]);

    exit;
}

try {

    // Menyimpan transaksi penjualan dan jurnal otomatis
    $idPenjualan = simpanPenjualan($conn, $data);

    echo json_encode([
        'status' => 'success',
        'pesan' => 'Transaksi penjualan berhasil disimpan.',
        'id_penjualan' => $idPenjualan
    ]);

    exit;

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'pesan' => $e->getMessage()
    ]);

    exit;

}

?>
