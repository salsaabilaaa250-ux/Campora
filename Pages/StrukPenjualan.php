<?php

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/PenjualanFunction.php';

$idPenjualan = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($idPenjualan <= 0) {
    echo "<p>Nomor transaksi tidak valid.</p>";
    return;
}

$queryStruk = getDetailPenjualan($conn, $idPenjualan);

if (!$queryStruk || mysqli_num_rows($queryStruk) == 0) {
    echo "<p>Data transaksi tidak ditemukan.</p>";
    return;
}

$detail = [];
$total = 0;

while ($data = mysqli_fetch_assoc($queryStruk)) {
    $detail[] = $data;
    $total += $data['Subtotal'];
}

$transaksi = $detail[0];

?>

<div class="struk-page">

    <div class="struk-notifikasi">
        ✓ Pembayaran berhasil! Transaksi telah tersimpan.
    </div>

    <div class="struk-card">

        <div class="struk-header">
            <h2>CAMPORA</h2>
            <p>OUTDOOR EQUIPMENT</p>
            <h3>BUKTI PEMBAYARAN</h3>
        </div>

        <div class="struk-info">

            <div>
                <span>Nomor Faktur</span>
                <strong><?= htmlspecialchars($transaksi['Nomor_Faktur']); ?></strong>
            </div>

            <div>
                <span>Tanggal</span>
                <strong><?= date('d/m/Y', strtotime($transaksi['Tanggal_Penjualan'])); ?></strong>
            </div>

            <div>
                <span>Pelanggan</span>
                <strong><?= htmlspecialchars($transaksi['Nama_Pelanggan']); ?></strong>
            </div>

        </div>

        <div class="struk-garis"></div>

        <h4>Detail Pembelian</h4>

        <div class="struk-barang">

            <?php foreach ($detail as $barang) : ?>

                <div class="struk-item">

                    <div class="struk-item-info">
                        <strong><?= htmlspecialchars($barang['Nama_Barang']); ?></strong>

                        <small>
                            <?= $barang['Jumlah']; ?> x
                            Rp <?= number_format($barang['Harga_Jual'], 0, ',', '.'); ?>
                        </small>
                    </div>

                    <strong>
                        Rp <?= number_format($barang['Subtotal'], 0, ',', '.'); ?>
                    </strong>

                </div>

            <?php endforeach; ?>

        </div>

        <div class="struk-garis"></div>

        <div class="struk-total">
            <span>Total Pembayaran</span>
            <strong>
                Rp <?= number_format($total, 0, ',', '.'); ?>
            </strong>
        </div>

        <div class="struk-metode">
            <span>Metode Pembayaran</span>
            <strong><?= htmlspecialchars($transaksi['Metode_Pembayaran']); ?></strong>
        </div>

        <div class="struk-footer">
            <h4>Terima Kasih!</h4>
            <p>Terima kasih telah berbelanja di CAMPORA.</p>
            <small>Simpan struk ini sebagai bukti pembayaran.</small>
        </div>

    </div>

    <div class="struk-tombol">

        <button type="button" onclick="window.print()">
            Cetak Struk
        </button>

        <a href="index.php?page=pos">
            Kembali ke POS
        </a>

    </div>

</div>
