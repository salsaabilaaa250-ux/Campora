
<?php
require_once __DIR__ . '/../Koneksi.php';

$queryPembelian = mysqli_query($conn, "
    SELECT
        p.ID_Pembelian,
        p.Nomor_Faktur,
        p.Tanggal_Pembelian,
        p.Status_Pembelian,
        s.Nama_Supplier,
        COALESCE(SUM(dp.Subtotal), 0) AS Total_Pembelian
    FROM pembelian p
    JOIN supplier s
        ON p.ID_Supplier = s.ID_Supplier
    LEFT JOIN detail_pembelian dp
        ON p.ID_Pembelian = dp.ID_Pembelian
    GROUP BY
        p.ID_Pembelian,
        p.Nomor_Faktur,
        p.Tanggal_Pembelian,
        p.Status_Pembelian,
        s.Nama_Supplier
    ORDER BY p.Tanggal_Pembelian DESC
");
?>

<div class="pembelian-page">

    <div class="pembelian-heading">
        <div>
            <h2>Pembelian</h2>
            <p>Kelola transaksi pembelian barang dari pemasok CAMPORA.</p>
        </div>

        <a href="index.php?page=tambah_pembelian" class="btn-tambah-pembelian">
            + Tambah Pembelian
        </a>
    </div>

    <div class="pembelian-card">
        <div class="pembelian-card-header">
            <div>
                <h3>Daftar Transaksi Pembelian</h3>
                <p>Riwayat pembelian barang dari seluruh pemasok.</p>
            </div>
        </div>

        <div class="pembelian-table-wrapper">
            <table class="pembelian-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Tanggal</th>
                        <th>No. Faktur</th>
                        <th>Pemasok</th>
                        <th>Total Pembelian</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php
                    $no = 1;

                    if ($queryPembelian && mysqli_num_rows($queryPembelian) > 0) {
                        while ($data = mysqli_fetch_assoc($queryPembelian)) {
                    ?>
                        <tr>
                            <td><?= $no++; ?></td>

                            <td>
                                <?= date('d/m/Y', strtotime($data['Tanggal_Pembelian'])); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($data['Nomor_Faktur']); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($data['Nama_Supplier']); ?>
                            </td>

                            <td>
                                Rp <?= number_format($data['Total_Pembelian'], 0, ',', '.'); ?>
                            </td>

                            <td>
                                <span class="status-pembelian">
                                    <?= htmlspecialchars($data['Status_Pembelian']); ?>
                                </span>
                            </td>

                            <td>
                                <a href="index.php?page=detail_pembelian&id=<?= $data['ID_Pembelian']; ?>"
                                   class="btn-detail">
                                    Detail
                                </a>

                                <a href="index.php?page=edit_pembelian&id=<?= $data['ID_Pembelian']; ?>"
                                   class="btn-edit">
                                    Edit
                                </a>

                                <a href="hapus_pembelian.php?id=<?= $data['ID_Pembelian']; ?>"
                                   class="btn-hapus"
                                   onclick="return confirm('Yakin ingin menghapus transaksi pembelian ini?')">
                                    Hapus
                                </a>
                            </td>
                        </tr>
                    <?php
                        }
                    } else {
                    ?>
                        <tr>
                            <td colspan="7" style="text-align:center;">
                                Belum ada transaksi pembelian.
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
