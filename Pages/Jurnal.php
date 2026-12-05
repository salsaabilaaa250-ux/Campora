
<?php

require_once __DIR__ . '/../Koneksi.php';

// Mengambil data jurnal umum beserta nama akun
$queryJurnal = mysqli_query($conn, "
    SELECT
        j.ID_Jurnal,
        j.Tanggal_Jurnal,
        a.Nama_Akun,
        j.Keterangan,
        j.Reff_Transaksi,
        j.Debit,
        j.Kredit
    FROM jurnal_umum j
    JOIN akun a
        ON j.ID_Akun = a.ID_Akun
    ORDER BY
        j.Tanggal_Jurnal ASC,
        j.ID_Jurnal ASC
");

if (!$queryJurnal) {
    die('Gagal mengambil data jurnal: ' . mysqli_error($conn));
}

// Menghitung total debit dan kredit
$totalDebit = 0;
$totalKredit = 0;

$dataJurnal = [];

while ($row = mysqli_fetch_assoc($queryJurnal)) {
    $dataJurnal[] = $row;

    $totalDebit += $row['Debit'];
    $totalKredit += $row['Kredit'];
}

?>

<div class="jurnal-page">

    <h2>Jurnal Umum</h2>

    <div class="jurnal-card">

        <h3>Jurnal</h3>

        <div class="jurnal-table-wrapper">

            <table class="jurnal-table">

                <thead>
                    <tr>
                        <th rowspan="2">Tanggal</th>
                        <th rowspan="2">Akun</th>
                        <th rowspan="2">Keterangan</th>
                        <th rowspan="2">Reff</th>
                        <th colspan="2">Balance</th>
                    </tr>

                    <tr>
                        <th>Debit</th>
                        <th>Kredit</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($dataJurnal) > 0): ?>

                        <?php foreach ($dataJurnal as $jurnal): ?>

                            <tr>

                                <td>
                                    <?= date('d/m/Y', strtotime($jurnal['Tanggal_Jurnal'])) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($jurnal['Nama_Akun']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($jurnal['Keterangan']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($jurnal['Reff_Transaksi']) ?>
                                </td>

                                <td>
                                    <?= $jurnal['Debit'] > 0
                                        ? 'Rp ' . number_format($jurnal['Debit'], 0, ',', '.')
                                        : '-' ?>
                                </td>

                                <td>
                                    <?= $jurnal['Kredit'] > 0
                                        ? 'Rp ' . number_format($jurnal['Kredit'], 0, ',', '.')
                                        : '-' ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty-data">
                                Belum ada data jurnal.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

                <tfoot>
                    <tr>
                        <th colspan="4">Total</th>

                        <th>
                            Rp <?= number_format($totalDebit, 0, ',', '.') ?>
                        </th>

                        <th>
                            Rp <?= number_format($totalKredit, 0, ',', '.') ?>
                        </th>
                    </tr>
                </tfoot>

            </table>

        </div>

    </div>

</div>
