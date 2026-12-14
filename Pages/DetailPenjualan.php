<?php
require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/PenjualanFunction.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    echo "<p>ID penjualan tidak valid.</p>";
    return;
}

$queryDetail = getDetailPenjualan($conn, $id);

if (!$queryDetail || mysqli_num_rows($queryDetail) == 0) {
    echo "<p>Data penjualan tidak ditemukan.</p>";
    return;
}

$dataDetail = [];
$total = 0;

while ($row = mysqli_fetch_assoc($queryDetail)) {
    $dataDetail[] = $row;
    $total += $row['Subtotal'];
}

$penjualan = $dataDetail[0];
?>

<div class="penjualan-page">
    <h2>Detail Penjualan</h2>

    <div class="penjualan-card">
        <h3>Informasi Transaksi</h3>

        <table class="penjualan-table">
            <tr>
                <th>No. Faktur</th>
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
        <h3>Rincian Barang</h3>

        <div class="penjualan-table-wrapper">
            <table class="penjualan-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($dataDetail as $i => $detail): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($detail['Kode_Barang']) ?></td>
                            <td><?= htmlspecialchars($detail['Nama_Barang']) ?></td>
                            <td>Rp <?= number_format($detail['Harga_Jual'], 0, ',', '.') ?></td>
                            <td><?= $detail['Jumlah'] ?></td>
                            <td>Rp <?= number_format($detail['Subtotal'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

                <tfoot>
                    <tr>
                        <th colspan="5">Total Penjualan</th>
                        <th>Rp <?= number_format($total, 0, ',', '.') ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <br>

        <a href="index.php?page=penjualan" class="btn-detail">
            Kembali
        </a>
    </div>
</div>
