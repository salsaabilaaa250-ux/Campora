<?php

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/JurnalFunction.php';

// Mengambil seluruh data jurnal
$queryJurnal = getDataJurnal($conn);

if (!$queryJurnal) {
    die('Gagal mengambil data jurnal: ' . mysqli_error($conn));
}

$totalDebit = 0;
$totalKredit = 0;

$dataJurnal = [];

while ($row = mysqli_fetch_assoc($queryJurnal)) {
    $dataJurnal[] = $row;

    $totalDebit += (float) $row['Debit'];
    $totalKredit += (float) $row['Kredit'];
}

?>

<div class="jurnal-page">

    <h2>Jurnal Umum</h2>

    <div class="jurnal-card">

        <h3>Daftar Jurnal Transaksi</h3>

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
                                    <?= htmlspecialchars($jurnal['Nama_Akun'] ?? 'Akun tidak ditemukan') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($jurnal['Keterangan'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($jurnal['Reff_Transaksi'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= (float) $jurnal['Debit'] > 0
                                        ? 'Rp ' . number_format($jurnal['Debit'], 0, ',', '.')
                                        : '-' ?>
                                </td>

                                <td>
                                    <?= (float) $jurnal['Kredit'] > 0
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