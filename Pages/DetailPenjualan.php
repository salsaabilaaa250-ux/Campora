
<?php

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/PenjualanFunction.php';

$idPenjualan = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($idPenjualan <= 0) {
    die("ID penjualan tidak valid.");
}

// Mengambil detail transaksi
$queryDetail = getDetailPenjualan($conn, $idPenjualan);

if (mysqli_num_rows($queryDetail) == 0) {
    die("Data detail penjualan tidak ditemukan.");
}

$dataDetail = [];
$totalPenjualan = 0;

while ($row = mysqli_fetch_assoc($queryDetail)) {
    $dataDetail[] = $row;
    $totalPenjualan += $row['Subtotal'];
}

$penjualan = $dataDetail[0];

?>

<div class="penjualan-page">

    <h2>Detail Penjualan</h2>

    <div class="penjualan-card">

        <h3>Informasi Transaksi</h3>

        <table class="penjualan-table">
            <tr>
                <th>Nomor Faktur</th>
                <td><?= htmlspecialchars($penjualan['Nomor_Faktur']) ?></td>
            </tr>

            <tr>
                <th>Tanggal</th>
                <td><?= date('d/m/Y', strtotime($penjualan['Tanggal_Penjualan'])) ?></td>
            </tr>

            <tr>
                <th>Customer</th>
                <td><?= htmlspecialchars($penjualan['Nama_Pelanggan']) ?></td>
            </tr>

            <tr>
                <th>Metode Pembayaran</th>
                <td><?= htmlspecialchars($penjualan['Metode_Pembayaran']) ?></td>
            </tr>
        </table>

    </div>

    <div class="penjualan-card">

        <h3>Barang yang Dibeli</h3>

        <div class="penjualan-table-wrapper">

            <table class="penjualan-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Harga Satuan</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($dataDetail as $i => $barang): ?>

                        <tr>
                            <td><?= $i + 1 ?></td>

                            <td>
                                <?= htmlspecialchars($barang['Kode_Barang']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($barang['Nama_Barang']) ?>
                            </td>

                            <td>
                                Rp <?= number_format($barang['Harga_Jual'], 0, ',', '.') ?>
                            </td>

                            <td>
                                <?= $barang['Jumlah'] ?>
                            </td>

                            <td>
                                Rp <?= number_format($barang['Subtotal'], 0, ',', '.') ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    <tr>
                        <th colspan="5" style="text-align: right;">
                            Total Penjualan
                        </th>

                        <th>
                            Rp <?= number_format($totalPenjualan, 0, ',', '.') ?>
                        </th>
                    </tr>

                </tbody>

            </table>

        </div>

    </div>

    <a href="index.php?page=penjualan" class="btn-detail">
        Kembali ke Penjualan
    </a>

</div>
