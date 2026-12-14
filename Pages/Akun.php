<?php
require_once 'Koneksi.php';
require_once 'Function/AkunFunction.php';

$query = getDataAkun($conn);

$totalDebit = 0;
$totalKredit = 0;
?>

<div class="akun-page">

    <!-- HEADER AKUN -->
    <div class="akun-topbar">

        <div class="akun-heading">
            <h2>Daftar Akun</h2>
            <p>Informasi akun keuangan CAMPORA.</p>
        </div>

        <div class="akun-contact">

            <div class="akun-contact-item">
                <span>Instagram: @usernamecampora</span>
            </div>

            <div class="akun-contact-item">
                <span>Alamat: Alamat CAMPORA</span>
            </div>

        </div>

    </div>

    <!-- TABEL DATA AKUN -->
    <div class="akun-card">

        <div class="akun-card-header">
            <h3>Data Akun</h3>
        </div>

        <div class="akun-table-wrapper">

            <table class="akun-table">

                <thead>
                    <tr>
                        <th>Kode Akun</th>
                        <th>Nama Akun</th>
                        <th>Debit</th>
                        <th>Kredit</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($query) > 0) { ?>

                        <?php while ($data = mysqli_fetch_assoc($query)) { ?>

                            <?php
                            $totalDebit += $data['Debit'];
                            $totalKredit += $data['Kredit'];
                            ?>

                            <tr>
                                <td><?= htmlspecialchars($data['Kode_Akun']); ?></td>

                                <td><?= htmlspecialchars($data['Nama_Akun']); ?></td>

                                <td>
                                    <?php if ($data['Debit'] > 0) { ?>
                                        Rp <?= number_format($data['Debit'], 0, ',', '.'); ?>
                                    <?php } else { ?>
                                        -
                                    <?php } ?>
                                </td>

                                <td>
                                    <?php if ($data['Kredit'] > 0) { ?>
                                        Rp <?= number_format($data['Kredit'], 0, ',', '.'); ?>
                                    <?php } else { ?>
                                        -
                                    <?php } ?>
                                </td>
                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="4">Belum ada data akun.</td>
                        </tr>

                    <?php } ?>

                </tbody>

                <!-- TOTAL -->
                <tfoot>
                    <tr>
                        <th colspan="2">TOTAL</th>

                        <th>
                            Rp <?= number_format($totalDebit, 0, ',', '.'); ?>
                        </th>

                        <th>
                            Rp <?= number_format($totalKredit, 0, ',', '.'); ?>
                        </th>
                    </tr>
                </tfoot>

            </table>

        </div>
    </div>

</div>
