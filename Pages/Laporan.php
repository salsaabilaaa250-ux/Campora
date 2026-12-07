<?php

require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/LaporanFunction.php';

$sub = isset($_GET['sub']) ? strtolower($_GET['sub']) : '';

$daftarLaporan = [
    'buku_besar' => [
        'judul' => 'Buku Besar',
        'deskripsi' => 'Pencatatan seluruh transaksi berdasarkan masing-masing akun.',
        'icon' => '📚'
    ],
    'neraca' => [
        'judul' => 'Neraca',
        'deskripsi' => 'Menampilkan posisi aset, utang, dan modal CAMPORA.',
        'icon' => '📊'
    ],
    'kas' => [
        'judul' => 'Laporan Arus Kas',
        'deskripsi' => 'Menampilkan arus kas dari aktivitas operasional, investasi, dan pendanaan.',
        'icon' => '💰'
    ],
    'laba_rugi' => [
        'judul' => 'Laporan Laba Rugi',
        'deskripsi' => 'Menampilkan pendapatan, HPP, beban, dan laba bersih.',
        'icon' => '📈'
    ],
    'perubahan_modal' => [
        'judul' => 'Laporan Perubahan Modal',
        'deskripsi' => 'Menampilkan perubahan modal berdasarkan transaksi dan hasil usaha.',
        'icon' => '🏛️'
    ]
];

?>

<div class="laporan-page">

<?php if ($sub == '' || !isset($daftarLaporan[$sub])): ?>

    <div class="laporan-heading">
        <span class="laporan-label">FINANCIAL REPORT</span>
        <h2>Laporan Keuangan</h2>
        <p>Kelola dan pantau laporan keuangan CAMPORA melalui berbagai laporan akuntansi.</p>
    </div>

    <div class="laporan-grid">

        <?php foreach ($daftarLaporan as $key => $laporan): ?>

            <a href="index.php?page=laporan&sub=<?= $key ?>" class="laporan-card">

                <div class="laporan-icon">
                    <?= $laporan['icon'] ?>
                </div>

                <div class="laporan-card-content">
                    <h3><?= htmlspecialchars($laporan['judul']) ?></h3>
                    <p><?= htmlspecialchars($laporan['deskripsi']) ?></p>
                    <span class="laporan-link">Lihat Laporan →</span>
                </div>

            </a>

        <?php endforeach; ?>

    </div>

<?php else: ?>

    <div class="laporan-detail-heading">

        <a href="index.php?page=laporan" class="laporan-back">
            ← Kembali ke Laporan
        </a>

        <span class="laporan-label">FINANCIAL REPORT</span>

        <h2><?= htmlspecialchars($daftarLaporan[$sub]['judul']) ?></h2>

        <p><?= htmlspecialchars($daftarLaporan[$sub]['deskripsi']) ?></p>

    </div>

    <div class="laporan-detail-container">

    <?php

    switch ($sub) {

        // BUKU BESAR]
        case 'buku_besar':

            $dataBukuBesar = getDataBukuBesar($conn);
            ?>

            <h3>Buku Besar</h3>

            <p>Riwayat transaksi dan saldo setiap akun berdasarkan jurnal umum CAMPORA.</p>

            <?php if (count($dataBukuBesar) > 0): ?>

                <?php foreach ($dataBukuBesar as $akun): ?>

                    <div class="buku-besar-akun">

                        <h4>
                            <?= htmlspecialchars($akun['kode']) ?> -
                            <?= htmlspecialchars($akun['nama']) ?>
                        </h4>

                        <table class="tabel-laporan">

                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Keterangan</th>
                                    <th>Referensi</th>
                                    <th>Debit</th>
                                    <th>Kredit</th>
                                    <th>Saldo</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (count($akun['transaksi']) > 0): ?>

                                    <?php
                                    $saldoBerjalan = 0;
                                    ?>

                                    <?php foreach ($akun['transaksi'] as $data): ?>

                                        <?php

                                        if ($data['saldo_normal'] == 'Debit') {
                                            $saldoBerjalan += $data['debit'] - $data['kredit'];
                                        } else {
                                            $saldoBerjalan += $data['kredit'] - $data['debit'];
                                        }

                                        $posisiSaldo = $saldoBerjalan >= 0
                                            ? $data['saldo_normal']
                                            : ($data['saldo_normal'] == 'Debit' ? 'Kredit' : 'Debit');

                                        ?>

                                        <tr>
                                            <td>
                                                <?= date('d/m/Y', strtotime($data['tanggal'])) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($data['keterangan']) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($data['referensi']) ?>
                                            </td>

                                            <td>
                                                Rp <?= number_format($data['debit'], 0, ',', '.') ?>
                                            </td>

                                            <td>
                                                Rp <?= number_format($data['kredit'], 0, ',', '.') ?>
                                            </td>

                                            <td>
                                                Rp <?= number_format(abs($saldoBerjalan), 0, ',', '.') ?>
                                                <small>(<?= $posisiSaldo ?>)</small>
                                            </td>
                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="6">Belum ada transaksi untuk akun ini.</td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p>Belum ada akun yang tersedia.</p>

            <?php endif; ?>

            <?php
            break;

        // NERACA
        case 'neraca':

            $dataNeraca = getDataNeraca($conn);
            ?>

            <h3>Neraca</h3>

            <p>Posisi keuangan CAMPORA berdasarkan saldo akun dan hasil usaha.</p>

            <h4>ASET</h4>

            <table class="tabel-laporan">
                <tbody>

                    <?php foreach ($dataNeraca['aset'] as $data): ?>

                        <tr>
                            <td><?= htmlspecialchars($data['nama']) ?></td>
                            <td>Rp <?= number_format($data['saldo'], 0, ',', '.') ?></td>
                        </tr>

                    <?php endforeach; ?>

                    <tr>
                        <th>Total Aset</th>
                        <th>Rp <?= number_format($dataNeraca['total_aset'], 0, ',', '.') ?></th>
                    </tr>

                </tbody>
            </table>


            <h4>UTANG</h4>

            <table class="tabel-laporan">
                <tbody>

                    <?php foreach ($dataNeraca['utang'] as $data): ?>

                        <tr>
                            <td><?= htmlspecialchars($data['nama']) ?></td>
                            <td>Rp <?= number_format($data['saldo'], 0, ',', '.') ?></td>
                        </tr>

                    <?php endforeach; ?>

                    <tr>
                        <th>Total Utang</th>
                        <th>Rp <?= number_format($dataNeraca['total_utang'], 0, ',', '.') ?></th>
                    </tr>

                </tbody>
            </table>


            <h4>MODAL</h4>

            <table class="tabel-laporan">
                <tbody>

                    <?php foreach ($dataNeraca['modal'] as $data): ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars($data['nama']) ?>
                                <?= $data['kode'] == '302' ? '(Pengurang Modal)' : '' ?>
                            </td>

                            <td>
                                <?= $data['kode'] == '302'
                                    ? '(Rp ' . number_format($data['saldo'], 0, ',', '.') . ')'
                                    : 'Rp ' . number_format($data['saldo'], 0, ',', '.') ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    <tr>
                        <td>Laba Bersih</td>
                        <td>Rp <?= number_format($dataNeraca['laba_bersih'], 0, ',', '.') ?></td>
                    </tr>

                    <tr>
                        <th>Total Modal</th>
                        <th>Rp <?= number_format($dataNeraca['total_modal'], 0, ',', '.') ?></th>
                    </tr>

                </tbody>
            </table>


            <h3>TOTAL KEWAJIBAN DAN MODAL</h3>

            <h2>
                Rp <?= number_format($dataNeraca['total_pasiva'], 0, ',', '.') ?>
            </h2>

            <h3>
                <?= abs($dataNeraca['total_aset'] - $dataNeraca['total_pasiva']) < 1
                    ? 'NERACA SEIMBANG'
                    : 'NERACA BELUM SEIMBANG' ?>
            </h3>

            <?php
            break;

        // LAPORAN ARUS KAS
        case 'kas':

            $dataKas = getDataArusKas($conn);
            ?>

            <h3>Laporan Arus Kas</h3>

            <p>
                Laporan penerimaan dan pengeluaran kas CAMPORA
                berdasarkan aktivitas operasional, investasi, dan pendanaan.
            </p>


            <h4>AKTIVITAS OPERASIONAL</h4>

            <table class="tabel-laporan">
                <tbody>

                    <tr>
                        <td>Penerimaan dari Penjualan</td>
                        <td>Rp <?= number_format($dataKas['operasional_masuk'], 0, ',', '.') ?></td>
                    </tr>

                    <tr>
                        <td>Pembayaran Pembelian dan Beban</td>
                        <td>(Rp <?= number_format($dataKas['operasional_keluar'], 0, ',', '.') ?>)</td>
                    </tr>

                    <tr>
                        <th>Arus Kas Bersih Operasional</th>
                        <th>Rp <?= number_format($dataKas['arus_kas_operasional'], 0, ',', '.') ?></th>
                    </tr>

                </tbody>
            </table>


            <h4>AKTIVITAS INVESTASI</h4>

            <table class="tabel-laporan">
                <tbody>

                    <tr>
                        <td>Penerimaan Investasi</td>
                        <td>Rp <?= number_format($dataKas['investasi_masuk'], 0, ',', '.') ?></td>
                    </tr>

                    <tr>
                        <td>Pembelian Peralatan Toko</td>
                        <td>(Rp <?= number_format($dataKas['investasi_keluar'], 0, ',', '.') ?>)</td>
                    </tr>

                    <tr>
                        <th>Arus Kas Bersih Investasi</th>
                        <th>Rp <?= number_format($dataKas['arus_kas_investasi'], 0, ',', '.') ?></th>
                    </tr>

                </tbody>
            </table>


            <h4>AKTIVITAS PENDANAAN</h4>

            <table class="tabel-laporan">
                <tbody>

                    <tr>
                        <td>Setoran Modal Pemilik</td>
                        <td>Rp <?= number_format($dataKas['pendanaan_masuk'], 0, ',', '.') ?></td>
                    </tr>

                    <tr>
                        <td>Pengambilan Prive</td>
                        <td>(Rp <?= number_format($dataKas['pendanaan_keluar'], 0, ',', '.') ?>)</td>
                    </tr>

                    <tr>
                        <th>Arus Kas Bersih Pendanaan</th>
                        <th>Rp <?= number_format($dataKas['arus_kas_pendanaan'], 0, ',', '.') ?></th>
                    </tr>

                </tbody>
            </table>


            <h4>RINGKASAN ARUS KAS</h4>

            <table class="tabel-laporan">
                <tbody>

                    <tr>
                        <td>Saldo Kas Awal Periode</td>
                        <td>Rp <?= number_format($dataKas['saldo_awal'], 0, ',', '.') ?></td>
                    </tr>

                    <tr>
                        <td>Total Kas Masuk</td>
                        <td>Rp <?= number_format($dataKas['total_masuk'], 0, ',', '.') ?></td>
                    </tr>

                    <tr>
                        <td>Total Kas Keluar</td>
                        <td>(Rp <?= number_format($dataKas['total_keluar'], 0, ',', '.') ?>)</td>
                    </tr>

                    <tr>
                        <th>Kenaikan / Penurunan Kas</th>
                        <th>Rp <?= number_format($dataKas['kenaikan_kas'], 0, ',', '.') ?></th>
                    </tr>

                    <tr>
                        <th>Saldo Akhir Kas dan Bank/QRIS</th>
                        <th>Rp <?= number_format($dataKas['saldo_akhir'], 0, ',', '.') ?></th>
                    </tr>

                </tbody>
            </table>


            <h4>RINCIAN TRANSAKSI KAS DAN BANK</h4>

            <table class="tabel-laporan">

                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Akun</th>
                        <th>Aktivitas</th>
                        <th>Referensi</th>
                        <th>Kas Masuk</th>
                        <th>Kas Keluar</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($dataKas['rincian'] as $data): ?>

                        <tr>
                            <td><?= date('d/m/Y', strtotime($data['tanggal'])) ?></td>
                            <td><?= htmlspecialchars($data['akun']) ?></td>
                            <td><?= htmlspecialchars($data['aktivitas']) ?></td>
                            <td><?= htmlspecialchars($data['referensi']) ?></td>
                            <td>Rp <?= number_format($data['masuk'], 0, ',', '.') ?></td>
                            <td>Rp <?= number_format($data['keluar'], 0, ',', '.') ?></td>
                        </tr>

                    <?php endforeach; ?>

                    <?php if (count($dataKas['rincian']) == 0): ?>

                        <tr>
                            <td colspan="6">Belum ada transaksi kas.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

            <?php
            break;

        // LAPORAN LABA RUGI
        case 'laba_rugi':

            $dataLabaRugi = getDataLabaRugi($conn);
            ?>

            <h3>Laporan Laba Rugi</h3>

            <p>
                Ringkasan pendapatan, harga pokok penjualan,
                dan beban CAMPORA berdasarkan transaksi jurnal.
            </p>


            <h4>PENDAPATAN</h4>

            <table class="tabel-laporan">
                <tbody>

                    <?php foreach ($dataLabaRugi['pendapatan'] as $data): ?>

                        <tr>
                            <td><?= htmlspecialchars($data['nama']) ?></td>
                            <td>Rp <?= number_format($data['saldo'], 0, ',', '.') ?></td>
                        </tr>

                    <?php endforeach; ?>

                    <tr>
                        <th>Total Pendapatan</th>
                        <th>Rp <?= number_format($dataLabaRugi['total_pendapatan'], 0, ',', '.') ?></th>
                    </tr>

                </tbody>
            </table>


            <h4>HARGA POKOK PENJUALAN</h4>

            <table class="tabel-laporan">
                <tbody>

                    <tr>
                        <td>Harga Pokok Penjualan</td>
                        <td>(Rp <?= number_format($dataLabaRugi['total_hpp'], 0, ',', '.') ?>)</td>
                    </tr>

                    <tr>
                        <th>LABA KOTOR</th>
                        <th>Rp <?= number_format($dataLabaRugi['laba_kotor'], 0, ',', '.') ?></th>
                    </tr>

                </tbody>
            </table>


            <h4>BEBAN OPERASIONAL</h4>

            <table class="tabel-laporan">
                <tbody>

                    <?php foreach ($dataLabaRugi['beban'] as $data): ?>

                        <tr>
                            <td><?= htmlspecialchars($data['nama']) ?></td>
                            <td>Rp <?= number_format($data['saldo'], 0, ',', '.') ?></td>
                        </tr>

                    <?php endforeach; ?>

                    <tr>
                        <th>Total Beban</th>
                        <th>Rp <?= number_format($dataLabaRugi['total_beban'], 0, ',', '.') ?></th>
                    </tr>

                </tbody>
            </table>


            <h3>
                <?= $dataLabaRugi['laba_bersih'] >= 0
                    ? 'LABA BERSIH'
                    : 'RUGI BERSIH' ?>
            </h3>

            <h2>
                Rp <?= number_format(abs($dataLabaRugi['laba_bersih']), 0, ',', '.') ?>
            </h2>

            <?php
            break;

        // LAPORAN PERUBAHAN MODAL
        case 'perubahan_modal':

            $dataModal = getDataPerubahanModal($conn);
            ?>

            <h3>Laporan Perubahan Modal</h3>

            <p>
                Laporan perubahan modal pemilik CAMPORA berdasarkan
                modal yang disetorkan, laba bersih, dan pengambilan prive.
            </p>


            <h4>PERHITUNGAN PERUBAHAN MODAL</h4>

            <table class="tabel-laporan">
                <tbody>

                    <tr>
                        <td>Modal Awal Pemilik</td>
                        <td>Rp <?= number_format($dataModal['modal_awal'], 0, ',', '.') ?></td>
                    </tr>

                    <tr>
                        <td>Laba Bersih</td>
                        <td>Rp <?= number_format($dataModal['laba_bersih'], 0, ',', '.') ?></td>
                    </tr>

                    <tr>
                        <td>Pengambilan Prive</td>
                        <td>(Rp <?= number_format($dataModal['prive'], 0, ',', '.') ?>)</td>
                    </tr>

                    <tr>
                        <th>Modal Akhir</th>
                        <th>Rp <?= number_format($dataModal['modal_akhir'], 0, ',', '.') ?></th>
                    </tr>

                </tbody>
            </table>


            <div class="laporan-modal-ringkasan">

                <h4>MODAL AKHIR CAMPORA</h4>

                <h2>
                    Rp <?= number_format($dataModal['modal_akhir'], 0, ',', '.') ?>
                </h2>

                <p>
                    Modal akhir merupakan modal pemilik setelah
                    ditambah laba bersih dan dikurangi prive.
                </p>

            </div>

            <?php
            break;

    }

    ?>

    </div>

<?php endif; ?>

</div>
