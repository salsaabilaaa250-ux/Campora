<?php

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/BebanFunction.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=beban');
    exit;
}

try {
    $namaAkun = $_POST['Nama_Akun'] ?? '';

    tambahAkunBeban($conn, $namaAkun);

    header('Location: ../index.php?page=beban&status=akun_sukses');
    exit;

} catch (Throwable $e) {
    $pesan = urlencode($e->getMessage());

    header('Location: ../index.php?page=beban&status=gagal&pesan=' . $pesan);
    exit;
}

?>