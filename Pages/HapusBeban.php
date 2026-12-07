<?php
session_start();

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/BebanFunction.php';

if (isset($_GET['id'])) {
    try {
        hapusBeban($conn, (int) $_GET['id']);
        header("Location: ../index.php?page=beban&status=hapus_sukses");
        exit;
    } catch (Exception $e) {
        header("Location: ../index.php?page=beban&status=gagal&pesan=" . urlencode($e->getMessage()));
        exit;
    }
}

header("Location: ../index.php?page=beban");
exit;
