
<?php
require_once __DIR__ . '/../Koneksi.php';

// Mengambil data transaksi pembelian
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

        <a href="index.php?page=tambah_pembelian"
           class="btn-tambah-pembelian">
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
                    </tr>
                </thead>

                <tbody>

                    <?php
                    $no = 1;

                    if (mysqli_num_rows($queryPembelian) > 0) {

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
                    </tr>

                    <?php
                        }
                    } else {
                    ?>

                    <!-- DATA CONTOH SEMENTARA -->

                    <tr>
                        <td>1</td>
                        <td>03/12/2026</td>
                        <td>INV-001</td>
                        <td>PT Alam Outdoor</td>
                        <td>Rp 2.500.000</td>
                        <td><span class="status-pembelian">Lunas</span></td>
                    </tr>

                    <tr>
                        <td>2</td>
                        <td>04/12/2026</td>
                        <td>INV-002</td>
                        <td>CV Pendaki Jaya</td>
                        <td>Rp 1.500.000</td>
                        <td><span class="status-pembelian">Belum Lunas</span></td>
                    </tr>

                    <tr>
                        <td>3</td>
                        <td>05/12/2026</td>
                        <td>INV-003</td>
                        <td>PT Outdoor Kita</td>
                        <td>Rp 3.000.000</td>
                        <td><span class="status-pembelian">Lunas</span></td>
                    </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</div>
