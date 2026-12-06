<?php

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/ModalAwalFunction.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = $_POST['Tanggal'];
    $jumlah = (float) $_POST['Jumlah'];

    try {
        simpanModalAwal($conn, $tanggal, $jumlah);

        echo "<script>
            alert('Modal awal berhasil dicatat!');
            window.location='../index.php?page=laporan&sub=kas';
        </script>";

    } catch (Exception $e) {
        $pesan = addslashes($e->getMessage());

        echo "<script>
            alert('$pesan');
            window.history.back();
        </script>";
    }
}
