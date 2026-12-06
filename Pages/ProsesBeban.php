
<?php

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/BebanFunction.php';

// Memastikan data dikirim melalui form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=beban');
    exit;
}

try {

    // Menyimpan transaksi beban dan jurnal otomatis
    simpanBeban($conn, $_POST);

    header('Location: ../index.php?page=beban&status=sukses');
    exit;

} catch (Throwable $e) {

    $pesan = urlencode($e->getMessage());

    header('Location: ../index.php?page=beban&status=gagal&pesan=' . $pesan);
    exit;

}

?>
