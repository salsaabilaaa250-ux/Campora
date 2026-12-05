
<?php
require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/PenjualanFunction.php';

// Mengambil data penjualan dari database
$queryPenjualan = getAllPenjualan($conn);
?>

<div class="penjualan-page">
    <h2>Penjualan</h2>

    <div class="penjualan-card">
        <h3>Riwayat Transaksi Penjualan</h3>

        <div class="penjualan-table-wrapper">
            <table class="penjualan-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>No. Faktur</th>
                        <th>Customer</th>
                        <th>Metode Pembayaran</th>
                        <th>Total Penjualan</th>
                        <th>Reff Jurnal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($queryPenjualan) > 0): ?>

                        <?php while ($penjualan = mysqli_fetch_assoc($queryPenjualan)): ?>

                            <tr>
                                <td>
                                    <?= date('d/m/Y', strtotime($penjualan['Tanggal_Penjualan'])) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($penjualan['Nomor_Faktur']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($penjualan['Nama_Pelanggan']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($penjualan['Metode_Pembayaran']) ?>
                                </td>

                                <td>
                                    Rp <?= number_format($penjualan['Total_Penjualan'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    -
                                </td>

                                <td>
                                    <a
                                        href="index.php?page=detail_penjualan&id=<?= $penjualan['ID_Penjualan'] ?>"
                                        class="btn-detail"
                                    >
                                        Detail
                                    </a>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty-data">
                                Belum ada data transaksi penjualan
                            </td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
