<?php

require_once __DIR__ . '/../Koneksi.php';

// Mengambil ID pembelian
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Mengambil informasi transaksi pembelian
$stmt = mysqli_prepare($conn, "
    SELECT
        p.ID_Pembelian,
        p.Nomor_Faktur,
        p.Tanggal_Pembelian,
        p.Status_Pembelian,
        s.Nama_Supplier
    FROM pembelian p
    JOIN supplier s
        ON p.ID_Supplier = s.ID_Supplier
    WHERE p.ID_Pembelian = ?
");

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$pembelian = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$pembelian) {
    echo "<p>Data pembelian tidak ditemukan.</p>";
    return;
}

// Mengambil detail barang beserta kode dan nama barang
$stmt = mysqli_prepare($conn, "
    SELECT
        dp.ID_Barang,
        dp.Harga,
        dp.Jumlah,
        dp.Subtotal,
        b.Kode_Barang,
        b.Nama_Barang
    FROM detail_pembelian dp
    JOIN barang b
        ON dp.ID_Barang = b.ID_Barang
    WHERE dp.ID_Pembelian = ?
");

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$resultDetail = mysqli_stmt_get_result($stmt);

$detail = [];

while ($row = mysqli_fetch_assoc($resultDetail)) {
    $detail[] = $row;
}

mysqli_stmt_close($stmt);

$total = 0;

?>

<div class="pembelian-page">

    <div class="pembelian-heading">
        <div>
            <h2>Detail Pembelian</h2>
            <p>Informasi lengkap transaksi pembelian CAMPORA.</p>
        </div>

        <a href="index.php?page=pembelian" class="btn-detail">
            Kembali
        </a>
    </div>

    <div class="pembelian-card">

        <h3>Informasi Transaksi</h3>

        <table class="pembelian-table">
            <tr>
                <th>Nomor Faktur</th>
                <td>
                    <?= htmlspecialchars($pembelian['Nomor_Faktur'] ?? ''); ?>
                </td>
            </tr>

            <tr>
                <th>Tanggal Pembelian</th>
                <td>
                    <?= date('d/m/Y', strtotime($pembelian['Tanggal_Pembelian'])); ?>
                </td>
            </tr>

            <tr>
                <th>Pemasok</th>
                <td>
                    <?= htmlspecialchars($pembelian['Nama_Supplier'] ?? ''); ?>
                </td>
            </tr>

            <tr>
                <th>Status</th>
                <td>
                    <?= htmlspecialchars($pembelian['Status_Pembelian'] ?? ''); ?>
                </td>
            </tr>
        </table>

        <br>

        <h3>Rincian Barang</h3>

        <div class="pembelian-table-wrapper">

            <table class="pembelian-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Harga Beli</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($detail)) : ?>

                        <?php foreach ($detail as $no => $barang) : ?>

                            <?php
                            $subtotal = (float) $barang['Subtotal'];
                            $total += $subtotal;
                            ?>

                            <tr>
                                <td><?= $no + 1; ?></td>

                                <td>
                                    <?= htmlspecialchars($barang['Kode_Barang'] ?? '-'); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($barang['Nama_Barang'] ?? '-'); ?>
                                </td>

                                <td>
                                    Rp <?= number_format((float) $barang['Harga'], 0, ',', '.'); ?>
                                </td>

                                <td>
                                    <?= number_format((int) $barang['Jumlah'], 0, ',', '.'); ?>
                                </td>

                                <td>
                                    Rp <?= number_format($subtotal, 0, ',', '.'); ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="6" style="text-align:center;">
                                Belum ada detail barang.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

                <tfoot>
                    <tr>
                        <th colspan="5" style="text-align:right;">
                            Total Pembelian
                        </th>

                        <th>
                            Rp <?= number_format($total, 0, ',', '.'); ?>
                        </th>
                    </tr>
                </tfoot>

            </table>

        </div>

    </div>

</div>
