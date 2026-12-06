
<?php
require_once __DIR__ . '/../Koneksi.php';
require_once __DIR__ . '/../Function/ModalAwalFunction.php';

$sub = isset($_GET['sub']) ? strtolower($_GET['sub']) : '';
$pesanModal = '';

if (isset($_POST['simpan_modal_awal'])) {
    $tanggal = $_POST['Tanggal'];
    $jumlah = (float) $_POST['Jumlah'];

    try {
        simpanModalAwal($conn, $tanggal, $jumlah);
        header("Location: index.php?page=laporan&sub=kas&modal=berhasil");
        exit;
    } catch (Exception $e) {
        $pesanModal = $e->getMessage();
    }
}

if (isset($_GET['modal']) && $_GET['modal'] == 'berhasil') {
    $pesanModal = 'Modal awal berhasil dicatat!';
}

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
                <div class="laporan-icon"><?= $laporan['icon'] ?></div>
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

        /* ==================================
           BUKU BESAR
        ================================== */

        case 'buku_besar':

            $query = mysqli_query($conn, "
                SELECT
                    a.ID_Akun,
                    a.Kode_Akun,
                    a.Nama_Akun,
                    a.Saldo_Normal,
                    j.Tanggal_Jurnal,
                    j.Keterangan,
                    j.Reff_Transaksi,
                    j.Debit,
                    j.Kredit,
                    j.ID_Jurnal
                FROM akun a
                LEFT JOIN jurnal_umum j ON a.ID_Akun = j.ID_Akun
                ORDER BY a.Kode_Akun, j.Tanggal_Jurnal, j.ID_Jurnal
            ");

            if (!$query) {
                die("Gagal mengambil data Buku Besar: " . mysqli_error($conn));
            }

            $akunAktif = null;
            $saldoBerjalan = 0;
            $jumlahAkun = 0;
            ?>

            <h3>Buku Besar</h3>
            <p>Riwayat transaksi dan saldo setiap akun berdasarkan jurnal umum CAMPORA.</p>

            <?php while ($data = mysqli_fetch_assoc($query)): ?>

                <?php
                if ($akunAktif !== $data['ID_Akun']) {
                    if ($akunAktif !== null) {
                        echo '</tbody></table>';
                    }

                    $akunAktif = $data['ID_Akun'];
                    $saldoBerjalan = 0;
                    $jumlahAkun++;
                    ?>

                    <div class="buku-besar-akun">
                        <h4>
                            <?= htmlspecialchars($data['Kode_Akun']) ?> -
                            <?= htmlspecialchars($data['Nama_Akun']) ?>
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
                <?php } ?>

                <?php if ($data['ID_Jurnal'] !== null): ?>

                    <?php
                    if ($data['Saldo_Normal'] == 'Debit') {
                        $saldoBerjalan += $data['Debit'] - $data['Kredit'];
                    } else {
                        $saldoBerjalan += $data['Kredit'] - $data['Debit'];
                    }

                    $posisiSaldo = $saldoBerjalan >= 0
                        ? $data['Saldo_Normal']
                        : ($data['Saldo_Normal'] == 'Debit' ? 'Kredit' : 'Debit');
                    ?>

                    <tr>
                        <td><?= date('d/m/Y', strtotime($data['Tanggal_Jurnal'])) ?></td>
                        <td><?= htmlspecialchars($data['Keterangan']) ?></td>
                        <td><?= htmlspecialchars($data['Reff_Transaksi']) ?></td>
                        <td>Rp <?= number_format($data['Debit'], 0, ',', '.') ?></td>
                        <td>Rp <?= number_format($data['Kredit'], 0, ',', '.') ?></td>
                        <td>
                            Rp <?= number_format(abs($saldoBerjalan), 0, ',', '.') ?>
                            <small>(<?= $posisiSaldo ?>)</small>
                        </td>
                    </tr>

                <?php else: ?>

                    <tr>
                        <td colspan="6">Belum ada transaksi untuk akun ini.</td>
                    </tr>

                <?php endif; ?>

            <?php endwhile; ?>

            <?php if ($jumlahAkun > 0): ?>
                </tbody>
                </table>
            <?php else: ?>
                <p>Belum ada akun yang tersedia.</p>
            <?php endif; ?>

            <?php
            break;


        /* ==================================
           NERACA
        ================================== */

        case 'neraca':

            $queryNeraca = mysqli_query($conn, "
                SELECT
                    a.ID_Akun,
                    a.Kode_Akun,
                    a.Nama_Akun,
                    a.Saldo_Normal,
                    COALESCE(SUM(j.Debit), 0) AS Total_Debit,
                    COALESCE(SUM(j.Kredit), 0) AS Total_Kredit
                FROM akun a
                LEFT JOIN jurnal_umum j ON a.ID_Akun = j.ID_Akun
                WHERE a.Kode_Akun LIKE '1%'
                   OR a.Kode_Akun LIKE '2%'
                   OR a.Kode_Akun LIKE '3%'
                GROUP BY a.ID_Akun, a.Kode_Akun, a.Nama_Akun, a.Saldo_Normal
                ORDER BY a.Kode_Akun
            ");

            if (!$queryNeraca) {
                die("Gagal mengambil data Neraca: " . mysqli_error($conn));
            }

            $dataAset = [];
            $dataUtang = [];
            $dataModal = [];

            $totalAset = 0;
            $totalUtang = 0;
            $totalModalAkun = 0;

            while ($akun = mysqli_fetch_assoc($queryNeraca)) {

                if ($akun['Saldo_Normal'] == 'Debit') {
                    $saldo = $akun['Total_Debit'] - $akun['Total_Kredit'];
                } else {
                    $saldo = $akun['Total_Kredit'] - $akun['Total_Debit'];
                }

                $kode = substr($akun['Kode_Akun'], 0, 1);

                if ($kode == '1') {
                    $dataAset[] = ['nama' => $akun['Nama_Akun'], 'saldo' => $saldo];
                    $totalAset += $saldo;

                } elseif ($kode == '2') {
                    $dataUtang[] = ['nama' => $akun['Nama_Akun'], 'saldo' => $saldo];
                    $totalUtang += $saldo;

                } elseif ($kode == '3') {
                    $dataModal[] = [
                        'kode' => $akun['Kode_Akun'],
                        'nama' => $akun['Nama_Akun'],
                        'saldo' => $saldo
                    ];

                    // Prive mengurangi modal
                    if ($akun['Kode_Akun'] == '302') {
                        $totalModalAkun -= $saldo;
                    } else {
                        $totalModalAkun += $saldo;
                    }
                }
            }

            $queryLaba = mysqli_query($conn, "
                SELECT
                    a.Kode_Akun,
                    a.Saldo_Normal,
                    COALESCE(SUM(j.Debit), 0) AS Total_Debit,
                    COALESCE(SUM(j.Kredit), 0) AS Total_Kredit
                FROM akun a
                LEFT JOIN jurnal_umum j ON a.ID_Akun = j.ID_Akun
                WHERE a.Kode_Akun LIKE '4%'
                   OR a.Kode_Akun LIKE '5%'
                GROUP BY a.ID_Akun, a.Kode_Akun, a.Saldo_Normal
            ");

            $pendapatan = 0;
            $hpp = 0;
            $beban = 0;

            while ($akun = mysqli_fetch_assoc($queryLaba)) {
                if ($akun['Kode_Akun'] == '501') {
                    $hpp += $akun['Total_Debit'] - $akun['Total_Kredit'];
                } elseif ($akun['Saldo_Normal'] == 'Kredit') {
                    $pendapatan += $akun['Total_Kredit'] - $akun['Total_Debit'];
                } else {
                    $beban += $akun['Total_Debit'] - $akun['Total_Kredit'];
                }
            }

            $labaBersih = $pendapatan - $hpp - $beban;
            $totalModal = $totalModalAkun + $labaBersih;
            $totalPasiva = $totalUtang + $totalModal;
            ?>

            <h3>Neraca</h3>
            <p>Posisi keuangan CAMPORA berdasarkan saldo akun dan hasil usaha.</p>

            <h4>ASET</h4>
            <table class="tabel-laporan">
                <tbody>
                    <?php foreach ($dataAset as $data): ?>
                        <tr>
                            <td><?= htmlspecialchars($data['nama']) ?></td>
                            <td>Rp <?= number_format($data['saldo'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <th>Total Aset</th>
                        <th>Rp <?= number_format($totalAset, 0, ',', '.') ?></th>
                    </tr>
                </tbody>
            </table>

            <h4>UTANG</h4>
            <table class="tabel-laporan">
                <tbody>
                    <?php foreach ($dataUtang as $data): ?>
                        <tr>
                            <td><?= htmlspecialchars($data['nama']) ?></td>
                            <td>Rp <?= number_format($data['saldo'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <th>Total Utang</th>
                        <th>Rp <?= number_format($totalUtang, 0, ',', '.') ?></th>
                    </tr>
                </tbody>
            </table>

            <h4>MODAL</h4>
            <table class="tabel-laporan">
                <tbody>
                    <?php foreach ($dataModal as $data): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($data['nama']) ?>
                                <?= $data['kode'] == '302' ? '(Pengurang Modal)' : '' ?>
                            </td>
                            <td>
                                <?= $data['kode'] == '302' ? '(Rp ' . number_format($data['saldo'], 0, ',', '.') . ')' : 'Rp ' . number_format($data['saldo'], 0, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <tr>
                        <td>Laba Bersih</td>
                        <td>Rp <?= number_format($labaBersih, 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <th>Total Modal</th>
                        <th>Rp <?= number_format($totalModal, 0, ',', '.') ?></th>
                    </tr>
                </tbody>
            </table>

            <h3>TOTAL KEWAJIBAN DAN MODAL</h3>
            <h2>Rp <?= number_format($totalPasiva, 0, ',', '.') ?></h2>

            <h3>
                <?= abs($totalAset - $totalPasiva) < 1
                    ? 'NERACA SEIMBANG'
                    : 'NERACA BELUM SEIMBANG' ?>
            </h3>

            <?php
            break;


        /* ==================================
           LAPORAN ARUS KAS
        ================================== */

        case 'kas':

            $queryArusKas = mysqli_query($conn, "
                SELECT
                    j.ID_Jurnal,
                    j.Tanggal_Jurnal,
                    j.Debit,
                    j.Kredit,
                    j.Reff_Transaksi,
                    j.ID_Penerimaan,
                    j.ID_Pembayaran,
                    a.Kode_Akun,
                    a.Nama_Akun,
                    p.ID_Pembelian,
                    p.ID_Beban,

                    EXISTS (
                        SELECT 1
                        FROM jurnal_umum j2
                        JOIN akun a2 ON j2.ID_Akun = a2.ID_Akun
                        WHERE j2.Reff_Transaksi = j.Reff_Transaksi
                          AND a2.Kode_Akun = '104'
                    ) AS Ada_Investasi,

                    EXISTS (
                        SELECT 1
                        FROM jurnal_umum j2
                        JOIN akun a2 ON j2.ID_Akun = a2.ID_Akun
                        WHERE j2.Reff_Transaksi = j.Reff_Transaksi
                          AND a2.Kode_Akun IN ('301', '302')
                    ) AS Ada_Pendanaan

                FROM jurnal_umum j
                JOIN akun a ON j.ID_Akun = a.ID_Akun
                LEFT JOIN pembayaran p ON j.ID_Pembayaran = p.ID_Pembayaran
                WHERE a.Kode_Akun IN ('101', '102')
                ORDER BY j.Tanggal_Jurnal ASC, j.ID_Jurnal ASC
            ");

            if (!$queryArusKas) {
                die("Gagal mengambil data Arus Kas: " . mysqli_error($conn));
            }

            $operasionalMasuk = 0;
            $operasionalKeluar = 0;
            $investasiMasuk = 0;
            $investasiKeluar = 0;
            $pendanaanMasuk = 0;
            $pendanaanKeluar = 0;

            $saldoKas = [
                '101' => 0,
                '102' => 0
            ];

            $dataArusKas = [];

            while ($data = mysqli_fetch_assoc($queryArusKas)) {

                $kode = $data['Kode_Akun'];
                $saldoKas[$kode] += $data['Debit'] - $data['Kredit'];

                $masuk = (float) $data['Debit'];
                $keluar = (float) $data['Kredit'];
                $aktivitas = '';

                if ($data['Reff_Transaksi'] == 'MODAL-AWAL' || $data['Ada_Pendanaan']) {

                    $aktivitas = 'Pendanaan';
                    $pendanaanMasuk += $masuk;
                    $pendanaanKeluar += $keluar;

                } elseif ($data['Ada_Investasi']) {

                    $aktivitas = 'Investasi';
                    $investasiMasuk += $masuk;
                    $investasiKeluar += $keluar;

                } else {

                    $aktivitas = 'Operasional';
                    $operasionalMasuk += $masuk;
                    $operasionalKeluar += $keluar;
                }

                $dataArusKas[] = [
                    'tanggal' => $data['Tanggal_Jurnal'],
                    'akun' => $data['Nama_Akun'],
                    'referensi' => $data['Reff_Transaksi'],
                    'aktivitas' => $aktivitas,
                    'masuk' => $masuk,
                    'keluar' => $keluar
                ];
            }

            $totalMasuk = $operasionalMasuk + $investasiMasuk + $pendanaanMasuk;
            $totalKeluar = $operasionalKeluar + $investasiKeluar + $pendanaanKeluar;

            $arusKasOperasional = $operasionalMasuk - $operasionalKeluar;
            $arusKasInvestasi = $investasiMasuk - $investasiKeluar;
            $arusKasPendanaan = $pendanaanMasuk - $pendanaanKeluar;

            $kenaikanKas = $arusKasOperasional + $arusKasInvestasi + $arusKasPendanaan;
            $saldoAkhir = $saldoKas['101'] + $saldoKas['102'];
            $saldoAwal = $saldoAkhir - $kenaikanKas;
            ?>

            <h3>Laporan Arus Kas</h3>
            <p>
                Laporan penerimaan dan pengeluaran kas CAMPORA
                berdasarkan aktivitas operasional, investasi, dan pendanaan.
            </p>

            <!-- FORM MODAL AWAL -->

            <div class="modal-awal-form">
                <h4>Modal Awal Pemilik</h4>
                <p>Catat setoran modal awal pemilik ke rekening Bank/QRIS CAMPORA.</p>

                <?php if ($pesanModal != ''): ?>
                    <p style="color: #183D2B; font-weight: bold;">
                        <?= htmlspecialchars($pesanModal) ?>
                    </p>
                <?php endif; ?>

                <form method="POST">
                    <label>Tanggal Modal</label>
                    <input
                        type="date"
                        name="Tanggal"
                        value="<?= date('Y-m-d') ?>"
                        required
                    >

                    <label>Jumlah Modal</label>
                    <input
                        type="number"
                        name="Jumlah"
                        value="20000000"
                        min="1"
                        required
                    >

                    <button type="submit" name="simpan_modal_awal">
                        Simpan Modal Awal
                    </button>
                </form>
            </div>

            <h4>AKTIVITAS OPERASIONAL</h4>
            <table class="tabel-laporan">
                <tbody>
                    <tr>
                        <td>Penerimaan dari Penjualan</td>
                        <td>Rp <?= number_format($operasionalMasuk, 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td>Pembayaran Pembelian dan Beban</td>
                        <td>(Rp <?= number_format($operasionalKeluar, 0, ',', '.') ?>)</td>
                    </tr>
                    <tr>
                        <th>Arus Kas Bersih Operasional</th>
                        <th>Rp <?= number_format($arusKasOperasional, 0, ',', '.') ?></th>
                    </tr>
                </tbody>
            </table>

            <h4>AKTIVITAS INVESTASI</h4>
            <table class="tabel-laporan">
                <tbody>
                    <tr>
                        <td>Penerimaan Investasi</td>
                        <td>Rp <?= number_format($investasiMasuk, 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td>Pembelian Peralatan Toko</td>
                        <td>(Rp <?= number_format($investasiKeluar, 0, ',', '.') ?>)</td>
                    </tr>
                    <tr>
                        <th>Arus Kas Bersih Investasi</th>
                        <th>Rp <?= number_format($arusKasInvestasi, 0, ',', '.') ?></th>
                    </tr>
                </tbody>
            </table>

            <h4>AKTIVITAS PENDANAAN</h4>
            <table class="tabel-laporan">
                <tbody>
                    <tr>
                        <td>Setoran Modal Pemilik</td>
                        <td>Rp <?= number_format($pendanaanMasuk, 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td>Pengambilan Prive</td>
                        <td>(Rp <?= number_format($pendanaanKeluar, 0, ',', '.') ?>)</td>
                    </tr>
                    <tr>
                        <th>Arus Kas Bersih Pendanaan</th>
                        <th>Rp <?= number_format($arusKasPendanaan, 0, ',', '.') ?></th>
                    </tr>
                </tbody>
            </table>

            <h4>RINGKASAN ARUS KAS</h4>
            <table class="tabel-laporan">
                <tbody>
                    <tr>
                        <td>Saldo Kas Awal Periode</td>
                        <td>Rp <?= number_format($saldoAwal, 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td>Total Kas Masuk</td>
                        <td>Rp <?= number_format($totalMasuk, 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td>Total Kas Keluar</td>
                        <td>(Rp <?= number_format($totalKeluar, 0, ',', '.') ?>)</td>
                    </tr>
                    <tr>
                        <th>Kenaikan / Penurunan Kas</th>
                        <th>Rp <?= number_format($kenaikanKas, 0, ',', '.') ?></th>
                    </tr>
                    <tr>
                        <th>Saldo Akhir Kas dan Bank/QRIS</th>
                        <th>Rp <?= number_format($saldoAkhir, 0, ',', '.') ?></th>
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
                    <?php foreach ($dataArusKas as $data): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($data['tanggal'])) ?></td>
                            <td><?= htmlspecialchars($data['akun']) ?></td>
                            <td><?= htmlspecialchars($data['aktivitas']) ?></td>
                            <td><?= htmlspecialchars($data['referensi']) ?></td>
                            <td>Rp <?= number_format($data['masuk'], 0, ',', '.') ?></td>
                            <td>Rp <?= number_format($data['keluar'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (count($dataArusKas) == 0): ?>
                        <tr>
                            <td colspan="6">Belum ada transaksi kas.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php
            break;


        /* ==================================
           LABA RUGI
        ================================== */

        case 'laba_rugi':

            $queryLabaRugi = mysqli_query($conn, "
                SELECT
                    a.ID_Akun,
                    a.Kode_Akun,
                    a.Nama_Akun,
                    a.Saldo_Normal,
                    COALESCE(SUM(j.Debit), 0) AS Total_Debit,
                    COALESCE(SUM(j.Kredit), 0) AS Total_Kredit
                FROM akun a
                LEFT JOIN jurnal_umum j ON a.ID_Akun = j.ID_Akun
                WHERE a.Jenis_Laporan = 'Laba Rugi'
                GROUP BY a.ID_Akun, a.Kode_Akun, a.Nama_Akun, a.Saldo_Normal
                ORDER BY a.Kode_Akun
            ");

            if (!$queryLabaRugi) {
                die("Gagal mengambil data laporan: " . mysqli_error($conn));
            }

            $totalPendapatan = 0;
            $totalHPP = 0;
            $totalBeban = 0;
            $dataPendapatan = [];
            $dataBeban = [];

            while ($akun = mysqli_fetch_assoc($queryLabaRugi)) {

                if ($akun['Kode_Akun'] == '501') {
                    $totalHPP += $akun['Total_Debit'] - $akun['Total_Kredit'];

                } elseif ($akun['Saldo_Normal'] == 'Kredit') {
                    $saldo = $akun['Total_Kredit'] - $akun['Total_Debit'];
                    $totalPendapatan += $saldo;

                    $dataPendapatan[] = [
                        'nama' => $akun['Nama_Akun'],
                        'saldo' => $saldo
                    ];

                } else {
                    $saldo = $akun['Total_Debit'] - $akun['Total_Kredit'];
                    $totalBeban += $saldo;

                    $dataBeban[] = [
                        'nama' => $akun['Nama_Akun'],
                        'saldo' => $saldo
                    ];
                }
            }

            $labaKotor = $totalPendapatan - $totalHPP;
            $labaBersih = $labaKotor - $totalBeban;
            ?>

            <h3>Laporan Laba Rugi</h3>
            <p>Ringkasan pendapatan, harga pokok penjualan, dan beban CAMPORA berdasarkan transaksi jurnal.</p>

            <h4>PENDAPATAN</h4>
            <table class="tabel-laporan">
                <tbody>
                    <?php foreach ($dataPendapatan as $data): ?>
                        <tr>
                            <td><?= htmlspecialchars($data['nama']) ?></td>
                            <td>Rp <?= number_format($data['saldo'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <th>Total Pendapatan</th>
                        <th>Rp <?= number_format($totalPendapatan, 0, ',', '.') ?></th>
                    </tr>
                </tbody>
            </table>

            <h4>HARGA POKOK PENJUALAN</h4>
            <table class="tabel-laporan">
                <tbody>
                    <tr>
                        <td>Harga Pokok Penjualan</td>
                        <td>(Rp <?= number_format($totalHPP, 0, ',', '.') ?>)</td>
                    </tr>
                    <tr>
                        <th>LABA KOTOR</th>
                        <th>Rp <?= number_format($labaKotor, 0, ',', '.') ?></th>
                    </tr>
                </tbody>
            </table>

            <h4>BEBAN OPERASIONAL</h4>
            <table class="tabel-laporan">
                <tbody>
                    <?php foreach ($dataBeban as $data): ?>
                        <tr>
                            <td><?= htmlspecialchars($data['nama']) ?></td>
                            <td>Rp <?= number_format($data['saldo'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <th>Total Beban</th>
                        <th>Rp <?= number_format($totalBeban, 0, ',', '.') ?></th>
                    </tr>
                </tbody>
            </table>

            <h3><?= $labaBersih >= 0 ? 'LABA BERSIH' : 'RUGI BERSIH' ?></h3>
            <h2>Rp <?= number_format(abs($labaBersih), 0, ',', '.') ?></h2>

            <?php
            break;


        /* ==================================
           PERUBAHAN MODAL
        ================================== */

        
        /* ==================================
           LAPORAN PERUBAHAN MODAL
        ================================== */

        case 'perubahan_modal':

            $queryModal = mysqli_query($conn, "
                SELECT
                    a.Kode_Akun,
                    a.Nama_Akun,
                    a.Saldo_Normal,
                    COALESCE(SUM(j.Debit), 0) AS Total_Debit,
                    COALESCE(SUM(j.Kredit), 0) AS Total_Kredit
                FROM akun a
                LEFT JOIN jurnal_umum j ON a.ID_Akun = j.ID_Akun
                WHERE a.Kode_Akun LIKE '3%'
                   OR a.Kode_Akun LIKE '4%'
                   OR a.Kode_Akun LIKE '5%'
                GROUP BY
                    a.ID_Akun,
                    a.Kode_Akun,
                    a.Nama_Akun,
                    a.Saldo_Normal
                ORDER BY a.Kode_Akun
            ");

            if (!$queryModal) {
                die("Gagal mengambil data Perubahan Modal: " . mysqli_error($conn));
            }

            $modalAwal = 0;
            $prive = 0;
            $pendapatan = 0;
            $hpp = 0;
            $beban = 0;

            while ($akun = mysqli_fetch_assoc($queryModal)) {

                $kode = $akun['Kode_Akun'];
                $debit = (float) $akun['Total_Debit'];
                $kredit = (float) $akun['Total_Kredit'];

                // Menghitung modal pemilik
                if ($kode == '301') {
                    $modalAwal = $kredit - $debit;
                }

                // Menghitung pengambilan prive
                elseif ($kode == '302') {
                    $prive = $debit - $kredit;
                }

                // Menghitung pendapatan
                elseif (substr($kode, 0, 1) == '4') {
                    $pendapatan += $kredit - $debit;
                }

                // Menghitung HPP
                elseif ($kode == '501') {
                    $hpp += $debit - $kredit;
                }

                // Menghitung beban lainnya
                elseif (substr($kode, 0, 1) == '5') {
                    $beban += $debit - $kredit;
                }
            }

            $labaBersih = $pendapatan - $hpp - $beban;
            $modalAkhir = $modalAwal + $labaBersih - $prive;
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
                        <td>Rp <?= number_format($modalAwal, 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td>Laba Bersih</td>
                        <td>Rp <?= number_format($labaBersih, 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td>Pengambilan Prive</td>
                        <td>(Rp <?= number_format($prive, 0, ',', '.') ?>)</td>
                    </tr>
                    <tr>
                        <th>Modal Akhir</th>
                        <th>
                            Rp <?= number_format($modalAkhir, 0, ',', '.') ?>
                        </th>
                    </tr>
                </tbody>
            </table>

            <div class="laporan-modal-ringkasan">
                <h4>MODAL AKHIR CAMPORA</h4>
                <h2>
                    Rp <?= number_format($modalAkhir, 0, ',', '.') ?>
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
